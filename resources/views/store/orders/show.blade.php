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
        <div class="summary-line"><span>Thanh toán</span><span>{{ strtoupper($order->payment_method) }} · {{ $order->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' }}</span></div>
        @if ($order->payment_method === 'vnpay' && $order->payment_status !== 'paid' && $order->status === 'pending')
            <form action="{{ route('orders.payment.retry', $order->order_code) }}" method="POST">
                @csrf
                <button class="button button-primary" type="submit">Thử thanh toán VNPay lại</button>
            </form>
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
            <p class="mt-3 text-xs font-semibold text-amber-700">Đơn hàng đã hủy. Tiền VNPay đang chờ quản trị viên xác nhận hoàn tiền.</p>
        @elseif ($order->payment_status === 'refunded')
            <p class="mt-3 text-xs font-semibold text-emerald-700">Khoản thanh toán VNPay đã được hoàn tiền.</p>
        @endif
    </section>
</div>
@endsection
