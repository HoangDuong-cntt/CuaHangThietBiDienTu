<?php

namespace Tests\Feature;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChangeOrderPaymentMethodTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_switch_from_failed_momo_order_to_bank_transfer_and_old_transactions_expire(): void
    {
        Storage::fake('public');
        config(['services.sepay.webhook_secret' => 'sandbox_sepay_secret_key_2026']);
        $this->artisan('payment:setup-sandbox-qr', ['--force' => true])->assertSuccessful();

        $user = User::factory()->create();
        $order = $this->createPendingOrder($user, 'momo', 60000000, 'failed');
        $oldTx = $order->paymentTransactions()->create([
            'transaction_ref' => 'PAY'.Str::upper(Str::random(17)),
            'gateway' => 'momo',
            'amount' => $order->total_amount,
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('orders.show', ['orderCode' => $order->order_code]))
            ->assertOk()
            ->assertSee('Đổi phương thức thanh toán');

        $this->actingAs($user)
            ->post(route('orders.payment.change-method', ['orderCode' => $order->order_code]), [
                'payment_method' => 'bank_transfer',
            ])
            ->assertRedirect(route('orders.show', ['orderCode' => $order->order_code]))
            ->assertSessionHas('status');

        $order->refresh();
        $oldTx->refresh();

        $this->assertSame('bank_transfer', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('expired', $oldTx->status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status' => 'pending',
            'changed_by' => $user->id,
        ]);
    }

    public function test_customer_can_switch_from_bank_transfer_to_vnpay_and_redirects_to_gateway(): void
    {
        config([
            'services.vnpay.mode' => 'sandbox',
            'services.vnpay.tmn_code' => 'SANDBOXTMN',
            'services.vnpay.hash_secret' => 'SANDBOXSECRETKEY123456',
            'services.vnpay.payment_url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
            'services.vnpay.return_url' => 'https://example.test/payments/vnpay/return',
        ]);

        $user = User::factory()->create();
        $order = $this->createPendingOrder($user, 'bank_transfer', 15000000);

        $response = $this->actingAs($user)
            ->post(route('orders.payment.change-method', ['orderCode' => $order->order_code]), [
                'payment_method' => 'vnpay',
            ]);

        $response->assertRedirect();
        $this->assertStringStartsWith(
            'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html?',
            (string) $response->headers->get('Location'),
        );

        $order->refresh();
        $this->assertSame('vnpay', $order->payment_method);
        $this->assertDatabaseHas('payment_transactions', [
            'order_id' => $order->id,
            'gateway' => 'vnpay',
            'status' => 'pending',
        ]);
    }

    public function test_switching_from_online_to_cod_extends_reservation_expiry_to_cod_window(): void
    {
        $user = User::factory()->create();
        $order = $this->createPendingOrder($user, 'vnpay', 12000000);
        $initialExpiry = $order->inventory_reservation_expires_at->copy();

        $this->actingAs($user)
            ->post(route('orders.payment.change-method', ['orderCode' => $order->order_code]), [
                'payment_method' => 'cod',
            ])
            ->assertRedirect(route('orders.show', ['orderCode' => $order->order_code]))
            ->assertSessionHas('status');

        $order->refresh();
        $this->assertSame('cod', $order->payment_method);
        $this->assertTrue($order->inventory_reservation_expires_at->gt($initialExpiry->addHours(12)));
    }

    public function test_cannot_switch_to_momo_when_order_exceeds_50_million_vnd_limit(): void
    {
        config([
            'services.momo.mode' => 'sandbox',
            'services.momo.partner_code' => 'MOMO',
            'services.momo.access_key' => 'ACCESS',
            'services.momo.secret_key' => 'SECRET',
            'services.momo.payment_url' => 'https://test-payment.momo.vn/v2/gateway/api/create',
        ]);

        $user = User::factory()->create();
        $order = $this->createPendingOrder($user, 'cod', 55000000);

        $this->actingAs($user)
            ->from(route('orders.show', ['orderCode' => $order->order_code]))
            ->post(route('orders.payment.change-method', ['orderCode' => $order->order_code]), [
                'payment_method' => 'momo',
            ])
            ->assertRedirect(route('orders.show', ['orderCode' => $order->order_code]))
            ->assertSessionHasErrors('payment_method');

        $order->refresh();
        $this->assertSame('cod', $order->payment_method);
    }

    public function test_cannot_change_payment_method_for_paid_confirmed_cancelled_or_other_users_order(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $paidOrder = $this->createPendingOrder($owner, 'vnpay', 5000000, 'paid');
        $confirmedOrder = $this->createPendingOrder($owner, 'cod', 5000000, 'unpaid', 'confirmed');
        $cancelledOrder = $this->createPendingOrder($owner, 'cod', 5000000, 'unpaid', 'cancelled');
        $pendingOrder = $this->createPendingOrder($owner, 'vnpay', 5000000);

        foreach ([$paidOrder, $confirmedOrder, $cancelledOrder] as $blockedOrder) {
            $this->actingAs($owner)
                ->post(route('orders.payment.change-method', ['orderCode' => $blockedOrder->order_code]), [
                    'payment_method' => 'installment_0',
                ])
                ->assertSessionHasErrors('payment');
        }

        $this->actingAs($other)
            ->post(route('orders.payment.change-method', ['orderCode' => $pendingOrder->order_code]), [
                'payment_method' => 'cod',
            ])
            ->assertNotFound();
    }

    public function test_overdue_order_is_expired_instead_of_changing_payment_method(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $order = $this->createPendingOrder($user, 'vnpay', 5000000);
        $order->forceFill([
            'inventory_reservation_expires_at' => now()->subMinutes(5),
        ])->save();

        $this->actingAs($user)
            ->post(route('orders.payment.change-method', ['orderCode' => $order->order_code]), [
                'payment_method' => 'cod',
            ])
            ->assertRedirect(route('orders.show', ['orderCode' => $order->order_code]))
            ->assertSessionHasErrors('payment');

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('vnpay', $order->payment_method);
        Mail::assertQueued(OrderStatusUpdatedMail::class);
    }

    public function test_late_vnpay_callback_after_switching_payment_method_does_not_confirm_order(): void
    {
        Mail::fake();
        config([
            'services.vnpay.mode' => 'sandbox',
            'services.vnpay.tmn_code' => 'SANDBOXTMN',
            'services.vnpay.hash_secret' => 'SANDBOXSECRETKEY123456',
            'services.vnpay.payment_url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
            'services.vnpay.return_url' => 'https://example.test/payments/vnpay/return',
        ]);

        $user = User::factory()->create();
        $order = $this->createPendingOrder($user, 'vnpay', 5000000);
        $tx = PaymentTransaction::query()->create([
            'order_id' => $order->id,
            'transaction_ref' => 'PAY'.Str::upper(Str::random(17)),
            'gateway' => 'vnpay',
            'amount' => $order->total_amount,
            'status' => 'pending',
        ]);

        // Customer switches to COD before the late VNPay callback arrives.
        $this->actingAs($user)
            ->post(route('orders.payment.change-method', ['orderCode' => $order->order_code]), [
                'payment_method' => 'cod',
            ])
            ->assertRedirect();

        $params = [
            'vnp_Amount' => (string) ((int) $order->total_amount * 100),
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => 'SANDBOXTMN',
            'vnp_TransactionStatus' => '00',
            'vnp_TxnRef' => $tx->transaction_ref,
        ];
        ksort($params);
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC1738);
        $params['vnp_SecureHash'] = hash_hmac('sha512', $query, 'SANDBOXSECRETKEY123456');

        $this->get(route('payments.vnpay.ipn', $params))
            ->assertOk()
            ->assertJson(['RspCode' => '02']);

        $order->refresh();
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('pending', $order->status);
        $this->assertSame('refund_pending', $order->payment_status);
    }

    private function createPendingOrder(
        User $user,
        string $paymentMethod,
        int $amount,
        string $paymentStatus = 'unpaid',
        string $status = 'pending',
    ): Order {
        return Order::query()->create([
            'order_code' => 'ST'.now()->format('ymd').Str::upper(Str::random(8)),
            'user_id' => $user->id,
            'receiver_name' => 'Nguyen Van A',
            'receiver_phone' => '0900000000',
            'shipping_address' => '1 Nguyen Hue, Ben Nghe, Quan 1, TP HCM',
            'shipping_method' => 'Tiêu chuẩn',
            'subtotal' => $amount,
            'discount_amount' => 0,
            'loyalty_discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => $amount,
            'status' => $status,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus,
            'inventory_reservation_status' => 'reserved',
            'inventory_reservation_expires_at' => now()->addMinutes(15),
        ]);
    }
}
