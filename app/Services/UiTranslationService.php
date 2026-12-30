<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class UiTranslationService
{
    private const CACHE_PREFIX = 'ui_i18n_v1';

    private string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models';

    /**
     * Dịch hàng loạt chuỗi giao diện Tiếng Việt sang Tiếng Anh có đọc/ghi cache theo lô.
     *
     * @param  list<string>  $texts
     * @return array<string, string>
     */
    public function translateBatch(array $texts, string $target = 'en'): array
    {
        if ($target !== 'en') {
            return [];
        }

        $unique = [];
        foreach ($texts as $raw) {
            if (! is_string($raw)) {
                continue;
            }
            $trimmed = trim($raw);
            if ($trimmed === '' || mb_strlen($trimmed) > 600) {
                continue;
            }
            $unique[$trimmed] = true;
        }

        $uniqueList = array_keys($unique);
        if (empty($uniqueList)) {
            return [];
        }

        // 1. Đọc toàn bộ cache chỉ bằng 1 truy vấn lô (tránh N+1 SELECT với CACHE_STORE=database)
        $keyByText = [];
        foreach ($uniqueList as $text) {
            $keyByText[$text] = $this->cacheKey($target, $text);
        }

        /** @var array<string, mixed> $cachedMap */
        $cachedMap = Cache::many(array_values($keyByText));

        $results = [];
        $missing = [];

        foreach ($uniqueList as $text) {
            $cached = $cachedMap[$keyByText[$text]] ?? null;
            if (is_string($cached) && $cached !== '') {
                $results[$text] = $cached;
            } else {
                $missing[] = $text;
            }
        }

        if (empty($missing)) {
            return $results;
        }

        $provider = strtolower(trim((string) Config::get('services.ui_translation.provider', 'gtx_first')));
        $ttlDays = max(1, (int) Config::get('services.ui_translation.cache_ttl_days', 30));
        $toCache = [];

        foreach (array_chunk($missing, 80) as $chunk) {
            $translatedChunk = $provider === 'gemini_first'
                ? $this->translateChunkGeminiFirst($chunk)
                : $this->translateChunkGtxFirst($chunk);

            foreach ($chunk as $index => $originalText) {
                $translated = $translatedChunk[$index] ?? null;

                if (is_string($translated) && trim($translated) !== '') {
                    $clean = trim($translated);
                    $results[$originalText] = $clean;
                    $toCache[$keyByText[$originalText]] = $clean;
                }
            }
        }

        if ($toCache !== []) {
            Cache::putMany($toCache, now()->addDays($ttlDays));
        }

        return $results;
    }

    /**
     * Ưu tiên Google GTX song song (~250ms), fallback sang Gemini nếu có chuỗi bị sót/lỗi.
     *
     * @param  list<string>  $chunk
     * @return array<int, string>
     */
    private function translateChunkGtxFirst(array $chunk): array
    {
        $translated = $this->translateChunkWithGoogleGtx($chunk);

        if (count($translated) >= count($chunk)) {
            return $translated;
        }

        $stillMissingIndices = [];
        $stillMissingTexts = [];

        foreach ($chunk as $index => $text) {
            if (! isset($translated[$index]) || trim((string) $translated[$index]) === '') {
                $stillMissingIndices[] = $index;
                $stillMissingTexts[] = $text;
            }
        }

        if ($stillMissingTexts !== []) {
            $geminiFallback = $this->translateChunkWithGemini($stillMissingTexts);
            foreach ($stillMissingIndices as $pos => $originalIndex) {
                if (isset($geminiFallback[$pos]) && trim($geminiFallback[$pos]) !== '') {
                    $translated[$originalIndex] = trim($geminiFallback[$pos]);
                }
            }
        }

        return $translated;
    }

    /**
     * Ưu tiên Gemini JSON mode, fallback sang Google GTX song song nếu Gemini lỗi hoặc chưa cấu hình.
     *
     * @param  list<string>  $chunk
     * @return array<int, string>
     */
    private function translateChunkGeminiFirst(array $chunk): array
    {
        $translated = $this->translateChunkWithGemini($chunk);

        if ($translated === []) {
            return $this->translateChunkWithGoogleGtx($chunk);
        }

        return $translated;
    }

    /**
     * Gọi Gemini JSON mode dịch 1 lô chuỗi ngắn sang tiếng Anh tự nhiên cho website thương mại điện tử.
     *
     * @param  list<string>  $chunk
     * @return array<int, string>
     */
    private function translateChunkWithGemini(array $chunk): array
    {
        $apiKey = (string) Config::get('services.gemini.api_key', '');
        if ($apiKey === '') {
            return [];
        }

        $inputMap = [];
        foreach (array_values($chunk) as $idx => $text) {
            $inputMap[(string) $idx] = $text;
        }

        $encodedInput = json_encode($inputMap, JSON_UNESCAPED_UNICODE);
        if ($encodedInput === false) {
            return [];
        }

        $prompt = <<<PROMPT
You are a professional UI/UX translator for an electronics e-commerce store named "D&D" (D&D Store).
Translate every Vietnamese value in the JSON object below into crisp, natural, concise English suitable for website UI, navigation, e-commerce banners, product labels, and admin panels.

STRICT RULES:
1. Return ONLY a valid JSON object with the EXACT same string keys ("0", "1", ...).
2. Keep brand names, product models, SKUs, coupon codes, URLs, emails, numbers, and currency symbols (đ, VNĐ, K, TR) intact or naturally formatted (e.g., "500K" -> "500K", "3 Triệu" -> "3M VND").
3. Keep "D&D" and "D&D." unchanged.
4. Keep translations concise so buttons, badges, and table headers stay clean.
5. If a string is already English or a proper name, keep it as-is.

Input JSON:
{$encodedInput}
PROMPT;

        $modelsToTry = array_values(array_unique(array_filter([
            trim((string) Config::get('services.gemini.model', '')),
            trim((string) Config::get('services.gemini.fallback_model', '')),
        ])));

        if ($modelsToTry === []) {
            return [];
        }

        foreach ($modelsToTry as $modelName) {
            try {
                $url = "{$this->baseUrl}/{$modelName}:generateContent?key={$apiKey}";

                $response = Http::timeout(8)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post($url, [
                        'contents' => [
                            [
                                'parts' => [
                                    ['text' => $prompt],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.1,
                            'responseMimeType' => 'application/json',
                        ],
                    ]);

                if (! $response->successful()) {
                    $status = $response->status();
                    Log::warning("UiTranslationService: Gemini {$modelName} returned {$status}");

                    if (in_array($status, [401, 403], true)) {
                        break;
                    }

                    continue;
                }

                $rawText = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                $decoded = json_decode($rawText, true);

                if (is_array($decoded)) {
                    $output = [];
                    foreach ($decoded as $key => $value) {
                        if (is_string($value) && trim($value) !== '') {
                            $output[(int) $key] = trim($value);
                        }
                    }

                    return $output;
                }
            } catch (\Throwable $e) {
                Log::warning("UiTranslationService: Gemini {$modelName} error: {$e->getMessage()}");
            }
        }

        return [];
    }

    /**
     * Dịch nhanh hàng loạt qua Google Translate public GTX bằng Http::pool song song (~250–400ms / 80 chuỗi).
     *
     * @param  list<string>  $chunk
     * @return array<int, string>
     */
    private function translateChunkWithGoogleGtx(array $chunk): array
    {
        $output = [];
        $subChunks = array_chunk(array_values($chunk), 20);
        $joinedPayload = [];

        foreach ($subChunks as $subIndex => $subList) {
            $joinedPayload[$subIndex] = implode("\n§§§\n", $subList);
        }

        // Bắn song song tất cả các sub-chunk trong 1 lượt Http::pool duy nhất
        $poolResponses = [];
        try {
            $poolResponses = Http::pool(fn ($pool) => array_map(
                fn (string $joinedText) => $pool->timeout(5)->get('https://translate.googleapis.com/translate_a/single', [
                    'client' => 'gtx',
                    'sl' => 'vi',
                    'tl' => 'en',
                    'dt' => 't',
                    'q' => $joinedText,
                ]),
                $joinedPayload
            ));
        } catch (\Throwable $e) {
            Log::warning("UiTranslationService: Google GTX pool error: {$e->getMessage()}");
        }

        $retryItems = [];
        $offset = 0;

        foreach ($subChunks as $subIndex => $subList) {
            $response = $poolResponses[$subIndex] ?? null;
            $translatedJoined = $response instanceof Response
                ? $this->extractGoogleGtxText($response)
                : null;

            $matchedAll = false;
            if ($translatedJoined !== null) {
                $parts = preg_split('/\s*§§§\s*/u', $translatedJoined);
                if (is_array($parts) && count($parts) === count($subList)) {
                    foreach ($parts as $idx => $part) {
                        $clean = trim($part);
                        if ($clean !== '') {
                            $output[$offset + $idx] = $clean;
                        }
                    }
                    $matchedAll = true;
                }
            }

            if (! $matchedAll) {
                foreach ($subList as $idx => $singleText) {
                    $retryItems[$offset + $idx] = $singleText;
                }
            }

            $offset += count($subList);
        }

        // Nếu có nhóm bị lệch delimiter, dịch song song từng câu cho riêng phần bị sót
        if ($retryItems !== []) {
            $retryKeys = array_keys($retryItems);
            $retryTexts = array_values($retryItems);

            try {
                $singleResponses = Http::pool(fn ($pool) => array_map(
                    fn (string $singleText) => $pool->timeout(5)->get('https://translate.googleapis.com/translate_a/single', [
                        'client' => 'gtx',
                        'sl' => 'vi',
                        'tl' => 'en',
                        'dt' => 't',
                        'q' => $singleText,
                    ]),
                    $retryTexts
                ));

                foreach ($retryKeys as $pos => $origIndex) {
                    $resp = $singleResponses[$pos] ?? null;
                    if ($resp instanceof Response) {
                        $translatedSingle = $this->extractGoogleGtxText($resp);
                        if ($translatedSingle !== null) {
                            $output[$origIndex] = $translatedSingle;
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("UiTranslationService: Google GTX single fallback error: {$e->getMessage()}");
            }
        }

        return $output;
    }

    private function extractGoogleGtxText(Response $response): ?string
    {
        if (! $response->successful()) {
            return null;
        }

        $payload = $response->json();
        if (! is_array($payload) || ! isset($payload[0]) || ! is_array($payload[0])) {
            return null;
        }

        $translated = '';
        foreach ($payload[0] as $segment) {
            if (is_array($segment) && isset($segment[0]) && is_string($segment[0])) {
                $translated .= $segment[0];
            }
        }

        return trim($translated) !== '' ? trim($translated) : null;
    }

    private function cacheKey(string $target, string $text): string
    {
        return self::CACHE_PREFIX.":{$target}:".md5($text);
    }
}
