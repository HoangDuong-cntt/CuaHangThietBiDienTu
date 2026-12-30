<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'sku_master',
        'base_price',
        'sale_price',
        'warranty_months',
        'tracks_devices',
        'weight_grams',
        'battery_mah',
        'battery_wh',
        'screen_size',
        'description',
        'ai_summary',
        'total_sold',
        'is_active',
        'is_preorder_enabled',
        'preorder_release_at',
        'preorder_arrived_at',
        'preorder_public_sale_at',
        'preorder_priority_hours',
        'preorder_limit',
        'preorder_perk_text',
        'preorder_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'warranty_months' => 'integer',
            'tracks_devices' => 'boolean',
            'weight_grams' => 'integer',
            'battery_mah' => 'integer',
            'battery_wh' => 'decimal:2',
            'screen_size' => 'decimal:2',
            'ai_summary' => 'array',
            'total_sold' => 'integer',
            'is_active' => 'boolean',
            'is_preorder_enabled' => 'boolean',
            'preorder_release_at' => 'datetime',
            'preorder_arrived_at' => 'datetime',
            'preorder_public_sale_at' => 'datetime',
            'preorder_priority_hours' => 'integer',
            'preorder_limit' => 'integer',
        ];
    }

    protected function currentPrice(): Attribute
    {
        return Attribute::make(
            get: fn (): float => (float) ($this->sale_price ?? $this->base_price)
        );
    }

    protected function isOnSale(): Attribute
    {
        return Attribute::make(
            get: fn (): bool => $this->sale_price !== null && $this->sale_price < $this->base_price
        );
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Danh sách các chiếc máy cũ Like New quản lý theo IMEI thuộc dòng sản phẩm này.
     *
     * @return HasMany<UsedDeviceUnit, $this>
     */
    public function usedUnits(): HasMany
    {
        return $this->hasMany(UsedDeviceUnit::class);
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * @return HasMany<ProductBundle, $this>
     */
    public function bundles(): HasMany
    {
        return $this->hasMany(ProductBundle::class, 'product_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<ProductGift, $this>
     */
    public function gifts(): HasMany
    {
        return $this->hasMany(ProductGift::class, 'product_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)
            ->with('variant')
            ->orderBy('variant_id')
            ->orderBy('sort_order');
    }

    /**
     * @return HasOne<WarrantyPolicy, $this>
     */
    public function warrantyPolicy(): HasOne
    {
        return $this->hasOne(WarrantyPolicy::class);
    }

    /**
     * @return HasMany<ProductSpecification, $this>
     */
    public function productSpecifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class);
    }

    /**
     * Alias for productSpecifications for controller & view compatibility
     *
     * @return HasMany<ProductSpecification, $this>
     */
    public function specifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class);
    }

    /**
     * Many-to-many relationship to Specification model via pivot
     */
    public function specificationDefinitions(): BelongsToMany
    {
        return $this->belongsToMany(Specification::class, 'product_specifications')
            ->withPivot(['value_text', 'value_numeric']);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->approved();
    }

    /**
     * @return HasMany<ProductQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(ProductQuestion::class);
    }

    /**
     * @return HasMany<ProductQuestion, $this>
     */
    public function publishedQuestions(): HasMany
    {
        return $this->hasMany(ProductQuestion::class)->published()->orderedForDisplay();
    }

    /**
     * Điểm đánh giá trung bình (1.0 - 5.0) làm tròn 1 chữ số thập phân, trả về 0.0 nếu chưa có đánh giá.
     */
    public function getAverageRatingAttribute(): float
    {
        if (array_key_exists('average_rating', $this->attributes)) {
            return $this->attributes['average_rating'] !== null
                ? round((float) $this->attributes['average_rating'], 1)
                : 0.0;
        }

        $avg = $this->approvedReviews()->avg('rating');

        return $avg !== null ? round((float) $avg, 1) : 0.0;
    }

    /**
     * Tổng số lượt đánh giá đã duyệt.
     */
    public function getReviewsCountAttribute(): int
    {
        if (array_key_exists('reviews_count', $this->attributes)) {
            return (int) $this->attributes['reviews_count'];
        }

        return $this->approvedReviews()->count();
    }

    /**
     * Phân bổ số lượng và tỷ lệ % theo từng mốc sao (5, 4, 3, 2, 1).
     *
     * @return array{total: int, average: float, counts: array<int, int>, percentages: array<int, int>}
     */
    public function getRatingDistribution(): array
    {
        $total = $this->approvedReviews()->count();
        $counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $percentages = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

        if ($total > 0) {
            $grouped = $this->approvedReviews()
                ->selectRaw('FLOOR(rating) as star_bucket, count(*) as count')
                ->groupBy('star_bucket')
                ->pluck('count', 'star_bucket');

            foreach ($counts as $star => $_) {
                $count = (int) ($grouped->get($star, 0));
                $counts[$star] = $count;
                $percentages[$star] = (int) round(($count / $total) * 100);
            }
        }

        return [
            'total' => $total,
            'average' => $this->average_rating,
            'counts' => $counts,
            'percentages' => $percentages,
        ];
    }

    public function recentlyViewed(): HasMany
    {
        return $this->hasMany(RecentlyViewed::class);
    }

    /**
     * @return HasMany<ProductPreorder, $this>
     */
    public function preorders(): HasMany
    {
        return $this->hasMany(ProductPreorder::class);
    }

    public function preorderPhase(): string
    {
        if (! $this->is_preorder_enabled) {
            return 'none';
        }

        if ($this->preorder_arrived_at === null) {
            return 'open';
        }

        if ($this->preorder_public_sale_at !== null && $this->preorder_public_sale_at->isFuture()) {
            return 'priority_window';
        }

        return 'public_open';
    }

    public function isPreorderOpen(): bool
    {
        return $this->preorderPhase() === 'open';
    }

    public function isInPreorderPriorityWindow(): bool
    {
        return $this->preorderPhase() === 'priority_window';
    }

    public function isPreorderPublicOpen(): bool
    {
        return $this->preorderPhase() === 'public_open';
    }

    public function preorderPriorityHours(): int
    {
        return max(1, (int) ($this->preorder_priority_hours ?? 24));
    }

    public function preorderReservedQuantity(): int
    {
        if (array_key_exists('preorder_reserved_qty', $this->attributes)) {
            return (int) ($this->attributes['preorder_reserved_qty'] ?? 0);
        }

        return (int) $this->preorders()
            ->whereIn('status', ProductPreorder::ACTIVE_SLOT_STATUSES)
            ->sum('quantity');
    }

    public function preorderRemainingSlots(): ?int
    {
        if ($this->preorder_limit === null || $this->preorder_limit <= 0) {
            return null;
        }

        return max(0, $this->preorder_limit - $this->preorderReservedQuantity());
    }

    public function isPreorderFull(): bool
    {
        $remaining = $this->preorderRemainingSlots();

        return $remaining !== null && $remaining <= 0;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
