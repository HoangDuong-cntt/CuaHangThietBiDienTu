<?php

namespace App\Console\Commands;

use App\Services\BackInStockService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class NotifyBackInStockSubscriptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory:notify-back-in-stock';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Quét các biến thể sản phẩm mới vừa có hàng trở lại và gửi thông báo tới khách hàng đang chờ.';

    public function handle(BackInStockService $backInStockService): int
    {
        if (! Schema::hasTable('back_in_stock_subscriptions')) {
            $this->warn('Bảng back_in_stock_subscriptions chưa tồn tại, bỏ qua.');

            return self::SUCCESS;
        }

        $stats = $backInStockService->notifyAllRestockedVariants();
        $variantsProcessed = (int) ($stats['variants_processed'] ?? 0);
        $notificationsSent = (int) ($stats['notifications_sent'] ?? 0);

        if ($notificationsSent > 0) {
            Log::info("[inventory:notify-back-in-stock] Đã gửi {$notificationsSent} thông báo có hàng lại cho {$variantsProcessed} biến thể.");
            $this->info("Đã gửi {$notificationsSent} thông báo có hàng lại cho {$variantsProcessed} biến thể.");
        } else {
            $this->info('Không có đăng ký chờ có hàng nào cần gửi thông báo.');
        }

        return self::SUCCESS;
    }
}
