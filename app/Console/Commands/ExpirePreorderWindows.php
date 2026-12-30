<?php

namespace App\Console\Commands;

use App\Services\PreorderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ExpirePreorderWindows extends Command
{
    protected $signature = 'preorders:expire-windows';

    protected $description = 'Đánh dấu hết hạn các suất đặt trước quá thời gian mua ưu tiên 24 giờ.';

    public function handle(PreorderService $preorderService): int
    {
        if (! Schema::hasTable('product_preorders')) {
            return self::SUCCESS;
        }

        $expired = $preorderService->expireElapsedWindows();

        if ($expired > 0) {
            $this->info("Đã cập nhật {$expired} suất đặt trước hết hạn quyền ưu tiên.");
        }

        return self::SUCCESS;
    }
}
