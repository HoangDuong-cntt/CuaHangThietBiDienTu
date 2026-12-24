<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\OrderReturnRequest;
use App\Models\OrderReturnRequestItem;
use App\Models\Review;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ReviewAntiSpamService
{
    private const COOLDOWN_PREFIX = 'review:cooldown:user:';

    private const VIOLATION_RATE_PREFIX = 'review:violations:user:';

    private const ABUSE_LOCK_PREFIX = 'review:abuse_lock:user:';

    /**
     * Kiểm tra xem tài khoản có đang bị khóa tạm quyền gửi đánh giá do vi phạm liên tiếp hay không.
     */
    public function assertNotLockedForAbuse(int $userId): void
    {
        $lockedUntil = Cache::get($this->abuseLockKey($userId));

        if (! is_int($lockedUntil)) {
            return;
        }

        $remainingSeconds = $lockedUntil - now()->timestamp;

        if ($remainingSeconds <= 0) {
            Cache::forget($this->abuseLockKey($userId));

            return;
        }

        $remainingMinutes = max(1, (int) ceil($remainingSeconds / 60));

        throw ValidationException::withMessages([
            'comment' => "Tài khoản của bạn tạm thời bị hạn chế gửi đánh giá do vi phạm quy định liên tục. Vui lòng thử lại sau {$remainingMinutes} phút.",
        ]);
    }

    /**
     * Ghi nhận 1 lần vi phạm (từ cấm / spam) và tự động khóa tạm nếu đạt ngưỡng cho phép.
     */
    public function recordViolationAndMaybeLock(int $userId): bool
    {
        $maxViolations = max(1, (int) config('store.review_antispam.max_violations_before_lock', 3));
        $lockMinutes = max(1, (int) config('store.review_antispam.violation_lock_minutes', 15));
        $lockSeconds = $lockMinutes * 60;
        $rateKey = $this->violationRateKey($userId);

        $attempts = RateLimiter::hit($rateKey, $lockSeconds);

        if ($attempts >= $maxViolations) {
            $lockedUntil = now()->addSeconds($lockSeconds)->timestamp;
            Cache::put($this->abuseLockKey($userId), $lockedUntil, $lockSeconds);
            RateLimiter::clear($rateKey);

            return true;
        }

        return false;
    }

    /**
     * Kiểm tra thời gian chờ (Cooldown) giữa 2 đánh giá thành công liên tiếp của cùng 1 tài khoản.
     */
    public function assertCooldownElapsed(int $userId): void
    {
        $cooldownSeconds = $this->cooldownSeconds();

        if ($cooldownSeconds <= 0) {
            return;
        }

        $unlockTimestamp = Cache::get($this->cooldownKey($userId));

        if (! is_int($unlockTimestamp)) {
            return;
        }

        $remainingSeconds = $unlockTimestamp - now()->timestamp;

        if ($remainingSeconds > 0) {
            throw ValidationException::withMessages([
                'comment' => "Bạn vừa gửi một đánh giá. Vui lòng chờ {$remainingSeconds} giây trước khi gửi đánh giá tiếp theo.",
            ]);
        }
    }

    /**
     * Đánh dấu mốc thời gian gửi đánh giá thành công để áp dụng Cooldown.
     */
    public function markSubmitted(int $userId): void
    {
        $cooldownSeconds = $this->cooldownSeconds();

        if ($cooldownSeconds <= 0) {
            return;
        }

        $unlockTimestamp = now()->addSeconds($cooldownSeconds)->timestamp;
        Cache::put($this->cooldownKey($userId), $unlockTimestamp, $cooldownSeconds);
    }

    /**
     * Kiểm tra nội dung nhận xét có trùng lặp (hoặc sao chép >= 85%) với đánh giá trước đó
     * của chính tài khoản này trong vòng 24 giờ hay không.
     */
    public function isDuplicateContent(int $userId, string $comment): bool
    {
        $normalized = $this->normalizeComment($comment);

        if ($normalized === '') {
            return false;
        }

        $windowHours = max(1, (int) config('store.review_antispam.duplicate_window_hours', 24));
        $threshold = (float) config('store.review_antispam.duplicate_similarity_percent', 85.0);

        $recentComments = Review::query()
            ->where('user_id', $userId)
            ->where('created_at', '>=', now()->subHours($windowHours))
            ->whereNotNull('comment')
            ->latest('id')
            ->limit(20)
            ->pluck('comment');

        foreach ($recentComments as $previousComment) {
            $prevNormalized = $this->normalizeComment((string) $previousComment);

            if ($prevNormalized === '') {
                continue;
            }

            if ($normalized === $prevNormalized) {
                return true;
            }

            if (mb_strlen($normalized, 'UTF-8') >= 15 && mb_strlen($prevNormalized, 'UTF-8') >= 15) {
                $percent = 0.0;
                similar_text($normalized, $prevNormalized, $percent);

                if ($percent >= $threshold) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Kiểm tra dòng sản phẩm trong đơn hàng đã được trả hàng / hoàn tiền hay chưa.
     */
    public function hasRefundedReturn(OrderItem $orderItem): bool
    {
        if (! Schema::hasTable('order_return_request_items') || ! Schema::hasTable('order_return_requests')) {
            return false;
        }

        return OrderReturnRequestItem::query()
            ->where('order_item_id', $orderItem->id)
            ->whereHas('returnRequest', static function ($query): void {
                $query->whereIn('status', [
                    OrderReturnRequest::STATUS_RECEIVED,
                    OrderReturnRequest::STATUS_REFUNDED,
                ]);
            })
            ->exists();
    }

    public function cooldownSeconds(): int
    {
        return max(0, (int) config('store.review_antispam.cooldown_seconds', 30));
    }

    private function normalizeComment(string $comment): string
    {
        $lower = mb_strtolower(trim($comment), 'UTF-8');
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $lower) ?? $lower;

        return trim(preg_replace('/\s+/u', ' ', $clean) ?? $clean);
    }

    private function cooldownKey(int $userId): string
    {
        return self::COOLDOWN_PREFIX.$userId;
    }

    private function violationRateKey(int $userId): string
    {
        return self::VIOLATION_RATE_PREFIX.$userId;
    }

    private function abuseLockKey(int $userId): string
    {
        return self::ABUSE_LOCK_PREFIX.$userId;
    }
}
