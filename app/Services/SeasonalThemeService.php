<?php

namespace App\Services;

use App\Models\MarketingCampaign;
use App\Models\StoreSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SeasonalThemeService
{
    public const MODE_AUTO = 'auto';

    public const THEME_DEFAULT = 'default';

    public const THEME_NOEL = 'noel';

    public const THEME_TET = 'tet';

    public const THEME_BACK_TO_SCHOOL = 'back_to_school';

    public const INTENSITY_LOW = 'low';

    public const INTENSITY_MEDIUM = 'medium';

    public const DEFAULT_NOEL_STARTS_AT = '2026-12-01 00:00:00';

    public const DEFAULT_NOEL_EXPIRES_AT = '2026-12-31 23:59:59';

    public const DEFAULT_TET_STARTS_AT = '2027-01-25 00:00:00';

    public const DEFAULT_TET_EXPIRES_AT = '2027-02-15 23:59:59';

    public const DEFAULT_NOEL_GREETING = 'Giáng sinh an lành — Chọn công nghệ chuẩn gu tại D&D.';

    public const DEFAULT_TET_GREETING = 'Chúc Mừng Năm Mới — Khai xuân công nghệ rộn ràng cùng D&D.';

    public const DEFAULT_BTS_GREETING = 'Mùa Tựu Trường — Trang bị laptop & phụ kiện chuẩn học tập tại D&D.';

    /**
     * @var array<string, string>
     */
    public const MODES = [
        self::MODE_AUTO => 'Tự động theo lịch',
        self::THEME_DEFAULT => 'Mặc định',
        self::THEME_NOEL => 'Noel (Tuyết rơi nhẹ)',
        self::THEME_TET => 'Tết (Hoa mai rơi)',
        self::THEME_BACK_TO_SCHOOL => 'Back to School',
    ];

    /**
     * @var array<string, string>
     */
    public const THEMES = [
        self::THEME_DEFAULT => 'Mặc định',
        self::THEME_NOEL => 'Noel — Tuyết rơi',
        self::THEME_TET => 'Tết — Hoa mai rơi',
        self::THEME_BACK_TO_SCHOOL => 'Back to School',
    ];

    /**
     * @var array<string, string>
     */
    public const INTENSITIES = [
        self::INTENSITY_LOW => 'Nhẹ (~12 hạt rơi)',
        self::INTENSITY_MEDIUM => 'Vừa (~24 hạt rơi)',
    ];

    /**
     * Đọc cấu hình thô từ store_settings (cache thuần mảng ở StoreSetting::allKeyed, không cache trạng thái theo thời gian).
     *
     * @return array{
     *     mode: string,
     *     effects_enabled: bool,
     *     user_toggle_enabled: bool,
     *     intensity: string,
     *     noel_starts_at: string,
     *     noel_expires_at: string,
     *     tet_starts_at: string,
     *     tet_expires_at: string,
     *     noel_greeting: string,
     *     tet_greeting: string,
     *     bts_greeting: string
     * }
     */
    public function rawConfiguration(): array
    {
        $rawMode = (string) StoreSetting::getValue('seasonal_theme_mode', self::MODE_AUTO);
        $mode = array_key_exists($rawMode, self::MODES) ? $rawMode : self::MODE_AUTO;

        $rawIntensity = (string) StoreSetting::getValue('seasonal_effect_intensity', self::INTENSITY_MEDIUM);
        $intensity = array_key_exists($rawIntensity, self::INTENSITIES) ? $rawIntensity : self::INTENSITY_MEDIUM;

        $effectsRaw = (string) StoreSetting::getValue('seasonal_effects_enabled', '1');
        $userToggleRaw = (string) StoreSetting::getValue('seasonal_user_toggle_enabled', '1');

        return [
            'mode' => $mode,
            'effects_enabled' => $effectsRaw !== '0' && strtolower($effectsRaw) !== 'false',
            'user_toggle_enabled' => $userToggleRaw !== '0' && strtolower($userToggleRaw) !== 'false',
            'intensity' => $intensity,
            'noel_starts_at' => (string) StoreSetting::getValue('seasonal_noel_starts_at', self::DEFAULT_NOEL_STARTS_AT),
            'noel_expires_at' => (string) StoreSetting::getValue('seasonal_noel_expires_at', self::DEFAULT_NOEL_EXPIRES_AT),
            'tet_starts_at' => (string) StoreSetting::getValue('seasonal_tet_starts_at', self::DEFAULT_TET_STARTS_AT),
            'tet_expires_at' => (string) StoreSetting::getValue('seasonal_tet_expires_at', self::DEFAULT_TET_EXPIRES_AT),
            'noel_greeting' => trim((string) StoreSetting::getValue('seasonal_noel_greeting', self::DEFAULT_NOEL_GREETING)) ?: self::DEFAULT_NOEL_GREETING,
            'tet_greeting' => trim((string) StoreSetting::getValue('seasonal_tet_greeting', self::DEFAULT_TET_GREETING)) ?: self::DEFAULT_TET_GREETING,
            'bts_greeting' => trim((string) StoreSetting::getValue('seasonal_bts_greeting', self::DEFAULT_BTS_GREETING)) ?: self::DEFAULT_BTS_GREETING,
        ];
    }

    /**
     * Xác định giao diện theo mùa hiện hành tại thời điểm $at (múi giờ Asia/Ho_Chi_Minh).
     *
     * @return array{
     *     key: string,
     *     label: string,
     *     mode: string,
     *     mode_label: string,
     *     greeting: string,
     *     banner_badge: string,
     *     effects_enabled: bool,
     *     user_toggle_enabled: bool,
     *     intensity: string,
     *     particle_count: int,
     *     has_ornaments: bool,
     *     has_falling_effects: bool
     * }
     */
    public function resolve(?Carbon $at = null): array
    {
        $tz = (string) config('app.timezone', 'Asia/Ho_Chi_Minh');
        $now = ($at ?? now())->copy()->timezone($tz);
        $config = $this->rawConfiguration();
        $mode = $config['mode'];

        if ($mode !== self::MODE_AUTO && array_key_exists($mode, self::THEMES)) {
            $key = $mode;
        } elseif ($this->isWithinWindow($now, $config['noel_starts_at'], $config['noel_expires_at'], $tz)) {
            $key = self::THEME_NOEL;
        } elseif ($this->isWithinWindow($now, $config['tet_starts_at'], $config['tet_expires_at'], $tz)) {
            $key = self::THEME_TET;
        } elseif ($this->isBackToSchoolActive($now)) {
            $key = self::THEME_BACK_TO_SCHOOL;
        } else {
            $key = self::THEME_DEFAULT;
        }

        $greeting = match ($key) {
            self::THEME_NOEL => $config['noel_greeting'],
            self::THEME_TET => $config['tet_greeting'],
            self::THEME_BACK_TO_SCHOOL => $config['bts_greeting'],
            default => '',
        };

        $bannerBadge = match ($key) {
            self::THEME_NOEL => 'NOEL',
            self::THEME_TET => 'TẾT',
            self::THEME_BACK_TO_SCHOOL => 'BACK TO SCHOOL',
            default => '',
        };

        $hasOrnaments = $key !== self::THEME_DEFAULT;
        $supportsFalling = in_array($key, [self::THEME_NOEL, self::THEME_TET], true);
        $hasFallingEffects = $supportsFalling && $config['effects_enabled'];
        $particleCount = $hasFallingEffects
            ? ($config['intensity'] === self::INTENSITY_LOW ? 12 : 24)
            : 0;

        return [
            'key' => $key,
            'label' => self::THEMES[$key] ?? self::THEMES[self::THEME_DEFAULT],
            'mode' => $mode,
            'mode_label' => self::MODES[$mode] ?? self::MODES[self::MODE_AUTO],
            'greeting' => $greeting,
            'banner_badge' => $bannerBadge,
            'effects_enabled' => $config['effects_enabled'],
            'user_toggle_enabled' => $config['user_toggle_enabled'],
            'intensity' => $config['intensity'],
            'particle_count' => $particleCount,
            'has_ornaments' => $hasOrnaments,
            'has_falling_effects' => $hasFallingEffects,
        ];
    }

    /**
     * Dữ liệu phục vụ trang cấu hình Admin & khung xem trước trực quan.
     *
     * @return array{
     *     config: array<string, mixed>,
     *     resolved: array<string, mixed>,
     *     modes: array<string, string>,
     *     intensities: array<string, string>,
     *     form_dates: array{
     *         noel_starts_at: string,
     *         noel_expires_at: string,
     *         tet_starts_at: string,
     *         tet_expires_at: string
     *     },
     *     back_to_school_summary: string
     * }
     */
    public function adminData(?Carbon $at = null): array
    {
        $tz = (string) config('app.timezone', 'Asia/Ho_Chi_Minh');
        $now = ($at ?? now())->copy()->timezone($tz);
        $config = $this->rawConfiguration();

        return [
            'config' => $config,
            'resolved' => $this->resolve($now),
            'modes' => self::MODES,
            'intensities' => self::INTENSITIES,
            'form_dates' => [
                'noel_starts_at' => $this->toDatetimeLocalValue($config['noel_starts_at'], $tz),
                'noel_expires_at' => $this->toDatetimeLocalValue($config['noel_expires_at'], $tz),
                'tet_starts_at' => $this->toDatetimeLocalValue($config['tet_starts_at'], $tz),
                'tet_expires_at' => $this->toDatetimeLocalValue($config['tet_expires_at'], $tz),
            ],
            'back_to_school_summary' => $this->backToSchoolStatusSummary($now),
        ];
    }

    /**
     * Xóa cache cấu hình trong store_settings.
     */
    public function clearCache(): void
    {
        StoreSetting::clearCache();
    }

    protected function isWithinWindow(Carbon $at, string $startsAtRaw, string $expiresAtRaw, string $tz): bool
    {
        $startsAt = $this->parseDate($startsAtRaw, $tz);
        $expiresAt = $this->parseDate($expiresAtRaw, $tz);

        if ($startsAt === null && $expiresAt === null) {
            return false;
        }

        if ($startsAt !== null && $at->lt($startsAt)) {
            return false;
        }

        if ($expiresAt !== null && $at->gt($expiresAt)) {
            return false;
        }

        return true;
    }

    protected function isBackToSchoolActive(Carbon $at): bool
    {
        if (! Schema::hasTable('marketing_campaigns')) {
            return false;
        }

        $campaigns = MarketingCampaign::query()
            ->where(static function ($query): void {
                $query->where('slug', 'back-to-school')
                    ->orWhere('campaign_type', MarketingCampaign::TYPE_BACK_TO_SCHOOL);
            })
            ->get();

        foreach ($campaigns as $campaign) {
            if ($campaign->shouldBeActiveAt($at)) {
                return true;
            }
        }

        return false;
    }

    protected function backToSchoolStatusSummary(Carbon $at): string
    {
        if (! Schema::hasTable('marketing_campaigns')) {
            return 'Chưa có bảng chiến dịch tiếp thị.';
        }

        $campaign = MarketingCampaign::query()
            ->where(static function ($query): void {
                $query->where('slug', 'back-to-school')
                    ->orWhere('campaign_type', MarketingCampaign::TYPE_BACK_TO_SCHOOL);
            })
            ->orderBy('id')
            ->first();

        if (! $campaign instanceof MarketingCampaign) {
            return 'Chưa có chiến dịch Back to School trong Quản lý Chiến dịch.';
        }

        return sprintf(
            'Đồng bộ theo chiến dịch "%s": %s.',
            $campaign->name,
            $campaign->scheduleStatusLabel($at)
        );
    }

    protected function parseDate(string $value, string $tz): ?Carbon
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        try {
            return Carbon::parse($trimmed, $tz)->timezone($tz);
        } catch (Throwable) {
            return null;
        }
    }

    protected function toDatetimeLocalValue(string $value, string $tz): string
    {
        $parsed = $this->parseDate($value, $tz);

        return $parsed !== null ? $parsed->format('Y-m-d\TH:i') : '';
    }
}
