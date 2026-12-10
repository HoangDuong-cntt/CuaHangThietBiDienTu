<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceServiceHistory extends Model
{
    protected $fillable = [
        'device_id',
        'created_by',
        'service_type',
        'description',
        'parts_replaced',
        'serviced_at',
        'service_request_id',
    ];

    protected function casts(): array
    {
        return [
            'serviced_at' => 'date',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }
}
