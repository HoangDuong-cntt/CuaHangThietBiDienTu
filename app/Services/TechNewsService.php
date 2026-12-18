<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class TechNewsService
{
    public function __construct(
        protected TechCornerService $techCornerService,
    ) {}

    /**
     * Lấy danh sách tin tức công nghệ mới nhất từ RSS API (có cache và fallback bài viết nội bộ).
     *
     * @return array{
     *     source: string,
     *     updated_at: string,
     *     items: array<int, array{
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
        $cacheKey = "tech_news_feed_v1_{$safeLimit}";

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached['items'])) {
            return $cached;
        }

        $liveItems = $this->fetchFromExternalFeeds($safeLimit);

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
        return collect($this->techCornerService->all())
            ->take($limit)
            ->map(function (array $article): array {
                return [
                    'title' => (string) $article['title'],
                    'excerpt' => (string) $article['excerpt'],
                    'url' => route('tech-corner.show', (string) $article['slug']),
                    'image' => asset((string) $article['image']),
                    'source' => 'Góc công nghệ D&D',
                    'category_label' => (string) $article['category_label'],
                    'published_at' => (string) $article['read_time'].' • '.(string) $article['tag_label'],
                    'is_external' => false,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Tải tin tức công nghệ từ danh sách nguồn RSS công khai đã cấu hình.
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
    protected function fetchFromExternalFeeds(int $limit): array
    {
        $feeds = config('services.tech_news.feeds', []);
        if (! is_array($feeds)) {
            return [];
        }

        $collected = [];
        $seenUrls = [];

        foreach ($feeds as $feed) {
            if (count($collected) >= $limit) {
                break;
            }

            $feedUrl = is_array($feed) ? (string) ($feed['url'] ?? '') : '';
            $feedName = is_array($feed) ? (string) ($feed['name'] ?? 'Tin công nghệ') : 'Tin công nghệ';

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

                $parsed = $this->parseRssItems($response->body(), $feedName, $limit - count($collected));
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
    protected function parseRssItems(string $xmlBody, string $sourceName, int $limit): array
    {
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

                if ($title === '' || ! $this->isSafeHttpUrl($link)) {
                    continue;
                }

                $image = $this->extractImageUrl($node, $rawDescription);
                if ($image === null) {
                    $image = $defaultFallbackImages[count($items) % count($defaultFallbackImages)];
                }

                $excerpt = Str::limit($this->cleanText($rawDescription), 125);
                $publishedAt = $this->formatPublishedAt((string) ($node->pubDate ?? ''));

                $items[] = [
                    'title' => $title,
                    'excerpt' => $excerpt !== '' ? $excerpt : 'Cập nhật tin tức công nghệ mới nhất từ '.$sourceName.'.',
                    'url' => $link,
                    'image' => $image,
                    'source' => $sourceName,
                    'category_label' => 'TIN CÔNG NGHỆ',
                    'published_at' => $publishedAt,
                    'is_external' => true,
                ];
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

    protected function formatPublishedAt(string $rawDate): string
    {
        if (trim($rawDate) === '') {
            return 'Vừa cập nhật';
        }

        try {
            return Carbon::parse($rawDate)
                ->timezone('Asia/Ho_Chi_Minh')
                ->format('d/m/Y • H:i');
        } catch (Throwable) {
            return 'Vừa cập nhật';
        }
    }

    protected function isSafeHttpUrl(string $url): bool
    {
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }
}
