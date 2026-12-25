<?php

namespace App\Services\Catalog;

use DOMDocument;
use DOMXPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class JsonLdProductScraper
{
    private const DEFAULT_USER_AGENT = 'SmartTechCatalogImporter/1.0 (+public-metadata-reader)';

    private const BLOCKED_STATUS_CODES = [403, 429, 503];

    /**
     * Scrape a single publicly accessible product URL via JSON-LD or OpenGraph metadata.
     * Refuses to bypass anti-bot/CAPTCHA challenges and fails gracefully on blocked responses.
     *
     * @return array<string, mixed>
     */
    public function scrape(string $url, ?string $defaultCategorySlug = null, int $timeoutSeconds = 15): array
    {
        $url = trim($url);
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new RuntimeException("URL không hợp lệ: {$url}");
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException("Chỉ hỗ trợ URL http/https: {$url}");
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => self::DEFAULT_USER_AGENT,
                'Accept' => 'text/html,application/xhtml+xml,application/json;q=0.9',
                'Accept-Language' => 'vi-VN,vi;q=0.9,en;q=0.8',
            ])
                ->timeout($timeoutSeconds)
                ->connectTimeout(min(10, $timeoutSeconds))
                ->get($url);
        } catch (ConnectionException $exception) {
            throw new RuntimeException("Không thể kết nối tới {$url}: {$exception->getMessage()}", previous: $exception);
        }

        $status = $response->status();
        if (in_array($status, self::BLOCKED_STATUS_CODES, true)) {
            throw new RuntimeException("Nguồn từ chối truy cập (HTTP {$status}) tại {$url}. Đã dừng an toàn để tránh vượt giới hạn/anti-bot.");
        }

        if (! $response->successful()) {
            throw new RuntimeException("Không thể tải trang {$url} (HTTP {$status}).");
        }

        $html = $response->body();
        if ($this->looksLikeChallengePage($html)) {
            throw new RuntimeException("Phát hiện trang xác minh/anti-bot tại {$url}. Công cụ không vượt CAPTCHA/challenge.");
        }

        $parsed = $this->parseHtml($html, $url, $defaultCategorySlug);
        if (($parsed['name'] ?? '') === '') {
            throw new RuntimeException("Không tìm thấy dữ liệu sản phẩm (JSON-LD/OpenGraph) tại {$url}.");
        }

        return $parsed;
    }

    /**
     * Parse product metadata from raw HTML content.
     *
     * @return array<string, mixed>
     */
    public function parseHtml(string $html, string $sourceUrl = '', ?string $defaultCategorySlug = null): array
    {
        $jsonLdProduct = $this->extractJsonLdProduct($html);
        $openGraph = $this->extractOpenGraph($html);

        $name = trim((string) ($jsonLdProduct['name'] ?? $openGraph['og:title'] ?? ''));
        $description = trim(strip_tags((string) ($jsonLdProduct['description'] ?? $openGraph['og:description'] ?? '')));
        $sku = trim((string) ($jsonLdProduct['sku'] ?? $jsonLdProduct['mpn'] ?? ''));

        $brandName = $this->extractBrandName($jsonLdProduct['brand'] ?? null);
        $price = $this->extractPrice($jsonLdProduct, $openGraph);
        $images = $this->extractImages($jsonLdProduct, $openGraph);

        $slug = $name !== '' ? Str::slug($name) : '';

        return array_filter([
            'name' => $name,
            'slug' => $slug !== '' ? $slug : null,
            'sku_master' => $sku !== '' ? strtoupper($sku) : null,
            'brand' => $brandName,
            'category' => $defaultCategorySlug,
            'base_price' => $price,
            'description' => $description !== '' ? $description : null,
            'images' => $images,
            'source_url' => $sourceUrl !== '' ? $sourceUrl : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== [] && $value !== '');
    }

    /**
     * @return array<string, mixed>
     */
    private function extractJsonLdProduct(string $html): array
    {
        preg_match_all('/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches);

        foreach ($matches[1] as $rawJson) {
            $decoded = json_decode(trim($rawJson), true);
            if (! is_array($decoded)) {
                continue;
            }

            $product = $this->findProductNode($decoded);
            if ($product !== null) {
                return $product;
            }
        }

        return [];
    }

    /**
     * @param  array<mixed>  $node
     * @return array<string, mixed>|null
     */
    private function findProductNode(array $node): ?array
    {
        $type = $node['@type'] ?? null;
        if ($type === 'Product' || (is_array($type) && in_array('Product', $type, true))) {
            return $node;
        }

        if (isset($node['@graph']) && is_array($node['@graph'])) {
            foreach ($node['@graph'] as $item) {
                if (is_array($item)) {
                    $found = $this->findProductNode($item);
                    if ($found !== null) {
                        return $found;
                    }
                }
            }
        }

        if (array_is_list($node)) {
            foreach ($node as $item) {
                if (is_array($item)) {
                    $found = $this->findProductNode($item);
                    if ($found !== null) {
                        return $found;
                    }
                }
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function extractOpenGraph(string $html): array
    {
        $meta = [];

        $previousUseErrors = libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseErrors);

        if (! $loaded) {
            return $meta;
        }

        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//meta[@property or @name]');
        if ($nodes === false) {
            return $meta;
        }

        foreach ($nodes as $node) {
            $key = strtolower(trim($node->getAttribute('property') ?: $node->getAttribute('name')));
            $content = trim($node->getAttribute('content'));
            if ($key !== '' && $content !== '' && ! isset($meta[$key])) {
                $meta[$key] = $content;
            }
        }

        return $meta;
    }

    private function extractBrandName(mixed $brand): ?string
    {
        if (is_string($brand) && trim($brand) !== '') {
            return trim($brand);
        }

        if (is_array($brand) && is_string($brand['name'] ?? null) && trim($brand['name']) !== '') {
            return trim($brand['name']);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $jsonLd
     * @param  array<string, string>  $openGraph
     */
    private function extractPrice(array $jsonLd, array $openGraph): ?float
    {
        $offers = $jsonLd['offers'] ?? null;
        if (is_array($offers)) {
            $offerNode = array_is_list($offers) ? ($offers[0] ?? []) : $offers;
            if (is_array($offerNode)) {
                $raw = $offerNode['price'] ?? $offerNode['lowPrice'] ?? null;
                $parsed = $this->normalizePrice($raw);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
        }

        return $this->normalizePrice($openGraph['product:price:amount'] ?? null);
    }

    private function normalizePrice(mixed $raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_int($raw) || is_float($raw)) {
            return $raw > 0 ? (float) $raw : null;
        }

        if (! is_string($raw)) {
            return null;
        }

        $cleaned = preg_replace('/[^\d.,]/', '', trim($raw)) ?? '';
        if ($cleaned === '') {
            return null;
        }

        if (str_contains($cleaned, '.') && str_contains($cleaned, ',')) {
            $cleaned = str_replace('.', '', $cleaned);
            $cleaned = str_replace(',', '.', $cleaned);
        } elseif (substr_count($cleaned, '.') > 1) {
            $cleaned = str_replace('.', '', $cleaned);
        } elseif (substr_count($cleaned, ',') > 1) {
            $cleaned = str_replace(',', '', $cleaned);
        } elseif (preg_match('/^\d{1,3}([.,]\d{3})$/', $cleaned) === 1) {
            $cleaned = str_replace(['.', ','], '', $cleaned);
        } else {
            $cleaned = str_replace(',', '.', $cleaned);
        }

        $value = (float) $cleaned;

        return $value > 0 ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $jsonLd
     * @param  array<string, string>  $openGraph
     * @return list<string>
     */
    private function extractImages(array $jsonLd, array $openGraph): array
    {
        $candidates = [];
        $rawImage = $jsonLd['image'] ?? null;

        if (is_string($rawImage)) {
            $candidates[] = $rawImage;
        } elseif (is_array($rawImage)) {
            foreach ($rawImage as $item) {
                if (is_string($item)) {
                    $candidates[] = $item;
                } elseif (is_array($item) && is_string($item['url'] ?? null)) {
                    $candidates[] = $item['url'];
                }
            }
        }

        if (isset($openGraph['og:image'])) {
            $candidates[] = $openGraph['og:image'];
        }

        $unique = [];
        foreach ($candidates as $candidate) {
            $trimmed = trim($candidate);
            if ($trimmed !== '' && filter_var($trimmed, FILTER_VALIDATE_URL) && ! in_array($trimmed, $unique, true)) {
                $unique[] = $trimmed;
            }
        }

        return $unique;
    }

    private function looksLikeChallengePage(string $html): bool
    {
        $lower = strtolower($html);

        return str_contains($lower, 'cf-challenge')
            || str_contains($lower, 'just a moment...')
            || str_contains($lower, 'cf-turnstile')
            || str_contains($lower, 'g-recaptcha')
            || str_contains($lower, 'h-captcha');
    }
}
