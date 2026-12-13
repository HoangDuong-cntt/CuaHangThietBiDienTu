<?php

namespace Tests\Feature;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\SepayPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SandboxPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_sandbox_qr_command_configures_sepay_bank_transfer(): void
    {
        Storage::fake('public');
        config(['services.sepay.webhook_secret' => 'sandbox_sepay_secret_key_2026']);

        $this->artisan('payment:setup-sandbox-qr', ['--force' => true])
            ->assertSuccessful();

        $details = StoreSetting::bankTransferDetails();
        $this->assertSame('MB Bank (Sandbox)', $details['bank_name']);
        $this->assertSame('0987654321', $details['account_number']);
        $this->assertSame('SMARTTECH SANDBOX STORE', $details['account_name']);
        Storage::disk('public')->assertExists($details['qr_image_path']);
        $this->assertTrue(app(SepayPaymentService::class)->isConfigured());
    }

    public function test_customer_can_simulate_sepay_payment_end_to_end_in_sandbox(): void
    {
        Storage::fake('public');
        Mail::fake();
        config(['services.sepay.webhook_secret' => 'sandbox_sepay_secret_key_2026']);

        $this->artisan('payment:setup-sandbox-qr', ['--force' => true])
            ->assertSuccessful();

        $user = $this->createUserWithCart(price: 5000000);

        $this->actingAs($user)
            ->post(route('checkout.store'), $this->checkoutPayload('bank_transfer'))
            ->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('pending', $order->status);
        $this->assertSame('unpaid', $order->payment_status);

        $this->actingAs($user)
            ->get(route('orders.show', ['orderCode' => $order->order_code]))
            ->assertOk()
            ->assertSee('Giả lập SePay xác nhận đã chuyển khoản (Sandbox)');

        $this->actingAs($user)
            ->post(route('sandbox.payments.sepay.simulate', ['orderCode' => $order->order_code]))
            ->assertRedirect(route('orders.show', ['orderCode' => $order->order_code]))
            ->assertSessionHas('status');

        $order->refresh();
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertDatabaseHas('payment_transactions', [
            'order_id' => $order->id,
            'gateway' => 'sepay',
            'status' => 'success',
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status' => 'confirmed',
        ]);
        Mail::assertQueued(OrderStatusUpdatedMail::class);
    }

    public function test_cli_command_can_simulate_sepay_webhook_for_pending_order(): void
    {
        Storage::fake('public');
        Mail::fake();
        config(['services.sepay.webhook_secret' => 'sandbox_sepay_secret_key_2026']);

        $this->artisan('payment:setup-sandbox-qr', ['--force' => true])
            ->assertSuccessful();

        $user = $this->createUserWithCart(price: 3500000);

        $this->actingAs($user)
            ->post(route('checkout.store'), $this->checkoutPayload('bank_transfer'))
            ->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->artisan('payment:simulate-sepay', ['orderCode' => $order->order_code])
            ->assertSuccessful();

        $order->refresh();
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('paid', $order->payment_status);
    }

    public function test_other_customer_cannot_simulate_sepay_for_another_users_order(): void
    {
        Storage::fake('public');
        Mail::fake();
        config(['services.sepay.webhook_secret' => 'sandbox_sepay_secret_key_2026']);

        $this->artisan('payment:setup-sandbox-qr', ['--force' => true])
            ->assertSuccessful();

        $owner = $this->createUserWithCart(price: 2000000);
        $otherUser = User::factory()->create();

        $this->actingAs($owner)
            ->post(route('checkout.store'), $this->checkoutPayload('bank_transfer'))
            ->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->actingAs($otherUser)
            ->post(route('sandbox.payments.sepay.simulate', ['orderCode' => $order->order_code]))
            ->assertForbidden();
    }

    public function test_checkout_with_paypal_sandbox_redirects_and_completes_on_return(): void
    {
        Mail::fake();
        config([
            'services.paypal.mode' => 'sandbox',
            'services.paypal.client_id' => 'sandbox-client-id',
            'services.paypal.client_secret' => 'sandbox-client-secret',
            'services.paypal.base_url' => 'https://api-m.sandbox.paypal.com',
            'services.paypal.vnd_per_usd' => 25000,
        ]);

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'sandbox-token',
            ]),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'PAYPAL-SBX-999',
                'links' => [[
                    'rel' => 'approve',
                    'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=PAYPAL-SBX-999',
                ]],
            ], 201),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders/PAYPAL-SBX-999/capture' => Http::response([
                'status' => 'COMPLETED',
                'purchase_units' => [[
                    'payments' => [
                        'captures' => [[
                            'id' => 'CAP-SBX-999',
                            'status' => 'COMPLETED',
                            'amount' => [
                                'currency_code' => 'USD',
                                'value' => '200.00',
                            ],
                        ]],
                    ],
                ]],
            ]),
        ]);

        $user = $this->createUserWithCart(price: 5000000);

        $this->actingAs($user)
            ->post(route('checkout.store'), $this->checkoutPayload('paypal'))
            ->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=PAYPAL-SBX-999');

        $order = Order::query()->firstOrFail();
        $this->assertSame('paypal', $order->payment_method);
        $this->assertSame('pending', $order->status);

        $this->actingAs($user)
            ->get(route('payments.paypal.return', ['token' => 'PAYPAL-SBX-999']))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('status');

        $order->refresh();
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('paid', $order->payment_status);
    }

    public function test_customer_can_simulate_momo_ipn_payment_end_to_end_in_sandbox(): void
    {
        Mail::fake();
        config([
            'services.momo.mode' => 'sandbox',
            'services.momo.partner_code' => 'test-momo-partner',
            'services.momo.access_key' => 'test-momo-access-key',
            'services.momo.secret_key' => 'test-momo-secret-key',
            'services.momo.payment_url' => 'https://test-payment.momo.vn/v2/gateway/api/create',
        ]);

        Http::fake([
            'https://test-payment.momo.vn/v2/gateway/api/create' => Http::response([
                'resultCode' => 0,
                'payUrl' => 'https://test-payment.momo.vn/pay/sandbox-test',
            ]),
        ]);

        $user = $this->createUserWithCart(price: 5000000);

        $this->actingAs($user)
            ->post(route('checkout.store'), $this->checkoutPayload('momo'))
            ->assertRedirect('https://test-payment.momo.vn/pay/sandbox-test');

        $order = Order::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('orders.show', ['orderCode' => $order->order_code]))
            ->assertOk()
            ->assertSee('Giả lập MoMo xác nhận thanh toán (Sandbox)');

        $this->actingAs($user)
            ->post(route('sandbox.payments.momo.simulate', ['orderCode' => $order->order_code]))
            ->assertRedirect(route('orders.show', ['orderCode' => $order->order_code]))
            ->assertSessionHas('status');

        $order->refresh();
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertDatabaseHas('payment_transactions', [
            'order_id' => $order->id,
            'gateway' => 'momo',
            'status' => 'success',
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status' => 'confirmed',
        ]);
        Mail::assertQueued(OrderStatusUpdatedMail::class);
    }

    private function createUserWithCart(int $price): User
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => $price,
            'stock_quantity' => 5,
        ]);
        $branch = Branch::query()->where('is_default', true)->firstOrFail();
        BranchInventory::query()->create([
            'branch_id' => $branch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 5,
        ]);
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutPayload(string $paymentMethod): array
    {
        return [
            'receiver_name' => 'Nguyen Van A',
            'receiver_phone' => '0900000000',
            'province' => 'TP HCM',
            'district' => 'Quan 1',
            'ward' => 'Ben Nghe',
            'street_address' => '1 Nguyen Hue',
            'shipping_method' => 'standard',
            'payment_method' => $paymentMethod,
        ];
    }
}
