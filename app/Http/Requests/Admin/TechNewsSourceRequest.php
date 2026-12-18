<?php

namespace App\Http\Requests\Admin;

use App\Models\TechNewsSource;
use Illuminate\Foundation\Http\FormRequest;

class TechNewsSourceRequest extends FormRequest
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
        $routeSource = $this->route('source');
        $sourceId = $routeSource instanceof TechNewsSource ? $routeSource->id : (is_numeric($routeSource) ? (int) $routeSource : null);

        return [
            'name' => ['required', 'string', 'max:120'],
            'feed_url' => [
                'required',
                'string',
                'max:500',
                'url',
                function (string $attribute, mixed $value, \Closure $fail) use ($sourceId): void {
                    $url = trim((string) $value);
                    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
                    if (! in_array($scheme, ['http', 'https'], true)) {
                        $fail('URL nguồn RSS/API chỉ hỗ trợ giao thức http:// hoặc https://.');

                        return;
                    }

                    $hash = TechNewsSource::computeUrlHash($url);
                    $exists = TechNewsSource::query()
                        ->where('feed_url_hash', $hash)
                        ->when($sourceId !== null, fn ($q) => $q->where('id', '!=', $sourceId))
                        ->exists();

                    if ($exists) {
                        $fail('URL nguồn RSS/API này đã tồn tại trong danh sách.');
                    }
                },
            ],
            'default_category_label' => ['nullable', 'string', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên nguồn tin.',
            'feed_url.required' => 'Vui lòng nhập URL nguồn RSS/API.',
            'feed_url.url' => 'URL nguồn RSS/API không đúng định dạng.',
        ];
    }
}
