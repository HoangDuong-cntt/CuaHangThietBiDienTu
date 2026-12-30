<?php

namespace App\Models;

use App\Support\OrderStatusFlow;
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
        'fulfillment_type',
        'pickup_branch_id',
        'note',
        'invoice_requested',
        'invoice_company_name',
        'invoice_tax_code',
        'invoice_address',
        'invoice_email',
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
            'invoice_requested' => 'boolean',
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

    public function pickupBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'pickup_branch_id');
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

    public function returnRequests(): HasMany
    {
        return $this->hasMany(OrderReturnRequest::class);
    }

    public function gifts(): HasMany
    {
        return $this->hasMany(OrderGift::class);
    }

    public function isStorePickup(): bool
    {
        return OrderStatusFlow::isStorePickup($this);
    }

    public function fulfillmentLabel(): string
    {
        return OrderStatusFlow::fulfillmentLabel($this);
    }

    public function statusLabel(): string
    {
        return OrderStatusFlow::label($this->status, $this);
    }

    public function statusBadgeClasses(): string
    {
        return OrderStatusFlow::badgeClasses($this->status);
    }

    /**
     * @return list<string>
     */
    public function allowedNextStatuses(): array
    {
        return OrderStatusFlow::allowedTransitions($this);
    }

    public static function statusLabelFor(?string $status, Order|string|null $modeOrOrder = null): string
    {
        return OrderStatusFlow::label($status, $modeOrOrder);
    }

    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'cod' => 'Thanh toán khi nhận hàng (COD)',
            'vnpay' => 'VNPay',
            'bank_transfer' => 'Chuyển khoản QR',
            'paypal' => 'PayPal',
            'momo' => 'MoMo',
            'installment_0', 'installment', 'zalopay' => 'Phương thức thanh toán cũ (đã ngừng hỗ trợ)',
            default => strtoupper($this->payment_method),
        };
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Đã thanh toán',
            'failed' => 'Thanh toán thất bại',
            'refund_pending' => 'Chờ hoàn tiền',
            'partially_refunded' => 'Đã hoàn một phần',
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
