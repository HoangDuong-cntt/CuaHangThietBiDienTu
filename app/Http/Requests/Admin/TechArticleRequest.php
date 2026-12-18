<?php

namespace App\Http\Requests\Admin;

use App\Models\TechArticle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TechArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->hasPermission('manage_tech_news');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeArticle = $this->route('article');
        $articleId = $routeArticle instanceof TechArticle ? $routeArticle->id : (is_numeric($routeArticle) ? (int) $routeArticle : null);
        $articleType = (string) $this->input('article_type', TechArticle::TYPE_SHOP);

        return [
            'article_type' => ['required', Rule::in([TechArticle::TYPE_SHOP, TechArticle::TYPE_EXTERNAL])],
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:180',
                'regex:/^[a-zA-Z0-9\-_]+$/',
                Rule::unique('tech_articles', 'slug')->ignore($articleId),
            ],
            'source_id' => ['nullable', 'integer', 'exists:tech_news_sources,id'],
            'source_name' => ['nullable', 'string', 'max:120'],
            'external_url' => [
                Rule::requiredIf($articleType === TechArticle::TYPE_EXTERNAL),
                'nullable',
                'string',
                'max:700',
                'url',
                function (string $attribute, mixed $value, \Closure $fail) use ($articleId, $articleType): void {
                    if ($articleType !== TechArticle::TYPE_EXTERNAL) {
                        return;
                    }

                    $url = trim((string) $value);
                    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
                    if (! in_array($scheme, ['http', 'https'], true)) {
                        $fail('Liên kết bài viết ngoài chỉ hỗ trợ giao thức http:// hoặc https://.');

                        return;
                    }

                    $hash = TechArticle::computeExternalUrlHash($url);
                    if ($hash === null) {
                        return;
                    }

                    $exists = TechArticle::withTrashed()
                        ->where('external_url_hash', $hash)
                        ->when($articleId !== null, fn ($q) => $q->where('id', '!=', $articleId))
                        ->exists();

                    if ($exists) {
                        $fail('Liên kết bài viết ngoài này đã tồn tại (hoặc đang nằm trong thùng rác).');
                    }
                },
            ],
            'topic' => [
                Rule::requiredIf($articleType === TechArticle::TYPE_SHOP),
                'nullable',
                Rule::in(array_keys(TechArticle::ALL_TOPICS)),
            ],
            'category_label' => ['nullable', 'string', 'max:60'],
            'tag_label' => ['nullable', 'string', 'max:80'],
            'read_time' => ['nullable', 'string', 'max:40'],
            'author_name' => ['nullable', 'string', 'max:100'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content_html' => ['nullable', 'string', 'max:65000'],
            'takeaways_text' => ['nullable', 'string', 'max:3000'],
            'recommended_category' => ['nullable', 'string', 'max:100'],
            'recommended_sort' => ['nullable', 'string', 'max:50'],
            'recommended_battery' => ['nullable', 'string', 'max:50'],
            'image_url' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $trimmed = trim((string) $value);
                    if ($trimmed === '' || (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//'))) {
                        return;
                    }

                    $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
                    if (filter_var($trimmed, FILTER_VALIDATE_URL) === false || ! in_array($scheme, ['http', 'https'], true)) {
                        $fail('URL ảnh phải là đường dẫn nội bộ bắt đầu bằng "/" hoặc URL http/https hợp lệ.');
                    }
                },
            ],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'is_pinned' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'published_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Vui lòng nhập tiêu đề bài viết.',
            'slug.regex' => 'Slug bài viết chỉ được chứa chữ cái không dấu, số, dấu gạch ngang (-) và gạch dưới (_).',
            'slug.unique' => 'Slug bài viết đã tồn tại, vui lòng chọn slug khác.',
            'external_url.required' => 'Vui lòng nhập liên kết gốc của bài viết ngoài.',
            'external_url.url' => 'Liên kết gốc phải là một URL hợp lệ.',
            'topic.required' => 'Vui lòng chọn chuyên mục cho bài viết của Shop.',
            'image_file.image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'image_file.mimes' => 'Ảnh chỉ hỗ trợ định dạng jpg, jpeg, png, webp hoặc gif.',
            'image_file.max' => 'Dung lượng ảnh không được vượt quá 4MB.',
        ];
    }
}
