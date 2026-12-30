@extends('layouts.client')

@section('title', 'Đơn hàng '.$order->order_code.' - D&D.')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="page-heading">
        <div>
            <p class="eyebrow">ĐẶT HÀNG THÀNH CÔNG</p>
            <h1>Đơn hàng {{ $order->order_code }}</h1>
        </div>
        @auth
            <div class="flex flex-wrap gap-4">
                <a class="text-link" href="{{ route('orders.index') }}">Đơn hàng của tôi</a>
                <a class="text-link" href="{{ route('devices.index') }}">Thiết bị của tôi</a>
            </div>
        @else
            <a class="text-link" href="{{ route('orders.track.form') }}">Tra cứu đơn hàng</a>
        @endauth
    </div>

    @if (session('status'))
        <p class="flash-message" role="status">{{ session('status') }}</p>
    @endif
    @if (session('success'))
        <p class="flash-message bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-3 text-sm font-medium mb-4" role="status">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p class="flash-message form-errors" role="alert">{{ session('error') }}</p>
    @endif
    @if ($errors->has('payment'))
        <p class="flash-message form-errors" role="alert">{{ $errors->first('payment') }}</p>
    @endif
    @if ($errors->has('payment_method'))
        <p class="flash-message form-errors" role="alert">{{ $errors->first('payment_method') }}</p>
    @endif
    @if ($errors->hasAny(['rating', 'comment', 'images', 'images.*', 'order_item_id', 'product_id']))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card order-status-card space-y-5">
        <div class="status-heading">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $order->statusBadgeClasses() }}">
                        {{ $order->statusLabel() }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $order->isStorePickup() ? 'bg-cyan-50 text-cyan-800 border-cyan-200' : 'bg-slate-50 text-slate-700 border-slate-200' }}">
                        {{ $order->fulfillmentLabel() }}
                    </span>
                </div>
                <p>Đặt lúc {{ $order->created_at->format('d/m/Y H:i') }}</p>
            </div>
            <strong>{{ number_format($order->total_amount, 0, ',', '.') }} ₫</strong>
        </div>

        @php
            $progressSteps = \App\Support\OrderStatusFlow::progressSteps($order);
            $stepColsClass = count($progressSteps) >= 5 ? 'sm:grid-cols-5' : 'sm:grid-cols-4';
        @endphp
        <div class="grid grid-cols-2 {{ $stepColsClass }} gap-2.5">
            @foreach ($progressSteps as $idx => $step)
                <div class="rounded-xl border p-2.5 text-xs flex items-center gap-2 {{ $step['state'] === 'done' ? 'bg-emerald-50/60 border-emerald-200 text-emerald-900' : ($step['state'] === 'current' ? 'bg-blue-50/70 border-blue-300 text-blue-900' : 'bg-slate-50 border-slate-200/70 text-slate-400') }}">
                    <span class="w-5 h-5 rounded-full text-[10px] font-extrabold flex items-center justify-center shrink-0 {{ $step['state'] === 'done' ? 'bg-emerald-600 text-white' : ($step['state'] === 'current' ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-500') }}">
                        @if ($step['state'] === 'done')
                            <i class="fa-solid fa-check text-[9px]"></i>
                        @else
                            {{ $idx + 1 }}
                        @endif
                    </span>
                    <span class="font-bold leading-snug">{{ $step['label'] }}</span>
                </div>
            @endforeach
        </div>

        <ol class="timeline">
            @foreach ($order->statusHistories as $history)
                <li class="timeline-item">
                    <span class="timeline-dot"></span>
                    <div>
                        <strong>{{ \App\Support\OrderStatusFlow::label($history->status, $order) }}</strong>
                        <p>{{ \App\Support\OrderStatusFlow::displayDescription($order, $history) }}</p>
                        <time>{{ $history->created_at->format('d/m/Y H:i') }}</time>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="card order-detail-card">
        <h2>Sản phẩm đã đặt</h2>
        @foreach ($order->items as $item)
            <div class="summary-product flex items-center justify-between py-2 border-b border-slate-100 last:border-b-0">
                <div>
                    <div>{{ $item->product_name }} {{ $item->variant_info ? ' - '.$item->variant_info : '' }} × {{ $item->quantity }}</div>
                    @if ($item->imei_snapshot)
                        <p class="text-xs font-mono text-slate-600 mt-0.5">
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 font-bold text-slate-800">Like New</span>
                            IMEI: <strong>{{ $item->imei_snapshot }}</strong>
                        </p>
                    @endif
                    @if ($item->warranty_package_name)
                        <p class="text-xs text-blue-700 font-medium mt-0.5">
                            Gói bảo hành: {{ $item->warranty_package_name }}
                            @if ((float) $item->warranty_package_price > 0)
                                (+{{ number_format((float) $item->warranty_package_price, 0, ',', '.') }} ₫)
                            @endif
                        </p>
                    @endif
                    @if (in_array($order->status, ['delivered', 'completed'], true) && $item->devices->isNotEmpty())
                        <div class="mt-2 space-y-1">
                            @foreach ($item->devices as $device)
                                @if ($device->warranty_code)
                                    <p class="text-xs text-slate-600">
                                        Mã bảo hành: <a class="font-semibold text-blue-700" href="{{ route('warranty.form', ['identifier' => $device->warranty_code]) }}">{{ $device->warranty_code }}</a>
                                        @if ($device->imei)
                                            · IMEI: <a class="font-mono font-semibold text-emerald-700" href="{{ route('warranty.form', ['identifier' => $device->imei]) }}">{{ $device->imei }}</a>
                                        @endif
                                    </p>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    @if (in_array($order->status, ['completed', 'delivered'], true))
                        <div class="mt-1.5 flex flex-wrap items-center gap-2">
                            @if ($item->review)
                                <span class="inline-flex items-center gap-1 text-xs text-amber-700 font-semibold bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200">
                                    ★ Đã đánh giá ({{ $item->review->rating }} sao)
                                </span>
                            @elseif ($item->variant?->product)
                                @auth
                                    <button
                                        type="button"
                                        data-open-order-review
                                        data-product-id="{{ $item->variant->product->id }}"
                                        data-order-item-id="{{ $item->id }}"
                                        data-product-name="{{ $item->product_name }}"
                                        data-variant-info="{{ $item->variant_info ?? '' }}"
                                        class="inline-flex items-center gap-1 text-xs !text-white hover:bg-blue-700 font-bold bg-blue-600 px-3 py-1 rounded-lg shadow-2xs transition cursor-pointer"
                                    >
                                        <i class="fa-solid fa-star text-amber-300 text-[11px]"></i>
                                        <span class="!text-white">Đánh giá ngay</span>
                                    </button>
                                @endauth
                                <a href="{{ route('products.show', $item->variant->product->slug) }}#review-form-card" class="inline-flex items-center gap-1 text-xs text-blue-600 hover:text-blue-800 font-bold bg-blue-50 px-2.5 py-1 rounded-lg border border-blue-200 transition">
                                    ★ Viết tại trang sản phẩm
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
                <strong>{{ number_format($item->total_price, 0, ',', '.') }} ₫</strong>
            </div>
        @endforeach
        <div class="summary-line"><span>Người nhận</span><span>{{ $order->receiver_name }} · {{ $order->receiver_phone }}</span></div>
        <div class="summary-line"><span>Địa chỉ</span><span>{{ $order->shipping_address }}</span></div>
        <div class="summary-line"><span>Đơn vị vận chuyển</span><span>{{ $order->shipping_method }} · {{ number_format($order->shipping_fee, 0, ',', '.') }} ₫</span></div>
        <div class="summary-line"><span>Thanh toán</span><span>{{ $order->paymentMethodLabel() }} · {{ $order->paymentStatusLabel() }}</span></div>
        @if ($order->invoice_requested)
            <div class="mt-3 rounded-xl border border-indigo-200 bg-indigo-50/60 p-3 text-xs text-slate-800 space-y-1">
                <p class="font-bold uppercase tracking-wide text-indigo-700">Thông tin xuất hóa đơn VAT (GTGT)</p>
                <p><strong>Công ty:</strong> {{ $order->invoice_company_name }}</p>
                <p><strong>Mã số thuế:</strong> {{ $order->invoice_tax_code }}</p>
                <p><strong>Địa chỉ:</strong> {{ $order->invoice_address }}</p>
                <p><strong>Email nhận e-invoice:</strong> {{ $order->invoice_email }}</p>
            </div>
        @endif
        @if ($order->status === 'pending' && $reservationExpiresAt && $order->payment_status !== 'paid')
            <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                Hàng được giữ đến {{ $reservationExpiresAt->format('d/m/Y H:i') }}. Nếu chưa thanh toán hoặc xác nhận đơn trước thời điểm này, đơn hàng sẽ tự động bị hủy và hàng được trả về kho.
            </p>
        @endif
        @if ((float) $order->discount_amount > 0)
            <div class="summary-line text-blue-700">
                <span>Giảm giá / Combo &amp; ưu đãi</span>
                <strong>-{{ number_format($order->discount_amount, 0, ',', '.') }} ₫</strong>
            </div>
        @endif
        @if ((float) $order->loyalty_discount_amount > 0)
            <div class="summary-line text-emerald-700">
                <span>Đổi điểm hội viên{{ $redeemedPoints > 0 ? ' ('.number_format($redeemedPoints, 0, ',', '.').' điểm)' : '' }}</span>
                <strong>-{{ number_format($order->loyalty_discount_amount, 0, ',', '.') }} ₫</strong>
            </div>
        @endif
        @if ($order->gifts && $order->gifts->isNotEmpty())
            <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50/60 p-3 space-y-1.5">
                <p class="text-xs font-bold uppercase tracking-wide text-rose-700">Quà tặng &amp; ưu đãi kèm đơn</p>
                @foreach ($order->gifts as $gift)
                    <div class="flex items-center justify-between gap-2 text-xs text-slate-800">
                        <span>
                            • {{ $gift->title }}@if($gift->quantity > 1) ×{{ $gift->quantity }}@endif
                        </span>
                        @if ((float) $gift->discount_amount > 0)
                            <strong class="text-rose-700">-{{ number_format($gift->discount_amount, 0, ',', '.') }} ₫</strong>
                        @else
                            <span class="font-semibold text-rose-600">Miễn phí</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
        @auth
            <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-700">Điểm hội viên</p>
                    @if ($earnedPoints > 0)
                        <p class="text-sm font-semibold text-slate-900 mt-1">
                            Đã ghi nhận <span class="text-emerald-700">+{{ number_format($earnedPoints, 0, ',', '.') }} điểm</span> từ đơn hàng này.
                        </p>
                        @if ($earnedTransaction?->available_at?->isFuture())
                            <p class="text-xs text-slate-600 mt-0.5">Điểm đang chờ xác nhận, sẽ khả dụng vào {{ $earnedTransaction->available_at->format('d/m/Y') }}.</p>
                        @endif
                    @elseif ($estimatedPoints > 0)
                        <p class="text-sm font-semibold text-slate-900 mt-1">
                            Dự kiến nhận <span class="text-amber-700">+{{ number_format($estimatedPoints, 0, ',', '.') }} điểm</span> khi đơn hàng hoàn thành.
                        </p>
                        <p class="text-xs text-slate-600 mt-0.5">Điểm được cộng ngay khi đơn hàng hoàn tất.</p>
                    @elseif ($order->status === 'cancelled')
                        <p class="text-sm text-slate-600 mt-1">Đơn hàng đã hủy nên không phát sinh điểm tích lũy.</p>
                    @else
                        <p class="text-sm text-slate-600 mt-1">Theo dõi hạng thành viên và lịch sử tích điểm của bạn.</p>
                    @endif
                </div>
                <a href="{{ route('loyalty.show') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 px-4 py-2 text-xs font-bold text-white transition">
                    Xem điểm hội viên &rarr;
                </a>
            </div>
        @endauth
        @if (in_array($order->payment_method, ['vnpay', 'paypal', 'momo'], true) && $order->payment_status !== 'paid' && $order->status === 'pending')
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <form action="{{ route('orders.payment.retry', $order->order_code) }}" method="POST">
                    @csrf
                    <button class="button button-primary" type="submit">Thử thanh toán lại</button>
                </form>
                @if ($order->payment_method === 'momo' && app()->environment(['local', 'testing']) && Route::has('sandbox.payments.momo.simulate'))
                    <form action="{{ route('sandbox.payments.momo.simulate', $order->order_code) }}" method="POST">
                        @csrf
                        <button
                            class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-bold text-white transition"
                            style="background-color: #ae2070; color: #ffffff;"
                            type="submit"
                        >
                            Giả lập MoMo xác nhận thanh toán (Sandbox)
                        </button>
                    </form>
                @endif
            </div>
        @endif
        @if (($canChangePaymentMethod ?? false) && ! empty($changeablePaymentMethods))
            <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Đổi phương thức thanh toán</h3>
                        <p class="text-xs text-slate-600 mt-0.5">
                            Đang chọn: <strong>{{ $order->paymentMethodLabel() }}</strong>. Bạn có thể chuyển sang phương thức khác mà không cần hủy đơn.
                        </p>
                    </div>
                </div>
                <form action="{{ route('orders.payment.change-method', $order->order_code) }}" method="POST" class="mt-4 space-y-3" data-change-payment-form>
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach ($changeablePaymentMethods as $methodOption)
                            <label class="flex items-start gap-2.5 rounded-xl border p-3 text-xs transition {{ $methodOption['enabled'] ? 'border-slate-200 bg-white hover:border-blue-400 cursor-pointer' : 'border-slate-200 bg-slate-100/70 opacity-65 cursor-not-allowed' }}">
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="{{ $methodOption['value'] }}"
                                    data-is-redirect="{{ $methodOption['is_redirect_gateway'] ? '1' : '0' }}"
                                    @checked(old('payment_method') === $methodOption['value'])
                                    @disabled(! $methodOption['enabled'])
                                    required
                                    class="mt-0.5"
                                >
                                <span class="block">
                                    <strong class="block text-slate-900">{{ $methodOption['label'] }}</strong>
                                    <span class="block text-slate-600 mt-0.5">
                                        {{ $methodOption['enabled'] ? $methodOption['description'] : $methodOption['disabled_reason'] }}
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" data-change-payment-submit class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-blue-700">
                        Xác nhận đổi phương thức
                    </button>
                </form>
            </div>
        @endif
        @if ($order->payment_method === 'bank_transfer' && $order->payment_status !== 'paid' && $order->status === 'pending' && $bankTransferDetails)
            <div class="mt-5 rounded-2xl border border-blue-100 bg-blue-50 p-5">
                <h3 class="font-bold text-slate-900">Thanh toán chuyển khoản</h3>
                @if ($bankTransferQrUrl)
                    <img src="{{ $bankTransferQrUrl }}" alt="Mã QR nhận chuyển khoản" class="mx-auto my-4 h-56 w-56 rounded-xl bg-white object-contain p-2">
                @endif
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-4"><dt>Ngân hàng</dt><dd class="text-right font-semibold">{{ $bankTransferDetails['bank_name'] }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Số tài khoản</dt><dd class="text-right font-semibold">{{ $bankTransferDetails['account_number'] }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Chủ tài khoản</dt><dd class="text-right font-semibold">{{ $bankTransferDetails['account_name'] }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Số tiền</dt><dd class="text-right font-semibold">{{ number_format($order->total_amount, 0, ',', '.') }} ₫</dd></div>
                    <div class="flex justify-between gap-4"><dt>Nội dung chuyển khoản</dt><dd class="text-right font-bold text-blue-700">{{ $order->order_code }}</dd></div>
                </dl>
                <p class="mt-3 text-xs text-slate-600">Vui lòng chuyển đúng số tiền và ghi chính xác mã đơn trong nội dung. Trang sẽ cập nhật thanh toán sau khi SePay xác nhận giao dịch.</p>
                @if (app()->environment(['local', 'testing']) && Route::has('sandbox.payments.sepay.simulate'))
                    <form action="{{ route('sandbox.payments.sepay.simulate', $order->order_code) }}" method="POST" class="mt-4">
                        @csrf
                        <button class="inline-flex w-full items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700" type="submit">
                            Giả lập SePay xác nhận đã chuyển khoản (Sandbox)
                        </button>
                    </form>
                @endif
            </div>
        @endif
        @if (\App\Support\OrderStatusFlow::canCustomerCancel($order))
            <form action="{{ route('orders.cancel', $order->order_code) }}" method="POST" class="mt-4" onsubmit="return confirm('Bạn có chắc chắn muốn hủy đơn hàng này?')">
                @csrf
                <label class="field-label" for="customer-cancel-reason">Lý do hủy đơn</label>
                <input id="customer-cancel-reason" name="cancel_reason" maxlength="255" required>
                <button class="button button-secondary mt-2" type="submit">Hủy đơn hàng</button>
            </form>
        @endif
        @if ($order->payment_status === 'refund_pending')
            <p class="mt-3 text-xs font-semibold text-amber-700">Đơn hàng đã hủy. Khoản thanh toán đang chờ quản trị viên xác nhận hoàn tiền.</p>
        @elseif ($order->payment_status === 'refunded')
            <p class="mt-3 text-xs font-semibold text-emerald-700">Khoản thanh toán đã được hoàn tiền.</p>
        @endif


        @if ($order->returnRequests->isNotEmpty())
            <div class="mt-6 space-y-3">
                <h2 class="text-base font-bold text-slate-900">Yêu cầu trả hàng</h2>
                @foreach ($order->returnRequests->sortByDesc('id') as $returnRequest)
                    @php
                        $returnBadgeClass = match ($returnRequest->status) {
                            \App\Models\OrderReturnRequest::STATUS_REQUESTED => 'border-amber-200 bg-amber-50 text-amber-800',
                            \App\Models\OrderReturnRequest::STATUS_APPROVED => 'border-blue-200 bg-blue-50 text-blue-800',
                            \App\Models\OrderReturnRequest::STATUS_RECEIVED => 'border-indigo-200 bg-indigo-50 text-indigo-800',
                            \App\Models\OrderReturnRequest::STATUS_REFUNDED => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                            \App\Models\OrderReturnRequest::STATUS_REJECTED => 'border-rose-200 bg-rose-50 text-rose-800',
                            default => 'border-slate-200 bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $returnBadgeClass }}">{{ $returnRequest->statusLabel() }}</span>
                                <span class="text-xs font-semibold text-slate-600">{{ $returnRequest->requestTypeLabel() }}</span>
                            </div>
                            <span class="text-xs text-slate-500">{{ $returnRequest->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        <p class="text-sm text-slate-700"><strong>Lý do:</strong> {{ $returnRequest->reason }}</p>
                        <ul class="space-y-2 rounded-xl border border-slate-200/80 bg-white p-3 text-sm text-slate-700">
                            @foreach ($returnRequest->items as $returnItem)
                                <li class="space-y-1.5 border-b border-slate-100 pb-2 last:border-b-0 last:pb-0">
                                    @php
                                        $showMultiUnitDetails = $returnRequest->hasMultipleUnits() || ! empty($returnItem->unit_evidences) || $returnItem->hasPerUnitInspections();
                                        $unitRows = $showMultiUnitDetails
                                            ? $returnItem->unitBreakdown($returnRequest->status, $returnRequest->request_type)
                                            : [];
                                    @endphp
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-medium">{{ $returnItem->orderItem->product_name }}</span>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if ($returnRequest->hasMultipleUnits())
                                                <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $returnItem->statusBadgeClasses($returnRequest->status) }}">
                                                    {{ $returnItem->statusLabel($returnRequest->status) }}
                                                </span>
                                            @endif
                                            <span class="text-xs font-bold text-slate-600">× {{ $returnItem->quantity }}</span>
                                        </div>
                                    </div>
                                    @if ($unitRows !== [])
                                        <div class="space-y-1.5 pl-2 border-l-2 border-amber-200 text-xs">
                                            @foreach ($unitRows as $unitIdx => $unit)
                                                <div class="rounded-lg bg-slate-50 px-2.5 py-2 space-y-1">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="font-bold text-slate-800">Máy #{{ $unit['unit_index'] }}</span>
                                                        @if ($returnRequest->hasMultipleUnits())
                                                            <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $unit['badge_classes'] }}">{{ $unit['status_label'] }}</span>
                                                            <span class="rounded bg-indigo-50 border border-indigo-200 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-800">{{ $unit['request_type_label'] }}</span>
                                                        @endif
                                                        @if (! empty($unit['warranty_code']))
                                                            <span class="rounded bg-blue-50 border border-blue-200 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-blue-800">Mã BH: {{ $unit['warranty_code'] }}</span>
                                                        @endif
                                                        @if (! empty($unit['imei_or_serial']) && $unit['imei_or_serial'] !== ($unit['warranty_code'] ?? null))
                                                            <span class="rounded bg-white border border-slate-200 px-1.5 py-0.5 font-mono text-[11px] font-semibold">IMEI/SN: {{ $unit['imei_or_serial'] }}</span>
                                                        @endif
                                                        @if (! empty($unit['note']))
                                                            <span class="text-slate-600">— {{ $unit['note'] }}</span>
                                                        @endif
                                                    </div>
                                                    @if ($returnItem->inspected_at !== null && ! empty($unit['disposition']))
                                                        <p class="text-[11px] text-slate-600">
                                                            <strong>Kết quả QC:</strong> {{ $unit['disposition_label'] }}@if (! empty($unit['inspection_note'])) — {{ $unit['inspection_note'] }}@endif
                                                        </p>
                                                    @endif
                                                    @if (! empty($unit['photos']))
                                                        <div class="flex flex-wrap gap-1.5">
                                                            @foreach ($unit['photos'] as $uPhotoIdx => $uPhotoPath)
                                                                @php
                                                                    $unitFileUrl = route('orders.returns.unit-evidence', [$order->order_code, $returnRequest->id, $returnItem->id, $unitIdx, $uPhotoIdx]);
                                                                @endphp
                                                                <a class="inline-flex items-center rounded border border-blue-200 bg-white px-2 py-0.5 font-semibold text-blue-700 hover:bg-blue-50" href="{{ $unitFileUrl }}" target="_blank" rel="noopener">
                                                                    {{ \App\Models\OrderReturnRequest::isVideoEvidencePath($uPhotoPath) ? 'Video' : 'Ảnh' }} {{ $uPhotoIdx + 1 }}
                                                                </a>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        @if ($returnRequest->evidence_photos)
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-semibold text-slate-600">Ảnh / Video minh chứng:</span>
                                @foreach ($returnRequest->evidence_photos as $photoIndex => $photoPath)
                                    @php
                                        $evidenceUrl = route('orders.returns.evidence-photo', [$order->order_code, $returnRequest->id, $photoIndex]);
                                    @endphp
                                    @if (\App\Models\OrderReturnRequest::isVideoEvidencePath($photoPath))
                                        <a class="inline-flex items-center rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 font-semibold text-indigo-700 hover:bg-indigo-100" href="{{ $evidenceUrl }}" target="_blank" rel="noopener">Xem video {{ $photoIndex + 1 }}</a>
                                    @else
                                        <a class="inline-flex items-center rounded-lg border border-blue-200 bg-white px-2.5 py-1 font-semibold text-blue-700 hover:bg-blue-50" href="{{ $evidenceUrl }}" target="_blank" rel="noopener">Xem ảnh {{ $photoIndex + 1 }}</a>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                        @if ($returnRequest->customer_tracking_code)
                            <p class="text-xs text-slate-700"><strong>Mã vận đơn gửi trả:</strong> <span class="rounded border border-slate-200 bg-white px-2 py-0.5 font-mono font-semibold">{{ $returnRequest->customer_tracking_code }}</span></p>
                        @endif
                        @if ($returnRequest->preferredRefundMethodLabel())
                            <p class="text-xs text-slate-700"><strong>Hình thức hoàn tiền mong muốn:</strong> {{ $returnRequest->preferredRefundMethodLabel() }}</p>
                        @endif
                        @if ($returnRequest->hasRefundBankDetails())
                            <p class="text-xs text-slate-700">
                                <strong>Tài khoản nhận hoàn tiền:</strong>
                                {{ $returnRequest->refund_bank_name }} · {{ $returnRequest->refund_bank_account_number }} ({{ $returnRequest->refund_bank_account_name }})
                            </p>
                        @endif
                        @if ($returnRequest->admin_note)
                            <p class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-600"><strong>Ghi chú cửa hàng:</strong> {{ $returnRequest->admin_note }}</p>
                        @endif
                        @if ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_REQUESTED)
                            <form action="{{ route('orders.returns.cancel', [$order->order_code, $returnRequest->id]) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button class="inline-flex h-[36px] items-center justify-center rounded-xl border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer" type="submit" onclick="return confirm('Bạn muốn hủy yêu cầu trả hàng này?')">Hủy yêu cầu trả hàng</button>
                            </form>
                        @elseif ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_APPROVED)
                            <div class="rounded-xl border border-blue-200 bg-blue-50 p-3.5 text-xs text-slate-700 space-y-2.5">
                                <p class="font-bold text-blue-900">Hướng dẫn gửi trả sản phẩm:</p>
                                @if ($activeReturnBranches->isNotEmpty())
                                    <p>Gửi hàng trực tiếp hoặc qua đơn vị vận chuyển tới một trong các chi nhánh sau:</p>
                                    <ul class="list-inside list-disc space-y-1">
                                        @foreach ($activeReturnBranches as $branch)
                                            <li><strong>{{ $branch->name }}</strong> — {{ $branch->street_address }}, {{ $branch->ward }}, {{ $branch->province }} ({{ $branch->phone }})</li>
                                        @endforeach
                                    </ul>
                                @endif
                                <form action="{{ route('orders.returns.tracking', [$order->order_code, $returnRequest->id]) }}" method="POST" class="flex flex-col sm:flex-row sm:items-end gap-2 pt-1">
                                    @csrf
                                    @method('PATCH')
                                    <label class="flex-1">
                                        <span class="block font-semibold text-slate-700 mb-1">Mã vận đơn gửi trả (nếu gửi qua bưu điện/chuyển phát)</span>
                                        <input class="w-full !min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white" name="customer_tracking_code" value="{{ old('customer_tracking_code', $returnRequest->customer_tracking_code) }}" placeholder="VD: GHN-RETURN-123" minlength="3" maxlength="100" required>
                                    </label>
                                    <button class="inline-flex h-[38px] shrink-0 items-center justify-center rounded-xl bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-700 cursor-pointer" type="submit">Lưu mã vận đơn</button>
                                </form>
                            </div>
                        @endif
                        @if ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_REFUNDED)
                            <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800">
                                Đã ghi nhận hoàn {{ number_format($returnRequest->refund_amount, 0, ',', '.') }} ₫
                                @if ((float) $returnRequest->refund_shipping_fee > 0)
                                    (gồm {{ number_format($returnRequest->refund_shipping_fee, 0, ',', '.') }} ₫ phí giao hàng)
                                @endif
                                @if ((int) $returnRequest->loyalty_points_refunded > 0)
                                    · Đã cộng lại {{ number_format($returnRequest->loyalty_points_refunded) }} điểm
                                @endif
                                @if ((int) $returnRequest->loyalty_points_clawed_back > 0)
                                    · Đã thu hồi {{ number_format($returnRequest->loyalty_points_clawed_back) }} điểm tích lũy
                                @endif
                                @if ($returnRequest->refund_reference)
                                    · Mã giao dịch {{ $returnRequest->refund_reference }}
                                @endif
                                @if ($returnRequest->refund_proof_photo)
                                    · <a class="underline font-bold text-emerald-900 hover:text-emerald-700" href="{{ route('orders.returns.refund-proof', [$order->order_code, $returnRequest->id]) }}" target="_blank" rel="noopener">Xem ảnh xác nhận thanh toán</a>
                                @endif
                            </p>
                        @endif
                        <div>
                            <a class="inline-flex h-[32px] items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100" href="{{ route('orders.returns.receipt', [$order->order_code, $returnRequest->id]) }}">
                                Tải phiếu xác nhận PDF
                            </a>
                        </div>
                        @if ($returnRequest->histories->isNotEmpty())
                            <details class="text-xs">
                                <summary class="cursor-pointer font-semibold text-slate-700">Lịch sử xử lý</summary>
                                <ol class="mt-2 space-y-2 border-l-2 border-slate-200 pl-4">
                                    @foreach ($returnRequest->histories as $history)
                                        <li>
                                            <p class="font-semibold text-slate-800">{{ $history->eventLabel() }}</p>
                                            <p class="text-[11px] text-slate-500">{{ $history->created_at?->format('d/m/Y H:i') }}</p>
                                            @if ($history->note)
                                                <p class="text-slate-600">{{ $history->note }}</p>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if ($canRequestReturn)
            <form action="{{ route('orders.returns.store', $order->order_code) }}"
                  method="POST"
                  enctype="multipart/form-data"
                  x-data="{
                      requestType: @js(old('request_type', $isChangeOfMindAllowed ? 'change_of_mind' : 'defective')),
                      preferredRefundMethod: @js(old('preferred_refund_method', 'bank_transfer')),
                      selectedUnits: {},
                      unitReasons: {},
                      setItemUnits(key, count) {
                          this.selectedUnits[key] = Number(count || 0);
                      },
                      setUnitReason(key, val) {
                          this.unitReasons[key] = val;
                      },
                      get totalSelectedUnits() {
                          return Object.values(this.selectedUnits).reduce((sum, n) => sum + Number(n || 0), 0);
                      },
                      get activeUnitReasons() {
                          const reasons = [];
                          for (const [itemIdx, count] of Object.entries(this.selectedUnits)) {
                              const qty = Number(count || 0);
                              for (let uIdx = 0; uIdx < qty; uIdx++) {
                                  reasons.push(this.unitReasons[`${itemIdx}:${uIdx}`] || this.requestType);
                              }
                          }
                          return reasons;
                      },
                      get effectiveRequestType() {
                          if (this.totalSelectedUnits >= 2) {
                              return this.activeUnitReasons[0] || this.requestType;
                          }
                          return this.requestType;
                      },
                      get requiresConditionConfirm() {
                          if (this.totalSelectedUnits >= 2) {
                              return this.activeUnitReasons.includes('change_of_mind');
                          }
                          return this.requestType === 'change_of_mind';
                      }
                  }"
                  class="mt-7 overflow-hidden rounded-2xl border border-slate-200 bg-slate-50/60 shadow-sm">
                @csrf
                <input type="hidden" name="condition_check_required" value="1">
                <input type="hidden" name="request_type" :value="effectiveRequestType">

                {{-- Header banner --}}
                <div class="border-b border-slate-200/80 bg-gradient-to-r from-blue-50 via-indigo-50/60 to-white px-5 py-4 sm:px-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-xs">
                                <i class="fa-solid fa-rotate-left text-sm"></i>
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-extrabold text-slate-900">Yêu cầu trả hàng &amp; hoàn tiền</h3>
                                    <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold text-blue-800">
                                        Đơn {{ $order->order_code }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                                    Điền đầy đủ thông tin bên dưới để bộ phận CSKH thẩm định và xử lý nhanh nhất cho bạn.
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
                            @if ($returnRequestDeadline)
                                <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-slate-700">
                                    <i class="fa-regular fa-clock text-amber-600"></i>
                                    Hạn đổi ý: {{ $returnRequestDeadline->format('d/m/Y H:i') }}
                                </span>
                            @endif
                            <span class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-emerald-800">
                                <i class="fa-solid fa-truck-fast"></i>
                                Lỗi NSX / Giao sai: Freeship thu hồi
                            </span>
                        </div>
                    </div>
                </div>

                <div class="p-5 sm:p-6 space-y-6">
                    @if ($errors->any())
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-700 space-y-1" role="alert">
                            <p class="font-bold text-rose-800 flex items-center gap-1.5">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                Vui lòng kiểm tra lại thông tin:
                            </p>
                            @foreach ($errors->all() as $error)
                                <p class="pl-5">• {{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    {{-- Bước 1: Lý do trả hàng (ẩn khi trả >= 2 máy vì mỗi máy sẽ có mục chọn riêng) --}}
                    <div x-show="totalSelectedUnits < 2" class="space-y-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-extrabold !text-white">1</span>
                            <div>
                                <p class="text-sm font-bold text-slate-900">Chọn nhóm lý do trả hàng</p>
                                <p class="text-[11px] text-slate-500">Chính sách phí thu hồi sẽ tự động áp dụng theo lý do bạn chọn</p>
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-3">
                            <label :class="requestType === 'defective' ? 'border-blue-600 bg-blue-50/50 ring-2 ring-blue-600/15' : 'border-slate-200 bg-white hover:border-slate-300'"
                                   class="relative flex cursor-pointer flex-col justify-between rounded-xl border p-3.5 transition-all">
                                <input type="radio" value="defective" x-model="requestType" class="sr-only">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-rose-100 text-rose-600">
                                        <i class="fa-solid fa-screwdriver-wrench text-xs"></i>
                                    </span>
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Ưu tiên · Freeship</span>
                                </div>
                                <div class="mt-2.5">
                                    <p class="text-xs font-bold text-slate-900">Lỗi phần cứng / DOA</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500 leading-snug">Lỗi từ nhà sản xuất, không lên nguồn, sọc màn hình...</p>
                                </div>
                            </label>

                            <label :class="requestType === 'wrong_item' ? 'border-blue-600 bg-blue-50/50 ring-2 ring-blue-600/15' : 'border-slate-200 bg-white hover:border-slate-300'"
                                   class="relative flex cursor-pointer flex-col justify-between rounded-xl border p-3.5 transition-all">
                                <input type="radio" value="wrong_item" x-model="requestType" class="sr-only">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
                                        <i class="fa-solid fa-boxes-stacked text-xs"></i>
                                    </span>
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Ưu tiên · Freeship</span>
                                </div>
                                <div class="mt-2.5">
                                    <p class="text-xs font-bold text-slate-900">Giao sai sản phẩm</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500 leading-snug">Sai mẫu, sai màu sắc, sai dung lượng hoặc thiếu món.</p>
                                </div>
                            </label>

                            <label :class="!@js($isChangeOfMindAllowed)
                                        ? 'border-slate-200 bg-slate-100/70 opacity-60 cursor-not-allowed'
                                        : (requestType === 'change_of_mind' ? 'border-blue-600 bg-blue-50/50 ring-2 ring-blue-600/15 cursor-pointer' : 'border-slate-200 bg-white hover:border-slate-300 cursor-pointer')"
                                   class="relative flex flex-col justify-between rounded-xl border p-3.5 transition-all">
                                <input type="radio"
                                       value="change_of_mind"
                                       x-model="requestType"
                                       @disabled(! $isChangeOfMindAllowed)
                                       class="sr-only">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                                        <i class="fa-solid fa-repeat text-xs"></i>
                                    </span>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $isChangeOfMindAllowed ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $isChangeOfMindAllowed ? 'Trong 7 ngày' : 'Hết hạn 7 ngày' }}
                                    </span>
                                </div>
                                <div class="mt-2.5">
                                    <p class="text-xs font-bold text-slate-900">Đổi ý / Nhu cầu cá nhân</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500 leading-snug">Còn nguyên hộp, đủ phụ kiện, chưa trầy xước. Khách chịu phí ship trả.</p>
                                </div>
                            </label>
                        </div>

                        <div x-show="requestType === 'defective' || requestType === 'wrong_item'" x-cloak
                             class="flex items-start gap-2.5 rounded-xl border border-blue-200 bg-blue-50/90 px-3.5 py-2.5 text-xs text-blue-900">
                            <i class="fa-solid fa-circle-check mt-0.5 text-blue-600"></i>
                            <p><strong>Hỗ trợ ưu tiên:</strong> Yêu cầu lỗi phần cứng / giao sai được ưu tiên kiểm tra và <strong>miễn phí vận chuyển thu hồi</strong>.</p>
                        </div>
                    </div>

                    <div x-show="requiresConditionConfirm" x-cloak
                         class="rounded-xl border border-amber-300 bg-amber-50/70 p-3.5 text-xs text-slate-700 space-y-2">
                        <p class="font-bold text-amber-900 flex items-center gap-1.5">
                            <i class="fa-solid fa-clipboard-check"></i>
                            Cam kết tình trạng thiết bị khi đổi ý
                        </p>
                        <label class="flex items-start gap-2.5 cursor-pointer rounded-lg bg-white p-2.5 border border-amber-200/80">
                            <input type="checkbox"
                                   name="condition_confirmed"
                                   value="1"
                                   @checked(old('condition_confirmed'))
                                   :required="requiresConditionConfirm"
                                   class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 accent-blue-600 cursor-pointer">
                            <span class="leading-relaxed">Tôi xác nhận sản phẩm <strong>còn nguyên hộp, đủ phụ kiện, không trầy xước</strong> và đã <strong>đăng xuất tài khoản cá nhân (iCloud / Google)</strong>.</span>
                        </label>
                    </div>

                    {{-- Bước 2: Chọn sản phẩm & từng máy --}}
                    <div :class="totalSelectedUnits >= 2 ? '' : 'border-t border-slate-200/80 pt-5'" class="space-y-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-extrabold !text-white" x-text="totalSelectedUnits >= 2 ? '1' : '2'">2</span>
                            <div>
                                <p class="text-sm font-bold text-slate-900">Chọn sản phẩm &amp; thông tin từng máy cần trả</p>
                                <p class="text-[11px] text-slate-500" x-text="totalSelectedUnits >= 2 ? 'Đang chọn trả nhiều máy — hãy chọn nhóm lý do trả, mã bảo hành và ảnh/video riêng ngay trên từng máy' : 'Tick chọn sản phẩm muốn trả, điều chỉnh số lượng và đính kèm ảnh/video riêng cho từng máy'"></p>
                            </div>
                        </div>

                        <div class="space-y-3">
                            @foreach ($order->items as $index => $item)
                                @php
                                    $remainingQty = $remainingReturnableQuantities[$item->id] ?? 0;
                                    $activeItemDevices = $item->devices
                                        ->where('status', 'active')
                                        ->whereNull('replaces_device_id')
                                        ->values()
                                        ->map(static fn ($d): array => [
                                            'id' => $d->id,
                                            'label' => $d->warranty_code
                                                ? ($d->imei ? $d->warranty_code.' · IMEI: '.$d->imei : $d->warranty_code)
                                                : ($d->imei ?: $d->serial_number),
                                        ])
                                        ->all();
                                @endphp
                                @if ($remainingQty > 0)
                                    <div x-data="{
                                            checked: @js((bool) old('items.'.$index.'.selected')),
                                            qty: @js(max(1, min($remainingQty, (int) old('items.'.$index.'.quantity', 1)))),
                                            devices: @js($activeItemDevices),
                                            init() {
                                                this.syncParent();
                                                this.$watch('checked', () => this.syncParent());
                                                this.$watch('qty', () => this.syncParent());
                                            },
                                            syncParent() {
                                                setItemUnits('{{ $index }}', this.checked ? Math.max(1, Math.min({{ $remainingQty }}, Number(this.qty || 1))) : 0);
                                            }
                                         }"
                                         :class="checked ? 'border-blue-500 bg-white ring-2 ring-blue-500/15 shadow-xs' : 'border-slate-200 bg-white hover:border-slate-300'"
                                         class="rounded-xl border p-4 space-y-3.5 transition-all">
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <label class="flex min-w-0 flex-1 items-center gap-3 cursor-pointer">
                                                <input type="checkbox"
                                                       class="h-4 w-4 shrink-0 rounded border-slate-300 accent-blue-600 cursor-pointer"
                                                       x-model="checked"
                                                       name="items[{{ $index }}][selected]"
                                                       value="1">
                                                <input type="hidden" name="items[{{ $index }}][order_item_id]" value="{{ $item->id }}">
                                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                                                    <i class="fa-solid fa-box-open text-sm"></i>
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <p class="truncate text-sm font-bold text-slate-900">{{ $item->product_name }}</p>
                                                    <div class="mt-0.5 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                                        @if ($item->variant_info)
                                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 font-medium text-slate-700">{{ $item->variant_info }}</span>
                                                        @endif
                                                        <span>Còn có thể trả {{ $remainingQty }} / Đã mua {{ $item->quantity }}</span>
                                                    </div>
                                                </div>
                                            </label>

                                            <div class="inline-flex items-center gap-2 shrink-0 rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5">
                                                <span class="text-[11px] font-semibold text-slate-600">SL trả</span>
                                                <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white overflow-hidden">
                                                    <button type="button"
                                                            @click="checked = true; qty = Math.max(1, Number(qty || 1) - 1)"
                                                            class="flex h-7 w-7 items-center justify-center text-slate-600 hover:bg-slate-100 transition cursor-pointer"
                                                            aria-label="Giảm số lượng">
                                                        <i class="fa-solid fa-minus text-[10px]"></i>
                                                    </button>
                                                    <input class="!w-11 !min-h-[28px] !h-[28px] !p-0 !border-0 !rounded-none text-center !text-xs font-bold text-slate-900 bg-white focus:outline-none"
                                                           type="number"
                                                           x-model.number="qty"
                                                           @change="qty = Math.max(1, Math.min({{ $remainingQty }}, Number(qty || 1)))"
                                                           name="items[{{ $index }}][quantity]"
                                                           min="1"
                                                           max="{{ $remainingQty }}">
                                                    <button type="button"
                                                            @click="checked = true; qty = Math.min({{ $remainingQty }}, Number(qty || 1) + 1)"
                                                            class="flex h-7 w-7 items-center justify-center text-slate-600 hover:bg-slate-100 transition cursor-pointer"
                                                            aria-label="Tăng số lượng">
                                                        <i class="fa-solid fa-plus text-[10px]"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <div x-show="checked" x-cloak class="space-y-3 border-t border-slate-100 pt-3.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <p class="text-[11px] font-semibold text-blue-800 flex items-center gap-1.5">
                                                    <i class="fa-solid fa-camera"></i>
                                                    Phân biệt mã bảo hành, lỗi &amp; ảnh/video theo từng máy:
                                                </p>
                                            </div>
                                            <template x-for="uIdx in Array.from({ length: Math.max(1, Math.min({{ $remainingQty }}, Number(qty || 1))) }, (_, i) => i)" :key="uIdx">
                                                <div class="rounded-xl border border-slate-200/90 bg-slate-50/80 p-3.5 space-y-3">
                                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-2.5 py-0.5 text-[11px] font-bold !text-white" x-text="`Máy #${uIdx + 1}`"></span>
                                                        <span class="text-[11px] font-medium text-slate-500" x-show="qty > 1" x-text="`Thiết bị ${uIdx + 1} / ${qty}`"></span>
                                                    </div>
                                                    <div class="grid gap-3" :class="totalSelectedUnits >= 2 ? 'md:grid-cols-2' : 'md:grid-cols-3'">
                                                        <div x-show="devices.length > 0">
                                                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Chọn mã bảo hành của máy</label>
                                                            <select :name="`items[{{ $index }}][units][${uIdx}][device_id]`"
                                                                    class="w-full !min-h-[38px] !h-[38px] !py-1 !px-2.5 !rounded-xl !text-xs border-slate-300 bg-white font-mono">
                                                                <option value="">-- Chọn mã bảo hành của máy --</option>
                                                                <template x-for="dev in devices" :key="dev.id">
                                                                    <option :value="dev.id" x-text="dev.label"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                        <div x-show="devices.length === 0">
                                                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Mã bảo hành / IMEI máy (nếu có)</label>
                                                            <input type="text"
                                                                   :name="`items[{{ $index }}][units][${uIdx}][imei_or_serial]`"
                                                                   placeholder="VD: Mã bảo hành hoặc IMEI trên máy"
                                                                   class="w-full !min-h-[38px] !h-[38px] !py-1 !px-2.5 !rounded-xl !text-xs border-slate-300 bg-white font-mono">
                                                        </div>
                                                        <div x-show="totalSelectedUnits >= 2" x-cloak>
                                                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Lý do trả riêng máy này</label>
                                                            <select :name="`items[{{ $index }}][units][${uIdx}][request_type]`"
                                                                    :disabled="totalSelectedUnits < 2"
                                                                    :value="unitReasons[`{{ $index }}:${uIdx}`] || requestType"
                                                                    @change="setUnitReason(`{{ $index }}:${uIdx}`, $event.target.value)"
                                                                    class="w-full !min-h-[38px] !h-[38px] !py-1 !px-2.5 !rounded-xl !text-xs border-slate-300 bg-white">
                                                                <option value="defective">Lỗi phần cứng / DOA (lỗi NSX)</option>
                                                                <option value="wrong_item">Giao sai sản phẩm / cấu hình</option>
                                                                <option value="change_of_mind" @disabled(! $isChangeOfMindAllowed)>
                                                                    {{ $isChangeOfMindAllowed ? 'Đổi ý / Nhu cầu cá nhân (trong 7 ngày)' : 'Đổi ý (đã quá hạn 7 ngày)' }}
                                                                </option>
                                                            </select>
                                                        </div>
                                                        <div>
                                                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Mô tả lỗi / tình trạng riêng</label>
                                                            <input type="text"
                                                                   :name="`items[{{ $index }}][units][${uIdx}][note]`"
                                                                   placeholder="VD: Máy 1 sọc màn hình..."
                                                                   class="w-full !min-h-[38px] !h-[38px] !py-1 !px-2.5 !rounded-xl !text-xs border-slate-300 bg-white">
                                                        </div>
                                                        <div>
                                                            <label class="block text-[11px] font-semibold text-slate-700 mb-1" x-text="`Ảnh / Video Máy #${uIdx + 1}`"></label>
                                                            <div class="rounded-xl border border-dashed border-slate-300 bg-white px-2.5 py-1.5 hover:border-blue-400 transition">
                                                                <input type="file"
                                                                       :name="`items[{{ $index }}][units][${uIdx}][photos][]`"
                                                                       accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"
                                                                       multiple
                                                                       class="!min-h-0 !border-0 !bg-transparent !p-0 text-[11px] text-slate-600 file:mr-2.5 file:rounded-lg file:border-0 file:bg-blue-50 file:px-2.5 file:py-1 file:text-[11px] file:font-semibold file:text-blue-700 hover:file:bg-blue-100 file:cursor-pointer">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    {{-- Bước 3: Mô tả & Minh chứng chung --}}
                    <div class="space-y-3 border-t border-slate-200/80 pt-5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-extrabold !text-white" x-text="totalSelectedUnits >= 2 ? '2' : '3'">3</span>
                            <div>
                                <p class="text-sm font-bold text-slate-900">Mô tả chi tiết &amp; minh chứng bổ sung</p>
                                <p class="text-[11px] text-slate-500">Nêu rõ tình trạng thực tế và đính kèm ảnh/video ngoại quan kiện hàng hoặc hóa đơn</p>
                            </div>
                        </div>

                        <div class="grid gap-4 lg:grid-cols-12">
                            <div class="lg:col-span-7">
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Mô tả chi tiết lý do trả hàng <span class="text-rose-500">*</span></label>
                                <textarea class="w-full !rounded-xl !p-3 !text-xs border-slate-300 bg-white leading-relaxed" name="reason" rows="4" minlength="5" maxlength="1000" placeholder="Mô tả chi tiết lỗi gặp phải, tình trạng ngoại quan hoặc phụ kiện đi kèm..." required>{{ old('reason') }}</textarea>
                            </div>
                            <div class="lg:col-span-5">
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Ảnh / Video chung (tối đa 5 tệp)</label>
                                <div class="flex h-[106px] flex-col justify-center rounded-xl border-2 border-dashed border-slate-300 bg-white p-3.5 hover:border-blue-400 hover:bg-blue-50/20 transition">
                                    <input class="!min-h-0 !border-0 !bg-transparent !p-0 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-blue-700 file:cursor-pointer"
                                           type="file"
                                           name="evidence_photos[]"
                                           accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"
                                           multiple>
                                    <p class="mt-2 text-[11px] text-slate-500">Hỗ trợ JPG, PNG, WEBP, MP4, MOV, WEBM · tối đa 20 MB/tệp</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Bước 4: Phương thức hoàn tiền --}}
                    <div class="space-y-3 border-t border-slate-200/80 pt-5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-extrabold !text-white" x-text="totalSelectedUnits >= 2 ? '3' : '4'">4</span>
                            <div>
                                <p class="text-sm font-bold text-slate-900">Thông tin nhận tiền hoàn</p>
                                <p class="text-[11px] text-slate-500">Chọn hình thức nhận tiền thuận tiện để bộ phận tài chính đối soát và chuyển hoàn nhanh</p>
                            </div>
                        </div>

                        <div class="grid gap-3 {{ $order->payment_method === 'cod' ? 'sm:grid-cols-2' : 'sm:grid-cols-1' }}">
                            <label :class="preferredRefundMethod === 'bank_transfer' ? 'border-blue-600 bg-blue-50/50 ring-2 ring-blue-600/15' : 'border-slate-200 bg-white hover:border-slate-300'"
                                   class="flex cursor-pointer items-center gap-3 rounded-xl border p-3.5 transition-all">
                                <input type="radio" name="preferred_refund_method" value="bank_transfer" x-model="preferredRefundMethod" class="h-4 w-4 accent-blue-600 cursor-pointer">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                                    <i class="fa-solid fa-building-columns text-xs"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-900">Chuyển khoản ngân hàng</p>
                                    <p class="text-[11px] text-slate-500">Nhận hoàn tiền trực tiếp qua tài khoản ngân hàng (VietQR)</p>
                                </div>
                            </label>

                            @if ($order->payment_method === 'cod')
                                <label :class="preferredRefundMethod === 'cash' ? 'border-blue-600 bg-blue-50/50 ring-2 ring-blue-600/15' : 'border-slate-200 bg-white hover:border-slate-300'"
                                       class="flex cursor-pointer items-center gap-3 rounded-xl border p-3.5 transition-all">
                                    <input type="radio" name="preferred_refund_method" value="cash" x-model="preferredRefundMethod" class="h-4 w-4 accent-blue-600 cursor-pointer">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                        <i class="fa-solid fa-money-bill-wave text-xs"></i>
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-slate-900">Nhận tiền mặt tại quầy (đơn COD)</p>
                                        <p class="text-[11px] text-slate-500">Nhận trực tiếp tại chi nhánh khi bàn giao sản phẩm</p>
                                    </div>
                                </label>
                            @endif
                        </div>

                        <div x-show="preferredRefundMethod === 'bank_transfer'" class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                            <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                <i class="fa-solid fa-credit-card text-blue-600"></i>
                                Tài khoản ngân hàng nhận tiền hoàn
                            </p>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ngân hàng <span class="text-rose-500">*</span></label>
                                    <input class="w-full !min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white" name="refund_bank_name" list="vietnamese-bank-list" value="{{ old('refund_bank_name') }}" :required="preferredRefundMethod === 'bank_transfer'" placeholder="VD: Vietcombank, MB Bank">
                                    <datalist id="vietnamese-bank-list">
                                        @foreach (array_keys(\App\Models\OrderReturnRequest::popularVietnameseBanks()) as $bankLabel)
                                            <option value="{{ $bankLabel }}">
                                        @endforeach
                                    </datalist>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Số tài khoản <span class="text-rose-500">*</span></label>
                                    <input class="w-full !min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white font-mono" name="refund_bank_account_number" value="{{ old('refund_bank_account_number') }}" :required="preferredRefundMethod === 'bank_transfer'" placeholder="VD: 0123456789">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tên chủ tài khoản <span class="text-rose-500">*</span></label>
                                    <input class="w-full !min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white uppercase" name="refund_bank_account_name" value="{{ old('refund_bank_account_name') }}" :required="preferredRefundMethod === 'bank_transfer'" placeholder="VD: NGUYEN VAN A">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Submit Footer --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200/80 pt-4">
                        <p class="text-xs text-slate-500 flex items-center gap-1.5">
                            <i class="fa-solid fa-shield-halved text-emerald-600"></i>
                            Cửa hàng kiểm tra thiết bị trước khi hoàn tiền và gửi thông báo qua email ở mỗi bước.
                        </p>
                        <button class="inline-flex h-[42px] items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 text-xs font-bold !text-white shadow-sm hover:bg-blue-700 transition-colors cursor-pointer" type="submit">
                            <i class="fa-solid fa-paper-plane text-[11px]"></i>
                            <span class="!text-white">Gửi yêu cầu trả hàng</span>
                        </button>
                    </div>
                </div>
            </form>
        @endif
    </section>
