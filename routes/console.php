<?php

use App\Console\Commands\ActivateLoyaltyPoints;
use App\Console\Commands\ExpirePreorderWindows;
use App\Console\Commands\ExpireUnpaidOrders;
use App\Console\Commands\MaintainStudentVerifications;
use App\Console\Commands\NotifyBackInStockSubscriptions;
use App\Console\Commands\NotifyLikeNewStockAlerts;
use App\Console\Commands\PruneStaleData;
use App\Console\Commands\SendWarrantyAndInventoryReminders;
use App\Console\Commands\SyncCouponStatuses;
use App\Console\Commands\SyncMarketingSchedules;
use App\Console\Commands\SyncMarketingVideos;
use App\Console\Commands\SyncTechNews;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 1. Nhóm chu kỳ mỗi phút: đơn quá hạn, lịch khuyến mãi & điểm thưởng
Schedule::command(ExpireUnpaidOrders::class)
    ->everyMinute()
    ->withoutOverlapping(5)
    ->runInBackground();

Schedule::command(SyncMarketingSchedules::class)
    ->everyMinute()
    ->withoutOverlapping(5)
    ->runInBackground();

Schedule::command(ActivateLoyaltyPoints::class)
    ->everyMinute()
    ->withoutOverlapping(5)
    ->runInBackground();

// 2. Nhóm chu kỳ 5–30 phút: voucher, tin công nghệ, báo máy Like New & YouTube Shorts
Schedule::command(SyncCouponStatuses::class)
    ->everyFiveMinutes()
    ->withoutOverlapping(5)
    ->runInBackground();

Schedule::command(ExpirePreorderWindows::class)
    ->everyFiveMinutes()
    ->withoutOverlapping(5)
    ->runInBackground();

Schedule::command(NotifyBackInStockSubscriptions::class)
    ->everyFiveMinutes()
    ->withoutOverlapping(5)
    ->runInBackground();

Schedule::command(SyncTechNews::class)
    ->everyTenMinutes()
    ->withoutOverlapping(10)
    ->runInBackground();

Schedule::command(NotifyLikeNewStockAlerts::class)
    ->everyFifteenMinutes()
    ->withoutOverlapping(10)
    ->runInBackground();

Schedule::command(SyncMarketingVideos::class)
    ->everyThirtyMinutes()
    ->withoutOverlapping(15)
    ->runInBackground();

// 3. Nhóm bảo trì & chăm sóc khách hàng hằng ngày (Asia/Ho_Chi_Minh)
Schedule::command(PruneStaleData::class)
    ->dailyAt('03:00')
    ->withoutOverlapping(30)
    ->runInBackground();

Schedule::command(MaintainStudentVerifications::class)
    ->dailyAt('08:00')
    ->withoutOverlapping(30)
    ->runInBackground();

Schedule::command(SendWarrantyAndInventoryReminders::class)
    ->dailyAt('09:00')
    ->withoutOverlapping(30)
    ->runInBackground();
