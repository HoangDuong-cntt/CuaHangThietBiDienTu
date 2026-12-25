<?php

namespace App\Services;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class PaymentSettlementService
{
    public function __construct(
        private readonly OrderInventoryReservationService $inventoryReservationService,
    ) {}

    /**
     * @param  array<string, mixed>  $gatewayResponse
     */
    public function markPaid(
        int $transactionId,
        array $gatewayResponse,
        string $description,
    ): ?Order {
        $result = DB::transaction(function () use ($transactionId, $gatewayResponse, $description): array {
            $transaction = PaymentTransaction::query()
                ->lockForUpdate()
                ->findOrFail($transactionId);
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($transaction->order_id);

            if ($transaction->status === 'success') {
                return ['order' => $order, 'notify' => false];
            }

            if (! in_array($transaction->status, ['pending', 'expired'], true)) {
                return ['order' => null, 'notify' => false];
            }

            $transaction->update([
                'status' => 'success',
                'gateway_response' => $gatewayResponse,
            ]);

            if ($order->payment_method !== $transaction->gateway) {
                return ['order' => null, 'notify' => false];
            }

            if (in_array($order->status, ['cancelled', 'expired'], true)) {
                $order->update([
                    'payment_status' => 'refund_pending',
                    'version' => ((int) $order->version) + 1,
                ]);

                return ['order' => $order, 'notify' => true];
            }

            if ($order->payment_status === 'paid') {
                $transaction->update([
                    'gateway_response' => array_merge(
                        is_array($transaction->gateway_response) ? $transaction->gateway_response : [],
                        ['duplicate_payment' => true],
                    ),
                ]);

                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'status' => $order->status,
                    'description' => 'Phát hiện giao dịch thanh toán '.strtoupper($transaction->gateway).' trùng lặp ('.$transaction->transaction_ref.'). Cần kiểm tra hoàn tiền dư cho khách.',
                ]);

                return ['order' => $order, 'notify' => true];
            }

            $reservationExpired = $order->status === 'pending'
                && $order->payment_status === 'unpaid'
                && $this->inventoryReservationService->isExpired($order);

            if ($reservationExpired) {
                $released = $this->inventoryReservationService->release($order);
                $reason = 'Thanh toán được xác nhận sau khi thời gian giữ hàng đã hết.';

                $order->update([
                    'status' => 'cancelled',
                    'payment_status' => 'refund_pending',
                    'cancel_reason' => $reason,
                ]);
                $order->paymentTransactions()
                    ->where('status', 'pending')
                    ->update(['status' => 'expired']);
                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'status' => 'cancelled',
                    'description' => $reason,
                ]);

                if ($released) {
                    $orderId = (int) $order->id;
                    DB::afterCommit(static function () use ($orderId): void {
                        $releasedOrder = Order::query()->with('items')->find($orderId);
                        if ($releasedOrder !== null) {
                            app(AtomicStockService::class)->restoreOrderStock($releasedOrder);
                        }
                    });
                }

                return ['order' => $order, 'notify' => true];
            }

            if (! $this->inventoryReservationService->commit($order)) {
                $order->update([
                    'status' => 'cancelled',
                    'payment_status' => 'refund_pending',
                    'cancel_reason' => 'Thanh toán đến sau khi hàng đã được giải phóng.',
                ]);

                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'status' => 'cancelled',
                    'description' => $order->cancel_reason,
                ]);

                return ['order' => $order, 'notify' => true];
            }

            $order->update([
                'payment_status' => 'paid',
                'status' => 'confirmed',
                'version' => ((int) $order->version) + 1,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => 'confirmed',
                'description' => $description,
            ]);

            return ['order' => $order, 'notify' => true];
        }, attempts: 3);

        if ($result['notify'] && $result['order'] instanceof Order) {
            $order = $result['order']->load('user');
            Mail::to($order->user->email)->queue(new OrderStatusUpdatedMail($order));
        }

        return $result['order'];
    }

    public function markFailed(int $transactionId): void
    {
        DB::transaction(function () use ($transactionId): void {
            $transaction = PaymentTransaction::query()
                ->lockForUpdate()
                ->findOrFail($transactionId);
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($transaction->order_id);

            if (
                $transaction->status !== 'pending'
                || $order->payment_method !== $transaction->gateway
                || $order->payment_status !== 'unpaid'
            ) {
                return;
            }

            $transaction->update(['status' => 'failed']);
            $order->update(['payment_status' => 'failed']);
        }, attempts: 3);
    }
}
