<?php

namespace App\Observers;

use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\AdminOperationalNotification;
use App\Services\AdminNotificationService;
use App\Services\BackInStockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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

        $previousStock = (int) $variant->getOriginal('stock_quantity');
        $currentStock = (int) $variant->stock_quantity;

        if ($previousStock <= 0 && $currentStock > 0) {
            $variantId = (int) $variant->getKey();

            DB::afterCommit(static function () use ($variantId): void {
                try {
                    $freshVariant = ProductVariant::query()->with('product')->find($variantId);
                    if ($freshVariant !== null) {
                        app(BackInStockService::class)->notifyForVariant($freshVariant);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Failed to trigger back-in-stock notifications after variant restock.', [
                        'product_variant_id' => $variantId,
                        'exception' => $e->getMessage(),
                    ]);
                }
            });
        }

        if ($currentStock < self::LOW_STOCK_THRESHOLD) {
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
