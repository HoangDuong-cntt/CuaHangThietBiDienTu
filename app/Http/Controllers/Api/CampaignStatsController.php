<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MarketingCampaign;
use Illuminate\Http\JsonResponse;

class CampaignStatsController extends Controller
{
    /**
     * Trả về thống kê suất đã bán real-time của các chiến dịch Hot Sale đang diễn ra.
     */
    public function index(): JsonResponse
    {
        $campaigns = MarketingCampaign::query()
            ->ofType(MarketingCampaign::TYPE_HOT_SALE)
            ->live()
            ->with(['campaignProducts' => function ($query) {
                $query->select(['id', 'campaign_id', 'product_id', 'stock_limit', 'sold_count']);
            }])
            ->get(['id', 'expires_at']);

        $stats = [];

        foreach ($campaigns as $campaign) {
            $productStats = [];

            foreach ($campaign->campaignProducts as $cp) {
                $remaining = $cp->remainingSlots();
                $productStats[(string) $cp->product_id] = [
                    'sold_count' => (int) $cp->sold_count,
                    'stock_limit' => $cp->stock_limit !== null ? (int) $cp->stock_limit : null,
                    'remaining_slots' => $remaining,
                    'sold_percentage' => $cp->soldPercentage(),
                    'is_sold_out' => $remaining === 0,
                ];
            }

            $stats[(string) $campaign->id] = $productStats;
        }

        return response()->json([
            'campaigns' => $stats,
            'updated_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}
