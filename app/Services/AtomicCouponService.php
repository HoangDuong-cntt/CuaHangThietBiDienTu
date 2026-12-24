<?php

namespace App\Services;

use App\Models\Coupon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Validation\ValidationException;

class AtomicCouponService
{
    /**
     * Lua script giữ 1 lượt dùng voucher nguyên tử trên Redis.
     * KEYS = [coupon:quota:{couponId}]
     * ARGV = [ttlSeconds]
     *
     * Return:
     *   {-1, 0}        -> key chưa tồn tại (cần warm-up từ DB)
     *   {0, current}   -> đã hết lượt sử dụng
     *   {1, remaining} -> giữ lượt thành công
     */
    private const RESERVE_LUA_SCRIPT = <<<'LUA'
local key = KEYS[1]
local ttl = tonumber(ARGV[1])

if redis.call('EXISTS', key) == 0 then
    return {-1, 0}
end

local current = tonumber(redis.call('GET', key))
if not current or current < 1 then
    return {0, current or 0}
end

local remaining = redis.call('DECRBY', key, 1)
if ttl and ttl > 0 then
    redis.call('EXPIRE', key, ttl)
end

return {1, remaining}
LUA;

    /**
     * Warm-up số lượt còn lại bằng SET NX EX để không ghi đè dữ liệu đồng thời.
     * KEYS = [coupon:quota:{couponId}]
     * ARGV = [ttlSeconds, remainingQuota]
     */
    private const WARMUP_LUA_SCRIPT = <<<'LUA'
local key = KEYS[1]
local ttl = tonumber(ARGV[1])
local remaining = tonumber(ARGV[2])

redis.call('SET', key, remaining, 'EX', ttl, 'NX')

return 1
LUA;

    /**
     * Hoàn trả 1 lượt dùng voucher vào Redis khi giao dịch DB thất bại/rollback.
     * Chỉ tăng lại nếu key đang tồn tại để tránh tạo key ảo.
     * KEYS = [coupon:quota:{couponId}]
     * ARGV = [ttlSeconds]
     */
    private const RELEASE_LUA_SCRIPT = <<<'LUA'
local key = KEYS[1]
local ttl = tonumber(ARGV[1])

if redis.call('EXISTS', key) == 1 then
    redis.call('INCRBY', key, 1)
    if ttl and ttl > 0 then
        redis.call('EXPIRE', key, ttl)
    end
end

return 1
LUA;

    /**
     * Xóa key quota của voucher để buộc nạp lại từ DB ở lần tiếp theo.
     * KEYS = [coupon:quota:{couponId}]
     */
    private const INVALIDATE_LUA_SCRIPT = <<<'LUA'
if #KEYS == 0 then
    return 0
end

return redis.call('DEL', unpack(KEYS))
LUA;

    public function isEnabled(): bool
    {
        return (bool) config('inventory.atomic_coupon_enabled', true);
    }

    public function ttlSeconds(): int
    {
        return max(60, (int) config('inventory.ttl_seconds', 3600));
    }

    public function quotaKey(int $couponId): string
    {
        $prefix = (string) config('inventory.coupon_key_prefix', 'coupon:quota:');

        return $prefix.$couponId;
    }

    public function reserveLuaScript(): string
    {
        return self::RESERVE_LUA_SCRIPT;
    }

    public function warmupLuaScript(): string
    {
        return self::WARMUP_LUA_SCRIPT;
    }

    public function releaseLuaScript(): string
    {
        return self::RELEASE_LUA_SCRIPT;
    }

    public function invalidateLuaScript(): string
    {
        return self::INVALIDATE_LUA_SCRIPT;
    }

