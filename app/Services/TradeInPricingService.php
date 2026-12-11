<?php

namespace App\Services;

use App\Models\TradeInDevice;
use App\Models\TradeInRequest;

class TradeInPricingService
{
    public const PROFILE_PHONE = 'phone';

    public const PROFILE_LAPTOP = 'laptop';

    public const PROFILE_TABLET = 'tablet';

    public const PROFILE_ACCESSORY = 'accessory';

    /**
     * Suy ra bộ tiêu chí thẩm định từ slug danh mục của thiết bị.
     */
    public function resolveProfile(?string $categorySlug): string
    {
        $slug = strtolower(trim((string) $categorySlug));

        if ($slug === '') {
            return self::PROFILE_PHONE;
        }

        if (str_contains($slug, 'laptop')) {
            return self::PROFILE_LAPTOP;
        }

        if (str_contains($slug, 'may-tinh-bang') || str_contains($slug, 'tablet') || str_contains($slug, 'ipad')) {
            return self::PROFILE_TABLET;
        }

        if (str_contains($slug, 'dien-thoai') || str_contains($slug, 'iphone') || str_contains($slug, 'phone')) {
            return self::PROFILE_PHONE;
        }

        return self::PROFILE_ACCESSORY;
    }

    /**
     * Toàn bộ 4 bộ tiêu chuẩn thu cũ riêng theo từng nhóm thiết bị.
     *
     * @return array<string, array{
     *     label: string,
     *     lock_label: string,
     *     lock_rejection: string,
     *     questions: array<string, array{
     *         title: string,
     *         default: string,
     *         options: array<string, array{label: string, adjustment: float}>
     *     }>
     * }>
     */
    public function conditionProfiles(): array
    {
        return [
            self::PROFILE_PHONE => [
                'label' => 'Tiêu chuẩn Điện thoại',
                'lock_label' => 'Tôi xác nhận máy không dính khóa tài khoản (iCloud / Google / Samsung / MDM) và không phải máy lock câu sim ghép.',
                'lock_rejection' => 'Điện thoại dính khóa bảo mật (iCloud / Google / Samsung / MDM) hoặc máy lock câu sim ghép hiện không đủ điều kiện thu mua.',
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
            self::PROFILE_LAPTOP => [
                'label' => 'Tiêu chuẩn Laptop',
                'lock_label' => 'Tôi xác nhận máy không dính khóa iCloud / Find My Mac, không khóa BIOS Password và không dính quản lý MDM công ty.',
                'lock_rejection' => 'Laptop dính khóa iCloud / Find My Mac, BIOS Password hoặc MDM công ty hiện không đủ điều kiện thu mua.',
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
            self::PROFILE_TABLET => [
                'label' => 'Tiêu chuẩn Máy tính bảng',
                'lock_label' => 'Tôi xác nhận máy không dính khóa iCloud / Google / MDM.',
                'lock_rejection' => 'Máy tính bảng dính khóa bảo mật (iCloud / Google / MDM) hiện không đủ điều kiện thu mua.',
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
            self::PROFILE_ACCESSORY => [
                'label' => 'Tiêu chuẩn Âm thanh & Phụ kiện',
                'lock_label' => 'Tôi xác nhận thiết bị đã gỡ liên kết tài khoản (Find My / Activation Lock).',
                'lock_rejection' => 'Thiết bị còn liên kết tài khoản bảo mật (Find My / Activation Lock) hiện không đủ điều kiện thu mua.',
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
     * Trả về danh sách options phẳng theo profile (tương thích ngược).
     *
     * @return array<string, array<string, array{label: string, adjustment: float}>>
     */
    public function conditionOptions(string $profile = self::PROFILE_PHONE): array
    {
        $profiles = $this->conditionProfiles();
        $selected = $profiles[$profile] ?? $profiles[self::PROFILE_PHONE];
        $result = [];

        foreach ($selected['questions'] as $key => $q) {
            $result[$key] = $q['options'];
        }

        return $result;
    }

    /**
     * Tính toán định giá sơ bộ trên server theo đúng bộ tiêu chuẩn của loại thiết bị.
     *
     * @param  array<string, mixed>  $answers
     * @return array{
     *     eligible: bool,
     *     rejection_reason: ?string,
     *     needs_manual_quote: bool,
     *     profile: string,
     *     profile_label: string,
     *     condition_grade: string,
     *     condition_grade_label: string,
     *     condition_ratio: float,
     *     normalized_answers: array{profile: string, power: string, screen: string, body: string, accessories: string, no_lock: bool},
     *     estimated_device_price: float,
     *     estimated_bonus: float,
     *     estimated_total: float,
     *     target_product_price: ?float,
     *     estimated_pay_diff: ?float
     * }
     */
    public function evaluate(
        ?TradeInDevice $device,
        array $answers,
        string $tradeMode = TradeInRequest::MODE_UPGRADE,
        ?float $targetProductPrice = null,
        ?string $requestedProfile = null
    ): array {
        $profiles = $this->conditionProfiles();

        if ($device !== null) {
            $device->loadMissing('category:id,slug');
            $profileKey = $this->resolveProfile($device->category?->slug);
        } elseif ($requestedProfile !== null && array_key_exists($requestedProfile, $profiles)) {
            $profileKey = $requestedProfile;
        } elseif (isset($answers['profile']) && array_key_exists((string) $answers['profile'], $profiles)) {
            $profileKey = (string) $answers['profile'];
        } else {
            $profileKey = self::PROFILE_PHONE;
        }

        $profileData = $profiles[$profileKey];
        $questions = $profileData['questions'];

        $normalized = ['profile' => $profileKey];
        $adjustment = 0.0;

        foreach (['power', 'screen', 'body', 'accessories'] as $field) {
            $q = $questions[$field];
            $rawVal = (string) ($answers[$field] ?? '');
            $chosen = array_key_exists($rawVal, $q['options']) ? $rawVal : $q['default'];
            $normalized[$field] = $chosen;
            $adjustment += $q['options'][$chosen]['adjustment'];
        }

        $noLock = filter_var($answers['no_lock'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $normalized['no_lock'] = $noLock;

        $ratio = max(0.15, min(1.0, round(1.0 + $adjustment, 4)));
        $grade = $this->resolveGrade($ratio);
        $gradeLabel = TradeInRequest::GRADE_LABELS[$grade] ?? $grade;

        if (! $noLock) {
            return [
                'eligible' => false,
                'rejection_reason' => $profileData['lock_rejection'],
                'needs_manual_quote' => false,
                'profile' => $profileKey,
                'profile_label' => $profileData['label'],
                'condition_grade' => 'grade_4',
                'condition_grade_label' => TradeInRequest::GRADE_LABELS['grade_4'],
                'condition_ratio' => 0.0,
                'normalized_answers' => $normalized,
                'estimated_device_price' => 0.0,
                'estimated_bonus' => 0.0,
                'estimated_total' => 0.0,
                'target_product_price' => $targetProductPrice,
                'estimated_pay_diff' => $targetProductPrice,
            ];
        }

        if ($device === null) {
            return [
                'eligible' => true,
                'rejection_reason' => null,
                'needs_manual_quote' => true,
                'profile' => $profileKey,
                'profile_label' => $profileData['label'],
                'condition_grade' => $grade,
                'condition_grade_label' => $gradeLabel,
                'condition_ratio' => $ratio,
                'normalized_answers' => $normalized,
                'estimated_device_price' => 0.0,
                'estimated_bonus' => 0.0,
                'estimated_total' => 0.0,
                'target_product_price' => $targetProductPrice,
                'estimated_pay_diff' => $targetProductPrice,
            ];
        }

        if ($normalized['power'] === 'non_working' && ! $device->accept_non_working) {
            return [
                'eligible' => false,
                'rejection_reason' => "Model {$device->displayLabel()} hiện chưa hỗ trợ thu mua trường hợp không lên nguồn / lỗi nặng.",
                'needs_manual_quote' => false,
                'profile' => $profileKey,
                'profile_label' => $profileData['label'],
                'condition_grade' => 'grade_4',
                'condition_grade_label' => TradeInRequest::GRADE_LABELS['grade_4'],
                'condition_ratio' => 0.0,
                'normalized_answers' => $normalized,
                'estimated_device_price' => 0.0,
                'estimated_bonus' => 0.0,
                'estimated_total' => 0.0,
                'target_product_price' => $targetProductPrice,
                'estimated_pay_diff' => $targetProductPrice,
            ];
        }

        $maxPrice = (float) $device->max_trade_in_price;
        $rawDevicePrice = $maxPrice * $ratio;
        $estimatedDevicePrice = $maxPrice > 0
            ? max(50000.0, floor($rawDevicePrice / 50000.0) * 50000.0)
            : 0.0;

        $estimatedBonus = 0.0;
        if ($tradeMode === TradeInRequest::MODE_UPGRADE && $targetProductPrice !== null && $targetProductPrice > 0) {
            $rawBonus = $estimatedDevicePrice * ((int) $device->bonus_percent) / 100.0;
            $roundedBonus = floor($rawBonus / 50000.0) * 50000.0;
            $estimatedBonus = min($roundedBonus, (float) $device->max_bonus_amount);
        }

        $estimatedTotal = $estimatedDevicePrice + $estimatedBonus;
        $estimatedPayDiff = $targetProductPrice !== null
            ? max(0.0, $targetProductPrice - $estimatedTotal)
            : null;

        return [
            'eligible' => true,
            'rejection_reason' => null,
            'needs_manual_quote' => false,
            'profile' => $profileKey,
            'profile_label' => $profileData['label'],
            'condition_grade' => $grade,
            'condition_grade_label' => $gradeLabel,
            'condition_ratio' => $ratio,
            'normalized_answers' => $normalized,
            'estimated_device_price' => $estimatedDevicePrice,
            'estimated_bonus' => $estimatedBonus,
            'estimated_total' => $estimatedTotal,
            'target_product_price' => $targetProductPrice,
            'estimated_pay_diff' => $estimatedPayDiff,
        ];
    }

    protected function resolveGrade(float $ratio): string
    {
        if ($ratio >= 0.95) {
            return 'grade_1';
        }
        if ($ratio >= 0.80) {
            return 'grade_2';
        }
        if ($ratio >= 0.55) {
            return 'grade_3';
        }

        return 'grade_4';
    }
}
