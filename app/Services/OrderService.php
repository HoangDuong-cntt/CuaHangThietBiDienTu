<?php

namespace App\Services;

use App\DTOs\CouponCalculationResult;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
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

        if ($this->atomicStockService->isEnabled()) {
            [$reservation, $reservedBranchId] = $this->reserveStockBeforeTransaction(
                $user,
                $checkoutData,
                $preferredBranchId,
            );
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
                    ->orderBy('product_variant_id')
                    ->lockForUpdate()
                    ->get();

                if ($cartItems->isEmpty()) {
                    throw ValidationException::withMessages([
                        'cart' => 'Giỏ hàng đang trống.',
                    ]);
                }

                $address = $this->shippingAddress($user, $checkoutData);
                $lockedItems = [];
                $subtotalMinorUnits = 0;

                foreach ($cartItems as $cartItem) {
                    $variant = ProductVariant::query()
                        ->with('product')
                        ->lockForUpdate()
                        ->findOrFail($cartItem->product_variant_id);

                    if (! $variant->is_active || ! $variant->product->is_active) {
                        throw ValidationException::withMessages([
                            'cart' => "{$variant->product->name} hiện không thể đặt hàng.",
                        ]);
                    }

                    if ($cartItem->quantity > $variant->stock_quantity) {
                        throw ValidationException::withMessages([
                            'cart' => "{$variant->product->name} chỉ còn {$variant->stock_quantity} sản phẩm.",
                        ]);
                    }

                    $unitPrice = $variant->currentPrice();
                    $subtotalMinorUnits += $this->toMinorUnits($unitPrice) * $cartItem->quantity;
                    $lockedItems[] = [$cartItem, $variant, $unitPrice];
                }

                $couponResult = null;
                $discountMinorUnits = 0;

                if (isset($checkoutData['coupon_code']) && $checkoutData['coupon_code'] !== '') {
                    $couponResult = $this->couponService->validateAndCalculate(
                        $checkoutData['coupon_code'],
                        $this->fromMinorUnits($subtotalMinorUnits),
                        (int) $user->getKey(),
                    );

                    if (! $couponResult->isValid || $couponResult->couponId === null) {
                        throw ValidationException::withMessages([
                            'coupon_code' => $couponResult->message,
                        ]);
                    }

                    $discountMinorUnits = $this->toMinorUnits(
                        number_format($couponResult->discountAmount, 2, '.', ''),
                    );
                }

                $itemsForBranch = collect($lockedItems)->map(static fn (array $row): array => [
                    'variant' => $row[1],
                    'quantity' => $row[0]->quantity,
                ]);

                $weightGrams = $this->shippingService->calculateWeightGrams($itemsForBranch);
                $branch = $reservedBranchId !== null
                    ? Branch::query()->active()->find($reservedBranchId)
                    : $this->shippingService->resolveBestBranch(
                        $address['province'],
                        $itemsForBranch,
                        $preferredBranchId,
                        $this->branchInventoryService,
                    );

                if ($reservedBranchId !== null && $branch === null) {
                    throw ValidationException::withMessages([
                        'branch_id' => 'Chi nhánh xuất hàng đã chọn hiện không khả dụng.',
                    ]);
                }

                $discountMinorUnits = $this->toMinorUnits(
                    number_format($couponResult->discountAmount, 2, '.', ''),
                );
            }

            $pointsToUse = (int) ($checkoutData['points_to_use'] ?? 0);
            $loyaltyDiscountMinorUnits = 0;

            if ($pointsToUse < 0) {
                throw ValidationException::withMessages([
                    'points_to_use' => 'Số điểm sử dụng không hợp lệ.',
                ]);
            }

            if ($pointsToUse > 0) {
                $membership = $this->loyaltyLedgerService->lockMembership($user);
                $loyaltyRules = $this->loyaltySettings->all();
                $pointValueVnd = $loyaltyRules['point_value_vnd'];
                $maximumRedeemablePoints = $this->loyaltyPointCalculator->maximumRedeemablePoints(
                    intdiv(max(0, $subtotalMinorUnits - $discountMinorUnits), 100),
                    $membership->available_points,
                    $loyaltyRules['maximum_redemption_percent'],
                    $pointValueVnd,
                );

                if ($pointsToUse > $maximumRedeemablePoints) {
                    throw ValidationException::withMessages([
                        'points_to_use' => 'Số điểm vượt số dư hoặc giới hạn đổi điểm 10% tiền hàng của đơn.',
                    ]);
                }

                $loyaltyDiscountMinorUnits = $this->loyaltyPointCalculator->discountForPoints(
                    $pointsToUse,
                    $pointValueVnd,
                ) * 100;
            }

            $itemsForBranch = collect($lockedItems)->map(static fn (array $row): array => [
                'variant' => $row[1],
                'quantity' => $row[0]->quantity,
            ]);

            $weightGrams = $this->shippingService->calculateWeightGrams($itemsForBranch);
            $preferredBranchId = isset($checkoutData['branch_id']) && $checkoutData['branch_id'] !== ''
                ? (int) $checkoutData['branch_id']
                : null;
            $branch = $this->shippingService->resolveBestBranch(
                $address['province'],
                $itemsForBranch,
                $preferredBranchId,
                $this->branchInventoryService,
            );

            $shippingQuote = $this->shippingService->calculateForMethod(
                $checkoutData['shipping_method'],
                $address['province'],
                $weightGrams,
                (float) $this->fromMinorUnits($subtotalMinorUnits),
                $branch,
            );

            $shippingFeeMinorUnits = $shippingQuote['fee'] * 100;
            $order = Order::query()->create([
                'order_code' => 'ST'.now()->format('ymd').Str::upper(Str::random(8)),
                'user_id' => $user->getKey(),
                'branch_id' => $branch?->id,
                'receiver_name' => $address['receiver_name'],
                'receiver_phone' => $address['receiver_phone'],
                'shipping_address' => $address['shipping_address'],
                'shipping_method' => $shippingQuote['label'],
                'coupon_id' => $couponResult?->couponId,
                'note' => $checkoutData['note'] ?? null,
                'subtotal' => $this->fromMinorUnits($subtotalMinorUnits),
                'discount_amount' => $this->fromMinorUnits($discountMinorUnits),
                'loyalty_discount_amount' => $this->fromMinorUnits($loyaltyDiscountMinorUnits),
                'shipping_fee' => $this->fromMinorUnits($shippingFeeMinorUnits),
                'total_amount' => $this->fromMinorUnits(
                    $subtotalMinorUnits - $discountMinorUnits - $loyaltyDiscountMinorUnits + $shippingFeeMinorUnits,
                ),
                'status' => 'pending',
                'payment_method' => $checkoutData['payment_method'] ?? 'cod',
                'payment_status' => 'unpaid',
            ]);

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

                $shippingFeeMinorUnits = $shippingQuote['fee'] * 100;
                $order = Order::query()->create([
                    'order_code' => 'ST'.now()->format('ymd').Str::upper(Str::random(8)),
                    'user_id' => $user->getKey(),
                    'branch_id' => $branch?->id,
                    'receiver_name' => $address['receiver_name'],
                    'receiver_phone' => $address['receiver_phone'],
                    'shipping_address' => $address['shipping_address'],
                    'shipping_method' => $shippingQuote['label'],
                    'coupon_id' => $couponResult?->couponId,
                    'note' => $checkoutData['note'] ?? null,
                    'subtotal' => $this->fromMinorUnits($subtotalMinorUnits),
                    'discount_amount' => $this->fromMinorUnits($discountMinorUnits),
                    'shipping_fee' => $this->fromMinorUnits($shippingFeeMinorUnits),
                    'total_amount' => $this->fromMinorUnits(
                        $subtotalMinorUnits - $discountMinorUnits + $shippingFeeMinorUnits,
                    ),
                    'status' => 'pending',
                    'payment_method' => $checkoutData['payment_method'] ?? 'cod',
                    'payment_status' => 'unpaid',
                ]);

                if ($couponResult instanceof CouponCalculationResult && $couponResult->couponId !== null) {
                    $this->couponService->consumeCoupon(
                        $couponResult->couponId,
                        (int) $user->getKey(),
                        (int) $order->getKey(),
                    );
                }

                if ($order->payment_method === 'vnpay') {
                    $order->paymentTransactions()->create([
                        'transaction_ref' => 'PAY'.Str::upper(Str::random(17)),
                        'gateway' => 'vnpay',
                        'amount' => $order->total_amount,
                        'status' => 'pending',
                    ]);
                }

                if ($branch !== null) {
                    $this->branchInventoryService->deductStock($branch, $itemsForBranch);
                }

                foreach ($lockedItems as [$cartItem, $variant, $unitPrice]) {
                    if ($branch === null) {
                        $variant->decrement('stock_quantity', $cartItem->quantity);
                        $variant->forceFill(['last_sold_at' => now()])->save();
                    }

                    OrderItem::query()->create([
                        'order_id' => $order->id,
                        'product_variant_id' => $variant->id,
                        'product_name' => $variant->product->name,
                        'variant_info' => $this->variantDescription($variant),
                        'quantity' => $cartItem->quantity,
                        'unit_price' => $unitPrice,
                        'total_price' => $this->fromMinorUnits($this->toMinorUnits($unitPrice) * $cartItem->quantity),
                        'warranty_expires_at' => null,
                    ]);
                }

                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'status' => 'pending',
                    'description' => 'Đơn hàng được tạo.',
                ]);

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
            ->orderBy('product_variant_id')
            ->get();

        if ($cartItems->isEmpty()) {
            return [['reserved' => false, 'branch_id' => null, 'items' => []], null];
        }

        $address = $this->shippingAddress($user, $checkoutData);
        $itemsForBranch = $cartItems->map(static fn ($cartItem): array => [
            'variant' => $cartItem->variant,
            'quantity' => $cartItem->quantity,
        ]);

        $branch = $this->shippingService->resolveBestBranch(
            $address['province'],
            $itemsForBranch,
            $preferredBranchId,
            $this->branchInventoryService,
        );

        $reservation = $this->atomicStockService->reserve($cartItems, $branch);

        return [
            $reservation,
            $reservation['reserved'] ? $branch?->id : null,
        ];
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
    private function shippingAddress(User $user, array $checkoutData): array
    {
        if (isset($checkoutData['address_id'])) {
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
            'receiver_name' => $checkoutData['receiver_name'],
            'receiver_phone' => $checkoutData['receiver_phone'],
            'province' => $province,
            'shipping_address' => implode(', ', $parts),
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
