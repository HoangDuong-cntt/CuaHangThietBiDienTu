<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\PaypalPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaypalPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_paypal_order_uses_configured_usd_exchange_rate_and_returns_approval_url(): void
    {
        $this->configurePaypal();
        $transaction = $this->createTransaction();
        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'sandbox-access-token',
            ]),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'PAYPAL-ORDER-123',
                'links' => [[
                    'rel' => 'approve',
                    'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=PAYPAL-ORDER-123',
                ]],
            ], 201),
        ]);

        $paymentUrl = app(PaypalPaymentService::class)->createPaymentUrl(
            $transaction->order,
            $transaction,
        );

        $this->assertSame(
            'https://www.sandbox.paypal.com/checkoutnow?token=PAYPAL-ORDER-123',
            $paymentUrl,
        );
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $transaction->id,
            'gateway_response->paypal_order_id' => 'PAYPAL-ORDER-123',
            'gateway_response->amount' => '4.00',
        ]);
        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/v2/checkout/orders')
            && $request['purchase_units'][0]['amount']['currency_code'] === 'USD'
            && $request['purchase_units'][0]['amount']['value'] === '4.00');
    }

    public function test_paypal_production_mode_uses_the_live_api_for_checkout_creation(): void
    {
        config([
            'services.paypal.mode' => 'production',
            'services.paypal.client_id' => 'live-client',
            'services.paypal.client_secret' => 'live-secret',
            'services.paypal.base_url' => 'https://api-m.paypal.com',
            'services.paypal.vnd_per_usd' => 25000,
        ]);
        $transaction = $this->createTransaction();
        Http::fake([
            'https://api-m.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'live-access-token',
            ]),
            'https://api-m.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'LIVE-PAYPAL-ORDER',
                'links' => [[
                    'rel' => 'approve',
                    'href' => 'https://www.paypal.com/checkoutnow?token=LIVE-PAYPAL-ORDER',
                ]],
            ], 201),
        ]);

        $paymentUrl = app(PaypalPaymentService::class)->createPaymentUrl(
            $transaction->order,
            $transaction,
        );

        $this->assertSame(
            'https://www.paypal.com/checkoutnow?token=LIVE-PAYPAL-ORDER',
            $paymentUrl,
        );
        Http::assertSent(fn ($request): bool => str_starts_with(
            $request->url(),
            'https://api-m.paypal.com/',
        ));
    }

    public function test_paypal_capture_marks_order_paid_only_after_completed_capture_with_matching_amount(): void
    {
        Mail::fake();
        $this->configurePaypal();
        $transaction = $this->createTransaction();
        $transaction->update([
            'gateway_response' => [
                'paypal_order_id' => 'PAYPAL-ORDER-123',
                'amount' => '4.00',
                'currency' => 'USD',
            ],
        ]);
        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'sandbox-access-token',
            ]),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders/PAYPAL-ORDER-123/capture' => Http::response([
                'status' => 'COMPLETED',
                'purchase_units' => [[
                    'payments' => [
                        'captures' => [[
                            'id' => 'CAPTURE-123',
                            'status' => 'COMPLETED',
                            'amount' => [
                                'currency_code' => 'USD',
                                'value' => '4.00',
                            ],
                        ]],
                    ],
                ]],
            ], 201),
        ]);

        $order = app(PaypalPaymentService::class)->capturePayment('PAYPAL-ORDER-123');

        $this->assertNotNull($order);
        $this->assertSame('paid', $order->payment_status);
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $transaction->id,
            'status' => 'success',
        ]);
        Mail::assertQueuedCount(1);
    }

    public function test_paypal_is_unavailable_without_an_exchange_rate(): void
    {
        config([
            'services.paypal.client_id' => 'sandbox-client',
            'services.paypal.client_secret' => 'sandbox-secret',
            'services.paypal.base_url' => 'https://api-m.sandbox.paypal.com',
            'services.paypal.vnd_per_usd' => null,
        ]);

        $this->assertFalse(app(PaypalPaymentService::class)->isConfigured());
    }

    private function configurePaypal(): void
    {
        config([
            'services.paypal.client_id' => 'sandbox-client',
            'services.paypal.client_secret' => 'sandbox-secret',
            'services.paypal.base_url' => 'https://api-m.sandbox.paypal.com',
            'services.paypal.vnd_per_usd' => 25000,
        ]);
    }

    private function createTransaction(): PaymentTransaction
    {
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'payment_method' => 'paypal',
            'total_amount' => 100000,
        ]);

        return $order->paymentTransactions()->create([
            'transaction_ref' => 'PAYTEST1234567890',
            'gateway' => 'paypal',
            'amount' => 100000,
            'status' => 'pending',
        ]);
    }
}
