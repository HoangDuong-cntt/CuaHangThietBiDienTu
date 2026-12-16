<?php

namespace App\Services;

use App\Models\StoreSetting;
use App\Models\TradeInRequest;
use Illuminate\Support\Str;

class TradeInSettings
{
    public const RULES_SETTING_KEY = 'trade_in_pricing_rules';

    public const PROFILES_SETTING_KEY = 'trade_in_condition_profiles';

    public const CATEGORY_MAP_SETTING_KEY = 'trade_in_category_profile_map';

    /**
     * @var list<string>
     */
    public const QUESTION_FIELDS = ['power', 'screen', 'body', 'accessories'];

    /**
     * Quy tắc định giá chung mặc định (fallback khi chưa cấu hình trong Admin).
     *
     * @return array{
     *     min_ratio: float,
     *     max_ratio: float,
     *     rounding_step: int,
     *     min_device_price: int,
     *     grade_thresholds: array{grade_1: float, grade_2: float, grade_3: float},
     *     grade_labels: array{grade_1: string, grade_2: string, grade_3: string, grade_4: string},
     *     default_sync_trade_in_percent: int,
     *     default_bonus_percent: int,
     *     default_max_bonus_amount: int,
     *     appointment_slots: array<string, string>
     * }
     */
    public function defaultPricingRules(): array
    {
        return [
            'min_ratio' => 0.15,
            'max_ratio' => 1.0,
            'rounding_step' => 50000,
            'min_device_price' => 50000,
            'grade_thresholds' => [
                'grade_1' => 0.95,
                'grade_2' => 0.80,
                'grade_3' => 0.55,
            ],
            'grade_labels' => TradeInRequest::GRADE_LABELS,
            'default_sync_trade_in_percent' => 65,
            'default_bonus_percent' => 10,
            'default_max_bonus_amount' => 3000000,
            'appointment_slots' => TradeInRequest::APPOINTMENT_SLOTS,
        ];
    }

