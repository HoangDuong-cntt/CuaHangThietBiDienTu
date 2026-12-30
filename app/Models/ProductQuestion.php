<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductQuestion extends Model
{
    use HasFactory;

    public const CATEGORY_SPECS = 'specs';

    public const CATEGORY_STOCK_COLOR = 'stock_color';

    public const CATEGORY_INSTALLMENT = 'installment';

    public const CATEGORY_WARRANTY = 'warranty';

    public const CATEGORY_GENERAL = 'general';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_HIDDEN = 'hidden';

    /**
     * @var array<string, string>
     */
    public const CATEGORY_LABELS = [
        self::CATEGORY_SPECS => 'Cấu hình',
        self::CATEGORY_STOCK_COLOR => 'Còn màu / Tồn kho',
        self::CATEGORY_INSTALLMENT => 'Trả góp',
        self::CATEGORY_WARRANTY => 'Bảo hành',
        self::CATEGORY_GENERAL => 'Câu hỏi khác',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Chờ duyệt',
        self::STATUS_PUBLISHED => 'Đang hiển thị',
        self::STATUS_HIDDEN => 'Đã ẩn',
    ];

    protected $table = 'product_questions';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'user_id',
        'guest_name',
        'guest_phone',
        'category',
        'question',
        'answer',
        'answered_by',
        'answered_at',
        'is_pinned',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'answered_at' => 'datetime',
        ];
    }

    /**
     * Sản phẩm được đặt câu hỏi.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Khách hàng đã đăng nhập đặt câu hỏi (null nếu là khách vãng lai).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Nhân viên / CSKH đã trả lời câu hỏi.
     *
     * @return BelongsTo<User, $this>
     */
    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeHidden(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_HIDDEN);
    }

    public function scopeUnanswered(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereNull('answer')->orWhere('answer', '');
        });
    }

    public function scopeAnswered(Builder $query): Builder
    {
        return $query->whereNotNull('answer')->where('answer', '!=', '');
    }

    public function scopePinned(Builder $query): Builder
    {
        return $query->where('is_pinned', true);
    }

    /**
     * Sắp xếp hiển thị trên trang sản phẩm: đã ghim lên đầu, sau đó mới nhất.
     */
    public function scopeOrderedForDisplay(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function askerDisplayName(): string
    {
        if ($this->user !== null) {
            return (string) $this->user->name;
        }

        return filled($this->guest_name) ? (string) $this->guest_name : 'Khách hàng';
    }

    public function categoryLabel(): string
    {
        return self::CATEGORY_LABELS[$this->category] ?? self::CATEGORY_LABELS[self::CATEGORY_GENERAL];
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function isAnswered(): bool
    {
        return filled($this->answer);
    }

    public function isPinned(): bool
    {
        return (bool) $this->is_pinned;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /**
     * @return list<string>
     */
    public static function categoryKeys(): array
    {
        return array_keys(self::CATEGORY_LABELS);
    }

    /**
     * @return list<string>
     */
    public static function statusKeys(): array
    {
        return array_keys(self::STATUS_LABELS);
    }
}
