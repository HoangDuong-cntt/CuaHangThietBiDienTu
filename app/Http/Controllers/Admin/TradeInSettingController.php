<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\TradeInPricingService;
use App\Services\TradeInSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TradeInSettingController extends Controller
{
    public function __construct(protected TradeInSettings $tradeInSettings) {}

    /**
     * Trang cấu hình toàn bộ quy tắc định giá, ánh xạ danh mục và bộ tiêu chuẩn từng loại thiết bị.
     */
    public function edit(): View
    {
        $categories = Category::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return view('admin.trade-in.settings', [
            'title' => 'Cấu hình quy tắc Thu cũ đổi mới',
            'rules' => $this->tradeInSettings->pricingRules(),
            'profiles' => $this->tradeInSettings->conditionProfiles(),
            'categoryProfileMap' => $this->tradeInSettings->categoryProfileMap(),
            'categories' => $categories,
        ]);
    }

    /**
     * Lưu toàn bộ quy tắc định giá, các bộ tiêu chuẩn theo loại (kể cả custom) và ánh xạ danh mục.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'min_ratio_percent' => ['required', 'numeric', 'min:1', 'max:95'],
            'max_ratio_percent' => ['required', 'numeric', 'gte:min_ratio_percent', 'max:150'],
            'rounding_step' => ['required', 'integer', 'min:0', 'max:5000000'],
            'min_device_price' => ['required', 'integer', 'min:0', 'max:50000000'],
            'grade_1_percent' => ['required', 'numeric', 'min:10', 'max:150'],
            'grade_2_percent' => ['required', 'numeric', 'min:5', 'lte:grade_1_percent'],
            'grade_3_percent' => ['required', 'numeric', 'min:1', 'lte:grade_2_percent'],
            'grade_labels' => ['required', 'array'],
            'grade_labels.grade_1' => ['required', 'string', 'max:120'],
            'grade_labels.grade_2' => ['required', 'string', 'max:120'],
            'grade_labels.grade_3' => ['required', 'string', 'max:120'],
            'grade_labels.grade_4' => ['required', 'string', 'max:120'],
            'default_sync_trade_in_percent' => ['required', 'integer', 'min:10', 'max:95'],
            'default_bonus_percent' => ['required', 'integer', 'min:0', 'max:50'],
            'default_max_bonus_amount' => ['required', 'integer', 'min:0', 'max:50000000'],
            'appointment_slots_text' => ['required', 'string', 'max:2000'],
            'profiles' => ['required', 'array'],
            'category_profile_map' => ['nullable', 'array'],
        ]);

        $appointmentSlots = [];
        foreach (preg_split('/\r\n|\r|\n/', trim($validated['appointment_slots_text'])) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (str_contains($line, '|')) {
                [$slotKey, $slotLabel] = array_map('trim', explode('|', $line, 2));
            } else {
                $slotKey = $line;
                $slotLabel = $line;
            }
            if ($slotKey !== '' && $slotLabel !== '') {
                $appointmentSlots[$slotKey] = $slotLabel;
            }
        }

        if ($appointmentSlots === []) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['appointment_slots_text' => 'Vui lòng nhập ít nhất 1 khung giờ hẹn hợp lệ.']);
        }

        $rulesToSave = [
            'min_ratio' => round(((float) $validated['min_ratio_percent']) / 100.0, 4),
            'max_ratio' => round(((float) $validated['max_ratio_percent']) / 100.0, 4),
            'rounding_step' => (int) $validated['rounding_step'],
            'min_device_price' => (int) $validated['min_device_price'],
            'grade_thresholds' => [
                'grade_1' => round(((float) $validated['grade_1_percent']) / 100.0, 4),
                'grade_2' => round(((float) $validated['grade_2_percent']) / 100.0, 4),
                'grade_3' => round(((float) $validated['grade_3_percent']) / 100.0, 4),
            ],
            'grade_labels' => [
                'grade_1' => trim($validated['grade_labels']['grade_1']),
                'grade_2' => trim($validated['grade_labels']['grade_2']),
                'grade_3' => trim($validated['grade_labels']['grade_3']),
                'grade_4' => trim($validated['grade_labels']['grade_4']),
            ],
            'default_sync_trade_in_percent' => (int) $validated['default_sync_trade_in_percent'],
            'default_bonus_percent' => (int) $validated['default_bonus_percent'],
            'default_max_bonus_amount' => (int) $validated['default_max_bonus_amount'],
            'appointment_slots' => $appointmentSlots,
        ];

        $defaultProfiles = $this->tradeInSettings->defaultConditionProfiles();
        $fallbackTemplate = $defaultProfiles[TradeInPricingService::PROFILE_ACCESSORY];
        $rawProfiles = $validated['profiles'];
        $profilesToSave = [];

        foreach ($rawProfiles as $rawProfileKey => $inputProfile) {
            if (! is_array($inputProfile)) {
                continue;
            }

            $profileKey = Str::slug((string) $rawProfileKey, '_');
            if ($profileKey === '') {
                continue;
            }

            $template = $defaultProfiles[$profileKey] ?? $fallbackTemplate;
            $inputQuestions = is_array($inputProfile['questions'] ?? null) ? $inputProfile['questions'] : [];
            $questionsToSave = [];

            foreach (TradeInSettings::QUESTION_FIELDS as $questionKey) {
                $defaultQuestion = $template['questions'][$questionKey];
                $inputQuestion = is_array($inputQuestions[$questionKey] ?? null) ? $inputQuestions[$questionKey] : [];
                $inputOptions = is_array($inputQuestion['options'] ?? null) ? $inputQuestion['options'] : [];
                $optionsToSave = [];

                foreach ($inputOptions as $rawOptionKey => $inputOption) {
                    if (! is_array($inputOption)) {
                        continue;
                    }
                    $label = trim((string) ($inputOption['label'] ?? ''));
                    if ($label === '') {
                        continue;
                    }

                    $optionKey = Str::slug((string) ($inputOption['key'] ?? $rawOptionKey), '_');
                    if ($optionKey === '') {
                        $optionKey = 'opt_'.(count($optionsToSave) + 1);
                    }

                    $adjPercent = array_key_exists('adjustment_percent', $inputOption) && is_numeric($inputOption['adjustment_percent'])
                        ? max(-100.0, min(50.0, (float) $inputOption['adjustment_percent']))
                        : 0.0;

                    $optionsToSave[$optionKey] = [
                        'label' => $label,
                        'adjustment' => round($adjPercent / 100.0, 4),
                    ];
                }

                if ($optionsToSave === []) {
                    $optionsToSave = $defaultQuestion['options'];
                }

                $optionKeys = array_keys($optionsToSave);
                $defaultChoice = isset($inputQuestion['default']) && is_string($inputQuestion['default']) && array_key_exists($inputQuestion['default'], $optionsToSave)
                    ? $inputQuestion['default']
                    : (array_key_exists($defaultQuestion['default'], $optionsToSave) ? $defaultQuestion['default'] : $optionKeys[0]);

                $questionsToSave[$questionKey] = [
                    'title' => isset($inputQuestion['title']) && is_string($inputQuestion['title']) && trim($inputQuestion['title']) !== ''
                        ? trim($inputQuestion['title'])
                        : $defaultQuestion['title'],
                    'default' => $defaultChoice,
                    'options' => $optionsToSave,
                ];
            }

            $rawOverride = is_array($inputProfile['rules_override'] ?? null) ? $inputProfile['rules_override'] : [];
            $rulesOverride = [
                'min_ratio' => isset($rawOverride['min_ratio_percent']) && $rawOverride['min_ratio_percent'] !== '' && is_numeric($rawOverride['min_ratio_percent'])
                    ? round(max(1.0, min(95.0, (float) $rawOverride['min_ratio_percent'])) / 100.0, 4)
                    : null,
                'max_ratio' => isset($rawOverride['max_ratio_percent']) && $rawOverride['max_ratio_percent'] !== '' && is_numeric($rawOverride['max_ratio_percent'])
                    ? round(max(5.0, min(150.0, (float) $rawOverride['max_ratio_percent'])) / 100.0, 4)
                    : null,
                'rounding_step' => isset($rawOverride['rounding_step']) && $rawOverride['rounding_step'] !== '' && is_numeric($rawOverride['rounding_step'])
                    ? max(0, min(5000000, (int) $rawOverride['rounding_step']))
                    : null,
                'min_device_price' => isset($rawOverride['min_device_price']) && $rawOverride['min_device_price'] !== '' && is_numeric($rawOverride['min_device_price'])
                    ? max(0, min(50000000, (int) $rawOverride['min_device_price']))
                    : null,
            ];

            $profilesToSave[$profileKey] = [
                'label' => isset($inputProfile['label']) && is_string($inputProfile['label']) && trim($inputProfile['label']) !== ''
                    ? trim($inputProfile['label'])
                    : $template['label'],
                'lock_label' => isset($inputProfile['lock_label']) && is_string($inputProfile['lock_label']) && trim($inputProfile['lock_label']) !== ''
                    ? trim($inputProfile['lock_label'])
                    : $template['lock_label'],
                'lock_rejection' => isset($inputProfile['lock_rejection']) && is_string($inputProfile['lock_rejection']) && trim($inputProfile['lock_rejection']) !== ''
                    ? trim($inputProfile['lock_rejection'])
                    : $template['lock_rejection'],
                'rules_override' => $rulesOverride,
                'questions' => $questionsToSave,
            ];
        }

        // Bảo đảm luôn giữ đủ 4 bộ mặc định nếu form thiếu
        foreach ($defaultProfiles as $defaultKey => $defaultProfile) {
            if (! isset($profilesToSave[$defaultKey])) {
                $profilesToSave[$defaultKey] = $defaultProfile;
            }
        }

        $categoryMapToSave = [];
        $validProfileKeys = array_keys($profilesToSave);
        foreach ((array) ($validated['category_profile_map'] ?? []) as $catId => $assignedProfile) {
            $id = (int) $catId;
            $key = trim((string) $assignedProfile);
            if ($id > 0 && $key !== '' && in_array($key, $validProfileKeys, true)) {
                $categoryMapToSave[$id] = $key;
            }
        }

        $this->tradeInSettings->saveAll($rulesToSave, $profilesToSave, $categoryMapToSave);

        return redirect()->route('admin.trade-in.settings.edit')
            ->with('success', 'Đã lưu toàn bộ quy tắc định giá, bộ tiêu chuẩn theo loại và ánh xạ danh mục! Thay đổi có hiệu lực ngay lập tức.');
    }

    /**
     * Khôi phục cấu hình Thu cũ đổi mới về mặc định.
     */
    public function reset(): RedirectResponse
    {
        $this->tradeInSettings->resetToDefaults();

        return redirect()->route('admin.trade-in.settings.edit')
            ->with('success', 'Đã khôi phục toàn bộ quy tắc định giá Thu cũ đổi mới về mặc định.');
    }
}
