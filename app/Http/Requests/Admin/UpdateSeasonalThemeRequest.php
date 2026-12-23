<?php

namespace App\Http\Requests\Admin;

use App\Services\SeasonalThemeService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Throwable;

class UpdateSeasonalThemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_store_settings') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::seasonalRules(sometimes: false);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::seasonalMessages();
    }

    /**
     * Quy tắc kiểm tra dùng chung cho form Giao diện theo mùa.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function seasonalRules(bool $sometimes = false): array
    {
        $prefix = $sometimes ? ['sometimes'] : [];

        return [
            'seasonal_theme_mode' => [...$prefix, 'required', Rule::in(array_keys(SeasonalThemeService::MODES))],
            'seasonal_effects_enabled' => ['nullable', 'boolean'],
            'seasonal_user_toggle_enabled' => ['nullable', 'boolean'],
            'seasonal_effect_intensity' => [...$prefix, 'required', Rule::in(array_keys(SeasonalThemeService::INTENSITIES))],
            'seasonal_noel_starts_at' => ['nullable', 'date'],
            'seasonal_noel_expires_at' => ['nullable', 'date'],
            'seasonal_tet_starts_at' => ['nullable', 'date'],
            'seasonal_tet_expires_at' => ['nullable', 'date'],
            'seasonal_noel_greeting' => ['nullable', 'string', 'max:180'],
            'seasonal_tet_greeting' => ['nullable', 'string', 'max:180'],
            'seasonal_bts_greeting' => ['nullable', 'string', 'max:180'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function seasonalMessages(): array
    {
        return [
            'seasonal_theme_mode.required' => 'Vui lòng chọn chế độ giao diện theo mùa.',
            'seasonal_theme_mode.in' => 'Chế độ giao diện theo mùa không hợp lệ.',
            'seasonal_effect_intensity.required' => 'Vui lòng chọn mật độ hiệu ứng rơi.',
            'seasonal_effect_intensity.in' => 'Mật độ hiệu ứng không hợp lệ.',
            'seasonal_noel_starts_at.date' => 'Thời gian bắt đầu Noel không đúng định dạng ngày giờ.',
            'seasonal_noel_expires_at.date' => 'Thời gian kết thúc Noel không đúng định dạng ngày giờ.',
            'seasonal_tet_starts_at.date' => 'Thời gian bắt đầu Tết không đúng định dạng ngày giờ.',
            'seasonal_tet_expires_at.date' => 'Thời gian kết thúc Tết không đúng định dạng ngày giờ.',
            'seasonal_noel_greeting.max' => 'Câu chúc Noel không được vượt quá 180 ký tự.',
            'seasonal_tet_greeting.max' => 'Câu chúc Tết không được vượt quá 180 ký tự.',
            'seasonal_bts_greeting.max' => 'Câu chúc Back to School không được vượt quá 180 ký tự.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            self::validateDateWindows($validator, $this->all());
        });
    }

    /**
     * Kiểm tra thời gian kết thúc phải lớn hơn thời gian bắt đầu cho Noel và Tết.
     *
     * @param  array<string, mixed>  $input
     */
    public static function validateDateWindows(Validator $validator, array $input): void
    {
        $tz = (string) config('app.timezone', 'Asia/Ho_Chi_Minh');

        $pairs = [
            [
                'start' => 'seasonal_noel_starts_at',
                'end' => 'seasonal_noel_expires_at',
                'message' => 'Thời gian kết thúc Noel phải sau thời gian bắt đầu.',
            ],
            [
                'start' => 'seasonal_tet_starts_at',
                'end' => 'seasonal_tet_expires_at',
                'message' => 'Thời gian kết thúc Tết phải sau thời gian bắt đầu.',
            ],
        ];

        foreach ($pairs as $pair) {
            $startRaw = trim((string) ($input[$pair['start']] ?? ''));
            $endRaw = trim((string) ($input[$pair['end']] ?? ''));

            if ($startRaw === '' || $endRaw === '') {
                continue;
            }

            try {
                $startsAt = Carbon::parse($startRaw, $tz);
                $expiresAt = Carbon::parse($endRaw, $tz);
            } catch (Throwable) {
                continue;
            }

            if ($expiresAt->lessThanOrEqualTo($startsAt)) {
                $validator->errors()->add($pair['end'], $pair['message']);
            }
        }
    }
}
