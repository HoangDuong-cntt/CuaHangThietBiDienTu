<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\OrderReturnRequestItem;
use Illuminate\Support\Facades\DB;

class OrderReturnService
{
    /** @var array<int, string> */
    public const IN_PROGRESS_STATUSES = [
        OrderReturnRequest::STATUS_REQUESTED,
        OrderReturnRequest::STATUS_APPROVED,
        OrderReturnRequest::STATUS_RECEIVED,
    ];

    /** @var array<int, string> */
    public const INACTIVE_STATUSES = [
        OrderReturnRequest::STATUS_REJECTED,
        OrderReturnRequest::STATUS_CANCELLED,
    ];

    public function hasInProgressRequest(Order $order): bool
    {
        if ($order->relationLoaded('returnRequests')) {
            return $order->returnRequests->contains(
                static fn (OrderReturnRequest $returnRequest): bool => in_array($returnRequest->status, self::IN_PROGRESS_STATUSES, true),
            );
        }

        return $order->returnRequests()
            ->whereIn('status', self::IN_PROGRESS_STATUSES)
            ->exists();
    }

    /**
     * Tính số lượng còn có thể trả cho từng order_item_id của đơn hàng.
     *
     * @return array<int, int>
     */
    public function remainingReturnableQuantities(Order $order): array
    {
        $order->loadMissing('items');

        $alreadyRequestedByItem = OrderReturnRequestItem::query()
            ->selectRaw('order_item_id, COALESCE(SUM(quantity), 0) as total_returned')
            ->whereHas('returnRequest', static function ($query) use ($order): void {
                $query->where('order_id', $order->id)
                    ->whereNotIn('status', self::INACTIVE_STATUSES);
            })
            ->groupBy('order_item_id')
            ->pluck('total_returned', 'order_item_id');

        $remaining = [];
        foreach ($order->items as $item) {
            $returned = (int) ($alreadyRequestedByItem[$item->id] ?? 0);
            $remaining[(int) $item->id] = max(0, (int) $item->quantity - $returned);
        }

        return $remaining;
    }

    public function canCustomerRequestReturn(Order $order): bool
    {
        if (! in_array($order->status, ['delivered', 'completed'], true)) {
            return false;
        }

        if (! in_array($order->payment_status, ['paid', 'partially_refunded'], true)) {
            return false;
        }

        if ($this->hasInProgressRequest($order)) {
            return false;
        }

        foreach ($this->remainingReturnableQuantities($order) as $qty) {
            if ($qty > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tính toán số tiền hoàn, phí ship hoàn và điểm loyalty cho một yêu cầu trả hàng.
     *
     * @return array{
     *     item_refund_cents: int,
     *     shipping_refund_cents: int,
     *     refund_amount_cents: int,
     *     refund_amount: string,
     *     points_to_refund: int,
     *     points_to_clawback: int,
     *     already_refunded_cents: int,
     *     remaining_order_cents: int
     * }
     */
    public function calculateRefundSummary(Order $order, OrderReturnRequest $returnRequest): array
    {
        $returnRequest->loadMissing('items.orderItem');

        $alreadyRefundedCents = $this->toMinorUnits((string) OrderReturnRequest::query()
            ->where('order_id', $order->id)
            ->where('status', OrderReturnRequest::STATUS_REFUNDED)
            ->sum('refund_amount'));
        $alreadyRefundedShippingCents = $this->toMinorUnits((string) OrderReturnRequest::query()
            ->where('order_id', $order->id)
            ->where('status', OrderReturnRequest::STATUS_REFUNDED)
            ->sum('refund_shipping_fee'));

        $orderTotalCents = $this->toMinorUnits((string) $order->total_amount);
        $shippingCents = $this->toMinorUnits((string) $order->shipping_fee);
        $subtotalCents = $this->toMinorUnits((string) $order->subtotal);
        $returnedGrossCents = 0;

        foreach ($returnRequest->items as $returnItem) {
            $orderItem = $returnItem->orderItem;
            if ($orderItem !== null && (int) $orderItem->quantity > 0) {
                $lineCents = $this->toMinorUnits((string) $orderItem->total_price);
                $returnedGrossCents += (int) round(
                    $lineCents * (int) $returnItem->quantity / (int) $orderItem->quantity,
                );
            }
        }

        $merchandisePaidCents = max(0, $orderTotalCents - $shippingCents);
        $itemRefundCapCents = $subtotalCents > 0
            ? (int) floor($returnedGrossCents * $merchandisePaidCents / $subtotalCents)
            : 0;

        $orderedQuantity = (int) $order->items()->sum('quantity');
        $returnedQuantity = (int) $returnRequest->items->sum('quantity');
        $remainingShippingCents = max(0, $shippingCents - $alreadyRefundedShippingCents);
        $shippingRefundCapCents = $returnedQuantity === $orderedQuantity
            && $orderedQuantity > 0
            && $returnRequest->request_type !== OrderReturnRequest::TYPE_CHANGE_OF_MIND
                ? $remainingShippingCents
                : 0;

        $remainingOrderCents = max(0, $orderTotalCents - $alreadyRefundedCents);
        $refundAmountCents = min($itemRefundCapCents + $shippingRefundCapCents, $remainingOrderCents);
        $shippingRefundCents = min(
            $shippingRefundCapCents,
            max(0, $refundAmountCents - $itemRefundCapCents),
        );

        $pointsRedeemed = abs((int) DB::table('loyalty_point_transactions')
            ->where('order_id', $order->id)
            ->where('type', 'redeem')
            ->where('points', '<', 0)
            ->sum('points'));
        $alreadyRefundedPoints = (int) OrderReturnRequest::query()
            ->where('order_id', $order->id)
            ->where('status', OrderReturnRequest::STATUS_REFUNDED)
            ->sum('loyalty_points_refunded');
        $remainingRedeemPoints = max(0, $pointsRedeemed - $alreadyRefundedPoints);
        $pointsToRefund = $subtotalCents > 0
            ? min($remainingRedeemPoints, (int) round($pointsRedeemed * $returnedGrossCents / $subtotalCents))
            : 0;

        $earnedPoints = (int) DB::table('loyalty_point_transactions')
            ->where('order_id', $order->id)
            ->whereIn('type', ['earn', 'earn_pending'])
            ->where('points', '>', 0)
            ->sum('points');
        $alreadyClawedBackPoints = (int) OrderReturnRequest::query()
            ->where('order_id', $order->id)
            ->where('status', OrderReturnRequest::STATUS_REFUNDED)
            ->sum('loyalty_points_clawed_back');
        $remainingEarnedPoints = max(0, $earnedPoints - $alreadyClawedBackPoints);
        $pointsToClawback = $subtotalCents > 0
            ? min($remainingEarnedPoints, (int) round($earnedPoints * $returnedGrossCents / $subtotalCents))
            : 0;

        return [
            'item_refund_cents' => $itemRefundCapCents,
            'shipping_refund_cents' => $shippingRefundCents,
            'refund_amount_cents' => $refundAmountCents,
            'refund_amount' => $this->fromMinorUnits($refundAmountCents),
            'points_to_refund' => $pointsToRefund,
            'points_to_clawback' => $pointsToClawback,
            'already_refunded_cents' => $alreadyRefundedCents,
            'remaining_order_cents' => $remainingOrderCents,
        ];
    }

    public function toMinorUnits(string $amount): int
    {
        $normalized = trim($amount);
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $normalized)) {
            throw new \InvalidArgumentException('Refund amount must be a non-negative decimal amount.');
        }

        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    public function fromMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
