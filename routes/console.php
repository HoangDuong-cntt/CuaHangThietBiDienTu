<?php

use App\Console\Commands\ExpireUnpaidOrders;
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

Schedule::call(function (): void {
    $ledger = app(LoyaltyLedgerService::class);
    $ledger->activateDuePoints();
    $ledger->expireDuePoints();
})->name('loyalty-points-maintenance')->everyMinute()->withoutOverlapping();

Schedule::command('maintenance-reminders:dispatch')
    ->dailyAt('09:00')
    ->timezone('Asia/Ho_Chi_Minh')
    ->name('maintenance-reminder-dispatch')
    ->withoutOverlapping();
