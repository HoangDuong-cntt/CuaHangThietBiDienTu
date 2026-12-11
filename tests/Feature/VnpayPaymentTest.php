<?php

namespace Tests\Feature;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\VnpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VnpayPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_callback_signature_does_not_mark_order_paid(): void
    {
        $transaction = $this->createVnpayTransaction();
        config(['services.vnpay.hash_secret' => 'sandbox-secret']);

        $result = app(VnpayService::class)->handleCallback([
            'vnp_TxnRef' => $transaction->transaction_ref,
            'vnp_Amount' => '10000000',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            'vnp_SecureHash' => 'invalid',
        ]);

        $this->assertSame('97', $result['response_code']);
        $this->assertDatabaseHas('orders', [
            'id' => $transaction->order_id,
            'payment_status' => 'unpaid',
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $transaction->id,
            'status' => 'pending',
        ]);
    }

    public function test_payment_url_signs_urlencoded_parameter_values(): void
    {
        $transaction = $this->createVnpayTransaction();
        config([
            'services.vnpay.tmn_code' => 'sandbox-merchant',
            'services.vnpay.hash_secret' => 'sandbox-secret',
            'services.vnpay.payment_url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
            'services.vnpay.return_url' => 'https://example.test/payments/vnpay/return',
        ]);

        $url = app(VnpayService::class)->paymentUrl(
            $transaction->order,
            $transaction,
            '127.0.0.1',
        );
        $query = (string) parse_url($url, PHP_URL_QUERY);
        parse_str($query, $parameters);
        $signature = $parameters['vnp_SecureHash'];
        unset($parameters['vnp_SecureHash']);

        $this->assertStringContainsString('vnp_OrderInfo=Thanh+toan+don+hang', $query);
        $this->assertSame($this->signature($parameters), $signature);
    }

    public function test_production_mode_uses_the_live_endpoint_and_requires_a_public_https_return_url(): void
    {
        $transaction = $this->createVnpayTransaction();
        config([
            'services.vnpay.mode' => 'production',
            'services.vnpay.tmn_code' => 'live-merchant',
            'services.vnpay.hash_secret' => 'live-secret',
            'services.vnpay.payment_url' => 'https://pay.vnpay.vn/vpcpay.html',
            'services.vnpay.return_url' => 'https://shop.example.com/payments/vnpay/return',
        ]);
        $service = app(VnpayService::class);

        $this->assertTrue($service->isConfigured());
        $this->assertStringStartsWith(
            'https://pay.vnpay.vn/vpcpay.html?',
            $service->paymentUrl($transaction->order, $transaction, '203.0.113.10'),
        );

        config(['services.vnpay.return_url' => 'http://localhost/payments/vnpay/return']);
        $this->assertFalse($service->isConfigured());
    }

    public function test_valid_callback_confirms_payment_once(): void
    {
        Mail::fake();

        $transaction = $this->createVnpayTransaction();
        config([
            'services.vnpay.tmn_code' => 'sandbox-merchant',
            'services.vnpay.hash_secret' => 'sandbox-secret',
        ]);
        $parameters = $this->signedSuccessParameters($transaction->transaction_ref);
        $service = app(VnpayService::class);

        $result = $service->handleCallback($parameters);

        $this->assertSame('00', $result['response_code']);
        $this->assertDatabaseHas('orders', [
            'id' => $transaction->order_id,
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $transaction->id,
            'status' => 'success',
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $transaction->order_id,
            'status' => 'confirmed',
            'description' => 'Đơn hàng được tự động xác nhận sau khi thanh toán VNPay thành công.',
            'changed_by' => null,
        ]);
        Mail::assertQueued(
            OrderStatusUpdatedMail::class,
            fn (OrderStatusUpdatedMail $mail): bool => $mail->order->is($result['order'])
                && $mail->order->status === 'confirmed',
        );

        $duplicate = $service->handleCallback($parameters);

        $this->assertSame('02', $duplicate['response_code']);
        Mail::assertQueued(OrderStatusUpdatedMail::class, 1);
    }

    public function test_ipn_endpoint_acknowledges_a_valid_payment_callback(): void
    {
        Mail::fake();
        $transaction = $this->createVnpayTransaction();
        config([
            'services.vnpay.tmn_code' => 'sandbox-merchant',
            'services.vnpay.hash_secret' => 'sandbox-secret',
        ]);
        $query = http_build_query($this->signedSuccessParameters($transaction->transaction_ref));

        $this->get(route('payments.vnpay.ipn').'?'.$query)
            ->assertOk()
            ->assertExactJson([
                'RspCode' => '00',
                'Message' => 'Confirm Success',
            ]);
        $this->assertDatabaseHas('orders', [
            'id' => $transaction->order_id,
            'payment_status' => 'paid',
        ]);
    }

    public function test_browser_return_redirects_to_the_customer_order_list_after_payment(): void
    {
        Mail::fake();
        $transaction = $this->createVnpayTransaction();
        config([
            'services.vnpay.tmn_code' => 'sandbox-merchant',
            'services.vnpay.hash_secret' => 'sandbox-secret',
        ]);
        $query = http_build_query($this->signedSuccessParameters($transaction->transaction_ref));

        $this->actingAs($transaction->order->user)
            ->get(route('payments.vnpay.return').'?'.$query)
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas(
                'status',
                'Thanh toán thành công cho đơn hàng '.$transaction->order->order_code.'.',
            );
    }

    public function test_callback_with_changed_amount_is_rejected(): void
    {
        $transaction = $this->createVnpayTransaction();
        config([
            'services.vnpay.tmn_code' => 'sandbox-merchant',
            'services.vnpay.hash_secret' => 'sandbox-secret',
        ]);
        $parameters = $this->signedSuccessParameters($transaction->transaction_ref);
        $parameters['vnp_Amount'] = '10000001';
        $parameters['vnp_SecureHash'] = $this->signature($parameters);

        $result = app(VnpayService::class)->handleCallback($parameters);

        $this->assertSame('04', $result['response_code']);
        $this->assertDatabaseHas('orders', [
            'id' => $transaction->order_id,
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_successful_payment_for_a_cancelled_order_is_marked_for_refund(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => 'cancelled',
            'payment_method' => 'vnpay',
            'payment_status' => 'unpaid',
            'total_amount' => 100000,
        ]);
        $transaction = $order->paymentTransactions()->create([
            'transaction_ref' => 'PAYCANCELLEDTEST',
            'gateway' => 'vnpay',
            'amount' => 100000,
            'status' => 'pending',
        ]);
        config([
            'services.vnpay.tmn_code' => 'sandbox-merchant',
            'services.vnpay.hash_secret' => 'sandbox-secret',
        ]);

        $result = app(VnpayService::class)->handleCallback(
            $this->signedSuccessParameters($transaction->transaction_ref),
        );

        $this->assertSame('00', $result['response_code']);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled',
            'payment_status' => 'refund_pending',
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $transaction->id,
            'status' => 'success',
        ]);
        Mail::assertQueued(OrderStatusUpdatedMail::class);
    }

    public function test_late_successful_callback_does_not_reconfirm_an_expired_order(): void
    {
        Mail::fake();

        $transaction = $this->createVnpayTransaction();
        $order = $transaction->order;
        $order->update([
            'inventory_reservation_status' => 'reserved',
            'inventory_reservation_expires_at' => now()->subMinute(),
        ]);
        $variant = ProductVariant::factory()->create(['stock_quantity' => 3]);
        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'quantity' => 2,
            'unit_price' => 12000000,
            'total_price' => 24000000,
        ]);
        $transaction->update(['status' => 'expired']);
        config([
            'services.vnpay.tmn_code' => 'sandbox-merchant',
            'services.vnpay.hash_secret' => 'sandbox-secret',
        ]);

        $result = app(VnpayService::class)->handleCallback(
            $this->signedSuccessParameters($transaction->transaction_ref),
        );

        $this->assertSame('00', $result['response_code']);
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

    public function test_callback_from_a_different_merchant_is_rejected(): void
    {
        $transaction = $this->createVnpayTransaction();
        config([
            'services.vnpay.tmn_code' => 'sandbox-merchant',
            'services.vnpay.hash_secret' => 'sandbox-secret',
        ]);
        $parameters = $this->signedSuccessParameters($transaction->transaction_ref);
        $parameters['vnp_TmnCode'] = 'another-merchant';
        $parameters['vnp_SecureHash'] = $this->signature($parameters);

        $result = app(VnpayService::class)->handleCallback($parameters);

        $this->assertSame('97', $result['response_code']);
        $this->assertDatabaseHas('orders', [
            'id' => $transaction->order_id,
            'payment_status' => 'unpaid',
        ]);
    }

    private function createVnpayTransaction(): PaymentTransaction
    {
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'payment_method' => 'vnpay',
            'total_amount' => 100000,
        ]);

        return $order->paymentTransactions()->create([
            'transaction_ref' => 'PAYTEST1234567890',
            'gateway' => 'vnpay',
            'amount' => 100000,
            'status' => 'pending',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function signedSuccessParameters(string $transactionReference): array
    {
        $parameters = [
            'vnp_Amount' => '10000000',
            'vnp_OrderInfo' => 'Thanh toan don hang '.$transactionReference,
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => 'sandbox-merchant',
            'vnp_TxnRef' => $transactionReference,
            'vnp_TransactionStatus' => '00',
        ];
        $parameters['vnp_SecureHash'] = $this->signature($parameters);

        return $parameters;
    }

    /**
     * @param  array<string, string>  $parameters
     */
    private function signature(array $parameters): string
    {
        unset($parameters['vnp_SecureHash']);
        ksort($parameters);

        return hash_hmac(
            'sha512',
            http_build_query($parameters, '', '&', PHP_QUERY_RFC1738),
            'sandbox-secret',
        );
    }
}
