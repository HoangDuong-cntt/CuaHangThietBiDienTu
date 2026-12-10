<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceReminderPolicy extends Model
{
    public const TYPES = [
        'cleaning' => 'Vệ sinh thiết bị',
        'battery_performance' => 'Kiểm tra pin / hiệu năng',
        'warranty_expiry' => 'Sắp hết bảo hành',
    ];

    protected $fillable = [
        'category_id',
        'reminder_type',
        'interval_months',
        'lead_days',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'interval_months' => 'integer',
            'lead_days' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(MaintenanceReminder::class);
    }
}
