@extends('layouts.client')

@section('title', 'Thanh toán - D&D.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="page-heading">
        <div>
            <p class="eyebrow">HOÀN TẤT ĐẶT HÀNG</p>
            <h1>Thông tin thanh toán</h1>
        </div>
        <a class="text-link" href="{{ route('cart.index') }}">&larr; Quay lại giỏ hàng</a>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-2xl bg-rose-50 border border-rose-200/90 p-4 sm:p-5 text-rose-800 text-xs sm:text-sm shadow-2xs" role="alert">
            <div class="flex items-start gap-3">
                <i class="fa-solid fa-circle-exclamation text-rose-500 text-base mt-0.5 shrink-0"></i>
                <div class="space-y-1">
                    <p class="font-bold text-rose-900">Vui lòng kiểm tra lại thông tin đặt hàng:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    @if (session('status'))
        <p class="flash-message" role="status">{{ session('status') }}</p>
    @endif

    @if (session('coupon_warning'))
        <p class="form-errors" role="alert">{{ session('coupon_warning') }}</p>
    @endif

    <div class="checkout-layout">
        <form id="checkout-form" class="card checkout-form" action="{{ route('checkout.store') }}" method="POST" novalidate>
            @csrf
            <x-honeypot suffix="checkout" />

            @if($hasLikeNewItems ?? false)
                <div class="rounded-2xl bg-blue-50 border border-blue-200 p-3.5 text-xs text-blue-900 flex items-start gap-2.5">
                    <i class="fa-solid fa-lock text-blue-600 mt-0.5 shrink-0"></i>
                    <div>
                        <p class="font-extrabold">Đơn hàng có máy cũ Like New quản lý theo IMEI</p>
                        <p class="text-blue-800 mt-0.5">Ngay khi bấm Đặt hàng, hệ thống sẽ tự động <strong>khóa giữ chiếc IMEI này trong 15 phút</strong> để tránh trùng đơn và kích hoạt bảo hành điện tử theo đúng số IMEI khi bàn giao.</p>
                    </div>
                </div>
            @endif

            <section class="form-section">
                <h2>Hình thức nhận hàng</h2>
                @php $currentFulfillment = old('fulfillment_type', $selectedFulfillmentType ?? 'delivery'); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label data-fulfillment-card="delivery"
                           class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all {{ $currentFulfillment === 'delivery' ? 'border-blue-600 bg-blue-50/40 ring-1 ring-blue-600/20' : 'border-slate-200 bg-white' }}">
                        <input type="radio" name="fulfillment_type" value="delivery" class="mt-1 text-blue-600" @checked($currentFulfillment === 'delivery')>
                        <div>
                            <div class="text-sm font-bold text-slate-900">Giao hàng tận nơi</div>
                            <div class="text-xs text-slate-500 mt-0.5">Giao nhanh theo khu vực, hỗ trợ kiểm tra máy.</div>
                        </div>
                    </label>
                    <label data-fulfillment-card="store_pickup"
                           class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all {{ $currentFulfillment === 'store_pickup' ? 'border-blue-600 bg-blue-50/40 ring-1 ring-blue-600/20' : 'border-slate-200 bg-white' }}">
                        <input type="radio" name="fulfillment_type" value="store_pickup" class="mt-1 text-blue-600" @checked($currentFulfillment === 'store_pickup')>
                        <div>
                            <div class="text-sm font-bold text-slate-900">Đặt giữ &amp; nhận tại cửa hàng</div>
                            <div class="text-xs text-emerald-700 font-semibold mt-0.5">Miễn phí vận chuyển · Xem &amp; test máy trực tiếp</div>
                        </div>
                    </label>
                </div>

                @if (! empty($branchOptions))
                    <div class="mt-3 space-y-1.5 {{ $currentFulfillment === 'store_pickup' ? '' : 'hidden' }}" data-pickup-only>
                        <label class="block text-xs font-bold text-slate-700" for="pickup_branch_id">
                            Chọn chi nhánh đến xem &amp; nhận máy <span class="text-rose-500">*</span>
                        </label>
                        <select id="pickup_branch_id" name="pickup_branch_id" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm">
                            @foreach ($branchOptions as $branchOpt)
                                <option
                                    value="{{ $branchOpt['id'] }}"
                                    @selected((int) old('pickup_branch_id', $selectedBranchId) === (int) $branchOpt['id'])
                                >
                                    {{ $branchOpt['name'] }} — {{ $branchOpt['full_address'] }}
                                </option>
                            @endforeach
                        </select>
                        @error('pickup_branch_id')
                            <p class="text-[11px] font-medium text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </section>

            <section class="form-section">
                <h2 data-address-heading>{{ $currentFulfillment === 'store_pickup' ? 'Thông tin người đến nhận máy' : 'Địa chỉ nhận hàng' }}</h2>
                @if ($addresses->isNotEmpty())
                    <div class="space-y-1.5 {{ $currentFulfillment === 'store_pickup' ? 'hidden' : '' }}" data-delivery-only>
                        <label class="block text-xs font-bold text-slate-700" for="address_id">Chọn từ sổ địa chỉ</label>
                        <select id="address_id" name="address_id" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm">
                            <option value="">Nhập địa chỉ khác</option>
                            @foreach ($addresses as $address)
                                <option
                                    value="{{ $address->id }}"
                                    data-receiver-name="{{ $address->receiver_name }}"
                                    data-receiver-phone="{{ $address->receiver_phone }}"
                                    data-street-address="{{ $address->street_address }}"
                                    data-ward="{{ $address->ward }}"
                                    data-district="{{ $address->district }}"
                                    data-province="{{ $address->province }}"
                                    @selected(old('address_id', $address->is_default ? $address->id : null) == $address->id)
                                >
                                    {{ $address->receiver_name }} - {{ $address->receiver_phone }}: {{ $address->full_address }}
                                </option>
                            @endforeach
                        </select>
                        <p id="saved-address-hint" class="hidden text-xs text-blue-600 font-medium pt-1">
                            <i class="fa-solid fa-circle-check mr-1"></i>Đang sử dụng địa chỉ đã lưu ở trên. Chọn "Nhập địa chỉ khác" nếu muốn giao tới nơi mới.
                        </p>
                    </div>
                @endif

                <div class="address-fields space-y-4 pt-1" data-address-fields>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5" for="receiver_name">
                            Người nhận <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="receiver_name"
                            name="receiver_name"
                            value="{{ old('receiver_name', auth()->user()->name) }}"
                            placeholder="VD: Nguyễn Văn A"
                            autocomplete="name"
                            data-required-field="Vui lòng nhập họ tên người nhận."
                            class="{{ $errors->has('receiver_name') ? '!border-rose-400 !bg-rose-50/30' : '' }}"
                        >
                        <p class="field-error text-[11px] font-medium text-rose-600 mt-1 {{ $errors->has('receiver_name') ? '' : 'hidden' }}" data-error-for="receiver_name">
                            @error('receiver_name'){{ $message }}@enderror
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5" for="receiver_phone">
                            Số điện thoại <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="receiver_phone"
                            name="receiver_phone"
                            value="{{ old('receiver_phone', auth()->user()->phone) }}"
                            placeholder="VD: 0912345678"
                            inputmode="tel"
                            autocomplete="tel"
                            data-required-field="Vui lòng nhập số điện thoại nhận hàng."
                            class="{{ $errors->has('receiver_phone') ? '!border-rose-400 !bg-rose-50/30' : '' }}"
                        >
                        <p class="field-error text-[11px] font-medium text-rose-600 mt-1 {{ $errors->has('receiver_phone') ? '' : 'hidden' }}" data-error-for="receiver_phone">
                            @error('receiver_phone'){{ $message }}@enderror
                        </p>
                    </div>

                    <div class="space-y-4 {{ $currentFulfillment === 'store_pickup' ? 'hidden' : '' }}" data-delivery-only>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5" for="street_address">
                                Địa chỉ <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="street_address"
                                name="street_address"
                                value="{{ old('street_address') }}"
                                placeholder="VD: 123 Nguyễn Trãi (số nhà, tên đường)"
                                autocomplete="street-address"
                                data-required-field="Vui lòng nhập địa chỉ cụ thể (số nhà, tên đường)."
                                data-delivery-required
                                class="{{ $errors->has('street_address') ? '!border-rose-400 !bg-rose-50/30' : '' }}"
                            >
                            <p class="field-error text-[11px] font-medium text-rose-600 mt-1 {{ $errors->has('street_address') ? '' : 'hidden' }}" data-error-for="street_address">
                                @error('street_address'){{ $message }}@enderror
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5" for="province">
                                    Tỉnh / thành phố (34 tỉnh) <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    id="province"
                                    name="province"
                                    data-old-province="{{ old('province') }}"
                                    data-required-field="Vui lòng chọn tỉnh / thành phố."
                                    data-delivery-required
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm {{ $errors->has('province') ? '!border-rose-400 !bg-rose-50/30' : '' }}"
                                >
                                    <option value="">-- Chọn Tỉnh / Thành phố --</option>
                                </select>
                                <p class="field-error text-[11px] font-medium text-rose-600 mt-1 {{ $errors->has('province') ? '' : 'hidden' }}" data-error-for="province">
                                    @error('province'){{ $message }}@enderror
                                </p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5" for="ward">
                                    Phường / xã <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    id="ward"
                                    name="ward"
                                    data-old-ward="{{ old('ward') }}"
                                    data-required-field="Vui lòng chọn phường / xã."
                                    data-delivery-required
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm disabled:opacity-50 {{ $errors->has('ward') ? '!border-rose-400 !bg-rose-50/30' : '' }}"
                                    disabled
                                >
                                    <option value="">-- Chọn Tỉnh trước --</option>
                                </select>
                                <p class="field-error text-[11px] font-medium text-rose-600 mt-1 {{ $errors->has('ward') ? '' : 'hidden' }}" data-error-for="ward">
                                    @error('ward'){{ $message }}@enderror
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="form-section {{ $currentFulfillment === 'store_pickup' ? 'hidden' : '' }}" data-delivery-only>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <h2 class="!mb-0">Đơn vị vận chuyển</h2>
                    <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200" data-shipping-zone-badge>
                        {{ $shippingMethods[$selectedShippingMethod]['zone_label'] ?? 'Khu vực' }} · {{ $shippingMethods[$selectedShippingMethod]['eta'] ?? '' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mb-3">
                    <i class="fa-solid fa-warehouse text-slate-400 mr-1"></i>
                    Giao từ: <strong class="text-slate-700" data-origin-branch-text>{{ $storeOrigin['name'] }} — {{ $storeOrigin['full_address'] }}</strong>
                    &bull; Khối lượng ước tính: <strong class="text-slate-700" data-cart-weight>{{ number_format($weightGrams / 1000, 1) }} kg</strong>
                </p>

                @if (! empty($branchOptions))
                    <div class="mb-3 space-y-1.5">
                        <label class="block text-xs font-bold text-slate-700" for="branch_id">Chi nhánh xuất hàng</label>
                        <select id="branch_id" name="branch_id" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm">
                            <option value="">Tự động chọn chi nhánh gần nhất còn đủ hàng</option>
                            @foreach ($branchOptions as $branchOpt)
                                <option
                                    value="{{ $branchOpt['id'] }}"
                                    @selected(old('branch_id') == $branchOpt['id'])
                                    @disabled(! $branchOpt['has_stock'])
                                >
                                    {{ $branchOpt['name'] }} ({{ $branchOpt['province'] }}) — {{ $branchOpt['has_stock'] ? 'Còn đủ hàng' : 'Không đủ hàng' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <label class="field-label">Chọn dịch vụ giao hàng</label>
                <div class="space-y-2.5" id="shipping-method-list">
                    @foreach ($shippingMethods as $methodKey => $method)
                        @php
                            $isAvailable = $method['available'] ?? true;
                            $isSelected = $selectedShippingMethod === $methodKey;
                            $hasFreeship = $isAvailable && (($method['freeship_discount'] ?? 0) > 0);
                        @endphp
                        <label
                            data-shipping-card="{{ $methodKey }}"
                            class="flex items-center justify-between gap-3 p-3.5 rounded-xl border transition-all {{ $isAvailable ? 'cursor-pointer' : 'cursor-not-allowed opacity-55 bg-slate-50' }} {{ $isSelected ? 'border-blue-600 bg-blue-50/40 ring-1 ring-blue-600/20' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                        >
                            <div class="flex items-start gap-3">
                                <input
                                    type="radio"
                                    name="shipping_method"
                                    value="{{ $methodKey }}"
                                    class="mt-1 text-blue-600 focus:ring-blue-500"
                                    data-label="{{ $method['label'] }}"
                                    data-fee="{{ $method['fee'] }}"
                                    data-original-fee="{{ $method['original_fee'] ?? $method['fee'] }}"
                                    data-freeship-discount="{{ $method['freeship_discount'] ?? 0 }}"
                                    data-eta="{{ $method['eta'] ?? '' }}"
                                    data-zone-label="{{ $method['zone_label'] ?? '' }}"
                                    @checked($isSelected)
                                    @disabled(! $isAvailable)
                                >
                                <div>
                                    <div class="text-sm font-bold text-slate-900" data-card-label>{{ $method['label'] }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5" data-card-eta>
                                        {{ $isAvailable ? ($method['eta'] ?? '') : 'Không hỗ trợ ngoại tỉnh' }}
                                    </div>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span
                                    data-card-original-fee
                                    class="block text-[11px] line-through text-slate-400 {{ $hasFreeship ? '' : 'hidden' }}"
                                >
                                    {{ number_format($method['original_fee'] ?? $method['fee'], 0, ',', '.') }} ₫
                                </span>
                                <span
                                    data-card-fee
                                    class="text-sm font-extrabold {{ $isAvailable && ($method['fee'] ?? 0) === 0 ? 'text-emerald-600' : 'text-slate-900' }}"
                                >
                                    @if(! $isAvailable)
                                        —
                                    @elseif(($method['fee'] ?? 0) === 0)
                                        Miễn phí
                                    @else
                                        {{ number_format($method['fee'], 0, ',', '.') }} ₫
                                    @endif
                                </span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="form-section">
                <h2>Phương thức thanh toán</h2>
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="cod" @checked(old('payment_method', 'cod') === 'cod')>
                    <span><strong>Thanh toán khi nhận hàng (COD)</strong><small>Thanh toán trực tiếp cho đơn vị vận chuyển.</small></span>
                </label>
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="vnpay" @checked(old('payment_method') === 'vnpay') @disabled(! $vnpayEnabled)>
                    <span>
                        <strong>Thanh toán trực tuyến VNPay</strong>
                        <small>{{ $vnpayEnabled ? ($vnpayMode === 'production' ? 'Thanh toán trực tuyến qua cổng VNPay.' : 'Thanh toán trực tuyến qua cổng VNPay (môi trường thử nghiệm).') : 'Phương thức thanh toán trực tuyến hiện chưa khả dụng.' }}</small>
                    </span>
                </label>
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="bank_transfer" @checked(old('payment_method') === 'bank_transfer') @disabled(! $bankTransferEnabled)>
                    <span>
                        <strong>Chuyển khoản ngân hàng bằng QR</strong>
                        <small>{{ $bankTransferEnabled ? 'SePay tự xác nhận sau khi nhận đủ tiền và đúng mã đơn.' : 'Phương thức chưa được cấu hình.' }}</small>
                    </span>
                </label>
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="momo" @checked(old('payment_method') === 'momo') @disabled(! $momoEnabled)>
                    <span>
                        <strong>Ví MoMo</strong>
                        <small>{{ $momoEnabled ? 'Thanh toán nhanh qua ứng dụng ví MoMo.' : 'Cổng thanh toán MoMo hiện chưa được cấu hình.' }}</small>
                    </span>
                </label>
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="paypal" @checked(old('payment_method') === 'paypal') @disabled(! $paypalEnabled)>
                    <span>
                        <strong>Thanh toán quốc tế PayPal</strong>
                        <small>{{ $paypalEnabled ? ($paypalMode === 'production' ? 'Thanh toán trực tuyến qua tài khoản PayPal (tự động quy đổi USD).' : 'Thanh toán trực tuyến qua PayPal Sandbox (tự động quy đổi USD).') : 'Cổng thanh toán PayPal hiện chưa được cấu hình.' }}</small>
                    </span>
                </label>
            </section>

            <section class="form-section">
                <label class="block text-xs font-bold text-slate-700" for="note">Ghi chú đơn hàng</label>
                <textarea id="note" name="note" rows="3" placeholder="VD: Giao giờ hành chính, gọi trước khi giao...">{{ old('note') }}</textarea>

                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                    <label class="inline-flex items-center gap-2.5 text-sm font-bold text-slate-900 cursor-pointer">
                        <input
                            type="checkbox"
                            name="invoice_requested"
                            id="invoice_requested"
                            value="1"
                            @checked(old('invoice_requested'))
                            class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        >
                        <span>Xuất hóa đơn công ty (VAT / GTGT)</span>
                    </label>

                    <div id="vat-invoice-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-3 {{ old('invoice_requested') ? '' : 'hidden' }}">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1" for="invoice_company_name">Tên công ty <span class="text-rose-500">*</span></label>
                            <input type="text" id="invoice_company_name" name="invoice_company_name" value="{{ old('invoice_company_name') }}" placeholder="Công ty TNHH Công Nghệ ABC" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1" for="invoice_tax_code">Mã số thuế <span class="text-rose-500">*</span></label>
                            <input type="text" id="invoice_tax_code" name="invoice_tax_code" value="{{ old('invoice_tax_code') }}" placeholder="0123456789 hoặc 0123456789-001" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1" for="invoice_email">Email nhận e-invoice <span class="text-rose-500">*</span></label>
                            <input type="email" id="invoice_email" name="invoice_email" value="{{ old('invoice_email') }}" placeholder="ketoan@congty.vn" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1" for="invoice_address">Địa chỉ xuất hóa đơn <span class="text-rose-500">*</span></label>
                            <input type="text" id="invoice_address" name="invoice_address" value="{{ old('invoice_address') }}" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/TP" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                    </div>
                </div>
                <script>
                    (() => {
                        const toggle = document.getElementById('invoice_requested');
                        const fields = document.getElementById('vat-invoice-fields');
                        if (!toggle || !fields) return;
                        toggle.addEventListener('change', () => {
                            fields.classList.toggle('hidden', !toggle.checked);
                        });
                    })();
                </script>
            </section>

            <section class="form-section">
                <h2>Đổi điểm hội viên</h2>
                <input
                    id="points_to_use"
                    name="points_to_use"
                    type="hidden"
                    value="{{ $pointsToUse > 0 && $maximumRedeemablePoints > 0 ? min($pointsToUse, $maximumRedeemablePoints) : 0 }}"
                    data-available-points="{{ $availablePoints }}"
                    data-max-points="{{ $maximumRedeemablePoints }}"
                    data-point-value="{{ $pointValueVnd }}"
                >
                <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3">
                    <div class="min-w-0 space-y-0.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-bold text-slate-900">
                                Dùng {{ number_format($maximumRedeemablePoints, 0, ',', '.') }} điểm hội viên
                            </span>
                            @if ($maximumRedeemablePoints > 0)
                                <span class="inline-flex items-center rounded-md bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-xs font-bold text-emerald-700">
                                    -{{ number_format($maximumRedeemablePoints * $pointValueVnd, 0, ',', '.') }} ₫
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500">
                            Bạn có <strong class="text-slate-700">{{ number_format($availablePoints, 0, ',', '.') }} điểm</strong>
                            · Tối đa {{ $maximumRedemptionPercent ?? 5 }}%/sản phẩm ({{ number_format($pointValueVnd, 0, ',', '.') }} ₫/điểm).
                        </p>
                    </div>
                    <label class="loyalty-switch {{ $maximumRedeemablePoints <= 0 ? 'is-disabled' : '' }}" aria-label="Bật/tắt dùng điểm hội viên">
                        <input
                            type="checkbox"
                            role="switch"
                            data-points-toggle
                            @checked($pointsToUse > 0 && $maximumRedeemablePoints > 0)
                            @disabled($maximumRedeemablePoints <= 0)
                            class="loyalty-switch-input"
                        >
                        <span class="loyalty-switch-track" aria-hidden="true">
                            <span class="loyalty-switch-thumb"></span>
                        </span>
                    </label>
                    <style>
                        .loyalty-switch {
                            position: relative;
                            display: inline-flex;
                            align-items: center;
                            flex-shrink: 0;
                            cursor: pointer;
                            user-select: none;
                        }
                        .loyalty-switch.is-disabled {
                            cursor: not-allowed;
                            opacity: 0.55;
                        }
                        .loyalty-switch-input {
                            position: absolute;
                            opacity: 0;
                            width: 1px;
                            height: 1px;
                            pointer-events: none;
                        }
                        .loyalty-switch-track {
                            position: relative;
                            display: inline-block;
                            width: 48px;
                            height: 26px;
                            border-radius: 9999px;
                            background-color: #cbd5e1;
                            transition: background-color 0.2s ease;
                            box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.12);
                        }
                        .loyalty-switch-thumb {
                            position: absolute;
                            top: 3px;
                            left: 3px;
                            width: 20px;
                            height: 20px;
                            border-radius: 9999px;
                            background-color: #ffffff;
                            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.25);
                            transition: transform 0.2s ease;
                        }
                        .loyalty-switch-input:checked + .loyalty-switch-track {
                            background-color: #16a34a;
                        }
                        .loyalty-switch-input:checked + .loyalty-switch-track .loyalty-switch-thumb {
                            transform: translateX(22px);
                        }
                        .loyalty-switch-input:focus-visible + .loyalty-switch-track {
                            outline: 2px solid #16a34a;
                            outline-offset: 2px;
                        }
                    </style>
                </div>
                @if ($maximumRedeemablePoints <= 0)
                    <div
                        data-points-suggestion
                        class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900"
                    >
                        @if ($availablePoints <= 0)
                            Bạn hiện có <strong>0 điểm</strong> khả dụng nên chưa thể áp dụng giảm giá bằng điểm.
                        @else
                            Đơn hàng hiện tại có mức giảm tối đa bằng điểm là <strong>0 điểm</strong>.
                        @endif
                    </div>
                @endif
                <p data-points-preview class="hidden text-xs text-emerald-700 font-medium mt-2" role="status"></p>
                <p data-points-error class="hidden text-xs text-rose-600 mt-1.5" role="alert"></p>
                @error('points_to_use')
                    <p class="text-xs text-rose-600 mt-1" role="alert">{{ $message }}</p>
                @enderror
            </section>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
                <p class="font-bold text-slate-900">Chính sách đổi trả và hoàn tiền</p>
                <ul class="mt-1 list-inside list-disc space-y-1">
                    <li>Đổi ý trong 7 ngày từ khi nhận hàng nếu sản phẩm chưa qua sử dụng và còn đầy đủ phụ kiện.</li>
                    <li>Hàng lỗi hoặc giao sai được tiếp nhận kiểm tra theo luồng riêng; thời hạn đổi ý 7 ngày không áp dụng cho các yêu cầu này.</li>
                    <li>Khách chịu phí gửi trả nếu đổi ý; cửa hàng chịu phí khi xác nhận hàng lỗi hoặc giao sai.</li>
                    <li>Tiền hoàn tính theo số tiền thực trả sau giảm giá; điểm đã dùng được cộng lại theo tỷ lệ. Phí giao hàng được hoàn khi trả toàn bộ đơn do lỗi cửa hàng.</li>
                    <li>Ưu tiên hoàn về phương thức thanh toán ban đầu; nếu chưa hỗ trợ, cửa hàng hoàn thủ công qua chuyển khoản.</li>
                </ul>
            </div>
            <button class="button button-primary button-full" type="submit">Đặt hàng</button>
        </form>

        <aside class="order-summary card">
            <h2>Đơn hàng</h2>
            @foreach ($items as $item)
                @php
                    $usedUnit = $item['used_unit'] ?? null;
                    $warrantyPkg = $item['warranty_package'] ?? null;
                @endphp
                <div class="summary-product">
                    <div class="min-w-0 pr-2">
                        <span class="block font-semibold text-slate-900">{{ $item['variant']->product->name }} × {{ $item['quantity'] }}</span>
                        @if($usedUnit)
                            <span class="block text-[11px] text-slate-500 mt-0.5">
                                {{ $usedUnit->gradeLabel() }} · Pin {{ $usedUnit->battery_health_percent }}% · IMEI {{ $usedUnit->maskedImei() }}
                            </span>
                        @endif
                        @if($warrantyPkg)
                            <span class="block text-[11px] text-blue-700 font-medium mt-0.5">
                                + {{ $warrantyPkg->name }}
                            </span>
                        @endif
                    </div>
                    <strong class="shrink-0">{{ number_format($item['lineTotal'], 0, ',', '.') }} ₫</strong>
                </div>
            @endforeach
            <div class="summary-line"><span>Tạm tính</span><strong>{{ number_format($subtotal, 0, ',', '.') }} ₫</strong></div>
            @php
                $activeShippingMethod = $shippingMethods[$selectedShippingMethod] ?? [];
                $activeOriginalFee = (int) ($activeShippingMethod['original_fee'] ?? $shippingFee);
                $activeFreeshipDiscount = (int) ($activeShippingMethod['freeship_discount'] ?? 0);
                $freeshipThreshold = (int) \App\Models\StoreSetting::getValue('freeship_min_subtotal', config('store.freeship.min_subtotal', 5000000));
            @endphp
            <div class="summary-line">
                <span>Phí vận chuyển · <span data-shipping-method-label>{{ $activeShippingMethod['label'] ?? '' }}</span></span>
                <strong data-shipping-fee>{{ number_format($activeOriginalFee, 0, ',', '.') }} ₫</strong>
            </div>
            <div class="summary-line text-emerald-600 text-xs {{ $activeFreeshipDiscount > 0 ? '' : 'hidden' }}" data-freeship-row>
                <span>Hỗ trợ Freeship đơn từ {{ number_format($freeshipThreshold, 0, ',', '.') }} ₫</span>
                <strong data-freeship-discount>-{{ number_format($activeFreeshipDiscount, 0, ',', '.') }} ₫</strong>
            </div>
            @if (($bundleDiscount ?? 0) > 0)
                <div class="summary-line text-blue-700">
                    <span>Giảm giá mua kèm (Combo)</span>
                    <strong>-{{ number_format($bundleDiscount, 0, ',', '.') }} ₫</strong>
                </div>
            @endif
            <div class="summary-line text-rose-600 hidden" data-payment-promo-row>
                <span>Ưu đãi cổng thanh toán</span>
                <strong data-payment-promo-discount>-0 ₫</strong>
            </div>
            @if ($coupon)
                <div class="summary-line">
                    <span>Giảm giá · {{ $coupon->code }}</span>
                    <strong>-{{ number_format($coupon->discountAmount, 0, ',', '.') }} ₫</strong>
                </div>
            @endif
            <div class="summary-line text-emerald-700 {{ $loyaltyDiscountAmount > 0 ? '' : 'hidden' }}" data-loyalty-discount-row>
                <span>Đổi điểm hội viên</span>
                <strong data-loyalty-discount>-{{ number_format($loyaltyDiscountAmount, 0, ',', '.') }} ₫</strong>
            </div>
            <form class="coupon-form" action="{{ route('checkout.coupon.apply') }}" method="POST">
                @csrf
                <input type="hidden" name="use_loyalty_points" value="{{ $pointsToUse > 0 && $maximumRedeemablePoints > 0 ? '1' : '0' }}" data-coupon-use-points>
                <label class="field-label" for="coupon_code">Mã voucher ưu đãi</label>
                <div class="coupon-form-row">
                    <input
                        id="coupon_code"
                        name="coupon_code"
                        value="{{ old('coupon_code', $coupon?->code ?? '') }}"
                        autocomplete="off"
                        placeholder="Nhập mã voucher"
                        required
                    >
                    <button class="button button-secondary" type="submit">Áp dụng</button>
                </div>
                @if ($coupon)
                    <p class="coupon-applied" role="status">{{ $coupon->message }}</p>
                @endif
            </form>
            <div class="summary-total">
                <span>Tổng thanh toán</span>
                <strong
                    data-checkout-total
                    data-total="{{ (int) round($subtotal - $discountAmount + $shippingFee) }}"
                    data-subtotal="{{ (int) round($subtotal) }}"
                    data-discount="{{ (int) round($discountAmount) }}"
                    data-loyalty-discount="{{ $loyaltyDiscountAmount }}"
                    data-point-value="{{ $pointValueVnd }}"
                    data-max-points="{{ $maximumRedeemablePoints }}"
                    data-payment-promos='@json($paymentPromoDiscounts ?? [])'
                    data-payment-max-points='@json($paymentPromoMaxPoints ?? [])'
                >
                    {{ number_format($subtotal - $discountAmount - $loyaltyDiscountAmount + $shippingFee, 0, ',', '.') }} ₫
                </strong>
            </div>
        </aside>
    </div>
</div>

@push('scripts')
<script>
(function initCheckoutValidation() {
    const paymentReturnMarker = 'checkout-payment-return-to-orders';
    const navigationEntry = performance.getEntriesByType('navigation')[0];
    if (navigationEntry?.type !== 'back_forward') {
        sessionStorage.removeItem(paymentReturnMarker);
    }
    window.addEventListener('pageshow', (event) => {
        if (
            (event.persisted || navigationEntry?.type === 'back_forward')
            && sessionStorage.getItem(paymentReturnMarker) === '1'
        ) {
            sessionStorage.removeItem(paymentReturnMarker);
            window.location.replace(@json(route('orders.index')));
        }
    });

    const form = document.getElementById('checkout-form');
    if (!form) return;

    const addressSelect = document.getElementById('address_id');
    const addressFieldsBox = form.querySelector('[data-address-fields]');
    const savedAddressHint = document.getElementById('saved-address-hint');
    const clientAlert = document.getElementById('checkout-client-alert');
    const clientAlertText = document.getElementById('checkout-client-alert-text');
    const requiredInputs = Array.from(form.querySelectorAll('[data-required-field]'));
    function setFieldError(input, message) {
        input.classList.add('!border-rose-400', '!bg-rose-50/30');
        const errorEl = form.querySelector(`[data-error-for="${input.name}"]`);
        if (errorEl) {
            errorEl.textContent = message;
            errorEl.classList.remove('hidden');
        }
    }

    function clearFieldError(input) {
        input.classList.remove('!border-rose-400', '!bg-rose-50/30');
        const errorEl = form.querySelector(`[data-error-for="${input.name}"]`);
        if (errorEl) {
            errorEl.textContent = '';
            errorEl.classList.add('hidden');
        }
    }

    const provinceSelect = document.getElementById('province');
    const wardSelect = document.getElementById('ward');
    let provincesV2List = [];
    const wardsV2Cache = {};

    function ensureSelectOption(selectEl, value) {
        if (!selectEl || !value) return;
        const exists = Array.from(selectEl.options).some((opt) => opt.value === value);
        if (!exists) {
            const opt = document.createElement('option');
            opt.value = value;
            opt.textContent = value;
            selectEl.appendChild(opt);
        }
        selectEl.value = value;
    }

    async function fetchLocationListWithFallback(localUrl, directUrl, extractList = (d) => d) {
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

    async function loadCheckoutProvinces34() {
        if (!provinceSelect) return;
        try {
            provincesV2List = await fetchLocationListWithFallback(
                '{{ route('api.locations.v2.provinces') }}',
                'https://provinces.open-api.vn/api/v2/p/'
            );

            const currentVal = provinceSelect.value || provinceSelect.dataset.oldProvince || '';
            provinceSelect.innerHTML = '<option value="">-- Chọn Tỉnh / Thành phố --</option>';
            provincesV2List.forEach((p) => {
                const opt = document.createElement('option');
                opt.value = p.name;
                opt.textContent = p.name;
                opt.dataset.code = p.code;
                provinceSelect.appendChild(opt);
            });

            if (currentVal) {
                ensureSelectOption(provinceSelect, currentVal);
                const matched = provincesV2List.find((p) => p.name === currentVal);
                if (matched) {
                    await loadCheckoutWards34(matched.code, wardSelect?.value || wardSelect?.dataset.oldWard || '');
                }
            }
        } catch (err) {
            console.error('Lỗi tải danh sách 34 tỉnh thành:', err);
        }
    }

    async function loadCheckoutWards34(provinceCode, selectedWard = '') {
        if (!wardSelect) return;
        if (!provinceCode) {
            wardSelect.innerHTML = '<option value="">-- Chọn Tỉnh trước --</option>';
            wardSelect.disabled = true;
            return;
        }

        let wards = wardsV2Cache[provinceCode];
        if (!wards) {
            wardSelect.innerHTML = '<option value="">Đang tải Phường / Xã...</option>';
            wardSelect.disabled = true;
            const url = '{{ route('api.locations.v2.wards', ['code' => '__CODE__']) }}'.replace('__CODE__', provinceCode);
            wards = await fetchLocationListWithFallback(
                url,
                `https://provinces.open-api.vn/api/v2/p/${provinceCode}?depth=2`,
                (d) => (d && Array.isArray(d.wards) ? d.wards : [])
            );
            if (wards.length > 0) {
                wardsV2Cache[provinceCode] = wards;
            }
        }

        wardSelect.innerHTML = '<option value="">-- Chọn Phường / Xã --</option>';
        wards.forEach((w) => {
            const opt = document.createElement('option');
            opt.value = w.name;
            opt.textContent = w.name;
            wardSelect.appendChild(opt);
        });

        const usingSaved = Boolean(addressSelect && addressSelect.value.trim() !== '');
        wardSelect.disabled = usingSaved || wards.length === 0;
        if (selectedWard) {
            ensureSelectOption(wardSelect, selectedWard);
        }
    }

    function syncSavedAddressState() {
        const isPickup = form.querySelector('input[name="fulfillment_type"]:checked')?.value === 'store_pickup';
        const usingSaved = !isPickup && Boolean(addressSelect && addressSelect.value.trim() !== '');
        const selectedAddress = addressSelect?.selectedOptions[0];
        const savedValues = {
            receiver_name: selectedAddress?.dataset.receiverName,
            receiver_phone: selectedAddress?.dataset.receiverPhone,
            street_address: selectedAddress?.dataset.streetAddress,
            ward: selectedAddress?.dataset.ward,
            province: selectedAddress?.dataset.province,
        };

        if (addressFieldsBox) {
            addressFieldsBox.classList.toggle('opacity-50', usingSaved);
            addressFieldsBox.classList.toggle('pointer-events-none', usingSaved);
        }
        requiredInputs.forEach((input) => {
            input.disabled = usingSaved;
            if (usingSaved && savedValues[input.name] !== undefined) {
                if (input.tagName === 'SELECT') {
                    ensureSelectOption(input, savedValues[input.name]);
                } else {
                    input.value = savedValues[input.name];
                }
            }
        });
        if (!usingSaved && wardSelect && provinceSelect) {
            wardSelect.disabled = provinceSelect.value.trim() === '';
        }
        if (savedAddressHint) {
            savedAddressHint.classList.toggle('hidden', !usingSaved);
        }
        if (usingSaved) {
            requiredInputs.forEach(clearFieldError);
            if (clientAlert) clientAlert.classList.add('hidden');
        }
    }

    const fulfillmentRadios = Array.from(form.querySelectorAll('input[name="fulfillment_type"]'));
    const deliveryOnlyEls = Array.from(form.querySelectorAll('[data-delivery-only]'));
    const pickupOnlyEls = Array.from(form.querySelectorAll('[data-pickup-only]'));
    const addressHeadingEl = form.querySelector('[data-address-heading]');

    function syncFulfillmentUI() {
        const isPickup = form.querySelector('input[name="fulfillment_type"]:checked')?.value === 'store_pickup';
        fulfillmentRadios.forEach((r) => {
            const card = r.closest('[data-fulfillment-card]');
            if (!card) return;
            const active = r.checked;
            card.classList.toggle('border-blue-600', active);
            card.classList.toggle('bg-blue-50/40', active);
            card.classList.toggle('ring-1', active);
            card.classList.toggle('ring-blue-600/20', active);
            card.classList.toggle('border-slate-200', !active);
            card.classList.toggle('bg-white', !active);
        });
        deliveryOnlyEls.forEach((el) => el.classList.toggle('hidden', isPickup));
        pickupOnlyEls.forEach((el) => el.classList.toggle('hidden', !isPickup));
        if (addressHeadingEl) {
            addressHeadingEl.textContent = isPickup ? 'Thông tin người đến nhận máy' : 'Địa chỉ nhận hàng';
        }
        syncSavedAddressState();
        updateSummaryTotals();
    }

    fulfillmentRadios.forEach((r) => r.addEventListener('change', syncFulfillmentUI));

    if (addressSelect) {
        addressSelect.addEventListener('change', syncSavedAddressState);
        syncSavedAddressState();
    }
    loadCheckoutProvinces34();

    // ===== Dynamic Shipping Quote (Zone + Weight + Freeship) =====
    const branchSelect = document.getElementById('branch_id');
    const originBranchTextEl = document.querySelector('[data-origin-branch-text]');
    const shippingList = document.getElementById('shipping-method-list');
    const shippingRadios = Array.from(form.querySelectorAll('input[name="shipping_method"]'));
    const shippingFeeEl = document.querySelector('[data-shipping-fee]');
    const freeshipRowEl = document.querySelector('[data-freeship-row]');
    const freeshipDiscountEl = document.querySelector('[data-freeship-discount]');
    const shippingLabelEl = document.querySelector('[data-shipping-method-label]');
    const shippingZoneBadgeEl = document.querySelector('[data-shipping-zone-badge]');
    const checkoutTotalEl = document.querySelector('[data-checkout-total]');
    const pointsInputEl = document.getElementById('points_to_use');
    const pointsToggleEl = document.querySelector('[data-points-toggle]');
    const couponUsePointsEl = document.querySelector('[data-coupon-use-points]');
    const pointsSuggestionEl = document.querySelector('[data-points-suggestion]');
    const pointsPreviewEl = document.querySelector('[data-points-preview]');
    const pointsErrorEl = document.querySelector('[data-points-error]');
    const checkoutFormEl = pointsInputEl?.closest('form');
    const loyaltyDiscountRowEl = document.querySelector('[data-loyalty-discount-row]');
    const loyaltyDiscountEl = document.querySelector('[data-loyalty-discount]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    function formatVnd(amount) {
        return new Intl.NumberFormat('vi-VN').format(Math.max(0, Math.round(amount))) + ' ₫';
    }

    function syncCardActiveStyles() {
        shippingRadios.forEach((radio) => {
            const card = radio.closest('[data-shipping-card]');
            if (!card) return;
            const isSelected = radio.checked && !radio.disabled;
            card.classList.toggle('border-blue-600', isSelected);
            card.classList.toggle('bg-blue-50/40', isSelected);
            card.classList.toggle('ring-1', isSelected);
            card.classList.toggle('ring-blue-600/20', isSelected);
            card.classList.toggle('border-slate-200', !isSelected);
            card.classList.toggle('bg-white', !isSelected && !radio.disabled);
        });
    }

    function updateSummaryTotals() {
        const isPickup = form.querySelector('input[name="fulfillment_type"]:checked')?.value === 'store_pickup';
        const selectedRadio = shippingRadios.find((r) => r.checked) || shippingRadios.find((r) => !r.disabled);

        const fee = isPickup ? 0 : Math.max(0, parseFloat(selectedRadio?.dataset.fee || '0') || 0);
        const originalFee = isPickup ? 0 : Math.max(0, parseFloat(selectedRadio?.dataset.originalFee || String(fee)) || 0);
        const freeshipDiscount = isPickup ? 0 : Math.max(0, parseFloat(selectedRadio?.dataset.freeshipDiscount || '0') || 0);
        const label = isPickup ? 'Nhận tại cửa hàng' : (selectedRadio?.dataset.label || '');

        if (shippingFeeEl) shippingFeeEl.textContent = isPickup ? 'Miễn phí' : formatVnd(originalFee);
        if (freeshipRowEl && freeshipDiscountEl) {
            freeshipDiscountEl.textContent = '-' + formatVnd(freeshipDiscount);
            freeshipRowEl.classList.toggle('hidden', freeshipDiscount <= 0);
        }
        if (shippingLabelEl) shippingLabelEl.textContent = label;
        if (!isPickup && shippingZoneBadgeEl && selectedRadio?.dataset.zoneLabel) {
            shippingZoneBadgeEl.textContent = `${selectedRadio.dataset.zoneLabel} · ${selectedRadio.dataset.eta || ''}`;
        }
        if (checkoutTotalEl) {
            const subtotal = parseFloat(checkoutTotalEl.dataset.subtotal || '0') || 0;
            const discount = parseFloat(checkoutTotalEl.dataset.discount || '0') || 0;
            const selectedMethod = document.querySelector('input[name="payment_method"]:checked')?.value || 'cod';
            let paymentPromos = {};
            let paymentMaxPointsMap = {};
            try { paymentPromos = JSON.parse(checkoutTotalEl.dataset.paymentPromos || '{}'); } catch {}
            try { paymentMaxPointsMap = JSON.parse(checkoutTotalEl.dataset.paymentMaxPoints || '{}'); } catch {}
            const paymentPromoDiscount = Math.max(0, parseFloat(paymentPromos[selectedMethod] || '0') || 0);
            const paymentPromoRowEl = document.querySelector('[data-payment-promo-row]');
            const paymentPromoDiscountEl = document.querySelector('[data-payment-promo-discount]');
            if (paymentPromoRowEl && paymentPromoDiscountEl) {
                paymentPromoRowEl.classList.toggle('hidden', paymentPromoDiscount <= 0);
                paymentPromoDiscountEl.textContent = '-' + formatVnd(paymentPromoDiscount);
            }
            const pointValue = parseInt(checkoutTotalEl.dataset.pointValue || '0', 10) || 0;
            const fallbackMaxPoints = parseInt(checkoutTotalEl.dataset.maxPoints || '0', 10) || 0;
            const maxPoints = Object.prototype.hasOwnProperty.call(paymentMaxPointsMap, selectedMethod)
                ? (parseInt(paymentMaxPointsMap[selectedMethod], 10) || 0)
                : fallbackMaxPoints;
            if (pointsInputEl) {
                pointsInputEl.dataset.maxPoints = String(maxPoints);
            }
            const requestedPoints = Math.max(0, parseInt(pointsInputEl?.value || '0', 10) || 0);
            const loyaltyDiscount = Math.min(requestedPoints, maxPoints) * pointValue;
            const total = Math.max(0, subtotal - discount - paymentPromoDiscount - loyaltyDiscount + fee);
            checkoutTotalEl.dataset.total = String(Math.round(total));
            checkoutTotalEl.textContent = formatVnd(total);
            if (loyaltyDiscountRowEl && loyaltyDiscountEl) {
                loyaltyDiscountRowEl.classList.toggle('hidden', loyaltyDiscount <= 0);
                loyaltyDiscountEl.textContent = '-' + formatVnd(loyaltyDiscount);
            }
        }

        syncCardActiveStyles();
    }

    function validatePointsInput() {
        if (!pointsInputEl) return { valid: true, points: 0 };

        const raw = pointsInputEl.value.trim();
        const availablePoints = parseInt(pointsInputEl.dataset.availablePoints || '0', 10) || 0;
        const maxPoints = parseInt(pointsInputEl.dataset.maxPoints || '0', 10) || 0;
        const pointValue = parseInt(pointsInputEl.dataset.pointValue || '0', 10) || 0;
        const fmt = (n) => new Intl.NumberFormat('vi-VN').format(n);

        let errorMessage = '';
        let validPoints = 0;

        if (raw !== '') {
            if (!/^\d+$/.test(raw)) {
                errorMessage = 'Số điểm muốn dùng phải là số nguyên lớn hơn hoặc bằng 0.';
            } else {
                const parsed = parseInt(raw, 10);
                if (parsed > availablePoints) {
                    errorMessage = `Số điểm nhập (${fmt(parsed)}) vượt quá số dư khả dụng (${fmt(availablePoints)} điểm). Vui lòng nhập tối đa ${fmt(Math.min(availablePoints, maxPoints))} điểm.`;
                } else if (parsed > maxPoints) {
                    errorMessage = `Số điểm nhập (${fmt(parsed)}) vượt quá giới hạn tối đa của đơn (${fmt(maxPoints)} điểm). Vui lòng nhập từ 0 đến ${fmt(maxPoints)} điểm.`;
                } else {
                    validPoints = parsed;
                }
            }
        }

        if (pointsErrorEl) {
            pointsErrorEl.textContent = errorMessage;
            pointsErrorEl.classList.toggle('hidden', errorMessage === '');
        }

        pointsInputEl.classList.toggle('border-rose-500', errorMessage !== '');
        pointsInputEl.classList.toggle('border-slate-200', errorMessage === '');

        if (pointsPreviewEl) {
            if (errorMessage === '' && validPoints > 0) {
                pointsPreviewEl.textContent = `Áp dụng ${fmt(validPoints)} điểm — giảm ${formatVnd(validPoints * pointValue)}.`;
                pointsPreviewEl.classList.remove('hidden');
            } else {
                pointsPreviewEl.textContent = '';
                pointsPreviewEl.classList.add('hidden');
            }
        }

        return { valid: errorMessage === '', points: validPoints };
    }

    syncFulfillmentUI();
    validatePointsInput();

    pointsToggleEl?.addEventListener('change', () => {
        if (!pointsInputEl) return;
        const maxPoints = parseInt(pointsInputEl.dataset.maxPoints || '0', 10) || 0;
        const isEnabled = pointsToggleEl.checked && maxPoints > 0;
        pointsInputEl.value = isEnabled ? String(maxPoints) : '0';
        if (couponUsePointsEl) {
            couponUsePointsEl.value = isEnabled ? '1' : '0';
        }
        validatePointsInput();
        updateSummaryTotals();
    });

    checkoutFormEl?.addEventListener('submit', (event) => {
        const result = validatePointsInput();
        if (!result.valid) {
            event.preventDefault();
            pointsSuggestionEl?.classList.remove('hidden');
            pointsInputEl?.focus();
        }
    });

    let quoteTimer = null;
    async function refreshShippingQuote() {
        if (!shippingList) return;
        const usingSaved = Boolean(addressSelect && addressSelect.value.trim() !== '');
        const payload = usingSaved
            ? { address_id: addressSelect.value }
            : { province: provinceSelect ? provinceSelect.value.trim() : '' };
        if (branchSelect && branchSelect.value.trim() !== '') {
            payload.branch_id = branchSelect.value;
        }

        try {
            const res = await fetch('{{ route('checkout.shipping-quote') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });

            if (!res.ok) return;
            const data = await res.json();
            if (originBranchTextEl && data.origin) {
                originBranchTextEl.textContent = `${data.origin.name} — ${data.origin.full_address}`;
            }
            const quotes = data.quotes || {};

            shippingRadios.forEach((radio) => {
                const q = quotes[radio.value];
                const card = radio.closest('[data-shipping-card]');
                if (!q || !card) return;

                radio.dataset.fee = Math.max(0, q.fee);
                radio.dataset.originalFee = Math.max(0, q.original_fee);
                radio.dataset.freeshipDiscount = Math.max(0, q.freeship_discount);
                radio.dataset.eta = q.eta || '';
                radio.dataset.zoneLabel = q.zone_label || '';
                radio.dataset.label = q.label || '';
                radio.disabled = !q.available;

                card.classList.toggle('cursor-pointer', q.available);
                card.classList.toggle('cursor-not-allowed', !q.available);
                card.classList.toggle('opacity-55', !q.available);
                card.classList.toggle('bg-slate-50', !q.available);

                const etaEl = card.querySelector('[data-card-eta]');
                const origFeeEl = card.querySelector('[data-card-original-fee]');
                const feeEl = card.querySelector('[data-card-fee]');

                if (etaEl) {
                    etaEl.textContent = q.available ? (q.eta || '') : 'Không hỗ trợ ngoại tỉnh';
                }
                if (origFeeEl) {
                    origFeeEl.textContent = formatVnd(q.original_fee);
                    origFeeEl.classList.toggle('hidden', !q.available || q.freeship_discount <= 0);
                }
                if (feeEl) {
                    if (!q.available) {
                        feeEl.textContent = '—';
                        feeEl.className = 'text-sm font-extrabold text-slate-900';
                    } else if (q.fee === 0) {
                        feeEl.textContent = 'Miễn phí';
                        feeEl.className = 'text-sm font-extrabold text-emerald-600';
                    } else {
                        feeEl.textContent = formatVnd(q.fee);
                        feeEl.className = 'text-sm font-extrabold text-slate-900';
                    }
                }
            });

            const checkedRadio = shippingRadios.find((r) => r.checked);
            if (!checkedRadio || checkedRadio.disabled) {
                const fallback = shippingRadios.find((r) => r.value === 'standard' && !r.disabled) || shippingRadios.find((r) => !r.disabled);
                if (fallback) fallback.checked = true;
            }

            updateSummaryTotals();
        } catch (_) {
            // Giữ nguyên giá hiện tại nếu mất kết nối tạm thời
        }
    }

    shippingRadios.forEach((radio) => {
        radio.addEventListener('change', updateSummaryTotals);
    });
    if (addressSelect) {
        addressSelect.addEventListener('change', refreshShippingQuote);
    }
    if (branchSelect) {
        branchSelect.addEventListener('change', refreshShippingQuote);
    }
    if (provinceSelect) {
        provinceSelect.addEventListener('change', async () => {
            const matched = provincesV2List.find((p) => p.name === provinceSelect.value);
            await loadCheckoutWards34(matched ? matched.code : null);
            clearTimeout(quoteTimer);
            quoteTimer = setTimeout(refreshShippingQuote, 150);
        });
    }

    requiredInputs.forEach((input) => {
        const evt = input.tagName === 'SELECT' ? 'change' : 'input';
        input.addEventListener(evt, () => {
            if (input.value.trim() !== '') {
                clearFieldError(input);
            }
            const stillHasErrors = requiredInputs.some((el) => !form.querySelector(`[data-error-for="${el.name}"]`)?.classList.contains('hidden'));
            if (!stillHasErrors && clientAlert) {
                clientAlert.classList.add('hidden');
            }
        });
    });

    form.addEventListener('submit', (event) => {
        const isPickup = form.querySelector('input[name="fulfillment_type"]:checked')?.value === 'store_pickup';
        const usingSaved = !isPickup && Boolean(addressSelect && addressSelect.value.trim() !== '');
        if (usingSaved) {
            return;
        }

        let firstInvalid = null;
        const missingMessages = [];

        requiredInputs.forEach((input) => {
            if (isPickup && input.hasAttribute('data-delivery-required')) {
                clearFieldError(input);
                return;
            }
            const value = input.value.trim();
            if (value === '') {
                const msg = input.dataset.requiredField || 'Vui lòng nhập thông tin này.';
                setFieldError(input, msg);
                missingMessages.push(msg);
                if (!firstInvalid) firstInvalid = input;
                return;
            }

            if (input.name === 'receiver_phone') {
                const digitsOnly = value.replace(/[\s.\-()+]/g, '');
                if (!/^\d{9,12}$/.test(digitsOnly)) {
                    const msg = 'Số điện thoại nhận hàng chưa hợp lệ (vui lòng nhập 9–12 chữ số).';
                    setFieldError(input, msg);
                    missingMessages.push(msg);
                    if (!firstInvalid) firstInvalid = input;
                    return;
                }
            }

            clearFieldError(input);
        });

        if (firstInvalid) {
            event.preventDefault();

            if (clientAlert && clientAlertText) {
                clientAlertText.textContent = missingMessages.join(' ');
                clientAlert.classList.remove('hidden');
            }

            if (window.showToast) {
                window.showToast('Vui lòng điền đầy đủ thông tin nhận hàng.', 'error');
            }

            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => firstInvalid.focus({ preventScroll: true }), 220);
        }
    });

    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented) {
            return;
        }

        const selectedPaymentMethod = form.querySelector('input[name="payment_method"]:checked')?.value;
        if (['bank_transfer', 'vnpay', 'momo', 'paypal'].includes(selectedPaymentMethod)) {
            sessionStorage.setItem(paymentReturnMarker, '1');
        } else {
            sessionStorage.removeItem(paymentReturnMarker);
        }
    });
})();
</script>
@endpush
@endsection
