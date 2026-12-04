<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LoyaltyLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoyaltyPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_must_sign_in_to_view_the_loyalty_page(): void
    {
        $this->get(route('loyalty.show'))
            ->assertRedirect(route('login'));
    }

    public function test_member_sees_own_points_tier_and_history_only(): void
    {
        $member = User::factory()->create();
        $anotherMember = User::factory()->create();
        $ledger = app(LoyaltyLedgerService::class);
        $ledger->awardPending($member, 120, 'own:history', reason: 'Giao dịch riêng của tôi');
        $ledger->awardPending($anotherMember, 990, 'other:history', reason: 'Thông tin của người khác');

        $this->actingAs($member)
            ->get(route('loyalty.show'))
            ->assertOk()
            ->assertSee('Hội viên của tôi')
            ->assertSee('120')
            ->assertSee('Thành viên')
            ->assertSee('10.000.000')
            ->assertSee('Giao dịch riêng của tôi')
            ->assertDontSee('Thông tin của người khác')
            ->assertDontSee('990');
    }
}
