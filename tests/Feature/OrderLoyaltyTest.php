<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\LoyaltyLedgerService;
use App\Services\OrderLoyaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderLoyaltyTest extends TestCase
{
    use RefreshDatabase;

    public function test_completed_order_earns_pending_points_from_net_item_payment_once(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 4)->setTime(10, 0));
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'subtotal' => 10000000,
            'discount_amount' => 1000000,
            'loyalty_discount_amount' => 1000000,
            'shipping_fee' => 50000,
            'total_amount' => 8050000,
            'status' => 'delivered',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
        ]);
        $this->actingAs($admin)
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'completed'])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $this->assertSame(800, app(OrderLoyaltyService::class)->awardCompletedOrder($order->fresh()));
        $this->assertSame(800, $user->loyaltyMembership()->value('pending_points'));
        $this->assertSame(0, $user->loyaltyMembership()->value('available_points'));
        $this->assertDatabaseHas('loyalty_point_transactions', [
            'loyalty_membership_id' => $user->loyaltyMembership()->value('id'),
            'order_id' => $order->id,
            'type' => 'earn_pending',
            'bucket' => 'pending',
            'points' => 800,
            'available_at' => now()->addDays(7)->toDateTimeString(),
        ]);

        $this->travelBack();
    }

    public function test_cancelled_order_refunds_spent_points_exactly_once(): void
    {
        $user = User::factory()->create();
        $ledger = app(LoyaltyLedgerService::class);
        $ledger->awardPending($user, 100, 'seed:earned', availableAt: now());
        $ledger->activateDuePoints();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
        ]);
        $ledger->redeem($user, 70, 'order:'.$order->id.':redeem', $order);

        $this->actingAs($user)->post(route('orders.cancel', $order->order_code), [
            'cancel_reason' => 'Khách đổi ý',
        ])->assertRedirect(route('orders.show', ['orderCode' => $order->order_code]));

        $ledger->refundOrderRedemptions($order);

        $this->assertSame(100, $user->loyaltyMembership()->value('available_points'));
        $this->assertDatabaseCount('loyalty_point_transactions', 5);
    }

    public function test_earned_points_expire_after_twelve_months(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 4)->setTime(10, 0));
        $user = User::factory()->create();
        $ledger = app(LoyaltyLedgerService::class);
        $ledger->awardPending($user, 45, 'order:expiry:earn', availableAt: now());
        $ledger->activateDuePoints();
        $this->travel(12)->months();

        $this->assertSame(45, $ledger->expireDuePoints());
        $this->assertSame(0, $user->loyaltyMembership()->value('available_points'));
        $this->assertSame(0, $ledger->expireDuePoints());
        $this->assertSame(0, (int) $user->loyaltyMembership()->firstOrFail()->transactions()
            ->where('bucket', 'available')
            ->sum('points'));

        $this->travelBack();
    }
}
