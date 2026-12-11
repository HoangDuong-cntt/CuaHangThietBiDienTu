<?php

namespace App\Http\Requests\Admin;

use App\Models\Banner;
use App\Services\BannerService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_banners') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'placement' => trim((string) $this->input('placement', Banner::PLACEMENT_HERO_MAIN)) ?: Banner::PLACEMENT_HERO_MAIN,
            'category_id' => $this->nullableInt('category_id'),
            'coupon_id' => $this->nullableInt('coupon_id'),
            'title' => trim((string) $this->input('title', '')),
            'alt_text' => $this->nullableTrim('alt_text'),
            'tab_label' => $this->nullableTrim('tab_label'),
            'badge_text' => $this->nullableTrim('badge_text'),
            'subtitle' => $this->nullableTrim('subtitle'),
            'image_url' => $this->nullableTrim('image_url'),
            'mobile_image_url' => $this->nullableTrim('mobile_image_url'),
            'link_url' => $this->nullableTrim('link_url'),
            'cta_text' => $this->nullableTrim('cta_text'),
            'theme_preset' => $this->nullableTrim('theme_preset'),
            'bg_color' => $this->nullableTrim('bg_color'),
            'text_color' => $this->nullableTrim('text_color'),
            'starts_at' => $this->nullableTrim('starts_at'),
            'expires_at' => $this->nullableTrim('expires_at'),
            'popup_frequency' => $this->nullableTrim('popup_frequency'),
            'popup_scope' => $this->nullableTrim('popup_scope'),
        ]);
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

        return [
            'placement' => ['required', 'string', Rule::in(array_keys(Banner::PLACEMENT_LABELS))],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'coupon_id' => ['nullable', 'integer', 'exists:coupons,id'],
            'title' => ['required', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'tab_label' => ['nullable', 'string', 'max:80'],
            'badge_text' => ['nullable', 'string', 'max:80'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'image_url' => ['nullable', 'string', 'max:2048', $safeUrlRule('Đường dẫn ảnh banner')],
            'image_mobile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'mobile_image_url' => ['nullable', 'string', 'max:2048', $safeUrlRule('Đường dẫn ảnh mobile')],
            'remove_mobile_image' => ['nullable', 'boolean'],
            'link_url' => ['nullable', 'string', 'max:2048', $safeUrlRule('Đường dẫn liên kết')],
            'open_in_new_tab' => ['nullable', 'boolean'],
            'cta_text' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'show_overlay' => ['nullable', 'boolean'],
            'theme_preset' => ['nullable', 'string', Rule::in(array_keys(Banner::THEME_PRESETS))],
            'bg_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'text_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'display_delay_seconds' => ['nullable', 'integer', 'min:0', 'max:60'],
            'popup_frequency' => ['nullable', 'string', Rule::in(array_keys(Banner::POPUP_FREQUENCIES))],
            'popup_scope' => ['nullable', 'string', Rule::in(array_keys(Banner::POPUP_SCOPES))],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Banner|null $existingBanner */
            $existingBanner = $this->route('banner');
            $hasFile = $this->hasFile('image');
            $hasUrl = filled($this->input('image_url'));
            $hasExistingUrl = $existingBanner instanceof Banner && filled($existingBanner->image_url);
            $isTextOnlyPlacement = $this->input('placement') === Banner::PLACEMENT_TOP_BAR;

            if (! $isTextOnlyPlacement && ! $hasFile && ! $hasUrl && ! $hasExistingUrl) {
                $validator->errors()->add('image', 'Vui lòng tải lên hình ảnh banner hoặc nhập đường dẫn ảnh hợp lệ.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'placement.required' => 'Vui lòng chọn vị trí hiển thị banner.',
            'placement.in' => 'Vị trí hiển thị banner không hợp lệ.',
            'category_id.exists' => 'Danh mục ngành hàng được chọn không tồn tại.',
            'coupon_id.exists' => 'Mã giảm giá được chọn không tồn tại.',
            'title.required' => 'Vui lòng nhập tiêu đề banner.',
            'title.max' => 'Tiêu đề banner không được vượt quá 255 ký tự.',
            'alt_text.max' => 'Văn bản thay thế SEO (Alt) không được vượt quá 255 ký tự.',
            'tab_label.max' => 'Nhãn tab slider không được vượt quá 80 ký tự.',
            'badge_text.max' => 'Nhãn nổi bật không được vượt quá 80 ký tự.',
            'subtitle.max' => 'Mô tả ngắn không được vượt quá 255 ký tự.',
            'cta_text.max' => 'Chữ nút bấm CTA không được vượt quá 60 ký tự.',
            'image.image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'image.mimes' => 'Ảnh banner chỉ hỗ trợ định dạng JPG, JPEG, PNG, WEBP hoặc GIF.',
            'image.max' => 'Dung lượng ảnh banner tối đa là 4MB.',
            'image_mobile.image' => 'Ảnh mobile phải là hình ảnh hợp lệ.',
            'image_mobile.mimes' => 'Ảnh mobile chỉ hỗ trợ định dạng JPG, JPEG, PNG, WEBP hoặc GIF.',
            'image_mobile.max' => 'Dung lượng ảnh mobile tối đa là 4MB.',
            'bg_color.regex' => 'Màu nền phải ở định dạng mã hex hợp lệ (ví dụ #0F172A).',
            'text_color.regex' => 'Màu chữ phải ở định dạng mã hex hợp lệ (ví dụ #FFFFFF).',
            'sort_order.integer' => 'Thứ tự hiển thị phải là số nguyên.',
            'sort_order.min' => 'Thứ tự hiển thị không được nhỏ hơn 0.',
            'sort_order.max' => 'Thứ tự hiển thị tối đa là 9999.',
            'expires_at.after_or_equal' => 'Thời gian kết thúc phải sau hoặc bằng thời gian bắt đầu.',
            'display_delay_seconds.integer' => 'Độ trễ hiển thị popup phải là số nguyên.',
            'display_delay_seconds.max' => 'Độ trễ hiển thị popup tối đa là 60 giây.',
            'popup_frequency.in' => 'Tần suất hiển thị popup không hợp lệ.',
            'popup_scope.in' => 'Phạm vi hiển thị popup không hợp lệ.',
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

    private function nullableInt(string $key): ?int
    {
        $raw = $this->nullableTrim($key);

        return $raw !== null && is_numeric($raw) ? (int) $raw : null;
    }
}
