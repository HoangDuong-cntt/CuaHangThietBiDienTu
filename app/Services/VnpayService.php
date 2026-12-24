<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class VnpayService
{
    public function __construct(
        private readonly OrderInventoryReservationService $inventoryReservationService,
    ) {}

    public function isConfigured(): bool
    {
        $mode = config('services.vnpay.mode');
        $paymentUrl = match ($mode) {
            'sandbox' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
            'production' => 'https://pay.vnpay.vn/vpcpay.html',
            default => null,
        };
        $returnUrl = (string) config('services.vnpay.return_url');
        $isSecureProductionReturnUrl = $mode !== 'production'
            || (
                parse_url($returnUrl, PHP_URL_SCHEME) === 'https'
                && is_string(parse_url($returnUrl, PHP_URL_HOST))
                && ! in_array(
                    strtolower((string) parse_url($returnUrl, PHP_URL_HOST)),
                    ['localhost', '127.0.0.1', '::1'],
                    true,
                )
            );

        return $paymentUrl !== null
            && config('services.vnpay.payment_url') === $paymentUrl
            && $isSecureProductionReturnUrl
            && filled(config('services.vnpay.tmn_code'))
            && filled(config('services.vnpay.hash_secret'))
            && filled($returnUrl);
    }

    public function paymentUrl(Order $order, PaymentTransaction $transaction, string $ipAddress): string
    {
        if (! $this->isConfigured()) {
            throw new PaymentGatewayException(
                'vnpay',
                'Cổng VNPay chưa được cấu hình đầy đủ cho môi trường đã chọn.',
            );
        }

        $now = now('Asia/Ho_Chi_Minh');
        $parameters = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => config('services.vnpay.tmn_code'),
            'vnp_Amount' => (string) $this->toMinorUnits((string) $transaction->amount),
            'vnp_CreateDate' => $now->format('YmdHis'),
            'vnp_CurrCode' => 'VND',
            'vnp_IpAddr' => $ipAddress,
            'vnp_Locale' => 'vn',
            'vnp_OrderInfo' => 'Thanh toan don hang '.$order->order_code,
            'vnp_OrderType' => 'other',
            'vnp_ReturnUrl' => config('services.vnpay.return_url'),
            'vnp_TxnRef' => $transaction->transaction_ref,
            'vnp_ExpireDate' => $now->addMinutes(15)->format('YmdHis'),
        ];

        ksort($parameters);
        $query = http_build_query($parameters, '', '&', PHP_QUERY_RFC1738);
        $signature = hash_hmac('sha512', $query, (string) config('services.vnpay.hash_secret'));

        return config('services.vnpay.payment_url').'?'.$query.'&vnp_SecureHash='.$signature;
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array{response_code: string, message: string, order: Order|null}
     */
    public function handleCallback(array $parameters): array
    {
        if (! $this->hasValidSignature($parameters)) {
            return [
                'response_code' => '97',
                'message' => 'Invalid signature',
                'order' => null,
            ];
        }

        if (! hash_equals(
            (string) config('services.vnpay.tmn_code'),
            (string) ($parameters['vnp_TmnCode'] ?? ''),
        )) {
            return [
                'response_code' => '97',
                'message' => 'Invalid merchant code',
                'order' => null,
            ];
        }

        $transactionReference = (string) ($parameters['vnp_TxnRef'] ?? '');
        $transaction = PaymentTransaction::query()
            ->where('transaction_ref', $transactionReference)
            ->first();

        if ($transaction === null || $transaction->gateway !== 'vnpay') {
            return [
                'response_code' => '01',
                'message' => 'Order not found',
                'order' => null,
            ];
        }

        $amountParameter = $parameters['vnp_Amount'] ?? null;

        if (! is_string($amountParameter) || ! ctype_digit($amountParameter)) {
            return [
                'response_code' => '04',
                'message' => 'Invalid amount',
                'order' => $transaction->order,
            ];
        }

        $reportedAmount = (int) $amountParameter;
        $expectedAmount = $this->toMinorUnits((string) $transaction->amount);

        if ($reportedAmount !== $expectedAmount) {
            return [
                'response_code' => '04',
                'message' => 'Invalid amount',
                'order' => $transaction->order,
            ];
        }

        /** @var array{response_code: string, message: string, order: Order, notify_customer: bool} $result */
        $result = DB::transaction(function () use ($parameters, $transaction): array {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($transaction->order_id);
            $lockedTransaction = PaymentTransaction::query()
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            if (
                ! in_array($lockedTransaction->status, ['pending', 'expired'], true)
                || $order->payment_status === 'paid'
            ) {
                $isPaid = ($parameters['vnp_ResponseCode'] ?? null) === '00'
                    && ($parameters['vnp_TransactionStatus'] ?? null) === '00';

                if ($isPaid && $order->payment_status === 'paid' && $lockedTransaction->status !== 'success') {
                    $lockedTransaction->update([
                        'status' => 'success',
                        'gateway_response' => array_merge(
                            $this->safeResponse($parameters),
                            ['duplicate_payment' => true],
                        ),
                    ]);

                    OrderStatusHistory::query()->create([
                        'order_id' => $order->id,
                        'status' => $order->status,
                        'description' => 'Phát hiện giao dịch thanh toán VNPay trùng lặp ('.$lockedTransaction->transaction_ref.'). Cần kiểm tra hoàn tiền dư cho khách.',
                    ]);
                }

                return [
                    'response_code' => '02',
                    'message' => 'Order already confirmed',
                    'order' => $order,
                    'notify_customer' => false,
                ];
            }

            $isPaid = ($parameters['vnp_ResponseCode'] ?? null) === '00'
                && ($parameters['vnp_TransactionStatus'] ?? null) === '00';

            if ($order->payment_method !== 'vnpay') {
                $lockedTransaction->update([
                    'status' => $isPaid ? 'success' : 'expired',
                    'gateway_response' => $this->safeResponse($parameters),
                ]);

                if ($isPaid && $order->payment_status !== 'refund_pending') {
                    $order->update(['payment_status' => 'refund_pending']);
                }

                return [
                    'response_code' => '02',
                    'message' => 'Order payment method changed',
                    'order' => $order,
                    'notify_customer' => $isPaid,
                ];
            }
            $reservationExpired = $isPaid
                && $order->status === 'pending'
                && $order->payment_status === 'unpaid'
                && $this->inventoryReservationService->isExpired($order);
            $shouldExpireOrder = $reservationExpired;
            $shouldConfirmOrder = $isPaid
                && $order->status === 'pending'
                && ! $reservationExpired;
            $reservationCommitted = ! $shouldConfirmOrder
                || $this->inventoryReservationService->commit($order);
            $shouldConfirmOrder = $shouldConfirmOrder && $reservationCommitted;
            $shouldExpireOrder = $shouldExpireOrder
                || ($isPaid && $order->status === 'pending' && ! $reservationCommitted);
            $shouldRequestRefund = $isPaid
                && (in_array($order->status, ['cancelled', 'expired'], true) || $shouldExpireOrder);

            $lockedTransaction->update([
                'status' => $isPaid ? 'success' : 'failed',
                'gateway_response' => $this->safeResponse($parameters),
            ]);

            if ($shouldExpireOrder) {
                if ($reservationExpired) {
                    $this->inventoryReservationService->release($order);
                }

                $reason = 'Thanh toán được xác nhận sau khi thời gian giữ hàng đã hết.';
                $order->update([
                    'status' => 'cancelled',
                    'cancel_reason' => $reason,
                    'version' => ((int) $order->version) + 1,
                ]);
                $order->paymentTransactions()
                    ->where('status', 'pending')
                    ->update(['status' => 'expired']);
                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'status' => 'cancelled',
                    'description' => $reason,
                ]);
            }

            $order->update([
                'payment_status' => match (true) {
                    ! $isPaid => 'failed',
                    $shouldRequestRefund => 'refund_pending',
                    default => 'paid',
                },
            ]);

            if ($shouldConfirmOrder) {
                $order->update([
                    'status' => 'confirmed',
                ]);

                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'status' => 'confirmed',
                    'description' => 'Đơn hàng được tự động xác nhận sau khi thanh toán VNPay thành công.',
                ]);
            }

            return [
                'response_code' => '00',
                'message' => 'Confirm Success',
                'order' => $order,
                'notify_customer' => $shouldConfirmOrder || $shouldRequestRefund,
            ];
        }, attempts: 3);

        if ($result['notify_customer']) {
            $order = $result['order']->load('user');
            Mail::to($order->user->email)->queue(new OrderStatusUpdatedMail($order));
        }

        unset($result['notify_customer']);

        return $result;
    }

    public function createRetryTransaction(Order $order): PaymentTransaction
    {
        return DB::transaction(function () use ($order): PaymentTransaction {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->payment_method !== 'vnpay'
                || $lockedOrder->status !== 'pending'
                || $lockedOrder->payment_status === 'paid') {
                abort(409, 'Đơn hàng hiện không thể thanh toán lại.');
            }

            PaymentTransaction::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'pending')
                ->update(['status' => 'expired']);

            return $lockedOrder->paymentTransactions()->create([
                'transaction_ref' => 'PAY'.Str::upper(Str::random(17)),
                'gateway' => 'vnpay',
                'amount' => $lockedOrder->total_amount,
                'status' => 'pending',
            ]);
        }, attempts: 3);
    }

    private function hasValidSignature(array $parameters): bool
    {
        $receivedSignature = $parameters['vnp_SecureHash'] ?? null;

        if (
            ! is_string($receivedSignature)
            || $receivedSignature === ''
            || ! filled(config('services.vnpay.hash_secret'))
            || ! filled(config('services.vnpay.tmn_code'))
            || collect($parameters)->contains(fn (mixed $value): bool => ! is_scalar($value) && $value !== null)
        ) {
            return false;
        }

        unset($parameters['vnp_SecureHash'], $parameters['vnp_SecureHashType']);
        ksort($parameters);
        $query = http_build_query($parameters, '', '&', PHP_QUERY_RFC1738);
        $expectedSignature = hash_hmac('sha512', $query, (string) config('services.vnpay.hash_secret'));

        return hash_equals(strtolower($expectedSignature), strtolower($receivedSignature));
    }

    private function toMinorUnits(string $amount): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
            throw new \UnexpectedValueException('Payment transaction amount must be a non-negative decimal amount.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, scalar|null>
     */
    private function safeResponse(array $parameters): array
    {
        unset($parameters['vnp_SecureHash'], $parameters['vnp_SecureHashType']);

        return array_filter(
            $parameters,
            static fn (mixed $value): bool => is_scalar($value) || $value === null,
        );
    }
}
