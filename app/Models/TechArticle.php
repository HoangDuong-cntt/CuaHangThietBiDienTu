<?php

namespace App\Models;

use App\Services\TechCornerService;
use App\Services\TechNewsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TechArticle extends Model
{
    use SoftDeletes;

    public const TYPE_SHOP = 'shop';

    public const TYPE_EXTERNAL = 'external';

    /**
     * @var array<string, string>
     */
    public const SHOP_TOPICS = [
        'workspace' => 'Góc làm việc',
        'buying-guide' => 'Tư vấn chọn mua',
        'daily-tips' => 'Mẹo hay mỗi ngày',
    ];

    /**
     * @var array<string, string>
     */
    public const ALL_TOPICS = [
        'workspace' => 'Góc làm việc',
        'buying-guide' => 'Tư vấn chọn mua',
        'daily-tips' => 'Mẹo hay mỗi ngày',
        'news' => 'Tin công nghệ',
    ];

    protected $fillable = [
        'article_type',
        'source_id',
        'source_name',
        'slug',
        'external_url',
        'external_url_hash',
        'title',
        'excerpt',
        'content_html',
        'sections',
        'takeaways',
        'recommended_filters',
        'topic',
        'category_label',
        'tag_label',
        'read_time',
        'author_name',
        'image_url',
        'is_pinned',
        'is_active',
        'is_manually_edited',
        'sort_order',
        'published_at',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sections' => 'array',
            'takeaways' => 'array',
            'recommended_filters' => 'array',
            'is_pinned' => 'boolean',
            'is_active' => 'boolean',
            'is_manually_edited' => 'boolean',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(static function (self $article): void {
            $url = is_string($article->external_url) ? trim($article->external_url) : '';
            if ($url !== '') {
                $article->external_url = $url;
                $article->external_url_hash = self::computeExternalUrlHash($url);
            } elseif ($article->isDirty('external_url')) {
                $article->external_url = null;
                $article->external_url_hash = null;
            }
        });

        $clearCache = static function (): void {
            TechNewsService::clearCache();
            TechCornerService::clearCache();
        };

        static::saved($clearCache);
        static::deleted($clearCache);
        static::restored($clearCache);
        static::forceDeleted($clearCache);
    }

    public static function computeExternalUrlHash(?string $url): ?string
    {
        $trimmed = is_string($url) ? trim($url) : '';

        return $trimmed !== '' ? hash('sha256', $trimmed) : null;
    }

    /**
     * @return BelongsTo<TechNewsSource, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(TechNewsSource::class, 'source_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @param  Builder<TechArticle>  $query
     * @return Builder<TechArticle>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<TechArticle>  $query
     * @return Builder<TechArticle>
     */
    public function scopeShop(Builder $query): Builder
    {
        return $query->where('article_type', self::TYPE_SHOP);
    }

    /**
     * @param  Builder<TechArticle>  $query
     * @return Builder<TechArticle>
     */
    public function scopeExternal(Builder $query): Builder
    {
        return $query->where('article_type', self::TYPE_EXTERNAL);
    }

    /**
     * @param  Builder<TechArticle>  $query
     * @return Builder<TechArticle>
     */
    public function scopeOrderedForShowcase(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_pinned')
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    public function resolvedImageUrl(): string
    {
        $raw = trim((string) ($this->image_url ?? ''));
        if ($raw === '') {
            return '/images/blog-workspace.jpg';
        }

        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, '/')) {
            return $raw;
        }

        return asset($raw);
    }

    public function isExternal(): bool
    {
        return $this->article_type === self::TYPE_EXTERNAL;
    }
}
