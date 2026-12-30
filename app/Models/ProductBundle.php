<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductBundle extends Model
{
    public const DISCOUNT_PERCENT = 'percent';

    public const DISCOUNT_FIXED_AMOUNT = 'fixed_amount';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'bundled_product_id',
        'discount_type',
        'discount_value',
        'max_quantity',
        'label',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'max_quantity' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function bundledProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'bundled_product_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function discountForUnitPrice(float $unitPrice): float
    {
        if ($unitPrice <= 0) {
            return 0.0;
        }

        if ($this->discount_type === self::DISCOUNT_FIXED_AMOUNT) {
            return min(max(0.0, (float) $this->discount_value), $unitPrice);
        }

        $percent = min(100.0, max(0.0, (float) $this->discount_value));

        return min(round($unitPrice * ($percent / 100), 0), $unitPrice);
    }

    public function badgeText(): string
    {
        if (filled($this->label)) {
            return (string) $this->label;
        }

        if ($this->discount_type === self::DISCOUNT_FIXED_AMOUNT) {
            return 'Giảm '.number_format((float) $this->discount_value, 0, ',', '.').' đ';
        }

        $pct = rtrim(rtrim(number_format((float) $this->discount_value, 2, '.', ''), '0'), '.');

        return "Giảm {$pct}%";
    }
}
