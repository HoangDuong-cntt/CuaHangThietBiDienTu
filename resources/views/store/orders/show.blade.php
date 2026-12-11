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
            <a class="text-link" href="{{ route('orders.index') }}">Đơn hàng của tôi</a>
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

    <section class="card order-status-card">
        <div class="status-heading">
            <div>
                <span class="status-pill status-{{ $order->status }}">{{ str($order->status)->replace('_', ' ')->title() }}</span>
                <p>Đặt lúc {{ $order->created_at->format('d/m/Y H:i') }}</p>
            </div>
            <strong>{{ number_format($order->total_amount, 0, ',', '.') }} ₫</strong>
        </div>
        <ol class="timeline">
            @foreach ($order->statusHistories as $history)
                <li class="timeline-item">
                    <span class="timeline-dot"></span>
                    <div>
                        <strong>{{ str($history->status)->replace('_', ' ')->title() }}</strong>
                        <p>{{ $history->description }}</p>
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
        @if (in_array($order->payment_method, ['vnpay', 'paypal', 'momo'], true) && $order->payment_status !== 'paid' && $order->status === 'pending')
            <form action="{{ route('orders.payment.retry', $order->order_code) }}" method="POST">
                @csrf
                <button class="button button-primary" type="submit">Thử thanh toán lại</button>
            </form>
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
            </div>
        @endif
        @if (in_array($order->status, ['pending', 'confirmed'], true))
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
