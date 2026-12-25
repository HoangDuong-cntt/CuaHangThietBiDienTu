<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPE_RESTOCK = 'restock';

    public const TYPE_ADJUST = 'adjust';

    public const TYPE_THRESHOLD = 'threshold';

    public $timestamps = false;

    protected $fillable = [
        'branch_id',
        'product_variant_id',
        'user_id',
        'type',
        'quantity_before',
        'quantity_change',
        'quantity_after',
        'unit_cost',
        'note',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_before' => 'integer',
            'quantity_change' => 'integer',
            'quantity_after' => 'integer',
            'unit_cost' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_RESTOCK => 'Nhập kho',
            self::TYPE_ADJUST => 'Điều chỉnh kiểm kê',
            self::TYPE_THRESHOLD => 'Cập nhật ngưỡng',
            default => $this->type,
        };
    }
}
