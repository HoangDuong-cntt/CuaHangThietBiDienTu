<?php

namespace App\Services;

use App\Models\TechArticle;
use App\Models\TechNewsSource;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class TechNewsService
{
    public const CACHE_VERSION_KEY = 'tech_news_cache_version';

    public function __construct(
        protected TechCornerService $techCornerService,
    ) {}

    public static function cacheVersion(): int
    {
        return max(1, (int) Cache::get(self::CACHE_VERSION_KEY, 1));
    }

    public static function clearCache(): void
    {
        $nextVersion = self::cacheVersion() + 1;
        Cache::forever(self::CACHE_VERSION_KEY, $nextVersion);

        for ($limit = 3; $limit <= 15; $limit++) {
            Cache::forget("tech_news_feed_v1_{$limit}");
        }
    }

    public function storeUploadedImage(UploadedFile $file): string
    {
        $path = Storage::disk('public')->putFile('tech-articles', $file);

        return '/storage/'.$path;
    }

    public function deleteStoredImage(?string $imageUrl): void
    {
        if (! is_string($imageUrl) || ! str_starts_with($imageUrl, '/storage/tech-articles/')) {
            return;
        }

        $relativePath = substr($imageUrl, strlen('/storage/'));
        if ($relativePath !== '' && Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }

    /**
     * Lấy danh sách tin tức công nghệ mới nhất cho slider trang chủ (ưu tiên DB quản trị, fallback RSS config & bài nội bộ).
     *
     * @return array{
     *     source: string,
     *     updated_at: string,
     *     items: array<int, array{
     *         id?: int,
     *         is_pinned?: bool,
     *         title: string,
     *         excerpt: string,
     *         url: string,
     *         image: string,
     *         source: string,
     *         category_label: string,
     *         published_at: string,
     *         is_external: bool
     *     }>
     * }
     */
    public function latest(int $limit = 9): array
    {
        $safeLimit = max(3, min(15, $limit));
        $ttlMinutes = max(1, (int) config('services.tech_news.cache_ttl_minutes', 15));
        $version = self::cacheVersion();
        $cacheKey = "tech_news_feed_v2_v{$version}_{$safeLimit}";

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached['items'])) {
            return $cached;
        }

        if ($this->hasDatabaseTables()) {
            $hasManagedSources = TechNewsSource::query()->exists();

            if ($hasManagedSources && $this->shouldAutoSyncSources($ttlMinutes)) {
                Cache::put('tech_news_auto_sync_cooldown', true, now()->addMinutes($ttlMinutes));
                $this->syncFromSources();
            }

            $dbExternalArticles = TechArticle::query()
                ->external()
                ->active()
                ->orderedForShowcase()
                ->limit($safeLimit)
                ->get();

            if ($dbExternalArticles->isNotEmpty()) {
                $payload = [
                    'source' => 'live',
                    'updated_at' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y'),
                    'items' => $dbExternalArticles->map(fn (TechArticle $article): array => $this->formatDatabaseArticle($article))->values()->all(),
                ];

                Cache::put($cacheKey, $payload, now()->addMinutes($ttlMinutes));

                return $payload;
            }

            $hasAnyExternalEver = TechArticle::withTrashed()->external()->exists();

            if ($hasManagedSources) {
                if (! $hasAnyExternalEver) {
                    $liveItems = $this->fetchFromDatabaseSources($safeLimit);
                    if ($liveItems !== []) {
                        $payload = [
                            'source' => 'live',
                            'updated_at' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y'),
                            'items' => $liveItems,
                        ];

                        Cache::put($cacheKey, $payload, now()->addMinutes($ttlMinutes));

                        return $payload;
                    }
                }

                return [
                    'source' => 'fallback',
                    'updated_at' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y'),
                    'items' => $this->fallbackArticles($safeLimit),
                ];
            }
        }

        $liveItems = $this->fetchFromConfigFeeds($safeLimit);

        if ($liveItems !== []) {
            $payload = [
                'source' => 'live',
                'updated_at' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y'),
                'items' => $liveItems,
            ];

            Cache::put($cacheKey, $payload, now()->addMinutes($ttlMinutes));

            return $payload;
        }

        $fallbackPayload = [
            'source' => 'fallback',
            'updated_at' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y'),
            'items' => $this->fallbackArticles($safeLimit),
        ];

        Cache::put($cacheKey, $fallbackPayload, now()->addMinutes(min(5, $ttlMinutes)));

        return $fallbackPayload;
    }

    /**
     * Đồng bộ tin tức từ các nguồn RSS trong CSDL, bảo vệ các bài đã bị sửa tay hoặc xóa mềm.
     *
     * @return array{
     *     sources_checked: int,
     *     created: int,
     *     updated: int,
     *     skipped: int,
     *     failed: int,
     *     errors: array<int, string>
     * }
     */
    public function syncFromSources(?int $sourceId = null, int $maxItemsPerSource = 12): array
    {
        $summary = [
            'sources_checked' => 0,
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        if (! $this->hasDatabaseTables()) {
            return $summary;
        }

        $query = TechNewsSource::query()
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($sourceId !== null) {
            $query->whereKey($sourceId);
        } else {
            $query->active();
        }

        $sources = $query->get();

        foreach ($sources as $source) {
            $summary['sources_checked']++;

            if (! $this->isSafeHttpUrl((string) $source->feed_url)) {
                $errorMsg = 'URL nguồn RSS không hợp lệ hoặc không thuộc HTTP/HTTPS.';
                $source->forceFill([
                    'last_synced_at' => now(),
                    'last_sync_status' => 'failed',
                    'last_sync_count' => 0,
                    'last_error' => $errorMsg,
                ])->saveQuietly();

                $summary['failed']++;
                $summary['errors'][] = "{$source->name}: {$errorMsg}";

                continue;
            }

            try {
                $response = Http::timeout(6)
                    ->connectTimeout(4)
                    ->withHeaders([
                        'Accept' => 'application/rss+xml, application/xml, text/xml;q=0.9, */*;q=0.8',
                        'User-Agent' => 'D&DTechStore/1.0 (+https://localhost)',
                    ])
                    ->get((string) $source->feed_url);

                if (! $response->successful()) {
                    $errorMsg = "HTTP {$response->status()} khi tải nguồn RSS.";
                    $source->forceFill([
                        'last_synced_at' => now(),
                        'last_sync_status' => 'failed',
                        'last_sync_count' => 0,
                        'last_error' => $errorMsg,
                    ])->saveQuietly();

                    $summary['failed']++;
                    $summary['errors'][] = "{$source->name}: {$errorMsg}";

                    continue;
                }

                $categoryLabel = trim((string) ($source->default_category_label ?: 'TIN CÔNG NGHỆ')) ?: 'TIN CÔNG NGHỆ';
                $parsed = $this->parseRssItems(
                    $response->body(),
                    (string) $source->name,
                    $maxItemsPerSource,
                    $categoryLabel,
                    includeMeta: true
                );

                foreach ($parsed as $item) {
                    $urlHash = TechArticle::computeExternalUrlHash($item['url']);
                    if ($urlHash === null) {
                        continue;
                    }

                    $existing = TechArticle::withTrashed()
                        ->where('external_url_hash', $urlHash)
                        ->first();

                    $publishedAt = $this->parseCarbonOrNull($item['raw_pub_date'] ?? '') ?? now('Asia/Ho_Chi_Minh');

                    if ($existing !== null) {
                        if ($existing->trashed() || $existing->is_manually_edited) {
                            $summary['skipped']++;

                            continue;
                        }

                        $existing->forceFill([
                            'source_id' => $source->id,
                            'source_name' => (string) $source->name,
                            'title' => (string) $item['title'],
                            'excerpt' => (string) $item['excerpt'],
                            'category_label' => $categoryLabel,
                            'image_url' => (string) $item['image'],
                            'published_at' => $publishedAt,
                        ])->saveQuietly();

                        $summary['updated']++;

                        continue;
                    }

                    $article = new TechArticle([
                        'article_type' => TechArticle::TYPE_EXTERNAL,
                        'source_id' => $source->id,
                        'source_name' => (string) $source->name,
                        'external_url' => (string) $item['url'],
                        'external_url_hash' => $urlHash,
                        'title' => (string) $item['title'],
                        'excerpt' => (string) $item['excerpt'],
                        'topic' => 'news',
                        'category_label' => $categoryLabel,
                        'image_url' => (string) $item['image'],
                        'is_pinned' => false,
                        'is_active' => true,
                        'is_manually_edited' => false,
                        'sort_order' => 0,
                        'published_at' => $publishedAt,
                    ]);
                    $article->saveQuietly();

                    $summary['created']++;
                }

                $source->forceFill([
                    'last_synced_at' => now(),
                    'last_sync_status' => 'success',
                    'last_sync_count' => count($parsed),
                    'last_error' => null,
                ])->saveQuietly();
            } catch (Throwable $e) {
                $errorMsg = Str::limit($e->getMessage(), 450);
                $source->forceFill([
                    'last_synced_at' => now(),
                    'last_sync_status' => 'failed',
                    'last_sync_count' => 0,
                    'last_error' => $errorMsg,
                ])->saveQuietly();

                $summary['failed']++;
                $summary['errors'][] = "{$source->name}: {$errorMsg}";

                Log::warning('[tech-news:sync] Lỗi đồng bộ nguồn RSS.', [
                    'source_id' => $source->id,
                    'source_name' => $source->name,
                    'error' => $errorMsg,
                ]);
            }
        }

        if ($summary['sources_checked'] > 0) {
            self::clearCache();
            TechCornerService::clearCache();
        }

        return $summary;
    }

    /**
     * Chuyển đổi các bài viết biên tập của Góc công nghệ sang cùng cấu trúc dữ liệu slider.
     *
     * @return array<int, array{
     *     title: string,
     *     excerpt: string,
     *     url: string,
     *     image: string,
     *     source: string,
     *     category_label: string,
     *     published_at: string,
     *     is_external: bool
     * }>
     */
    public function fallbackArticles(int $limit = 6): array
    {
        return collect($this->techCornerService->shopArticles())
            ->take($limit)
            ->map(function (array $article): array {
                return [
                    'title' => (string) $article['title'],
                    'excerpt' => (string) $article['excerpt'],
                    'url' => route('tech-corner.show', (string) $article['slug']),
                    'image' => asset(ltrim((string) $article['image'], '/')),
                    'source' => (string) ($article['source_name'] ?? 'Góc công nghệ D&D'),
                    'category_label' => (string) $article['category_label'],
                    'published_at' => (string) ($article['read_time'] ?? '4 phút đọc').' • '.(string) ($article['tag_label'] ?? 'Góc công nghệ'),
                    'is_external' => false,
                ];
            })
            ->values()
            ->all();
    }

    public function isSafeHttpUrl(string $url): bool
    {
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }

    protected function hasDatabaseTables(): bool
    {
        return Schema::hasTable('tech_news_sources') && Schema::hasTable('tech_articles');
    }

    protected function shouldAutoSyncSources(int $ttlMinutes): bool
    {
        if (Cache::has('tech_news_auto_sync_cooldown')) {
            return false;
        }

        $staleBefore = now()->subMinutes($ttlMinutes);

        return TechNewsSource::query()
            ->active()
            ->where(function ($query) use ($staleBefore): void {
                $query->whereNull('last_synced_at')
                    ->orWhere('last_synced_at', '<=', $staleBefore);
            })
            ->exists();
    }

    /**
     * @return array{
     *     id: int,
     *     is_pinned: bool,
     *     title: string,
     *     excerpt: string,
     *     url: string,
     *     image: string,
     *     source: string,
     *     category_label: string,
     *     published_at: string,
     *     is_external: bool
     * }
     */
    protected function formatDatabaseArticle(TechArticle $article): array
    {
        $url = trim((string) ($article->external_url ?? ''));
        $safeUrl = $this->isSafeHttpUrl($url) ? $url : '#tech-corner';

        return [
            'id' => (int) $article->id,
            'is_pinned' => (bool) $article->is_pinned,
            'title' => (string) $article->title,
            'excerpt' => (string) ($article->excerpt ?? ''),
            'url' => $safeUrl,
            'image' => $article->resolvedImageUrl(),
            'source' => (string) ($article->source_name ?: 'Tin công nghệ'),
            'category_label' => (string) ($article->category_label ?: 'TIN CÔNG NGHỆ'),
            'published_at' => $article->published_at
                ? $article->published_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y • H:i')
                : 'Vừa cập nhật',
            'is_external' => true,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchFromDatabaseSources(int $limit): array
    {
        $feeds = TechNewsSource::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (TechNewsSource $source): array => [
                'name' => $source->name,
                'url' => $source->feed_url,
                'category_label' => $source->default_category_label ?: 'TIN CÔNG NGHỆ',
            ])
            ->all();

        return $this->fetchFromFeedList($feeds, $limit);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchFromConfigFeeds(int $limit): array
    {
        $feeds = config('services.tech_news.feeds', []);

        return is_array($feeds) ? $this->fetchFromFeedList($feeds, $limit) : [];
    }

    /**
     * Tải tin tức công nghệ từ danh sách nguồn RSS cho trước.
     *
     * @param  array<int, array<string, mixed>>  $feeds
     * @return array<int, array<string, mixed>>
     */
    protected function fetchFromFeedList(array $feeds, int $limit): array
    {
        $collected = [];
        $seenUrls = [];

        foreach ($feeds as $feed) {
            if (count($collected) >= $limit) {
                break;
            }

            $feedUrl = is_array($feed) ? (string) ($feed['url'] ?? '') : '';
            $feedName = is_array($feed) ? (string) ($feed['name'] ?? 'Tin công nghệ') : 'Tin công nghệ';
            $categoryLabel = is_array($feed) ? (string) ($feed['category_label'] ?? 'TIN CÔNG NGHỆ') : 'TIN CÔNG NGHỆ';

            if (! $this->isSafeHttpUrl($feedUrl)) {
                continue;
            }

            try {
                $response = Http::timeout(4)
                    ->connectTimeout(3)
                    ->withHeaders([
                        'Accept' => 'application/rss+xml, application/xml, text/xml;q=0.9, */*;q=0.8',
                        'User-Agent' => 'D&DTechStore/1.0 (+https://localhost)',
                    ])
                    ->get($feedUrl);

                if (! $response->successful()) {
                    continue;
                }

                $parsed = $this->parseRssItems(
                    $response->body(),
                    $feedName,
                    $limit - count($collected),
                    $categoryLabel
                );

                foreach ($parsed as $item) {
                    if (isset($seenUrls[$item['url']])) {
                        continue;
                    }

                    $seenUrls[$item['url']] = true;
                    $collected[] = $item;

                    if (count($collected) >= $limit) {
                        break;
                    }
                }
            } catch (Throwable) {
                continue;
            }
        }

        return $collected;
    }

    /**
     * Phân tích nội dung XML RSS an toàn (chặn XXE với LIBXML_NONET).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function parseRssItems(
        string $xmlBody,
        string $sourceName,
        int $limit,
        string $categoryLabel = 'TIN CÔNG NGHỆ',
        bool $includeMeta = false,
    ): array {
        if (trim($xmlBody) === '') {
            return [];
        }

        $previousErrorState = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_string($xmlBody, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
            if ($xml === false || ! isset($xml->channel->item)) {
                return [];
            }

            $items = [];
            $defaultFallbackImages = [
                asset('images/blog-workspace.jpg'),
                asset('images/blog-first-laptop.jpg'),
                asset('images/blog-battery-habits.jpg'),
            ];

            foreach ($xml->channel->item as $node) {
                if (count($items) >= $limit) {
                    break;
                }

                $title = $this->cleanText((string) ($node->title ?? ''));
                $link = trim((string) ($node->link ?? ''));
                $rawDescription = (string) ($node->description ?? '');
                $rawPubDate = (string) ($node->pubDate ?? '');

                if ($title === '' || ! $this->isSafeHttpUrl($link)) {
                    continue;
                }

                $image = $this->extractImageUrl($node, $rawDescription);
                if ($image === null) {
                    $image = $defaultFallbackImages[count($items) % count($defaultFallbackImages)];
                }

                $excerpt = Str::limit($this->cleanText($rawDescription), 125);
                $publishedAt = $this->formatPublishedAt($rawPubDate);

                $row = [
                    'title' => $title,
                    'excerpt' => $excerpt !== '' ? $excerpt : 'Cập nhật tin tức công nghệ mới nhất từ '.$sourceName.'.',
                    'url' => $link,
                    'image' => $image,
                    'source' => $sourceName,
                    'category_label' => $categoryLabel,
                    'published_at' => $publishedAt,
                    'is_external' => true,
                ];

                if ($includeMeta) {
                    $row['raw_pub_date'] = $rawPubDate;
                }

                $items[] = $row;
            }

            return $items;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorState);
        }
    }

    /**
     * Trích xuất URL ảnh đại diện từ enclosure, media:content hoặc thẻ img trong description.
     */
    protected function extractImageUrl(\SimpleXMLElement $node, string $rawDescription): ?string
    {
        if (isset($node->enclosure)) {
            $enclosureUrl = trim((string) ($node->enclosure['url'] ?? ''));
            if ($this->isSafeHttpUrl($enclosureUrl)) {
                return $enclosureUrl;
            }
        }

        $mediaNamespace = $node->children('http://search.yahoo.com/mrss/');
        if (isset($mediaNamespace->content)) {
            $mediaUrl = trim((string) ($mediaNamespace->content->attributes()['url'] ?? ''));
            if ($this->isSafeHttpUrl($mediaUrl)) {
                return $mediaUrl;
            }
        }

        if (isset($mediaNamespace->thumbnail)) {
            $thumbUrl = trim((string) ($mediaNamespace->thumbnail->attributes()['url'] ?? ''));
            if ($this->isSafeHttpUrl($thumbUrl)) {
                return $thumbUrl;
            }
        }

        if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $rawDescription, $matches) === 1) {
            $imgUrl = html_entity_decode(trim($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($this->isSafeHttpUrl($imgUrl)) {
                return $imgUrl;
            }
        }

        return null;
    }

    protected function cleanText(string $value): string
    {
        $withoutScripts = (string) preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', $value);
        $decoded = html_entity_decode(strip_tags($withoutScripts), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $decoded));
    }

    protected function parseCarbonOrNull(string $rawDate): ?Carbon
    {
        if (trim($rawDate) === '') {
            return null;
        }

        try {
            return Carbon::parse($rawDate)->timezone('Asia/Ho_Chi_Minh');
        } catch (Throwable) {
            return null;
        }
    }

    protected function formatPublishedAt(string $rawDate): string
    {
        $parsed = $this->parseCarbonOrNull($rawDate);

        return $parsed !== null ? $parsed->format('d/m/Y • H:i') : 'Vừa cập nhật';
    }
}
