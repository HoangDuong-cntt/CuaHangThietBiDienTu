<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\StoreSetting;
use Illuminate\Validation\ValidationException;

class ShippingService
{
    /**
     * Lấy địa chỉ kho xuất hàng hiện tại của cửa hàng.
     *
     * @return array{name: string, phone: string, province: string, ward: string, street_address: string, full_address: string}
     */
    public function originAddress(): array
    {
        return StoreSetting::originAddress();
    }

    /**
     * Xác định tuyến khu vực vận chuyển giữa kho cửa hàng và tỉnh/thành nhận hàng.
     */
    public function detectZone(string $originProvince, string $destProvince): string
    {
        $originNormalized = VietnamAddressService::normalizeTo34($originProvince);
        $destNormalized = VietnamAddressService::normalizeTo34($destProvince);

        if ($originNormalized !== '' && $originNormalized === $destNormalized) {
            return 'same_province';
        }

        $originRegion = VietnamAddressService::getRegion($originNormalized);
        $destRegion = VietnamAddressService::getRegion($destNormalized);

        if ($originRegion === $destRegion) {
            return 'same_region';
        }

        if ($originRegion === 'central' || $destRegion === 'central') {
            return 'adjacent_region';
        }

        return 'cross_region';
    }

    /**
     * Tính tổng khối lượng giỏ hàng (gram) từ các item chứa variant & quantity.
     *
     * @param  iterable<int, mixed>  $items
     */
    public function calculateWeightGrams(iterable $items): int
    {
        $weightSettings = StoreSetting::weightSettings();
        $defaultItemGrams = $weightSettings['default_item_grams'];
        $totalGrams = 0;

        foreach ($items as $item) {
            if (is_array($item)) {
                /** @var ProductVariant|null $variant */
                $variant = $item['variant'] ?? null;
                $quantity = (int) ($item['quantity'] ?? 1);
            } else {
                /** @var ProductVariant|null $variant */
                $variant = $item->variant ?? null;
                $quantity = (int) ($item->quantity ?? 1);
            }

            $itemGrams = (int) ($variant?->product?->weight_grams ?? 0);
            if ($itemGrams <= 0) {
                $itemGrams = $defaultItemGrams;
            }

            $totalGrams += $itemGrams * max(1, $quantity);
        }

        return max($defaultItemGrams, $totalGrams);
    }

    /**
     * Tính báo giá cho tất cả các gói vận chuyển theo tỉnh/thành nhận hàng, khối lượng và tạm tính.
     *
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     available: bool,
     *     zone: string,
     *     zone_label: string,
     *     eta: string,
     *     base_fee: int,
     *     weight_surcharge: int,
     *     original_fee: int,
     *     freeship_discount: int,
     *     fee: int
     * }>
     */
    public function quoteAllMethods(string $destProvince, int $weightGrams, float $subtotal): array
    {
        $origin = $this->originAddress();
        $zone = $this->detectZone($origin['province'], $destProvince);
        $zones = StoreSetting::shippingZones();
        $zoneConfig = $zones[$zone] ?? $zones['cross_region'] ?? config('store.zones.cross_region');
        $methods = config('store.shipping_methods', []);

        $weightSettings = StoreSetting::weightSettings();
        $freeThresholdGrams = $weightSettings['free_threshold_grams'];
        $stepGrams = $weightSettings['step_grams'];
        $extraKgFee = (int) ($zoneConfig['extra_kg_fee'] ?? 5000);

        $extraBlocks = $weightGrams > $freeThresholdGrams
            ? (int) ceil(($weightGrams - $freeThresholdGrams) / $stepGrams)
            : 0;
        $weightSurcharge = $extraBlocks * $extraKgFee;

        $freeshipMinSubtotal = (float) StoreSetting::getValue(
            'freeship_min_subtotal',
            config('store.freeship.min_subtotal', 5000000),
        );
        $freeshipDiscountCap = (int) StoreSetting::getValue(
            'freeship_discount_amount',
            config('store.freeship.discount_amount', 30000),
        );

        $quotes = [];

        foreach ($methods as $methodKey => $methodMeta) {
            $baseFee = $zoneConfig['fees'][$methodKey] ?? null;
            $available = $baseFee !== null;
            $originalFee = $available ? ((int) $baseFee + $weightSurcharge) : 0;

            $freeshipDiscount = 0;
            if ($available && $freeshipMinSubtotal > 0 && $subtotal >= $freeshipMinSubtotal && $freeshipDiscountCap > 0) {
                $freeshipDiscount = min($originalFee, $freeshipDiscountCap);
            }

            $finalFee = max(0, $originalFee - $freeshipDiscount);

            $quotes[$methodKey] = [
                'key' => $methodKey,
                'label' => (string) ($methodMeta['label'] ?? $methodKey),
                'available' => $available,
                'zone' => $zone,
                'zone_label' => (string) ($zoneConfig['label'] ?? 'Liên miền'),
                'eta' => (string) ($zoneConfig['eta'][$methodKey] ?? '2 - 5 ngày'),
                'base_fee' => (int) ($baseFee ?? 0),
                'weight_surcharge' => $available ? $weightSurcharge : 0,
                'original_fee' => $originalFee,
                'freeship_discount' => $freeshipDiscount,
                'fee' => $finalFee,
            ];
        }

        return $quotes;
    }

    /**
     * Tính phí vận chuyển cho một gói cụ thể và kiểm tra tính hợp lệ theo khu vực.
     *
     * @return array{
     *     key: string,
     *     label: string,
     *     available: bool,
     *     zone: string,
     *     zone_label: string,
     *     eta: string,
     *     base_fee: int,
     *     weight_surcharge: int,
     *     original_fee: int,
     *     freeship_discount: int,
     *     fee: int
     * }
     */
    public function calculateForMethod(
        string $shippingMethod,
        string $destProvince,
        int $weightGrams,
        float $subtotal,
    ): array {
        $quotes = $this->quoteAllMethods($destProvince, $weightGrams, $subtotal);
        $quote = $quotes[$shippingMethod] ?? null;

        if ($quote === null) {
            throw ValidationException::withMessages([
                'shipping_method' => 'Vui lòng chọn một đơn vị vận chuyển hợp lệ.',
            ]);
        }

        if (! $quote['available']) {
            throw ValidationException::withMessages([
                'shipping_method' => "Gói {$quote['label']} chỉ hỗ trợ giao nội tỉnh ({$this->originAddress()['province']}).",
            ]);
        }

        return $quote;
    }
}
