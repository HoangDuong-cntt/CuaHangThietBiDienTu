<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'phone',
        'province',
        'ward',
        'street_address',
        'is_default',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $appends = [
        'full_address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<BranchInventory, $this>
     */
    public function inventories(): HasMany
    {
        return $this->hasMany(BranchInventory::class);
    }

    /**
     * @return BelongsToMany<WarrantyPolicy, $this>
     */
    public function warrantyPolicies(): BelongsToMany
    {
        return $this->belongsToMany(WarrantyPolicy::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function serviceAppointmentSlots(): HasMany
    {
        return $this->hasMany(ServiceAppointmentSlot::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getFullAddressAttribute(): string
    {
        return collect([$this->street_address, $this->ward, $this->province])
            ->filter(static fn (?string $part): bool => $part !== null && trim($part) !== '')
            ->implode(', ');
    }
}
