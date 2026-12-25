<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Notifications\WarrantyExpiryReminderNotification;
use App\Services\AdminNotificationService;
use App\Services\InventoryAlertService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SendWarrantyAndInventoryReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'warranty:send-expiry-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Gửi thông báo nhắc thiết bị sắp hết hạn bảo hành (30/7 ngày) và tổng hợp cảnh báo tồn kho thấp mỗi sáng.';

    public function handle(
        InventoryAlertService $inventoryAlertService,
        AdminNotificationService $adminNotificationService,
    ): int {
        $warrantyNotified = 0;

        if (Schema::hasTable('devices')) {
            $today = now()->startOfDay();

            foreach ([30, 7] as $daysRemaining) {
                $targetDate = $today->copy()->addDays($daysRemaining)->toDateString();

                Device::query()
                    ->with(['user', 'variant.product'])
                    ->whereNotNull('user_id')
                    ->whereNull('locked_at')
                    ->whereDate('warranty_expires_at', $targetDate)
                    ->chunkById(100, function ($devices) use ($daysRemaining, &$warrantyNotified): void {
                        foreach ($devices as $device) {
                            if (! $device->user) {
                                continue;
                            }

                            $cacheKey = "warranty_expiry_reminded:{$device->id}:{$daysRemaining}d";
                            if (! Cache::add($cacheKey, 1, now()->addDays(15))) {
                                continue;
                            }

                            $device->user->notify(new WarrantyExpiryReminderNotification($device, $daysRemaining));
                            $warrantyNotified++;
                        }
                    });
            }
        }

        // Tổng hợp cảnh báo tồn kho thấp đầu ngày gửi nhân viên Kho (1 lần / ngày)
        $digestSent = false;
        if (Schema::hasTable('product_variants')) {
            $digestKey = 'inventory_daily_digest_sent:'.now()->toDateString();
            $summary = $inventoryAlertService->getCachedSummary();
            $outOfStock = (int) ($summary['out_of_stock'] ?? 0);
            $lowStock = (int) ($summary['critical'] ?? 0) + (int) ($summary['low'] ?? 0);

            if (($outOfStock > 0 || $lowStock > 0) && Cache::add($digestKey, 1, now()->endOfDay())) {
                $adminNotificationService->dailyLowStockDigest($outOfStock, $lowStock);
                $digestSent = true;
            }
        }

        if ($warrantyNotified > 0 || $digestSent) {
            Log::info('[warranty:send-expiry-reminders] Hoàn tất nhắc bảo hành & tổng hợp kho.', [
                'warranty_reminders' => $warrantyNotified,
                'inventory_digest_sent' => $digestSent,
            ]);
        }

        $this->info("Đã gửi {$warrantyNotified} nhắc bảo hành sắp hết hạn; tổng hợp kho đầu ngày: ".($digestSent ? 'đã gửi' : 'không cần gửi').'.');

        return self::SUCCESS;
    }
}
