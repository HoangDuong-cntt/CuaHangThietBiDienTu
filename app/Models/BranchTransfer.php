<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchTransfer extends Model
{
    use HasFactory;

    public const STATUS_REQUESTED = 'requested';

    public const STATUS_IN_TRANSIT = 'in_transit';

    public const STATUS_ARRIVED = 'arrived';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_REQUESTED => 'Đã đặt cọc · Chờ điều chuyển',
        self::STATUS_IN_TRANSIT => 'Đang vận chuyển giữa chi nhánh',
        self::STATUS_ARRIVED => 'Máy đã về chi nhánh đích',
        self::STATUS_COMPLETED => 'Hoàn tất bàn giao / nhập kho đích',
        self::STATUS_CANCELLED => 'Đã hủy điều chuyển',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'transfer_code',
        'used_device_unit_id',
        'from_branch_id',
        'to_branch_id',
        'user_id',
        'customer_name',
        'customer_phone',
        'deposit_amount',
        'status',
        'note',
        'requested_by',
        'eta_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deposit_amount' => 'decimal:2',
            'eta_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<UsedDeviceUnit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(UsedDeviceUnit::class, 'used_device_unit_id');
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
