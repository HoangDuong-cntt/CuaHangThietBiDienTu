<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'sku',
        'color_name',
        'color_hex',
        'ram',
        'storage',
        'price',
        'sale_price',
        'stock_quantity',
        'low_stock_threshold',
        'last_sold_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'last_sold_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function currentPrice(): string
    {
        return (string) ($this->sale_price ?? $this->price);
    }

    public function getCurrentPriceAttribute(): float
    {
        return (float) ($this->sale_price ?? $this->price);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'variant_id')->orderBy('sort_order');
    }

    /**
     * @return HasMany<BranchInventory, $this>
     */
    public function branchInventories(): HasMany
    {
        return $this->hasMany(BranchInventory::class, 'product_variant_id');
    }

    /**
     * @return HasMany<BackInStockSubscription, $this>
     */
    public function backInStockSubscriptions(): HasMany
    {
        return $this->hasMany(BackInStockSubscription::class, 'product_variant_id');
    }

    /**
     * Đồng bộ tổng tồn kho của biến thể từ các chi nhánh đang hoạt động.
     */
    public function syncTotalStockQuantity(): int
    {
        $total = (int) $this->branchInventories()
            ->whereHas('branch', static fn (Builder $q): Builder => $q->where('is_active', true))
            ->sum('stock_quantity');

        $this->forceFill(['stock_quantity' => $total])->save();

        return $total;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
