<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\ProductVariant;
use App\Models\UsedDeviceUnit;
use App\Support\OrderStatusFlow;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OrderInventoryReservationService
{
    public function __construct(
        private readonly BranchInventoryService $branchInventoryService,
        private readonly UsedUnitInventoryService $usedUnitInventoryService,
    ) {}

    public function reserve(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->inventory_reservation_status !== null) {
                throw new \LogicException('Inventory has already been reserved for this order.');
            }

            $items = $lockedOrder->items()->orderBy('product_variant_id')->get();

            if ($lockedOrder->branch_id !== null) {
                $branch = Branch::query()->lockForUpdate()->findOrFail($lockedOrder->branch_id);
                $this->branchInventoryService->deductStock($branch, $items);
            } else {
                foreach ($items as $item) {
                    $variant = ProductVariant::query()
                        ->with('product')
                        ->lockForUpdate()
                        ->findOrFail($item->product_variant_id);

                    if ($variant->stock_quantity < $item->quantity) {
                        throw ValidationException::withMessages([
                            'cart' => "{$variant->product->name} chỉ còn {$variant->stock_quantity} sản phẩm.",
                        ]);
                    }

                    $variant->decrement('stock_quantity', $item->quantity);
                    $variant->forceFill(['last_sold_at' => now()])->save();
                }
            }

            $lockedOrder->forceFill([
                'inventory_reservation_status' => 'reserved',
                'inventory_reservation_expires_at' => $this->expiryForPaymentMethod(
                    $lockedOrder->payment_method,
                ),
            ])->save();

            $order->setRawAttributes($lockedOrder->getAttributes(), true);
        }, attempts: 3);
    }

    public function recordReservation(Order $order): void
    {
        $order->forceFill([
            'inventory_reservation_status' => 'reserved',
            'inventory_reservation_expires_at' => $this->expiryForPaymentMethod(
                $order->payment_method,
            ),
        ])->save();
    }

    public function refreshExpiryForPaymentMethod(Order $lockedOrder, string $newPaymentMethod): void
    {
        if ($lockedOrder->inventory_reservation_status === 'released' || $lockedOrder->inventory_reservation_status === 'committed') {
            return;
        }

        $anchor = $lockedOrder->created_at?->copy() ?? now();

        if ($newPaymentMethod === 'cod') {
            $newExpiry = $anchor->copy()->addMinutes($this->reservationMinutes('cod'));
        } else {
            $onlineMinutes = $this->reservationMinutes($newPaymentMethod);
            $maxOnlineCeiling = $anchor->copy()->addMinutes(max(60, $onlineMinutes));
            $candidate = now()->addMinutes($onlineMinutes);
            $newExpiry = $candidate->gt($maxOnlineCeiling) ? $maxOnlineCeiling : $candidate;
        }

        $lockedOrder->forceFill([
            'inventory_reservation_status' => $lockedOrder->inventory_reservation_status ?? 'reserved',
            'inventory_reservation_expires_at' => $newExpiry,
        ])->save();

        UsedDeviceUnit::query()
            ->where('locked_by_order_id', $lockedOrder->id)
            ->where('status', UsedDeviceUnit::STATUS_LOCKED)
            ->update(['locked_until' => $newExpiry]);
    }

    public function commit(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->inventory_reservation_status === 'released') {
                return false;
            }

            if ($lockedOrder->inventory_reservation_status === 'committed') {
                return true;
            }

            $lockedOrder->forceFill([
                'inventory_reservation_status' => 'committed',
                'inventory_reservation_expires_at' => null,
            ])->save();

            $this->usedUnitInventoryService->commitOrderUnits($lockedOrder);

            $order->setRawAttributes($lockedOrder->getAttributes(), true);

            return true;
        }, attempts: 3);
    }

    public function release(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            return $this->releaseLockedOrder($lockedOrder, $order);
        }, attempts: 3);
    }

    public function expiresAt(Order $order): ?Carbon
    {
        if ($order->inventory_reservation_expires_at !== null) {
            return $order->inventory_reservation_expires_at;
        }

        if ($order->created_at === null) {
            return null;
        }

        return $order->created_at->copy()->addMinutes(
            $this->reservationMinutes($order->payment_method),
        );
    }

    public function isExpired(Order $order, ?Carbon $at = null): bool
    {
        $expiresAt = $this->expiresAt($order);

        return $expiresAt !== null && $expiresAt->lte($at ?? now());
    }

    public function expireIfOverdue(Order $candidate): bool
    {
        return DB::transaction(function () use ($candidate): bool {
            $order = Order::query()->lockForUpdate()->find($candidate->id);

            if (
                $order === null
                || $order->status !== 'pending'
                || ! in_array($order->payment_status, ['unpaid', 'failed', 'installment_approved'], true)
                || ! $this->isExpired($order)
            ) {
                return false;
            }

            $this->releaseLockedOrder($order);
            $reason = OrderStatusFlow::defaultLogMessage($order, OrderStatusFlow::STATUS_EXPIRED);
            $nextOrderStatus = OrderStatusFlow::isStorePickup($order)
                ? OrderStatusFlow::STATUS_EXPIRED
                : OrderStatusFlow::STATUS_CANCELLED;

            $order->update([
                'status' => $nextOrderStatus,
                'payment_status' => 'unpaid',
                'cancel_reason' => $reason,
                'version' => ((int) $order->version) + 1,
            ]);
            $order->paymentTransactions()
                ->where('status', 'pending')
                ->update(['status' => 'expired']);
            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => OrderStatusFlow::STATUS_EXPIRED,
                'description' => $reason,
            ]);

            $orderId = (int) $order->id;
            DB::afterCommit(static function () use ($orderId): void {
                $expiredOrder = Order::query()->with('items')->find($orderId);
                if ($expiredOrder !== null) {
                    app(AtomicStockService::class)->restoreOrderStock($expiredOrder);
                }
            });

            return true;
        }, attempts: 3);
    }

    private function releaseLockedOrder(Order $order, ?Order $originalOrder = null): bool
    {
        if ($order->inventory_reservation_status === 'released') {
            return false;
        }

        $this->usedUnitInventoryService->releaseOrderUnits($order);
        app(CouponService::class)->rollbackCoupon($order);
        app(CampaignStockService::class)->restoreForOrder($order);
        app(LoyaltyLedgerService::class)->refundOrderRedemptions($order);

        $newItems = $order->items()->whereNull('used_device_unit_id')->orderBy('product_variant_id')->get();

        if ($newItems->isNotEmpty()) {
            if ($order->branch_id !== null) {
                $this->branchInventoryService->restoreStock($order);
            } else {
                foreach ($newItems as $item) {
                    $variant = ProductVariant::query()
                        ->whereKey($item->product_variant_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $beforeStock = (int) $variant->stock_quantity;
                    $variant->increment('stock_quantity', $item->quantity);

                    if ($beforeStock <= 0 && ($beforeStock + (int) $item->quantity) > 0 && $variant->is_active) {
                        $variantId = (int) $variant->id;
                        DB::afterCommit(static function () use ($variantId): void {
                            try {
                                $freshVariant = ProductVariant::query()->with('product')->find($variantId);
                                if ($freshVariant !== null) {
                                    app(BackInStockService::class)->notifyForVariant($freshVariant);
                                }
                            } catch (\Throwable $e) {
                                Log::warning('Failed to trigger back-in-stock notifications after order release.', [
                                    'product_variant_id' => $variantId,
                                    'exception' => $e->getMessage(),
                                ]);
                            }
                        });
                    }
                }
            }
        }

        $order->forceFill([
            'inventory_reservation_status' => 'released',
            'inventory_reservation_expires_at' => null,
        ])->save();

        if ($originalOrder !== null) {
            $originalOrder->setRawAttributes($order->getAttributes(), true);
        }

        return true;
    }

    private function expiryForPaymentMethod(string $paymentMethod): Carbon
    {
        return now()->addMinutes($this->reservationMinutes($paymentMethod));
    }

    private function reservationMinutes(string $paymentMethod): int
    {
        $key = match ($paymentMethod) {
            'cod' => 'cod',
            default => 'online',
        };

        return (int) config("store.inventory_reservation.minutes.{$key}");
    }
}
