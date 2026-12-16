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
     * Tìm item Hot Sale đang LIVE và còn suất áp dụng cho một product_id.
     */
    public function activeCampaignProductForProduct(int $productId): ?MarketingCampaignProduct
    {
        if (! Schema::hasTable('marketing_campaigns') || ! Schema::hasTable('marketing_campaign_products')) {
            return null;
        }

        $liveCampaignIds = MarketingCampaign::query()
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

        foreach ($liveCampaignIds as $campaignId) {
            foreach ($items as $item) {
                if ((int) $item->campaign_id === (int) $campaignId && $item->hasAvailableSlots()) {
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

        $map = [];
        foreach ($sorted as $item) {
            $pid = (int) $item->product_id;
            if (! isset($map[$pid]) && $item->hasAvailableSlots()) {
                $map[$pid] = $item;
            }
        }

        return $map;
    }

    /**
     * Tính giá hiển thị cho Product (áp dụng quy tắc 1A: tính % trên giá gốc niêm yết, không đắt hơn giá đang bán).
     *
     * @return array{
     *     has_campaign_deal: bool,
     *     campaign_id: ?int,
     *     campaign_name: ?string,
     *     campaign_product_id: ?int,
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
        $referencePrice = $basePrice > 0 ? $basePrice : $regularPrice;

        if ($campaignItem === null && $lookupIfNull) {
            $campaignItem = $this->activeCampaignProductForProduct((int) $product->id);
        }

        if ($campaignItem === null || ! $this->isItemCurrentlyActive($campaignItem)) {
            $regularDiscount = ($referencePrice > 0 && $regularPrice < $referencePrice)
                ? (int) round((($referencePrice - $regularPrice) / $referencePrice) * 100)
                : 0;

            return [
                'has_campaign_deal' => false,
                'campaign_id' => null,
                'campaign_name' => null,
                'campaign_product_id' => null,
                'original_price' => $referencePrice,
                'regular_price' => $regularPrice,
                'final_price' => $regularPrice,
                'discount_amount' => max(0.0, $referencePrice - $regularPrice),
                'discount_percent' => $regularDiscount,
                'promo_badge' => null,
                'remaining_slots' => null,
                'expires_at' => null,
            ];
        }

        $discountType = $campaignItem->effectiveDiscountType();
        $discountValue = $campaignItem->effectiveDiscountValue();

        $campaignPrice = $this->computeDiscountedPrice(
            referencePrice: $referencePrice,
            productBasePrice: $referencePrice,
            discountType: $discountType,
            discountValue: $discountValue,
        );

        // Quy tắc 1A: Nếu chiến dịch có mức giảm hợp lệ -> áp min(giá Hot Sale, giá bán thường)
        $hasExplicitCampaignDiscount = $campaignPrice !== null && $campaignPrice < $referencePrice;
        $finalPrice = $hasExplicitCampaignDiscount
            ? min($campaignPrice, $regularPrice)
            : $regularPrice;

        $discountAmount = max(0.0, $referencePrice - $finalPrice);
        $discountPercent = ($referencePrice > 0 && $finalPrice < $referencePrice)
            ? (int) round(($discountAmount / $referencePrice) * 100)
            : 0;

        $campaign = $campaignItem->relationLoaded('campaign') ? $campaignItem->campaign : $campaignItem->campaign()->first();

        return [
            'has_campaign_deal' => $hasExplicitCampaignDiscount,
            'campaign_id' => $campaign?->id ? (int) $campaign->id : (int) $campaignItem->campaign_id,
            'campaign_name' => $campaign?->name,
            'campaign_product_id' => (int) $campaignItem->id,
            'original_price' => $referencePrice,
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
     * Tính giá hiển thị & đặt hàng cho từng ProductVariant (áp dụng quy tắc 1A + 3A).
     *
     * @return array{
     *     has_campaign_deal: bool,
     *     campaign_id: ?int,
     *     campaign_name: ?string,
     *     campaign_product_id: ?int,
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
        $referencePrice = $variantBasePrice > 0 ? $variantBasePrice : $regularPrice;
        $productBasePrice = $product !== null && (float) $product->base_price > 0
            ? (float) $product->base_price
            : $referencePrice;

        if ($campaignItem === null && $lookupIfNull && $variant->product_id) {
            $campaignItem = $this->activeCampaignProductForProduct((int) $variant->product_id);
        }

        if ($campaignItem === null || ! $this->isItemCurrentlyActive($campaignItem, $ignoreSlotCheck)) {
            $regularDiscount = ($referencePrice > 0 && $regularPrice < $referencePrice)
                ? (int) round((($referencePrice - $regularPrice) / $referencePrice) * 100)
                : 0;

            return [
                'has_campaign_deal' => false,
                'campaign_id' => null,
                'campaign_name' => null,
                'campaign_product_id' => null,
                'original_price' => $referencePrice,
                'regular_price' => $regularPrice,
                'final_price' => $regularPrice,
                'discount_amount' => max(0.0, $referencePrice - $regularPrice),
                'discount_percent' => $regularDiscount,
                'promo_badge' => null,
                'remaining_slots' => null,
                'expires_at' => null,
            ];
        }

        $discountType = $campaignItem->effectiveDiscountType();
        $discountValue = $campaignItem->effectiveDiscountValue();

        $campaignPrice = $this->computeDiscountedPrice(
            referencePrice: $referencePrice,
            productBasePrice: $productBasePrice,
            discountType: $discountType,
            discountValue: $discountValue,
        );

        $hasExplicitCampaignDiscount = $campaignPrice !== null && $campaignPrice < $referencePrice;
        $finalPrice = $hasExplicitCampaignDiscount
            ? min($campaignPrice, $regularPrice)
            : $regularPrice;

        $discountAmount = max(0.0, $referencePrice - $finalPrice);
        $discountPercent = ($referencePrice > 0 && $finalPrice < $referencePrice)
            ? (int) round(($discountAmount / $referencePrice) * 100)
            : 0;

        $campaign = $campaignItem->relationLoaded('campaign') ? $campaignItem->campaign : $campaignItem->campaign()->first();

        return [
            'has_campaign_deal' => $hasExplicitCampaignDiscount,
            'campaign_id' => $campaign?->id ? (int) $campaign->id : (int) $campaignItem->campaign_id,
            'campaign_name' => $campaign?->name,
            'campaign_product_id' => (int) $campaignItem->id,
            'original_price' => $referencePrice,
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
     * Tính giá sau giảm theo kiểu giảm giá (1A + 3A).
     */
    protected function computeDiscountedPrice(
        float $referencePrice,
        float $productBasePrice,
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
                productBasePrice: $productBasePrice,
                fixedPrice: $discountValue,
            ),
            default => null,
        };
    }

    /**
     * Quy tắc 3A: Với giá Flash Sale cố định trên sản phẩm nhiều biến thể,
     * tính mức giảm tuyệt đối trên giá gốc sản phẩm rồi trừ đồng đều cho các biến thể khác.
     */
    protected function computeFixedPriceForReference(float $referencePrice, float $productBasePrice, float $fixedPrice): ?float
    {
        if ($productBasePrice <= 0 || $fixedPrice >= $productBasePrice) {
            return null;
        }

        $delta = $productBasePrice - $fixedPrice;

        return max(0.0, round($referencePrice - $delta));
    }

    protected function isItemCurrentlyActive(MarketingCampaignProduct $item, bool $ignoreSlotCheck = false): bool
    {
        if (! $ignoreSlotCheck && ! $item->hasAvailableSlots()) {
            return false;
        }

        $campaign = $item->relationLoaded('campaign') ? $item->campaign : $item->campaign()->first();

        return $campaign !== null && $campaign->scheduleState() === 'live';
    }
}
