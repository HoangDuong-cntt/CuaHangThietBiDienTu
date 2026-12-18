<?php

use App\Console\Commands\ExpireUnpaidOrders;
use App\Console\Commands\SyncMarketingSchedules;
use App\Console\Commands\SyncTechNews;
use App\Services\LoyaltyLedgerService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(ExpireUnpaidOrders::class)
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command(SyncMarketingSchedules::class)
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command(SyncTechNews::class)
    ->everyTenMinutes()
    ->withoutOverlapping();

Schedule::call(function (): void {
    $ledger = app(LoyaltyLedgerService::class);
    $ledger->activateDuePoints();
})->name('loyalty-points-maintenance')->everyMinute()->withoutOverlapping();
