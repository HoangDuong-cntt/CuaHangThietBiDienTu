<?php

namespace Tests\Feature;

use App\Models\LoyaltyPointAllocation;
use App\Models\User;
use App\Services\LoyaltyLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoyaltyLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_points_activate_once_and_redemption_uses_oldest_points_first(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 4)->setTime(10, 0));
        $user = User::factory()->create();
        $ledger = app(LoyaltyLedgerService::class);
        $firstPending = $ledger->awardPending($user, 100, 'order:1:earn', availableAt: now());
        $secondPending = $ledger->awardPending($user, 80, 'order:2:earn', availableAt: now());

        $this->assertSame($firstPending->id, $ledger->awardPending($user, 100, 'order:1:earn', availableAt: now())->id);
        $this->assertCount(2, $ledger->activateDuePoints());
        $this->assertCount(0, $ledger->activateDuePoints());

        $debit = $ledger->redeem($user, 130, 'order:3:redeem');
        $allocations = LoyaltyPointAllocation::query()
            ->where('debit_transaction_id', $debit->id)
            ->orderBy('id')
            ->get();
        $membership = $user->loyaltyMembership()->firstOrFail();

        $this->assertSame(0, $membership->fresh()->pending_points);
        $this->assertSame(50, $membership->fresh()->available_points);
        $this->assertSame(2, $allocations->count());
        $this->assertSame(100, $allocations[0]->points);
        $this->assertSame(100, $allocations[0]->creditTransaction->points);
        $this->assertSame(30, $allocations[1]->points);
        $this->assertSame(80, $secondPending->points);
        $this->assertSame(50, (int) $membership->transactions()->sum('points'));
        $this->assertDatabaseHas('loyalty_point_transactions', [
            'id' => $debit->id,
            'type' => 'redeem',
            'points' => -130,
        ]);

        $this->travelBack();
    }

    public function test_legacy_expiration_dates_do_not_block_redemption(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 4)->setTime(10, 0));
        $user = User::factory()->create();
        $ledger = app(LoyaltyLedgerService::class);
        $ledger->awardPending($user, 100, 'legacy:earn', availableAt: now());
        $ledger->activateDuePoints();

        $user->loyaltyMembership()
            ->firstOrFail()
            ->transactions()
            ->where('type', 'earn')
            ->firstOrFail()
            ->update(['expires_at' => now()->subDay()]);

        $this->travel(13)->months();
        $ledger->redeem($user, 100, 'legacy:redeem');

        $this->assertSame(0, $user->loyaltyMembership()->value('available_points'));

        $this->travelBack();
    }
}
