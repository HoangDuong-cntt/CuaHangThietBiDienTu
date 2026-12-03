<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserAddress;

class VietnamAddressService
{
    /**
     * Danh sách 34 tỉnh thành chuẩn.
     */
    public static array $official34Provinces = [
        'Thành phố Hà Nội',
        'Tỉnh Cao Bằng',
        'Tỉnh Tuyên Quang',
        'Tỉnh Điện Biên',
        'Tỉnh Lai Châu',
        'Tỉnh Sơn La',
        'Tỉnh Lào Cai',
        'Tỉnh Thái Nguyên',
        'Tỉnh Lạng Sơn',
        'Tỉnh Quảng Ninh',
        'Tỉnh Bắc Ninh',
        'Tỉnh Phú Thọ',
        'Thành phố Hải Phòng',
        'Tỉnh Hưng Yên',
        'Tỉnh Ninh Bình',
        'Tỉnh Thanh Hóa',
        'Tỉnh Nghệ An',
        'Tỉnh Hà Tĩnh',
        'Tỉnh Quảng Trị',
        'Thành phố Huế',
        'Thành phố Đà Nẵng',
        'Tỉnh Quảng Ngãi',
        'Tỉnh Gia Lai',
        'Tỉnh Khánh Hòa',
        'Tỉnh Đắk Lắk',
        'Tỉnh Lâm Đồng',
        'Tỉnh Đồng Nai',
        'Thành phố Hồ Chí Minh',
        'Tỉnh Tây Ninh',
        'Tỉnh Đồng Tháp',
        'Tỉnh Vĩnh Long',
        'Tỉnh An Giang',
        'Thành phố Cần Thơ',
        'Tỉnh Cà Mau',
    ];

