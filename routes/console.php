<?php

use App\Services\LoyaltyLedgerService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    $ledger = app(LoyaltyLedgerService::class);
    $ledger->activateDuePoints();
    $ledger->expireDuePoints();
})->name('loyalty-points-maintenance')->everyMinute()->withoutOverlapping();
