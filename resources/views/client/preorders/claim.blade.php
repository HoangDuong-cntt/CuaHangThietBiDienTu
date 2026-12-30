@extends('layouts.client')

@section('title', 'Suất Đặt trước ' . $preorder->preorder_code . ' - D&D.')

@section('content')
@php
    $product = $preorder->product;
    $thumb = $product?->images->first()?->image_url ?? '/images/placeholder.svg';
    $steps = $preorder->progressSteps();
    $convertedOrder = $preorder->convertedOrder;
    $defaultFulfillment = old('fulfillment_type', $preorder->fulfillment_preference === 'store_pickup' ? 'store_pickup' : 'delivery');
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('preorders.index') }}" class="text-xs font-bold text-blue-600 hover:underline">&larr; Quay lại trang Đặt trước</a>
            <h1 class="text-2xl font-black text-slate-900 mt-1">
                Suất Đặt trước <span class="font-mono text-blue-600">{{ $preorder->preorder_code }}</span>
            </h1>
        </div>
        <span class="rounded-full border px-3.5 py-1.5 text-xs font-extrabold {{ $preorder->statusBadgeClasses() }}">
            {{ $preorder->statusLabel() }}
        </span>
    </div>

    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 space-y-1" role="alert">
            @foreach ($errors->all() as $error)
                <p><i class="fa-solid fa-circle-exclamation mr-1"></i>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- Stepper tiến độ 3 bước --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs space-y-3">
        <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Tiến độ suất đặt trước</p>
        <div class="grid gap-2.5 sm:grid-cols-{{ count($steps) }}">
            @foreach ($steps as $idx => $step)
                @php
                    $isDone = $step['state'] === 'done';
                    $isCurrent = $step['state'] === 'current';
                    $isStopped = $step['state'] === 'stopped';
                @endphp
                <div class="flex items-center gap-2.5 rounded-xl border px-3.5 py-3 text-xs font-bold {{ $isDone ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : ($isCurrent ? 'border-blue-300 bg-blue-50 text-blue-800 ring-1 ring-blue-200' : ($isStopped ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-slate-200 bg-slate-50 text-slate-500')) }}">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-extrabold {{ $isDone ? 'bg-emerald-600 text-white' : ($isCurrent ? 'bg-blue-600 text-white' : ($isStopped ? 'bg-rose-600 text-white' : 'bg-slate-200 text-slate-600')) }}">
                        @if ($isDone)
                            ✓
                        @elseif ($isStopped)
                            ✕
                        @else
                            {{ $idx + 1 }}
                        @endif
                    </span>
                    <span>{{ $step['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Thông tin sản phẩm & thông tin đăng ký --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-2xs grid gap-6 md:grid-cols-12">
        <div class="md:col-span-5 flex items-start gap-4">
            <img src="{{ $thumb }}" alt="{{ $product?->name }}" class="w-24 h-24 rounded-2xl border border-slate-100 bg-slate-50 object-contain p-2 shrink-0">
            <div class="space-y-1.5 min-w-0">
                <a href="{{ $product ? route('products.show', $product->slug) : '#' }}" class="text-base font-extrabold text-slate-900 hover:text-blue-600 block">
                    {{ $product?->name ?? 'Sản phẩm đặt trước' }}
                </a>
                <p class="text-xs text-slate-600">Phiên bản: <strong class="text-slate-800">{{ $preorder->variantLabel() }}</strong></p>
                <p class="text-xs text-slate-600">Số lượng giữ suất: <strong class="text-slate-800">{{ $preorder->quantity }}</strong></p>
                <p class="text-lg font-black text-blue-600 tabular-nums">{{ number_format($subtotal, 0, ',', '.') }} ₫</p>
                @if ($product?->preorder_perk_text)
                    <p class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-2.5 py-1.5">
                        <i class="fa-solid fa-gift mr-1"></i>{{ $product->preorder_perk_text }}
                    </p>
                @endif
            </div>
        </div>

        <div class="md:col-span-7 grid gap-2 sm:grid-cols-2 text-xs text-slate-600 bg-slate-50 rounded-2xl p-4 border border-slate-100">
            <p><strong>Người đặt trước:</strong> {{ $preorder->customer_name }} @if($preorder->isGuest()) <span class="rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-700">Khách vãng lai</span> @endif</p>
            <p><strong>Số điện thoại:</strong> {{ $preorder->customer_phone }}</p>
            <p><strong>Email nhận thông báo:</strong> {{ $preorder->customer_email }}</p>
            <p><strong>Hình thức dự kiến:</strong> {{ $preorder->fulfillmentLabel() }}</p>
            @if ($preorder->preferredBranch)
                <p class="sm:col-span-2"><strong>Chi nhánh dự kiến:</strong> {{ $preorder->preferredBranch->name }} ({{ $preorder->preferredBranch->full_address }})</p>
            @endif
            @if ($preorder->shipping_address)
                <p class="sm:col-span-2"><strong>Địa chỉ dự kiến:</strong> {{ $preorder->shipping_address }}</p>
            @endif
            <p><strong>Thời gian đăng ký:</strong> {{ $preorder->created_at?->format('H:i d/m/Y') }}</p>
            @if ($preorder->priority_expires_at)
                <p class="text-amber-800 font-semibold"><strong>Hạn mua ưu tiên:</strong> {{ $preorder->priority_expires_at->format('H:i d/m/Y') }}</p>
            @endif
        </div>
    </div>

    {{-- TRẠNG THÁI 1: Đang chờ hàng về --}}
    @if ($preorder->status === \App\Models\ProductPreorder::STATUS_RESERVED)
        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/70 p-6 space-y-3">
            <div class="flex items-start gap-3">
                <span class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-hourglass-half"></i>
                </span>
                <div class="space-y-1">
                    <h2 class="text-base font-extrabold text-indigo-950">Suất đặt trước của bạn đã được giữ thành công!</h2>
                    <p class="text-xs text-indigo-900 leading-relaxed">
                        Ngay khi cửa hàng xác nhận sản phẩm nhập về chính thức, chúng tôi sẽ gửi <strong>Email thông báo</strong> tới <strong>{{ $preorder->customer_email }}</strong>
                        (và thông báo chuông trên website nếu bạn có tài khoản) để bạn mở khóa <strong>mua &amp; xác nhận thanh toán trước {{ $product?->preorderPriorityHours() ?? 24 }} giờ</strong> so với khách chưa đặt trước.
                    </p>
                    @if ($product?->preorder_release_at)
                        <p class="text-xs font-bold text-indigo-800 pt-1">
                            Dự kiến mở bán: {{ $product->preorder_release_at->format('H:i d/m/Y') }}
                            — <span class="font-mono" data-countdown-target="{{ $product->preorder_release_at->toIso8601String() }}">Đang tính...</span>
                        </p>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- TRẠNG THÁI 2: Hàng đã về -> Mở form xác nhận mua & thanh toán ưu tiên 24h --}}
    @if ($preorder->canConfirmPurchase())
        @php
            $savedAddresses = $savedAddresses ?? collect();
            $defaultSavedAddress = $defaultSavedAddress ?? null;
            $initReceiverName = (string) old('receiver_name', $prefillReceiverName ?? $preorder->customer_name);
            $initReceiverPhone = (string) old('receiver_phone', $prefillReceiverPhone ?? $preorder->customer_phone);
            $initProvince = (string) old('province', $prefillProvince ?? '');
            $initWard = (string) old('ward', $prefillWard ?? '');
            $initStreet = (string) old('street_address', $prefillStreet ?? $preorder->shipping_address ?? '');
            $claimAddressOptions = $savedAddresses->map(static fn ($addr): array => [
                'id' => (int) $addr->id,
                'receiver_name' => (string) $addr->receiver_name,
                'receiver_phone' => (string) $addr->receiver_phone,
                'province' => \App\Services\VietnamAddressService::normalizeTo34((string) $addr->province),
                'ward' => (string) $addr->ward,
                'street_address' => (string) $addr->street_address,
                'full_address' => (string) $addr->full_address,
                'is_default' => (bool) $addr->is_default,
            ])->values()->all();
            $selectedClaimAddressId = $defaultSavedAddress ? (string) $defaultSavedAddress->id : '';
        @endphp
        <section class="rounded-3xl border-2 border-emerald-300 bg-white p-6 shadow-md space-y-5"
                 x-data="{
                     fulfillment: @js($defaultFulfillment),
                     receiverName: @js($initReceiverName),
                     receiverPhone: @js($initReceiverPhone),
                     province: @js($initProvince),
                     ward: @js($initWard),
                     streetAddress: @js($initStreet),
                     savedAddresses: @js($claimAddressOptions),
                     selectedAddressId: @js($selectedClaimAddressId),
                     applySavedAddress(id) {
                         const found = this.savedAddresses.find(a => String(a.id) === String(id));
                         if (!found) return;
                         if (found.receiver_name) this.receiverName = found.receiver_name;
                         if (found.receiver_phone) this.receiverPhone = found.receiver_phone;
                         if (found.province) this.province = found.province;
                         if (found.ward) this.ward = found.ward;
                         if (found.street_address) this.streetAddress = found.street_address;
                     }
                 }">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-extrabold text-emerald-800">
                        <i class="fa-solid fa-circle-check"></i> Hàng đã nhập về chính thức · Đang mở ưu tiên riêng cho bạn
                    </span>
                    <h2 class="text-xl font-black text-slate-900 mt-2">Xác nhận mua &amp; Thanh toán ưu tiên</h2>
                </div>
                @if ($preorder->priority_expires_at)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-right">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Thời gian ưu tiên còn lại</p>
                        <p class="font-mono text-sm font-black text-amber-950" data-countdown-target="{{ $preorder->priority_expires_at->toIso8601String() }}">
                            Đang tính...
                        </p>
                    </div>
                @endif
            </div>

            @auth
                <div class="rounded-2xl border border-blue-200 bg-blue-50/70 p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="text-xs text-blue-950">
                        <p class="font-extrabold">Bạn đang đăng nhập bằng tài khoản {{ auth()->user()->name }}</p>
                        <p class="text-blue-800 mt-0.5">Thông tin nhận hàng đã được điền sẵn từ phiếu đặt trước &amp; hồ sơ của bạn (có thể chỉnh sửa ngay bên dưới), hoặc vào trang Checkout đầy đủ để dùng voucher và điểm tích lũy.</p>
                    </div>
                    <form action="{{ route('preorders.confirm', $preorder->access_token) }}" method="POST">
                        @csrf
                        <input type="hidden" name="use_standard_checkout" value="1">
                        <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2.5 text-xs font-extrabold !text-white transition cursor-pointer">
                            Vào Checkout đầy đủ &rarr;
                        </button>
                    </form>
                </div>
            @endauth

            <form action="{{ route('preorders.confirm', $preorder->access_token) }}" method="POST" class="space-y-5">
                @csrf

                @if ($savedAddresses->isNotEmpty())
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 space-y-2 text-xs">
                        <label class="block font-extrabold text-emerald-950">
                            <i class="fa-solid fa-address-book mr-1 text-emerald-600"></i>
                            Chọn nhanh từ sổ địa chỉ đã lưu (hoặc chỉnh sửa trực tiếp các ô bên dưới)
                        </label>
                        <select x-model="selectedAddressId"
                                @change="applySavedAddress($event.target.value)"
                                class="w-full rounded-xl border border-emerald-300 bg-white px-3.5 py-2 text-xs text-slate-800">
                            @foreach ($savedAddresses as $addr)
                                <option value="{{ $addr->id }}">
                                    {{ $addr->receiver_name }} · {{ $addr->receiver_phone }} — {{ $addr->full_address }}@if($addr->is_default) (Mặc định)@endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($product && $product->variants->count() > 1)
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Phiên bản xác nhận mua</label>
                        <select name="product_variant_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            @foreach ($product->variants as $v)
                                @php
                                    $vLabel = implode(' / ', array_filter([$v->color_name, $v->ram, $v->storage])) ?: $v->sku;
                                @endphp
                                <option value="{{ $v->id }}" @selected(old('product_variant_id', $selectedVariant?->id) == $v->id) @disabled($v->stock_quantity < $preorder->quantity)>
                                    {{ $vLabel }} — {{ number_format((float) $v->currentPrice(), 0, ',', '.') }} ₫ ({{ $v->stock_quantity >= $preorder->quantity ? "Còn {$v->stock_quantity}" : 'Hết hàng' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="product_variant_id" value="{{ $selectedVariant?->id }}">
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Họ tên người nhận *</label>
                        <input type="text" name="receiver_name" required x-model="receiverName" value="{{ $initReceiverName }}"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại nhận hàng *</label>
                        <input type="text" name="receiver_phone" required x-model="receiverPhone" value="{{ $initReceiverPhone }}"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                {{-- Chọn hình thức nhận hàng --}}
                <div class="space-y-2.5">
                    <p class="text-xs font-bold text-slate-700">Hình thức nhận hàng *</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex items-center gap-3 rounded-xl border-2 p-3.5 cursor-pointer transition"
                               :class="fulfillment === 'delivery' ? 'border-blue-600 bg-blue-50/50' : 'border-slate-200'">
                            <input type="radio" name="fulfillment_type" value="delivery" x-model="fulfillment" class="text-blue-600">
                            <div>
                                <p class="text-xs font-extrabold text-slate-900">Giao hàng tận nơi</p>
                                <p class="text-[11px] text-slate-500">Giao trực tiếp đến địa chỉ của bạn</p>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 rounded-xl border-2 p-3.5 cursor-pointer transition"
                               :class="fulfillment === 'store_pickup' ? 'border-blue-600 bg-blue-50/50' : 'border-slate-200'">
                            <input type="radio" name="fulfillment_type" value="store_pickup" x-model="fulfillment" class="text-blue-600">
                            <div>
                                <p class="text-xs font-extrabold text-slate-900">Nhận tại chi nhánh D&amp;D</p>
                                <p class="text-[11px] text-slate-500">Miễn phí vận chuyển, kiểm tra máy tại quầy</p>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Địa chỉ giao hàng --}}
                <div x-show="fulfillment === 'delivery'" class="space-y-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tỉnh / Thành phố *</label>
                            <select name="province" x-model="province" :required="fulfillment === 'delivery'" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                                <option value="">-- Chọn Tỉnh / Thành phố --</option>
                                @foreach ($provinces as $province)
                                    <option value="{{ $province }}" @selected($initProvince === $province)>{{ $province }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Phường / Xã *</label>
                            <input type="text" name="ward" x-model="ward" :required="fulfillment === 'delivery'" value="{{ $initWard }}" placeholder="VD: Phường Lộc Thọ"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Địa chỉ cụ thể (Số nhà, tên đường) *</label>
                            <input type="text" name="street_address" x-model="streetAddress" :required="fulfillment === 'delivery'" value="{{ $initStreet }}" placeholder="VD: 123 Trần Phú"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Phương thức vận chuyển *</label>
                        <div class="grid gap-2.5 sm:grid-cols-2">
                            @foreach ($shippingMethods as $methodKey => $quote)
                                @if ($quote['available'])
                                    <label class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs cursor-pointer">
                                        <span class="flex items-center gap-2">
                                            <input type="radio" name="shipping_method" value="{{ $methodKey }}" @checked(old('shipping_method', 'standard') === $methodKey)>
                                            <strong>{{ $quote['label'] }}</strong>
                                        </span>
                                        <span class="font-bold text-blue-600">{{ $quote['fee'] > 0 ? number_format($quote['fee'], 0, ',', '.').' ₫' : 'Miễn phí' }}</span>
                                    </label>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Chi nhánh nhận hàng --}}
                <div x-show="fulfillment === 'store_pickup'" x-cloak class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Chọn chi nhánh đến nhận máy *</label>
                    <select name="pickup_branch_id" :required="fulfillment === 'store_pickup'" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('pickup_branch_id', $preorder->preferred_branch_id) == $branch->id)>
                                {{ $branch->name }} — {{ $branch->full_address }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Phương thức thanh toán --}}
                <div class="space-y-2.5">
                    <p class="text-xs font-bold text-slate-700">Phương thức thanh toán *</p>
                    <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                        <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 p-3 text-xs font-bold cursor-pointer hover:border-blue-400">
                            <input type="radio" name="payment_method" value="cod" @checked(old('payment_method', 'cod') === 'cod')>
                            <span>Thanh toán khi nhận hàng (COD)</span>
                        </label>
                        @if ($bankTransferEnabled)
                            <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 p-3 text-xs font-bold cursor-pointer hover:border-blue-400">
                                <input type="radio" name="payment_method" value="bank_transfer" @checked(old('payment_method') === 'bank_transfer')>
                                <span>Chuyển khoản QR (SePay)</span>
                            </label>
                        @endif
                        @if ($vnpayEnabled)
                            <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 p-3 text-xs font-bold cursor-pointer hover:border-blue-400">
                                <input type="radio" name="payment_method" value="vnpay" @checked(old('payment_method') === 'vnpay')>
                                <span>Cổng VNPay</span>
                            </label>
                        @endif
                        @if ($momoEnabled)
                            <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 p-3 text-xs font-bold cursor-pointer hover:border-blue-400">
                                <input type="radio" name="payment_method" value="momo" @checked(old('payment_method') === 'momo')>
                                <span>Ví MoMo</span>
                            </label>
                        @endif
                        @if ($paypalEnabled)
                            <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 p-3 text-xs font-bold cursor-pointer hover:border-blue-400">
                                <input type="radio" name="payment_method" value="paypal" @checked(old('payment_method') === 'paypal')>
                                <span>PayPal</span>
                            </label>
                        @endif
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Ghi chú thêm (tùy chọn)</label>
                    <input type="text" name="note" value="{{ old('note', $preorder->note) }}" placeholder="VD: Giao giờ hành chính..."
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-4">
                    <div>
                        <p class="text-xs text-slate-500">Tạm tính sản phẩm ({{ $preorder->quantity }} máy)</p>
                        <p class="text-2xl font-black text-slate-900 tabular-nums">{{ number_format($subtotal, 0, ',', '.') }} ₫</p>
                    </div>
                    <button type="submit" class="rounded-2xl bg-emerald-600 hover:bg-emerald-700 px-7 py-3.5 text-sm font-black !text-white shadow-lg shadow-emerald-600/20 transition cursor-pointer">
                        <i class="fa-solid fa-bag-shopping mr-2"></i>Xác nhận mua &amp; Thanh toán ưu tiên
                    </button>
                </div>
            </form>
        </section>
    @endif

    {{-- TRẠNG THÁI 3: Đã chuyển thành đơn hàng thật --}}
    @if ($preorder->status === \App\Models\ProductPreorder::STATUS_CONVERTED && $convertedOrder)
        <section class="rounded-3xl border border-emerald-200 bg-emerald-50/60 p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-wider text-emerald-700">Đơn hàng ưu tiên đã xác nhận</p>
                    <h2 class="text-xl font-black text-slate-900 mt-0.5">Mã đơn hàng: <span class="font-mono text-blue-700">{{ $convertedOrder->order_code }}</span></h2>
                </div>
                <span class="rounded-full bg-white border border-emerald-200 px-3 py-1 text-xs font-extrabold text-emerald-800">
                    Tổng thanh toán: {{ number_format((float) $convertedOrder->total_amount, 0, ',', '.') }} ₫
                </span>
            </div>

            <div class="grid gap-2 sm:grid-cols-2 text-xs text-slate-700 bg-white rounded-2xl p-4 border border-emerald-100">
                <p><strong>Người nhận:</strong> {{ $convertedOrder->receiver_name }} ({{ $convertedOrder->receiver_phone }})</p>
                <p><strong>Thanh toán:</strong> {{ strtoupper($convertedOrder->payment_method) }} · {{ $convertedOrder->payment_status === 'paid' ? 'Đã thanh toán' : 'Chờ thanh toán' }}</p>
                <p class="sm:col-span-2"><strong>Địa chỉ / Nhận hàng:</strong> {{ $convertedOrder->shipping_address }}</p>
            </div>

            @if ($bankTransferDetails && $convertedOrder->payment_status !== 'paid')
                <div class="rounded-2xl border border-blue-200 bg-white p-4 flex flex-wrap items-center justify-between gap-4 text-xs">
                    <div class="space-y-1">
                        <p class="font-extrabold text-blue-900">Thông tin chuyển khoản xác nhận đơn hàng</p>
                        <p>Ngân hàng: <strong>{{ $bankTransferDetails['bank_name'] }}</strong></p>
                        <p>Số tài khoản: <strong class="font-mono">{{ $bankTransferDetails['account_number'] }}</strong> ({{ $bankTransferDetails['account_name'] }})</p>
                        <p>Nội dung chuyển khoản: <strong class="font-mono text-rose-600">{{ $convertedOrder->order_code }}</strong></p>
                    </div>
                    @if ($bankTransferQrUrl)
                        <img src="{{ $bankTransferQrUrl }}" alt="QR chuyển khoản" class="w-32 h-32 rounded-xl border border-slate-200 object-contain">
                    @endif
                </div>
            @endif

            <div class="flex flex-wrap gap-3">
                @auth
                    @if ((int) $convertedOrder->user_id === (int) auth()->id())
                        <a href="{{ route('orders.show', $convertedOrder->order_code) }}" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2.5 text-xs font-extrabold !text-white">
                            Xem chi tiết đơn hàng
                        </a>
                    @endif
                @endauth
                <a href="{{ route('orders.track.form') }}" class="rounded-xl border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2.5 text-xs font-bold text-slate-800">
                    Tra cứu đơn hàng công khai
                </a>
            </div>
        </section>
    @endif

    {{-- Nút hủy suất nếu còn cho phép --}}
    @if ($preorder->canCancel())
        <div class="flex justify-end">
            <form action="{{ route('preorders.cancel', $preorder->access_token) }}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 px-4 py-2 text-xs font-bold text-rose-700 transition cursor-pointer">
                    Hủy suất đặt trước này
                </button>
            </form>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function initClaimCountdowns() {
        const nodes = document.querySelectorAll('[data-countdown-target]');
        if (!nodes.length) return;

        function render() {
            const now = Date.now();
            nodes.forEach((el) => {
                const targetMs = Date.parse(el.dataset.countdownTarget || '');
                if (Number.isNaN(targetMs)) return;
                const diff = Math.max(0, Math.floor((targetMs - now) / 1000));
                if (diff <= 0) {
                    el.textContent = 'Đã hết thời gian đếm ngược';
                    return;
                }
                const days = Math.floor(diff / 86400);
                const hours = Math.floor((diff % 86400) / 3600);
                const mins = Math.floor((diff % 3600) / 60);
                const secs = diff % 60;
                const pad = (n) => String(n).padStart(2, '0');
                el.textContent = days > 0
                    ? `${days} ngày ${pad(hours)}:${pad(mins)}:${pad(secs)}`
                    : `${pad(hours)}:${pad(mins)}:${pad(secs)}`;
            });
        }

        render();
        setInterval(render, 1000);
    })();
</script>
@endpush
