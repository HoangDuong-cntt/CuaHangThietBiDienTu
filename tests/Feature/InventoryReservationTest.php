<?php

namespace Tests\Feature;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Cart;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\OrderInventoryReservationService;
use App\Services\PaymentSettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InventoryReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reservation_expiry_matches_the_payment_method_policy(): void
    {
        $this->travelTo(now()->startOfSecond());

        foreach ([
            'vnpay' => 15,
            'bank_transfer' => 15,
            'cod' => 1440,
        ] as $paymentMethod => $expectedMinutes) {
            $variant = ProductVariant::factory()->create(['stock_quantity' => 5]);
            $order = Order::factory()->create(['payment_method' => $paymentMethod]);
            $order->items()->create([
                'product_variant_id' => $variant->id,
                'product_name' => $variant->product->name,
                'quantity' => 2,
                'unit_price' => 12000000,
                'total_price' => 24000000,
            ]);

            app(OrderInventoryReservationService::class)->reserve($order);

            $this->assertSame(
                now()->addMinutes($expectedMinutes)->timestamp,
                $order->fresh()->inventory_reservation_expires_at->timestamp,
            );
            $this->assertSame('reserved', $order->fresh()->inventory_reservation_status);
            $this->assertSame(3, $variant->fresh()->stock_quantity);
        }
    }

    public function test_checkout_reserves_stock_and_displays_the_reservation_deadline(): void
    {
        Mail::fake();

        $variant = ProductVariant::factory()->create(['stock_quantity' => 5]);
        $branch = Branch::query()->where('is_default', true)->firstOrFail();
        BranchInventory::query()->create([
            'branch_id' => $branch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 5,
        ]);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($user)->post(route('checkout.store'), [
            'receiver_name' => 'Nguyen Van A',
            'receiver_phone' => '0900000000',
            'province' => 'TP HCM',
            'district' => 'Quan 1',
            'ward' => 'Ben Nghe',
            'street_address' => '1 Nguyen Hue',
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
        ]);
        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('orders.show', ['orderCode' => $order->order_code]));
        $this->assertSame('reserved', $order->inventory_reservation_status);
        $this->assertSame(3, $variant->fresh()->stock_quantity);

        $this->actingAs($user)
            ->get(route('orders.show', ['orderCode' => $order->order_code]))
            ->assertOk()
            ->assertSee('Hàng được giữ đến')
            ->assertSee($order->inventory_reservation_expires_at->format('d/m/Y H:i'));
    }

    public function test_expiration_command_cancels_orders_and_releases_stock_once(): void
    {
        Mail::fake();

        $variant = ProductVariant::factory()->create(['stock_quantity' => 3]);
        $order = Order::factory()->create([
            'payment_method' => 'vnpay',
            'inventory_reservation_status' => 'reserved',
            'inventory_reservation_expires_at' => now()->subMinute(),
        ]);
        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'quantity' => 2,
            'unit_price' => 12000000,
            'total_price' => 24000000,
        ]);
        $transaction = PaymentTransaction::query()->create([
            'order_id' => $order->id,
            'transaction_ref' => 'EXPIRED-ORDER-TRANSACTION',
            'gateway' => 'vnpay',
            'amount' => $order->total_amount,
            'status' => 'pending',
        ]);

        $this->artisan('orders:expire-unpaid')
            ->assertExitCode(0);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled',
            'inventory_reservation_status' => 'released',
        ]);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock_quantity' => 5,
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $transaction->id,
            'status' => 'expired',
        ]);

        $this->artisan('orders:expire-unpaid')
            ->assertExitCode(0);

        $this->assertSame(5, $variant->fresh()->stock_quantity);
        Mail::assertQueued(OrderStatusUpdatedMail::class, 1);
    }

    public function test_customer_cancellation_restores_stock_to_the_order_branch(): void
    {
        Mail::fake();

        $branch = Branch::query()->create([
            'code' => 'TEST-BRANCH',
            'name' => 'Test branch',
            'phone' => '0900000000',
            'province' => 'Tỉnh Khánh Hòa',
            'ward' => 'Phường Bắc Nha Trang',
            'street_address' => '02 Nguyễn Đình Chiểu',
            'is_default' => true,
            'is_active' => true,
        ]);
        $variant = ProductVariant::factory()->create(['stock_quantity' => 3]);
        BranchInventory::query()->create([
            'branch_id' => $branch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 3,
        ]);
        $order = Order::factory()->create([
            'branch_id' => $branch->id,
            'inventory_reservation_status' => 'reserved',
            'inventory_reservation_expires_at' => now()->addDay(),
        ]);
        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'quantity' => 2,
            'unit_price' => 12000000,
            'total_price' => 24000000,
        ]);

        $this->actingAs($order->user)
            ->post(route('orders.cancel', $order->order_code), [
                'cancel_reason' => 'Khách đổi ý',
            ])
            ->assertRedirect(route('orders.show', ['orderCode' => $order->order_code]));

        $this->assertSame(
            5,
            BranchInventory::query()
                ->where('branch_id', $branch->id)
                ->where('product_variant_id', $variant->id)
                ->value('stock_quantity'),
        );
        $this->assertSame(5, $variant->fresh()->stock_quantity);
        $this->assertSame('released', $order->fresh()->inventory_reservation_status);
    }

    public function test_late_online_payment_is_recorded_for_refund_without_reconfirming_order(): void
    {
        Mail::fake();

        $variant = ProductVariant::factory()->create(['stock_quantity' => 3]);
        $order = Order::factory()->create([
            'payment_method' => 'momo',
            'inventory_reservation_status' => 'reserved',
            'inventory_reservation_expires_at' => now()->subMinute(),
        ]);
        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'quantity' => 2,
            'unit_price' => 12000000,
            'total_price' => 24000000,
        ]);
        $transaction = PaymentTransaction::query()->create([
            'order_id' => $order->id,
            'transaction_ref' => 'LATE-ONLINE-TRANSACTION',
            'gateway' => 'momo',
            'amount' => $order->total_amount,
            'status' => 'expired',
        ]);

        app(PaymentSettlementService::class)->markPaid(
            (int) $transaction->id,
            ['transaction_id' => 'gateway-transaction'],
            'MoMo thanh toán thành công.',
        );

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled',
            'payment_status' => 'refund_pending',
            'inventory_reservation_status' => 'released',
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $transaction->id,
            'status' => 'success',
        ]);
        $this->assertSame(5, $variant->fresh()->stock_quantity);
        Mail::assertQueued(OrderStatusUpdatedMail::class, 1);
    }

    public function test_successful_online_payment_commits_the_reservation(): void
    {
        Mail::fake();

        $variant = ProductVariant::factory()->create(['stock_quantity' => 3]);
        $order = Order::factory()->create([
            'payment_method' => 'momo',
            'inventory_reservation_status' => 'reserved',
            'inventory_reservation_expires_at' => now()->addMinutes(15),
        ]);
        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'quantity' => 2,
            'unit_price' => 12000000,
            'total_price' => 24000000,
        ]);
        $transaction = PaymentTransaction::query()->create([
            'order_id' => $order->id,
            'transaction_ref' => 'ONLINE-SETTLEMENT-TRANSACTION',
            'gateway' => 'momo',
            'amount' => $order->total_amount,
            'status' => 'pending',
        ]);

        app(PaymentSettlementService::class)->markPaid(
            (int) $transaction->id,
            ['transaction_id' => 'gateway-transaction'],
            'MoMo thanh toán thành công.',
        );

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'inventory_reservation_status' => 'committed',
            'inventory_reservation_expires_at' => null,
        ]);
        $this->assertSame(3, $variant->fresh()->stock_quantity);
    }
}
