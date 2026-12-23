<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
use App\Services\LoyaltyLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_detail_cart_coupon_and_vnpay_sandbox_checkout_flow(): void
    {
        Mail::fake();
        config([
            'services.vnpay.tmn_code' => 'TEST-MERCHANT',
            'services.vnpay.hash_secret' => 'TEST-SANDBOX-SECRET',
            'services.vnpay.payment_url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
            'services.vnpay.return_url' => 'https://example.test/payments/vnpay/return',
        ]);

        $variant = $this->createVariant(stock: 5);
        $product = $variant->product;
        $user = User::factory()->create();
        $coupon = Coupon::query()->create([
            'code' => 'TESTFLOW50',
            'discount_type' => 'fixed_amount',
            'discount_value' => 50000,
            'min_order_amount' => 0,
            'usage_limit' => 5,
            'usage_limit_per_user' => 1,
            'used_count' => 0,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee($product->name);

        $this->postJson(route('cart.add'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertOk();

        $this->actingAs($user)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee($product->name);

        $this->post(route('checkout.coupon.apply'), ['coupon_code' => $coupon->code])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHas('checkout.coupon_code', $coupon->code);

        $this->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('Giảm giá · '.$coupon->code);

        $response = $this->post(route('checkout.store'), [
            'receiver_name' => 'TEST Customer',
            'receiver_phone' => '0901234567',
            'province' => 'TP HCM',
            'district' => 'Quan 1',
            'ward' => 'Ben Nghe',
            'street_address' => 'TEST 01 Nguyen Hue',
            'shipping_method' => 'standard',
            'payment_method' => 'vnpay',
        ]);
        $response->assertStatus(302);
        $order = Order::query()->sole();
        $paymentTransaction = $order->paymentTransactions()->sole();
        $paymentUrl = (string) $response->headers->get('Location');

        $this->assertStringStartsWith('https://sandbox.vnpayment.vn/', $paymentUrl);
        $this->assertStringContainsString('vnp_SecureHash=', $paymentUrl);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_method' => 'vnpay',
            'payment_status' => 'unpaid',
            'coupon_id' => $coupon->id,
            'discount_amount' => 50000,
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $paymentTransaction->id,
            'gateway' => 'vnpay',
            'amount' => $order->total_amount,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('branch_inventories', [
            'branch_id' => $order->branch_id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 4,
        ]);
        Mail::assertQueued(OrderConfirmationMail::class, 1);
        $this->assertFalse(session()->has('checkout.coupon_code'));
    }

    public function test_guest_can_add_a_variant_to_the_session_cart(): void
    {
        $variant = $this->createVariant(stock: 5);

        $this->postJson(route('cart.add'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('cart_count', 2);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee($variant->product->name)
            ->assertSee('24.000.000');
    }

    public function test_guest_can_update_and_remove_a_session_cart_item_with_ajax(): void
    {
        $variant = $this->createVariant(stock: 5);

        $this->postJson(route('cart.add'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertOk();

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('data-auto-cart-update', false)
            ->assertDontSee('>Cập nhật</button>', false);

        $this->patchJson(route('cart.items.update', $variant->id), [
            'quantity' => 3,
        ])
            ->assertOk()
            ->assertJsonPath('cart_count', 3)
            ->assertJsonPath('subtotal', '36000000.00')
            ->assertJsonPath('line_totals.'.$variant->id, '36000000.00');

        $this->deleteJson(route('cart.items.destroy', $variant->id))
            ->assertOk()
            ->assertJsonPath('cart_count', 0)
            ->assertJsonPath('subtotal', '0.00');
    }

    public function test_guest_cart_is_merged_into_the_signed_in_users_database_cart(): void
    {
        $variant = $this->createVariant(stock: 5);
        $user = User::factory()->create();

        $this->postJson(route('cart.add'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertOk();

        $this->actingAs($user)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee($variant->product->name);

        $this->assertDatabaseHas('cart_items', [
            'cart_id' => Cart::query()->where('user_id', $user->id)->value('id'),
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
    }

    public function test_checkout_prefills_and_dims_fields_for_the_selected_saved_address(): void
    {
        $variant = $this->createVariant(stock: 5);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $address = UserAddress::query()->create([
            'user_id' => $user->id,
            'receiver_name' => 'Nguyen Van A',
            'receiver_phone' => '0900000000',
            'province' => 'TP HCM',
            'district' => 'Quan 1',
            'ward' => 'Ben Nghe',
            'street_address' => '1 Nguyen Hue',
            'is_default' => true,
        ]);

        $this->actingAs($user)
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('value="'.$address->id.'"', false)
            ->assertSee('data-receiver-name="Nguyen Van A"', false)
            ->assertSee('data-receiver-phone="0900000000"', false)
            ->assertSee('data-street-address="1 Nguyen Hue"', false)
            ->assertSee('data-province="TP HCM"', false)
            ->assertSee('input.disabled = usingSaved', false)
            ->assertSee("classList.toggle('opacity-50', usingSaved)", false);
    }

    public function test_checkout_places_order_and_decrements_stock_transactionally(): void
    {
        Mail::fake();

        $variant = $this->createVariant(stock: 5);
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
            'shipping_method' => 'express',
            'payment_method' => 'cod',
        ]);

        $response->assertSessionHasNoErrors();

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('orders.show', ['orderCode' => $order->order_code]));
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock_quantity' => 3,
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
            'total_price' => 24000000,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'inventory_reservation_status' => 'reserved',
        ]);
        $reservedOrder = $order->fresh();
        $this->assertGreaterThan(now()->addHours(23)->timestamp, $reservedOrder->inventory_reservation_expires_at->timestamp);
        $this->assertLessThan(now()->addHours(25)->timestamp, $reservedOrder->inventory_reservation_expires_at->timestamp);
        $this->actingAs($user)
            ->get(route('orders.show', ['orderCode' => $order->order_code]))
            ->assertOk()
            ->assertSee('Hàng được giữ đến')
            ->assertSee($reservedOrder->inventory_reservation_expires_at->format('d/m/Y H:i'));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'shipping_method' => 'Nhanh',
            'shipping_fee' => 15000,
            'total_amount' => 24015000,
        ]);
        $this->assertSame(
            (int) $variant->product->warranty_months,
            (int) $order->items()->sole()->warranty_months_snapshot,
        );
        $this->assertDatabaseMissing('cart_items', ['cart_id' => $cart->id]);
        Mail::assertQueued(OrderConfirmationMail::class);
    }

    public function test_checkout_redeems_points_and_applies_the_discount_to_the_order_total(): void
    {
        Mail::fake();
        $variant = $this->createVariant(stock: 5);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $ledger = app(LoyaltyLedgerService::class);
        $ledger->awardPending($user, 1000, 'seed:checkout-points', availableAt: now());
        $ledger->activateDuePoints();
        $coupon = Coupon::query()->create([
            'code' => 'LOYALTY10',
            'discount_type' => 'fixed_amount',
            'discount_value' => 100000,
            'min_order_amount' => 0,
            'usage_limit' => 5,
            'usage_limit_per_user' => 1,
            'used_count' => 0,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('checkout.coupon.apply'), ['coupon_code' => $coupon->code])
            ->assertRedirect(route('checkout.create'));

        $this->actingAs($user)
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('Đổi điểm hội viên')
            ->assertSee('data-max-points="1000"', false)
            ->assertSee('data-points-toggle', false);

        $this->actingAs($user)->post(route('checkout.store'), [
            'receiver_name' => 'Nguyen Van A',
            'receiver_phone' => '0900000000',
            'province' => 'TP HCM',
            'district' => 'Quan 1',
            'ward' => 'Ben Nghe',
            'street_address' => '1 Nguyen Hue',
            'shipping_method' => 'express',
            'payment_method' => 'cod',
            'points_to_use' => 500,
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('50000.00', $order->loyalty_discount_amount);
        $this->assertSame('100000.00', $order->discount_amount);
        $this->assertSame('11865000.00', $order->total_amount);
        $this->assertSame(500, $user->loyaltyMembership()->value('available_points'));
        $this->assertDatabaseHas('loyalty_point_transactions', [
            'order_id' => $order->id,
            'type' => 'redeem',
            'points' => -500,
        ]);
    }

    public function test_checkout_rejects_points_above_the_ten_percent_order_limit(): void
    {
        $variant = $this->createVariant(stock: 5);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $ledger = app(LoyaltyLedgerService::class);
        $ledger->awardPending($user, 20000, 'seed:checkout-limit', availableAt: now());
        $ledger->activateDuePoints();

        $this->actingAs($user)
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyen Van A',
                'receiver_phone' => '0900000000',
                'province' => 'TP HCM',
                'district' => 'Quan 1',
                'ward' => 'Ben Nghe',
                'street_address' => '1 Nguyen Hue',
                'shipping_method' => 'standard',
                'payment_method' => 'cod',
                'points_to_use' => 20000,
            ])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors('points_to_use');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(20000, $user->loyaltyMembership()->value('available_points'));
    }

    public function test_checkout_calculates_five_percent_redemption_per_item_and_records_item_points(): void
    {
        $variantA = $this->createVariant(stock: 5);
        $variantA->update(['price' => 19500]);
        $variantB = $this->createVariant(stock: 5);
        $variantB->update(['price' => 19500]);

        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variantA->id,
            'quantity' => 1,
        ]);
        $cart->items()->create([
            'product_variant_id' => $variantB->id,
            'quantity' => 1,
        ]);

        $ledger = app(LoyaltyLedgerService::class);
        $ledger->awardPending($user, 500, 'seed:per-item-cap', availableAt: now());
        $ledger->activateDuePoints();

        // 19,500 * 5% = 975 VND => 9 points per item, summed to 18 points (not 19 from 39,000).
        $this->actingAs($user)
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('data-max-points="18"', false)
            ->assertSee('data-points-toggle', false)
            ->assertSee('Dùng 18 điểm hội viên');

        $this->actingAs($user)
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyen Van A',
                'receiver_phone' => '0900000000',
                'province' => 'TP HCM',
                'district' => 'Quan 1',
                'ward' => 'Ben Nghe',
                'street_address' => '1 Nguyen Hue',
                'shipping_method' => 'standard',
                'payment_method' => 'cod',
                'points_to_use' => 19,
            ])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors('points_to_use');

        $this->actingAs($user)
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyen Van A',
                'receiver_phone' => '0900000000',
                'province' => 'TP HCM',
                'district' => 'Quan 1',
                'ward' => 'Ben Nghe',
                'street_address' => '1 Nguyen Hue',
                'shipping_method' => 'standard',
                'payment_method' => 'cod',
                'points_to_use' => 18,
            ])
            ->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('1800.00', $order->loyalty_discount_amount);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_variant_id' => $variantA->id,
            'loyalty_points_used' => 9,
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_variant_id' => $variantB->id,
            'loyalty_points_used' => 9,
        ]);
    }

    public function test_checkout_rejects_redeeming_pending_points_or_exceeding_available_balance(): void
    {
        $variant = $this->createVariant(stock: 5);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $ledger = app(LoyaltyLedgerService::class);
        $ledger->awardPending($user, 1000, 'seed:pending-only', availableAt: now()->addDays(7));

        $this->actingAs($user)
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyen Van A',
                'receiver_phone' => '0900000000',
                'province' => 'TP HCM',
                'district' => 'Quan 1',
                'ward' => 'Ben Nghe',
                'street_address' => '1 Nguyen Hue',
                'shipping_method' => 'standard',
                'payment_method' => 'cod',
                'points_to_use' => 100,
            ])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors('points_to_use');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1000, $user->loyaltyMembership()->value('pending_points'));
        $this->assertSame(0, $user->loyaltyMembership()->value('available_points'));
    }

    public function test_checkout_applies_a_coupon_and_records_its_discount_on_the_order(): void
    {
        Mail::fake();

        $variant = $this->createVariant(stock: 5);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
        $coupon = Coupon::query()->create([
            'code' => 'SAVE50',
            'discount_type' => 'fixed_amount',
            'discount_value' => 50000,
            'min_order_amount' => 200000,
            'usage_limit' => 5,
            'usage_limit_per_user' => 1,
            'used_count' => 0,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->from(route('checkout.create'))
            ->post(route('checkout.coupon.apply'), ['coupon_code' => 'save50'])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHas('checkout.coupon_code', 'SAVE50');

        $this->actingAs($user)
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('Mã voucher ưu đãi')
            ->assertSee('Giảm giá · SAVE50')
            ->assertSee('-50.000 ₫');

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
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'coupon_id' => $coupon->id,
            'subtotal' => 24000000,
            'discount_amount' => 50000,
            'total_amount' => 23950000,
        ]);
        $this->assertDatabaseHas('coupons', [
            'id' => $coupon->id,
            'used_count' => 1,
        ]);
        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
        ]);
        $this->assertFalse(session()->has('checkout.coupon_code'));
    }

    public function test_checkout_rejects_an_invalid_coupon_code(): void
    {
        $variant = $this->createVariant(stock: 5);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->from(route('checkout.create'))
            ->post(route('checkout.coupon.apply'), ['coupon_code' => 'NOTREAL'])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors('coupon_code');

        $this->assertFalse(session()->has('checkout.coupon_code'));
    }

    public function test_checkout_revalidates_coupon_before_creating_order(): void
    {
        $variant = $this->createVariant(stock: 5);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $coupon = Coupon::query()->create([
            'code' => 'DISABLE10',
            'discount_type' => 'fixed_amount',
            'discount_value' => 50000,
            'min_order_amount' => 0,
            'usage_limit' => 5,
            'usage_limit_per_user' => 1,
            'used_count' => 0,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('checkout.coupon.apply'), ['coupon_code' => $coupon->code])
            ->assertRedirect(route('checkout.create'));

        $coupon->update(['is_active' => false]);

        $this->actingAs($user)
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyen Van A',
                'receiver_phone' => '0900000000',
                'province' => 'TP HCM',
                'district' => 'Quan 1',
                'ward' => 'Ben Nghe',
                'street_address' => '1 Nguyen Hue',
                'shipping_method' => 'standard',
                'payment_method' => 'cod',
            ])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors('coupon_code');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('coupon_usages', 0);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock_quantity' => 5,
        ]);
    }

    public function test_checkout_displays_the_available_shipping_methods_and_fees(): void
    {
        $variant = $this->createVariant(stock: 5);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('data-card-label', false)
            ->assertSee('Tiêu chuẩn')
            ->assertSee('Nhanh')
            ->assertSee('Hỏa tốc')
            ->assertSee('data-card-fee', false);
    }

    public function test_checkout_rejects_an_unavailable_shipping_method(): void
    {
        $variant = $this->createVariant(stock: 5);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyen Van A',
                'receiver_phone' => '0900000000',
                'province' => 'TP HCM',
                'district' => 'Quan 1',
                'ward' => 'Ben Nghe',
                'street_address' => '1 Nguyen Hue',
                'shipping_method' => 'free',
                'payment_method' => 'cod',
            ])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors('shipping_method');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock_quantity' => 5,
        ]);
    }

    public function test_checkout_does_not_create_order_or_decrement_stock_when_quantity_exceeds_stock(): void
    {
        $variant = $this->createVariant(stock: 1);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user)
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyen Van A',
                'receiver_phone' => '0900000000',
                'province' => 'TP HCM',
                'district' => 'Quan 1',
                'ward' => 'Ben Nghe',
                'street_address' => '1 Nguyen Hue',
                'shipping_method' => 'standard',
                'payment_method' => 'cod',
            ])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock_quantity' => 1,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
    }

    private function createVariant(int $stock): ProductVariant
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'SmartTech Phone',
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 12000000,
            'stock_quantity' => $stock,
        ]);

        $defaultBranch = Branch::query()->where('is_default', true)->firstOrFail();
        BranchInventory::query()->create([
            'branch_id' => $defaultBranch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => $stock,
            'low_stock_threshold' => 1,

        ]);

        return $variant;
    }

    public function test_checkout_returns_vietnamese_validation_messages_when_address_fields_are_missing(): void
    {
        $variant = $this->createVariant(stock: 5);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($user)
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyen Van A',
                'receiver_phone' => '0900000000',
                'province' => '',
                'district' => '',
                'ward' => '',
                'street_address' => '',
                'shipping_method' => 'standard',
                'payment_method' => 'cod',
            ]);

        $response->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors([
                'street_address' => 'Vui lòng nhập địa chỉ cụ thể (số nhà, tên đường).',
                'ward' => 'Vui lòng nhập phường / xã.',
                'province' => 'Vui lòng nhập tỉnh / thành phố.',
            ]);
    }

    public function test_checkout_preserves_loyalty_toggle_and_clamps_to_new_cap_after_applying_coupon(): void
    {
        $variant = $this->createVariant(stock: 5);
        $variant->update(['price' => 10000000]);

        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $ledger = app(LoyaltyLedgerService::class);
        $ledger->awardPending($user, 10000, 'seed:coupon-toggle', availableAt: now());
        $ledger->activateDuePoints();

        $coupon = Coupon::query()->create([
            'code' => 'SAVE500K',
            'discount_type' => 'fixed_amount',
            'discount_value' => 500000,
            'min_order_amount' => 1000000,
            'is_active' => true,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($user)
            ->post(route('checkout.coupon.apply'), [
                'coupon_code' => $coupon->code,
                'use_loyalty_points' => '1',
            ])
            ->assertRedirect(route('checkout.create'));

        // (10,000,000 - 500,000) * 5% / 100 = 4,750 points.
        $this->actingAs($user)
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('value="4750"', false)
            ->assertSee('data-max-points="4750"', false)
            ->assertSee('Dùng 4.750 điểm hội viên');
    }
}
