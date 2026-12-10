<?php

namespace App\Services;

use App\Models\MarketingVideo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MarketingVideoService
{
    public const CACHE_KEY = 'home.marketing_videos.v1';

    /**
     * Tách mã video YouTube (11 ký tự) từ URL Shorts, Watch, youtu.be hoặc Embed.
     */
    public function extractYoutubeId(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $trimmed = trim($input);
        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F]/', $trimmed)) {
            return null;
        }

        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $trimmed)) {
            return $trimmed;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) {
            return null;
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower((string) $parts['host']);
        $allowedHosts = [
            'youtube.com',
            'www.youtube.com',
            'm.youtube.com',
            'music.youtube.com',
            'youtu.be',
            'www.youtu.be',
            'youtube-nocookie.com',
            'www.youtube-nocookie.com',
        ];
        if (! in_array($host, $allowedHosts, true)) {
            return null;
        }

        $path = trim((string) ($parts['path'] ?? ''), '/');

        if (str_contains($host, 'youtu.be')) {
            $firstSegment = explode('/', $path)[0] ?? '';

            return preg_match('/^[A-Za-z0-9_-]{11}$/', $firstSegment) ? $firstSegment : null;
        }

        if (preg_match('#^(?:shorts|embed|live|v)/([A-Za-z0-9_-]{11})(?:$|[/?])#', $path, $matches)) {
            return $matches[1];
        }

        if (! empty($parts['query'])) {
            parse_str((string) $parts['query'], $queryParams);
            $v = isset($queryParams['v']) && is_string($queryParams['v']) ? trim($queryParams['v']) : '';
            if (preg_match('/^[A-Za-z0-9_-]{11}$/', $v)) {
                return $v;
            }
        }

        return null;
    }

    /**
     * Tách Channel ID chuẩn của YouTube (dạng UC...) từ ID trực tiếp hoặc URL kênh/feed.
     */
    public function extractChannelId(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $trimmed = trim($input);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^UC[A-Za-z0-9_-]{22}$/', $trimmed)) {
            return $trimmed;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $host = strtolower((string) $parts['host']);
        if (! in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            return null;
        }

        $path = (string) ($parts['path'] ?? '');
        if (preg_match('#^/channel/(UC[A-Za-z0-9_-]{22})#', $path, $matches)) {
            return $matches[1];
        }

        if (! empty($parts['query'])) {
            parse_str((string) $parts['query'], $queryParams);
            $cid = isset($queryParams['channel_id']) && is_string($queryParams['channel_id'])
                ? trim($queryParams['channel_id'])
                : '';
            if (preg_match('/^UC[A-Za-z0-9_-]{22}$/', $cid)) {
                return $cid;
            }
        }

        return null;
    }

    /**
     * Lấy danh sách video review đang bật hiển thị trên Trang chủ (lưu plain array vào cache).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveVideos(int $limit = 12): array
    {
        if (! Schema::hasTable('marketing_videos')) {
            return [];
        }

        $cached = Cache::get(self::CACHE_KEY);

        if (! is_array($cached)) {
            $videos = MarketingVideo::query()
                ->active()
                ->with([
                    'product' => static fn ($q) => $q->where('is_active', true)->with(['images', 'variants']),
                ])
                ->limit(24)
                ->get();

            $cached = $videos->map(static function (MarketingVideo $video): array {
                $productPayload = null;
                $product = $video->product;

                if ($product !== null && (bool) $product->is_active) {
                    $defaultVariant = $product->variants->firstWhere('is_active', true) ?? $product->variants->first();
                    $currentPrice = (float) $product->current_price;
                    $productPayload = [
                        'id' => $product->id,
                        'name' => $product->name,
                        'slug' => $product->slug,
                        'image_url' => $product->images->first()?->image_url ?? '/images/placeholder.svg',
                        'price_formatted' => number_format($currentPrice, 0, ',', '.').' đ',
                        'default_variant_id' => $defaultVariant?->id,
                    ];
                }

                return [
                    'id' => $video->id,
                    'title' => $video->title,
                    'video_url' => $video->video_url,
                    'youtube_id' => $video->youtube_id,
                    'thumbnail_url' => $video->resolvedThumbnailUrl(),
                    'embed_url' => $video->embedUrl(),
                    'channel_name' => $video->channel_name ?: 'D&D Review',
                    'badge_text' => $video->badge_text ?: ($video->is_short ? 'SHORTS' : 'VIDEO'),
                    'duration_label' => $video->duration_label ?: ($video->is_short ? '0:58' : null),
                    'is_short' => (bool) $video->is_short,
                    'views_count' => (int) $video->views_count,
                    'product' => $productPayload,
                ];
            })->all();

            $ttlMinutes = max(1, (int) config('services.youtube_shorts.cache_ttl_minutes', 15));
            Cache::put(self::CACHE_KEY, $cached, now()->addMinutes($ttlMinutes));
        }

        return array_slice($cached, 0, max(1, $limit));
    }

    /**
     * Đồng bộ video mới từ Atom RSS Feed công khai của một kênh YouTube (không cần API key).
     *
     * @return array{channel_title: string, imported: int, skipped: int}
     */
    public function syncFromChannelFeed(string $channelInput, int $limit = 8): array
    {
        $channelId = $this->extractChannelId($channelInput);
        if ($channelId === null) {
            throw new \InvalidArgumentException('Channel ID không hợp lệ. Vui lòng nhập mã dạng UC... (24 ký tự) hoặc link youtube.com/channel/UC...');
        }

        $feedUrl = "https://www.youtube.com/feeds/videos.xml?channel_id={$channelId}";

        try {
            $response = Http::timeout(5)
                ->connectTimeout(3)
                ->withHeaders([
                    'Accept' => 'application/atom+xml, application/xml, text/xml;q=0.9',
                    'User-Agent' => 'D&DTechStore/1.0 (+https://localhost)',
                ])
                ->get($feedUrl);
        } catch (Throwable $e) {
            throw new \RuntimeException('Không thể kết nối tới YouTube RSS Feed: '.$e->getMessage());
        }

        if (! $response->successful()) {
            throw new \RuntimeException("YouTube RSS trả về mã lỗi HTTP {$response->status()}. Vui lòng kiểm tra lại Channel ID.");
        }

        $xmlBody = trim($response->body());
        if ($xmlBody === '') {
            throw new \RuntimeException('YouTube RSS trả về nội dung rỗng.');
        }

        $previousErrorState = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_string($xmlBody, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
            if ($xml === false) {
                throw new \RuntimeException('Không đọc được dữ liệu XML từ YouTube RSS.');
            }

            $channelTitle = trim((string) ($xml->title ?? '')) ?: 'YouTube Channel';
            $safeLimit = max(1, min(15, $limit));
            $candidates = [];

            foreach ($xml->entry ?? [] as $entry) {
                if (count($candidates) >= $safeLimit) {
                    break;
                }

                $ytNs = $entry->children('yt', true);
                $mediaNs = $entry->children('media', true);
                $videoId = trim((string) ($ytNs->videoId ?? ''));
                $title = html_entity_decode(trim((string) ($entry->title ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');

                $entryUrl = '';
                foreach ($entry->link ?? [] as $linkEl) {
                    $attrs = $linkEl->attributes();
                    if ($attrs !== null && (string) ($attrs['href'] ?? '') !== '') {
                        $entryUrl = trim((string) $attrs['href']);
                        break;
                    }
                }

                if ($videoId === '' && $entryUrl !== '') {
                    $videoId = (string) ($this->extractYoutubeId($entryUrl) ?? '');
                }

                if ($videoId === '' || ! preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) || $title === '') {
                    continue;
                }

                $thumbUrl = '';
                if (isset($mediaNs->group->thumbnail)) {
                    $thumbAttrs = $mediaNs->group->thumbnail->attributes();
                    if ($thumbAttrs !== null && (string) ($thumbAttrs['url'] ?? '') !== '') {
                        $thumbUrl = trim((string) $thumbAttrs['url']);
                    }
                }

                $authorName = trim((string) ($entry->author->name ?? '')) ?: $channelTitle;
                $resolvedLink = $entryUrl !== '' ? $entryUrl : "https://www.youtube.com/watch?v={$videoId}";

                $candidates[$videoId] = [
                    'title' => mb_substr($title, 0, 180),
                    'video_url' => $resolvedLink,
                    'youtube_id' => $videoId,
                    'thumbnail_url' => $thumbUrl !== '' ? $thumbUrl : "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg",
                    'channel_name' => mb_substr($authorName, 0, 80),
                    'is_short' => str_contains($resolvedLink, '/shorts/') || mb_stripos($title, '#shorts') !== false,
                ];
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorState);
        }

        if ($candidates === []) {
            return [
                'channel_title' => $channelTitle,
                'imported' => 0,
                'skipped' => 0,
            ];
        }

        $existingIds = MarketingVideo::query()
            ->whereIn('youtube_id', array_keys($candidates))
            ->pluck('youtube_id')
            ->all();

        $maxOrder = (int) MarketingVideo::query()->max('sort_order');
        $imported = 0;
        $skipped = 0;

        foreach ($candidates as $ytId => $row) {
            if (in_array($ytId, $existingIds, true)) {
                $skipped++;

                continue;
            }

            $maxOrder++;
            MarketingVideo::create([
                'title' => $row['title'],
                'video_url' => $row['video_url'],
                'youtube_id' => $row['youtube_id'],
                'thumbnail_url' => $row['thumbnail_url'],
                'channel_name' => $row['channel_name'],
                'badge_text' => $row['is_short'] ? 'SHORTS' : 'REVIEW',
                'is_short' => $row['is_short'],
                'source_type' => MarketingVideo::SOURCE_YOUTUBE_RSS,
                'sort_order' => $maxOrder,
                'is_active' => true,
            ]);
            $imported++;
        }

        if ($imported > 0) {
            $this->clearCache();
        }

        return [
            'channel_title' => $channelTitle,
            'imported' => $imported,
            'skipped' => $skipped,
        ];
    }

    public function storeUploadedThumbnail(UploadedFile $file): string
    {
        $path = $file->store('marketing-videos', 'public');

        return '/storage/'.$path;
    }

    public function deleteStoredThumbnail(?string $thumbnailUrl): void
    {
        if (! is_string($thumbnailUrl) || ! str_starts_with($thumbnailUrl, '/storage/marketing-videos/')) {
            return;
        }

        $relativePath = substr($thumbnailUrl, strlen('/storage/'));
        if ($relativePath !== '' && Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
