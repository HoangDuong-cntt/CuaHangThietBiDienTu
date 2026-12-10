<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceRequest extends Model
{
    public const STATUSES = [
        'pending_intake' => 'Chờ tiếp nhận',
        'accepted' => 'Đã tiếp nhận',
        'inspecting' => 'Đang kiểm tra',
        'awaiting_customer_approval' => 'Chờ khách duyệt giá',
        'waiting_parts' => 'Chờ linh kiện',
        'repairing' => 'Đang sửa',
        'repaired' => 'Đã sửa xong',
        'ready_for_handover' => 'Sẵn sàng bàn giao',
        'completed' => 'Hoàn tất',
        'cancelled' => 'Đã hủy',
    ];

    public const SERVICE_TYPES = [
        'repair' => 'Sửa chữa',
        'cleaning' => 'Vệ sinh',
        'maintenance' => 'Bảo dưỡng',
    ];

    protected $fillable = [
        'ticket_code',
        'user_id',
        'device_id',
        'service_appointment_slot_id',
        'branch_id',
        'assigned_technician_id',
        'service_type',
        'service_method',
        'status',
        'device_name',
        'serial_number',
        'imei',
        'customer_phone',
        'description',
        'service_address',
        'service_province',
        'requires_quote',
        'parts_required',
        'labor_amount',
        'parts_amount',
        'parts_description',
        'parts_replaced',
        'quote_note',
        'quote_sent_at',
        'customer_approved_at',
        'customer_rejected_at',
        'customer_response_note',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'requires_quote' => 'boolean',
            'parts_required' => 'boolean',
            'labor_amount' => 'decimal:2',
            'parts_amount' => 'decimal:2',
            'quote_sent_at' => 'datetime',
            'customer_approved_at' => 'datetime',
            'customer_rejected_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function appointmentSlot(): BelongsTo
    {
        return $this->belongsTo(ServiceAppointmentSlot::class, 'service_appointment_slot_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function assignedTechnician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_technician_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ServiceRequestHistory::class)->orderBy('created_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ServiceRequestAttachment::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getServiceTypeLabelAttribute(): string
    {
        return self::SERVICE_TYPES[$this->service_type] ?? $this->service_type;
    }

    public function getServiceMethodLabelAttribute(): string
    {
        return ServiceAppointmentSlot::METHODS[$this->service_method] ?? $this->service_method;
    }
}
