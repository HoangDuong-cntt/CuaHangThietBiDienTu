<?php

namespace App\Services;

use App\Mail\BackInStockNotificationMail;
use App\Models\BackInStockSubscription;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\BackInStockAvailableNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BackInStockService
{
    private const NOTIFY_BATCH_SIZE = 100;

    /**
     * Đăng ký nhận thông báo khi biến thể sản phẩm mới có hàng trở lại.
     *
     * @param  array{email?: ?string, customer_name?: ?string, phone?: ?string, branch_id?: int|string|null, ip_address?: ?string}  $data
     * @return array{subscription: BackInStockSubscription, already_subscribed: bool, message: string}
     */
    public function subscribe(ProductVariant $variant, array $data, ?User $user = null): array
    {
        $variant->loadMissing('product');

        if ($variant->product === null || ! $variant->product->is_active || ! $variant->is_active) {
            throw ValidationException::withMessages([
                'product_variant_id' => 'Sản phẩm hoặc phiên bản này hiện không khả dụng.',
            ]);
        }

        if ((int) $variant->stock_quantity > 0) {
            throw ValidationException::withMessages([
                'product_variant_id' => 'Phiên bản này hiện đang có hàng, bạn có thể đặt mua ngay.',
            ]);
        }

        $rawEmail = isset($data['email']) && trim((string) $data['email']) !== ''
            ? (string) $data['email']
            : (string) ($user?->email ?? '');
        $email = mb_strtolower(trim($rawEmail));

        if ($email === '') {
            throw ValidationException::withMessages([
                'email' => 'Vui lòng nhập địa chỉ email để nhận thông báo.',
            ]);
        }

        $customerName = isset($data['customer_name']) && trim((string) $data['customer_name']) !== ''
            ? trim((string) $data['customer_name'])
            : ($user?->name !== null && trim((string) $user->name) !== '' ? trim((string) $user->name) : null);

        $phone = isset($data['phone']) && trim((string) $data['phone']) !== ''
            ? trim((string) $data['phone'])
            : ($user?->phone !== null && trim((string) $user->phone) !== '' ? trim((string) $user->phone) : null);

        $branchId = isset($data['branch_id']) && is_numeric($data['branch_id'])
            ? (int) $data['branch_id']
            : null;
        $ipAddress = isset($data['ip_address']) && trim((string) $data['ip_address']) !== ''
            ? trim((string) $data['ip_address'])
            : null;

        return DB::transaction(function () use ($variant, $user, $email, $customerName, $phone, $branchId, $ipAddress): array {
            $existing = BackInStockSubscription::query()
                ->forVariant((int) $variant->id)
                ->where('email', $email)
                ->pending()
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $updates = [];

                if ($existing->user_id === null && $user !== null) {
                    $updates['user_id'] = $user->id;
                }

                if ($existing->customer_name === null && $customerName !== null) {
                    $updates['customer_name'] = $customerName;
                }

                if ($existing->phone === null && $phone !== null) {
                    $updates['phone'] = $phone;
                }

                if ($updates !== []) {
                    $existing->forceFill($updates)->save();
                }

                return [
                    'subscription' => $existing,
                    'already_subscribed' => true,
                    'message' => 'Bạn đã đăng ký nhận thông báo cho phiên bản này trước đó. Chúng tôi sẽ báo ngay khi hàng về!',
                ];
            }

            $subscription = BackInStockSubscription::query()->create([
                'product_id' => $variant->product_id,
                'product_variant_id' => $variant->id,
                'branch_id' => $branchId,
                'user_id' => $user?->id,
                'customer_name' => $customerName,
                'email' => $email,
                'phone' => $phone,
                'status' => BackInStockSubscription::STATUS_PENDING,
                'unsubscribe_token' => $this->generateUniqueToken(),
                'ip_address' => $ipAddress,
            ]);

            return [
                'subscription' => $subscription,
                'already_subscribed' => false,
                'message' => 'Đăng ký thành công! Chúng tôi sẽ gửi thông báo ngay khi phiên bản này có hàng trở lại.',
            ];
        });
    }

    /**
     * Gửi thông báo có hàng lại cho toàn bộ khách hàng đang chờ của một biến thể.
     * Đánh dấu trạng thái 'notified' trong transaction + lockForUpdate() trước khi dispatch để chống gửi trùng.
     */
    public function notifyForVariant(ProductVariant $variant): int
    {
        if (! Schema::hasTable('back_in_stock_subscriptions')) {
            return 0;
        }

        $freshVariant = ProductVariant::query()
            ->with('product')
            ->find($variant->getKey());

        if (
            $freshVariant === null
            || ! $freshVariant->is_active
            || (int) $freshVariant->stock_quantity <= 0
            || $freshVariant->product === null
            || ! $freshVariant->product->is_active
        ) {
            return 0;
        }

        $totalNotified = 0;

        while (true) {
            /** @var Collection<int, BackInStockSubscription> $claimed */
            $claimed = DB::transaction(function () use ($freshVariant): Collection {
                $pending = BackInStockSubscription::query()
                    ->forVariant((int) $freshVariant->id)
                    ->pending()
                    ->orderBy('id')
                    ->limit(self::NOTIFY_BATCH_SIZE)
                    ->lockForUpdate()
                    ->get();

                if ($pending->isEmpty()) {
                    return collect();
                }

                $now = now();
                $ids = $pending->pluck('id')->all();

                BackInStockSubscription::query()
                    ->whereIn('id', $ids)
                    ->where('status', BackInStockSubscription::STATUS_PENDING)
                    ->update([
                        'status' => BackInStockSubscription::STATUS_NOTIFIED,
                        'notified_at' => $now,
                        'updated_at' => $now,
                    ]);

                foreach ($pending as $subscription) {
                    $subscription->status = BackInStockSubscription::STATUS_NOTIFIED;
                    $subscription->notified_at = $now;
                }

                return $pending;
            });

            if ($claimed->isEmpty()) {
                break;
            }

            $claimed->load(['product', 'variant', 'user']);

            DB::afterCommit(function () use ($claimed): void {
                $this->dispatchNotifications($claimed);
            });

            $totalNotified += $claimed->count();

            if ($claimed->count() < self::NOTIFY_BATCH_SIZE) {
                break;
            }
        }

        return $totalNotified;
    }

    /**
     * Quét tất cả biến thể đã có hàng trở lại và gửi thông báo cho khách hàng đang chờ.
     *
     * @return array{variants_processed: int, notifications_sent: int}
     */
    public function notifyAllRestockedVariants(): array
    {
        if (! Schema::hasTable('back_in_stock_subscriptions')) {
            return [
                'variants_processed' => 0,
                'notifications_sent' => 0,
            ];
        }

        $variantIds = BackInStockSubscription::query()
            ->join('product_variants', 'product_variants.id', '=', 'back_in_stock_subscriptions.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('back_in_stock_subscriptions.status', BackInStockSubscription::STATUS_PENDING)
            ->where('product_variants.is_active', true)
            ->where('product_variants.stock_quantity', '>', 0)
            ->where('products.is_active', true)
            ->distinct()
            ->pluck('back_in_stock_subscriptions.product_variant_id');

        if ($variantIds->isEmpty()) {
            return [
                'variants_processed' => 0,
                'notifications_sent' => 0,
            ];
        }

        $variantsProcessed = 0;
        $notificationsSent = 0;

        $variants = ProductVariant::query()
            ->with('product')
            ->whereIn('id', $variantIds)
            ->get();

        foreach ($variants as $variant) {
            $sent = $this->notifyForVariant($variant);
            if ($sent > 0) {
                $variantsProcessed++;
                $notificationsSent += $sent;
            }
        }

        return [
            'variants_processed' => $variantsProcessed,
            'notifications_sent' => $notificationsSent,
        ];
    }

    /**
     * Hủy đăng ký nhận thông báo thông qua token bảo mật trong email.
     */
    public function cancelByToken(string $token): bool
    {
        $cleanToken = trim($token);
        if ($cleanToken === '') {
            return false;
        }

        return DB::transaction(function () use ($cleanToken): bool {
            $subscription = BackInStockSubscription::query()
                ->where('unsubscribe_token', $cleanToken)
                ->lockForUpdate()
                ->first();

            if ($subscription === null || $subscription->status !== BackInStockSubscription::STATUS_PENDING) {
                return false;
            }

            $subscription->forceFill([
                'status' => BackInStockSubscription::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ])->save();

            return true;
        });
    }

    /**
     * Khách hàng tự hủy theo dõi đăng ký của chính mình.
     */
    public function cancelForUser(BackInStockSubscription $subscription, User $user): bool
    {
        if ((int) $subscription->user_id !== (int) $user->id) {
            return false;
        }

        return $this->cancelPendingSubscription($subscription);
    }

    /**
     * Quản trị viên hủy một lượt đăng ký đang ở trạng thái chờ.
     */
    public function cancelByAdmin(BackInStockSubscription $subscription): bool
    {
        return $this->cancelPendingSubscription($subscription);
    }

    /**
     * Định dạng nhãn ngắn gọn của biến thể (Màu / RAM / Bộ nhớ).
     */
    public function formatVariantLabel(ProductVariant $variant): string
    {
        $parts = array_values(array_filter([
            filled($variant->color_name) ? trim((string) $variant->color_name) : null,
            filled($variant->ram) ? trim((string) $variant->ram) : null,
            filled($variant->storage) ? trim((string) $variant->storage) : null,
        ]));

        if ($parts !== []) {
            return implode(' · ', $parts);
        }

        return filled($variant->sku) ? (string) $variant->sku : "Phiên bản #{$variant->id}";
    }

    private function cancelPendingSubscription(BackInStockSubscription $subscription): bool
    {
        return DB::transaction(function () use ($subscription): bool {
            $locked = BackInStockSubscription::query()
                ->whereKey($subscription->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null || $locked->status !== BackInStockSubscription::STATUS_PENDING) {
                return false;
            }

            $locked->forceFill([
                'status' => BackInStockSubscription::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ])->save();

            return true;
        });
    }

    /**
     * @param  Collection<int, BackInStockSubscription>  $subscriptions
     */
    private function dispatchNotifications(Collection $subscriptions): void
    {
        foreach ($subscriptions as $subscription) {
            try {
                Mail::to($subscription->email)->queue(new BackInStockNotificationMail($subscription));
            } catch (\Throwable $e) {
                Log::warning('Failed to queue back-in-stock email notification.', [
                    'subscription_id' => $subscription->id,
                    'product_variant_id' => $subscription->product_variant_id,
                    'exception' => $e->getMessage(),
                ]);
            }

            if ($subscription->user !== null) {
                try {
                    $subscription->user->notify(new BackInStockAvailableNotification($subscription));
                } catch (\Throwable $e) {
                    Log::warning('Failed to store back-in-stock database notification.', [
                        'subscription_id' => $subscription->id,
                        'user_id' => $subscription->user_id,
                        'exception' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    private function generateUniqueToken(): string
    {
        do {
            $token = Str::random(64);
        } while (BackInStockSubscription::query()->where('unsubscribe_token', $token)->exists());

        return $token;
    }
}
