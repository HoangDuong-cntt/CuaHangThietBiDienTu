<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\MomoPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ExternalPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancelled_gateway_payment_returns_customer_to_the_order_list(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'payment_method' => 'paypal',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($user)
            ->get(route('payments.paypal.cancel', $order->order_code))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('status', 'Bạn đã hủy thanh toán PayPal.');
    }

    public function test_momo_ipn_rejects_an_invalid_signature_without_changing_payment_state(): void
    {
        config([
            'services.momo.partner_code' => 'sandbox-partner',
            'services.momo.access_key' => 'sandbox-access',
            'services.momo.secret_key' => 'sandbox-secret',
            'services.momo.payment_url' => 'https://momo.test/create',
        ]);
        $transaction = $this->createTransaction('momo');
        $payload = $this->momoCallback($transaction);
        $payload['signature'] = 'invalid';

        $this->postJson(route('payments.momo.ipn'), $payload)
            ->assertStatus(400)
            ->assertJsonPath('resultCode', 97);

        $this->assertDatabaseHas('orders', [
            'id' => $transaction->order_id,
            'payment_status' => 'unpaid',
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $transaction->id,
            'status' => 'pending',
        ]);
    }

    public function test_valid_momo_ipn_confirms_the_order_once(): void
    {
        Mail::fake();
        config([
            'services.momo.partner_code' => 'sandbox-partner',
            'services.momo.access_key' => 'sandbox-access',
            'services.momo.secret_key' => 'sandbox-secret',
            'services.momo.payment_url' => 'https://momo.test/create',
        ]);
        $transaction = $this->createTransaction('momo');
        $payload = $this->momoCallback($transaction);

        $this->postJson(route('payments.momo.ipn'), $payload)
            ->assertOk()
            ->assertJsonPath('resultCode', 0);

        $this->postJson(route('payments.momo.ipn'), $payload)
            ->assertOk()
            ->assertJsonPath('resultCode', 0);

        $this->assertDatabaseHas('orders', [
            'id' => $transaction->order_id,
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $transaction->id,
            'status' => 'success',
        ]);
        Mail::assertQueuedCount(1);
    }

    public function test_momo_payment_creation_signs_the_sandbox_request(): void
    {
        config([
            'services.momo.partner_code' => 'sandbox-partner',
            'services.momo.access_key' => 'sandbox-access',
            'services.momo.secret_key' => 'sandbox-secret',
            'services.momo.payment_url' => 'https://momo.test/create',
        ]);
        $transaction = $this->createTransaction('momo');
        Http::fake([
            'https://momo.test/create' => Http::response([
                'resultCode' => 0,
                'payUrl' => 'https://momo.test/pay',
            ]),
        ]);

        $paymentUrl = app(MomoPaymentService::class)->createPaymentUrl(
            $transaction->order,
            $transaction,
        );

        $this->assertSame('https://momo.test/pay', $paymentUrl);
        Http::assertSent(function ($request): bool {
            $payload = $request->data();
            $rawSignature = implode('&', [
                'accessKey=sandbox-access',
                'amount='.$payload['amount'],
                'extraData='.$payload['extraData'],
                'ipnUrl='.$payload['ipnUrl'],
                'orderId='.$payload['orderId'],
                'orderInfo='.$payload['orderInfo'],
                'partnerCode='.$payload['partnerCode'],
                'redirectUrl='.$payload['redirectUrl'],
                'requestId='.$payload['requestId'],
                'requestType='.$payload['requestType'],
            ]);

            return $request->url() === 'https://momo.test/create'
                && hash_equals(
                    hash_hmac('sha256', $rawSignature, 'sandbox-secret'),
                    $payload['signature'],
                );
        });
    }

    public function test_momo_production_mode_uses_the_live_payment_endpoint(): void
    {
        config([
            'services.momo.mode' => 'production',
            'services.momo.partner_code' => 'live-partner',
            'services.momo.access_key' => 'live-access',
            'services.momo.secret_key' => 'live-secret',
            'services.momo.payment_url' => 'https://payment.momo.vn/v2/gateway/api/create',
        ]);
        $transaction = $this->createTransaction('momo');
        Http::fake([
            'https://payment.momo.vn/v2/gateway/api/create' => Http::response([
                'resultCode' => 0,
                'payUrl' => 'https://payment.momo.vn/pay',
            ]),
        ]);

        $paymentUrl = app(MomoPaymentService::class)->createPaymentUrl(
            $transaction->order,
            $transaction,
        );

        $this->assertSame('https://payment.momo.vn/pay', $paymentUrl);
        Http::assertSent(fn ($request): bool => $request->url()
            === 'https://payment.momo.vn/v2/gateway/api/create');
    }

    public function test_removed_paypal_checkout_is_rejected_before_order_creation(): void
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
                'shipping_method' => 'standard',
                'payment_method' => 'paypal',
            ])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock_quantity' => 5,
        ]);
    }

    public function test_checkout_places_a_momo_order_and_redirects_to_the_sandbox(): void
    {
        Mail::fake();
        $variant = $this->createVariant(stock: 5);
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
            'quantity' => 1,
        ]);
        config([
            'services.momo.partner_code' => 'sandbox-partner',
            'services.momo.access_key' => 'sandbox-access',
            'services.momo.secret_key' => 'sandbox-secret',
            'services.momo.payment_url' => 'https://momo.test/create',
        ]);
        Http::fake([
            'https://momo.test/create' => Http::response([
                'resultCode' => 0,
                'payUrl' => 'https://momo.test/pay',
            ]),
        ]);

        $this->actingAs($user)
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyen Van A',
                'receiver_phone' => '0900000000',
                'province' => 'TP HCM',
                'district' => 'Quan 1',
                'ward' => 'Ben Nghe',
                'street_address' => '1 Nguyen Hue',
                'branch_id' => $branch->id,
                'shipping_method' => 'standard',
                'payment_method' => 'momo',
            ])
            ->assertRedirect('https://momo.test/pay');

        $order = Order::query()->firstOrFail();
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertDatabaseHas('payment_transactions', [
            'order_id' => $order->id,
            'gateway' => 'momo',
            'status' => 'pending',
        ]);
    }

    public function test_checkout_displays_supported_wallets_without_removed_payment_methods(): void
    {
        $variant = $this->createVariant(stock: 5);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        config([
            'services.momo.partner_code' => 'sandbox-partner',
            'services.momo.access_key' => 'sandbox-access',
            'services.momo.secret_key' => 'sandbox-secret',
            'services.momo.payment_url' => 'https://momo.test/create',
        ]);

        $this->actingAs($user)
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('value="paypal"', false)
            ->assertDontSee('value="installment"', false)
            ->assertDontSee('value="installment_0"', false)
            ->assertDontSee('value="zalopay"', false)
            ->assertSee('value="momo"', false)
            ->assertSee('Chuyển khoản ngân hàng bằng QR');
    }

    public function test_checkout_rejects_removed_zalopay_and_installment_methods(): void
    {
        $variant = $this->createVariant(stock: 5);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        foreach (['zalopay', 'installment', 'installment_0'] as $removedPaymentMethod) {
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
                    'payment_method' => $removedPaymentMethod,
                ])
                ->assertRedirect(route('checkout.create'))
                ->assertSessionHasErrors('payment_method');
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_zalopay_callback_endpoint_is_removed(): void
    {
        $this->postJson('/api/payments/zalopay/callback', [])
            ->assertNotFound();
    }

    private function createTransaction(string $gateway): PaymentTransaction
    {
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'payment_method' => $gateway,
            'total_amount' => 100000,
        ]);

        return $order->paymentTransactions()->create([
            'transaction_ref' => 'PAYTEST1234567890',
            'gateway' => $gateway,
            'amount' => 100000,
            'status' => 'pending',
        ]);
    }

    private function createVariant(int $stock): ProductVariant
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);

        return ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 12000000,
            'stock_quantity' => $stock,
        ]);
    }

    /**
     * @return array<string, int|string>
     */
    private function momoCallback(PaymentTransaction $transaction): array
    {
        $payload = [
            'amount' => 100000,
            'extraData' => '',
            'message' => 'Successful.',
            'orderId' => $transaction->transaction_ref,
            'orderInfo' => 'Thanh toan don hang '.$transaction->order->order_code,
            'orderType' => 'momo_wallet',
            'partnerCode' => 'sandbox-partner',
            'payType' => 'qr',
            'requestId' => $transaction->transaction_ref,
            'responseTime' => 1796380000000,
            'resultCode' => 0,
            'transId' => 123456789,
        ];
        $fields = [
            'accessKey' => 'sandbox-access',
            'amount' => $payload['amount'],
            'extraData' => $payload['extraData'],
            'message' => $payload['message'],
            'orderId' => $payload['orderId'],
            'orderInfo' => $payload['orderInfo'],
            'orderType' => $payload['orderType'],
            'partnerCode' => $payload['partnerCode'],
            'payType' => $payload['payType'],
            'requestId' => $payload['requestId'],
            'responseTime' => $payload['responseTime'],
            'resultCode' => $payload['resultCode'],
            'transId' => $payload['transId'],
        ];
        $rawSignature = implode('&', array_map(
            static fn (string $key, mixed $value): string => $key.'='.$value,
            array_keys($fields),
            array_values($fields),
        ));
        $payload['signature'] = hash_hmac('sha256', $rawSignature, 'sandbox-secret');

        return $payload;
    }
}