</div>

@auth
    @if (in_array($order->status, ['completed', 'delivered'], true))
        <div id="orderReviewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" role="dialog" aria-modal="true" aria-labelledby="orderReviewModalTitle">
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50/70">
                    <div>
                        <h3 id="orderReviewModalTitle" class="text-base font-extrabold text-slate-900">Đánh giá sản phẩm đã mua</h3>
                        <p id="orderReviewProductLabel" class="text-xs text-slate-500 mt-0.5"></p>
                    </div>
                    <button type="button" data-close-order-review class="w-8 h-8 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition cursor-pointer" aria-label="Đóng">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form action="{{ route('reviews.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-5" id="orderReviewForm">
                    @csrf
                    <x-honeypot suffix="order-review" />
                    <input type="hidden" name="product_id" id="orderReviewProductId" value="{{ old('product_id') }}">
                    <input type="hidden" name="order_item_id" id="orderReviewOrderItemId" value="{{ old('order_item_id') }}">
                    <input type="hidden" name="rating" id="orderReviewRatingInput" value="{{ old('rating', 5) }}">

                    <div>
                        <label class="block text-sm font-bold text-slate-800 mb-1.5">
                            Mức độ hài lòng của bạn <span class="text-rose-500">*</span>
                        </label>
                        <div class="flex items-center gap-3">
                            <div class="flex items-center gap-1 select-none" id="orderReviewStarPicker">
                                @for ($s = 1; $s <= 5; $s++)
                                    <button type="button" class="order-star-btn p-1 text-2xl text-amber-400 hover:scale-110 transition-transform focus:outline-none cursor-pointer" data-value="{{ $s }}">
                                        <i class="fa-solid fa-star"></i>
                                    </button>
                                @endfor
                            </div>
                            <span id="orderReviewStarLabel" class="text-sm font-semibold text-amber-600">Tuyệt vời (5/5 sao)</span>
                        </div>
                    </div>

                    <div>
                        <label for="orderReviewComment" class="block text-sm font-bold text-slate-800 mb-1">
                            Nhận xét chi tiết
                        </label>
                        <textarea
                            id="orderReviewComment"
                            name="comment"
                            rows="3"
                            maxlength="1000"
                            placeholder="Chia sẻ trải nghiệm thực tế của bạn về sản phẩm và dịch vụ giao hàng..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 text-sm outline-none transition"
                        >{{ old('comment') }}</textarea>
                        <div class="flex justify-between items-center text-xs text-slate-400 mt-1">
                            <span>Huy hiệu Đã mua hàng sẽ hiển thị kèm đánh giá của bạn.</span>
                            <span id="orderReviewCharCount">0/1000</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-800 mb-1">
                            Thêm ảnh thực tế (Tối đa 5 ảnh &bull; JPEG, PNG, WEBP &bull; 2MB/ảnh)
                        </label>
                        <div class="flex flex-wrap items-center gap-3 mt-2">
                            <label class="cursor-pointer flex flex-col items-center justify-center w-20 h-20 rounded-xl border-2 border-dashed border-slate-300 hover:border-blue-500 hover:bg-blue-50/50 text-slate-400 hover:text-blue-600 transition">
                                <i class="fa-solid fa-camera text-lg mb-0.5"></i>
                                <span class="text-[10px] font-semibold">Tải ảnh</span>
                                <input type="file" name="images[]" id="orderReviewImagesInput" multiple accept="image/jpeg,image/png,image/jpg,image/webp" class="hidden">
                            </label>
                            <div id="orderReviewImagePreview" class="flex flex-wrap gap-2"></div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button type="button" data-close-order-review class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                            Hủy
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition inline-flex items-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-paper-plane"></i>
                            <span>Gửi đánh giá</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @push('scripts')
        <script>
        (function setupOrderReviewModal() {
            const modal = document.getElementById('orderReviewModal');
            if (!modal) return;

            const productIdInput = document.getElementById('orderReviewProductId');
            const orderItemIdInput = document.getElementById('orderReviewOrderItemId');
            const productLabel = document.getElementById('orderReviewProductLabel');
            const ratingInput = document.getElementById('orderReviewRatingInput');
            const starLabel = document.getElementById('orderReviewStarLabel');
            const starButtons = modal.querySelectorAll('.order-star-btn');
            const commentInput = document.getElementById('orderReviewComment');
            const charCount = document.getElementById('orderReviewCharCount');
            const imagesInput = document.getElementById('orderReviewImagesInput');
            const imagePreview = document.getElementById('orderReviewImagePreview');

            const ratingLabels = {
                1: 'Rất tệ (1/5 sao)',
                2: 'Không hài lòng (2/5 sao)',
                3: 'Bình thường (3/5 sao)',
                4: 'Hài lòng (4/5 sao)',
                5: 'Tuyệt vời (5/5 sao)',
            };

            function renderStars(value) {
                const numeric = Math.max(1, Math.min(5, Number(value) || 5));
                ratingInput.value = String(numeric);
                starLabel.textContent = ratingLabels[numeric] || `${numeric}/5 sao`;
                starButtons.forEach((btn) => {
                    const btnVal = Number(btn.dataset.value);
                    btn.classList.toggle('text-amber-400', btnVal <= numeric);
                    btn.classList.toggle('text-slate-300', btnVal > numeric);
                });
            }

            function openModal(trigger) {
                productIdInput.value = trigger.dataset.productId || '';
                orderItemIdInput.value = trigger.dataset.orderItemId || '';
                const name = trigger.dataset.productName || '';
                const variant = trigger.dataset.variantInfo || '';
                productLabel.textContent = variant ? `${name} — ${variant}` : name;
                renderStars(5);
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }

            function closeModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }

            document.querySelectorAll('[data-open-order-review]').forEach((btn) => {
                btn.addEventListener('click', () => openModal(btn));
            });

            modal.querySelectorAll('[data-close-order-review]').forEach((btn) => {
                btn.addEventListener('click', closeModal);
            });

            modal.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeModal();
                }
            });

            starButtons.forEach((btn) => {
                btn.addEventListener('click', () => renderStars(btn.dataset.value));
            });

            if (commentInput && charCount) {
                const syncCharCount = () => {
                    charCount.textContent = `${commentInput.value.length}/1000`;
                };
                commentInput.addEventListener('input', syncCharCount);
                syncCharCount();
            }

            const orderReviewForm = document.getElementById('orderReviewForm');
            if (orderReviewForm) {
                orderReviewForm.addEventListener('submit', (event) => {
                    if (orderReviewForm.dataset.submitting === '1') {
                        event.preventDefault();
                        return;
                    }
                    orderReviewForm.dataset.submitting = '1';
                    const submitBtn = orderReviewForm.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.classList.add('opacity-70', 'cursor-not-allowed');
                        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang gửi đánh giá...</span>';
                    }
                });
            }

            if (imagesInput && imagePreview) {
                imagesInput.addEventListener('change', () => {
                    imagePreview.innerHTML = '';
                    const files = Array.from(imagesInput.files || []).slice(0, 5);
                    files.forEach((file) => {
                        const reader = new FileReader();
                        reader.onload = (e) => {
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.alt = file.name;
                            img.className = 'w-20 h-20 object-cover rounded-xl border border-slate-200';
                            imagePreview.appendChild(img);
                        };
                        reader.readAsDataURL(file);
                    });
                });
            }

            renderStars(ratingInput.value || 5);
        })();
        </script>
        @endpush
    @endif
