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

    protected TradeInSettings $settings;

    public function __construct(?TradeInSettings $settings = null)
    {
        $this->settings = $settings ?? app(TradeInSettings::class);
    }

    /**
     * Suy ra bộ tiêu chí thẩm định từ ánh xạ Danh mục do Admin cấu hình, fallback sang slug danh mục.
     */
    public function resolveProfile(?string $categorySlug, ?int $categoryId = null): string
    {
        if ($categoryId !== null && $categoryId > 0) {
            $map = $this->settings->categoryProfileMap();
            if (isset($map[$categoryId])) {
                return $map[$categoryId];
            }
        }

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
     * Toàn bộ 4 bộ tiêu chuẩn thu cũ riêng theo từng nhóm thiết bị (đọc động từ cấu hình Admin).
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
        return $this->settings->conditionProfiles();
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
     * Quy tắc tính giá động hiện hành.
     *
     * @return array<string, mixed>
     */
    public function pricingRules(): array
    {
        return $this->settings->pricingRules();
    }

    /**
     * Tính toán định giá sơ bộ trên server theo đúng bộ tiêu chuẩn và quy tắc động từ Admin.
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
        $rules = $this->settings->pricingRules();
        $gradeLabels = $rules['grade_labels'];

        if ($device !== null) {
            $device->loadMissing('category:id,slug');
            $profileKey = $this->resolveProfile(
                $device->category?->slug,
                $device->category_id ? (int) $device->category_id : null
            );
        } elseif ($requestedProfile !== null && array_key_exists($requestedProfile, $profiles)) {
            $profileKey = $requestedProfile;
        } elseif (isset($answers['profile']) && array_key_exists((string) $answers['profile'], $profiles)) {
            $profileKey = (string) $answers['profile'];
        } else {
            $profileKey = self::PROFILE_PHONE;
        }

        if (! array_key_exists($profileKey, $profiles)) {
            $profileKey = self::PROFILE_PHONE;
        }

        $profileData = $profiles[$profileKey];
        $effectiveRules = $this->settings->effectiveRulesForProfile($profileKey);
        $questions = $profileData['questions'];

        $normalized = ['profile' => $profileKey];
        $adjustment = 0.0;

        foreach (TradeInSettings::QUESTION_FIELDS as $field) {
            $q = $questions[$field];
            $rawVal = (string) ($answers[$field] ?? '');
            $chosen = array_key_exists($rawVal, $q['options']) ? $rawVal : $q['default'];
            $normalized[$field] = $chosen;
            $adjustment += $q['options'][$chosen]['adjustment'];
        }

        $noLock = filter_var($answers['no_lock'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $normalized['no_lock'] = $noLock;

        $ratio = max($effectiveRules['min_ratio'], min($effectiveRules['max_ratio'], round(1.0 + $adjustment, 4)));
        $grade = $this->resolveGrade($ratio, $rules['grade_thresholds']);
        $gradeLabel = $gradeLabels[$grade] ?? (TradeInRequest::GRADE_LABELS[$grade] ?? $grade);

        if (! $noLock) {
            return [
                'eligible' => false,
                'rejection_reason' => $profileData['lock_rejection'],
                'needs_manual_quote' => false,
                'profile' => $profileKey,
                'profile_label' => $profileData['label'],
                'condition_grade' => 'grade_4',
                'condition_grade_label' => $gradeLabels['grade_4'] ?? TradeInRequest::GRADE_LABELS['grade_4'],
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
                'condition_grade_label' => $gradeLabels['grade_4'] ?? TradeInRequest::GRADE_LABELS['grade_4'],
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
        $roundingStep = (int) $effectiveRules['rounding_step'];
        $minDevicePrice = (float) $effectiveRules['min_device_price'];

        $estimatedDevicePrice = $maxPrice > 0
            ? max($minDevicePrice, $this->settings->roundAmount($rawDevicePrice, $roundingStep))
            : 0.0;

        $estimatedBonus = 0.0;
        if ($tradeMode === TradeInRequest::MODE_UPGRADE && $targetProductPrice !== null && $targetProductPrice > 0) {
            $rawBonus = $estimatedDevicePrice * ((int) $device->bonus_percent) / 100.0;
            $roundedBonus = $this->settings->roundAmount($rawBonus, $roundingStep);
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

    /**
     * @param  array{grade_1: float, grade_2: float, grade_3: float}  $thresholds
     */
    protected function resolveGrade(float $ratio, array $thresholds): string
    {
        if ($ratio >= $thresholds['grade_1']) {
            return 'grade_1';
        }
        if ($ratio >= $thresholds['grade_2']) {
            return 'grade_2';
        }
        if ($ratio >= $thresholds['grade_3']) {
            return 'grade_3';
        }

        return 'grade_4';
    }
}
