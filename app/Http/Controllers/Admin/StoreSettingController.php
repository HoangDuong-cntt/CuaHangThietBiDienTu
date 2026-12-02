<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Services\VietnamAddressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreSettingController extends Controller
{
    /**
     * Hiển thị trang cấu hình địa chỉ cửa hàng & chính sách vận chuyển (Chỉ Admin).
     */
    public function edit(Request $request): View
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Chỉ Quản trị viên (Admin) mới có quyền cấu hình địa chỉ cửa hàng.');

        $weightSettings = StoreSetting::weightSettings();

        return view('admin.settings.store', [
            'title' => 'Địa chỉ cửa hàng & Vận chuyển',
            'origin' => StoreSetting::originAddress(),
            'provinces' => VietnamAddressService::$official34Provinces,
            'freeshipMinSubtotal' => (int) StoreSetting::getValue('freeship_min_subtotal', config('store.freeship.min_subtotal', 5000000)),
            'freeshipDiscountAmount' => (int) StoreSetting::getValue('freeship_discount_amount', config('store.freeship.discount_amount', 30000)),
            'weightFreeThresholdGrams' => $weightSettings['free_threshold_grams'],
            'weightDefaultItemGrams' => $weightSettings['default_item_grams'],
            'zones' => StoreSetting::shippingZones(),
        ]);
    }

    /**
     * Cập nhật địa chỉ cửa hàng & chính sách hỗ trợ phí vận chuyển (Chỉ Admin).
     */
    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Chỉ Quản trị viên (Admin) mới có quyền cấu hình địa chỉ cửa hàng.');

        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'store_phone' => ['required', 'string', 'max:20'],
            'store_province' => ['required', 'string', 'max:100'],
            'store_ward' => ['required', 'string', 'max:100'],
            'store_street_address' => ['required', 'string', 'max:255'],
            'freeship_min_subtotal' => ['required', 'integer', 'min:0'],
            'freeship_discount_amount' => ['required', 'integer', 'min:0'],
            'weight_free_threshold_grams' => ['sometimes', 'required', 'integer', 'min:0'],
            'weight_default_item_grams' => ['sometimes', 'required', 'integer', 'min:100'],
            'zones' => ['sometimes', 'array'],
            'zones.*.extra_kg_fee' => ['required_with:zones', 'integer', 'min:0'],
            'zones.*.fees' => ['required_with:zones', 'array'],
            'zones.*.fees.standard' => ['required_with:zones', 'integer', 'min:0'],
            'zones.*.fees.express' => ['required_with:zones', 'integer', 'min:0'],
            'zones.*.fees.same_day' => ['nullable', 'integer', 'min:0'],
        ], [
            'store_name.required' => 'Vui lòng nhập tên cửa hàng / kho xuất hàng.',
            'store_phone.required' => 'Vui lòng nhập số điện thoại liên hệ kho.',
            'store_province.required' => 'Vui lòng chọn Tỉnh / Thành phố của cửa hàng.',
            'store_ward.required' => 'Vui lòng nhập Phường / Xã của cửa hàng.',
            'store_street_address.required' => 'Vui lòng nhập địa chỉ cụ thể của cửa hàng.',
            'freeship_min_subtotal.required' => 'Vui lòng nhập ngưỡng giá trị đơn hàng áp dụng giảm phí ship.',
            'freeship_discount_amount.required' => 'Vui lòng nhập mức giảm phí ship tối đa.',
            'zones.*.extra_kg_fee.min' => 'Phụ phí cân nặng không được âm.',
            'zones.*.fees.*.min' => 'Cước vận chuyển không được âm.',
        ]);

        $normalizedProvince = VietnamAddressService::normalizeTo34($validated['store_province']);

        $settingsToSave = [
            'store_name' => trim($validated['store_name']),
            'store_phone' => trim($validated['store_phone']),
            'store_province' => $normalizedProvince,
            'store_ward' => trim($validated['store_ward']),
            'store_street_address' => trim($validated['store_street_address']),
            'freeship_min_subtotal' => (int) $validated['freeship_min_subtotal'],
            'freeship_discount_amount' => (int) $validated['freeship_discount_amount'],
        ];

        if (array_key_exists('weight_free_threshold_grams', $validated)) {
            $settingsToSave['weight_free_threshold_grams'] = (int) $validated['weight_free_threshold_grams'];
        }

        if (array_key_exists('weight_default_item_grams', $validated)) {
            $settingsToSave['weight_default_item_grams'] = (int) $validated['weight_default_item_grams'];
        }

        if (isset($validated['zones']) && is_array($validated['zones'])) {
            $currentZones = StoreSetting::shippingZones();
            $updatedZones = [];

            foreach ($currentZones as $zoneKey => $zoneMeta) {
                $inputZone = $validated['zones'][$zoneKey] ?? null;
                if (! is_array($inputZone)) {
                    $updatedZones[$zoneKey] = $zoneMeta;

                    continue;
                }

                $sameDayFee = $zoneKey === 'same_province'
                    ? (isset($inputZone['fees']['same_day']) && $inputZone['fees']['same_day'] !== '' ? (int) $inputZone['fees']['same_day'] : null)
                    : null;

                $updatedZones[$zoneKey] = [
                    'extra_kg_fee' => (int) ($inputZone['extra_kg_fee'] ?? $zoneMeta['extra_kg_fee']),
                    'fees' => [
                        'standard' => (int) ($inputZone['fees']['standard'] ?? $zoneMeta['fees']['standard']),
                        'express' => (int) ($inputZone['fees']['express'] ?? $zoneMeta['fees']['express']),
                        'same_day' => $sameDayFee,
                    ],
                ];
            }

            $settingsToSave['shipping_zones'] = json_encode($updatedZones, JSON_THROW_ON_ERROR);
        }

        StoreSetting::setMany($settingsToSave);

        return back()->with('success', 'Đã cập nhật địa chỉ cửa hàng và chính sách vận chuyển thành công!');
    }
}
