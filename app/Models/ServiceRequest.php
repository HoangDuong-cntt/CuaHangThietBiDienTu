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
        'in_warranty' => 'Thiết bị đang trong tiến trình bảo hành',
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
        'warranty' => 'Bảo hành',
        'repair' => 'Sửa chữa',
        'cleaning' => 'Vệ sinh',
        'maintenance' => 'Bảo dưỡng',
    ];

    public const ISSUE_CATEGORIES = [
        'power_no_boot' => 'Không lên nguồn / sập nguồn đột ngột',
        'screen_display' => 'Lỗi màn hình (sọc, điểm chết, không hiển thị, liệt cảm ứng)',
        'battery_charging' => 'Lỗi pin / sạc không vào / tụt pin nhanh',
        'keyboard_audio_ports' => 'Lỗi bàn phím, loa, micro hoặc cổng kết nối',
        'overheating_performance' => 'Quá nhiệt, treo máy hoặc lỗi phần mềm hệ thống',
        'other' => 'Lỗi kỹ thuật khác',
    ];

    public const WARRANTY_METHODS = [
        'branch_dropoff' => 'Mang đến chi nhánh',
        'ship_in' => 'Gửi máy qua đơn vị vận chuyển',
    ];

    public const WARRANTY_APPROVAL_STATUSES = [
        'pending' => 'Chờ admin duyệt',
        'approved' => 'Đã duyệt bảo hành',
        'rejected' => 'Từ chối bảo hành',
    ];

    public const WARRANTY_STATUSES = [
        'pending_intake' => 'Chờ tiếp nhận',
        'accepted' => 'Đã tiếp nhận yêu cầu',
        'in_warranty' => 'Thiết bị đang trong tiến trình bảo hành',
        'completed' => 'Thiết bị bảo hành hoàn tất',
        'cancelled' => 'Từ chối bảo hành',
    ];

    protected $fillable = [
        'ticket_code',
        'user_id',
        'device_id',
        'service_appointment_slot_id',
        'branch_id',
        'assigned_technician_id',
        'service_type',
        'issue_category',
        'service_method',
        'status',
        'warranty_approval_status',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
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
            'reviewed_at' => 'datetime',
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

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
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
        return self::WARRANTY_METHODS[$this->service_method]
            ?? ServiceAppointmentSlot::METHODS[$this->service_method]
            ?? $this->service_method;
    }

    public function getIssueCategoryLabelAttribute(): string
    {
        return self::ISSUE_CATEGORIES[$this->issue_category] ?? (string) $this->issue_category;
    }

    public function getWarrantyApprovalLabelAttribute(): string
    {
        return self::WARRANTY_APPROVAL_STATUSES[$this->warranty_approval_status] ?? (string) $this->warranty_approval_status;
    }

    public function warrantyStatusLabel(?string $status = null): string
    {
        $key = $status ?? $this->status;

        return self::WARRANTY_STATUSES[$key] ?? self::STATUSES[$key] ?? (string) $key;
    }
}
