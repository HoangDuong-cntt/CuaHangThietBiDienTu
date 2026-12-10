<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TradeInDevice extends Model
{
    use HasFactory;

    protected $table = 'trade_in_devices';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'brand_id',
        'model_name',
        'storage_variant',
        'thumbnail_url',
        'max_trade_in_price',
        'bonus_percent',
        'max_bonus_amount',
        'accept_non_working',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_trade_in_price' => 'decimal:2',
            'bonus_percent' => 'integer',
            'max_bonus_amount' => 'decimal:2',
            'accept_non_working' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(TradeInRequest::class, 'trade_in_device_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function displayLabel(): string
    {
        $variant = trim((string) ($this->storage_variant ?? ''));

        return $variant !== '' ? "{$this->model_name} ({$variant})" : $this->model_name;
    }
}
