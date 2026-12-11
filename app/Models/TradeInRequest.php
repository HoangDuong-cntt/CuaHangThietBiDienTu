<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TradeInRequest extends Model
{
    use HasFactory;

    public const MODE_UPGRADE = 'upgrade';

    public const MODE_SELL_ONLY = 'sell_only';

    public const STATUS_PENDING = 'pending';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_INSPECTED = 'inspected';

    public const STATUS_QUOTE_ACCEPTED = 'quote_accepted';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const SETTLEMENT_VOUCHER = 'voucher';

    public const SETTLEMENT_STORE_CREDIT = 'store_credit';

    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Chờ xác nhận',
        self::STATUS_SCHEDULED => 'Đã hẹn thẩm định',
        self::STATUS_INSPECTED => 'Đã báo giá chốt',
        self::STATUS_QUOTE_ACCEPTED => 'Khách đã đồng ý giá',
        self::STATUS_COMPLETED => 'Hoàn tất thu cũ',
        self::STATUS_REJECTED => 'Khách từ chối giá',
        self::STATUS_CANCELLED => 'Đã hủy',
    ];

    /**
     * @var array<string, string>
     */
    public const GRADE_LABELS = [
        'grade_1' => 'Loại 1 — Đẹp như mới',
        'grade_2' => 'Loại 2 — Trầy xước nhẹ',
        'grade_3' => 'Loại 3 — Ngoại hình/màn hình có khuyết điểm',
        'grade_4' => 'Loại 4 — Lỗi nặng / Cần sửa chữa',
    ];

    /**
     * @var array<string, string>
     */
    public const APPOINTMENT_SLOTS = [
        '09:00 - 12:00' => 'Buổi sáng (09:00 – 12:00)',
        '13:00 - 17:00' => 'Buổi chiều (13:00 – 17:00)',
        '17:00 - 20:00' => 'Buổi tối (17:00 – 20:00)',
    ];

    protected $table = 'trade_in_requests';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'request_code',
        'user_id',
        'customer_device_id',
        'trade_in_device_id',
        'custom_device_name',
        'device_serial_imei',
        'condition_answers',
        'condition_grade',
        'photos',
        'trade_mode',
        'target_product_id',
        'target_variant_id',
        'target_product_price',
        'estimated_device_price',
        'estimated_bonus',
        'estimated_total',
        'final_device_price',
        'final_bonus',
        'final_total',
        'settlement_method',
        'customer_name',
        'customer_phone',
        'customer_email',
        'branch_id',
        'appointment_date',
        'appointment_slot',
        'customer_note',
        'inspection_note',
        'status',
        'issued_coupon_id',
        'linked_order_id',
        'inspected_by',
        'inspected_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'condition_answers' => 'array',
            'photos' => 'array',
            'target_product_price' => 'decimal:2',
            'estimated_device_price' => 'decimal:2',
            'estimated_bonus' => 'decimal:2',
            'estimated_total' => 'decimal:2',
            'final_device_price' => 'decimal:2',
            'final_bonus' => 'decimal:2',
            'final_total' => 'decimal:2',
            'appointment_date' => 'date',
            'inspected_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customerDevice(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'customer_device_id');
    }

    public function tradeInDevice(): BelongsTo
    {
        return $this->belongsTo(TradeInDevice::class, 'trade_in_device_id');
    }

    public function targetProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'target_product_id');
    }

    public function targetVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'target_variant_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function issuedCoupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class, 'issued_coupon_id');
    }

    public function linkedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'linked_order_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TradeInRequestHistory::class, 'trade_in_request_id')->latest('id');
    }

    public function deviceDisplayName(): string
    {
        if ($this->tradeInDevice !== null) {
            return $this->tradeInDevice->displayLabel();
        }

        return $this->custom_device_name ?: 'Thiết bị thu cũ';
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function gradeLabel(): string
    {
        return self::GRADE_LABELS[$this->condition_grade] ?? $this->condition_grade;
    }

    public function canCustomerCancel(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_SCHEDULED], true);
    }

    public function canCustomerRespondToQuote(): bool
    {
        return $this->status === self::STATUS_INSPECTED;
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_REJECTED, self::STATUS_CANCELLED], true);
    }
}
