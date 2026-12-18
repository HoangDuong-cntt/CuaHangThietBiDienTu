<?php

namespace App\Models;

use App\Services\TechCornerService;
use App\Services\TechNewsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TechNewsSource extends Model
{
    protected $fillable = [
        'name',
        'feed_url',
        'feed_url_hash',
        'default_category_label',
        'is_active',
        'sort_order',
        'last_synced_at',
        'last_sync_status',
        'last_sync_count',
        'last_error',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'last_synced_at' => 'datetime',
            'last_sync_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(static function (self $source): void {
            if ($source->feed_url !== null && ($source->isDirty('feed_url') || empty($source->feed_url_hash))) {
                $source->feed_url = trim($source->feed_url);
                $source->feed_url_hash = self::computeUrlHash($source->feed_url);
            }
        });

        $clearCache = static function (): void {
            TechNewsService::clearCache();
            TechCornerService::clearCache();
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public static function computeUrlHash(string $url): string
    {
        return hash('sha256', trim($url));
    }

    /**
     * @return HasMany<TechArticle, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(TechArticle::class, 'source_id');
    }

    /**
     * @param  Builder<TechNewsSource>  $query
     * @return Builder<TechNewsSource>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
