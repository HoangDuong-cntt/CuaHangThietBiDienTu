<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class RateLimitLockService
{
    private const CACHE_PREFIX = 'dd_rate_limit_lock:';

    /**
     * Ghi nhận khóa chống spam phía server để giữ nguyên bộ đếm dù người dùng tải lại trang.
     *
     * @return array{
     *     active: bool,
     *     action_label: string,
     *     message: string,
     *     total_seconds: int,
     *     retry_after: int,
     *     unlock_at: int,
     *     server_now: int,
     *     back_url: string,
     *     was_post: bool
     * }
     */
    public function record(
        Request $request,
        string $actionLabel,
        string $message,
        int $retryAfter,
        string $backUrl,
    ): array {
        $nowTs = now()->getTimestamp();
        $safeRetryAfter = max(1, $retryAfter);
        $newUnlockAt = $nowTs + $safeRetryAfter;

        $existing = $this->activeFor($request);
        $unlockAt = $existing !== null
            ? max((int) $existing['unlock_at'], $newUnlockAt)
            : $newUnlockAt;
        $totalSeconds = $existing !== null
            ? max((int) $existing['total_seconds'], $safeRetryAfter, $unlockAt - $nowTs)
            : $safeRetryAfter;
        $remaining = max(1, $unlockAt - $nowTs);

        $payload = [
            'active' => true,
            'action_label' => $actionLabel,
            'message' => $message,
            'total_seconds' => $totalSeconds,
            'retry_after' => $remaining,
            'unlock_at' => $unlockAt,
            'server_now' => $nowTs,
            'back_url' => $backUrl,
            'was_post' => ! $request->isMethodSafe(),
        ];

        $ttl = now()->addSeconds($remaining + 5);

        foreach ($this->cacheKeys($request) as $cacheKey) {
            try {
                Cache::put($cacheKey, $payload, $ttl);
            } catch (Throwable) {
                // Tránh lỗi nếu cache driver chưa sẵn sàng trong test khởi tạo
            }
        }

        return $payload;
    }

    /**
     * Lấy trạng thái khóa còn hiệu lực cho request hiện tại (nếu chưa hết thời gian chờ).
     *
     * @return array{
     *     active: bool,
     *     action_label: string,
     *     message: string,
     *     total_seconds: int,
     *     retry_after: int,
     *     unlock_at: int,
     *     server_now: int,
     *     back_url: string,
     *     was_post: bool
     * }|null
     */
    public function activeFor(Request $request): ?array
    {
        $nowTs = now()->getTimestamp();

        foreach ($this->cacheKeys($request) as $cacheKey) {
            try {
                $cached = Cache::get($cacheKey);
            } catch (Throwable) {
                return null;
            }

            if (! is_array($cached) || empty($cached['unlock_at'])) {
                continue;
            }

            $unlockAt = (int) $cached['unlock_at'];
            $remaining = $unlockAt - $nowTs;

            if ($remaining <= 0) {
                $this->forgetKeys($this->cacheKeys($request));

                return null;
            }

            $totalSeconds = max($remaining, (int) ($cached['total_seconds'] ?? $remaining));
            $actionLabel = (string) ($cached['action_label'] ?? 'gửi yêu cầu');

            return [
                'active' => true,
                'action_label' => $actionLabel,
                'message' => "Bạn đang {$actionLabel} quá nhanh. Vui lòng thử lại sau {$remaining} giây.",
                'total_seconds' => $totalSeconds,
                'retry_after' => $remaining,
                'unlock_at' => $unlockAt,
                'server_now' => $nowTs,
                'back_url' => (string) ($cached['back_url'] ?? route('home')),
                'was_post' => (bool) ($cached['was_post'] ?? false),
            ];
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function cacheKeys(Request $request): array
    {
        $ip = (string) $request->ip();
        $userId = $request->user()?->getKey();

        $keys = [
            self::CACHE_PREFIX.sha1('ip|'.$ip),
        ];

        if ($userId !== null) {
            array_unshift($keys, self::CACHE_PREFIX.sha1('user|'.$userId.'|'.$ip));
        }

        return array_values(array_unique($keys));
    }

    /**
     * @param  list<string>  $keys
     */
    private function forgetKeys(array $keys): void
    {
        foreach ($keys as $cacheKey) {
            try {
                Cache::forget($cacheKey);
            } catch (Throwable) {
                // Bỏ qua
            }
        }
    }
}