    /**
     * Chuẩn hóa chuỗi địa danh sang dạng slug không dấu, không tiền tố hành chính để so khớp.
     */
    public static function toSlug(string $str): string
    {
        $str = mb_strtolower(trim($str), 'UTF-8');
        $str = str_replace(['’', '‘', '`', '\'', '-'], ' ', $str);

        $viet = [
            'a' => 'á|à|ả|ã|ạ|ă|ắ|ặ|ằ|ẳ|ẵ|â|ấ|ầ|ẩ|ẫ|ậ',
            'd' => 'đ',
            'e' => 'é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ',
            'i' => 'í|ì|ỉ|ĩ|ị',
            'o' => 'ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ',
            'u' => 'ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự',
            'y' => 'ý|ỳ|ỷ|ỹ|ỵ',
        ];
        foreach ($viet as $non => $patterns) {
            $str = (string) preg_replace("/($patterns)/iu", $non, $str);
        }

        // Loại bỏ tiền tố hành chính cả có dấu lẫn không dấu (xã, phường, thị trấn, p., x., q., h., tp., tt.,...)
        $str = (string) preg_replace('/^(xa|phuong|thi tran|thi xa|quan|huyen|thanh pho|tp|tt|tinh|p|x|q|h)\.?\s+/i', '', trim($str));

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $str));
    }

    /**
     * Chuẩn hóa tên tỉnh thành về dạng chuẩn trong 34 Tỉnh Thành (không dùng bảng mapping 63->34 tĩnh).
     */
    public static function normalizeTo34(string $provinceName): string
    {
        $clean = trim($provinceName);
        if ($clean === '') {
            return '';
        }

        if (in_array($clean, self::$official34Provinces, true)) {
            return $clean;
        }

        $inputSlug = self::toSlug($clean);
        foreach (self::$official34Provinces as $official) {
            if (self::toSlug($official) === $inputSlug) {
                return $official;
            }
        }

        return $clean;
    }

    /**
     * Quy đổi cả tỉnh và xã/phường cũ sang chuẩn 34 Tỉnh Thành qua Province Open API.
     *
     * @return array{province: string, ward: string}
     */
    protected static function resolveProvinceAndWardTo34(
        string $province,
        ?string $ward,
        ?int $legacyWardCode = null
    ): array {
        $normProvince = self::normalizeTo34($province);
        $wardClean = trim((string) $ward);

        if ($wardClean === '') {
            return ['province' => $normProvince, 'ward' => ''];
        }

        $wardSlug = self::toSlug($wardClean);
        $isOfficialProvince = in_array($normProvince, self::$official34Provinces, true);
        $targetProvinceCode = $isOfficialProvince
            ? ProvinceOpenApiService::findProvince34CodeByName($normProvince)
            : null;

        // 1. Tra cứu xã/phường mới từ API /api/v2/w/from-legacy/
        $legacyMatches = ProvinceOpenApiService::lookupWardFromLegacy($wardClean, $legacyWardCode);
        if ($legacyMatches === [] && $legacyWardCode !== null) {
            $legacyMatches = ProvinceOpenApiService::lookupWardFromLegacy($wardClean);
        }

        foreach ($legacyMatches as $match) {
            $newWard = $match['ward'] ?? null;
            if (! is_array($newWard) || empty($newWard['name'])) {
                continue;
            }

            $matchedProvinceCode = (int) ($newWard['province_code'] ?? 0);

            if ($targetProvinceCode !== null && $matchedProvinceCode === $targetProvinceCode) {
                return ['province' => $normProvince, 'ward' => (string) $newWard['name']];
            }

            if (! $isOfficialProvince && $matchedProvinceCode > 0) {
                $resolvedProvince = ProvinceOpenApiService::findProvince34NameByCode($matchedProvinceCode);
                if ($resolvedProvince !== null) {
                    return ['province' => $resolvedProvince, 'ward' => (string) $newWard['name']];
                }
            }
        }

        // 2. Nếu chưa khớp, kiểm tra trực tiếp trong danh sách phường/xã chuẩn của tỉnh 34 mới
        if ($targetProvinceCode !== null) {
            foreach (ProvinceOpenApiService::getWards34ByProvinceCode($targetProvinceCode) as $w34) {
                $wName = (string) ($w34['name'] ?? '');
                if ($wName !== '' && self::toSlug($wName) === $wardSlug) {
                    return ['province' => $normProvince, 'ward' => $wName];
                }
            }
        }

        return ['province' => $normProvince, 'ward' => $wardClean];
    }

    /**
     * Quy đổi xã/phường cũ sang xã/phường chuẩn mới sau sáp nhập trong 34 Tỉnh Thành qua Province Open API.
     */
    public static function resolveWardTo34(
        string $normProvince,
        ?string $ward,
        ?string $district = null,
        ?int $legacyWardCode = null
    ): string {
        return self::resolveProvinceAndWardTo34($normProvince, $ward, $legacyWardCode)['ward'];
    }

    /**
     * Chuyển đổi một địa chỉ cụ thể từ chuẩn 63 tỉnh sang chuẩn 34 tỉnh.
     * Tự động lược bỏ cấp quận/huyện (mô hình 2 cấp) và quy đổi xã/phường sáp nhập.
     *
     * @return array{
     *     original: array{province: string, district: string, ward: string, street_address: string, full_address: string},
     *     converted: array{province: string, district: string, ward: string, street_address: string, full_address: string, is_changed: bool, note: string}
     * }
     */
    public static function convert63To34(
        ?string $province,
        ?string $district = null,
        ?string $ward = null,
        ?string $street = null,
        ?int $legacyWardCode = null
    ): array {
        $provClean = trim((string) $province);
        $distClean = trim((string) $district);
        $wardClean = trim((string) $ward);
        $streetClean = trim((string) $street);

        $resolved = self::resolveProvinceAndWardTo34($provClean, $wardClean, $legacyWardCode);
        $normProvince = $resolved['province'];
        $newWard = $resolved['ward'];

        $origParts = array_values(array_unique(array_filter([$streetClean, $wardClean, $distClean, $provClean])));
        $origFull = implode(', ', $origParts);

        // Chuẩn 34 tỉnh thành theo mô hình 2 cấp (Tỉnh -> Xã/Phường)
        $newDistrict = $normProvince;
        $newStreet = $streetClean;

        $newParts = array_filter([$newStreet, $newWard, $normProvince]);
        $newFull = implode(', ', $newParts);

        $isProvinceChanged = ($provClean !== $normProvince && ! empty($provClean));
        $isDistrictEliminated = ($distClean !== $normProvince && ! empty($distClean));
        $isWardChanged = ($wardClean !== $newWard && ! empty($wardClean));

        $isChanged = $isProvinceChanged || $isDistrictEliminated || $isWardChanged;

        $notes = [];
        if ($isProvinceChanged) {
            $notes[] = "Quy đổi tỉnh sang [{$normProvince}]";
        }
        if ($isWardChanged) {
            $notes[] = "Quy đổi xã/phường từ [{$wardClean}] sang [{$newWard}]";
        }
        if ($isDistrictEliminated && ! $isProvinceChanged && ! $isWardChanged) {
            $notes[] = 'Đơn giản hóa về mô hình hành chính 2 cấp (Tỉnh -> Phường/Xã)';
        }

        if (! empty($notes)) {
            $note = implode(' và ', $notes).' theo phương án sắp xếp đơn vị hành chính.';
        } elseif ($isChanged) {
            $note = 'Đơn giản hóa về mô hình hành chính 2 cấp (Tỉnh -> Phường/Xã).';
        } else {
            $note = 'Địa chỉ đã hoàn toàn phù hợp với chuẩn 34 tỉnh thành thống nhất.';
        }

        return [
            'original' => [
                'province' => $provClean,
                'district' => $distClean,
                'ward' => $wardClean,
                'street_address' => $streetClean,
                'full_address' => $origFull,
            ],
            'converted' => [
                'province' => $normProvince,
                'district' => $newDistrict,
                'ward' => $newWard,
                'street_address' => $newStreet,
                'full_address' => $newFull,
                'is_changed' => $isChanged,
                'note' => $note,
            ],
        ];
    }

    /**
     * Tạo bản xem trước (preview) chuyển đổi toàn bộ địa chỉ của người dùng sang 34 tỉnh thành.
     */
    public static function previewDeduplicateAndNormalize(User $user): array
    {
        $addresses = $user->addresses()->orderBy('is_default', 'desc')->latest()->get();
        $previewItems = [];
        $willChangeCount = 0;

        foreach ($addresses as $address) {
            $converted = self::convert63To34(
                $address->province,
                $address->district,
                $address->ward,
                $address->street_address
            );

            if ($converted['converted']['is_changed']) {
                $willChangeCount++;
            }

            $previewItems[] = [
                'id' => $address->id,
                'receiver_name' => $address->receiver_name,
                'receiver_phone' => $address->receiver_phone,
                'is_default' => $address->is_default,
                'current' => [
                    'province' => $address->province,
                    'district' => $address->district,
                    'ward' => $address->ward,
                    'street_address' => $address->street_address,
                    'full_address' => $address->full_address,
                ],
                'converted' => $converted['converted'],
            ];
        }

        return [
            'total' => count($previewItems),
            'will_change_count' => $willChangeCount,
            'items' => $previewItems,
        ];
    }

    /**
     * Chuẩn hóa một bản ghi địa chỉ theo mô hình 2 cấp của 34 tỉnh thành (bao gồm cả xã/phường).
     */
    public static function normalizeAddress(UserAddress $address): bool
    {
        $originalProvince = $address->province;
        $originalWard = $address->ward;

        $resolved = self::resolveProvinceAndWardTo34($originalProvince, $originalWard);
        $normalizedProv = $resolved['province'];
        $normalizedWard = $resolved['ward'];

        $changed = false;
        if ($originalProvince !== $normalizedProv) {
            $address->province = $normalizedProv;
            $changed = true;
        }

        // Với 34 tỉnh thành (mô hình 2 cấp: Tỉnh -> Phường/Xã), đồng bộ district bằng province
        if ($address->district !== $normalizedProv) {
            $address->district = $normalizedProv;
            $changed = true;
        }

        // Cập nhật xã/phường nếu có sự thay đổi sáp nhập
        if ($originalWard !== $normalizedWard && ! empty($normalizedWard)) {
            $address->ward = $normalizedWard;
            $changed = true;
        }

        if ($changed) {
            $address->save();
        }

        return $changed;
    }

    /**
     * Quét toàn bộ địa chỉ của một người dùng: chuẩn hóa về 34 tỉnh thành và loại bỏ trùng lặp vị trí.
     * Trả về mảng ['normalized_count' => int, 'duplicates_removed' => int].
     */
    public static function deduplicateAndNormalizeUserAddresses(User $user): array
    {
        $addresses = $user->addresses()->get();
        $normalizedCount = 0;
        $duplicatesRemoved = 0;

        foreach ($addresses as $address) {
            if (self::normalizeAddress($address)) {
                $normalizedCount++;
            }
        }

        // Tải lại sau khi đã chuẩn hóa để phát hiện trùng lặp vị trí
        // Ưu tiên giữ lại bản ghi mặc định (is_default desc), sau đó là bản ghi cập nhật mới nhất
        $freshAddresses = $user->addresses()->orderBy('is_default', 'desc')->latest()->get();
        $seen = [];

        foreach ($freshAddresses as $address) {
            // Khóa nhận diện trùng lặp vị trí: cùng SĐT, cùng Tỉnh (34 tỉnh), cùng Xã/Phường, cùng Số nhà/tên đường
            $streetClean = mb_strtolower((string) preg_replace('/\s+/', ' ', trim($address->street_address)));
            $wardClean = mb_strtolower(trim($address->ward));
            $phoneClean = (string) preg_replace('/[^0-9]/', '', $address->receiver_phone);
            $locationKey = md5(implode('|', [
                $phoneClean,
                mb_strtolower(trim($address->province)),
                $wardClean,
                $streetClean,
            ]));

            if (isset($seen[$locationKey])) {
                // Đã có một địa chỉ cùng vị trí nhà ở tỉnh này -> tiến hành gộp và loại bỏ bản sao trùng lặp!
                $existingId = $seen[$locationKey];
                $existingAddr = UserAddress::find($existingId);

                // Nếu bản ghi trùng bị xóa có cờ default -> đảm bảo bản ghi giữ lại nhận cờ default
                if ($address->is_default && $existingAddr) {
                    $existingAddr->update(['is_default' => true]);
                }

                $address->delete();
                $duplicatesRemoved++;
            } else {
                $seen[$locationKey] = $address->id;
            }
        }

        // Đảm bảo luôn có 1 địa chỉ mặc định nếu người dùng còn địa chỉ
        if ($user->addresses()->count() > 0 && ! $user->addresses()->where('is_default', true)->exists()) {
            $user->addresses()->first()?->update(['is_default' => true]);
        }

        return [
            'normalized_count' => $normalizedCount,
            'duplicates_removed' => $duplicatesRemoved,
        ];
    }

    /**
     * Bản đồ 34 tỉnh/thành phố về 3 miền địa lý (north, central, south) phục vụ tính phí vận chuyển.
     *
     * @var array<string, string>
     */
    protected static array $provinceRegions = [
        'Thành phố Hà Nội' => 'north',
        'Tỉnh Cao Bằng' => 'north',
        'Tỉnh Tuyên Quang' => 'north',
        'Tỉnh Điện Biên' => 'north',
        'Tỉnh Lai Châu' => 'north',
        'Tỉnh Sơn La' => 'north',
        'Tỉnh Lào Cai' => 'north',
        'Tỉnh Thái Nguyên' => 'north',
        'Tỉnh Lạng Sơn' => 'north',
        'Tỉnh Quảng Ninh' => 'north',
        'Tỉnh Bắc Ninh' => 'north',
        'Tỉnh Phú Thọ' => 'north',
        'Thành phố Hải Phòng' => 'north',
        'Tỉnh Hưng Yên' => 'north',
        'Tỉnh Ninh Bình' => 'north',

        'Tỉnh Thanh Hóa' => 'central',
        'Tỉnh Nghệ An' => 'central',
        'Tỉnh Hà Tĩnh' => 'central',
        'Tỉnh Quảng Trị' => 'central',
        'Thành phố Huế' => 'central',
        'Thành phố Đà Nẵng' => 'central',
        'Tỉnh Quảng Ngãi' => 'central',
        'Tỉnh Gia Lai' => 'central',
        'Tỉnh Khánh Hòa' => 'central',
        'Tỉnh Đắk Lắk' => 'central',
        'Tỉnh Lâm Đồng' => 'central',

        'Tỉnh Đồng Nai' => 'south',
        'Thành phố Hồ Chí Minh' => 'south',
        'Tỉnh Tây Ninh' => 'south',
        'Tỉnh Đồng Tháp' => 'south',
        'Tỉnh Vĩnh Long' => 'south',
        'Tỉnh An Giang' => 'south',
        'Thành phố Cần Thơ' => 'south',
        'Tỉnh Cà Mau' => 'south',
    ];

    /**
     * Xác định miền địa lý ('north' | 'central' | 'south') từ tên tỉnh/thành phố (tự động chuẩn hóa về 34 tỉnh).
     */
    public static function getRegion(string $province): string
    {
        $normalized = self::normalizeTo34($province);

        return self::$provinceRegions[$normalized] ?? 'south';
    }
}