    /**
     * Giữ 1 lượt dùng voucher trên Redis nếu voucher có giới hạn usage_limit.
     * Trả về bypassed nếu Redis tắt, mã không giới hạn tổng lượt hoặc Redis không khả dụng.
     *
     * @return array{reserved: bool, coupon_id: int|null, code: string|null, key: string|null}
     */
    public function reserve(?string $code): array
    {
        $normalizedCode = strtoupper(trim((string) $code));

        if ($normalizedCode === '' || ! $this->isEnabled()) {
            return $this->bypassedReservation();
        }

        $coupon = Coupon::query()
            ->where('code', $normalizedCode)
            ->first(['id', 'code', 'usage_limit', 'used_count', 'is_active']);

        if (! $coupon || ! $coupon->is_active || $coupon->usage_limit === null) {
            return $this->bypassedReservation();
        }

        $key = $this->quotaKey((int) $coupon->id);
        $ttl = $this->ttlSeconds();

        try {
            $connection = $this->connection();

            for ($attempt = 0; $attempt < 2; $attempt++) {
                $rawResult = $connection->eval(self::RESERVE_LUA_SCRIPT, 1, $key, $ttl);
                $result = is_array($rawResult) ? $rawResult : [];
                $status = (int) ($result[0] ?? -2);

                if ($status === 1) {
                    return [
                        'reserved' => true,
                        'coupon_id' => (int) $coupon->id,
                        'code' => (string) $coupon->code,
                        'key' => $key,
                    ];
                }

                if ($status === 0) {
                    throw ValidationException::withMessages([
                        'coupon_code' => "Rất tiếc! Mã giảm giá [{$coupon->code}] đã hết lượt sử dụng trên hệ thống.",
                    ]);
                }

                if ($status === -1) {
                    $freshCoupon = Coupon::query()
                        ->whereKey($coupon->id)
                        ->first(['id', 'usage_limit', 'used_count']);

                    $remaining = $freshCoupon !== null && $freshCoupon->usage_limit !== null
                        ? max(0, (int) $freshCoupon->usage_limit - (int) $freshCoupon->used_count)
                        : 0;

                    $connection->eval(self::WARMUP_LUA_SCRIPT, 1, $key, $ttl, $remaining);

                    continue;
                }

                break;
            }

            Log::warning('Redis atomic coupon returned unexpected script state; falling back to DB row lock.');

            return $this->bypassedReservation();
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Redis atomic coupon unavailable; falling back to DB row lock.', [
                'exception' => $e->getMessage(),
            ]);

            return $this->bypassedReservation();
        }
    }

    /**
     * Hoàn trả 1 lượt dùng đã giữ trong Redis khi transaction đặt hàng rollback.
     *
     * @param  array{reserved: bool, coupon_id: int|null, code: string|null, key: string|null}  $reservation
     */
    public function release(array $reservation): void
    {
        if (! $this->isEnabled() || ! ($reservation['reserved'] ?? false) || empty($reservation['key'])) {
            return;
        }

        try {
            $this->connection()->eval(
                self::RELEASE_LUA_SCRIPT,
                1,
                (string) $reservation['key'],
                $this->ttlSeconds(),
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to release Redis atomic coupon reservation.', [
                'exception' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Xóa key quota của voucher khỏi Redis khi Admin cập nhật, hủy đơn hoàn voucher hoặc lệch DB.
     */
    public function invalidate(int $couponId): void
    {
        if (! $this->isEnabled() || $couponId <= 0) {
            return;
        }

        try {
            $this->connection()->eval(
                self::INVALIDATE_LUA_SCRIPT,
                1,
                $this->quotaKey($couponId),
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to invalidate Redis atomic coupon cache key.', [
                'coupon_id' => $couponId,
                'exception' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return array{reserved: bool, coupon_id: int|null, code: string|null, key: string|null}
     */
    private function bypassedReservation(): array
    {
        return [
            'reserved' => false,
            'coupon_id' => null,
            'code' => null,
            'key' => null,
        ];
    }

    private function connection(): mixed
    {
        return Redis::connection((string) config('inventory.redis_connection', 'default'));
    }
}
