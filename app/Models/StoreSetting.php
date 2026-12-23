<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class StoreSetting extends Model
{
    private const CACHE_KEY = 'store_settings.all';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Lấy toàn bộ cấu hình cửa hàng dạng key => value.
     *
     * @return array<string, string|null>
     */
    public static function allKeyed(): array
    {
        if (! Schema::hasTable('store_settings')) {
            return [];
        }

        return Cache::rememberForever(self::CACHE_KEY, static function (): array {
            /** @var array<string, string|null> $settings */
            $settings = self::query()->pluck('value', 'key')->toArray();

            return $settings;
        });
    }

    /**
     * Lấy một giá trị cấu hình theo key.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $settings = self::allKeyed();

        return array_key_exists($key, $settings) && $settings[$key] !== null && $settings[$key] !== ''
            ? $settings[$key]
            : $default;
    }

    /**
     * Lưu hoặc cập nhật nhiều cấu hình cùng lúc và xóa cache.
     *
     * @param  array<string, string|int|float|null>  $values
     */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            self::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value === null ? null : (string) $value],
            );
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Xóa cache cấu hình cửa hàng.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Trả về thông tin địa chỉ kho xuất hàng hiện tại của cửa hàng.
     *
     * @return array{name: string, phone: string, province: string, ward: string, street_address: string, full_address: string}
     */
    public static function originAddress(): array
    {
        $name = (string) self::getValue('store_name', config('store.origin.name', 'SmartTech D&D'));
        $phone = (string) self::getValue('store_phone', config('store.origin.phone', '0901234567'));
        $province = (string) self::getValue('store_province', config('store.origin.province', 'Tỉnh Khánh Hòa'));
        $ward = (string) self::getValue('store_ward', config('store.origin.ward', 'Phường Bắc Nha Trang'));
        $street = (string) self::getValue('store_street_address', config('store.origin.street_address', '02 Nguyễn Đình Chiểu'));

        $fullAddress = collect([$street, $ward, $province])
            ->filter(static fn (string $part): bool => trim($part) !== '')
            ->implode(', ');

        return [
            'name' => $name,
            'phone' => $phone,
            'province' => $province,
            'ward' => $ward,
            'street_address' => $street,
            'full_address' => $fullAddress,
        ];
    }

    /**
     * Lấy thông tin nhận chuyển khoản và ảnh QR do cửa hàng tải lên.
     *
     * @return array{bank_name: string, account_number: string, account_name: string, qr_image_path: string}
     */
    public static function bankTransferDetails(): array
    {
        return [
            'bank_name' => (string) self::getValue('bank_transfer_bank_name', ''),
            'account_number' => (string) self::getValue('bank_transfer_account_number', ''),
            'account_name' => (string) self::getValue('bank_transfer_account_name', ''),
            'qr_image_path' => (string) self::getValue('bank_transfer_qr_image_path', ''),
        ];
    }

    /**
     * Lấy bảng cước vận chuyển theo 4 tuyến khu vực (ưu tiên cấu hình Admin đã lưu, fallback config/store.php).
     *
     * @return array<string, array{
     *     label: string,
     *     extra_kg_fee: int,
     *     eta: array<string, string>,
     *     fees: array<string, int|null>
     * }>
     */
    public static function shippingZones(): array
    {
        /** @var array<string, array<string, mixed>> $defaults */
        $defaults = config('store.zones', []);
        $raw = self::getValue('shipping_zones');

        if (! is_string($raw) || $raw === '') {
            return $defaults;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        $merged = [];
        foreach ($defaults as $zoneKey => $defaultZone) {
            $customZone = is_array($decoded[$zoneKey] ?? null) ? $decoded[$zoneKey] : [];
            $defaultFees = is_array($defaultZone['fees'] ?? null) ? $defaultZone['fees'] : [];
            $customFees = is_array($customZone['fees'] ?? null) ? $customZone['fees'] : [];

            $fees = [];
            foreach ($defaultFees as $methodKey => $defaultFee) {
                if (array_key_exists($methodKey, $customFees)) {
                    $val = $customFees[$methodKey];
                    $fees[$methodKey] = $val === null || $val === '' ? null : max(0, (int) $val);
                } else {
                    $fees[$methodKey] = $defaultFee === null ? null : (int) $defaultFee;
                }
            }

            $merged[$zoneKey] = [
                'label' => (string) ($defaultZone['label'] ?? $zoneKey),
                'extra_kg_fee' => max(0, (int) ($customZone['extra_kg_fee'] ?? $defaultZone['extra_kg_fee'] ?? 5000)),
                'eta' => is_array($defaultZone['eta'] ?? null) ? $defaultZone['eta'] : [],
                'fees' => $fees,
            ];
        }

        return $merged;
    }

    /**
     * Lấy cấu hình cân nặng áp dụng cho tính phụ phí vận chuyển.
     *
     * @return array{default_item_grams: int, free_threshold_grams: int, step_grams: int}
     */
    public static function weightSettings(): array
    {
        return [
            'default_item_grams' => max(100, (int) self::getValue('weight_default_item_grams', config('store.weight.default_item_grams', 500))),
            'free_threshold_grams' => max(0, (int) self::getValue('weight_free_threshold_grams', config('store.weight.free_threshold_grams', 2000))),
            'step_grams' => max(1, (int) config('store.weight.step_grams', 1000)),
        ];
    }
}
