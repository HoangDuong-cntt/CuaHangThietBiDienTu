@extends('layouts.admin')

@section('title', 'Địa chỉ cửa hàng & Vận chuyển')

@section('content')
<div class="space-y-6 max-w-5xl">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-1">
                <a href="{{ route('admin.entry') }}" class="hover:text-blue-600 transition">Quản trị</a>
                <span>&bull;</span>
                <span class="text-slate-800">Địa chỉ cửa hàng &amp; Vận chuyển</span>
            </nav>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">
                Địa chỉ Cửa hàng &amp; Chính sách Vận chuyển
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Hệ thống dùng Tỉnh/Thành phố của cửa hàng làm điểm xuất phát để tính phí ship theo tuyến khu vực (Nội tỉnh, Nội miền, Cận miền, Liên miền) và khối lượng đơn hàng.
            </p>
        </div>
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
