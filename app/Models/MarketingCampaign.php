<?php

namespace App\Models;

use App\Services\HomepageMarketingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketingCampaign extends Model
{
    use HasFactory;

    public const DISCOUNT_PERCENT = 'percent';

    public const DISCOUNT_FIXED_AMOUNT = 'fixed_amount';

    public const DISCOUNT_FIXED_PRICE = 'fixed_price';

    /**
     * @var array<string, string>
     */
    public const THEME_COLORS = [
        'rose' => 'Đỏ Sale Rực Rỡ',
        'blue' => 'Xanh Công Nghệ D&D',
        'amber' => 'Cam Vàng Giờ Vàng',
        'violet' => 'Tím AI Độc Quyền',
        'slate' => 'Đen Than Sang Trọng',
    ];

    protected $fillable = [
        'name',
        'slug',
        'badge_text',
        'subtitle',
        'theme_color',
        'default_discount_type',
        'default_discount_value',
        'banner_image_url',
        'link_url',
        'starts_at',
        'expires_at',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_discount_value' => 'decimal:2',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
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
     * @return HasMany<MarketingCampaignProduct, $this>
     */
    public function campaignProducts(): HasMany
    {
        return $this->hasMany(MarketingCampaignProduct::class, 'campaign_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'marketing_campaign_products', 'campaign_id', 'product_id')
            ->withPivot(['promo_badge', 'discount_type', 'discount_value', 'stock_limit', 'sold_count', 'sort_order'])
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    /**
     * Scope lọc các chiến dịch đang hiệu lực theo lịch chạy.
     */
    public function scopeLive(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
            })
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Trạng thái lịch chạy hiện tại của chiến dịch.
     */
    public function scheduleState(): string
    {
        if (! $this->is_active) {
            return 'inactive';
        }

        $now = now();
        if ($this->starts_at !== null && $this->starts_at->isAfter($now)) {
            return 'scheduled';
        }

        if ($this->expires_at !== null && $this->expires_at->isBefore($now)) {
            return 'expired';
        }

        return 'live';
    }
}
