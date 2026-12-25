@extends('layouts.client')

@section('title', 'Đơn hàng của tôi - D&D.')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="page-heading">
        <div>
            <p class="eyebrow">LỊCH SỬ MUA HÀNG</p>
            <h1>Đơn hàng của tôi</h1>
        </div>
        <div class="flex flex-wrap gap-4">
            <a class="text-link" href="{{ route('devices.index') }}">Thiết bị của tôi</a>
            <a class="text-link" href="{{ route('shop.index') }}">Tiếp tục mua sắm</a>
        </div>
    </div>

    @if (session('status'))
        <p class="flash-message" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->has('payment'))
        <p class="flash-message form-errors" role="alert">{{ $errors->first('payment') }}</p>
    @endif

    @if ($orders->isEmpty())
        <section class="empty-state card">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center text-2xl mx-auto mb-4" aria-hidden="true">
                <i class="fa-solid fa-box-open"></i>
            </div>
            <h2>Bạn chưa có đơn hàng nào</h2>
            <p>Các đơn hàng bạn đặt sẽ được hiển thị tại đây.</p>
            <a class="button button-primary" href="{{ route('shop.index') }}">Khám phá sản phẩm</a>
        </section>
    @else
        <div class="space-y-5">
            @foreach ($orders as $order)
                <article class="card p-5 sm:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <p class="text-xs text-slate-400">Mã đơn hàng</p>
                            <a href="{{ route('orders.show', $order->order_code) }}" class="font-black text-slate-900 hover:text-blue-600">
                                {{ $order->order_code }}
                            </a>
                            <p class="text-xs text-slate-500 mt-1">Đặt lúc {{ $order->created_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $order->isStorePickup() ? 'bg-cyan-50 text-cyan-800 border-cyan-200' : 'bg-slate-50 text-slate-600 border-slate-200' }}">
                                {{ $order->fulfillmentLabel() }}
                            </span>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $order->statusBadgeClasses() }}">
                                {{ $order->statusLabel() }}
                            </span>
                            <strong class="text-slate-900">{{ number_format($order->total_amount, 0, ',', '.') }} ₫</strong>
                        </div>
                    </div>

                    <div class="py-4 space-y-3">
                        @foreach ($order->items as $item)
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <p class="font-bold text-slate-800">{{ $item->product_name }}</p>
                                    @if ($item->variant_info)
                                        <p class="text-xs text-slate-500">{{ $item->variant_info }}</p>
                                    @endif
                                    <p class="text-xs text-slate-500 mt-1">Số lượng: {{ $item->quantity }}</p>
                                </div>
                                <strong class="text-sm text-slate-800 shrink-0">{{ number_format($item->total_price, 0, ',', '.') }} ₫</strong>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-t border-slate-100 pt-4">
                        <p class="text-xs text-slate-500">
                            Thanh toán: {{ $order->paymentMethodLabel() }} · {{ $order->paymentStatusLabel() }}
                        </p>
                        <a href="{{ route('orders.show', $order->order_code) }}" class="button button-secondary text-center">
                            Xem chi tiết
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</div>
@endsection

@push('scripts')
<script>
sessionStorage.removeItem('checkout-payment-return-to-orders');
</script>
@endpush
