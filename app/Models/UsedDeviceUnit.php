<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class UsedDeviceUnit extends Model
{
    use HasFactory;

    public const STATUS_QC_PENDING = 'qc_pending';

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_LOCKED = 'locked';

    public const STATUS_IN_TRANSFER = 'in_transfer';

    public const STATUS_SOLD = 'sold';

    public const STATUS_RETURNED = 'returned';

    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_QC_PENDING => 'Chờ kiểm định QC',
        self::STATUS_AVAILABLE => 'Sẵn sàng bán',
        self::STATUS_LOCKED => 'Đang giữ đơn (15 phút)',
        self::STATUS_IN_TRANSFER => 'Đang điều chuyển chi nhánh',
        self::STATUS_SOLD => 'Đã bán',
        self::STATUS_RETURNED => 'Khách trả hàng (Chờ kiểm tra)',
    ];

    /**
     * @var array<string, string>
     */
    public const GRADE_LABELS = [
        '99%' => 'Đẹp keng 99% (Như mới)',
        '98%' => 'Đẹp 98% (Xước dăm nhẹ)',
        '95%' => 'Trầy xước 95% (Giá tiết kiệm)',
    ];

    /**
     * @var list<string>
     */
    public const ORIGIN_MARKETS = ['VN/A', 'LL/A', 'ZA/A', 'KR/A', 'JP/A', 'KH/A', 'CH/A'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'product_variant_id',
        'branch_id',
        'trade_in_request_id',
        'imei',
        'serial_number',
        'cosmetic_grade',
        'battery_health_percent',
        'charge_cycles',
        'origin_market',
        'appearance_notes',
        'accessories_included',
        'cost_price',
        'selling_price',
        'compare_at_price',
        'warranty_months',
        'status',
        'is_published',
        'locked_by_order_id',
        'locked_until',
        'sold_at',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'battery_health_percent' => 'integer',
            'charge_cycles' => 'integer',
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'warranty_months' => 'integer',
            'is_published' => 'boolean',
            'locked_until' => 'datetime',
            'sold_at' => 'datetime',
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
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<TradeInRequest, $this>
     */
    public function tradeInRequest(): BelongsTo
    {
        return $this->belongsTo(TradeInRequest::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function lockedByOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'locked_by_order_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<UsedDeviceUnitImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(UsedDeviceUnitImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<UsedDeviceQcReport, $this>
     */
    public function qcReports(): HasMany
    {
        return $this->hasMany(UsedDeviceQcReport::class)->latest('inspected_at')->latest('id');
    }

    /**
     * @return HasOne<UsedDeviceQcReport, $this>
     */
    public function latestQcReport(): HasOne
    {
        return $this->hasOne(UsedDeviceQcReport::class)->latestOfMany('id');
    }

    /**
     * @return HasMany<BranchTransfer, $this>
     */
    public function branchTransfers(): HasMany
    {
        return $this->hasMany(BranchTransfer::class)->latest('id');
    }

    /**
     * Scope lọc các chiếc máy Like New đang sẵn sàng bán công khai.
     */
    public function scopeAvailableForSale(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_AVAILABLE)
            ->where('is_published', true)
            ->where(function (Builder $q): void {
                $q->whereNull('locked_until')->orWhere('locked_until', '<=', now());
            });
    }

    public function isAvailableForSale(): bool
    {
        if ($this->status !== self::STATUS_AVAILABLE || ! $this->is_published) {
            return false;
        }

        if ($this->locked_until !== null && $this->locked_until->isFuture()) {
            return false;
        }

        return true;
    }

    /**
     * Hiển thị IMEI che 6 ký tự giữa trên giao diện công khai (bảo vệ thông tin thiết bị).
     */
    public function maskedImei(): string
    {
        $imei = (string) $this->imei;
        if (strlen($imei) <= 8) {
            return $imei;
        }

        return substr($imei, 0, 4).'••••••'.substr($imei, -4);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function gradeLabel(): string
    {
        return self::GRADE_LABELS[$this->cosmetic_grade] ?? "Like New {$this->cosmetic_grade}";
    }

    public function primaryImageUrl(): string
    {
        $unitImg = $this->images->first()?->image_url;
        if ($unitImg) {
            return $unitImg;
        }

        return $this->product?->images?->first()?->image_url ?? '/images/placeholder.svg';
    }

    public function discountPercent(): int
    {
        $compare = (float) ($this->compare_at_price ?: $this->variant?->price ?: $this->product?->base_price ?: 0);
        $selling = (float) $this->selling_price;
        if ($compare <= 0 || $selling >= $compare) {
            return 0;
        }

        return (int) round((($compare - $selling) / $compare) * 100);
    }
}
