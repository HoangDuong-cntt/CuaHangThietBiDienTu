<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoyaltyPointTransaction extends Model
{
    protected $fillable = [
        'loyalty_membership_id',
        'order_id',
        'source_transaction_id',
        'created_by',
        'type',
        'bucket',
        'points',
        'idempotency_key',
        'reason',
        'available_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'available_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(LoyaltyMembership::class, 'loyalty_membership_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function sourceTransaction(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_transaction_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(LoyaltyPointAllocation::class, 'debit_transaction_id');
    }

    public function debits(): HasMany
    {
        return $this->hasMany(LoyaltyPointAllocation::class, 'credit_transaction_id');
    }
}
