<?php

use App\Console\Commands\ActivateLoyaltyPoints;
use App\Console\Commands\ExpireUnpaidOrders;
use App\Console\Commands\SyncMarketingSchedules;
use App\Console\Commands\SyncTechNews;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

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

Schedule::command(SyncTechNews::class)
    ->everyTenMinutes()
    ->withoutOverlapping(10)
    ->runInBackground();
