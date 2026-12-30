<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class ProductGift extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'gift_product_id',
        'title',
        'description',
        'badge_text',
        'payment_method',
        'min_order_amount',
        'gift_discount_amount',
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
            'min_order_amount' => 'decimal:2',
            'gift_discount_amount' => 'decimal:2',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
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
    public function giftProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'gift_product_id');
    }

    public function scopeLive(Builder $query, ?Carbon $at = null): Builder
    {
        $now = $at ?? now();

        return $query
            ->where('is_active', true)
            ->where(static function (Builder $q) use ($now): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(static function (Builder $q) use ($now): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
            });
    }
}
