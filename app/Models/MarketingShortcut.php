<?php

namespace App\Models;

use App\Services\HomepageMarketingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MarketingShortcut extends Model
{
    /**
     * @var array<string, string>
     */
    public const BADGE_COLORS = [
        'rose' => 'Đỏ nổi bật',
        'blue' => 'Xanh dương',
        'amber' => 'Vàng cam',
        'emerald' => 'Xanh ngọc',
        'violet' => 'Tím AI',
    ];

    protected $fillable = [
        'title',
        'icon_class',
        'image_url',
        'badge_text',
        'badge_color',
        'link_url',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
