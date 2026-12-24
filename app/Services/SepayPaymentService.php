<?php

namespace App\Services;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\PaymentTransaction;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class SepayPaymentService
{
    public function __construct(
        private readonly OrderInventoryReservationService $inventoryReservationService,
    ) {}

    public function isConfigured(): bool
    {
        $details = StoreSetting::bankTransferDetails();

        return filled(config('services.sepay.webhook_secret'))
            && $details['bank_name'] !== ''
            && $details['account_number'] !== ''
            && $details['account_name'] !== ''
            && $details['qr_image_path'] !== ''
            && Storage::disk('public')->exists($details['qr_image_path']);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{success: bool, http_status: int, message: string}
     */
    public function processIncoming(array $payload): array
    {
        if ($payload['transferType'] !== 'in') {
            return [
                'success' => true,
                'http_status' => 200,
                'message' => 'Transaction ignored.',
            ];
        }

        $bankDetails = StoreSetting::bankTransferDetails();
        if (
            $bankDetails['account_number'] === ''
            || ! hash_equals($bankDetails['account_number'], (string) $payload['accountNumber'])
        ) {
            return $this->reject($payload, 'Receiving account does not match.', 'account_mismatch');
        }

        $transactionReference = 'SEPAY-'.$payload['id'];
        if (PaymentTransaction::query()->where('transaction_ref', $transactionReference)->exists()) {
            return [
                'success' => true,
                'http_status' => 200,
                'message' => 'Transaction already processed.',
            ];
        }

        $content = implode(' ', array_filter([
            (string) ($payload['content'] ?? ''),
            (string) ($payload['description'] ?? ''),
        ]));
        preg_match_all('/(?<![A-Z0-9])ST\d{6}[A-Z0-9]{8}(?![A-Z0-9])/i', $content, $matches);
        $orderCodes = array_unique(array_map('strtoupper', $matches[0] ?? []));

        if (count($orderCodes) !== 1) {
            return $this->reject($payload, 'A unique order code was not found.', 'order_code_missing');
        }

        $orderCode = $orderCodes[0];
        $transferAmountMinorUnits = $this->toMinorUnits((string) $payload['transferAmount']);
        $result = DB::transaction(function () use (
            $orderCode,
            $transactionReference,
            $transferAmountMinorUnits,
            $payload,
        ): array {
            $order = Order::query()
                ->where('order_code', $orderCode)
                ->lockForUpdate()
                ->first();

            if ($order === null) {
                return ['state' => 'order_not_found', 'order_id' => null];
            }

            $existingTransaction = PaymentTransaction::query()
                ->where('transaction_ref', $transactionReference)
                ->lockForUpdate()
                ->first();

            if ($existingTransaction !== null) {
                return ['state' => 'duplicate', 'order_id' => null];
            }

            if ($order->payment_method !== 'bank_transfer') {
                return ['state' => 'wrong_payment_method', 'order_id' => null];
            }

            if ($this->toMinorUnits((string) $order->total_amount) !== $transferAmountMinorUnits) {
                return ['state' => 'amount_mismatch', 'order_id' => null];
            }

            $reservationExpired = $order->status === 'pending'
                && $order->payment_status === 'unpaid'
                && $this->inventoryReservationService->isExpired($order);
            $lateCancelledOrder = in_array($order->status, ['cancelled', 'expired'], true)
                && $order->payment_status === 'unpaid';
            $pendingUnpaidOrder = $order->status === 'pending'
                && $order->payment_status === 'unpaid';

            if (! $reservationExpired && ! $lateCancelledOrder && ! $pendingUnpaidOrder) {
                return ['state' => 'order_not_payable', 'order_id' => null];
            }

            if (
                $pendingUnpaidOrder
                && ! $reservationExpired
                && (
                    $order->inventory_reservation_status === 'released'
                    || ! $this->inventoryReservationService->commit($order)
                )
            ) {
                return ['state' => 'order_not_payable', 'order_id' => null];
            }

            $order->paymentTransactions()->create([
                'transaction_ref' => $transactionReference,
                'gateway' => 'sepay',
                'amount' => $this->fromMinorUnits($transferAmountMinorUnits),
                'status' => 'success',
                'gateway_response' => [
                    'id' => $payload['id'],
                    'gateway' => $payload['gateway'] ?? null,
                    'accountNumber' => $payload['accountNumber'],
                    'transferType' => $payload['transferType'],
                    'transferAmount' => $payload['transferAmount'],
                    'content' => $payload['content'] ?? null,
                    'referenceCode' => $payload['referenceCode'] ?? null,
                ],
            ]);

            if ($reservationExpired) {
                $this->inventoryReservationService->release($order);
                $reason = 'Hết thời gian giữ hàng trước khi SePay xác nhận chuyển khoản.';
                $order->update([
                    'status' => 'cancelled',
                    'payment_status' => 'refund_pending',
                    'cancel_reason' => $reason,
                    'version' => ((int) $order->version) + 1,
                ]);
                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'status' => 'cancelled',
                    'description' => $reason,
                ]);
                $state = 'late_payment';
            } elseif ($lateCancelledOrder) {
                $order->update([
                    'payment_status' => 'refund_pending',
                    'version' => ((int) $order->version) + 1,
                ]);
                $state = 'late_payment';
            } else {
                $order->update([
                    'payment_status' => 'paid',
                    'status' => 'confirmed',
                    'version' => ((int) $order->version) + 1,
                ]);
                $state = 'processed';

                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'status' => 'confirmed',
                    'description' => 'Đơn hàng được tự động xác nhận sau khi nhận chuyển khoản qua SePay.',
                ]);
            }

            return ['state' => $state, 'order_id' => (int) $order->getKey()];
        }, attempts: 3);

        if (in_array($result['state'], ['processed', 'late_payment'], true)) {
            $order = Order::query()->with('user')->findOrFail($result['order_id']);
            Mail::to($order->user->email)->queue(new OrderStatusUpdatedMail($order));

            if ($result['state'] === 'late_payment') {
                Log::warning('SePay payment arrived after the order reservation was released.', [
                    'order_id' => $order->id,
                    'transaction_id' => $payload['id'],
                ]);

                return [
                    'success' => true,
                    'http_status' => 200,
                    'message' => 'Payment received after order cancellation; refund is pending.',
                ];
            }

            return [
                'success' => true,
                'http_status' => 200,
                'message' => 'Payment confirmed.',
            ];
        }

        if ($result['state'] === 'duplicate') {
            return [
                'success' => true,
                'http_status' => 200,
                'message' => 'Transaction already processed.',
            ];
        }

        return $this->reject($payload, 'Transaction could not be matched to a payable order.', $result['state']);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{success: false, http_status: 422, message: string}
     */
    private function reject(array $payload, string $message, string $reason): array
    {
        Log::warning('SePay transaction was not applied to an order.', [
            'transaction_id' => $payload['id'] ?? null,
            'reason' => $reason,
        ]);

        return [
            'success' => false,
            'http_status' => 422,
            'message' => $message,
        ];
    }

    private function toMinorUnits(string $amount): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
            throw new \UnexpectedValueException('Payment amount must be a non-negative decimal amount.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function fromMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
