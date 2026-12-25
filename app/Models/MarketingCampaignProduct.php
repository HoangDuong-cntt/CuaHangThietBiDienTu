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
        'discount_type',
        'discount_value',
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
            'discount_value' => 'decimal:2',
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
     * Kiểu giảm giá hiệu lực (ưu tiên cấu hình riêng từng sản phẩm, fallback sang mặc định chiến dịch).
     */
    public function effectiveDiscountType(): ?string
    {
        if (is_string($this->discount_type) && $this->discount_type !== '' && $this->discount_value !== null) {
            return $this->discount_type;
        }

        $campaign = $this->relationLoaded('campaign') ? $this->campaign : $this->campaign()->first();
        if ($campaign !== null && is_string($campaign->default_discount_type) && $campaign->default_discount_type !== '' && $campaign->default_discount_value !== null) {
            return $campaign->default_discount_type;
        }

        return null;
    }

    /**
     * Giá trị giảm hiệu lực.
     */
    public function effectiveDiscountValue(): ?float
    {
        if (is_string($this->discount_type) && $this->discount_type !== '' && $this->discount_value !== null) {
            return (float) $this->discount_value;
        }

        $campaign = $this->relationLoaded('campaign') ? $this->campaign : $this->campaign()->first();
        if ($campaign !== null && is_string($campaign->default_discount_type) && $campaign->default_discount_type !== '' && $campaign->default_discount_value !== null) {
            return (float) $campaign->default_discount_value;
        }

        return null;
    }

    /**
     * Kiểm tra sản phẩm trong chiến dịch còn suất Flash Sale hay không.
     */
    public function hasAvailableSlots(): bool
    {
        if ($this->stock_limit === null || $this->stock_limit <= 0) {
            return true;
        }

        return $this->sold_count < $this->stock_limit;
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
