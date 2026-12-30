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
        $totalUnitsCount = 0;
        $approvedUnitsCount = 0;
        $hasChangeOfMindApprovedUnit = false;

        foreach ($returnRequest->items as $returnItem) {
            $orderItem = $returnItem->orderItem;
            $itemQty = (int) $returnItem->quantity;
            $approvedQty = $returnItem->approvedRefundQuantity();
            $totalUnitsCount += $itemQty;
            $approvedUnitsCount += $approvedQty;

            if ($approvedQty > 0) {
                $unitEvidences = is_array($returnItem->unit_evidences) ? $returnItem->unit_evidences : [];
                $unitInspections = is_array($returnItem->unit_inspections) ? $returnItem->unit_inspections : [];
                for ($i = 0; $i < $itemQty; $i++) {
                    $unitStatus = $unitInspections[$i]['status'] ?? OrderReturnRequestItem::UNIT_STATUS_APPROVED;
                    if ($unitStatus === OrderReturnRequestItem::UNIT_STATUS_REJECTED) {
                        continue;
                    }
                    $unitType = $unitEvidences[$i]['request_type'] ?? $returnRequest->request_type;
                    if ($unitType === OrderReturnRequest::TYPE_CHANGE_OF_MIND) {
                        $hasChangeOfMindApprovedUnit = true;
                    }
                }
            }

            if ($orderItem !== null && (int) $orderItem->quantity > 0 && $approvedQty > 0) {
                $lineCents = $this->toMinorUnits((string) $orderItem->total_price);
                $returnedGrossCents += (int) round(
                    $lineCents * $approvedQty / (int) $orderItem->quantity,
                );
            }
        }

        $merchandisePaidCents = max(0, $orderTotalCents - $shippingCents);
        $itemRefundCapCents = $subtotalCents > 0
            ? (int) floor($returnedGrossCents * $merchandisePaidCents / $subtotalCents)
            : 0;

        $orderedQuantity = (int) $order->items()->sum('quantity');
        $remainingShippingCents = max(0, $shippingCents - $alreadyRefundedShippingCents);
        $shippingRefundCapCents = $approvedUnitsCount === $orderedQuantity
            && $orderedQuantity > 0
            && ! $hasChangeOfMindApprovedUnit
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
        $pointsToRefund = $this->calculatePointsToRefund($order, $returnRequest, $subtotalCents, $returnedGrossCents, $pointsRedeemed, $remainingRedeemPoints);

        $hasAvailableEarn = DB::table('loyalty_point_transactions')
            ->where('order_id', $order->id)
            ->where('type', 'earn')
            ->where('points', '>', 0)
            ->exists();
        $earnedPoints = (int) DB::table('loyalty_point_transactions')
            ->where('order_id', $order->id)
            ->where('type', $hasAvailableEarn ? 'earn' : 'earn_pending')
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

        $availablePoints = (int) (DB::table('loyalty_memberships')
            ->where('user_id', $order->user_id)
            ->value('available_points') ?? 0);
        $clawbackFromBalance = min($pointsToClawback, max(0, $availablePoints));
        $clawbackShortfallPoints = max(0, $pointsToClawback - $clawbackFromBalance);
        $pointValueVnd = max(1, (int) (app(LoyaltySettings::class)->all()['point_value_vnd'] ?? 100));
        $clawbackDeductionCents = min($refundAmountCents, $clawbackShortfallPoints * $pointValueVnd * 100);
        $netRefundAmountCents = max(0, $refundAmountCents - $clawbackDeductionCents);

        return [
            'item_refund_cents' => $itemRefundCapCents,
            'shipping_refund_cents' => $shippingRefundCents,
            'refund_amount_cents' => $netRefundAmountCents,
            'refund_amount' => $this->fromMinorUnits($netRefundAmountCents),
            'points_to_refund' => $pointsToRefund,
            'points_to_clawback' => $pointsToClawback,
            'clawback_from_balance' => $clawbackFromBalance,
            'clawback_shortfall_points' => $clawbackShortfallPoints,
            'clawback_deduction_cents' => $clawbackDeductionCents,
            'already_refunded_cents' => $alreadyRefundedCents,
            'remaining_order_cents' => $remainingOrderCents,
            'total_units_count' => $totalUnitsCount,
            'approved_units_count' => $approvedUnitsCount,
            'rejected_units_count' => max(0, $totalUnitsCount - $approvedUnitsCount),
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

    private function calculatePointsToRefund(
        Order $order,
        OrderReturnRequest $returnRequest,
        int $subtotalCents,
        int $returnedGrossCents,
        int $pointsRedeemed,
        int $remainingRedeemPoints,
    ): int {
        if ($remainingRedeemPoints <= 0) {
            return 0;
        }

        $orderHasItemLevelPoints = $order->items()->where('loyalty_points_used', '>', 0)->exists();
        if (! $orderHasItemLevelPoints) {
            return $subtotalCents > 0
                ? min($remainingRedeemPoints, (int) round($pointsRedeemed * $returnedGrossCents / $subtotalCents))
                : 0;
        }

        $pointsToRefund = 0;

        foreach ($returnRequest->items as $returnItem) {
            $orderItem = $returnItem->orderItem;
            if ($orderItem === null || (int) $orderItem->quantity <= 0 || (int) $orderItem->loyalty_points_used <= 0) {
                continue;
            }

            $totalItemQty = (int) $orderItem->quantity;
            $totalItemPoints = (int) $orderItem->loyalty_points_used;
            $alreadyReturnedQty = (int) OrderReturnRequestItem::query()
                ->where('order_item_id', $orderItem->id)
                ->whereHas('returnRequest', static function ($query) use ($returnRequest): void {
                    $query->where('status', OrderReturnRequest::STATUS_REFUNDED)
                        ->where('id', '!=', $returnRequest->id);
                })
                ->sum('quantity');

            $remainingQty = max(0, $totalItemQty - $alreadyReturnedQty);
            $qtyReturning = min($returnItem->approvedRefundQuantity(), $remainingQty);

            if ($qtyReturning <= 0) {
                continue;
            }

            $refundedSoFar = (int) floor($totalItemPoints * $alreadyReturnedQty / $totalItemQty);
            $refundedUpToNow = (int) floor($totalItemPoints * ($alreadyReturnedQty + $qtyReturning) / $totalItemQty);
            $pointsToRefund += max(0, $refundedUpToNow - $refundedSoFar);
        }

        return min($remainingRedeemPoints, $pointsToRefund);
    }
}
