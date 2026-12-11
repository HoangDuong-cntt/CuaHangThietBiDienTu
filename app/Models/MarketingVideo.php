<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingVideo extends Model
{
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_YOUTUBE_RSS = 'youtube_rss';

    protected $fillable = [
        'title',
        'video_url',
        'youtube_id',
        'thumbnail_url',
        'channel_name',
        'badge_text',
        'duration_label',
        'product_id',
        'is_short',
        'source_type',
        'views_count',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'is_short' => 'boolean',
            'views_count' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Lấy URL thumbnail hiển thị cho thẻ video (ưu tiên ảnh riêng, fallback sang YouTube).
     */
    public function resolvedThumbnailUrl(): string
    {
        if (! empty($this->thumbnail_url)) {
            return (string) $this->thumbnail_url;
        }

        return "https://i.ytimg.com/vi/{$this->youtube_id}/hqdefault.jpg";
    }

    /**
     * Tạo URL embed an toàn chuẩn privacy-enhanced YouTube.
     */
    public function embedUrl(): string
    {
        return "https://www.youtube-nocookie.com/embed/{$this->youtube_id}?rel=0&modestbranding=1";
    }
}
