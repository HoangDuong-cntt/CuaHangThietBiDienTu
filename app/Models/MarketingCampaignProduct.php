<?php

namespace App\Models;

use App\Services\HomepageMarketingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingCampaignProduct extends Model
{
    protected $fillable = [
        'campaign_id',
        'product_id',
        'promo_badge',
        'stock_limit',
        'sold_count',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'campaign_id' => 'integer',
            'product_id' => 'integer',
            'stock_limit' => 'integer',
            'sold_count' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = static function (): void {
            app(HomepageMarketingService::class)->clearCache();
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    /**
     * @return BelongsTo<MarketingCampaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class, 'campaign_id');
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Số suất còn lại nếu chiến dịch đặt giới hạn suất bán.
     */
    public function remainingSlots(): ?int
    {
        if ($this->stock_limit === null || $this->stock_limit <= 0) {
            return null;
        }

        return max(0, $this->stock_limit - $this->sold_count);
    }

    /**
     * Phần trăm đã bán để vẽ thanh tiến trình Flash Sale.
     */
    public function soldPercentage(): int
    {
        if ($this->stock_limit === null || $this->stock_limit <= 0) {
            return 0;
        }

        return (int) min(100, max(8, round(($this->sold_count / $this->stock_limit) * 100)));
    }
}