    /**
     * 4 bộ tiêu chuẩn tình trạng mặc định theo từng nhóm thiết bị.
     *
     * @return array<string, array{
     *     label: string,
     *     is_default?: bool,
     *     lock_label: string,
     *     lock_rejection: string,
     *     rules_override: array{min_ratio: ?float, max_ratio: ?float, rounding_step: ?int, min_device_price: ?int},
     *     questions: array<string, array{
     *         title: string,
     *         default: string,
     *         options: array<string, array{label: string, adjustment: float}>
     *     }>
     * }>
     */
    public function defaultConditionProfiles(): array
    {
        $emptyOverride = [
            'min_ratio' => null,
            'max_ratio' => null,
            'rounding_step' => null,
            'min_device_price' => null,
        ];

        return [
            TradeInPricingService::PROFILE_PHONE => [
                'label' => 'Tiêu chuẩn Điện thoại',
                'is_default' => true,
                'lock_label' => 'Tôi xác nhận máy không dính khóa tài khoản (iCloud / Google / Samsung / MDM) và không phải máy lock câu sim ghép.',
                'lock_rejection' => 'Điện thoại dính khóa bảo mật (iCloud / Google / Samsung / MDM) hoặc máy lock câu sim ghép hiện không đủ điều kiện thu mua.',
                'rules_override' => $emptyOverride,
                'questions' => [
                    'power' => [
                        'title' => '1. Hoạt động & Sinh trắc học',
                        'default' => 'perfect',
                        'options' => [
                            'perfect' => ['label' => 'Hoạt động hoàn hảo, FaceID/vân tay nhạy, pin ≥ 80%', 'adjustment' => 0.0],
                            'minor_issue' => ['label' => 'Lỗi nhẹ (pin < 80%, loa/mic, camera hoặc mất FaceID/vân tay)', 'adjustment' => -0.15],
                            'non_working' => ['label' => 'Lỗi nặng / Không lên nguồn', 'adjustment' => -0.50],
                        ],
                    ],
                    'screen' => [
                        'title' => '2. Màn hình cảm ứng',
                        'default' => 'perfect',
                        'options' => [
                            'perfect' => ['label' => 'Đẹp nguyên bản, không trầy xước', 'adjustment' => 0.0],
                            'light_scratch' => ['label' => 'Trầy xước nhẹ', 'adjustment' => -0.08],
                            'burn_or_line' => ['label' => 'Ám ố, lưu ảnh hoặc sọc nhẹ', 'adjustment' => -0.25],
                            'cracked' => ['label' => 'Vỡ kính hoặc chảy mực', 'adjustment' => -0.40],
                        ],
                    ],
                    'body' => [
                        'title' => '3. Khung viền & Mặt lưng kính',
                        'default' => 'perfect',
                        'options' => [
                            'perfect' => ['label' => 'Đẹp 98–99%, không cấn móp', 'adjustment' => 0.0],
                            'light_wear' => ['label' => 'Xước dăm nhẹ ở viền/lưng', 'adjustment' => -0.05],
                            'dented' => ['label' => 'Cấn móp hoặc nứt kính lưng', 'adjustment' => -0.12],
                        ],
                    ],
                    'accessories' => [
                        'title' => '4. Phụ kiện đi kèm',
                        'default' => 'device_only',
                        'options' => [
                            'device_only' => ['label' => 'Chỉ có thân máy', 'adjustment' => 0.0],
                            'full_box' => ['label' => 'Đủ hộp + cáp sạc zin', 'adjustment' => 0.03],
                        ],
                    ],
                ],
            ],
            TradeInPricingService::PROFILE_LAPTOP => [
                'label' => 'Tiêu chuẩn Laptop',
                'is_default' => true,
                'lock_label' => 'Tôi xác nhận máy không dính khóa iCloud / Find My Mac, không khóa BIOS Password và không dính quản lý MDM công ty.',
                'lock_rejection' => 'Laptop dính khóa iCloud / Find My Mac, BIOS Password hoặc MDM công ty hiện không đủ điều kiện thu mua.',
                'rules_override' => $emptyOverride,
                'questions' => [
                    'power' => [
                        'title' => '1. Mainboard, Bàn phím, Trackpad & Pin',
                        'default' => 'perfect',
                        'options' => [
                            'perfect' => ['label' => 'Hoạt động ổn định, phím/trackpad/cổng kết nối chuẩn, pin ≥ 75%', 'adjustment' => 0.0],
                            'minor_issue' => ['label' => 'Lỗi nhẹ (liệt phím, trackpad, loa rè, cổng USB-C hoặc pin chai < 75%)', 'adjustment' => -0.15],
                            'non_working' => ['label' => 'Lỗi mainboard / Không lên nguồn', 'adjustment' => -0.50],
                        ],
                    ],
                    'screen' => [
                        'title' => '2. Màn hình hiển thị',
                        'default' => 'perfect',
                        'options' => [
                            'perfect' => ['label' => 'Sắc nét, không điểm chết, không bong chống chói', 'adjustment' => 0.0],
                            'light_scratch' => ['label' => 'Trầy nhẹ lớp chống chói / hằn bàn phím nhẹ', 'adjustment' => -0.07],
                            'burn_or_line' => ['label' => 'Có đốm sáng, hở sáng nặng hoặc ám màu', 'adjustment' => -0.22],
                            'cracked' => ['label' => 'Nứt vỡ màn hình hoặc sọc hiển thị', 'adjustment' => -0.40],
                        ],
                    ],
                    'body' => [
                        'title' => '3. Vỏ máy & Bản lề',
                        'default' => 'perfect',
                        'options' => [
                            'perfect' => ['label' => 'Đẹp 98–99%, bản lề chắc chắn', 'adjustment' => 0.0],
                            'light_wear' => ['label' => 'Xước nhẹ mặt A/D, bản lề tốt', 'adjustment' => -0.05],
                            'dented' => ['label' => 'Cấn móp góc hoặc bản lề lỏng/gãy', 'adjustment' => -0.14],
                        ],
                    ],
                    'accessories' => [
                        'title' => '4. Sạc zin & Hộp phụ kiện',
                        'default' => 'with_charger',
                        'options' => [
                            'with_charger' => ['label' => 'Máy + Sạc zin theo máy', 'adjustment' => 0.0],
                            'device_only' => ['label' => 'Chỉ có thân máy (thiếu sạc zin)', 'adjustment' => -0.05],
                            'full_box' => ['label' => 'Đầy đủ hộp + sạc zin', 'adjustment' => 0.03],
                        ],
                    ],
                ],
            ],
            TradeInPricingService::PROFILE_TABLET => [
                'label' => 'Tiêu chuẩn Máy tính bảng',
                'is_default' => true,
                'lock_label' => 'Tôi xác nhận máy không dính khóa iCloud / Google / MDM.',
                'lock_rejection' => 'Máy tính bảng dính khóa bảo mật (iCloud / Google / MDM) hiện không đủ điều kiện thu mua.',
                'rules_override' => $emptyOverride,
                'questions' => [
                    'power' => [
                        'title' => '1. Hoạt động, Pin & Hỗ trợ bút cảm ứng',
                        'default' => 'perfect',
                        'options' => [
                            'perfect' => ['label' => 'Hoạt động hoàn hảo, pin tốt, cảm ứng & bút nhạy', 'adjustment' => 0.0],
                            'minor_issue' => ['label' => 'Lỗi nhẹ (pin chai, loa/nút bấm, không nhận bút/phím rời)', 'adjustment' => -0.15],
                            'non_working' => ['label' => 'Lỗi nặng / Không lên nguồn', 'adjustment' => -0.50],
                        ],
                    ],
                    'screen' => [
                        'title' => '2. Màn hình cảm ứng',
                        'default' => 'perfect',
                        'options' => [
                            'perfect' => ['label' => 'Đẹp nguyên bản, không trầy', 'adjustment' => 0.0],
                            'light_scratch' => ['label' => 'Trầy xước nhẹ', 'adjustment' => -0.08],
                            'burn_or_line' => ['label' => 'Phản quang, ám vàng hoặc sọc nhẹ', 'adjustment' => -0.25],
                            'cracked' => ['label' => 'Vỡ kính hoặc chảy mực', 'adjustment' => -0.40],
                        ],
                    ],
                    'body' => [
                        'title' => '3. Khung vỏ & Độ phẳng',
                        'default' => 'perfect',
                        'options' => [
                            'perfect' => ['label' => 'Phẳng đẹp 98–99%, không cấn góc', 'adjustment' => 0.0],
                            'light_wear' => ['label' => 'Xước nhẹ mặt lưng/viền', 'adjustment' => -0.05],
                            'dented' => ['label' => 'Cấn góc nặng hoặc hơi cong khung', 'adjustment' => -0.14],
                        ],
                    ],
                    'accessories' => [
                        'title' => '4. Phụ kiện đi kèm',
                        'default' => 'device_only',
                        'options' => [
                            'device_only' => ['label' => 'Chỉ có thân máy', 'adjustment' => 0.0],
                            'full_box' => ['label' => 'Đủ hộp + sạc cáp zin', 'adjustment' => 0.03],
                        ],
                    ],
                ],
            ],
            TradeInPricingService::PROFILE_ACCESSORY => [
                'label' => 'Tiêu chuẩn Âm thanh & Phụ kiện',
                'is_default' => true,
                'lock_label' => 'Tôi xác nhận thiết bị đã gỡ liên kết tài khoản (Find My / Activation Lock).',
                'lock_rejection' => 'Thiết bị còn liên kết tài khoản bảo mật (Find My / Activation Lock) hiện không đủ điều kiện thu mua.',
                'rules_override' => $emptyOverride,
                'questions' => [
                    'power' => [
                        'title' => '1. Hoạt động, Kết nối & Pin',
                        'default' => 'perfect',
                        'options' => [
                            'perfect' => ['label' => 'Hoạt động hoàn hảo, kết nối ổn định, pin tốt', 'adjustment' => 0.0],
                            'minor_issue' => ['label' => 'Lỗi nhẹ (pin yếu, mic/loa hơi rè, lỗi cảm biến)', 'adjustment' => -0.18],
                            'non_working' => ['label' => 'Hỏng nặng / Không kết nối hoặc không lên nguồn', 'adjustment' => -0.50],
                        ],
                    ],
                    'screen' => [
                        'title' => '2. Mặt kính / Chất lượng âm thanh',
                        'default' => 'perfect',
                        'options' => [
                            'perfect' => ['label' => 'Nguyên bản, không lỗi', 'adjustment' => 0.0],
                            'light_scratch' => ['label' => 'Trầy nhẹ mặt kính / màng loa hơi cũ', 'adjustment' => -0.08],
                            'cracked' => ['label' => 'Nứt vỡ mặt kính / rè loa rõ', 'adjustment' => -0.30],
                        ],
                    ],
                    'body' => [
                        'title' => '3. Ngoại hình / Hộp sạc',
                        'default' => 'perfect',
                        'options' => [
                            'perfect' => ['label' => 'Đẹp 98–99%, không cấn móp', 'adjustment' => 0.0],
                            'light_wear' => ['label' => 'Trầy xước nhẹ', 'adjustment' => -0.06],
                            'dented' => ['label' => 'Trầy sâu, cấn móp hoặc nứt vỏ', 'adjustment' => -0.15],
                        ],
                    ],
                    'accessories' => [
                        'title' => '4. Hộp & Phụ kiện kèm theo',
                        'default' => 'full_box',
                        'options' => [
                            'full_box' => ['label' => 'Đủ hộp + cáp/dây sạc zin', 'adjustment' => 0.0],
                            'device_only' => ['label' => 'Thiếu hộp hoặc thiếu phụ kiện', 'adjustment' => -0.05],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Lấy bộ quy tắc định giá chung hiện tại (merge cấu hình đã lưu với mặc định).
     *
     * @return array{
     *     min_ratio: float,
     *     max_ratio: float,
     *     rounding_step: int,
     *     min_device_price: int,
     *     grade_thresholds: array{grade_1: float, grade_2: float, grade_3: float},
     *     grade_labels: array{grade_1: string, grade_2: string, grade_3: string, grade_4: string},
     *     default_sync_trade_in_percent: int,
     *     default_bonus_percent: int,
     *     default_max_bonus_amount: int,
     *     appointment_slots: array<string, string>
     * }
     */
    public function pricingRules(): array
    {
        $defaults = $this->defaultPricingRules();
        $raw = StoreSetting::getValue(self::RULES_SETTING_KEY);

        if (! is_string($raw) || $raw === '') {
            return $defaults;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        $minRatio = isset($decoded['min_ratio']) ? max(0.01, min(0.95, (float) $decoded['min_ratio'])) : $defaults['min_ratio'];
        $maxRatio = isset($decoded['max_ratio']) ? max($minRatio, min(1.5, (float) $decoded['max_ratio'])) : $defaults['max_ratio'];
        $roundingStep = isset($decoded['rounding_step']) ? max(0, (int) $decoded['rounding_step']) : $defaults['rounding_step'];
        $minDevicePrice = isset($decoded['min_device_price']) ? max(0, (int) $decoded['min_device_price']) : $defaults['min_device_price'];

        $customThresholds = is_array($decoded['grade_thresholds'] ?? null) ? $decoded['grade_thresholds'] : [];
        $grade1 = isset($customThresholds['grade_1']) ? max(0.1, min(1.5, (float) $customThresholds['grade_1'])) : $defaults['grade_thresholds']['grade_1'];
        $grade2 = isset($customThresholds['grade_2']) ? max(0.05, min($grade1, (float) $customThresholds['grade_2'])) : $defaults['grade_thresholds']['grade_2'];
        $grade3 = isset($customThresholds['grade_3']) ? max(0.01, min($grade2, (float) $customThresholds['grade_3'])) : $defaults['grade_thresholds']['grade_3'];

        $customLabels = is_array($decoded['grade_labels'] ?? null) ? $decoded['grade_labels'] : [];
        $gradeLabels = [];
        foreach ($defaults['grade_labels'] as $gradeKey => $defaultLabel) {
            $val = isset($customLabels[$gradeKey]) && is_string($customLabels[$gradeKey]) && trim($customLabels[$gradeKey]) !== ''
                ? trim($customLabels[$gradeKey])
                : $defaultLabel;
            $gradeLabels[$gradeKey] = $val;
        }

        $slots = $defaults['appointment_slots'];
        if (is_array($decoded['appointment_slots'] ?? null) && $decoded['appointment_slots'] !== []) {
            $parsedSlots = [];
            foreach ($decoded['appointment_slots'] as $slotKey => $slotLabel) {
                $k = trim((string) $slotKey);
                $v = trim((string) $slotLabel);
                if ($k !== '' && $v !== '') {
                    $parsedSlots[$k] = $v;
                }
            }
            if ($parsedSlots !== []) {
                $slots = $parsedSlots;
            }
        }

        return [
            'min_ratio' => round($minRatio, 4),
            'max_ratio' => round($maxRatio, 4),
            'rounding_step' => $roundingStep,
            'min_device_price' => $minDevicePrice,
            'grade_thresholds' => [
                'grade_1' => round($grade1, 4),
                'grade_2' => round($grade2, 4),
                'grade_3' => round($grade3, 4),
            ],
            'grade_labels' => $gradeLabels,
            'default_sync_trade_in_percent' => isset($decoded['default_sync_trade_in_percent'])
                ? max(10, min(95, (int) $decoded['default_sync_trade_in_percent']))
                : $defaults['default_sync_trade_in_percent'],
            'default_bonus_percent' => isset($decoded['default_bonus_percent'])
                ? max(0, min(50, (int) $decoded['default_bonus_percent']))
                : $defaults['default_bonus_percent'],
            'default_max_bonus_amount' => isset($decoded['default_max_bonus_amount'])
                ? max(0, (int) $decoded['default_max_bonus_amount'])
                : $defaults['default_max_bonus_amount'],
            'appointment_slots' => $slots,
        ];
    }

    /**
     * Lấy toàn bộ bộ tiêu chuẩn tình trạng (4 bộ mặc định + mọi bộ custom do Admin tạo).
     *
     * @return array<string, array{
     *     label: string,
     *     is_default: bool,
     *     lock_label: string,
     *     lock_rejection: string,
     *     rules_override: array{min_ratio: ?float, max_ratio: ?float, rounding_step: ?int, min_device_price: ?int},
     *     questions: array<string, array{
     *         title: string,
     *         default: string,
     *         options: array<string, array{label: string, adjustment: float}>
     *     }>
     * }>
     */
    public function conditionProfiles(): array
    {
        $defaults = $this->defaultConditionProfiles();
        $raw = StoreSetting::getValue(self::PROFILES_SETTING_KEY);

        if (! is_string($raw) || $raw === '') {
            return $defaults;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        $merged = [];

        // 1. Merge 4 bộ mặc định trước
        foreach ($defaults as $profileKey => $defaultProfile) {
            $customProfile = is_array($decoded[$profileKey] ?? null) ? $decoded[$profileKey] : [];
            $merged[$profileKey] = $this->normalizeProfile($customProfile, $defaultProfile, true);
        }

        // 2. Nạp thêm các bộ tiêu chuẩn custom do Admin tạo (vd: smartwatch, monitor, camera...)
        foreach ($decoded as $profileKey => $customProfile) {
            $sanitizedKey = Str::slug((string) $profileKey, '_');
            if ($sanitizedKey === '' || isset($merged[$sanitizedKey]) || ! is_array($customProfile)) {
                continue;
            }

            $template = $defaults[TradeInPricingService::PROFILE_ACCESSORY];
            $merged[$sanitizedKey] = $this->normalizeProfile($customProfile, $template, false);
        }

        return $merged;
    }

    /**
     * Quy tắc tính giá hiệu lực cho một loại thiết bị (ưu tiên override riêng của loại, fallback sang quy tắc chung).
     *
     * @return array{min_ratio: float, max_ratio: float, rounding_step: int, min_device_price: int}
     */
    public function effectiveRulesForProfile(string $profileKey): array
    {
        $global = $this->pricingRules();
        $profiles = $this->conditionProfiles();
        $override = $profiles[$profileKey]['rules_override'] ?? [];

        $minRatio = isset($override['min_ratio']) && $override['min_ratio'] !== null
            ? max(0.01, min(0.95, (float) $override['min_ratio']))
            : $global['min_ratio'];
        $maxRatio = isset($override['max_ratio']) && $override['max_ratio'] !== null
            ? max($minRatio, min(1.5, (float) $override['max_ratio']))
            : $global['max_ratio'];
        $roundingStep = isset($override['rounding_step']) && $override['rounding_step'] !== null
            ? max(0, (int) $override['rounding_step'])
            : $global['rounding_step'];
        $minDevicePrice = isset($override['min_device_price']) && $override['min_device_price'] !== null
            ? max(0, (int) $override['min_device_price'])
            : $global['min_device_price'];

        return [
            'min_ratio' => round($minRatio, 4),
            'max_ratio' => round($maxRatio, 4),
            'rounding_step' => $roundingStep,
            'min_device_price' => $minDevicePrice,
        ];
    }

    /**
     * Bảng ánh xạ [category_id => profile_key] do Admin cấu hình.
     *
     * @return array<int, string>
     */
    public function categoryProfileMap(): array
    {
        $raw = StoreSetting::getValue(self::CATEGORY_MAP_SETTING_KEY);
        if (! is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }

        $validProfiles = array_keys($this->conditionProfiles());
        $map = [];
        foreach ($decoded as $catId => $profileKey) {
            $id = (int) $catId;
            $key = trim((string) $profileKey);
            if ($id > 0 && in_array($key, $validProfiles, true)) {
                $map[$id] = $key;
            }
        }

        return $map;
    }

    /**
     * Danh sách toàn bộ option key hợp lệ của từng nhóm câu hỏi (dùng cho validation động).
     *
     * @return array<string, list<string>>
     */
    public function validOptionKeysByQuestion(): array
    {
        $result = [];
        foreach (self::QUESTION_FIELDS as $field) {
            $result[$field] = [];
        }

        foreach ($this->conditionProfiles() as $profile) {
            foreach (self::QUESTION_FIELDS as $field) {
                $opts = $profile['questions'][$field]['options'] ?? [];
                foreach (array_keys($opts) as $optKey) {
                    if (! in_array($optKey, $result[$field], true)) {
                        $result[$field][] = (string) $optKey;
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Danh sách khung giờ hẹn kiểm định hiện tại.
     *
     * @return array<string, string>
     */
    public function appointmentSlots(): array
    {
        return $this->pricingRules()['appointment_slots'];
    }

    /**
     * Làm tròn số tiền theo bước làm tròn cấu hình (rounding_step = 0 hoặc 1 thì giữ nguyên nguyên đồng).
     */
    public function roundAmount(float $amount, ?int $roundingStep = null): float
    {
        $step = $roundingStep ?? $this->pricingRules()['rounding_step'];

        if ($step <= 1) {
            return max(0.0, floor($amount));
        }

        return max(0.0, floor($amount / $step) * $step);
    }

    /**
     * Lưu toàn bộ cấu hình quy tắc, bộ tiêu chuẩn tình trạng và ánh xạ danh mục.
     *
     * @param  array<string, mixed>  $rules
     * @param  array<string, mixed>  $profiles
     * @param  array<int, string>|null  $categoryMap
     */
    public function saveAll(array $rules, array $profiles, ?array $categoryMap = null): void
    {
        $payload = [
            self::RULES_SETTING_KEY => json_encode($rules, JSON_UNESCAPED_UNICODE),
            self::PROFILES_SETTING_KEY => json_encode($profiles, JSON_UNESCAPED_UNICODE),
        ];

        if ($categoryMap !== null) {
            $payload[self::CATEGORY_MAP_SETTING_KEY] = json_encode($categoryMap, JSON_UNESCAPED_UNICODE);
        }

        StoreSetting::setMany($payload);
    }

    /**
     * Khôi phục toàn bộ cấu hình Thu cũ đổi mới về mặc định.
     */
    public function resetToDefaults(): void
    {
        StoreSetting::setMany([
            self::RULES_SETTING_KEY => null,
            self::PROFILES_SETTING_KEY => null,
            self::CATEGORY_MAP_SETTING_KEY => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $customProfile
     * @param  array<string, mixed>  $fallbackTemplate
     * @return array{
     *     label: string,
     *     is_default: bool,
     *     lock_label: string,
     *     lock_rejection: string,
     *     rules_override: array{min_ratio: ?float, max_ratio: ?float, rounding_step: ?int, min_device_price: ?int},
     *     questions: array<string, array{
     *         title: string,
     *         default: string,
     *         options: array<string, array{label: string, adjustment: float}>
     *     }>
     * }
     */
    private function normalizeProfile(array $customProfile, array $fallbackTemplate, bool $isDefault): array
    {
        $customQuestions = is_array($customProfile['questions'] ?? null) ? $customProfile['questions'] : [];
        $questions = [];

        foreach (self::QUESTION_FIELDS as $questionKey) {
            $defaultQuestion = $fallbackTemplate['questions'][$questionKey];
            $customQuestion = is_array($customQuestions[$questionKey] ?? null) ? $customQuestions[$questionKey] : [];
            $customOptions = is_array($customQuestion['options'] ?? null) ? $customQuestion['options'] : [];

            $options = [];
            if ($customOptions !== []) {
                foreach ($customOptions as $optionKey => $customOption) {
                    $cleanKey = Str::slug((string) $optionKey, '_');
                    if ($cleanKey === '' || ! is_array($customOption)) {
                        continue;
                    }
                    $label = isset($customOption['label']) && is_string($customOption['label']) && trim($customOption['label']) !== ''
                        ? trim($customOption['label'])
                        : ($defaultQuestion['options'][$cleanKey]['label'] ?? $cleanKey);
                    $adjustment = array_key_exists('adjustment', $customOption) && is_numeric($customOption['adjustment'])
                        ? max(-1.0, min(0.5, round((float) $customOption['adjustment'], 4)))
                        : (float) ($defaultQuestion['options'][$cleanKey]['adjustment'] ?? 0.0);

                    $options[$cleanKey] = [
                        'label' => $label,
                        'adjustment' => $adjustment,
                    ];
                }
            }

            if ($options === []) {
                $options = $defaultQuestion['options'];
            }

            $optionKeys = array_keys($options);
            $defaultChoice = isset($customQuestion['default']) && is_string($customQuestion['default']) && array_key_exists($customQuestion['default'], $options)
                ? $customQuestion['default']
                : (array_key_exists($defaultQuestion['default'], $options) ? $defaultQuestion['default'] : $optionKeys[0]);

            $questions[$questionKey] = [
                'title' => isset($customQuestion['title']) && is_string($customQuestion['title']) && trim($customQuestion['title']) !== ''
                    ? trim($customQuestion['title'])
                    : $defaultQuestion['title'],
                'default' => $defaultChoice,
                'options' => $options,
            ];
        }

        $rawOverride = is_array($customProfile['rules_override'] ?? null) ? $customProfile['rules_override'] : [];
        $rulesOverride = [
            'min_ratio' => isset($rawOverride['min_ratio']) && $rawOverride['min_ratio'] !== '' && is_numeric($rawOverride['min_ratio'])
                ? round(max(0.01, min(0.95, (float) $rawOverride['min_ratio'])), 4)
                : null,
            'max_ratio' => isset($rawOverride['max_ratio']) && $rawOverride['max_ratio'] !== '' && is_numeric($rawOverride['max_ratio'])
                ? round(max(0.05, min(1.5, (float) $rawOverride['max_ratio'])), 4)
                : null,
            'rounding_step' => isset($rawOverride['rounding_step']) && $rawOverride['rounding_step'] !== '' && is_numeric($rawOverride['rounding_step'])
                ? max(0, (int) $rawOverride['rounding_step'])
                : null,
            'min_device_price' => isset($rawOverride['min_device_price']) && $rawOverride['min_device_price'] !== '' && is_numeric($rawOverride['min_device_price'])
                ? max(0, (int) $rawOverride['min_device_price'])
                : null,
        ];

        return [
            'label' => isset($customProfile['label']) && is_string($customProfile['label']) && trim($customProfile['label']) !== ''
                ? trim($customProfile['label'])
                : (string) $fallbackTemplate['label'],
            'is_default' => $isDefault,
            'lock_label' => isset($customProfile['lock_label']) && is_string($customProfile['lock_label']) && trim($customProfile['lock_label']) !== ''
                ? trim($customProfile['lock_label'])
                : (string) $fallbackTemplate['lock_label'],
            'lock_rejection' => isset($customProfile['lock_rejection']) && is_string($customProfile['lock_rejection']) && trim($customProfile['lock_rejection']) !== ''
                ? trim($customProfile['lock_rejection'])
                : (string) $fallbackTemplate['lock_rejection'],
            'rules_override' => $rulesOverride,
            'questions' => $questions,
        ];
    }
}