@endauth
@endsection

@if ($order->payment_method === 'bank_transfer' && $order->status === 'pending' && $order->payment_status === 'unpaid')
    @push('scripts')
    <script>
    (function monitorBankTransferPayment() {
        const statusUrl = @json(route('orders.payment-status', $order->order_code));
        const ordersUrl = @json(route('orders.index'));
        let isMonitoring = true;

        async function checkPaymentStatus() {
            try {
                const response = await fetch(statusUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });

                if (response.status === 401 || response.redirected) {
                    isMonitoring = false;
                    window.location.replace(response.redirected ? response.url : ordersUrl);
                    return;
                }

                if (!response.ok) {
                    throw new Error(`Payment status request failed: ${response.status}`);
                }

                const order = await response.json();
                if (order.status !== 'pending' || order.payment_status !== 'unpaid') {
                    isMonitoring = false;
                    window.location.replace(ordersUrl);
                    return;
                }
            } catch (error) {
                console.error('Unable to check bank transfer payment status.', error);
            }

            if (isMonitoring) {
                window.setTimeout(checkPaymentStatus, 5000);
            }
        }

        checkPaymentStatus();
    })();
    </script>
    @endpush
@endif

@if ($canChangePaymentMethod ?? false)
    @push('scripts')
    <script>
    (function setupChangePaymentMethodForm() {
        const form = document.querySelector('[data-change-payment-form]');
        const submitBtn = document.querySelector('[data-change-payment-submit]');
        if (!form || !submitBtn) return;

        function updateSubmitLabel() {
            const selected = form.querySelector('input[name="payment_method"]:checked');
            submitBtn.textContent = selected && selected.dataset.isRedirect === '1'
                ? 'Đổi & Thanh toán ngay'
                : 'Xác nhận đổi phương thức';
        }

        form.addEventListener('change', updateSubmitLabel);
        updateSubmitLabel();
    })();
    </script>
    @endpush
@endif
