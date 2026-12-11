<?php

namespace App\Http\Requests\Admin;

use App\Services\BannerService;
use App\Services\MarketingVideoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class MarketingVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_banners') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title', '')),
            'video_url' => trim((string) $this->input('video_url', '')),
            'thumbnail_url' => $this->nullableTrim('thumbnail_url'),
            'channel_name' => $this->nullableTrim('channel_name'),
            'badge_text' => $this->nullableTrim('badge_text'),
            'duration_label' => $this->nullableTrim('duration_label'),
            'product_id' => is_numeric($this->input('product_id')) ? (int) $this->input('product_id') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $bannerService = app(BannerService::class);

        return [
            'title' => ['required', 'string', 'max:180'],
            'video_url' => ['required', 'string', 'max:500'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'thumbnail_url' => [
                'nullable',
                'string',
                'max:500',
                static function (string $attribute, mixed $value, \Closure $fail) use ($bannerService): void {
                    if ($value !== null && (! is_string($value) || ! $bannerService->isSafeUrl($value))) {
                        $fail('Đường dẫn ảnh bìa phải là đường dẫn nội bộ (/) hoặc URL http/https hợp lệ.');
                    }
                },
            ],
            'remove_thumbnail' => ['nullable', 'boolean'],
            'channel_name' => ['nullable', 'string', 'max:80'],
            'badge_text' => ['nullable', 'string', 'max:40'],
            'duration_label' => ['nullable', 'string', 'max:20'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'is_short' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $videoUrl = (string) $this->input('video_url', '');
            $youtubeId = app(MarketingVideoService::class)->extractYoutubeId($videoUrl);

            if ($youtubeId === null) {
                $validator->errors()->add(
                    'video_url',
                    'Liên kết YouTube không hợp lệ. Hỗ trợ link YouTube Shorts (youtube.com/shorts/...), watch?v=..., youtu.be/... hoặc mã Video ID 11 ký tự.'
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Vui lòng nhập tiêu đề video.',
            'video_url.required' => 'Vui lòng dán liên kết YouTube Shorts hoặc Video YouTube.',
            'thumbnail_file.image' => 'Ảnh bìa tải lên phải là định dạng ảnh hợp lệ.',
            'thumbnail_file.max' => 'Ảnh bìa không được vượt quá 4MB.',
            'product_id.exists' => 'Sản phẩm gắn kèm không tồn tại.',
        ];
    }

    private function nullableTrim(string $field): ?string
    {
        $val = $this->input($field);
        if (! is_string($val)) {
            return null;
        }

        $trimmed = trim($val);

        return $trimmed === '' ? null : $trimmed;
    }
}
