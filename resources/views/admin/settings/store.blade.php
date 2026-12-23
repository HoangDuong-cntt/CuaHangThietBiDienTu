@extends('layouts.admin')

@section('title', 'Cấu hình Cửa hàng & Giao diện theo mùa')

@section('content')
@php
    $seasonalCfg = $seasonalThemeData['config'] ?? [];
    $seasonalResolved = $seasonalThemeData['resolved'] ?? [];
    $seasonalDates = $seasonalThemeData['form_dates'] ?? [];
    $initialTab = (
        ($activeTab ?? 'general') === 'seasonal'
        || old('seasonal_theme_mode') !== null
        || $errors->has('seasonal_*')
    ) ? 'seasonal' : 'general';
@endphp
<div class="space-y-6 max-w-5xl"
     x-data="{
         activeTab: '{{ $initialTab }}'
     }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-1">
                <a href="{{ route('admin.entry') }}" class="hover:text-blue-600 transition">Quản trị</a>
                <span>&bull;</span>
                <span class="text-slate-800">Địa chỉ cửa hàng, Vận chuyển &amp; Giao diện theo mùa</span>
            </nav>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">
                Cấu hình Cửa hàng &amp; Giao diện theo mùa
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Quản lý kho xuất hàng, bảng cước vận chuyển và bật/tắt nhanh giao diện mùa vụ (Noel, Tết, Back to School) ngoài trang khách.
            </p>
        </div>
    </div>

    <!-- Tab Switcher -->
    <div class="inline-flex flex-wrap items-center gap-2 p-1.5 rounded-2xl bg-slate-100 border border-slate-200/80">
        <button type="button"
                @click="activeTab = 'general'"
                :class="activeTab === 'general' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer inline-flex items-center gap-2">
            <i class="fa-solid fa-truck-fast text-blue-600"></i>
            <span>Địa chỉ &amp; Vận chuyển</span>
        </button>
        <button type="button"
                @click="activeTab = 'seasonal'"
                :class="activeTab === 'seasonal' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer inline-flex items-center gap-2">
            <i class="fa-regular fa-snowflake text-rose-500"></i>
            <span>Giao diện theo mùa</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                {{ $seasonalResolved['label'] ?? 'Mặc định' }}
            </span>
        </button>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div x-show="activeTab === 'general'" x-cloak>
    <form action="{{ route('admin.settings.store.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">Thông tin Kho / Địa chỉ Cửa hàng</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Địa chỉ hiện tại: <strong class="text-slate-800">{{ $origin['full_address'] }}</strong></p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    Chuẩn 34 Tỉnh/TP
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="store_name" class="block text-xs font-bold text-slate-700 mb-1.5">Tên cửa hàng / Kho xuất hàng</label>
                    <input type="text" id="store_name" name="store_name" value="{{ old('store_name', $origin['name']) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none">
                </div>
                <div>
                    <label for="store_phone" class="block text-xs font-bold text-slate-700 mb-1.5">Số điện thoại kho</label>
                    <input type="text" id="store_phone" name="store_phone" value="{{ old('store_phone', $origin['phone']) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="store_province" class="block text-xs font-bold text-slate-700 mb-1.5">Tỉnh / Thành phố cửa hàng</label>
                    <select id="store_province" name="store_province" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none">
                        @foreach($provinces as $prov)
                            <option value="{{ $prov }}" @selected(old('store_province', $origin['province']) === $prov)>
                                {{ $prov }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="store_ward" class="block text-xs font-bold text-slate-700 mb-1.5">Phường / Xã</label>
                    <select id="store_ward"
                            name="store_ward"
                            data-old-ward="{{ old('store_ward', $origin['ward']) }}"
                            required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none disabled:opacity-50">
                        <option value="{{ old('store_ward', $origin['ward']) }}">{{ old('store_ward', $origin['ward']) ?: '-- Chọn Phường / Xã --' }}</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="store_street_address" class="block text-xs font-bold text-slate-700 mb-1.5">Số nhà, tên đường</label>
                <input type="text" id="store_street_address" name="store_street_address" value="{{ old('store_street_address', $origin['street_address']) }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none">
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">Chính sách Freeship &amp; Cân nặng</h2>
                <p class="text-xs text-slate-500 mt-0.5">Tự động giảm tiền ship khi tổng giá trị sản phẩm đạt ngưỡng và tính phụ phí khi vượt ngưỡng cân nặng.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="freeship_min_subtotal" class="block text-xs font-bold text-slate-700 mb-1.5">Đơn tối thiểu được giảm ship (VNĐ)</label>
                    <input type="text" inputmode="numeric" data-vnd-input id="freeship_min_subtotal" name="freeship_min_subtotal"
                           value="{{ \App\Support\MoneyFormat::input(old('freeship_min_subtotal', $freeshipMinSubtotal)) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm font-mono focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none">
                </div>
                <div>
                    <label for="freeship_discount_amount" class="block text-xs font-bold text-slate-700 mb-1.5">Mức giảm phí ship tối đa (VNĐ)</label>
                    <input type="text" inputmode="numeric" data-vnd-input id="freeship_discount_amount" name="freeship_discount_amount"
                           value="{{ \App\Support\MoneyFormat::input(old('freeship_discount_amount', $freeshipDiscountAmount)) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm font-mono focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none">
                </div>
                <div>
                    <label for="weight_free_threshold_grams" class="block text-xs font-bold text-slate-700 mb-1.5">Ngưỡng cân nặng miễn phụ phí (gram)</label>
                    <input type="number" id="weight_free_threshold_grams" name="weight_free_threshold_grams" min="0" step="500"
                           value="{{ old('weight_free_threshold_grams', $weightFreeThresholdGrams) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none">
                </div>
                <div>
                    <label for="weight_default_item_grams" class="block text-xs font-bold text-slate-700 mb-1.5">Khối lượng mặc định / SP chưa nhập (gram)</label>
                    <input type="number" id="weight_default_item_grams" name="weight_default_item_grams" min="100" step="100"
                           value="{{ old('weight_default_item_grams', $weightDefaultItemGrams) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none">
                </div>
            </div>
        </div>

        <!-- Bảng cước vận chuyển tùy chỉnh theo khu vực -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-3">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">Tùy chỉnh Bảng cước Vận chuyển theo Khu vực (VNĐ)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Điều chỉnh giá cước cơ bản cho từng tuyến và phụ phí mỗi kg vượt ngưỡng. Gói Hỏa tốc chỉ áp dụng cho Nội tỉnh.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase">
                            <th class="py-2.5 px-3">Tuyến khu vực</th>
                            <th class="py-2.5 px-3">Tiêu chuẩn (đ)</th>
                            <th class="py-2.5 px-3">Nhanh (đ)</th>
                            <th class="py-2.5 px-3">Hỏa tốc (đ)</th>
                            <th class="py-2.5 px-3">Phụ phí / kg (đ)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($zones as $zoneKey => $zone)
                            <tr>
                                <td class="py-2.5 px-3 font-bold text-slate-800 whitespace-nowrap">{{ $zone['label'] }}</td>
                                <td class="py-2.5 px-3">
                                    <input type="text" inputmode="numeric" data-vnd-input name="zones[{{ $zoneKey }}][fees][standard]" required
                                           value="{{ \App\Support\MoneyFormat::input(old("zones.{$zoneKey}.fees.standard", $zone['fees']['standard'])) }}"
                                           class="w-28 px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-mono focus:border-blue-600 outline-none">
                                    <span class="block text-[10px] text-slate-400 mt-0.5">{{ $zone['eta']['standard'] ?? '' }}</span>
                                </td>
                                <td class="py-2.5 px-3">
                                    <input type="text" inputmode="numeric" data-vnd-input name="zones[{{ $zoneKey }}][fees][express]" required
                                           value="{{ \App\Support\MoneyFormat::input(old("zones.{$zoneKey}.fees.express", $zone['fees']['express'])) }}"
                                           class="w-28 px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-mono focus:border-blue-600 outline-none">
                                    <span class="block text-[10px] text-slate-400 mt-0.5">{{ $zone['eta']['express'] ?? '' }}</span>
                                </td>
                                <td class="py-2.5 px-3">
                                    @if($zoneKey === 'same_province')
                                        <input type="text" inputmode="numeric" data-vnd-input name="zones[{{ $zoneKey }}][fees][same_day]"
                                               value="{{ \App\Support\MoneyFormat::input(old("zones.{$zoneKey}.fees.same_day", $zone['fees']['same_day'])) }}"
                                               placeholder="Để trống nếu tắt"
                                               class="w-28 px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-mono focus:border-blue-600 outline-none">
                                        <span class="block text-[10px] text-slate-400 mt-0.5">{{ $zone['eta']['same_day'] ?? '' }}</span>
                                    @else
                                        <span class="text-slate-400 italic">Không hỗ trợ</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3">
                                    <input type="text" inputmode="numeric" data-vnd-input name="zones[{{ $zoneKey }}][extra_kg_fee]" required
                                           value="{{ \App\Support\MoneyFormat::input(old("zones.{$zoneKey}.extra_kg_fee", $zone['extra_kg_fee'])) }}"
                                           class="w-28 px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-mono focus:border-blue-600 outline-none">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">Tài khoản nhận chuyển khoản QR</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Khách quét QR, nhập đúng số tiền và mã đơn làm nội dung chuyển khoản. SePay chỉ tự xác nhận khi webhook nhận được giao dịch vào đúng tài khoản.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="bank_transfer_bank_name" class="block text-xs font-bold text-slate-700 mb-1.5">Ngân hàng</label>
                    <input type="text" id="bank_transfer_bank_name" name="bank_transfer_bank_name"
                           value="{{ old('bank_transfer_bank_name', $bankTransferDetails['bank_name']) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none">
                </div>
                <div>
                    <label for="bank_transfer_account_number" class="block text-xs font-bold text-slate-700 mb-1.5">Số tài khoản</label>
                    <input type="text" id="bank_transfer_account_number" name="bank_transfer_account_number"
                           value="{{ old('bank_transfer_account_number', $bankTransferDetails['account_number']) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none">
                </div>
                <div>
                    <label for="bank_transfer_account_name" class="block text-xs font-bold text-slate-700 mb-1.5">Tên chủ tài khoản</label>
                    <input type="text" id="bank_transfer_account_name" name="bank_transfer_account_name"
                           value="{{ old('bank_transfer_account_name', $bankTransferDetails['account_name']) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none">
                </div>
                <div>
                    <label for="bank_transfer_qr" class="block text-xs font-bold text-slate-700 mb-1.5">Ảnh mã QR ngân hàng</label>
                    <input type="file" id="bank_transfer_qr" name="bank_transfer_qr" accept="image/png,image/jpeg,image/webp"
                           class="w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700">
                    <p class="text-[11px] text-slate-500 mt-1">JPG, PNG hoặc WebP, tối đa 2 MB. Để trống để giữ ảnh hiện tại.</p>
                </div>
            </div>

            @if ($bankTransferQrUrl)
                <div>
                    <p class="text-xs font-semibold text-slate-600 mb-2">QR hiện tại</p>
                    <img src="{{ $bankTransferQrUrl }}" alt="Mã QR nhận chuyển khoản" class="h-48 w-48 rounded-xl border border-slate-200 object-contain">
                </div>
            @endif

            <div class="rounded-xl border border-blue-100 bg-blue-50 p-3 text-xs text-blue-900 space-y-1">
                <p>Trạng thái khóa webhook: <strong>{{ $sepayWebhookConfigured ? 'Đã cấu hình' : 'Chưa cấu hình' }}</strong></p>
                <p>Trong SePay, tạo webhook nhận tiền vào, chọn HMAC-SHA256 và JSON, rồi dùng URL công khai:</p>
                <code class="block break-all">{{ url('/api/payments/sepay/webhook') }}</code>
                <p>SePay phải truy cập được URL này từ Internet; địa chỉ localhost không nhận được webhook. Đặt cùng Secret Key vào biến môi trường <code>SEPAY_WEBHOOK_SECRET</code>. Không dùng QR tĩnh NAPAS nếu tài khoản đó không gửi webhook giao dịch.</p>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold uppercase tracking-wider shadow-xs transition cursor-pointer">
                Lưu cấu hình cửa hàng
            </button>
        </div>
    </form>
    </div>

    <!-- Tab: Giao diện theo mùa -->
    <div x-show="activeTab === 'seasonal'" x-cloak>
        @php
            $oldMode = (string) old('seasonal_theme_mode', $seasonalCfg['mode'] ?? 'auto');
            $oldIntensity = (string) old('seasonal_effect_intensity', $seasonalCfg['intensity'] ?? 'medium');
            $oldEffectsEnabled = filter_var(old('seasonal_effects_enabled', ($seasonalCfg['effects_enabled'] ?? true) ? '1' : '0'), FILTER_VALIDATE_BOOLEAN);
            $oldUserToggle = filter_var(old('seasonal_user_toggle_enabled', ($seasonalCfg['user_toggle_enabled'] ?? true) ? '1' : '0'), FILTER_VALIDATE_BOOLEAN);
            $oldNoelGreeting = (string) old('seasonal_noel_greeting', $seasonalCfg['noel_greeting'] ?? \App\Services\SeasonalThemeService::DEFAULT_NOEL_GREETING);
            $oldTetGreeting = (string) old('seasonal_tet_greeting', $seasonalCfg['tet_greeting'] ?? \App\Services\SeasonalThemeService::DEFAULT_TET_GREETING);
            $oldBtsGreeting = (string) old('seasonal_bts_greeting', $seasonalCfg['bts_greeting'] ?? \App\Services\SeasonalThemeService::DEFAULT_BTS_GREETING);
        @endphp
        <form action="{{ route('admin.settings.store.seasonal.update') }}"
              method="POST"
              class="space-y-6"
              x-data="{
                  mode: @js($oldMode),
                  effectsEnabled: @js($oldEffectsEnabled),
                  userToggleEnabled: @js($oldUserToggle),
                  intensity: @js($oldIntensity),
                  noelGreeting: @js($oldNoelGreeting),
                  tetGreeting: @js($oldTetGreeting),
                  btsGreeting: @js($oldBtsGreeting),
                  resolvedAutoKey: @js($seasonalResolved['key'] ?? 'default'),
                  previewTheme() {
                      return this.mode === 'auto' ? this.resolvedAutoKey : this.mode;
                  },
                  previewBadge() {
                      const t = this.previewTheme();
                      if (t === 'noel') return 'NOEL';
                      if (t === 'tet') return 'TẾT';
                      if (t === 'back_to_school') return 'BACK TO SCHOOL';
                      return 'MẶC ĐỊNH';
                  },
                  previewGreeting() {
                      const t = this.previewTheme();
                      if (t === 'noel') return this.noelGreeting;
                      if (t === 'tet') return this.tetGreeting;
                      if (t === 'back_to_school') return this.btsGreeting;
                      return 'Giao diện chuẩn D&D Studio — Nền trắng tối giản, nhấn xanh công nghệ.';
                  }
              }">
            @csrf
            @method('PUT')

            <!-- Hiện trạng & Chọn chế độ 1 click -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">Chế độ Giao diện Storefront</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Chỉ áp dụng ngoài trang khách hàng, giữ nguyên hoàn toàn giao diện trang Quản trị.</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Đang hiển thị ngoài trang khách: {{ $seasonalResolved['label'] ?? 'Mặc định' }}</span>
                    </span>
                </div>

                @php
                    $modeCards = [
                        'auto' => [
                            'title' => 'Tự động theo lịch',
                            'desc' => 'Ưu tiên Noel → Tết → Back to School → Mặc định',
                            'dot' => 'bg-indigo-600',
                            'icon' => 'fa-solid fa-wand-magic-sparkles text-indigo-600',
                        ],
                        'default' => [
                            'title' => 'Mặc định',
                            'desc' => 'Giao diện gốc D&D xanh dương, không hiệu ứng',
                            'dot' => 'bg-blue-600',
                            'icon' => 'fa-solid fa-desktop text-blue-600',
                        ],
                        'noel' => [
                            'title' => 'Noel',
                            'desc' => 'Nhấn đỏ thông ấm, tuyết rơi nhẹ & nhánh thông',
                            'dot' => 'bg-red-600',
                            'icon' => 'fa-regular fa-snowflake text-red-600',
                        ],
                        'tet' => [
                            'title' => 'Tết',
                            'desc' => 'Đỏ son & vàng kim, cành mai & cánh hoa mai rơi',
                            'dot' => 'bg-amber-500',
                            'icon' => 'fa-solid fa-fan text-amber-500',
                        ],
                        'back_to_school' => [
                            'title' => 'Back to School',
                            'desc' => 'Xanh – vàng tựu trường, dải chúc mừng gọn nhẹ',
                            'dot' => 'bg-blue-700',
                            'icon' => 'fa-solid fa-graduation-cap text-blue-700',
                        ],
                    ];
                @endphp

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    @foreach($modeCards as $modeKey => $cardMeta)
                        <label class="relative rounded-2xl border p-3.5 cursor-pointer transition select-none flex flex-col justify-between gap-2"
                               :class="mode === '{{ $modeKey }}' ? 'border-blue-600 bg-blue-50/40 ring-2 ring-blue-500/15' : 'border-slate-200 hover:border-slate-300 bg-white'">
                            <input type="radio" name="seasonal_theme_mode" value="{{ $modeKey }}" x-model="mode" class="sr-only">
                            <div class="flex items-center justify-between gap-2">
                                <span class="w-8 h-8 rounded-xl bg-slate-100 flex items-center justify-center text-sm">
                                    <i class="{{ $cardMeta['icon'] }}"></i>
                                </span>
                                <span class="w-4 h-4 rounded-full border flex items-center justify-center"
                                      :class="mode === '{{ $modeKey }}' ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-300 bg-white'">
                                    <i x-show="mode === '{{ $modeKey }}'" class="fa-solid fa-check text-[9px]"></i>
                                </span>
                            </div>
                            <div>
                                <div class="text-xs font-extrabold text-slate-900 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full {{ $cardMeta['dot'] }}"></span>
                                    <span>{{ $cardMeta['title'] }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1 leading-snug">{{ $cardMeta['desc'] }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>

                <!-- Toggles & Mật độ + Xem trước -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 pt-2">
                    <div class="rounded-2xl border border-slate-200 p-4 space-y-4 bg-slate-50/60">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Điều khiển Hiệu ứng &amp; Trợ năng</h3>

                        <label class="flex items-start justify-between gap-3 cursor-pointer">
                            <div>
                                <span class="block text-xs font-bold text-slate-800">Bật hiệu ứng rơi toàn trang</span>
                                <span class="block text-[11px] text-slate-500">Áp dụng cho Noel (tuyết rơi) và Tết (hoa mai rơi). Khi tắt vẫn giữ màu nhấn.</span>
                            </div>
                            <input type="hidden" name="seasonal_effects_enabled" value="0">
                            <input type="checkbox" name="seasonal_effects_enabled" value="1" x-model="effectsEnabled"
                                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        </label>

                        <label class="flex items-start justify-between gap-3 cursor-pointer">
                            <div>
                                <span class="block text-xs font-bold text-slate-800">Cho phép khách tự tắt hiệu ứng</span>
                                <span class="block text-[11px] text-slate-500">Hiện nút bật/tắt gọn trên thanh mùa vụ (lưu vào localStorage trình duyệt).</span>
                            </div>
                            <input type="hidden" name="seasonal_user_toggle_enabled" value="0">
                            <input type="checkbox" name="seasonal_user_toggle_enabled" value="1" x-model="userToggleEnabled"
                                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        </label>

                        <div>
                            <span class="block text-xs font-bold text-slate-800 mb-2">Mật độ hạt rơi</span>
                            <div class="grid grid-cols-2 gap-2.5">
                                @foreach(\App\Services\SeasonalThemeService::INTENSITIES as $intKey => $intLabel)
                                    <label class="flex items-center gap-2 rounded-xl border px-3 py-2 text-xs font-semibold cursor-pointer bg-white"
                                           :class="intensity === '{{ $intKey }}' ? 'border-blue-600 text-blue-700 bg-blue-50/40' : 'border-slate-200 text-slate-700'">
                                        <input type="radio" name="seasonal_effect_intensity" value="{{ $intKey }}" x-model="intensity" class="text-blue-600 focus:ring-blue-500">
                                        <span>{{ $intLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Mini Preview -->
                    <div class="rounded-2xl border border-slate-200 p-4 space-y-3 bg-white">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Xem trước nhanh Storefront</h3>
                            <span class="text-[11px] font-mono text-slate-500" x-text="'theme=' + previewTheme()"></span>
                        </div>

                        <div class="rounded-xl border p-3.5 transition-all space-y-3 relative overflow-hidden"
                             :class="{
                                 'border-blue-200 bg-slate-50': previewTheme() === 'default',
                                 'border-red-200 bg-red-50/35': previewTheme() === 'noel',
                                 'border-amber-200 bg-amber-50/40': previewTheme() === 'tet',
                                 'border-blue-200 bg-blue-50/35': previewTheme() === 'back_to_school'
                             }">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider text-white"
                                      :class="{
                                          'bg-blue-600': previewTheme() === 'default',
                                          'bg-gradient-to-r from-red-700 to-emerald-700': previewTheme() === 'noel',
                                          'bg-gradient-to-r from-red-600 to-amber-500': previewTheme() === 'tet',
                                          'bg-gradient-to-r from-blue-700 to-amber-500': previewTheme() === 'back_to_school'
                                      }"
                                      x-text="previewBadge()"></span>
                                <span class="text-[11px] font-semibold text-slate-600"
                                      x-show="effectsEnabled && (previewTheme() === 'noel' || previewTheme() === 'tet')"
                                      x-text="intensity === 'low' ? 'Hiệu ứng rơi: Nhẹ (~12 hạt)' : 'Hiệu ứng rơi: Vừa (~24 hạt)'"></span>
                            </div>

                            <p class="text-xs font-semibold text-slate-800 leading-relaxed" x-text="previewGreeting()"></p>

                            <div class="rounded-xl bg-white border border-slate-200/80 p-3 flex items-center justify-between">
                                <div>
                                    <div class="text-xs font-bold text-slate-900">MacBook Air M4 13 inch</div>
                                    <div class="text-[11px] text-slate-500">Nền card luôn trắng sáng dễ đọc</div>
                                </div>
                                <span class="px-3 py-1.5 rounded-lg text-[11px] font-bold text-white"
                                      :class="{
                                          'bg-blue-600': previewTheme() === 'default' || previewTheme() === 'back_to_school',
                                          'bg-red-700': previewTheme() === 'noel',
                                          'bg-red-600': previewTheme() === 'tet'
                                      }">
                                    Mua ngay
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lịch tự động & Câu chúc theo mùa -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">Lịch chạy tự động (Asia/Ho_Chi_Minh) &amp; Câu chúc mùa vụ</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Khi chọn chế độ <strong>Tự động theo lịch</strong>, hệ thống đối chiếu thời gian thực theo từng phút mà không cần chờ Cron.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <!-- Noel Schedule -->
                    <div class="rounded-2xl border border-red-200/80 bg-red-50/20 p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-red-800 flex items-center gap-1.5">
                                <i class="fa-regular fa-snowflake"></i>
                                <span>Mùa Noel (Tuyết rơi)</span>
                            </h3>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="seasonal_noel_starts_at" class="block text-[11px] font-bold text-slate-700 mb-1">Bắt đầu</label>
                                <input type="datetime-local" id="seasonal_noel_starts_at" name="seasonal_noel_starts_at"
                                       value="{{ old('seasonal_noel_starts_at', $seasonalDates['noel_starts_at'] ?? '') }}"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:border-blue-600 outline-none">
                            </div>
                            <div>
                                <label for="seasonal_noel_expires_at" class="block text-[11px] font-bold text-slate-700 mb-1">Kết thúc</label>
                                <input type="datetime-local" id="seasonal_noel_expires_at" name="seasonal_noel_expires_at"
                                       value="{{ old('seasonal_noel_expires_at', $seasonalDates['noel_expires_at'] ?? '') }}"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:border-blue-600 outline-none">
                            </div>
                        </div>
                        <div>
                            <label for="seasonal_noel_greeting" class="block text-[11px] font-bold text-slate-700 mb-1">Câu chúc / Slogan Noel</label>
                            <input type="text" id="seasonal_noel_greeting" name="seasonal_noel_greeting" maxlength="180" x-model="noelGreeting"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:border-blue-600 outline-none">
                        </div>
                    </div>

                    <!-- Tet Schedule -->
                    <div class="rounded-2xl border border-amber-200/80 bg-amber-50/25 p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-amber-900 flex items-center gap-1.5">
                                <i class="fa-solid fa-fan text-amber-600"></i>
                                <span>Mùa Tết (Hoa mai rơi)</span>
                            </h3>
                        </div>
                        <p class="text-[11px] text-amber-800 bg-amber-100/70 rounded-lg px-2.5 py-1.5">
                            Tết theo Âm lịch đổi ngày mỗi năm — Admin chỉnh khoảng ngày Dương lịch tại đây.
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="seasonal_tet_starts_at" class="block text-[11px] font-bold text-slate-700 mb-1">Bắt đầu</label>
                                <input type="datetime-local" id="seasonal_tet_starts_at" name="seasonal_tet_starts_at"
                                       value="{{ old('seasonal_tet_starts_at', $seasonalDates['tet_starts_at'] ?? '') }}"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:border-blue-600 outline-none">
                            </div>
                            <div>
                                <label for="seasonal_tet_expires_at" class="block text-[11px] font-bold text-slate-700 mb-1">Kết thúc</label>
                                <input type="datetime-local" id="seasonal_tet_expires_at" name="seasonal_tet_expires_at"
                                       value="{{ old('seasonal_tet_expires_at', $seasonalDates['tet_expires_at'] ?? '') }}"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:border-blue-600 outline-none">
                            </div>
                        </div>
                        <div>
                            <label for="seasonal_tet_greeting" class="block text-[11px] font-bold text-slate-700 mb-1">Câu chúc / Slogan Tết</label>
                            <input type="text" id="seasonal_tet_greeting" name="seasonal_tet_greeting" maxlength="180" x-model="tetGreeting"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:border-blue-600 outline-none">
                        </div>
                    </div>
                </div>

                <!-- Back to School Greeting & Campaign Sync -->
                <div class="rounded-2xl border border-blue-200/80 bg-blue-50/25 p-4 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-blue-900">Mùa Back to School</h3>
                            <p class="text-[11px] text-blue-800 mt-0.5">{{ $seasonalThemeData['back_to_school_summary'] ?? '' }}</p>
                        </div>
                        @if(auth()->user()?->hasPermission('manage_campaigns'))
                            <a href="{{ route('admin.marketing.campaigns.index') }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-bold shrink-0">
                                <span>Mở lịch chiến dịch Back to School</span>
                                <span>&rarr;</span>
                            </a>
                        @endif
                    </div>
                    <div>
                        <label for="seasonal_bts_greeting" class="block text-[11px] font-bold text-slate-700 mb-1">Câu chúc / Slogan Back to School</label>
                        <input type="text" id="seasonal_bts_greeting" name="seasonal_bts_greeting" maxlength="180" x-model="btsGreeting"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:border-blue-600 outline-none">
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold uppercase tracking-wider shadow-xs transition cursor-pointer">
                    Lưu Giao diện theo mùa
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function initStoreAddressSelectors() {
    const provinceSelect = document.getElementById('store_province');
    const wardSelect = document.getElementById('store_ward');
    if (!provinceSelect || !wardSelect) return;

    let provincesV2 = [];
    const wardsCache = {};

    function ensureOption(selectEl, value) {
        if (!value) return;
        const exists = Array.from(selectEl.options).some((opt) => opt.value === value);
        if (!exists) {
            const opt = document.createElement('option');
            opt.value = value;
            opt.textContent = value;
            selectEl.appendChild(opt);
        }
        selectEl.value = value;
    }

    async function fetchWithFallback(localUrl, directUrl, extractList = (d) => d) {
        try {
            const res = await fetch(localUrl);
            if (res.ok) {
                const json = await res.json();
                if (json.success && Array.isArray(json.data) && json.data.length > 0) {
                    return json.data;
                }
            }
        } catch (_) {}

        try {
            const directRes = await fetch(directUrl);
            if (directRes.ok) {
                const directJson = await directRes.json();
                const list = extractList(directJson);
                if (Array.isArray(list) && list.length > 0) {
                    return list;
                }
            }
        } catch (_) {}

        return [];
    }

    async function loadWardsByProvinceName(provinceName, selectedWard = '') {
        const matched = provincesV2.find((p) => p.name === provinceName);
        if (!matched || !matched.code) {
            if (selectedWard) {
                ensureOption(wardSelect, selectedWard);
            }
            return;
        }

        const code = matched.code;
        let wards = wardsCache[code];
        if (!wards) {
            wardSelect.innerHTML = '<option value="">Đang tải Phường / Xã...</option>';
            wardSelect.disabled = true;
            const url = '{{ route('api.locations.v2.wards', ['code' => '__CODE__']) }}'.replace('__CODE__', code);
            wards = await fetchWithFallback(
                url,
                `https://provinces.open-api.vn/api/v2/p/${code}?depth=2`,
                (d) => (d && Array.isArray(d.wards) ? d.wards : [])
            );
            if (wards.length > 0) {
                wardsCache[code] = wards;
            }
        }

        wardSelect.innerHTML = '<option value="">-- Chọn Phường / Xã --</option>';
        wards.forEach((w) => {
            const opt = document.createElement('option');
            opt.value = w.name;
            opt.textContent = w.name;
            wardSelect.appendChild(opt);
        });
        wardSelect.disabled = false;

        if (selectedWard) {
            ensureOption(wardSelect, selectedWard);
        }
    }

    (async function bootstrap() {
        provincesV2 = await fetchWithFallback(
            '{{ route('api.locations.v2.provinces') }}',
            'https://provinces.open-api.vn/api/v2/p/'
        );

        const initialWard = wardSelect.dataset.oldWard || wardSelect.value || '';
        if (provinceSelect.value) {
            await loadWardsByProvinceName(provinceSelect.value, initialWard);
        }
    })();

    provinceSelect.addEventListener('change', async () => {
        await loadWardsByProvinceName(provinceSelect.value, '');
    });
})();
</script>
@endsection
