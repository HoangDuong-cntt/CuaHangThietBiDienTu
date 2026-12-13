<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentVerification extends Model
{
    use HasFactory;

    public const METHOD_EDU_EMAIL = 'edu_email';

    public const METHOD_ID_CARD = 'id_card';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'verification_method',
        'status',
        'school_name',
        'student_code',
        'edu_email',
        'otp_code_hash',
        'otp_expires_at',
        'card_image_path',
        'note',
        'rejection_reason',
        'reviewed_by',
        'verified_at',
        'expires_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'otp_code_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'otp_expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Lọc hồ sơ đã duyệt và còn hạn hiệu lực.
     */
    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED)
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            });
    }

    public function isCurrentlyActive(): bool
    {
        if ($this->status !== self::STATUS_APPROVED) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => $this->isCurrentlyActive() ? 'Đã xác minh HSSV' : 'Hết hạn xác minh',
            self::STATUS_REJECTED => 'Bị từ chối',
            default => 'Đang chờ xác minh',
        };
    }

    public function methodLabel(): string
    {
        return match ($this->verification_method) {
            self::METHOD_ID_CARD => 'Thẻ HSSV / Giấy báo nhập học',
            default => 'Email trường học (.edu)',
        };
    }

    public function cardImageUrl(): ?string
    {
        if (! $this->card_image_path) {
            return null;
        }

        return '/storage/'.ltrim($this->card_image_path, '/');
    }
}
