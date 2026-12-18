<?php

namespace App\Models;

use App\Services\BannerService;
use App\Services\HomepageMarketingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class MarketingCampaign extends Model
{
    use HasFactory;

    public const DISCOUNT_PERCENT = 'percent';

    public const DISCOUNT_FIXED_AMOUNT = 'fixed_amount';

    public const DISCOUNT_FIXED_PRICE = 'fixed_price';

    public const TYPE_HOT_SALE = 'hot_sale';

    public const TYPE_BACK_TO_SCHOOL = 'back_to_school';

    public const MODE_AUTO = 'auto';

    public const MODE_FORCE_ON = 'force_on';

    public const MODE_FORCE_OFF = 'force_off';

    public const STATUS_UPCOMING = 'upcoming';

    public const STATUS_RUNNING = 'running';

    public const STATUS_ENDED = 'ended';

    public const STATUS_FORCED_ON = 'forced_on';

    public const STATUS_FORCED_OFF = 'forced_off';

    public const RECURRENCE_NONE = 'none';

    public const RECURRENCE_MONTHLY = 'monthly';

    public const RECURRENCE_YEARLY = 'yearly';

    /**
     * @var array<string, string>
     */
    public const RECURRENCE_TYPES = [
        self::RECURRENCE_NONE => 'Không lặp (Chạy 1 lần)',
        self::RECURRENCE_MONTHLY => 'Lặp lại theo tháng',
        self::RECURRENCE_YEARLY => 'Lặp lại hàng năm',
    ];

    /**
     * @var array<string, string>
     */
    public const CAMPAIGN_TYPES = [
        self::TYPE_HOT_SALE => 'Hot Sale / Flash Sale Trang chủ',
        self::TYPE_BACK_TO_SCHOOL => 'Back to School (/student-deals)',
    ];

    /**
     * @var array<string, string>
     */
    public const SCHEDULE_MODES = [
        self::MODE_AUTO => 'Tự động theo lịch (Cron)',
        self::MODE_FORCE_ON => 'Ép bật ngay (bỏ qua lịch)',
        self::MODE_FORCE_OFF => 'Ép tắt ngay (bỏ qua lịch)',
    ];

    /**
     * @var array<string, string>
     */
    public const THEME_COLORS = [
        'rose' => 'Đỏ Sale Rực Rỡ',
        'blue' => 'Xanh Công Nghệ D&D',
        'amber' => 'Cam Vàng Giờ Vàng',
        'violet' => 'Tím AI Độc Quyền',
        'slate' => 'Đen Than Sang Trọng',
    ];

    protected $fillable = [
        'name',
        'slug',
        'campaign_type',
        'badge_text',
        'subtitle',
        'theme_color',
        'default_discount_type',
        'default_discount_value',
        'banner_image_url',
        'link_url',
        'starts_at',
        'expires_at',
        'is_active',
        'schedule_mode',
        'is_annual_recurring',
        'recurrence_type',
        'recurrence_months',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_discount_value' => 'decimal:2',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'is_annual_recurring' => 'boolean',
            'recurrence_months' => 'array',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(static function (self $campaign): void {
            $typeDirty = $campaign->isDirty('recurrence_type');
            $annualDirty = $campaign->isDirty('is_annual_recurring');

            if ($typeDirty) {
                $normalized = array_key_exists((string) $campaign->recurrence_type, self::RECURRENCE_TYPES)
                    ? (string) $campaign->recurrence_type
                    : self::RECURRENCE_NONE;
                $campaign->recurrence_type = $normalized;
                $campaign->is_annual_recurring = $normalized === self::RECURRENCE_YEARLY;
            } elseif ($annualDirty) {
                if ((bool) $campaign->is_annual_recurring) {
                    $campaign->recurrence_type = self::RECURRENCE_YEARLY;
                } elseif ($campaign->recurrence_type === self::RECURRENCE_YEARLY || empty($campaign->recurrence_type)) {
                    $campaign->recurrence_type = self::RECURRENCE_NONE;
                }
            } elseif (empty($campaign->recurrence_type)) {
                $campaign->recurrence_type = (bool) $campaign->is_annual_recurring
                    ? self::RECURRENCE_YEARLY
                    : self::RECURRENCE_NONE;
            }

            if ($campaign->recurrence_type === self::RECURRENCE_MONTHLY) {
                $months = self::normalizeMonths($campaign->recurrence_months);
                $campaign->recurrence_months = $months === [] ? range(1, 12) : $months;
            } else {
                $campaign->recurrence_months = null;
            }
        });

        $clearCache = static function (): void {
            app(HomepageMarketingService::class)->clearCache();
            app(BannerService::class)->clearCache();
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    /**
     * @return HasMany<MarketingCampaignProduct, $this>
     */
    public function campaignProducts(): HasMany
    {
        return $this->hasMany(MarketingCampaignProduct::class, 'campaign_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'marketing_campaign_products', 'campaign_id', 'product_id')
            ->withPivot(['promo_badge', 'discount_type', 'discount_value', 'stock_limit', 'sold_count', 'sort_order'])
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    /**
     * Khung giờ mặc định hàng năm cho Back to School: 01/08 00:00:00 -> 31/10 23:59:59 (Asia/Ho_Chi_Minh).
     * Nếu hiện tại đã qua 31/10 năm nay thì tự động trả về chu kỳ 01/08 - 31/10 năm sau.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function defaultBackToSchoolWindow(?Carbon $at = null): array
    {
        $tz = (string) config('app.timezone', 'Asia/Ho_Chi_Minh');
        $now = ($at ?? now())->copy()->timezone($tz);
        $year = (int) $now->year;

        $startsAt = Carbon::create($year, 8, 1, 0, 0, 0, $tz);
        $expiresAt = Carbon::create($year, 10, 31, 23, 59, 59, $tz);

        if ($now->greaterThan($expiresAt)) {
            $startsAt = $startsAt->addYear();
            $expiresAt = $expiresAt->addYear();
        }

        return [$startsAt, $expiresAt];
    }

    /**
     * Chuẩn hóa danh sách tháng (1..12) đã chọn cho chế độ lặp hàng tháng.
     *
     * @return array<int, int>
     */
    public static function normalizeMonths(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $months = [];
        foreach ($raw as $val) {
            $num = (int) $val;
            if ($num >= 1 && $num <= 12) {
                $months[$num] = $num;
            }
        }

        ksort($months);

        return array_values($months);
    }

    /**
     * Kiểu lặp lại đã chuẩn hóa ('none' | 'monthly' | 'yearly').
     */
    public function resolvedRecurrenceType(): string
    {
        $type = (string) ($this->recurrence_type ?? '');

        if (array_key_exists($type, self::RECURRENCE_TYPES) && $type !== self::RECURRENCE_NONE) {
            return $type;
        }

        if ((bool) $this->is_annual_recurring) {
            return self::RECURRENCE_YEARLY;
        }

        return self::RECURRENCE_NONE;
    }

    /**
     * Danh sách tháng lặp lại (1..12) khi ở chế độ lặp hàng tháng.
     *
     * @return array<int, int>
     */
    public function resolvedRecurrenceMonths(): array
    {
        $months = self::normalizeMonths($this->recurrence_months);

        return $months !== [] ? $months : range(1, 12);
    }

    public function isRecurring(): bool
    {
        return $this->resolvedRecurrenceType() !== self::RECURRENCE_NONE;
    }

    public function isMonthlyRecurring(): bool
    {
        return $this->resolvedRecurrenceType() === self::RECURRENCE_MONTHLY;
    }

    /**
     * Mô tả ngắn gọn chu kỳ lặp lại để hiển thị trên Admin badge.
     */
    public function recurrenceSummaryLabel(): ?string
    {
        $type = $this->resolvedRecurrenceType();
        if ($type === self::RECURRENCE_NONE) {
            return null;
        }

        $tz = (string) config('app.timezone', 'Asia/Ho_Chi_Minh');

        if ($type === self::RECURRENCE_YEARLY) {
            $range = ($this->starts_at !== null && $this->expires_at !== null)
                ? sprintf(' (%s – %s)', $this->starts_at->timezone($tz)->format('d/m'), $this->expires_at->timezone($tz)->format('d/m'))
                : '';

            return 'Lặp lại hàng năm'.$range;
        }

        $months = $this->resolvedRecurrenceMonths();
        $monthText = count($months) === 12
            ? 'Mọi tháng'
            : implode(', ', array_map(static fn (int $m): string => 'T'.$m, $months));

        $dayText = ($this->starts_at !== null && $this->expires_at !== null)
            ? sprintf('Ngày %s – %s • ', $this->starts_at->timezone($tz)->format('d'), $this->expires_at->timezone($tz)->format('d'))
            : '';

        return "Lặp theo tháng ({$dayText}{$monthText})";
    }

    /**
     * Tự động tịnh tiến starts_at và expires_at sang chu kỳ kế tiếp (hàng tháng hoặc hàng năm) khi chiến dịch đã hết hạn.
     */
    public function rolloverToNextWindow(Carbon $now): bool
    {
        $type = $this->resolvedRecurrenceType();

        if (
            $type === self::RECURRENCE_NONE
            || $this->resolvedScheduleMode() !== self::MODE_AUTO
            || $this->starts_at === null
            || $this->expires_at === null
        ) {
            return false;
        }

        if (! $now->greaterThan($this->expires_at)) {
            return false;
        }

        $tz = (string) config('app.timezone', 'Asia/Ho_Chi_Minh');
        $startsAt = $this->starts_at->copy()->timezone($tz);
        $expiresAt = $this->expires_at->copy()->timezone($tz);

        if ($type === self::RECURRENCE_YEARLY) {
            while ($now->greaterThan($expiresAt)) {
                $startsAt = $startsAt->addYear();
                $expiresAt = $expiresAt->addYear();
            }

            $this->starts_at = $startsAt;
            $this->expires_at = $expiresAt;

            return true;
        }

        $allowedMonths = $this->resolvedRecurrenceMonths();
        $startDay = (int) $startsAt->day;
        $endDay = (int) $expiresAt->day;
        $monthDiff = max(0, (($expiresAt->year - $startsAt->year) * 12) + ($expiresAt->month - $startsAt->month));

        $startHour = (int) $startsAt->hour;
        $startMin = (int) $startsAt->minute;
        $startSec = (int) $startsAt->second;

        $endHour = (int) $expiresAt->hour;
        $endMin = (int) $expiresAt->minute;
        $endSec = (int) $expiresAt->second;

        $cursor = Carbon::create($startsAt->year, $startsAt->month, 1, 0, 0, 0, $tz)->addMonth();

        for ($i = 0; $i < 120; $i++) {
            if (in_array((int) $cursor->month, $allowedMonths, true)) {
                $candidateStart = $cursor->copy()
                    ->day(min($startDay, $cursor->daysInMonth))
                    ->setTime($startHour, $startMin, $startSec);

                $endMonthCursor = $cursor->copy()->addMonthsNoOverflow($monthDiff);
                $candidateEnd = $endMonthCursor->copy()
                    ->day(min($endDay, $endMonthCursor->daysInMonth))
                    ->setTime($endHour, $endMin, $endSec);

                if ($candidateEnd->lessThan($candidateStart)) {
                    $candidateEnd = $candidateStart->copy()->endOfDay();
                }

                if (! $now->greaterThan($candidateEnd)) {
                    $this->starts_at = $candidateStart;
                    $this->expires_at = $candidateEnd;

                    return true;
                }
            }

            $cursor = $cursor->addMonth();
        }

        return false;
    }

    /**
     * Alias tương thích ngược: tự động tịnh tiến starts_at và expires_at sang chu kỳ kế tiếp.
     */
    public function rolloverToNextAnnualWindow(Carbon $now): bool
    {
        return $this->rolloverToNextWindow($now);
    }

    /**
     * Xác định chiến dịch có nên ở trạng thái đang bật tại thời điểm $at hay không.
     */
    public function shouldBeActiveAt(Carbon $at): bool
    {
        $mode = $this->resolvedScheduleMode();

        if ($mode === self::MODE_FORCE_ON) {
            return true;
        }

        if ($mode === self::MODE_FORCE_OFF) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->isAfter($at)) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isBefore($at)) {
            return false;
        }

        return true;
    }

    /**
     * Trạng thái lịch chạy chi tiết dùng để hiển thị trên Admin & Storefront.
     *
     * @return 'upcoming'|'running'|'ended'|'forced_on'|'forced_off'
     */
    public function scheduleStatus(?Carbon $at = null): string
    {
        $mode = $this->resolvedScheduleMode();

        if ($mode === self::MODE_FORCE_ON) {
            return self::STATUS_FORCED_ON;
        }

        if ($mode === self::MODE_FORCE_OFF) {
            return self::STATUS_FORCED_OFF;
        }

        $now = $at ?? now();

        if ($this->starts_at !== null && $this->starts_at->isAfter($now)) {
            return self::STATUS_UPCOMING;
        }

        if ($this->expires_at !== null && $this->expires_at->isBefore($now)) {
            return self::STATUS_ENDED;
        }

        return self::STATUS_RUNNING;
    }

    /**
     * Nhãn tiếng Việt tương ứng với scheduleStatus().
     */
    public function scheduleStatusLabel(?Carbon $at = null): string
    {
        return match ($this->scheduleStatus($at)) {
            self::STATUS_UPCOMING => 'Sắp diễn ra',
            self::STATUS_RUNNING => 'Đang diễn ra',
            self::STATUS_ENDED => 'Đã kết thúc',
            self::STATUS_FORCED_ON => 'Đang bật thủ công',
            self::STATUS_FORCED_OFF => 'Đang tắt thủ công',
        };
    }

    /**
     * Lớp CSS badge Tailwind tương ứng với scheduleStatus().
     */
    public function scheduleStatusBadgeClasses(?Carbon $at = null): string
    {
        return match ($this->scheduleStatus($at)) {
            self::STATUS_RUNNING => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::STATUS_UPCOMING => 'bg-amber-50 text-amber-700 border-amber-200',
            self::STATUS_ENDED => 'bg-slate-100 text-slate-600 border-slate-200',
            self::STATUS_FORCED_ON => 'bg-blue-50 text-blue-700 border-blue-200',
            self::STATUS_FORCED_OFF => 'bg-rose-50 text-rose-700 border-rose-200',
        };
    }

    /**
     * Loại chương trình đã chuẩn hóa.
     */
    public function resolvedCampaignType(): string
    {
        $type = (string) ($this->campaign_type ?? '');

        return array_key_exists($type, self::CAMPAIGN_TYPES)
            ? $type
            : self::TYPE_HOT_SALE;
    }

    /**
     * Chế độ lịch đã chuẩn hóa.
     */
    public function resolvedScheduleMode(): string
    {
        $mode = (string) ($this->schedule_mode ?? '');

        return array_key_exists($mode, self::SCHEDULE_MODES)
            ? $mode
            : self::MODE_AUTO;
    }

    public function isBackToSchool(): bool
    {
        return $this->resolvedCampaignType() === self::TYPE_BACK_TO_SCHOOL;
    }

    /**
     * Scope lọc theo loại chiến dịch.
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('campaign_type', $type);
    }

    /**
     * Scope lọc các chiến dịch đang hiệu lực theo chế độ và lịch chạy.
     */
    public function scopeLive(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where(function (Builder $outer) use ($now): void {
                $outer->where('schedule_mode', self::MODE_FORCE_ON)
                    ->orWhere(function (Builder $autoQuery) use ($now): void {
                        $autoQuery
                            ->where(function (Builder $modeQuery): void {
                                $modeQuery->where('schedule_mode', self::MODE_AUTO)
                                    ->orWhereNull('schedule_mode');
                            })
                            ->where('is_active', true)
                            ->where(function (Builder $q) use ($now): void {
                                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
                            })
                            ->where(function (Builder $q) use ($now): void {
                                $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
                            });
                    });
            })
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Alias tương thích ngược cho trạng thái lịch chạy cũ.
     */
    public function scheduleState(): string
    {
        return match ($this->scheduleStatus()) {
            self::STATUS_RUNNING, self::STATUS_FORCED_ON => 'live',
            self::STATUS_UPCOMING => 'scheduled',
            self::STATUS_ENDED => 'expired',
            self::STATUS_FORCED_OFF => 'inactive',
        };
    }
}
