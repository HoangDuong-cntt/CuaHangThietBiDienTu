<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderGift extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'product_gift_id',
        'source_product_id',
        'title',
        'description',
        'discount_amount',
        'quantity',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_amount' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<ProductGift, $this>
     */
    public function productGift(): BelongsTo
    {
        return $this->belongsTo(ProductGift::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function sourceProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'source_product_id');
    }
}
