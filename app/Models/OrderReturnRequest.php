<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderReturnRequest extends Model
{
    public const STATUS_REQUESTED = 'requested';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_CHANGE_OF_MIND = 'change_of_mind';

    public const TYPE_DEFECTIVE = 'defective';

    public const TYPE_WRONG_ITEM = 'wrong_item';

    public const RETURN_WINDOW_DAYS = 7;

    protected $fillable = [
        'order_id',
        'user_id',
        'status',
        'request_type',
        'reason',
        'evidence_photos',
        'customer_tracking_code',
        'admin_note',
        'reviewed_by',
        'reviewed_at',
        'received_by',
        'received_branch_id',
        'received_at',
        'refund_amount',
        'refund_shipping_fee',
        'loyalty_points_refunded',
        'loyalty_points_clawed_back',
        'refund_method',
        'refund_reference',
        'refunded_by',
        'refunded_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'evidence_photos' => 'array',
            'reviewed_at' => 'datetime',
            'received_at' => 'datetime',
            'refund_amount' => 'decimal:2',
            'refund_shipping_fee' => 'decimal:2',
            'loyalty_points_refunded' => 'integer',
            'loyalty_points_clawed_back' => 'integer',
            'refunded_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function receivedBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'received_branch_id');
    }

    public function refundedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderReturnRequestItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderReturnRequestHistory::class)->latest();
    }

    public function canTransitionTo(string $status): bool
    {
        $transitions = [
            self::STATUS_REQUESTED => [self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CANCELLED],
            self::STATUS_APPROVED => [self::STATUS_RECEIVED, self::STATUS_REJECTED],
            self::STATUS_RECEIVED => [],
            self::STATUS_REJECTED => [],
            self::STATUS_REFUNDED => [],
            self::STATUS_CANCELLED => [],
        ];

        return in_array($status, $transitions[$this->status] ?? [], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_REQUESTED => 'Chờ duyệt',
            self::STATUS_APPROVED => 'Đã duyệt, chờ nhận hàng',
            self::STATUS_REJECTED => 'Từ chối',
            self::STATUS_RECEIVED => 'Đã nhận hàng, chờ hoàn tiền',
            self::STATUS_REFUNDED => 'Đã hoàn tiền',
            self::STATUS_CANCELLED => 'Khách đã hủy',
            default => $this->status,
        };
    }

    public function requestTypeLabel(): string
    {
        return match ($this->request_type) {
            self::TYPE_CHANGE_OF_MIND => 'Đổi ý',
            self::TYPE_DEFECTIVE => 'Hàng lỗi',
            self::TYPE_WRONG_ITEM => 'Giao sai sản phẩm',
            default => 'Yêu cầu trả hàng',
        };
    }
}
