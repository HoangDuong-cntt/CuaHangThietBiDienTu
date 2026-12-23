<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSeasonalThemeRequest;
use App\Http\Requests\Admin\UpdateStoreSettingsRequest;
use App\Models\StoreSetting;
use App\Services\SeasonalThemeService;
use App\Services\VietnamAddressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class StoreSettingController extends Controller
{
    /**
     * Hiển thị trang cấu hình địa chỉ cửa hàng, vận chuyển & giao diện theo mùa (Chỉ Admin).
     */
    public function edit(Request $request, SeasonalThemeService $seasonalThemeService): View
    {
        $weightSettings = StoreSetting::weightSettings();
        $bankTransferDetails = StoreSetting::bankTransferDetails();
        $requestedTab = (string) $request->query('tab', '');
        $activeTab = ($requestedTab === 'seasonal' || session('active_settings_tab') === 'seasonal')
            ? 'seasonal'
            : 'general';

        return view('admin.settings.store', [
            'title' => 'Địa chỉ cửa hàng, Vận chuyển & Giao diện theo mùa',
            'origin' => StoreSetting::originAddress(),
            'provinces' => VietnamAddressService::$official34Provinces,
            'freeshipMinSubtotal' => (int) StoreSetting::getValue('freeship_min_subtotal', config('store.freeship.min_subtotal', 5000000)),
            'freeshipDiscountAmount' => (int) StoreSetting::getValue('freeship_discount_amount', config('store.freeship.discount_amount', 30000)),
            'weightFreeThresholdGrams' => $weightSettings['free_threshold_grams'],
            'weightDefaultItemGrams' => $weightSettings['default_item_grams'],
            'zones' => StoreSetting::shippingZones(),
            'bankTransferDetails' => $bankTransferDetails,
            'bankTransferQrUrl' => $bankTransferDetails['qr_image_path'] !== ''
                && Storage::disk('public')->exists($bankTransferDetails['qr_image_path'])
                    ? asset('storage/'.$bankTransferDetails['qr_image_path'])
                : null,
            'sepayWebhookConfigured' => filled(config('services.sepay.webhook_secret')),
            'seasonalThemeData' => $seasonalThemeService->adminData(),
            'activeTab' => $activeTab,
        ]);
    }

    /**
     * Cập nhật địa chỉ cửa hàng & chính sách hỗ trợ phí vận chuyển (Chỉ Admin).
     */
    public function update(UpdateStoreSettingsRequest $request, SeasonalThemeService $seasonalThemeService): RedirectResponse
    {
        $validated = $request->validated();

        $normalizedProvince = VietnamAddressService::normalizeTo34($validated['store_province']);
        $currentBankTransferDetails = StoreSetting::bankTransferDetails();
        $newQrImagePath = null;

        if ($request->hasFile('bank_transfer_qr')) {
            $storedQrImagePath = $request->file('bank_transfer_qr')->store('bank-transfer', 'public');

            if (! is_string($storedQrImagePath) || $storedQrImagePath === '') {
                return back()->withInput()->withErrors([
                    'bank_transfer_qr' => 'Không thể lưu ảnh mã QR. Vui lòng thử lại.',
                ]);
            }

            $newQrImagePath = $storedQrImagePath;
        }

        $settingsToSave = [
            'store_name' => trim($validated['store_name']),
            'store_phone' => trim($validated['store_phone']),
            'store_province' => $normalizedProvince,
            'store_ward' => trim($validated['store_ward']),
            'store_street_address' => trim($validated['store_street_address']),
            'freeship_min_subtotal' => (int) $validated['freeship_min_subtotal'],
            'freeship_discount_amount' => (int) $validated['freeship_discount_amount'],
            'bank_transfer_bank_name' => trim((string) ($validated['bank_transfer_bank_name'] ?? '')),
            'bank_transfer_account_number' => trim((string) ($validated['bank_transfer_account_number'] ?? '')),
            'bank_transfer_account_name' => trim((string) ($validated['bank_transfer_account_name'] ?? '')),
            'bank_transfer_qr_image_path' => $newQrImagePath ?? $currentBankTransferDetails['qr_image_path'],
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

        if ($request->has('seasonal_theme_mode')) {
            $settingsToSave = array_merge($settingsToSave, $this->buildSeasonalSettingsPayload($request, $seasonalThemeService));
        }

        StoreSetting::setMany($settingsToSave);
        $seasonalThemeService->clearCache();

        if ($newQrImagePath !== null && $currentBankTransferDetails['qr_image_path'] !== '') {
            Storage::disk('public')->delete($currentBankTransferDetails['qr_image_path']);
        }

        return back()->with('success', 'Đã cập nhật cấu hình cửa hàng, vận chuyển và chuyển khoản thành công!');
    }

    /**
     * Cập nhật riêng cấu hình Giao diện theo mùa (Noel, Tết, Back to School).
     */
    public function updateSeasonal(UpdateSeasonalThemeRequest $request, SeasonalThemeService $seasonalThemeService): RedirectResponse
    {
        $settingsToSave = $this->buildSeasonalSettingsPayload($request, $seasonalThemeService);

        StoreSetting::setMany($settingsToSave);
        $seasonalThemeService->clearCache();

        $resolved = $seasonalThemeService->resolve();

        return redirect()
            ->route('admin.settings.store.edit', ['tab' => 'seasonal'])
            ->with('success', "Đã lưu cấu hình Giao diện theo mùa. Trạng thái hiện tại: {$resolved['label']}.");
    }

    /**
     * Chuẩn hóa dữ liệu cấu hình mùa vụ để lưu vào store_settings.
     *
     * @return array<string, string|null>
     */
    private function buildSeasonalSettingsPayload(Request $request, SeasonalThemeService $seasonalThemeService): array
    {
        $current = $seasonalThemeService->rawConfiguration();
        $tz = (string) config('app.timezone', 'Asia/Ho_Chi_Minh');

        $formatDate = static function (mixed $raw) use ($tz): ?string {
            $trimmed = trim((string) ($raw ?? ''));
            if ($trimmed === '') {
                return null;
            }

            return Carbon::parse($trimmed, $tz)->timezone($tz)->format('Y-m-d H:i:s');
        };

        $effectsEnabled = $request->has('seasonal_effects_enabled')
            ? ($request->boolean('seasonal_effects_enabled') ? '1' : '0')
            : ($current['effects_enabled'] ? '1' : '0');

        $userToggleEnabled = $request->has('seasonal_user_toggle_enabled')
            ? ($request->boolean('seasonal_user_toggle_enabled') ? '1' : '0')
            : ($current['user_toggle_enabled'] ? '1' : '0');

        $payload = [
            'seasonal_theme_mode' => (string) $request->input('seasonal_theme_mode', $current['mode']),
            'seasonal_effects_enabled' => $effectsEnabled,
            'seasonal_user_toggle_enabled' => $userToggleEnabled,
            'seasonal_effect_intensity' => (string) $request->input('seasonal_effect_intensity', $current['intensity']),
            'seasonal_noel_greeting' => trim((string) $request->input('seasonal_noel_greeting', '')) ?: SeasonalThemeService::DEFAULT_NOEL_GREETING,
            'seasonal_tet_greeting' => trim((string) $request->input('seasonal_tet_greeting', '')) ?: SeasonalThemeService::DEFAULT_TET_GREETING,
            'seasonal_bts_greeting' => trim((string) $request->input('seasonal_bts_greeting', '')) ?: SeasonalThemeService::DEFAULT_BTS_GREETING,
        ];

        if ($request->has('seasonal_noel_starts_at')) {
            $payload['seasonal_noel_starts_at'] = $formatDate($request->input('seasonal_noel_starts_at'));
        }
        if ($request->has('seasonal_noel_expires_at')) {
            $payload['seasonal_noel_expires_at'] = $formatDate($request->input('seasonal_noel_expires_at'));
        }
        if ($request->has('seasonal_tet_starts_at')) {
            $payload['seasonal_tet_starts_at'] = $formatDate($request->input('seasonal_tet_starts_at'));
        }
        if ($request->has('seasonal_tet_expires_at')) {
            $payload['seasonal_tet_expires_at'] = $formatDate($request->input('seasonal_tet_expires_at'));
        }

        return $payload;
    }
}
