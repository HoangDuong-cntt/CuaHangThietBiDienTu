<?php

namespace App\Services;

use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignProduct;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class CampaignStockService
{
    /**
     * Ghi nhận suất Hot Sale đã bán khi khách hàng đặt đơn (chạy bên trong DB transaction).
     *
     * @return array{campaign_product_id: int|null, consumed_quantity: int, campaign_product: MarketingCampaignProduct|null}
     */
    public function consumeForOrderItem(int $productId, int $quantity): array
    {
        if ($quantity <= 0) {
            return ['campaign_product_id' => null, 'consumed_quantity' => 0, 'campaign_product' => null];
        }

        $liveCampaignIds = MarketingCampaign::query()
            ->ofType(MarketingCampaign::TYPE_HOT_SALE)
            ->live()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id');

        if ($liveCampaignIds->isEmpty()) {
            return ['campaign_product_id' => null, 'consumed_quantity' => 0, 'campaign_product' => null];
        }

        $campaignProducts = MarketingCampaignProduct::query()
            ->with('campaign')
            ->whereIn('campaign_id', $liveCampaignIds)
            ->where('product_id', $productId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $campaignProduct = null;
        foreach ($liveCampaignIds as $campaignId) {
            foreach ($campaignProducts as $candidate) {
                if ((int) $candidate->campaign_id !== (int) $campaignId) {
                    continue;
                }

                $campaignProduct = $candidate;
                break 2;
            }
        }

        if (! $campaignProduct) {
            return ['campaign_product_id' => null, 'consumed_quantity' => 0, 'campaign_product' => null];
        }

        $consumed = $quantity;

        if ($campaignProduct->stock_limit !== null) {
            $remaining = max(0, (int) $campaignProduct->stock_limit - (int) $campaignProduct->sold_count);

            if ($remaining <= 0) {
                return ['campaign_product_id' => null, 'consumed_quantity' => 0, 'campaign_product' => null];
            }

            $consumed = min($quantity, $remaining);
        }

        $campaignProduct->increment('sold_count', $consumed);

        return [
            'campaign_product_id' => (int) $campaignProduct->id,
            'consumed_quantity' => $consumed,
            'campaign_product' => $campaignProduct,
        ];
    }

    /**
     * Hoàn lại suất Hot Sale & tổng đã bán sản phẩm khi đơn hàng bị hủy (chạy bên trong DB transaction).
     */
    public function restoreForOrder(Order $order): void
    {
        $items = $order->items()->with('variant')->orderBy('id')->get();

        foreach ($items as $item) {
            if ($item->marketing_campaign_product_id && $item->campaign_quantity > 0) {
                $campaignProduct = MarketingCampaignProduct::query()
                    ->whereKey($item->marketing_campaign_product_id)
                    ->lockForUpdate()
                    ->first();

                if ($campaignProduct) {
                    $newSoldCount = max(0, (int) $campaignProduct->sold_count - (int) $item->campaign_quantity);
                    $campaignProduct->forceFill(['sold_count' => $newSoldCount])->save();
                }
            }

            $productId = $item->variant?->product_id;

            if ($productId && $item->quantity > 0) {
                Product::query()
                    ->whereKey($productId)
                    ->update([
                        'total_sold' => DB::raw('CASE WHEN total_sold > '.(int) $item->quantity.' THEN total_sold - '.(int) $item->quantity.' ELSE 0 END'),
                    ]);
            }
        }
    }
}
