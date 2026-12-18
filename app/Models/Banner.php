<?php

namespace App\Models;

use App\Services\BannerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Banner extends Model
{
    use HasFactory;

    public const PLACEMENT_TOP_BAR = 'top_bar';

    public const PLACEMENT_HERO_MAIN = 'hero_main';

    public const PLACEMENT_HERO_SIDE = 'hero_side';

    public const PLACEMENT_MID_STRIP = 'mid_strip';

    public const PLACEMENT_CATEGORY_BANNER = 'category_banner';

    public const PLACEMENT_BRAND_SPOTLIGHT = 'brand_spotlight';

    public const PLACEMENT_POPUP = 'popup';

    public const PLACEMENT_FLOATING_CORNER = 'floating_corner';

    public const PLACEMENT_SIDE_LEFT = 'side_left';

    public const PLACEMENT_SIDE_RIGHT = 'side_right';

    /**
     * @var array<string, string>
     */
    public const PLACEMENT_LABELS = [
        self::PLACEMENT_TOP_BAR => 'Thanh thông báo đầu trang (Top Bar)',
        self::PLACEMENT_HERO_MAIN => 'Slider chính (Hero Main)',
        self::PLACEMENT_HERO_SIDE => 'Banner phụ cột phải (Hero Side)',
        self::PLACEMENT_MID_STRIP => 'Dải banner giữa trang (Mid Strip)',
        self::PLACEMENT_CATEGORY_BANNER => 'Banner ngành hàng (Category Strip)',
        self::PLACEMENT_BRAND_SPOTLIGHT => 'Chuyên trang thương hiệu (Brand Spotlight)',
        self::PLACEMENT_POPUP => 'Popup quảng cáo mở trang (Popup Modal)',
        self::PLACEMENT_FLOATING_CORNER => 'Banner nổi góc màn hình (Floating Corner)',
        self::PLACEMENT_SIDE_LEFT => 'Banner dọc lề trái (Sticky Left)',
        self::PLACEMENT_SIDE_RIGHT => 'Banner dọc lề phải (Sticky Right)',
    ];

    /**
     * @var array<string, string>
     */
    public const THEME_PRESETS = [
        'default' => 'Mặc định (Navy / Blue)',
        'crimson' => 'Đỏ Sale',
        'ocean' => 'Xanh Đại Dương',
        'amber' => 'Vàng Cam Nổi Bật',
        'violet' => 'Tím AI Hiện Đại',
        'dark' => 'Đen Sang Trọng',
    ];

    /**
     * @var array<string, string>
     */
    public const POPUP_FREQUENCIES = [
        'once_per_day' => '1 lần / ngày',
        'once_per_session' => '1 lần / phiên truy cập',
        'always' => 'Luôn hiển thị khi mở trang',
    ];

    /**
     * @var array<string, string>
     */
    public const POPUP_SCOPES = [
        'home' => 'Chỉ hiển thị ở Trang chủ',
        'all' => 'Hiển thị trên toàn website',
    ];

    protected $table = 'banners';

    protected $fillable = [
        'placement',
        'category_id',
        'coupon_id',
        'title',
        'alt_text',
        'tab_label',
        'badge_text',
        'subtitle',
        'image_url',
        'mobile_image_url',
        'link_url',
        'open_in_new_tab',
        'cta_text',
        'sort_order',
        'show_overlay',
        'theme_preset',
        'bg_color',
        'text_color',
        'is_active',
        'starts_at',
        'expires_at',
        'display_delay_seconds',
        'popup_frequency',
        'popup_scope',
        'impressions_count',
        'clicks_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'coupon_id' => 'integer',
            'open_in_new_tab' => 'boolean',
            'sort_order' => 'integer',
            'show_overlay' => 'boolean',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'display_delay_seconds' => 'integer',
            'impressions_count' => 'integer',
            'clicks_count' => 'integer',
        ];
    }

    /**
     * Tự động xóa cache banner trang chủ khi có thay đổi dữ liệu.
     */
    protected static function booted(): void
    {
        $clearCache = static function (): void {
            app(BannerService::class)->clearCache();
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    /**
     * Danh mục áp dụng cho banner ngành hàng.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Mã giảm giá đính kèm trên banner.
     *
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Scope lọc các banner đang kích hoạt và nằm trong lịch chạy hiệu lực.
     */
    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
            })
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * Scope lọc banner theo vị trí hiển thị.
     */
    public function scopePlacement(Builder $query, string $placement): Builder
    {
        return $query->where('placement', $placement);
    }

    /**
     * Scope lọc banner theo trạng thái lịch chạy thực tế.
     */
    public function scopeScheduleState(Builder $query, string $state): Builder
    {
        $now = now();

        return match ($state) {
            'live' => $query->where('is_active', true)
                ->where(function (Builder $q) use ($now): void {
                    $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
                })
                ->where(function (Builder $q) use ($now): void {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
                }),
            'scheduled' => $query->where('is_active', true)
                ->whereNotNull('starts_at')
                ->where('starts_at', '>', $now),
            'expired' => $query->where('is_active', true)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<', $now),
            'inactive' => $query->where('is_active', false),
            default => $query,
        };
    }

    /**
     * Kiểm tra trạng thái lịch chạy của banner tại thời điểm hiện tại.
     */
    public function scheduleState(): string
    {
        if (! $this->is_active) {
            return 'inactive';
        }

        $now = now();
        if ($this->starts_at !== null && $this->starts_at->isAfter($now)) {
            return 'scheduled';
        }

        if ($this->expires_at !== null && $this->expires_at->isBefore($now)) {
            return 'expired';
        }

        return 'live';
    }

    /**
     * Tính tỷ lệ nhấp chuột (CTR %) trên tổng lượt hiển thị.
     */
    public function ctrPercent(): float
    {
        $impressions = (int) ($this->impressions_count ?? 0);
        if ($impressions <= 0) {
            return 0.0;
        }

        return round(((int) ($this->clicks_count ?? 0) / $impressions) * 100, 2);
    }

    /**
     * Tách nhãn tab slider theo dấu "•" hoặc "|" thành 2 dòng chuẩn CellphoneS.
     *
     * @return array{primary: string, secondary: ?string}
     */
    public function splitTabLabel(): array
    {
        $raw = trim((string) ($this->tab_label ?: ''));
        if ($raw === '') {
            return [
                'primary' => Str::limit((string) $this->title, 34),
                'secondary' => $this->badge_text ? (string) $this->badge_text : null,
            ];
        }

        $parts = preg_split('/\s*[•|]\s*/u', $raw, 2);
        $primary = trim((string) ($parts[0] ?? $raw));
        $secondary = isset($parts[1]) && trim((string) $parts[1]) !== '' ? trim((string) $parts[1]) : null;

        return [
            'primary' => $primary,
            'secondary' => $secondary,
        ];
    }

    /**
     * Class màu cho badge theo theme_preset của banner.
     */
    public function themeBadgeClass(): string
    {
        return match ($this->theme_preset) {
            'crimson' => 'bg-rose-600 text-white',
            'ocean' => 'bg-blue-600 text-white',
            'amber' => 'bg-amber-400 text-slate-950',
            'violet' => 'bg-violet-600 text-white',
            'dark' => 'bg-slate-900 text-white border border-white/20',
            default => 'bg-rose-600 text-white',
        };
    }

    /**
     * Class màu cho nút bấm CTA theo theme_preset của banner.
     */
    public function themeCtaClass(): string
    {
        return match ($this->theme_preset) {
            'crimson' => 'bg-rose-600 hover:bg-rose-500 text-white shadow-rose-600/25',
            'ocean' => 'bg-blue-600 hover:bg-blue-500 text-white shadow-blue-600/25',
            'amber' => 'bg-amber-400 hover:bg-amber-300 text-slate-950 shadow-amber-400/25',
            'violet' => 'bg-violet-600 hover:bg-violet-500 text-white shadow-violet-600/25',
            'dark' => 'bg-white hover:bg-slate-100 text-slate-900 shadow-black/20',
            default => 'bg-blue-600 hover:bg-blue-500 text-white shadow-blue-600/25',
        };
    }
}
