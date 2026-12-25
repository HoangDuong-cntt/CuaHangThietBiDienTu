<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentTransactionService
{
    public function createRetry(Order $order, string $gateway): PaymentTransaction
    {
        return DB::transaction(function () use ($order, $gateway): PaymentTransaction {
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (
                $lockedOrder->payment_method !== $gateway
                || ! in_array($gateway, ['paypal', 'momo'], true)
                || $lockedOrder->status !== 'pending'
                || $lockedOrder->payment_status === 'paid'
            ) {
                abort(409, 'Đơn hàng hiện không thể thanh toán lại.');
            }

            $lockedOrder->paymentTransactions()
                ->where('status', 'pending')
                ->update(['status' => 'expired']);

            $lockedOrder->update(['payment_status' => 'unpaid']);

            return $lockedOrder->paymentTransactions()->create([
                'transaction_ref' => 'PAY'.Str::upper(Str::random(17)),
                'gateway' => $gateway,
                'amount' => $lockedOrder->total_amount,
                'status' => 'pending',
            ]);
        }, attempts: 3);
    }
}
