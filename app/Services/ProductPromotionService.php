<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\ProductGift;
use Illuminate\Support\Collection;

class ProductPromotionService
{
    /**
     * Lấy danh sách combo / phụ kiện mua kèm giảm thêm đang hoạt động và còn hàng cho trang sản phẩm.
     *
     * @return Collection<int, ProductBundle>
     */
    public function bundlesForProduct(Product $product): Collection
    {
        return ProductBundle::query()
            ->active()
            ->where('product_id', $product->id)
            ->with([
                'bundledProduct' => static fn ($q) => $q->where('is_active', true)->with([
                    'images' => static fn ($iq) => $iq->orderBy('sort_order'),
                    'variants' => static fn ($vq) => $vq->where('is_active', true)->where('stock_quantity', '>', 0)->orderBy('price'),
                ]),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(static fn (ProductBundle $bundle): bool => $bundle->bundledProduct !== null && $bundle->bundledProduct->variants->isNotEmpty())
            ->values();
    }

    /**
     * Lấy danh sách quà tặng & ưu đãi kèm theo đang còn hiệu lực cho sản phẩm
     * (bao gồm quà gắn riêng với sản phẩm và ưu đãi theo phương thức thanh toán áp dụng toàn shop).
     *
     * @return Collection<int, ProductGift>
     */
    public function giftsForProduct(Product $product): Collection
    {
        return ProductGift::query()
            ->live()
            ->where(static function ($q) use ($product): void {
                $q->where('product_id', $product->id)
                    ->orWhere(static function ($sq): void {
                        $sq->whereNull('product_id')->whereNotNull('payment_method');
                    });
            })
            ->with('giftProduct:id,name,slug')
            ->orderByRaw('CASE WHEN product_id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Tính toán giảm giá mua kèm (combo/bundle) cho danh sách sản phẩm trong giỏ hàng hoặc checkout.
     *
     * @param  iterable<int, array{product_id: int, variant_id: int, quantity: int, unit_price: float}>  $lines
     * @return array{
     *     total_discount: float,
     *     applied_bundles: list<array{bundle_id: int, main_product_id: int, bundled_product_id: int, quantity: int, discount_amount: float, label: string}>
     * }
     */
    public function calculateBundleDiscounts(iterable $lines): array
    {
        $qtyByProduct = [];
        $unitPriceByProduct = [];

        foreach ($lines as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $qty = max(0, (int) ($line['quantity'] ?? 0));
            $unitPrice = max(0.0, (float) ($line['unit_price'] ?? 0));

            if ($productId <= 0 || $qty <= 0) {
                continue;
            }

            $qtyByProduct[$productId] = ($qtyByProduct[$productId] ?? 0) + $qty;
            if (! isset($unitPriceByProduct[$productId]) || $unitPrice < $unitPriceByProduct[$productId]) {
                $unitPriceByProduct[$productId] = $unitPrice;
            }
        }

        $productIds = array_keys($qtyByProduct);
        if (count($productIds) < 2) {
            return ['total_discount' => 0.0, 'applied_bundles' => []];
        }

        $bundles = ProductBundle::query()
            ->active()
            ->whereIn('product_id', $productIds)
            ->whereIn('bundled_product_id', $productIds)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $consumedBundledQty = [];
        $totalDiscount = 0.0;
        $appliedBundles = [];

        foreach ($bundles as $bundle) {
            $mainId = (int) $bundle->product_id;
            $bundledId = (int) $bundle->bundled_product_id;

            if ($mainId === $bundledId) {
                continue;
            }

            $mainQty = $qtyByProduct[$mainId] ?? 0;
            $availableBundledQty = max(0, ($qtyByProduct[$bundledId] ?? 0) - ($consumedBundledQty[$bundledId] ?? 0));
            $eligibleQty = min($availableBundledQty, $mainQty * max(1, (int) $bundle->max_quantity));

            if ($eligibleQty <= 0) {
                continue;
            }

            $unitDiscount = $bundle->discountForUnitPrice($unitPriceByProduct[$bundledId] ?? 0.0);
            if ($unitDiscount <= 0) {
                continue;
            }

            $lineDiscount = round($unitDiscount * $eligibleQty, 0);
            $consumedBundledQty[$bundledId] = ($consumedBundledQty[$bundledId] ?? 0) + $eligibleQty;
            $totalDiscount += $lineDiscount;

            $appliedBundles[] = [
                'bundle_id' => (int) $bundle->id,
                'main_product_id' => $mainId,
                'bundled_product_id' => $bundledId,
                'quantity' => $eligibleQty,
                'discount_amount' => $lineDiscount,
                'label' => $bundle->badgeText(),
            ];
        }

        return [
            'total_discount' => round($totalDiscount, 0),
            'applied_bundles' => $appliedBundles,
        ];
    }

    /**
     * Xác định các quà tặng kèm & ưu đãi theo phương thức thanh toán sẽ được gắn vào đơn hàng.
     *
     * @param  array<int, int>  $qtyByProductId
     * @return array{
     *     gifts: list<array{product_gift_id: int, source_product_id: int|null, title: string, description: string|null, discount_amount: float, quantity: int}>,
     *     promo_discount: float
     * }
     */
    public function resolveGiftsForOrder(array $qtyByProductId, float $subtotal, string $paymentMethod): array
    {
        $productIds = array_values(array_unique(array_filter(
            array_map('intval', array_keys($qtyByProductId)),
            static fn (int $id): bool => $id > 0,
        )));

        $liveGifts = ProductGift::query()
            ->live()
            ->where(static function ($q) use ($productIds, $paymentMethod): void {
                if ($productIds !== []) {
                    $q->whereIn('product_id', $productIds);
                }

                $q->orWhere(static function ($sq) use ($paymentMethod): void {
                    $sq->whereNull('product_id')
                        ->where('payment_method', $paymentMethod);
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $resolvedGifts = [];
        $promoDiscount = 0.0;

        foreach ($liveGifts as $gift) {
            if ($gift->min_order_amount > 0 && $subtotal < (float) $gift->min_order_amount) {
                continue;
            }

            if ($gift->payment_method !== null && $gift->payment_method !== $paymentMethod) {
                continue;
            }

            $quantity = $gift->product_id !== null
                ? max(1, (int) ($qtyByProductId[(int) $gift->product_id] ?? 1))
                : 1;
            $discountAmount = max(0.0, (float) $gift->gift_discount_amount);

            $promoDiscount += $discountAmount;

            $resolvedGifts[] = [
                'product_gift_id' => (int) $gift->id,
                'source_product_id' => $gift->product_id !== null ? (int) $gift->product_id : null,
                'title' => (string) $gift->title,
                'description' => $gift->description,
                'discount_amount' => $discountAmount,
                'quantity' => $quantity,
            ];
        }

        return [
            'gifts' => $resolvedGifts,
            'promo_discount' => round($promoDiscount, 0),
        ];
    }
}
