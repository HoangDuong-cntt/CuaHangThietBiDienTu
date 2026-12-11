<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_variant_id',
        'order_id',
        'order_item_id',
        'user_id',
        'registered_by',
        'customer_phone',
        'serial_number',
        'imei',
        'warranty_code',
        'status',
        'locked_at',
        'locked_by',
        'lock_reason',
        'replaces_device_id',
        'warranty_started_at',
        'warranty_months_snapshot',
        'warranty_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'warranty_started_at' => 'date',
            'warranty_months_snapshot' => 'integer',
            'warranty_expires_at' => 'date',
            'locked_at' => 'datetime',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function serviceHistories(): HasMany
    {
        return $this->hasMany(DeviceServiceHistory::class)->orderByDesc('serviced_at');
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function replacesDevice(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_device_id');
    }

    public function replacementDevice(): HasOne
    {
        return $this->hasOne(self::class, 'replaces_device_id');
    }
}
