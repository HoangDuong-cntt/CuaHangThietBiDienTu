<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceAppointmentSlot extends Model
{
    public const METHODS = [
        'branch_dropoff' => 'Mang đến chi nhánh',
        'ship_in' => 'Gửi máy',
        'home_visit' => 'Kỹ thuật viên đến nhà',
    ];

    protected $fillable = [
        'branch_id',
        'method',
        'starts_at',
        'ends_at',
        'capacity',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }
}
