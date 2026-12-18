<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TechArticleRequest;
use App\Http\Requests\Admin\TechNewsSourceRequest;
use App\Models\Category;
use App\Models\TechArticle;
use App\Models\TechNewsSource;
use App\Services\TechCornerService;
use App\Services\TechNewsService;
use App\Support\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TechNewsManagementController extends Controller
{
    public function __construct(
        protected TechNewsService $techNewsService,
        protected TechCornerService $techCornerService,
    ) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'shop');
        if (! in_array($tab, ['shop', 'external', 'sources', 'trash'], true)) {
            $tab = 'shop';
        }

        $search = trim((string) $request->query('search', ''));
        $topic = trim((string) $request->query('topic', ''));
        $status = trim((string) $request->query('status', ''));
        $sourceFilter = (int) $request->query('source_id', 0);

        $sources = TechNewsSource::query()
            ->withCount(['articles' => fn ($q) => $q->whereNull('deleted_at')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $shopQuery = TechArticle::query()
            ->shop()
            ->orderedForShowcase();

        $externalQuery = TechArticle::query()
            ->external()
            ->with('source:id,name')
            ->orderedForShowcase();

        $trashQuery = TechArticle::onlyTrashed()
            ->with('source:id,name')
            ->latest('deleted_at');

        foreach ([$shopQuery, $externalQuery, $trashQuery] as $q) {
            if ($search !== '') {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%")
                        ->orWhere('source_name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            }
        }

        if ($topic !== '' && array_key_exists($topic, TechArticle::SHOP_TOPICS)) {
            $shopQuery->where('topic', $topic);
        }

        if ($status === 'active') {
            $shopQuery->where('is_active', true);
            $externalQuery->where('is_active', true);
        } elseif ($status === 'inactive') {
            $shopQuery->where('is_active', false);
            $externalQuery->where('is_active', false);
        } elseif ($status === 'pinned') {
            $shopQuery->where('is_pinned', true);
            $externalQuery->where('is_pinned', true);
        } elseif ($status === 'edited') {
            $externalQuery->where('is_manually_edited', true);
        }

        if ($sourceFilter > 0) {
            $externalQuery->where('source_id', $sourceFilter);
        }

        $shopArticles = $shopQuery->paginate(12, ['*'], 'shop_page')->withQueryString();
        $externalArticles = $externalQuery->paginate(15, ['*'], 'ext_page')->withQueryString();
        $trashedArticles = $trashQuery->paginate(15, ['*'], 'trash_page')->withQueryString();

        $stats = [
            'shop_total' => TechArticle::query()->shop()->count(),
            'shop_active' => TechArticle::query()->shop()->where('is_active', true)->count(),
            'external_total' => TechArticle::query()->external()->count(),
            'external_active' => TechArticle::query()->external()->where('is_active', true)->count(),
            'sources_total' => $sources->count(),
            'sources_active' => $sources->where('is_active', true)->count(),
            'trash_total' => TechArticle::onlyTrashed()->count(),
            'next_shop_sort' => ((int) TechArticle::query()->shop()->max('sort_order')) + 1,
            'next_source_sort' => ((int) TechNewsSource::query()->max('sort_order')) + 1,
        ];

        $categories = Category::query()
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['name', 'slug']);

        return view('admin.marketing.tech-news', [
            'title' => 'Góc công nghệ & Tin tức API',
            'tab' => $tab,
            'search' => $search,
            'topic' => $topic,
            'status' => $status,
            'sourceFilter' => $sourceFilter,
            'sources' => $sources,
            'shopArticles' => $shopArticles,
            'externalArticles' => $externalArticles,
            'trashedArticles' => $trashedArticles,
            'stats' => $stats,
            'categories' => $categories,
            'shopTopics' => TechArticle::SHOP_TOPICS,
        ]);
    }

    public function storeSource(TechNewsSourceRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        TechNewsSource::create([
            'name' => trim((string) $validated['name']),
            'feed_url' => trim((string) $validated['feed_url']),
            'default_category_label' => trim((string) ($validated['default_category_label'] ?? 'TIN CÔNG NGHỆ')) ?: 'TIN CÔNG NGHỆ',
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($validated['sort_order'] ?? (((int) TechNewsSource::query()->max('sort_order')) + 1)),
        ]);

        return redirect()
            ->route('admin.marketing.tech-news.index', ['tab' => 'sources'])
            ->with('success', 'Đã thêm nguồn tin RSS/API mới thành công.');
    }

    public function updateSource(TechNewsSourceRequest $request, TechNewsSource $source): RedirectResponse
    {
        $validated = $request->validated();

        $source->update([
            'name' => trim((string) $validated['name']),
            'feed_url' => trim((string) $validated['feed_url']),
            'default_category_label' => trim((string) ($validated['default_category_label'] ?? 'TIN CÔNG NGHỆ')) ?: 'TIN CÔNG NGHỆ',
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($validated['sort_order'] ?? $source->sort_order),
        ]);

        return redirect()
            ->route('admin.marketing.tech-news.index', ['tab' => 'sources'])
            ->with('success', "Đã cập nhật nguồn tin [{$source->name}].");
    }

    public function toggleSource(TechNewsSource $source): RedirectResponse
    {
        $source->update(['is_active' => ! $source->is_active]);

        return back()->with(
            'success',
            $source->is_active
                ? "Đã bật nguồn tin [{$source->name}]."
                : "Đã tắt nguồn tin [{$source->name}]."
        );
    }

    public function destroySource(TechNewsSource $source): RedirectResponse
    {
        $name = $source->name;
        $source->delete();

        return redirect()
            ->route('admin.marketing.tech-news.index', ['tab' => 'sources'])
            ->with('success', "Đã xóa nguồn tin [{$name}].");
    }

    public function syncSources(Request $request): RedirectResponse
    {
        $sourceId = $request->filled('source_id') ? (int) $request->input('source_id') : null;
        $summary = $this->techNewsService->syncFromSources($sourceId);

        $message = sprintf(
            'Đã đồng bộ %d nguồn: +%d bài mới, ~%d cập nhật, %d bỏ qua (đã sửa/đã xóa).',
            $summary['sources_checked'],
            $summary['created'],
            $summary['updated'],
            $summary['skipped'],
        );

        if ($summary['failed'] > 0 && $summary['errors'] !== []) {
            $message .= ' Lỗi: '.implode(' | ', $summary['errors']);

            return redirect()
                ->route('admin.marketing.tech-news.index', ['tab' => $sourceId ? 'sources' : 'external'])
                ->with('error', $message);
        }

        return redirect()
            ->route('admin.marketing.tech-news.index', ['tab' => $sourceId ? 'sources' : 'external'])
            ->with('success', $message);
    }

    public function storeArticle(TechArticleRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $articleType = (string) $validated['article_type'];

        $imageUrl = trim((string) ($validated['image_url'] ?? '')) ?: null;
        if ($request->hasFile('image_file')) {
            $imageUrl = $this->techNewsService->storeUploadedImage($request->file('image_file'));
        }

        $payload = $this->buildArticlePayload($request, $validated, $articleType, $imageUrl, isNew: true);
        $payload['created_by'] = auth()->id();
        $payload['updated_by'] = auth()->id();

        $article = TechArticle::create($payload);

        return redirect()
            ->route('admin.marketing.tech-news.index', [
                'tab' => $articleType === TechArticle::TYPE_EXTERNAL ? 'external' : 'shop',
            ])
            ->with('success', "Đã tạo bài viết [{$article->title}] thành công.");
    }

    public function updateArticle(TechArticleRequest $request, TechArticle $article): RedirectResponse
    {
        $validated = $request->validated();
        $articleType = $article->article_type;
        $oldImageUrl = $article->image_url;

        $imageUrl = trim((string) ($validated['image_url'] ?? '')) ?: $oldImageUrl;
        if ($request->hasFile('image_file')) {
            $imageUrl = $this->techNewsService->storeUploadedImage($request->file('image_file'));
            $this->techNewsService->deleteStoredImage($oldImageUrl);
        } elseif ($imageUrl !== $oldImageUrl && trim((string) ($validated['image_url'] ?? '')) !== '') {
            $this->techNewsService->deleteStoredImage($oldImageUrl);
        }

        $payload = $this->buildArticlePayload($request, $validated, $articleType, $imageUrl, isNew: false, existing: $article);
        $payload['updated_by'] = auth()->id();

        $article->update($payload);

        return redirect()
            ->route('admin.marketing.tech-news.index', [
                'tab' => $articleType === TechArticle::TYPE_EXTERNAL ? 'external' : 'shop',
            ])
            ->with('success', "Đã cập nhật bài viết [{$article->title}].");
    }

    public function toggleArticleStatus(TechArticle $article): RedirectResponse
    {
        $article->update([
            'is_active' => ! $article->is_active,
            'updated_by' => auth()->id(),
        ]);

        return back()->with(
            'success',
            $article->is_active
                ? "Đã bật hiển thị [{$article->title}]."
                : "Đã ẩn [{$article->title}]."
        );
    }

    public function toggleArticlePin(TechArticle $article): RedirectResponse
    {
        $article->update([
            'is_pinned' => ! $article->is_pinned,
            'updated_by' => auth()->id(),
        ]);

        return back()->with(
            'success',
            $article->is_pinned
                ? "Đã ghim ưu tiên [{$article->title}] lên đầu."
                : "Đã bỏ ghim [{$article->title}]."
        );
    }

    public function destroyArticle(TechArticle $article): RedirectResponse
    {
        $title = $article->title;

        if ($article->isExternal()) {
            $article->delete();

            return back()->with('success', "Đã xóa bài ngoài [{$title}]. Cron sẽ không tự động kéo lại bài này.");
        }

        $this->techNewsService->deleteStoredImage($article->image_url);
        $article->forceDelete();

        return back()->with('success', "Đã xóa bài viết của Shop [{$title}].");
    }

    public function restoreArticle(int $id): RedirectResponse
    {
        $article = TechArticle::onlyTrashed()->findOrFail($id);
        $article->restore();

        return redirect()
            ->route('admin.marketing.tech-news.index', ['tab' => 'trash'])
            ->with('success', "Đã khôi phục [{$article->title}].");
    }

    public function forceDestroyArticle(int $id): RedirectResponse
    {
        $article = TechArticle::withTrashed()->findOrFail($id);
        $title = $article->title;

        $this->techNewsService->deleteStoredImage($article->image_url);
        $article->forceDelete();

        return redirect()
            ->route('admin.marketing.tech-news.index', ['tab' => 'trash'])
            ->with('success', "Đã xóa vĩnh viễn [{$title}].");
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function buildArticlePayload(
        TechArticleRequest $request,
        array $validated,
        string $articleType,
        ?string $imageUrl,
        bool $isNew,
        ?TechArticle $existing = null,
    ): array {
        $publishedAt = ! empty($validated['published_at'])
            ? Carbon::parse((string) $validated['published_at'], 'Asia/Ho_Chi_Minh')
            : ($existing?->published_at ?? now('Asia/Ho_Chi_Minh'));

        if ($articleType === TechArticle::TYPE_EXTERNAL) {
            $source = ! empty($validated['source_id'])
                ? TechNewsSource::find((int) $validated['source_id'])
                : null;
            $sourceName = trim((string) ($validated['source_name'] ?? ''));
            if ($sourceName === '' && $source !== null) {
                $sourceName = $source->name;
            }
            if ($sourceName === '') {
                $sourceName = 'Tin công nghệ';
            }

            return [
                'article_type' => TechArticle::TYPE_EXTERNAL,
                'source_id' => $source?->id,
                'source_name' => $sourceName,
                'slug' => null,
                'external_url' => trim((string) $validated['external_url']),
                'title' => trim((string) $validated['title']),
                'excerpt' => trim((string) ($validated['excerpt'] ?? '')) ?: null,
                'topic' => 'news',
                'category_label' => trim((string) ($validated['category_label'] ?? 'TIN CÔNG NGHỆ')) ?: 'TIN CÔNG NGHỆ',
                'image_url' => $imageUrl ?: '/images/blog-workspace.jpg',
                'is_pinned' => $request->boolean('is_pinned'),
                'is_active' => $request->boolean('is_active', $isNew),
                'is_manually_edited' => true,
                'sort_order' => (int) ($validated['sort_order'] ?? ($existing?->sort_order ?? 0)),
                'published_at' => $publishedAt,
            ];
        }

        $topic = (string) ($validated['topic'] ?? 'workspace');
        $rawSlug = trim((string) ($validated['slug'] ?? ''));
        $slug = $rawSlug !== '' ? $rawSlug : $this->generateUniqueSlug((string) $validated['title'], $existing?->id);

        $defaultCategoryLabel = match ($topic) {
            'buying-guide' => 'TƯ VẤN CHỌN MUA',
            'daily-tips' => 'MẸO HAY MỖI NGÀY',
            default => 'GÓC LÀM VIỆC',
        };

        $takeaways = collect(preg_split('/\r\n|\r|\n/', (string) ($validated['takeaways_text'] ?? '')) ?: [])
            ->map(static fn (string $line): string => trim($line))
            ->filter(static fn (string $line): bool => $line !== '')
            ->values()
            ->all();

        $recommendedFilters = array_filter([
            'category' => trim((string) ($validated['recommended_category'] ?? '')),
            'battery' => trim((string) ($validated['recommended_battery'] ?? '')),
            'sort' => trim((string) ($validated['recommended_sort'] ?? '')),
        ], static fn (string $v): bool => $v !== '');

        $cleanedContentHtml = HtmlSanitizer::clean($validated['content_html'] ?? null);
        $hasContentHtml = is_string($cleanedContentHtml) && trim($cleanedContentHtml) !== '';

        $payload = [
            'article_type' => TechArticle::TYPE_SHOP,
            'source_id' => null,
            'source_name' => 'Góc công nghệ D&D',
            'slug' => $slug,
            'external_url' => null,
            'title' => trim((string) $validated['title']),
            'excerpt' => trim((string) ($validated['excerpt'] ?? '')) ?: null,
            'content_html' => $hasContentHtml ? $cleanedContentHtml : null,
            'takeaways' => $takeaways !== [] ? $takeaways : null,
            'recommended_filters' => $recommendedFilters !== [] ? $recommendedFilters : ['sort' => 'bestseller'],
            'topic' => $topic,
            'category_label' => trim((string) ($validated['category_label'] ?? $defaultCategoryLabel)) ?: $defaultCategoryLabel,
            'tag_label' => trim((string) ($validated['tag_label'] ?? 'Cảm hứng mỗi ngày')) ?: 'Cảm hứng mỗi ngày',
            'read_time' => trim((string) ($validated['read_time'] ?? '5 phút đọc')) ?: '5 phút đọc',
            'author_name' => trim((string) ($validated['author_name'] ?? 'Đội ngũ D&D Studio')) ?: 'Đội ngũ D&D Studio',
            'image_url' => $imageUrl ?: '/images/blog-workspace.jpg',
            'is_pinned' => $request->boolean('is_pinned'),
            'is_active' => $request->boolean('is_active', $isNew),
            'is_manually_edited' => false,
            'sort_order' => (int) ($validated['sort_order'] ?? ($existing?->sort_order ?? (((int) TechArticle::query()->shop()->max('sort_order')) + 1))),
            'published_at' => $publishedAt,
        ];

        if ($hasContentHtml) {
            $payload['sections'] = null;
        }

        return $payload;
    }

    protected function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'bai-viet-cong-nghe';
        }

        $candidate = $base;
        $counter = 2;
        while (TechArticle::withTrashed()
            ->where('slug', $candidate)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $candidate = "{$base}-{$counter}";
            $counter++;
        }

        return $candidate;
    }
}
