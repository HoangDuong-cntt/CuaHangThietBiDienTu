<?php

namespace App\Http\Requests\Admin;

use App\Models\MarketingCampaign;
use App\Services\BannerService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarketingCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_campaigns') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $payload = [
            'name' => trim((string) $this->input('name', '')),
            'badge_text' => $this->nullableTrim('badge_text'),
            'subtitle' => $this->nullableTrim('subtitle'),
            'theme_color' => trim((string) $this->input('theme_color', 'rose')) ?: 'rose',
            'default_discount_type' => $this->nullableTrim('default_discount_type'),
            'default_discount_value' => $this->input('default_discount_value') === '' ? null : $this->input('default_discount_value'),
            'banner_image_url' => $this->nullableTrim('banner_image_url'),
            'link_url' => $this->nullableTrim('link_url'),
            'starts_at' => $this->nullableTrim('starts_at'),
            'expires_at' => $this->nullableTrim('expires_at'),
        ];

        if ($this->has('campaign_type')) {
            $payload['campaign_type'] = trim((string) $this->input('campaign_type', MarketingCampaign::TYPE_HOT_SALE));
        }

        if ($this->has('schedule_mode')) {
            $payload['schedule_mode'] = trim((string) $this->input('schedule_mode', MarketingCampaign::MODE_AUTO));
        }

        if ($this->has('recurrence_type')) {
            $payload['recurrence_type'] = trim((string) $this->input('recurrence_type', MarketingCampaign::RECURRENCE_NONE));
        }

        $this->merge($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $bannerService = app(BannerService::class);
        $safeUrlRule = static function (string $label) use ($bannerService): \Closure {
            return static function (string $attribute, mixed $value, \Closure $fail) use ($bannerService, $label): void {
                if (! is_string($value) || ! $bannerService->isSafeUrl($value)) {
                    $fail("{$label} phải là đường dẫn nội bộ (bắt đầu bằng /) hoặc URL http/https hợp lệ.");
                }
            };
        };

        $requiresScheduleDates = $this->boolean('is_annual_recurring', false)
            || in_array((string) $this->input('recurrence_type', ''), [
                MarketingCampaign::RECURRENCE_MONTHLY,
                MarketingCampaign::RECURRENCE_YEARLY,
            ], true);

        return [
            'name' => ['required', 'string', 'max:180'],
            'campaign_type' => ['nullable', 'string', Rule::in(array_keys(MarketingCampaign::CAMPAIGN_TYPES))],
            'badge_text' => ['nullable', 'string', 'max:60'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'theme_color' => ['required', 'string', Rule::in(array_keys(MarketingCampaign::THEME_COLORS))],
            'default_discount_type' => ['nullable', 'string', Rule::in([MarketingCampaign::DISCOUNT_PERCENT, MarketingCampaign::DISCOUNT_FIXED_AMOUNT])],
            'default_discount_value' => ['nullable', 'numeric', 'min:0', 'max:500000000'],
            'banner_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'banner_image_url' => ['nullable', 'string', 'max:2048', $safeUrlRule('Ảnh chiến dịch')],
            'remove_banner_image' => ['nullable', 'boolean'],
            'link_url' => ['nullable', 'string', 'max:2048', $safeUrlRule('Liên kết chiến dịch')],
            'starts_at' => [$requiresScheduleDates ? 'required' : 'nullable', 'date'],
            'expires_at' => [$requiresScheduleDates ? 'required' : 'nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
            'schedule_mode' => ['nullable', 'string', Rule::in(array_keys(MarketingCampaign::SCHEDULE_MODES))],
            'is_annual_recurring' => ['nullable', 'boolean'],
            'recurrence_type' => ['nullable', 'string', Rule::in(array_keys(MarketingCampaign::RECURRENCE_TYPES))],
            'recurrence_months' => ['nullable', 'required_if:recurrence_type,monthly', 'array', 'min:1'],
            'recurrence_months.*' => ['integer', 'between:1,12'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên chiến dịch khuyến mãi.',
            'name.max' => 'Tên chiến dịch không được vượt quá 180 ký tự.',
            'campaign_type.in' => 'Loại chương trình khuyến mãi không hợp lệ.',
            'schedule_mode.in' => 'Chế độ chạy lịch không hợp lệ.',
            'theme_color.in' => 'Màu chủ đề chiến dịch không hợp lệ.',
            'banner_image.image' => 'Tệp ảnh chiến dịch phải là hình ảnh hợp lệ.',
            'banner_image.mimes' => 'Ảnh chiến dịch chỉ hỗ trợ JPG, JPEG, PNG, WEBP hoặc GIF.',
            'banner_image.max' => 'Dung lượng ảnh chiến dịch tối đa là 4MB.',
            'starts_at.required' => 'Vui lòng chọn ngày giờ bắt đầu khi bật chế độ lặp lại theo lịch.',
            'expires_at.required' => 'Vui lòng chọn ngày giờ kết thúc khi bật chế độ lặp lại theo lịch.',
            'expires_at.after_or_equal' => 'Thời gian kết thúc chiến dịch phải sau hoặc bằng thời gian bắt đầu.',
            'recurrence_type.in' => 'Kiểu lặp lại chiến dịch không hợp lệ.',
            'recurrence_months.required_if' => 'Vui lòng chọn ít nhất 1 tháng để lặp lại hàng tháng.',
            'recurrence_months.min' => 'Vui lòng chọn ít nhất 1 tháng để lặp lại hàng tháng.',
            'recurrence_months.*.between' => 'Tháng lặp lại phải nằm trong khoảng từ Tháng 1 đến Tháng 12.',
        ];
    }

    private function nullableTrim(string $key): ?string
    {
        if (! $this->has($key)) {
            return null;
        }

        $value = trim((string) $this->input($key));

        return $value === '' ? null : $value;
    }
}
