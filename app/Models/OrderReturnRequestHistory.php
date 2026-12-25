<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderReturnRequestHistory extends Model
{
    public const EVENT_SUBMITTED = 'submitted';

    public const EVENT_APPROVED = 'approved';

    public const EVENT_REJECTED = 'rejected';

    public const EVENT_RECEIVED = 'received';

    public const EVENT_INSPECTED = 'inspected';

    public const EVENT_REFUNDED = 'refunded';

    public const EVENT_CANCELLED = 'cancelled';

    protected $fillable = [
        'order_return_request_id',
        'actor_id',
        'event',
        'from_status',
        'to_status',
        'note',
    ];

    public function returnRequest(): BelongsTo
    {
        return $this->belongsTo(OrderReturnRequest::class, 'order_return_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function eventLabel(): string
    {
        return match ($this->event) {
            self::EVENT_SUBMITTED => 'Khách gửi yêu cầu',
            self::EVENT_APPROVED => 'Đã duyệt yêu cầu',
            self::EVENT_REJECTED => 'Từ chối yêu cầu',
            self::EVENT_RECEIVED => 'Đã nhận hàng',
            self::EVENT_INSPECTED => 'Đã kiểm tra hàng',
            self::EVENT_REFUNDED => 'Đã ghi nhận hoàn tiền',
            self::EVENT_CANCELLED => 'Khách hủy yêu cầu',
            default => $this->event,
        };
    }
}
