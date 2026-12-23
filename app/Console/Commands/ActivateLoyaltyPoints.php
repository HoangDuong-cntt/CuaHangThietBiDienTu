<?php

namespace App\Console\Commands;

use App\Services\LoyaltyLedgerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ActivateLoyaltyPoints extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'loyalty:activate-points';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kích hoạt các giao dịch điểm thưởng hội viên đã đến hạn.';

    /**
     * Execute the console command.
     */
    public function handle(LoyaltyLedgerService $ledger): int
    {
        if (! Schema::hasTable('loyalty_point_transactions')) {
            $this->warn('Bảng loyalty_point_transactions chưa tồn tại, bỏ qua kích hoạt điểm.');

            return self::SUCCESS;
        }

        $activated = $ledger->activateDuePoints();
        $count = $activated->count();

        if ($count > 0) {
            Log::info("[loyalty:activate-points] Đã kích hoạt {$count} giao dịch điểm thưởng hội viên.");
            $this->info("Đã kích hoạt {$count} giao dịch điểm thưởng hội viên đến hạn.");
        } else {
            $this->info('Không có giao dịch điểm thưởng nào đến hạn kích hoạt.');
        }

        return self::SUCCESS;
    }
}
