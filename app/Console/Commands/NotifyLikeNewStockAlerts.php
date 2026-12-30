<?php

namespace App\Console\Commands;

use App\Models\StockAlertSubscription;
use App\Models\UsedDeviceUnit;
use App\Notifications\LikeNewStockAvailableNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class NotifyLikeNewStockAlerts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'likenew:notify-stock-alerts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Đối chiếu đăng ký nhận thông báo máy Like New với kho đang mở bán và gửi thông báo tự động.';

    public function handle(): int
    {
        if (! Schema::hasTable('stock_alert_subscriptions') || ! Schema::hasTable('used_device_units')) {
            $this->warn('Bảng stock_alert_subscriptions hoặc used_device_units chưa tồn tại, bỏ qua.');

            return self::SUCCESS;
        }

        $notifiedCount = 0;

        StockAlertSubscription::query()
            ->with(['product', 'user'])
            ->whereNull('notified_at')
            ->chunkById(100, function ($subscriptions) use (&$notifiedCount): void {
                foreach ($subscriptions as $subscription) {
                    if (! $subscription->product) {
                        continue;
                    }

                    $unitQuery = UsedDeviceUnit::query()
                        ->where('product_id', $subscription->product_id)
                        ->where('status', UsedDeviceUnit::STATUS_AVAILABLE)
                        ->where('is_published', true);

                    if (is_string($subscription->preferred_grade) && trim($subscription->preferred_grade) !== '') {
                        $unitQuery->where('cosmetic_grade', $subscription->preferred_grade);
                    }

                    if ($subscription->min_battery_health !== null) {
                        $unitQuery->where('battery_health_percent', '>=', (int) $subscription->min_battery_health);
                    }

                    $matchingUnit = $unitQuery
                        ->orderByDesc('battery_health_percent')
                        ->orderBy('selling_price')
                        ->first();

                    if (! $matchingUnit) {
                        continue;
                    }

                    if ($subscription->user !== null) {
                        $subscription->user->notify(
                            new LikeNewStockAvailableNotification($subscription->product, $matchingUnit)
                        );
                    }

                    $subscription->forceFill(['notified_at' => now()])->save();
                    $notifiedCount++;
                }
            });

        if ($notifiedCount > 0) {
            Log::info("[likenew:notify-stock-alerts] Đã gửi {$notifiedCount} thông báo có máy Like New phù hợp.");
            $this->info("Đã xử lý và gửi {$notifiedCount} thông báo có máy Like New phù hợp.");
        } else {
            $this->info('Không có đăng ký chờ máy Like New nào khớp kho mở bán hiện tại.');
        }

        return self::SUCCESS;
    }
}
