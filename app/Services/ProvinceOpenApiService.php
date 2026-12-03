<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProvinceOpenApiService
{
    private const BASE_URL = 'https://provinces.open-api.vn/api';

    private const CACHE_TTL_CATALOG_SECONDS = 604800; // 7 ngày

    private const CACHE_TTL_LOOKUP_SECONDS = 86400; // 24 giờ

    /**
     * Lấy danh sách 34 tỉnh/thành phố chuẩn mới (mô hình 2 cấp - v2).
     *
     * @return list<array<string, mixed>>
     */
    public static function getProvinces34(): array
    {
        return self::fetchCached(
            'province_open_api.v2.provinces',
            self::BASE_URL.'/v2/p/',
            self::CACHE_TTL_CATALOG_SECONDS
        );
    }

    /**
     * Lấy danh sách phường/xã thuộc một tỉnh/thành phố theo mã tỉnh (v2).
     *
     * @return list<array<string, mixed>>
     */
    public static function getWards34ByProvinceCode(int $provinceCode): array
    {
        $data = self::fetchCached(
            "province_open_api.v2.province.{$provinceCode}.wards",
            self::BASE_URL."/v2/p/{$provinceCode}?depth=2",
            self::CACHE_TTL_CATALOG_SECONDS
        );

        return isset($data['wards']) && is_array($data['wards']) ? $data['wards'] : [];
    }

    /**
     * Lấy danh sách 63 tỉnh/thành phố cũ (mô hình 3 cấp - v1).
     *
     * @return list<array<string, mixed>>
     */
    public static function getProvinces63(): array
    {
        return self::fetchCached(
            'province_open_api.v1.provinces',
            self::BASE_URL.'/v1/p/',
            self::CACHE_TTL_CATALOG_SECONDS
        );
    }

    /**
     * Lấy danh sách quận/huyện cũ thuộc một tỉnh/thành phố theo mã tỉnh (v1).
     *
     * @return list<array<string, mixed>>
     */
    public static function getDistricts63ByProvinceCode(int $provinceCode): array
    {
        $data = self::fetchCached(
            "province_open_api.v1.province.{$provinceCode}.districts",
            self::BASE_URL."/v1/p/{$provinceCode}?depth=2",
            self::CACHE_TTL_CATALOG_SECONDS
        );

        return isset($data['districts']) && is_array($data['districts']) ? $data['districts'] : [];
    }

    /**
     * Lấy danh sách phường/xã cũ thuộc một quận/huyện theo mã huyện (v1).
     *
     * @return list<array<string, mixed>>
     */
    public static function getWards63ByDistrictCode(int $districtCode): array
    {
        $data = self::fetchCached(
            "province_open_api.v1.district.{$districtCode}.wards",
            self::BASE_URL."/v1/d/{$districtCode}?depth=2",
            self::CACHE_TTL_CATALOG_SECONDS
        );

        return isset($data['wards']) && is_array($data['wards']) ? $data['wards'] : [];
    }

    /**
     * Tra cứu phường/xã mới (v2) từ tên hoặc mã phường/xã cũ (v1).
     *
     * @return list<array<string, mixed>>
     */
    public static function lookupWardFromLegacy(string $legacyName, ?int $legacyCode = null): array
    {
        $query = [];
        if ($legacyCode !== null && $legacyCode > 0) {
            $query['legacy_code'] = $legacyCode;
            $cacheKey = "province_open_api.v2.from_legacy.code.{$legacyCode}";
        } else {
            $cleanName = trim($legacyName);
            if ($cleanName === '') {
                return [];
            }
            $query['legacy_name'] = $cleanName;
            $cacheKey = 'province_open_api.v2.from_legacy.name.'.md5(mb_strtolower($cleanName));
        }

        return self::fetchCached(
            $cacheKey,
            self::BASE_URL.'/v2/w/from-legacy/',
            self::CACHE_TTL_LOOKUP_SECONDS,
            $query
        );
    }

    /**
     * Tìm tên tỉnh v2 (34 tỉnh) theo mã tỉnh.
     */
    public static function findProvince34NameByCode(int $code): ?string
    {
        foreach (self::getProvinces34() as $province) {
            if ((int) ($province['code'] ?? 0) === $code && ! empty($province['name'])) {
                return (string) $province['name'];
            }
        }

        return null;
    }

    /**
     * Tìm mã tỉnh v2 (34 tỉnh) theo tên tỉnh đã chuẩn hóa.
     */
    public static function findProvince34CodeByName(string $normalizedProvinceName): ?int
    {
        $targetSlug = VietnamAddressService::toSlug($normalizedProvinceName);
        if ($targetSlug === '') {
            return null;
        }

        foreach (self::getProvinces34() as $province) {
            $name = (string) ($province['name'] ?? '');
            if ($name === $normalizedProvinceName || VietnamAddressService::toSlug($name) === $targetSlug) {
                return isset($province['code']) ? (int) $province['code'] : null;
            }
        }

        return null;
    }

    /**
     * Gọi HTTP GET tới Province Open API theo cơ chế 3 lớp:
     * 1. Đọc từ Cache.
     * 2. Gọi API nguồn (timeout 15s, retry 2 lần) -> lưu cả Cache và file snapshot trong storage.
     * 3. Fallback đọc lại file snapshot nếu mất mạng / API timeout / lỗi.
     *
     * @param  array<string, scalar>  $query
     * @return array<mixed>
     */
    private static function fetchCached(string $cacheKey, string $url, int $ttlSeconds, array $query = []): array
    {
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        $snapshotPath = 'locations/'.preg_replace('/[^a-zA-Z0-9._-]/', '_', $cacheKey).'.json';

        try {
            $response = Http::timeout(15)
                ->retry(2, 300, throw: false)
                ->acceptJson()
                ->get($url, $query);

            if ($response->successful()) {
                $json = $response->json();
                if (is_array($json) && $json !== []) {
                    Cache::put($cacheKey, $json, $ttlSeconds);
                    self::saveSnapshot($snapshotPath, $json);

                    return $json;
                }
            } else {
                Log::warning('ProvinceOpenApiService: API trả về lỗi HTTP.', [
                    'url' => $url,
                    'status' => $response->status(),
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('ProvinceOpenApiService: Không thể kết nối tới API.', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
        }

        // Fallback lớp 3: Đọc từ snapshot đã lưu trên ổ đĩa nếu API lỗi/offline
        $snapshot = self::readSnapshot($snapshotPath);
        if ($snapshot !== []) {
            Cache::put($cacheKey, $snapshot, 3600);

            return $snapshot;
        }

        return [];
    }

    /**
     * Lưu bản sao dữ liệu JSON xuống local storage để phòng trường hợp offline/timeout.
     *
     * @param  array<mixed>  $data
     */
    private static function saveSnapshot(string $path, array $data): void
    {
        try {
            $encoded = json_encode($data, JSON_UNESCAPED_UNICODE);
            if (is_string($encoded)) {
                Storage::disk('local')->put($path, $encoded);
            }
        } catch (Throwable) {
            // Bỏ qua nếu không ghi được file snapshot
        }
    }

    /**
     * Đọc lại bản sao dữ liệu JSON từ local storage.
     *
     * @return array<mixed>
     */
    private static function readSnapshot(string $path): array
    {
        try {
            if (! Storage::disk('local')->exists($path)) {
                return [];
            }

            $raw = Storage::disk('local')->get($path);
            if (! is_string($raw) || $raw === '') {
                return [];
            }

            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : [];
        } catch (Throwable) {
            return [];
        }
    }
}
