<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceNotificationPreference extends Model
{
    protected $fillable = [
        'reminders_enabled',
        'email_enabled',
        'in_app_enabled',
        'sms_enabled',
    ];

    protected function casts(): array
    {
        return [
            'reminders_enabled' => 'boolean',
            'email_enabled' => 'boolean',
            'in_app_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
