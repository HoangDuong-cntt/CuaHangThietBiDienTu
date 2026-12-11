<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceReminder extends Model
{
    protected $fillable = [
        'maintenance_reminder_policy_id',
        'device_id',
        'due_date',
        'status',
        'channels',
        'claimed_at',
        'sent_at',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'channels' => 'array',
            'claimed_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(MaintenanceReminderPolicy::class, 'maintenance_reminder_policy_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
