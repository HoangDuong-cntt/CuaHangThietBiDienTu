<?php

namespace App\Observers;

use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\AdminOperationalNotification;
use App\Services\AdminNotificationService;

class ProductVariantObserver
{
    private const LOW_STOCK_THRESHOLD = 10;

    public function __construct(
        private readonly AdminNotificationService $adminNotificationService,
    ) {}

    public function updated(ProductVariant $variant): void
    {
        if (! $variant->is_active || ! $variant->isDirty('stock_quantity')) {
            return;
        }

        if ((int) $variant->stock_quantity < self::LOW_STOCK_THRESHOLD) {
            $this->adminNotificationService->notifyLowStock($variant);

            return;
        }

        $this->markLowStockNotificationsRead($variant);
    }

    private function markLowStockNotificationsRead(ProductVariant $variant): void
    {
        User::query()
            ->whereIn('role', ['admin', 'staff'])
            ->where('is_active', true)
            ->get()
            ->each(fn (User $user) => $user->unreadNotifications()
                ->where('type', AdminOperationalNotification::class)
                ->where('data->category', 'inventory')
                ->where('data->event', 'low_stock')
                ->where('data->details.variant_id', $variant->getKey())
                ->update([
                    'read_at' => now(),
                    'updated_at' => now(),
                ]));
    }
}
