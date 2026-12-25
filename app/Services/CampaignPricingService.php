<?php

namespace App\Services;

use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignProduct;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class CampaignPricingService
{
    /**
     * Tìm item Hot Sale đang LIVE, còn suất và có mức giảm giá thực tế cho một product_id.
     */
    public function activeCampaignProductForProduct(int $productId): ?MarketingCampaignProduct
    {
        if (! Schema::hasTable('marketing_campaigns') || ! Schema::hasTable('marketing_campaign_products')) {
            return null;
        }

        $liveCampaignIds = MarketingCampaign::query()
            ->ofType(MarketingCampaign::TYPE_HOT_SALE)
            ->live()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id');

        if ($liveCampaignIds->isEmpty()) {
            return null;
        }

        $items = MarketingCampaignProduct::query()
            ->with('campaign')
            ->whereIn('campaign_id', $liveCampaignIds)
            ->where('product_id', $productId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $productPrice = (float) (Product::query()->whereKey($productId)->value('sale_price')
            ?? Product::query()->whereKey($productId)->value('base_price')
            ?? 0);

        foreach ($liveCampaignIds as $campaignId) {
            foreach ($items as $item) {
                if (
                    (int) $item->campaign_id === (int) $campaignId
                    && $item->hasAvailableSlots()
                    && $this->hasConfiguredDiscount($item)
                    && $this->isEffectiveDiscountForPrice($item, $productPrice)
                ) {
                    return $item;
                }
            }
        }

        return null;
    }

    /**
     * Tải trước map [product_id => MarketingCampaignProduct] cho danh sách sản phẩm (tránh N+1).
     *
     * @param  iterable<int>  $productIds
     * @return array<int, MarketingCampaignProduct>
     */
    public function preloadActiveForProductIds(iterable $productIds): array
    {
        $ids = Collection::make($productIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($ids === [] || ! Schema::hasTable('marketing_campaigns') || ! Schema::hasTable('marketing_campaign_products')) {
            return [];
        }

        $liveCampaignIds = MarketingCampaign::query()
            ->ofType(MarketingCampaign::TYPE_HOT_SALE)
            ->live()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        if ($liveCampaignIds === []) {
            return [];
        }

        $items = MarketingCampaignProduct::query()
            ->with('campaign')
            ->whereIn('campaign_id', $liveCampaignIds)
            ->whereIn('product_id', $ids)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $campaignOrder = array_flip(array_map('intval', $liveCampaignIds));
        $sorted = $items->sortBy(static function (MarketingCampaignProduct $item) use ($campaignOrder): array {
            return [
                $campaignOrder[(int) $item->campaign_id] ?? PHP_INT_MAX,
                (int) $item->sort_order,
                (int) $item->id,
            ];
        });

        $productPrices = Product::query()
            ->whereIn('id', $ids)
            ->get(['id', 'base_price', 'sale_price'])
            ->mapWithKeys(static fn (Product $p): array => [(int) $p->id => (float) $p->current_price])
            ->all();

        $map = [];
        foreach ($sorted as $item) {
            $pid = (int) $item->product_id;
            $price = $productPrices[$pid] ?? 0.0;
            if (
                ! isset($map[$pid])
                && $item->hasAvailableSlots()
                && $this->hasConfiguredDiscount($item)
                && $this->isEffectiveDiscountForPrice($item, $price)
            ) {
                $map[$pid] = $item;
            }
        }

        return $map;
    }

    /**
     * Tải sẵn map giá Hot Sale đang hiệu lực [product_id => array] cho danh sách sản phẩm hiển thị (Cửa hàng / Tab nổi bật).
     *
     * @param  iterable<Product>  $products
     * @return array<int, array<string, mixed>>
     */
    public function resolveMapForProducts(iterable $products): array
    {
        $collection = Collection::make($products);
        if ($collection->isEmpty()) {
            return [];
        }

        $campaignMap = $this->preloadActiveForProductIds($collection->pluck('id'));
        if ($campaignMap === []) {
            return [];
        }

        $resolved = [];
        foreach ($collection as $product) {
            $pid = (int) $product->id;
            $item = $campaignMap[$pid] ?? null;
            if ($item === null) {
                continue;
            }

            $pricing = $this->resolveForProduct($product, $item, false);
            if ($pricing['has_campaign_deal']) {
                $resolved[$pid] = $pricing;
            }
        }

        return $resolved;
    }

    /**
     * Tính giá hiển thị cho Product: lấy GIÁ BÁN HIỆN TẠI (current_price) rồi giảm trực tiếp theo mức giảm Hot Sale.
     *
     * @return array{
     *     has_campaign_deal: bool,
     *     campaign_id: ?int,
     *     campaign_name: ?string,
     *     campaign_product_id: ?int,
     *     list_price: float,
     *     original_price: float,
     *     regular_price: float,
     *     final_price: float,
     *     discount_amount: float,
     *     discount_percent: int,
     *     promo_badge: ?string,
     *     remaining_slots: ?int,
     *     expires_at: ?string
     * }
     */
    public function resolveForProduct(Product $product, ?MarketingCampaignProduct $campaignItem = null, bool $lookupIfNull = false): array
    {
        $basePrice = max(0.0, (float) $product->base_price);
        $regularPrice = max(0.0, (float) $product->current_price);
        $listPrice = $basePrice > 0 ? $basePrice : $regularPrice;

        if ($campaignItem === null && $lookupIfNull) {
            $campaignItem = $this->activeCampaignProductForProduct((int) $product->id);
        }

        if ($campaignItem === null || ! $this->isItemCurrentlyActive($campaignItem)) {
            $regularDiscount = ($listPrice > 0 && $regularPrice < $listPrice)
                ? (int) round((($listPrice - $regularPrice) / $listPrice) * 100)
                : 0;

            return [
                'has_campaign_deal' => false,
                'campaign_id' => null,
                'campaign_name' => null,
                'campaign_product_id' => null,
                'list_price' => $listPrice,
                'original_price' => $listPrice,
                'regular_price' => $regularPrice,
                'final_price' => $regularPrice,
                'discount_amount' => max(0.0, $listPrice - $regularPrice),
                'discount_percent' => $regularDiscount,
                'promo_badge' => null,
                'remaining_slots' => null,
                'expires_at' => null,
            ];
        }

        $discountType = $campaignItem->effectiveDiscountType();
        $discountValue = $campaignItem->effectiveDiscountValue();

        $campaignPrice = $this->computeDiscountedPrice(
            referencePrice: $regularPrice,
            productCurrentPrice: $regularPrice,
            discountType: $discountType,
            discountValue: $discountValue,
        );

        $hasExplicitCampaignDiscount = $campaignPrice !== null && $campaignPrice < $regularPrice;
        $finalPrice = $hasExplicitCampaignDiscount ? $campaignPrice : $regularPrice;
        $displayOriginalPrice = $hasExplicitCampaignDiscount ? $regularPrice : $listPrice;

        $discountAmount = max(0.0, $displayOriginalPrice - $finalPrice);
        $discountPercent = ($displayOriginalPrice > 0 && $finalPrice < $displayOriginalPrice)
            ? (int) round(($discountAmount / $displayOriginalPrice) * 100)
            : 0;

        $campaign = $campaignItem->relationLoaded('campaign') ? $campaignItem->campaign : $campaignItem->campaign()->first();

        return [
            'has_campaign_deal' => $hasExplicitCampaignDiscount,
            'campaign_id' => $campaign?->id ? (int) $campaign->id : (int) $campaignItem->campaign_id,
            'campaign_name' => $campaign?->name,
            'campaign_product_id' => (int) $campaignItem->id,
            'list_price' => $listPrice,
            'original_price' => $displayOriginalPrice,
            'regular_price' => $regularPrice,
            'final_price' => round($finalPrice, 2),
            'discount_amount' => round($discountAmount, 2),
            'discount_percent' => $discountPercent,
            'promo_badge' => $campaignItem->promo_badge ?: ($discountPercent > 0 ? "-{$discountPercent}%" : 'HOT SALE'),
            'remaining_slots' => $campaignItem->remainingSlots(),
            'expires_at' => $campaign?->expires_at?->toIso8601String(),
        ];
    }

    /**
     * Tính giá hiển thị & đặt hàng cho từng ProductVariant:
     * lấy GIÁ BÁN HIỆN TẠI (variant->currentPrice()) rồi giảm trực tiếp theo Hot Sale (kèm Quy tắc 3A cho giá cố định).
     *
     * @return array{
     *     has_campaign_deal: bool,
     *     campaign_id: ?int,
     *     campaign_name: ?string,
     *     campaign_product_id: ?int,
     *     list_price: float,
     *     original_price: float,
     *     regular_price: float,
     *     final_price: float,
     *     discount_amount: float,
     *     discount_percent: int,
     *     promo_badge: ?string,
     *     remaining_slots: ?int,
     *     expires_at: ?string
     * }
     */
    public function resolveForVariant(ProductVariant $variant, ?MarketingCampaignProduct $campaignItem = null, bool $lookupIfNull = true, bool $ignoreSlotCheck = false): array
    {
        $variant->loadMissing('product');
        $product = $variant->product;

        $variantBasePrice = max(0.0, (float) $variant->price);
        $regularPrice = max(0.0, (float) $variant->currentPrice());
        $listPrice = $variantBasePrice > 0 ? $variantBasePrice : $regularPrice;
        $productCurrentPrice = $product !== null && (float) $product->current_price > 0
            ? (float) $product->current_price
            : $regularPrice;

        if ($campaignItem === null && $lookupIfNull && $variant->product_id) {
            $campaignItem = $this->activeCampaignProductForProduct((int) $variant->product_id);
        }

        if ($campaignItem === null || ! $this->isItemCurrentlyActive($campaignItem, $ignoreSlotCheck)) {
            $regularDiscount = ($listPrice > 0 && $regularPrice < $listPrice)
                ? (int) round((($listPrice - $regularPrice) / $listPrice) * 100)
                : 0;

            return [
                'has_campaign_deal' => false,
                'campaign_id' => null,
                'campaign_name' => null,
                'campaign_product_id' => null,
                'list_price' => $listPrice,
                'original_price' => $listPrice,
                'regular_price' => $regularPrice,
                'final_price' => $regularPrice,
                'discount_amount' => max(0.0, $listPrice - $regularPrice),
                'discount_percent' => $regularDiscount,
                'promo_badge' => null,
                'remaining_slots' => null,
                'expires_at' => null,
            ];
        }

        $discountType = $campaignItem->effectiveDiscountType();
        $discountValue = $campaignItem->effectiveDiscountValue();

        $campaignPrice = $this->computeDiscountedPrice(
            referencePrice: $regularPrice,
            productCurrentPrice: $productCurrentPrice,
            discountType: $discountType,
            discountValue: $discountValue,
        );

        $hasExplicitCampaignDiscount = $campaignPrice !== null && $campaignPrice < $regularPrice;
        $finalPrice = $hasExplicitCampaignDiscount ? $campaignPrice : $regularPrice;
        $displayOriginalPrice = $hasExplicitCampaignDiscount ? $regularPrice : $listPrice;

        $discountAmount = max(0.0, $displayOriginalPrice - $finalPrice);
        $discountPercent = ($displayOriginalPrice > 0 && $finalPrice < $displayOriginalPrice)
            ? (int) round(($discountAmount / $displayOriginalPrice) * 100)
            : 0;

        $campaign = $campaignItem->relationLoaded('campaign') ? $campaignItem->campaign : $campaignItem->campaign()->first();

        return [
            'has_campaign_deal' => $hasExplicitCampaignDiscount,
            'campaign_id' => $campaign?->id ? (int) $campaign->id : (int) $campaignItem->campaign_id,
            'campaign_name' => $campaign?->name,
            'campaign_product_id' => (int) $campaignItem->id,
            'list_price' => $listPrice,
            'original_price' => $displayOriginalPrice,
            'regular_price' => $regularPrice,
            'final_price' => round($finalPrice, 2),
            'discount_amount' => round($discountAmount, 2),
            'discount_percent' => $discountPercent,
            'promo_badge' => $campaignItem->promo_badge ?: ($discountPercent > 0 ? "-{$discountPercent}%" : 'HOT SALE'),
            'remaining_slots' => $campaignItem->remainingSlots(),
            'expires_at' => $campaign?->expires_at?->toIso8601String(),
        ];
    }

    /**
     * Tính tiền cho một dòng đơn hàng khi có thể mua vượt số suất Hot Sale còn lại (Quy tắc 2A).
     *
     * @return array{
     *     campaign_quantity: int,
     *     regular_quantity: int,
     *     campaign_unit_price: string,
     *     regular_unit_price: string,
     *     effective_unit_price: string,
     *     line_total: string
     * }
     */
    public function calculateLineForQuantity(ProductVariant $variant, int $quantity, ?MarketingCampaignProduct $campaignItem, int $consumedCampaignQty): array
    {
        $regularPrice = max(0.0, (float) $variant->currentPrice());
        $pricing = ($campaignItem !== null && $consumedCampaignQty > 0)
            ? $this->resolveForVariant($variant, $campaignItem, false, true)
            : null;

        $campaignQty = ($pricing !== null && $pricing['has_campaign_deal'])
            ? min($quantity, max(0, $consumedCampaignQty))
            : 0;
        $regularQty = max(0, $quantity - $campaignQty);

        $campaignUnitPrice = ($pricing !== null && $pricing['has_campaign_deal'])
            ? (float) $pricing['final_price']
            : $regularPrice;

        $total = ($campaignUnitPrice * $campaignQty) + ($regularPrice * $regularQty);
        $effectiveUnit = $quantity > 0 ? round($total / $quantity, 2) : $regularPrice;

        return [
            'campaign_quantity' => $campaignQty,
            'regular_quantity' => $regularQty,
            'campaign_unit_price' => number_format($campaignUnitPrice, 2, '.', ''),
            'regular_unit_price' => number_format($regularPrice, 2, '.', ''),
            'effective_unit_price' => number_format($effectiveUnit, 2, '.', ''),
            'line_total' => number_format($total, 2, '.', ''),
        ];
    }

    /**
     * Tính giá sau giảm trực tiếp trên giá bán hiện tại của sản phẩm/biến thể (kèm Quy tắc 3A).
     */
    protected function computeDiscountedPrice(
        float $referencePrice,
        float $productCurrentPrice,
        ?string $discountType,
        ?float $discountValue
    ): ?float {
        if ($referencePrice <= 0 || $discountType === null || $discountValue === null || $discountValue <= 0) {
            return null;
        }

        return match ($discountType) {
            MarketingCampaign::DISCOUNT_PERCENT => max(
                0.0,
                round($referencePrice * (1.0 - min(99.0, $discountValue) / 100.0))
            ),
            MarketingCampaign::DISCOUNT_FIXED_AMOUNT => max(
                0.0,
                round($referencePrice - $discountValue)
            ),
            MarketingCampaign::DISCOUNT_FIXED_PRICE => $this->computeFixedPriceForReference(
                referencePrice: $referencePrice,
                productCurrentPrice: $productCurrentPrice,
                fixedPrice: $discountValue,
            ),
            default => null,
        };
    }

    /**
     * Quy tắc 3A: Với giá Flash Sale cố định trên sản phẩm nhiều biến thể,
     * tính mức giảm tuyệt đối so với giá bán hiện tại của sản phẩm rồi trừ đồng đều cho các biến thể khác.
     */
    protected function computeFixedPriceForReference(float $referencePrice, float $productCurrentPrice, float $fixedPrice): ?float
    {
        if ($productCurrentPrice <= 0 || $fixedPrice >= $productCurrentPrice) {
            return null;
        }

        $delta = $productCurrentPrice - $fixedPrice;

        return max(0.0, round($referencePrice - $delta));
    }

    public function hasConfiguredDiscount(MarketingCampaignProduct $item): bool
    {
        $type = $item->effectiveDiscountType();
        $value = $item->effectiveDiscountValue();

        return $type !== null && $value !== null && $value > 0;
    }

    private function isEffectiveDiscountForPrice(MarketingCampaignProduct $item, float $productCurrentPrice): bool
    {
        if ($productCurrentPrice <= 0) {
            return true;
        }

        if ($item->effectiveDiscountType() === MarketingCampaign::DISCOUNT_FIXED_PRICE) {
            $fixedPrice = (float) ($item->effectiveDiscountValue() ?? 0);

            return $fixedPrice > 0 && $fixedPrice < $productCurrentPrice;
        }

        return true;
    }

    protected function isItemCurrentlyActive(MarketingCampaignProduct $item, bool $ignoreSlotCheck = false): bool
    {
        if (! $ignoreSlotCheck && ! $item->hasAvailableSlots()) {
            return false;
        }

        $campaign = $item->relationLoaded('campaign') ? $item->campaign : $item->campaign()->first();

        return $campaign !== null
            && ! $campaign->isBackToSchool()
            && $campaign->scheduleState() === 'live';
    }
}
