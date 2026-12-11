<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $attributes = [
        'version' => 1,
    ];

    protected $fillable = [
        'order_code',
        'user_id',
        'coupon_id',
        'branch_id',
        'receiver_name',
        'receiver_phone',
        'shipping_address',
        'shipping_method',
        'note',
        'subtotal',
        'discount_amount',
        'loyalty_discount_amount',
        'shipping_fee',
        'total_amount',
        'status',
        'payment_method',
        'payment_status',
        'inventory_reservation_status',
        'inventory_reservation_expires_at',
        'cancel_reason',
        'delivered_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'loyalty_discount_amount' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'inventory_reservation_expires_at' => 'datetime',
            'delivered_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function statusLabel(): string
    {
        return self::statusLabelFor($this->status);
    }

    public static function statusLabelFor(?string $status): string
    {
        return match ($status) {
            'pending' => 'Chờ xác nhận',
            'confirmed' => 'Đã xác nhận',
            'shipping' => 'Đang giao hàng',
            'delivered' => 'Đã giao hàng',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
            default => (string) $status,
        };
    }

    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'cod' => 'Thanh toán khi nhận hàng (COD)',
            'vnpay' => 'VNPay',
            'bank_transfer' => 'Chuyển khoản QR',
            'paypal' => 'PayPal',
            'momo' => 'MoMo',
            'installment' => 'Phương thức thanh toán cũ (đã ngừng hỗ trợ)',
            'zalopay' => 'Phương thức thanh toán cũ (đã ngừng hỗ trợ)',
            default => strtoupper($this->payment_method),
        };
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Đã thanh toán',
            'failed' => 'Thanh toán thất bại',
            'refund_pending' => 'Chờ hoàn tiền',
            'refunded' => 'Đã hoàn tiền',
            'installment_approved' => 'Đã duyệt trả góp (đơn lịch sử)',
            default => 'Chưa thanh toán',
        };
    }

    public function isEligibleForConfirmation(): bool
    {
        if ($this->payment_method === 'installment') {
            return $this->payment_status === 'installment_approved';
        }

        return ! in_array($this->payment_method, ['vnpay', 'bank_transfer', 'paypal', 'momo', 'zalopay'], true)
            || $this->payment_status === 'paid';
    }

    public function loyaltyPointTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyPointTransaction::class);
    }
}
