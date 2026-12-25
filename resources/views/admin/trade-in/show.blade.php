@extends('layouts.admin')

@section('title', 'Thẩm định phiếu ' . $tradeInRequest->request_code)

@section('content')
@php
    $stepIndex = match ($tradeInRequest->status) {
        'pending' => 1,
        'scheduled' => 2,
        'inspected', 'quote_accepted' => 3,
        'completed' => 4,
        default => 0,
    };
    $steps = [
        1 => ['title' => 'Tiếp nhận phiếu', 'desc' => 'Khách đã gửi thông tin'],
        2 => ['title' => 'Xác nhận lịch hẹn', 'desc' => 'Hẹn mang máy ra cửa hàng'],
        3 => ['title' => 'Thẩm định & Báo giá', 'desc' => 'KTV kiểm tra & chốt giá'],
        4 => ['title' => 'Hoàn tất & Quy đổi', 'desc' => 'Cấp Voucher hoặc trừ tại quầy'],
    ];
    $initDevicePrice = $tradeInRequest->final_device_price !== null
        ? (int) $tradeInRequest->final_device_price
        : (int) $tradeInRequest->estimated_device_price;
    $initBonus = $tradeInRequest->final_bonus !== null
        ? (int) $tradeInRequest->final_bonus
        : (int) $tradeInRequest->estimated_bonus;
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-200">
        <div>
            <a href="{{ route('admin.trade-in.requests.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">
                ← Quay lại danh sách phiếu thu cũ
            </a>
            <h1 class="text-xl font-bold text-slate-900 mt-1 flex flex-wrap items-center gap-2.5">
                <span class="font-mono">{{ $tradeInRequest->request_code }}</span>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $tradeInRequest->status === 'completed' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (in_array($tradeInRequest->status, ['cancelled', 'rejected'], true) ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-blue-50 text-blue-700 border-blue-200') }}">
                    {{ $tradeInRequest->statusLabel() }}
                </span>
            </h1>
        </div>
    </div>

    <!-- 4-Step Visual Progress Stepper -->
    <section class="rounded-2xl bg-white border border-slate-200 p-4 md:p-5">
        @if(in_array($tradeInRequest->status, ['cancelled', 'rejected'], true))
            <div class="flex items-center gap-3 text-rose-700 text-xs font-semibold">
                <span class="w-8 h-8 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-xmark"></i>
                </span>
                <div>
                    <p class="text-sm font-bold">{{ $tradeInRequest->statusLabel() }}</p>
                    <p class="text-rose-600/80 font-normal">Phiếu này đã đóng và không còn xử lý tiếp.</p>
                </div>
            </div>
        @else
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach($steps as $num => $step)
                    @php
                        $isDone = $stepIndex > $num || ($stepIndex === 4 && $num === 4);
                        $isCurrent = $stepIndex === $num && $stepIndex < 4;
                    @endphp
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl border {{ $isDone ? 'border-emerald-200 bg-emerald-50/50' : ($isCurrent ? 'border-blue-300 bg-blue-50/70' : 'border-slate-100 bg-slate-50/50') }}">
                        <span class="w-6 h-6 rounded-full text-[11px] font-extrabold flex items-center justify-center shrink-0 {{ $isDone ? 'bg-emerald-600 text-white' : ($isCurrent ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-500') }}">
                            @if($isDone)
                                <i class="fa-solid fa-check text-[10px]"></i>
                            @else
                                {{ $num }}
                            @endif
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold {{ $isDone ? 'text-emerald-900' : ($isCurrent ? 'text-blue-900' : 'text-slate-500') }}">{{ $step['title'] }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ $step['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Details -->
        <div class="lg:col-span-7 space-y-5">
            <section class="rounded-2xl bg-white border border-slate-200 p-5 space-y-4">
                <h2 class="text-sm font-extrabold text-slate-900 border-b border-slate-100 pb-2.5 flex items-center justify-between gap-2">
                    <span>Thông tin thiết bị &amp; tình trạng khách khai</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-bold">
                        {{ $conditionProfile['label'] }}
                    </span>
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <p class="text-slate-400 uppercase text-[10px] font-bold">Thiết bị thu cũ</p>
                        <p class="text-sm font-bold text-slate-900 mt-0.5">{{ $tradeInRequest->deviceDisplayName() }}</p>
                        <p class="text-slate-500 mt-0.5">{{ $tradeInRequest->gradeLabel() }}</p>
                        @if($tradeInRequest->device_serial_imei)
                            <p class="font-mono text-[11px] text-slate-600 mt-1">IMEI/Serial: {{ $tradeInRequest->device_serial_imei }}</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-slate-400 uppercase text-[10px] font-bold">Khách hàng</p>
                        <p class="text-sm font-bold text-slate-900 mt-0.5">{{ $tradeInRequest->customer_name }}</p>
                        <p class="font-mono text-slate-600">{{ $tradeInRequest->customer_phone }}</p>
                        @if($tradeInRequest->customer_email)
                            <p class="text-slate-500">{{ $tradeInRequest->customer_email }}</p>
                        @endif
                        <p class="text-[11px] text-slate-400 mt-0.5">
                            {{ $tradeInRequest->user ? 'Khách có tài khoản (sẽ nhận thông báo tự động)' : 'Khách vãng lai (tra cứu bằng Mã phiếu + SĐT)' }}
                        </p>
                    </div>
                </div>

                @php $answers = $tradeInRequest->condition_answers ?? []; @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 text-xs">
                    @foreach($conditionProfile['questions'] as $k => $qMeta)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                            <p class="text-[10px] font-bold uppercase text-slate-400">{{ $qMeta['title'] }}</p>
                            <p class="font-semibold text-slate-800 mt-0.5">
                                {{ $qMeta['options'][$answers[$k] ?? '']['label'] ?? ($answers[$k] ?? '—') }}
                            </p>
                        </div>
                    @endforeach
                </div>

                @if($tradeInRequest->targetProduct)
                    <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200 text-xs flex items-center justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-bold uppercase text-blue-600">Sản phẩm khách muốn lên đời</p>
                            <p class="font-bold text-slate-900 mt-0.5">{{ $tradeInRequest->targetProduct->name }}</p>
                        </div>
                        <p class="font-extrabold text-blue-700 shrink-0">{{ number_format((float) $tradeInRequest->target_product_price, 0, ',', '.') }} đ</p>
                    </div>
                @endif

                @if($tradeInRequest->customer_note)
                    <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200 text-xs">
                        <p class="font-bold text-amber-900">Ghi chú của khách:</p>
                        <p class="text-amber-800 mt-0.5">{{ $tradeInRequest->customer_note }}</p>
                    </div>
                @endif

                @if(is_array($tradeInRequest->photos) && count($tradeInRequest->photos) > 0)
                    <div class="space-y-2 pt-2">
                        <p class="text-xs font-bold text-slate-700">Ảnh khách chụp thiết bị ({{ count($tradeInRequest->photos) }})</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            @foreach($tradeInRequest->photos as $photoUrl)
                                <a href="{{ $photoUrl }}" target="_blank" rel="noopener" class="block aspect-square rounded-xl overflow-hidden border border-slate-200">
                                    <img src="{{ $photoUrl }}" alt="Ảnh thiết bị cũ" class="w-full h-full object-cover">
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            <!-- History -->
            <section class="rounded-2xl bg-white border border-slate-200 p-5 space-y-3">
                <h2 class="text-sm font-extrabold text-slate-900">Lịch sử xử lý</h2>
                <div class="space-y-2.5">
                    @foreach($tradeInRequest->histories as $h)
                        <div class="flex items-start gap-3 text-xs pb-2.5 border-b border-slate-100 last:border-0 last:pb-0">
                            <span class="w-2 h-2 rounded-full bg-blue-600 mt-1.5 shrink-0"></span>
                            <div class="flex-1">
                                <p class="font-semibold text-slate-800">{{ $h->note }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">
                                    {{ $h->created_at->format('d/m/Y H:i') }} · {{ $h->actor?->name ?? 'Khách vãng lai' }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <!-- Right Appraisal & One-Click Action Panel -->
        <div class="lg:col-span-5 space-y-4">
            @if($tradeInRequest->issuedCoupon)
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-extrabold text-emerald-900 flex items-center gap-1.5">
                            <i class="fa-solid fa-ticket text-emerald-600"></i>
                            <span>Voucher giảm giá 1 lần đã cấp cho khách</span>
                        </p>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                            Đã dùng: {{ $tradeInRequest->issuedCoupon->used_count }}/{{ $tradeInRequest->issuedCoupon->usage_limit }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 bg-white rounded-xl border border-emerald-200 px-3.5 py-2.5">
                        <code class="font-mono text-lg font-extrabold text-emerald-900 tracking-wider">{{ $tradeInRequest->issuedCoupon->code }}</code>
                        <button type="button"
                                onclick="navigator.clipboard?.writeText('{{ $tradeInRequest->issuedCoupon->code }}'); this.textContent='Đã chép!';"
                                class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                            Sao chép
                        </button>
                    </div>
                    <p class="text-xs text-emerald-800">
                        Giá trị giảm: <strong>{{ number_format((float) $tradeInRequest->issuedCoupon->discount_value, 0, ',', '.') }} đ</strong>
                        · HSD: {{ $tradeInRequest->issuedCoupon->expires_at?->format('d/m/Y') }}
                    </p>
                </div>
            @endif

            @if($tradeInRequest->isTerminal())
                <div class="rounded-2xl bg-white border border-slate-200 p-5 space-y-3 text-xs">
                    <h2 class="text-sm font-extrabold text-slate-900 border-b border-slate-100 pb-2.5">Kết quả chốt cuối cùng</h2>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Trạng thái:</span>
                        <span class="font-bold text-slate-900">{{ $tradeInRequest->statusLabel() }}</span>
                    </div>
                    @if($tradeInRequest->final_total !== null)
                        <div class="flex justify-between">
                            <span class="text-slate-500">Giá máy cũ chốt:</span>
                            <span class="font-bold">{{ number_format((float) $tradeInRequest->final_device_price, 0, ',', '.') }} đ</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Trợ giá chốt:</span>
                            <span class="font-bold text-emerald-700">+ {{ number_format((float) $tradeInRequest->final_bonus, 0, ',', '.') }} đ</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-slate-100 text-sm">
                            <span class="font-extrabold text-slate-900">Tổng giá trị chốt:</span>
                            <span class="font-extrabold text-emerald-700">{{ number_format((float) $tradeInRequest->final_total, 0, ',', '.') }} đ</span>
                        </div>
                    @endif
                    @if($tradeInRequest->settlement_method)
                        <div class="flex justify-between">
                            <span class="text-slate-500">Hình thức quy đổi:</span>
                            <span class="font-semibold text-slate-800">
                                {{ $tradeInRequest->settlement_method === 'voucher' ? 'Voucher giảm giá 1 lần' : 'Khấu trừ trực tiếp tại cửa hàng' }}
                            </span>
                        </div>
                    @endif
                    @if($tradeInRequest->inspection_note)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <p class="font-bold text-slate-700">Ghi chú KTV:</p>
                            <p class="text-slate-600 mt-0.5">{{ $tradeInRequest->inspection_note }}</p>
                        </div>
                    @endif
                </div>

                @if($tradeInRequest->status === \App\Models\TradeInRequest::STATUS_COMPLETED)
                    @if($importedLikeNewUnit)
                        <div class="rounded-2xl bg-blue-50 border border-blue-200 p-5 text-xs space-y-2">
                            <p class="font-extrabold text-blue-900 flex items-center gap-2">
                                <i class="fa-solid fa-mobile-screen-button text-blue-600"></i>
                                <span>Đã nhập vào Kho máy Like New</span>
                            </p>
                            <p class="text-blue-800">
                                IMEI: <strong class="font-mono">{{ $importedLikeNewUnit->imei }}</strong> ·
                                Trạng thái: <strong>{{ $importedLikeNewUnit->statusLabel() }}</strong>
                            </p>
                            <a href="{{ route('admin.used-devices.index', ['search' => $importedLikeNewUnit->imei]) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold">
                                Xem máy trong kho Like New &rarr;
                            </a>
                        </div>
                    @elseif(auth()->user()->hasPermission('manage_products'))
                        <form method="POST" action="{{ route('admin.trade-in.requests.import-like-new', $tradeInRequest) }}"
                              class="rounded-2xl bg-white border border-blue-200 shadow-xs p-5 space-y-3.5 text-xs">
                            @csrf
                            <div class="border-b border-slate-100 pb-2">
                                <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                                    <i class="fa-solid fa-box-open text-blue-600"></i>
                                    <span>Chuyển máy vào Kho Like New (1-click)</span>
                                </h2>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    Tự động tạo bản ghi máy cũ theo IMEI ở trạng thái <strong>Chờ kiểm định QC</strong> kèm ảnh khách gửi.
                                </p>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Biến thể sản phẩm khớp trong hệ thống *</label>
                                <select name="product_variant_id" required class="!min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-lg !text-xs w-full border-slate-200">
                                    <option value="">-- Chọn Model / Màu / Dung lượng --</option>
                                    @foreach($likeNewVariants as $v)
                                        <option value="{{ $v->id }}">
                                            {{ $v->product?->name }} — {{ collect([$v->color_name, $v->ram, $v->storage])->filter()->join(' / ') ?: $v->sku }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Mã IMEI *</label>
                                    <input type="text" name="imei" required
                                           value="{{ old('imei', preg_replace('/[^0-9]/', '', (string) $tradeInRequest->device_serial_imei)) }}"
                                           placeholder="15 chữ số IMEI"
                                           class="!min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-lg !text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Chi nhánh lưu kho *</label>
                                    <select name="branch_id" required class="!min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-lg !text-xs w-full border-slate-200">
                                        @foreach($branches as $b)
                                            <option value="{{ $b->id }}" @selected((int) $tradeInRequest->branch_id === $b->id)>{{ $b->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Pin (%) *</label>
                                    <input type="number" name="battery_health_percent" value="{{ old('battery_health_percent', 92) }}" min="50" max="100" required
                                           class="!min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-lg !text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Xuất xứ *</label>
                                    <select name="origin_market" required class="!min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-lg !text-xs w-full border-slate-200">
                                        @foreach($likeNewOrigins as $origin)
                                            <option value="{{ $origin }}">{{ $origin }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Giá bán Like New dự kiến (đ) *</label>
                                <input type="text" inputmode="numeric" data-vnd-input name="selling_price" required
                                       value="{{ \App\Support\MoneyFormat::input(old('selling_price', max(1000000, (int) round(((float) ($tradeInRequest->final_device_price ?? $tradeInRequest->estimated_device_price)) * 1.25 / 100000) * 100000))) }}"
                                       class="!min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-lg !text-xs font-mono">
                            </div>

                            <button type="submit"
                                    class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">
                                Nhập máy vào Kho Like New (Chờ QC)
                            </button>
                        </form>
                    @endif
                @endif
            @else
                <form action="{{ route('admin.trade-in.requests.update', $tradeInRequest) }}" method="POST"
                      x-data="{
                          devicePrice: @js(\App\Support\MoneyFormat::input($initDevicePrice)),
                          bonus: @js(\App\Support\MoneyFormat::input($initBonus)),
                          settlement: '{{ old('settlement_method', $tradeInRequest->settlement_method ?? 'voucher') }}',
                          parseNum(v) { return window.parseVnd ? window.parseVnd(v) : (Number(String(v ?? 0).replace(/\./g, '')) || 0); },
                          formatVnd(v) { return new Intl.NumberFormat('vi-VN').format(Math.max(0, this.parseNum(v))) + ' đ'; }
                      }"
                      class="rounded-2xl bg-white border border-slate-200 shadow-xs p-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="border-b border-slate-100 pb-2.5">
                        <h2 class="text-sm font-extrabold text-slate-900">Xử lý &amp; Thẩm định phiếu</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Chỉnh giá chốt (nếu cần) rồi bấm trực tiếp nút bước tiếp theo bên dưới.</p>
                    </div>

                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs space-y-1">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Ước tính ban đầu của hệ thống:</span>
                            <span class="font-bold text-slate-700">{{ number_format((float) $tradeInRequest->estimated_total, 0, ',', '.') }} đ</span>
                        </div>
                        <div class="flex justify-between pt-1.5 border-t border-slate-200 text-sm">
                            <span class="font-extrabold text-slate-900">Tổng chốt sẽ áp dụng:</span>
                            <span class="font-extrabold text-blue-700" x-text="formatVnd(parseNum(devicePrice) + parseNum(bonus))"></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Giá máy cũ chốt (đ)</label>
                            <input type="text" inputmode="numeric" data-vnd-input name="final_device_price" x-model="devicePrice"
                                   class="h-10 w-full px-3 rounded-lg border border-slate-200 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Trợ giá chốt (đ)</label>
                            <input type="text" inputmode="numeric" data-vnd-input name="final_bonus" x-model="bonus"
                                   class="h-10 w-full px-3 rounded-lg border border-slate-200 text-xs font-mono">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-700">Khi Hoàn tất sẽ quy đổi bằng cách nào?</label>
                        <div class="grid grid-cols-1 gap-2 text-xs">
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer"
                                   :class="settlement === 'voucher' ? 'border-emerald-500 bg-emerald-50/60' : 'border-slate-200'">
                                <input type="radio" name="settlement_method" value="voucher" x-model="settlement" class="mt-0.5">
                                <div>
                                    <p class="font-bold text-slate-900">Tự sinh Voucher giảm giá 1 lần</p>
                                    <p class="text-[11px] text-slate-500">Hệ thống tạo ngay mã giảm đúng Tổng chốt để khách đặt mua online.</p>
                                </div>
                            </label>
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer"
                                   :class="settlement === 'store_credit' ? 'border-blue-500 bg-blue-50/60' : 'border-slate-200'">
                                <input type="radio" name="settlement_method" value="store_credit" x-model="settlement" class="mt-0.5">
                                <div>
                                    <p class="font-bold text-slate-900">Khấu trừ trực tiếp tại cửa hàng</p>
                                    <p class="text-[11px] text-slate-500">Chốt tiền trực tiếp tại quầy (không sinh mã Voucher).</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Chi nhánh hẹn</label>
                            <select name="branch_id" class="h-10 w-full px-3 rounded-lg border border-slate-200 text-xs bg-white">
                                <option value="">-- Chưa chọn --</option>
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}" @selected((int) $tradeInRequest->branch_id === $b->id)>{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Ngày hẹn</label>
                            <input type="date" name="appointment_date"
                                   value="{{ $tradeInRequest->appointment_date?->toDateString() }}"
                                   class="h-10 w-full px-3 rounded-lg border border-slate-200 text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Ghi chú thẩm định kỹ thuật</label>
                        <textarea name="inspection_note" rows="2"
                                  placeholder="VD: Pin còn 88%, màn hình đẹp, viền xước nhẹ góc phải..."
                                  class="w-full p-3 rounded-lg border border-slate-200 text-xs">{{ old('inspection_note', $tradeInRequest->inspection_note) }}</textarea>
                    </div>

                    <!-- Explicit One-Click Action Buttons -->
                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        @if($tradeInRequest->status === 'quote_accepted')
                            <div class="rounded-xl bg-teal-50 border border-teal-200 p-3 text-xs text-teal-900 font-semibold flex items-center gap-2">
                                <i class="fa-solid fa-thumbs-up text-teal-600"></i>
                                <span>Khách hàng đã ĐỒNG Ý mức giá chốt! Bạn có thể bấm Hoàn tất ngay.</span>
                            </div>
                        @endif

                        @if($tradeInRequest->status === 'pending')
                            <button type="submit" name="status" value="scheduled"
                                    class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs cursor-pointer flex items-center justify-center gap-2">
                                <i class="fa-regular fa-calendar-check"></i>
                                <span>Bước 2: Xác nhận lịch hẹn với khách</span>
                            </button>
                        @endif

                        @if(in_array($tradeInRequest->status, ['pending', 'scheduled'], true))
                            <button type="submit" name="status" value="inspected"
                                    class="w-full py-2.5 px-4 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold shadow-xs cursor-pointer flex items-center justify-center gap-2">
                                <i class="fa-solid fa-tag"></i>
                                <span>Bước 3: Gửi báo giá chốt cho khách duyệt</span>
                            </button>
                        @endif

                        <button type="submit" name="status" value="completed"
                                data-confirm="Hoàn tất thu cũ và chốt tổng giá trị cho phiếu [{{ $tradeInRequest->request_code }}]?"
                                data-confirm-title="Hoàn tất thu cũ đổi mới?"
                                data-confirm-button="Hoàn tất ngay"
                                data-confirm-variant="primary"
                                class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs cursor-pointer flex items-center justify-center gap-2">
                            <i class="fa-solid fa-circle-check"></i>
                            <span x-text="settlement === 'voucher' ? 'Hoàn tất & Cấp mã Voucher ngay' : 'Hoàn tất & Chốt trừ tiền tại quầy'"></span>
                        </button>

                        <button type="submit" name="status" value="cancelled"
                                data-confirm="Phiếu thu cũ [{{ $tradeInRequest->request_code }}] sẽ bị hủy."
                                data-confirm-title="Hủy phiếu thu cũ?"
                                data-confirm-button="Hủy phiếu"
                                data-confirm-variant="danger"
                                class="w-full py-2 px-4 rounded-xl bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 text-xs font-semibold cursor-pointer">
                            Hủy phiếu này
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
