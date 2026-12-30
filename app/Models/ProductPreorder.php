<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPreorder extends Model
{
    use HasFactory;

    public const STATUS_RESERVED = 'reserved';

    public const STATUS_NOTIFIED = 'notified';

    public const STATUS_CONVERTED = 'converted';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @var list<string>
     */
    public const ACTIVE_SLOT_STATUSES = [
        self::STATUS_RESERVED,
        self::STATUS_NOTIFIED,
        self::STATUS_CONVERTED,
    ];

    /**
     * @var list<string>
     */
    public const PENDING_FULFILLMENT_STATUSES = [
        self::STATUS_RESERVED,
        self::STATUS_NOTIFIED,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'preorder_code',
        'access_token',
        'product_id',
        'product_variant_id',
        'user_id',
        'preferred_branch_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'fulfillment_preference',
        'shipping_address',
        'quantity',
        'note',
        'status',
        'notified_at',
        'priority_expires_at',
        'converted_order_id',
        'converted_at',
        'cancelled_at',
        'cancel_reason',
        'admin_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'notified_at' => 'datetime',
            'priority_expires_at' => 'datetime',
            'converted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function preferredBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'preferred_branch_id');
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function convertedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }

    public function scopeActiveSlots(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_SLOT_STATUSES);
    }

    public function scopePendingFulfillment(Builder $query): Builder
    {
        return $query->whereIn('status', self::PENDING_FULFILLMENT_STATUSES);
    }

    public function isGuest(): bool
    {
        return $this->user_id === null;
    }

    public function isPriorityActive(): bool
    {
        if ($this->status !== self::STATUS_NOTIFIED) {
            return false;
        }

        if ($this->priority_expires_at === null) {
            return true;
        }

        return $this->priority_expires_at->isFuture();
    }

    public function canConfirmPurchase(): bool
    {
        if ($this->status !== self::STATUS_NOTIFIED) {
            return false;
        }

        $product = $this->relationLoaded('product') ? $this->product : $this->product()->first();
        if ($product === null || $product->preorder_arrived_at === null) {
            return false;
        }

        return $this->priority_expires_at === null || $this->priority_expires_at->isFuture();
    }

    public function canCancel(): bool
    {
        return in_array($this->status, self::PENDING_FULFILLMENT_STATUSES, true);
    }

    public function variantLabel(): string
    {
        $variant = $this->relationLoaded('variant') ? $this->variant : $this->variant()->first();
        if ($variant === null) {
            return 'Phiên bản tiêu chuẩn';
        }

        $parts = array_filter([
            $variant->color_name,
            $variant->ram,
            $variant->storage,
        ], static fn ($value): bool => is_string($value) && trim($value) !== '');

        return $parts !== [] ? implode(' / ', $parts) : (string) $variant->sku;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_RESERVED => 'Đã giữ suất · Chờ hàng về',
            self::STATUS_NOTIFIED => 'Hàng đã về · Đang ưu tiên mua',
            self::STATUS_CONVERTED => 'Đã xác nhận mua & tạo đơn',
            self::STATUS_EXPIRED => 'Hết hạn quyền ưu tiên 24h',
            self::STATUS_CANCELLED => 'Đã hủy đặt trước',
            default => $this->status,
        };
    }

    public function statusBadgeClasses(): string
    {
        return match ($this->status) {
            self::STATUS_RESERVED => 'border-indigo-200 bg-indigo-50 text-indigo-700',
            self::STATUS_NOTIFIED => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            self::STATUS_CONVERTED => 'border-blue-200 bg-blue-50 text-blue-700',
            self::STATUS_EXPIRED => 'border-amber-200 bg-amber-50 text-amber-800',
            self::STATUS_CANCELLED => 'border-rose-200 bg-rose-50 text-rose-700',
            default => 'border-slate-200 bg-slate-50 text-slate-700',
        };
    }

    public function fulfillmentLabel(): string
    {
        return $this->fulfillment_preference === 'store_pickup'
            ? 'Nhận trực tiếp tại chi nhánh'
            : 'Giao hàng tận nơi';
    }

    /**
     * 3 bước tiến độ hiển thị trên trang xác nhận/tra cứu suất đặt trước.
     *
     * @return list<array{key: string, label: string, state: string}>
     */
    public function progressSteps(): array
    {
        if ($this->status === self::STATUS_CANCELLED) {
            return [
                ['key' => 'reserved', 'label' => 'Đăng ký giữ suất', 'state' => 'done'],
                ['key' => 'cancelled', 'label' => 'Đã hủy đặt trước', 'state' => 'stopped'],
            ];
        }

        if ($this->status === self::STATUS_EXPIRED) {
            return [
                ['key' => 'reserved', 'label' => 'Đăng ký giữ suất', 'state' => 'done'],
                ['key' => 'notified', 'label' => 'Hàng về · Mở ưu tiên 24h', 'state' => 'done'],
                ['key' => 'expired', 'label' => 'Hết hạn quyền ưu tiên', 'state' => 'stopped'],
            ];
        }

        $currentIndex = match ($this->status) {
            self::STATUS_RESERVED => 0,
            self::STATUS_NOTIFIED => 1,
            self::STATUS_CONVERTED => 3,
            default => 0,
        };

        $steps = [
            ['key' => 'reserved', 'label' => 'Đăng ký giữ suất'],
            ['key' => 'notified', 'label' => 'Hàng đã về · Ưu tiên mua 24h'],
            ['key' => 'converted', 'label' => 'Xác nhận mua & Thanh toán'],
        ];

        $result = [];
        foreach ($steps as $idx => $step) {
            if ($this->status === self::STATUS_CONVERTED || $idx < $currentIndex) {
                $state = 'done';
            } elseif ($idx === $currentIndex) {
                $state = 'current';
            } else {
                $state = 'pending';
            }

            $result[] = array_merge($step, ['state' => $state]);
        }

        return $result;
    }
}
