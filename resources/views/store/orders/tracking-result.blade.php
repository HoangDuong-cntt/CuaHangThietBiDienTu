@extends('layouts.client')

@section('title', 'Theo dõi '.$order->order_code.' - D&D.')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-8 space-y-6">
    <div class="page-heading">
        <div>
            <p class="eyebrow">TRA CỨU ĐƠN HÀNG</p>
            <h1>{{ $order->order_code }}</h1>
        </div>
        <a class="text-link" href="{{ route('orders.track.form') }}">&larr; Tra cứu đơn khác</a>
    </div>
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
        <h2>Sản phẩm</h2>
        @foreach ($order->items as $item)
            <div class="summary-product">
                <div>
                    <span>{{ $item->product_name }} {{ $item->variant_info ? ' - '.$item->variant_info : '' }} × {{ $item->quantity }}</span>
                    @if ($item->imei_snapshot)
                        <p class="text-xs font-mono text-slate-500 mt-0.5">IMEI: {{ $item->imei_snapshot }}</p>
                    @endif
                </div>
                <strong>{{ number_format($item->total_price, 0, ',', '.') }} ₫</strong>
            </div>
        @endforeach
    </section>
</div>
@endsection
