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

    public function test_completed_order_earns_available_points_from_net_item_payment_once(): void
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
        $this->assertSame(0, $user->loyaltyMembership()->value('pending_points'));
        $this->assertSame(800, $user->loyaltyMembership()->value('available_points'));
        $this->assertDatabaseHas('loyalty_point_transactions', [
            'loyalty_membership_id' => $user->loyaltyMembership()->value('id'),
            'order_id' => $order->id,
            'type' => 'earn',
            'bucket' => 'available',
            'points' => 800,
            'available_at' => null,
            'expires_at' => null,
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
        $this->assertDatabaseHas('loyalty_point_transactions', [
            'loyalty_membership_id' => $user->loyaltyMembership()->value('id'),
            'order_id' => $order->id,
            'type' => 'refund',
            'points' => 70,
            'expires_at' => null,
        ]);
        $this->assertDatabaseCount('loyalty_point_transactions', 5);
    }

    public function test_earned_points_do_not_expire_and_remain_redeemable(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 4)->setTime(10, 0));
        $user = User::factory()->create();
        $ledger = app(LoyaltyLedgerService::class);
        $ledger->awardPending($user, 45, 'order:expiry:earn', availableAt: now());
        $ledger->activateDuePoints();

        $this->assertDatabaseHas('loyalty_point_transactions', [
            'loyalty_membership_id' => $user->loyaltyMembership()->value('id'),
            'type' => 'earn',
            'bucket' => 'available',
            'points' => 45,
            'expires_at' => null,
        ]);

        $this->travel(13)->months();

        $ledger->redeem($user, 45, 'order:after-one-year:redeem');

        $this->assertSame(0, $user->loyaltyMembership()->value('available_points'));

        $this->travelBack();
    }

    public function test_confirming_order_awards_available_points_immediately_without_double_award_on_completion(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 4)->setTime(10, 0));
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'subtotal' => 5000000,
            'discount_amount' => 0,
            'loyalty_discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 5000000,
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'confirmed'])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $this->assertSame(0, $user->loyaltyMembership()->value('pending_points'));
        $this->assertSame(500, $user->loyaltyMembership()->value('available_points'));
        $this->assertDatabaseHas('loyalty_point_transactions', [
            'loyalty_membership_id' => $user->loyaltyMembership()->value('id'),
            'order_id' => $order->id,
            'type' => 'earn',
            'bucket' => 'available',
            'points' => 500,
        ]);

        // Transitioning through shipping -> delivered -> completed must not double-award points.
        $this->actingAs($admin)
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'shipping']);
        $this->actingAs($admin)
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'delivered']);
        $this->actingAs($admin)
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'completed']);

        $this->assertSame(500, $user->loyaltyMembership()->value('available_points'));
        $this->assertSame(1, $user->loyaltyMembership()->first()->transactions()->where('order_id', $order->id)->where('type', 'earn')->count());

        $this->travelBack();
    }

    public function test_bulk_confirming_orders_awards_available_points_immediately(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'subtotal' => 3000000,
            'discount_amount' => 0,
            'loyalty_discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 3000000,
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.orders.bulk-confirm'), [
                'order_ids' => [$order->id],
            ])
            ->assertRedirect();

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame(0, $user->loyaltyMembership()->value('pending_points'));
        $this->assertSame(300, $user->loyaltyMembership()->value('available_points'));
    }
}
