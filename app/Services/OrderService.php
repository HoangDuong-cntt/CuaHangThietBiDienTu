<?php

namespace App\Services;

use App\DTOs\CouponCalculationResult;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\UsedDeviceUnit;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\WarrantyPackage;
use App\Support\OrderStatusFlow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CouponService $couponService,
        private readonly ShippingService $shippingService,
        private readonly BranchInventoryService $branchInventoryService,
        private readonly LoyaltyLedgerService $loyaltyLedgerService,
        private readonly LoyaltyPointCalculator $loyaltyPointCalculator,
        private readonly LoyaltySettings $loyaltySettings,
        private readonly AtomicStockService $atomicStockService,
        private readonly AtomicCouponService $atomicCouponService,
        private readonly OrderInventoryReservationService $inventoryReservationService,
        private readonly CampaignStockService $campaignStockService,
        private readonly CampaignPricingService $campaignPricingService,
        private readonly UsedUnitInventoryService $usedUnitInventoryService,
    ) {}

    /**
     * @param array{
     *     address_id?: int|null,
     *     receiver_name?: string,
     *     receiver_phone?: string,
     *     province?: string,
     *     district?: string,
     *     ward?: string,
     *     street_address?: string,
     *     note?: string|null,
     *     shipping_method: string,
     *     coupon_code?: string|null
     * } $checkoutData
     */
    public function placeOrder(User $user, array $checkoutData): Order
    {
        $preferredBranchId = isset($checkoutData['branch_id']) && $checkoutData['branch_id'] !== ''
            ? (int) $checkoutData['branch_id']
            : null;
        $reservation = ['reserved' => false, 'branch_id' => null, 'items' => []];
        $reservedBranchId = null;
        $couponReservation = ['reserved' => false, 'coupon_id' => null, 'code' => null, 'key' => null];

        if ($this->atomicStockService->isEnabled()) {
            [$reservation, $reservedBranchId] = $this->reserveStockBeforeTransaction(
                $user,
                $checkoutData,
                $preferredBranchId,
            );
        }

        if (isset($checkoutData['coupon_code']) && trim((string) $checkoutData['coupon_code']) !== '') {
            try {
                $couponReservation = $this->atomicCouponService->reserve((string) $checkoutData['coupon_code']);
            } catch (\Throwable $e) {
                if ($reservation['reserved']) {
                    $this->atomicStockService->release($reservation);
                }

                throw $e;
            }
        }

        try {
            return DB::transaction(function () use ($user, $checkoutData, $preferredBranchId, $reservedBranchId): Order {
                $cart = $user->cart()->lockForUpdate()->first();

                if ($cart === null) {
                    throw ValidationException::withMessages([
                        'cart' => 'Giỏ hàng đang trống.',
                    ]);
                }

                $cartItems = $cart->items()
                    ->with(['usedUnit', 'warrantyPackage'])
                    ->orderBy('product_variant_id')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($cartItems->isEmpty()) {
                    throw ValidationException::withMessages([
                        'cart' => 'Giỏ hàng đang trống.',
                    ]);
                }

                $fulfillmentType = ($checkoutData['fulfillment_type'] ?? 'delivery') === 'store_pickup'
                    ? 'store_pickup'
                    : 'delivery';

                $address = $this->shippingAddress($user, $checkoutData, $fulfillmentType);
                $lockedItems = [];
                $usedUnitIdsToLock = [];
                $requiredNewStockByVariant = [];
                $requiredNewQtyByProduct = [];
                $matchedPreorderIds = [];
                $subtotalMinorUnits = 0;

                foreach ($cartItems as $cartItem) {
                    $variant = ProductVariant::query()
                        ->with('product')
                        ->lockForUpdate()
                        ->findOrFail($cartItem->product_variant_id);

                    $usedUnit = null;
                    if ($cartItem->used_device_unit_id !== null) {
                        $usedUnit = UsedDeviceUnit::query()
                            ->with('branch')
                            ->lockForUpdate()
                            ->findOrFail($cartItem->used_device_unit_id);

                        if ($usedUnit->status === UsedDeviceUnit::STATUS_LOCKED && $usedUnit->locked_until !== null && $usedUnit->locked_until->isPast()) {
                            $usedUnit->forceFill([
                                'status' => UsedDeviceUnit::STATUS_AVAILABLE,
                                'locked_by_order_id' => null,
                                'locked_until' => null,
                            ])->save();
                        }

                        if (! $usedUnit->isAvailableForSale()) {
                            throw ValidationException::withMessages([
                                'cart' => "Chiếc {$variant->product->name} (IMEI {$usedUnit->maskedImei()}) vừa được khách hàng khác giữ hoặc đã bán.",
                            ]);
                        }

                        $usedUnitIdsToLock[] = $usedUnit->id;
                        $unitPrice = number_format((float) $usedUnit->selling_price, 2, '.', '');
                    } else {
                        if (! $variant->is_active || ! $variant->product->is_active) {
                            throw ValidationException::withMessages([
                                'cart' => "{$variant->product->name} hiện không thể đặt hàng.",
                            ]);
                        }

                        $requiredNewQtyByProduct[$variant->product_id] = ($requiredNewQtyByProduct[$variant->product_id] ?? 0) + (int) $cartItem->quantity;
                        $matchedPreorder = app(PreorderService::class)->assertCanPurchaseVariant(
                            $variant,
                            $requiredNewQtyByProduct[$variant->product_id],
                            $user,
                            request(),
                        );
                        if ($matchedPreorder !== null) {
                            $matchedPreorderIds[] = $matchedPreorder->id;
                        }

                        $requiredNewStockByVariant[$variant->id] = ($requiredNewStockByVariant[$variant->id] ?? 0) + (int) $cartItem->quantity;

                        if ($requiredNewStockByVariant[$variant->id] > $variant->stock_quantity) {
                            throw ValidationException::withMessages([
                                'cart' => "{$variant->product->name} chỉ còn {$variant->stock_quantity} sản phẩm.",
                            ]);
                        }

                        $qty = (int) $cartItem->quantity;
                        $campaignConsumption = $this->campaignStockService->consumeForOrderItem((int) $variant->product_id, $qty);
                        $campaignProduct = $campaignConsumption['campaign_product'] ?? null;

                        if ($campaignProduct !== null && $campaignConsumption['consumed_quantity'] > 0) {
                            $campaignLine = $this->campaignPricingService->calculateLineForQuantity(
                                $variant,
                                $qty,
                                $campaignProduct,
                                (int) $campaignConsumption['consumed_quantity']
                            );
                            $unitPrice = $campaignLine['effective_unit_price'];
                            $productLineTotalMinor = $this->toMinorUnits($campaignLine['line_total']);
                        } else {
                            $unitPrice = $variant->currentPrice();
                            $productLineTotalMinor = $this->toMinorUnits($unitPrice) * $qty;
                        }
                    }

                    $warrantyPackage = $cartItem->warranty_package_id !== null
                        ? WarrantyPackage::query()->active()->find($cartItem->warranty_package_id)
                        : null;
                    $warrantyPrice = $warrantyPackage !== null
                        ? number_format((float) $warrantyPackage->price, 2, '.', '')
                        : '0.00';

                    $qty = $usedUnit !== null ? 1 : (int) $cartItem->quantity;
                    if ($usedUnit !== null) {
                        $campaignConsumption = ['campaign_product_id' => null, 'consumed_quantity' => 0, 'campaign_product' => null];
                        $productLineTotalMinor = $this->toMinorUnits($unitPrice) * $qty;
                    }
                    $lineTotalMinor = $productLineTotalMinor + ($this->toMinorUnits($warrantyPrice) * $qty);
                    $subtotalMinorUnits += $lineTotalMinor;
                    $lockedItems[] = [$cartItem, $variant, $unitPrice, $usedUnit, $warrantyPackage, $warrantyPrice, $qty, $campaignConsumption, $lineTotalMinor];
                }

                $couponResult = null;
                $discountMinorUnits = 0;
                $bundleLines = [];
                $qtyByProductId = [];

                foreach ($lockedItems as [$cartItem, $variant, $unitPrice, $usedUnit, $warrantyPackage, $warrantyPrice, $qty]) {
                    if ($usedUnit === null) {
                        $pid = (int) $variant->product_id;
                        $qtyByProductId[$pid] = ($qtyByProductId[$pid] ?? 0) + (int) $qty;
                        $bundleLines[] = [
                            'product_id' => $pid,
                            'variant_id' => (int) $variant->id,
                            'quantity' => (int) $qty,
                            'unit_price' => (float) $unitPrice,
                        ];
                    }
                }

                $promotionService = app(ProductPromotionService::class);
                $bundleResult = $promotionService->calculateBundleDiscounts($bundleLines);
                $bundleDiscountMinorUnits = $this->toMinorUnits(
                    number_format((float) $bundleResult['total_discount'], 2, '.', ''),
                );
                $discountMinorUnits += $bundleDiscountMinorUnits;

                $paymentMethod = (string) ($checkoutData['payment_method'] ?? 'cod');
                $giftResolution = $promotionService->resolveGiftsForOrder(
                    $qtyByProductId,
                    (float) $this->fromMinorUnits($subtotalMinorUnits),
                    $paymentMethod,
                );
                $giftPromoDiscountMinorUnits = $this->toMinorUnits(
                    number_format((float) $giftResolution['promo_discount'], 2, '.', ''),
                );
                $discountMinorUnits += $giftPromoDiscountMinorUnits;

                if (isset($checkoutData['coupon_code']) && $checkoutData['coupon_code'] !== '') {
                    $couponResult = $this->couponService->validateAndCalculate(
                        $checkoutData['coupon_code'],
                        $this->fromMinorUnits($subtotalMinorUnits),
                        (int) $user->getKey(),
                        lockForUpdate: true,
                    );

                    if (! $couponResult->isValid || $couponResult->couponId === null) {
                        throw ValidationException::withMessages([
                            'coupon_code' => $couponResult->message,
                        ]);
                    }

                    $discountMinorUnits += $this->toMinorUnits(
                        number_format($couponResult->discountAmount, 2, '.', ''),
                    );
                }

                $discountMinorUnits = min($discountMinorUnits, $subtotalMinorUnits);

                $pointsToUse = (int) ($checkoutData['points_to_use'] ?? 0);
                $loyaltyDiscountMinorUnits = 0;
                $allocatedPointsByItem = [];
                $itemAmountsVnd = array_map(
                    static fn (array $row): int => intdiv((int) $row[8], 100),
                    $lockedItems,
                );
                $orderDiscountVnd = intdiv($discountMinorUnits, 100);

                if ($pointsToUse < 0) {
                    throw ValidationException::withMessages([
                        'points_to_use' => 'Số điểm sử dụng không hợp lệ.',
                    ]);
                }

                if ($pointsToUse > 0) {
                    $membership = $this->loyaltyLedgerService->lockMembership($user);
                    $loyaltyRules = $this->loyaltySettings->all();
                    $pointValueVnd = $loyaltyRules['point_value_vnd'];
                    $maximumRedeemablePoints = $this->loyaltyPointCalculator->maximumRedeemablePointsForItems(
                        $itemAmountsVnd,
                        $membership->available_points,
                        $loyaltyRules['maximum_redemption_percent'],
                        $pointValueVnd,
                        $orderDiscountVnd,
                    );

                    if ($pointsToUse > $maximumRedeemablePoints) {
                        throw ValidationException::withMessages([
                            'points_to_use' => 'Số điểm vượt số dư hoặc giới hạn đổi điểm '.$loyaltyRules['maximum_redemption_percent'].'% theo từng sản phẩm trong đơn.',
                        ]);
                    }

                    $allocatedPointsByItem = $this->loyaltyPointCalculator->allocatePointsAcrossItems(
                        $itemAmountsVnd,
                        $pointsToUse,
                        $loyaltyRules['maximum_redemption_percent'],
                        $pointValueVnd,
                        $orderDiscountVnd,
                    );

                    $loyaltyDiscountMinorUnits = $this->loyaltyPointCalculator->discountForPoints(
                        $pointsToUse,
                        $pointValueVnd,
                    ) * 100;
                }

                $newItemsForBranch = collect($lockedItems)
                    ->filter(static fn (array $row): bool => $row[3] === null)
                    ->map(static fn (array $row): array => [
                        'variant' => $row[1],
                        'quantity' => $row[6],
                    ])
                    ->values();

                $allItemsForWeight = collect($lockedItems)->map(static fn (array $row): array => [
                    'variant' => $row[1],
                    'quantity' => $row[6],
                ]);

                $firstUsedBranchId = collect($lockedItems)
                    ->pluck(3)
                    ->filter()
                    ->first()?->branch_id;

                $weightGrams = $this->shippingService->calculateWeightGrams($allItemsForWeight);
                $preferredBranchId = isset($checkoutData['branch_id']) && $checkoutData['branch_id'] !== ''
                    ? (int) $checkoutData['branch_id']
                    : ($firstUsedBranchId ? (int) $firstUsedBranchId : null);

                $pickupBranchId = isset($checkoutData['pickup_branch_id']) && $checkoutData['pickup_branch_id'] !== ''
                    ? (int) $checkoutData['pickup_branch_id']
                    : $preferredBranchId;

                $branch = $reservedBranchId !== null
                    ? Branch::query()->active()->find($reservedBranchId)
                    : $this->shippingService->resolveBestBranch(
                        $address['province'],
                        $newItemsForBranch,
                        $fulfillmentType === 'store_pickup' ? $pickupBranchId : $preferredBranchId,
                        $this->branchInventoryService,
                    );

                if ($reservedBranchId !== null && $branch === null) {
                    throw ValidationException::withMessages([
                        'branch_id' => 'Chi nhánh xuất hàng đã chọn hiện không khả dụng.',
                    ]);
                }

                if ($fulfillmentType === 'store_pickup') {
                    $pickupBranch = $pickupBranchId
                        ? Branch::query()->active()->find($pickupBranchId)
                        : $branch;

                    $shippingQuote = [
                        'label' => 'Đặt giữ & nhận tại cửa hàng',
                        'fee' => 0,
                    ];

                    if ($pickupBranch !== null && trim($address['shipping_address']) === '') {
                        $address['shipping_address'] = "Nhận tại chi nhánh {$pickupBranch->name} — {$pickupBranch->full_address}";
                    }
                    $pickupBranchId = $pickupBranch?->id;
                } else {
                    $shippingQuote = $this->shippingService->calculateForMethod(
                        $checkoutData['shipping_method'],
                        $address['province'],
                        $weightGrams,
                        (float) $this->fromMinorUnits($subtotalMinorUnits),
                        $branch,
                    );
                    $pickupBranchId = null;
                }

                $shippingFeeMinorUnits = $shippingQuote['fee'] * 100;
                $initialPaymentStatus = 'unpaid';

                $invoiceRequested = ! empty($checkoutData['invoice_requested']);

                $order = Order::query()->create([
                    'order_code' => 'ST'.now()->format('ymd').Str::upper(Str::random(8)),
                    'user_id' => $user->getKey(),
                    'branch_id' => $branch?->id,
                    'receiver_name' => $address['receiver_name'],
                    'receiver_phone' => $address['receiver_phone'],
                    'shipping_address' => $address['shipping_address'],
                    'shipping_method' => $shippingQuote['label'],
                    'fulfillment_type' => $fulfillmentType,
                    'pickup_branch_id' => $pickupBranchId,
                    'coupon_id' => $couponResult?->couponId,
                    'note' => $checkoutData['note'] ?? null,
                    'invoice_requested' => $invoiceRequested,
                    'invoice_company_name' => $invoiceRequested ? trim((string) ($checkoutData['invoice_company_name'] ?? '')) : null,
                    'invoice_tax_code' => $invoiceRequested ? trim((string) ($checkoutData['invoice_tax_code'] ?? '')) : null,
                    'invoice_address' => $invoiceRequested ? trim((string) ($checkoutData['invoice_address'] ?? '')) : null,
                    'invoice_email' => $invoiceRequested ? trim((string) ($checkoutData['invoice_email'] ?? '')) : null,
                    'subtotal' => $this->fromMinorUnits($subtotalMinorUnits),
                    'discount_amount' => $this->fromMinorUnits($discountMinorUnits),
                    'loyalty_discount_amount' => $this->fromMinorUnits($loyaltyDiscountMinorUnits),
                    'shipping_fee' => $this->fromMinorUnits($shippingFeeMinorUnits),
                    'total_amount' => $this->fromMinorUnits(
                        max(0, $subtotalMinorUnits - $discountMinorUnits - $loyaltyDiscountMinorUnits) + $shippingFeeMinorUnits,
                    ),
                    'status' => 'pending',
                    'payment_method' => $paymentMethod,
                    'payment_status' => $initialPaymentStatus,
                ]);

                foreach ($giftResolution['gifts'] as $giftRow) {
                    $order->gifts()->create($giftRow);
                }

                if ($pointsToUse > 0) {
                    $this->loyaltyLedgerService->redeem(
                        $user,
                        $pointsToUse,
                        'order:'.$order->id.':redeem',
                        $order,
                    );
                }

                if ($couponResult instanceof CouponCalculationResult && $couponResult->couponId !== null) {
                    $this->couponService->consumeCoupon(
                        $couponResult->couponId,
                        (int) $user->getKey(),
                        (int) $order->getKey(),
                    );
                }

                if (in_array($order->payment_method, ['vnpay', 'momo', 'paypal'], true)) {
                    $order->paymentTransactions()->create([
                        'transaction_ref' => 'PAY'.Str::upper(Str::random(17)),
                        'gateway' => $order->payment_method,
                        'amount' => $order->total_amount,
                        'status' => 'pending',
                    ]);
                }

                if ($branch !== null && $newItemsForBranch->isNotEmpty()) {
                    $this->branchInventoryService->deductStock($branch, $newItemsForBranch);
                }

                if ($usedUnitIdsToLock !== []) {
                    $lockExpiry = $this->inventoryReservationService->expiresAt($order)
                        ?? now()->addMinutes((int) config('store.inventory_reservation.minutes.online', 15));
                    $this->usedUnitInventoryService->lockUnitsForOrder($order, $usedUnitIdsToLock, $lockExpiry);
                }

                foreach ($lockedItems as $itemIndex => [$cartItem, $variant, $unitPrice, $usedUnit, $warrantyPackage, $warrantyPrice, $qty, $campaignConsumption, $lineTotalMinor]) {
                    if ($usedUnit === null && $branch === null) {
                        $variant->decrement('stock_quantity', $qty);
                        $variant->forceFill(['last_sold_at' => now()])->save();
                    }

                    Product::query()
                        ->whereKey($variant->product_id)
                        ->increment('total_sold', $qty);

                    $baseWarrantyMonths = $usedUnit !== null
                        ? (int) $usedUnit->warranty_months
                        : (int) $variant->product->warranty_months;
                    $totalWarrantyMonths = $baseWarrantyMonths + (int) ($warrantyPackage?->extra_months ?? 0);

                    $variantLabel = $this->variantDescription($variant);
                    if ($usedUnit !== null) {
                        $likeNewTag = "Like New {$usedUnit->cosmetic_grade} · Pin {$usedUnit->battery_health_percent}% · {$usedUnit->origin_market} · IMEI {$usedUnit->imei}";
                        $variantLabel = $variantLabel ? "{$variantLabel} ({$likeNewTag})" : $likeNewTag;
                    }

                    OrderItem::query()->create([
                        'order_id' => $order->id,
                        'product_variant_id' => $variant->id,
                        'used_device_unit_id' => $usedUnit?->id,
                        'imei_snapshot' => $usedUnit?->imei,
                        'warranty_package_id' => $warrantyPackage?->id,
                        'warranty_package_name' => $warrantyPackage?->name,
                        'warranty_package_price' => $warrantyPrice,
                        'marketing_campaign_product_id' => $campaignConsumption['campaign_product_id'],
                        'campaign_quantity' => $campaignConsumption['consumed_quantity'],
                        'product_name' => $variant->product->name,
                        'variant_info' => $variantLabel,
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'total_price' => $this->fromMinorUnits($lineTotalMinor),
                        'loyalty_points_used' => (int) ($allocatedPointsByItem[$itemIndex] ?? 0),
                        'warranty_months_snapshot' => $totalWarrantyMonths,
                        'warranty_expires_at' => null,
                    ]);
                }

                $this->inventoryReservationService->recordReservation($order);

                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'status' => 'pending',
                    'description' => OrderStatusFlow::defaultLogMessage($order, OrderStatusFlow::STATUS_PENDING),
                ]);

                if ($matchedPreorderIds !== []) {
                    app(PreorderService::class)->markPreordersConverted($matchedPreorderIds, $order);
                }

                $this->cartService->clear($user);

                return $order->load(['items', 'statusHistories', 'paymentTransactions']);
            }, attempts: 3);
        } catch (\Throwable $e) {
            if ($reservation['reserved']) {
                if ($this->isStockMismatchException($e)) {
                    $this->atomicStockService->invalidateReservation($reservation);
                } else {
                    $this->atomicStockService->release($reservation);
                }
            }

            if ($couponReservation['reserved']) {
                if ($this->isCouponQuotaMismatchException($e) && $couponReservation['coupon_id'] !== null) {
                    $this->atomicCouponService->invalidate((int) $couponReservation['coupon_id']);
                } else {
                    $this->atomicCouponService->release($couponReservation);
                }
            }

            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $checkoutData
     * @return array{0: array{reserved: bool, branch_id: int|null, items: list<array{key: string, variant_id: int, quantity: int, name: string}>}, 1: int|null}
     */
    private function reserveStockBeforeTransaction(User $user, array $checkoutData, ?int $preferredBranchId): array
    {
        $cart = $user->cart()->first();

        if ($cart === null) {
            return [['reserved' => false, 'branch_id' => null, 'items' => []], null];
        }

        $cartItems = $cart->items()
            ->with('variant.product')
            ->whereNull('used_device_unit_id')
            ->orderBy('product_variant_id')
            ->get();

        if ($cartItems->isEmpty()) {
            return [['reserved' => false, 'branch_id' => null, 'items' => []], null];
        }

        $fulfillmentType = ($checkoutData['fulfillment_type'] ?? 'delivery') === 'store_pickup' ? 'store_pickup' : 'delivery';
        $address = $this->shippingAddress($user, $checkoutData, $fulfillmentType);
        $itemsForBranch = $cartItems->map(static fn ($cartItem): array => [
            'variant' => $cartItem->variant,
            'quantity' => $cartItem->quantity,
        ]);

        if ($preferredBranchId === null) {
            $firstUsedBranchId = $cart->items()
                ->whereNotNull('used_device_unit_id')
                ->with('usedDeviceUnit:id,branch_id')
                ->get()
                ->pluck('usedDeviceUnit.branch_id')
                ->filter()
                ->first();

            if ($firstUsedBranchId !== null) {
                $preferredBranchId = (int) $firstUsedBranchId;
            }
        }

        $pickupBranchId = isset($checkoutData['pickup_branch_id']) && $checkoutData['pickup_branch_id'] !== ''
            ? (int) $checkoutData['pickup_branch_id']
            : $preferredBranchId;

        $branch = $this->shippingService->resolveBestBranch(
            $address['province'],
            $itemsForBranch,
            $fulfillmentType === 'store_pickup' ? $pickupBranchId : $preferredBranchId,
            $this->branchInventoryService,
        );

        $reservation = $this->atomicStockService->reserve($cartItems, $branch);

        return [
            $reservation,
            $reservation['reserved'] ? $branch?->id : null,
        ];
    }

    private function isCouponQuotaMismatchException(\Throwable $e): bool
    {
        if (! $e instanceof ValidationException) {
            return false;
        }

        $couponMessage = (string) ($e->errors()['coupon_code'][0] ?? '');

        return str_contains($couponMessage, 'hết lượt sử dụng');
    }

    private function isStockMismatchException(\Throwable $e): bool
    {
        if (! $e instanceof ValidationException) {
            return false;
        }

        $errors = $e->errors();
        $cartMessage = (string) ($errors['cart'][0] ?? '');
        $branchMessage = (string) ($errors['branch_id'][0] ?? '');

        return str_contains($cartMessage, 'chỉ còn') || str_contains($branchMessage, 'chỉ còn');
    }

    /**
     * @param  array<string, mixed>  $checkoutData
     * @return array{receiver_name: string, receiver_phone: string, shipping_address: string, province: string}
     */
    private function shippingAddress(User $user, array $checkoutData, string $fulfillmentType = 'delivery'): array
    {
        if (isset($checkoutData['address_id']) && $checkoutData['address_id'] !== '') {
            $address = UserAddress::query()
                ->where('user_id', $user->getKey())
                ->findOrFail($checkoutData['address_id']);

            return [
                'receiver_name' => $address->receiver_name,
                'receiver_phone' => $address->receiver_phone,
                'province' => $address->province,
                'shipping_address' => $address->full_address,
            ];
        }

        $province = (string) ($checkoutData['province'] ?? '');
        $district = (string) ($checkoutData['district'] ?? '');
        $parts = array_filter([
            $checkoutData['street_address'] ?? '',
            $checkoutData['ward'] ?? '',
            $district !== '' && $district !== $province ? $district : '',
            $province,
        ]);

        return [
            'receiver_name' => (string) ($checkoutData['receiver_name'] ?? $user->name),
            'receiver_phone' => (string) ($checkoutData['receiver_phone'] ?? $user->phone ?? ''),
            'province' => $province !== '' ? $province : (string) config('store.origin.province', 'Tỉnh Khánh Hòa'),
            'shipping_address' => implode(', ', $parts) ?: ($fulfillmentType === 'store_pickup' ? 'Nhận trực tiếp tại cửa hàng' : ''),
        ];
    }

    private function variantDescription(ProductVariant $variant): ?string
    {
        $details = array_filter([
            $variant->color_name,
            $variant->ram,
            $variant->storage,
        ]);

        return $details === [] ? null : implode(' / ', $details);
    }

    private function toMinorUnits(string $amount): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
            throw new \UnexpectedValueException('Product variant price must be a non-negative decimal amount.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function fromMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
