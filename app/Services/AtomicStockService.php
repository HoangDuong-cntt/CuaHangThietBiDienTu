<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AtomicStockService
{
    private const MAX_WARMUP_ATTEMPTS = 3;

    /**
     * Lua Script thực hiện kiểm tra và trừ tồn kho nguyên tử (single-threaded trên Redis).
     *
     * KEYS[1..N]: Các khóa tồn kho cần giữ chỗ.
     * ARGV[1]: TTL (giây) để làm mới hạn lưu key.
     * ARGV[2..N+1]: Số lượng yêu cầu tương ứng từng key.
     *
     * Kết quả trả về {status, failing_index, available}:
     * - status = -1: Key chưa được khởi tạo trong Redis (cache miss).
     * - status =  0: Không đủ tồn kho ở vị trí failing_index (1-based).
     * - status =  1: Đã kiểm tra và trừ tồn kho thành công toàn bộ.
     */
    private const RESERVE_LUA_SCRIPT = <<<'LUA'
local ttl = tonumber(ARGV[1])
local count = #KEYS

for i = 1, count do
    local current = redis.call('GET', KEYS[i])
    if not current then
        return {-1, i, 0}
    end

    local available = tonumber(current)
    local requested = tonumber(ARGV[i + 1])

    if not available or not requested or requested <= 0 or available < requested then
        return {0, i, available or 0}
    end
end

for i = 1, count do
    local requested = tonumber(ARGV[i + 1])
    redis.call('DECRBY', KEYS[i], requested)
    if ttl and ttl > 0 then
        redis.call('EXPIRE', KEYS[i], ttl)
    end
end

return {1, 0, 0}
LUA;

    /**
     * Lua Script khởi tạo tồn kho từ DB vào Redis bằng NX (không bao giờ ghi đè key đang chạy).
     */
    private const WARMUP_LUA_SCRIPT = <<<'LUA'
local ttl = tonumber(ARGV[1])
local count = #KEYS

for i = 1, count do
    local stock = tostring(math.max(0, tonumber(ARGV[i + 1]) or 0))
    if ttl and ttl > 0 then
        redis.call('SET', KEYS[i], stock, 'EX', ttl, 'NX')
    else
        redis.call('SET', KEYS[i], stock, 'NX')
    end
end

return 1
LUA;

    /**
     * Lua Script hoàn trả tồn kho nguyên tử nếu key đang tồn tại trong Redis.
     */
    private const RELEASE_LUA_SCRIPT = <<<'LUA'
local ttl = tonumber(ARGV[1])
local count = #KEYS

for i = 1, count do
    local amount = tonumber(ARGV[i + 1])
    if amount and amount > 0 and redis.call('EXISTS', KEYS[i]) == 1 then
        redis.call('INCRBY', KEYS[i], amount)
        if ttl and ttl > 0 then
            redis.call('EXPIRE', KEYS[i], ttl)
        end
    end
end

return 1
LUA;

    /**
     * Lua Script xóa cache tồn kho đồng bộ với prefix của Redis client.
     */
    private const INVALIDATE_LUA_SCRIPT = <<<'LUA'
for i = 1, #KEYS do
    redis.call('DEL', KEYS[i])
end

return #KEYS
LUA;

    public function isEnabled(): bool
    {
        return (bool) config('inventory.atomic_stock_enabled', true);
    }

    public function stockKey(int $variantId, ?int $branchId = null): string
    {
        $prefix = (string) config('inventory.key_prefix', 'stock:');

        if ($branchId !== null && $branchId > 0) {
            return "{$prefix}branch:{$branchId}:variant:{$variantId}";
        }

        return "{$prefix}variant:{$variantId}";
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
     * Giữ chỗ tồn kho nguyên tử trong Redis trước khi tạo đơn hàng ở MySQL.
     * Nếu Redis không khả dụng, tự động fallback về cơ chế lockForUpdate() của DB.
     *
     * @param  iterable<int, mixed>  $items
     * @return array{reserved: bool, branch_id: int|null, items: list<array{key: string, variant_id: int, quantity: int, name: string}>}
     */
    public function reserve(iterable $items, ?Branch $branch = null): array
    {
        $branchId = $branch?->id;

        if (! $this->isEnabled()) {
            return $this->bypassedReservation($branchId);
        }

        $normalizedItems = $this->normalizeItems($items, $branchId);
        if ($normalizedItems === []) {
            return $this->bypassedReservation($branchId);
        }

        $keys = array_column($normalizedItems, 'key');
        $quantities = array_column($normalizedItems, 'quantity');
        $ttl = $this->ttlSeconds();

        try {
            $connection = $this->connection();

            for ($attempt = 1; $attempt <= self::MAX_WARMUP_ATTEMPTS; $attempt++) {
                $result = $connection->eval(
                    self::RESERVE_LUA_SCRIPT,
                    count($keys),
                    ...array_merge($keys, [$ttl], $quantities),
                );

                if (! is_array($result)) {
                    break;
                }

                $status = (int) ($result[0] ?? -99);
                $failingIndex = (int) ($result[1] ?? 1);
                $available = max(0, (int) ($result[2] ?? 0));

                if ($status === 1) {
                    return [
                        'reserved' => true,
                        'branch_id' => $branchId,
                        'items' => $normalizedItems,
                    ];
                }

                if ($status === 0) {
                    $this->throwInsufficientStockException(
                        $normalizedItems[$failingIndex - 1] ?? $normalizedItems[0],
                        $available,
                        $branch,
                    );
                }

                if ($status === -1) {
                    $this->warmUpMissingKeys($normalizedItems, $branchId, $ttl, $connection);

                    continue;
                }

                break;
            }

            Log::warning('Redis atomic stock returned unexpected script state; falling back to DB row lock.');

            return $this->bypassedReservation($branchId);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Redis atomic stock unavailable; falling back to DB row lock.', [
                'exception' => $e->getMessage(),
            ]);

            return $this->bypassedReservation($branchId);
        }
    }

    /**
     * Hoàn trả phần tồn kho đã giữ chỗ trong Redis khi giao dịch DB thất bại/rollback.
     *
     * @param  array{reserved: bool, branch_id: int|null, items: list<array{key: string, variant_id: int, quantity: int, name: string}>}  $reservation
     */
    public function release(array $reservation): void
    {
        if (! $this->isEnabled() || ! ($reservation['reserved'] ?? false) || $reservation['items'] === []) {
            return;
        }

        $keys = array_column($reservation['items'], 'key');
        $quantities = array_column($reservation['items'], 'quantity');

        try {
            $this->connection()->eval(
                self::RELEASE_LUA_SCRIPT,
                count($keys),
                ...array_merge($keys, [$this->ttlSeconds()], $quantities),
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to release Redis atomic stock reservation.', [
                'exception' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Xóa các key vừa giữ chỗ nếu phát hiện cache Redis bị lệch thấp hơn/cao hơn DB thực tế.
     *
     * @param  array{reserved: bool, branch_id: int|null, items: list<array{key: string, variant_id: int, quantity: int, name: string}>}  $reservation
     */
    public function invalidateReservation(array $reservation): void
    {
        if (! $this->isEnabled() || ! ($reservation['reserved'] ?? false) || $reservation['items'] === []) {
            return;
        }

        $this->invalidateKeys(array_column($reservation['items'], 'key'));
    }

    /**
     * Cộng hoàn trả tồn kho vào Redis sau khi hủy đơn hàng thành công ở DB.
     */
    public function restoreOrderStock(Order $order, bool $includeBranchKeys = true): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $order->loadMissing('items');
        $quantitiesByVariant = [];

        foreach ($order->items as $item) {
            if ($item->used_device_unit_id !== null) {
                continue;
            }

            $variantId = (int) ($item->product_variant_id ?? 0);
            $qty = (int) ($item->quantity ?? 0);

            if ($variantId > 0 && $qty > 0) {
                $quantitiesByVariant[$variantId] = ($quantitiesByVariant[$variantId] ?? 0) + $qty;
            }
        }

        if ($quantitiesByVariant === []) {
            return;
        }

        ksort($quantitiesByVariant);

        $keys = [];
        $quantities = [];

        foreach ($quantitiesByVariant as $variantId => $qty) {
            if ($includeBranchKeys && $order->branch_id !== null) {
                $keys[] = $this->stockKey($variantId, (int) $order->branch_id);
                $quantities[] = $qty;
            }

            $keys[] = $this->stockKey($variantId, null);
            $quantities[] = $qty;
        }

        try {
            $this->connection()->eval(
                self::RELEASE_LUA_SCRIPT,
                count($keys),
                ...array_merge($keys, [$this->ttlSeconds()], $quantities),
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to restore order stock in Redis.', [
                'order_id' => $order->id,
                'exception' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Xóa cache tồn kho theo chi nhánh khi Admin cập nhật số lượng kho chi nhánh.
     *
     * @param  array<int, int|string>  $variantIds
     */
    public function invalidateBranchVariants(int $branchId, array $variantIds): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $cleanIds = $this->normalizeVariantIds($variantIds);
        if ($cleanIds === []) {
            return;
        }

        $keys = [];
        foreach ($cleanIds as $variantId) {
            $keys[] = $this->stockKey($variantId, $branchId);
            $keys[] = $this->stockKey($variantId, null);
        }

        $this->invalidateKeys(array_values(array_unique($keys)));
    }

    /**
     * Xóa cache tồn kho cấp biến thể (khi Admin chỉnh sửa biến thể sản phẩm).
     *
     * @param  array<int, int|string>  $variantIds
     */
    public function invalidateVariants(array $variantIds): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $cleanIds = $this->normalizeVariantIds($variantIds);
        if ($cleanIds === []) {
            return;
        }

        $keys = [];
        foreach ($cleanIds as $variantId) {
            $keys[] = $this->stockKey($variantId, null);
        }

        $this->invalidateKeys($keys);
    }

    /**
     * Xóa toàn bộ cache tồn kho (cấp biến thể và cấp từng chi nhánh) cho danh sách biến thể.
     *
     * @param  array<int, int|string>  $variantIds
     */
    public function invalidateAllBranchesForVariants(array $variantIds): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $cleanIds = $this->normalizeVariantIds($variantIds);
        if ($cleanIds === []) {
            return;
        }

        $keys = [];
        foreach ($cleanIds as $variantId) {
            $keys[] = $this->stockKey($variantId, null);
        }

        if (Schema::hasTable('branches')) {
            $branchIds = Branch::query()->pluck('id')->all();
            foreach ($branchIds as $branchId) {
                foreach ($cleanIds as $variantId) {
                    $keys[] = $this->stockKey($variantId, (int) $branchId);
                }
            }
        }

        $this->invalidateKeys(array_values(array_unique($keys)));
    }

    /**
     * @param  list<array{key: string, variant_id: int, quantity: int, name: string}>  $normalizedItems
     */
    private function warmUpMissingKeys(array $normalizedItems, ?int $branchId, int $ttl, mixed $connection): void
    {
        $variantIds = array_column($normalizedItems, 'variant_id');

        $stocksByVariantId = DB::transaction(function () use ($variantIds, $branchId): array {
            if ($branchId !== null && $branchId > 0) {
                return BranchInventory::query()
                    ->where('branch_id', $branchId)
                    ->whereIn('product_variant_id', $variantIds)
                    ->orderBy('product_variant_id')
                    ->lockForUpdate()
                    ->pluck('stock_quantity', 'product_variant_id')
                    ->map(static fn (mixed $qty): int => (int) $qty)
                    ->all();
            }

            return ProductVariant::query()
                ->whereIn('id', $variantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('stock_quantity', 'id')
                ->map(static fn (mixed $qty): int => (int) $qty)
                ->all();
        }, attempts: 3);

        $keys = [];
        $stocks = [];

        foreach ($normalizedItems as $item) {
            $keys[] = $item['key'];
            $stocks[] = max(0, (int) ($stocksByVariantId[$item['variant_id']] ?? 0));
        }

        $connection->eval(
            self::WARMUP_LUA_SCRIPT,
            count($keys),
            ...array_merge($keys, [$ttl], $stocks),
        );
    }

    /**
     * @param  array{key: string, variant_id: int, quantity: int, name: string}  $item
     */
    private function throwInsufficientStockException(array $item, int $available, ?Branch $branch): never
    {
        $name = $item['name'];
        if ($name === '') {
            $name = ProductVariant::query()
                ->with('product')
                ->find($item['variant_id'])
                ?->product
                ?->name ?? "Biến thể #{$item['variant_id']}";
        }

        if ($branch !== null) {
            throw ValidationException::withMessages([
                'branch_id' => "Chi nhánh {$branch->name} chỉ còn {$available} sản phẩm {$name}.",
            ]);
        }

        throw ValidationException::withMessages([
            'cart' => "{$name} chỉ còn {$available} sản phẩm.",
        ]);
    }

    /**
     * @param  iterable<int, mixed>  $items
     * @return list<array{key: string, variant_id: int, quantity: int, name: string}>
     */
    private function normalizeItems(iterable $items, ?int $branchId): array
    {
        $grouped = [];

        foreach ($items as $item) {
            if (is_array($item)) {
                $variant = $item['variant'] ?? null;
                $variantId = (int) ($variant?->id ?? $item['product_variant_id'] ?? 0);
                $qty = (int) ($item['quantity'] ?? 0);
                $name = (string) ($variant?->product?->name ?? $item['name'] ?? '');
            } else {
                $variant = $item->variant ?? null;
                $variantId = (int) ($variant?->id ?? $item->product_variant_id ?? 0);
                $qty = (int) ($item->quantity ?? 0);
                $name = (string) ($variant?->product?->name ?? '');
            }

            if ($variantId <= 0 || $qty <= 0) {
                continue;
            }

            if (! isset($grouped[$variantId])) {
                $grouped[$variantId] = [
                    'key' => $this->stockKey($variantId, $branchId),
                    'variant_id' => $variantId,
                    'quantity' => 0,
                    'name' => $name,
                ];
            }

            $grouped[$variantId]['quantity'] += $qty;
            if ($grouped[$variantId]['name'] === '' && $name !== '') {
                $grouped[$variantId]['name'] = $name;
            }
        }

        ksort($grouped);

        return array_values($grouped);
    }

    /**
     * @param  array<int, int|string>  $variantIds
     * @return list<int>
     */
    private function normalizeVariantIds(array $variantIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map(static fn (int|string $id): int => (int) $id, $variantIds),
            static fn (int $id): bool => $id > 0,
        )));
        sort($ids);

        return $ids;
    }

    /**
     * @param  list<string>  $keys
     */
    private function invalidateKeys(array $keys): void
    {
        if ($keys === []) {
            return;
        }

        try {
            $this->connection()->eval(
                self::INVALIDATE_LUA_SCRIPT,
                count($keys),
                ...$keys,
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to invalidate Redis stock keys.', [
                'exception' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return array{reserved: bool, branch_id: int|null, items: list<array{key: string, variant_id: int, quantity: int, name: string}>}
     */
    private function bypassedReservation(?int $branchId): array
    {
        return [
            'reserved' => false,
            'branch_id' => $branchId,
            'items' => [],
        ];
    }

    private function connection(): mixed
    {
        return Redis::connection((string) config('inventory.redis_connection', 'default'));
    }

    private function ttlSeconds(): int
    {
        return max(60, (int) config('inventory.ttl_seconds', 3600));
    }
}
