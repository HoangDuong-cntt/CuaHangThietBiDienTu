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
    @if ($errors->has('payment'))
        <p class="flash-message form-errors" role="alert">{{ $errors->first('payment') }}</p>
    @endif
    @if ($errors->has('payment_method'))
        <p class="flash-message form-errors" role="alert">{{ $errors->first('payment_method') }}</p>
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
                        <div class="mt-1">
                            @if ($item->review)
                                <span class="inline-flex items-center gap-1 text-xs text-amber-700 font-semibold bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200">
                                    ★ Đã đánh giá ({{ $item->review->rating }} sao)
                                </span>
                            @elseif ($item->variant?->product)
                                <a href="{{ route('products.show', $item->variant->product->slug) }}#review-form-card" class="inline-flex items-center gap-1 text-xs text-blue-600 hover:text-blue-800 font-bold bg-blue-50 px-2.5 py-1 rounded-lg border border-blue-200 transition">
                                    ★ Viết đánh giá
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
        @if ($order->status === 'pending' && $reservationExpiresAt && $order->payment_status !== 'paid')
            <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                Hàng được giữ đến {{ $reservationExpiresAt->format('d/m/Y H:i') }}. Nếu chưa thanh toán hoặc xác nhận đơn trước thời điểm này, đơn hàng sẽ tự động bị hủy và hàng được trả về kho.
            </p>
        @endif
        @if ((float) $order->loyalty_discount_amount > 0)
            <div class="summary-line text-emerald-700">
                <span>Đổi điểm hội viên{{ $redeemedPoints > 0 ? ' ('.number_format($redeemedPoints, 0, ',', '.').' điểm)' : '' }}</span>
                <strong>-{{ number_format($order->loyalty_discount_amount, 0, ',', '.') }} ₫</strong>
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
                        <ul class="space-y-1 rounded-xl border border-slate-200/80 bg-white p-3 text-sm text-slate-700">
                            @foreach ($returnRequest->items as $returnItem)
                                <li class="flex items-center justify-between gap-2">
                                    <span>{{ $returnItem->orderItem->product_name }}</span>
                                    <span class="text-xs font-bold text-slate-600">× {{ $returnItem->quantity }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if ($returnRequest->evidence_photos)
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-semibold text-slate-600">Ảnh minh chứng:</span>
                                @foreach ($returnRequest->evidence_photos as $photoIndex => $photoPath)
                                    <a class="inline-flex items-center rounded-lg border border-blue-200 bg-white px-2.5 py-1 font-semibold text-blue-700 hover:bg-blue-50" href="{{ route('orders.returns.evidence-photo', [$order->order_code, $returnRequest->id, $photoIndex]) }}" target="_blank" rel="noopener">Xem ảnh {{ $photoIndex + 1 }}</a>
                                @endforeach
                            </div>
                        @endif
                        @if ($returnRequest->customer_tracking_code)
                            <p class="text-xs text-slate-700"><strong>Mã vận đơn gửi trả:</strong> <span class="rounded border border-slate-200 bg-white px-2 py-0.5 font-mono font-semibold">{{ $returnRequest->customer_tracking_code }}</span></p>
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
                            </p>
                        @endif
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
            <form action="{{ route('orders.returns.store', $order->order_code) }}" method="POST" enctype="multipart/form-data" class="mt-6 rounded-2xl border border-amber-200 bg-amber-50/70 p-5 space-y-4">
                @csrf
                <div>
                    <h2 class="text-base font-bold text-slate-900">Yêu cầu trả hàng</h2>
                    <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                        Đổi ý: gửi trong 7 ngày, đến {{ $returnRequestDeadline?->format('d/m/Y H:i') }}; hàng lỗi hoặc giao sai được tiếp nhận theo luồng riêng.
                        Phí gửi trả do khách chịu nếu đổi ý, cửa hàng chịu nếu xác nhận lỗi hoặc giao sai. Cửa hàng kiểm tra hàng trước khi hoàn tiền.
                    </p>
                </div>
                @if ($errors->any())
                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 space-y-1" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Lý do yêu cầu</label>
                    <select class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white" name="request_type" required>
                        <option value="change_of_mind" @selected(old('request_type') === 'change_of_mind')>Đổi ý (trong 7 ngày, hàng chưa qua sử dụng)</option>
                        <option value="defective" @selected(old('request_type') === 'defective')>Sản phẩm bị lỗi</option>
                        <option value="wrong_item" @selected(old('request_type') === 'wrong_item')>Cửa hàng giao sai sản phẩm</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <p class="text-xs font-bold text-slate-700">Chọn sản phẩm cần trả</p>
                    @foreach ($order->items as $index => $item)
                        @php
                            $remainingQty = $remainingReturnableQuantities[$item->id] ?? 0;
                        @endphp
                        @if ($remainingQty > 0)
                            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-amber-200/80 bg-white p-3 text-sm">
                                <label class="flex min-w-0 flex-1 items-center gap-3 cursor-pointer">
                                    <input type="checkbox" class="rounded border-slate-300" name="items[{{ $index }}][selected]" value="1" @checked(old('items.'.$index.'.selected'))>
                                    <input type="hidden" name="items[{{ $index }}][order_item_id]" value="{{ $item->id }}">
                                    <span class="min-w-0 flex-1 font-medium text-slate-800">{{ $item->product_name }} · Còn có thể trả {{ $remainingQty }} / Đã mua {{ $item->quantity }}</span>
                                </label>
                                <div class="inline-flex items-center gap-2 shrink-0">
                                    <span class="text-xs text-slate-500">SL trả</span>
                                    <input class="w-20 !min-h-[36px] !h-[36px] !py-1 !px-2.5 !rounded-lg !text-xs border-slate-300 bg-white" type="number" name="items[{{ $index }}][quantity]" min="1" max="{{ $remainingQty }}" value="{{ max(1, min($remainingQty, (int) old('items.'.$index.'.quantity', 1))) }}">
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Mô tả chi tiết lý do trả hàng</label>
                    <textarea class="w-full !rounded-xl !p-3 !text-xs border-slate-300 bg-white" name="reason" rows="3" minlength="5" maxlength="1000" placeholder="Mô tả tình trạng sản phẩm hoặc lý do bạn muốn trả hàng..." required>{{ old('reason') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Ảnh minh chứng tình trạng sản phẩm (không bắt buộc, tối đa 5 ảnh, 5 MB/ảnh)</label>
                    <input class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-amber-100 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-amber-900 hover:file:bg-amber-200" type="file" name="evidence_photos[]" accept="image/jpeg,image/png,image/webp" multiple>
                </div>
                <button class="inline-flex h-[40px] items-center justify-center rounded-xl bg-blue-600 px-5 text-xs font-bold text-white shadow-xs hover:bg-blue-700 transition-colors cursor-pointer" type="submit">Gửi yêu cầu trả hàng</button>
            </form>
        @endif
    </section>
</div>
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
