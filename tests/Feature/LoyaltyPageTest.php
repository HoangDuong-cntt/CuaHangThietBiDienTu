<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\LoyaltyLedgerService;
use App\Services\OrderLoyaltyService;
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
            ->assertSee('Điểm tích lũy không hết hạn')
            ->assertDontSee('Điểm sắp hết hạn')
            ->assertSee('Giao dịch riêng của tôi')
            ->assertDontSee('Thông tin của người khác')
            ->assertDontSee('990');
    }

    public function test_order_detail_displays_loyalty_summary_and_link_to_loyalty_page(): void
    {
        $member = User::factory()->create();
        $ledger = app(LoyaltyLedgerService::class);
        $ledger->awardPending($member, 500, 'seed:points', availableAt: now());
        $ledger->activateDuePoints();

        $pendingOrder = Order::factory()->create([
            'user_id' => $member->id,
            'subtotal' => 2500000,
            'discount_amount' => 0,
            'loyalty_discount_amount' => 500000,
            'shipping_fee' => 0,
            'total_amount' => 2000000,
            'status' => 'pending',
        ]);
        $ledger->redeem($member, 500, 'order:'.$pendingOrder->id.':redeem', $pendingOrder);

        $this->actingAs($member)
            ->get(route('orders.show', $pendingOrder->order_code))
            ->assertOk()
            ->assertSee('500 điểm')
            ->assertSee('-500.000 ₫')
            ->assertSee('+200 điểm')
            ->assertSee('Điểm được cộng ngay khi đơn hàng hoàn tất.')
            ->assertSee(route('loyalty.show'));

        $completedOrder = Order::factory()->create([
            'user_id' => $member->id,
            'subtotal' => 3000000,
            'discount_amount' => 0,
            'loyalty_discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 3000000,
            'status' => 'completed',
            'completed_at' => now(),
        ]);
        app(OrderLoyaltyService::class)->awardCompletedOrder($completedOrder);

        $this->actingAs($member)
            ->get(route('orders.show', $completedOrder->order_code))
            ->assertOk()
            ->assertSee('+300 điểm')
            ->assertSee('Đã ghi nhận');
    }
}
