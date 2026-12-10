@extends('layouts.client')

@section('title', 'Thông tin bảo hành - D&D.')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-8">
    <div class="page-heading">
        <div>
            <p class="eyebrow">TRA CỨU BẢO HÀNH</p>
            <h1>Tình trạng thiết bị</h1>
        </div>
        <a class="text-link" href="{{ route('warranty.form') }}">&larr; Tra cứu thiết bị khác</a>
    </div>

    <div class="space-y-4">
        @foreach ($devices as $device)
            @php
                $isActive = $device->status === 'active';
                $isCovered = $isActive && $device->warranty_expires_at->greaterThanOrEqualTo(today());
                $daysRemaining = $isCovered
                    ? (int) today()->diffInDays($device->warranty_expires_at, false)
                    : 0;
            @endphp
            <section class="card space-y-3 p-4 sm:p-6">
                <h2 class="text-lg font-bold {{ $isCovered ? 'text-emerald-700' : 'text-slate-700' }}">
                    @if (! $isActive)
                        {{ $device->status === 'returned' ? 'Thiết bị đã trả hàng — mã bảo hành đã khóa' : 'Thiết bị đã đổi — mã bảo hành cũ đã khóa' }}
                    @else
                        {{ $isCovered ? 'Còn bảo hành' : 'Đã hết hạn bảo hành' }}
                    @endif
                </h2>
                <p><strong>Sản phẩm:</strong> {{ $device->variant->product->name }}</p>
                @if ($isCovered)
                    <p>Thời gian còn lại: <strong>{{ $daysRemaining }} ngày</strong></p>
                @endif
                <p>Hết hạn bảo hành: <strong>{{ $device->warranty_expires_at->format('d/m/Y') }}</strong></p>

                @if ($showPrivateDetails)
                    <div class="border-t border-slate-200 pt-3">
                        @if ($device->warranty_code)
                            <p><strong>Mã bảo hành:</strong> {{ $device->warranty_code }}</p>
                        @endif
                        @if ($device->order)
                            <p><strong>Mã đơn hàng:</strong> {{ $device->order->order_code }}</p>
                        @endif
                        <p><strong>Biến thể:</strong> {{ $device->variant->sku }}</p>
                        @if ($device->serial_number)
                            <p><strong>Serial:</strong> {{ $device->serial_number }}</p>
                        @endif
                        @if ($device->imei)
                            <p><strong>IMEI:</strong> {{ $device->imei }}</p>
                        @endif
                        <p><strong>Bắt đầu bảo hành:</strong> {{ $device->warranty_started_at->format('d/m/Y') }}</p>
                    </div>

                    <div class="border-t border-slate-200 pt-3">
                        <h3 class="font-bold">Lịch sử sửa chữa, vệ sinh và bảo trì</h3>
                        @forelse ($device->serviceHistories as $history)
                            <article class="mt-3 rounded-lg bg-slate-50 p-3">
                                <p class="font-semibold">
                                    {{ [
                                        'repair' => 'Sửa chữa',
                                        'cleaning' => 'Vệ sinh',
                                        'maintenance' => 'Bảo dưỡng',
                                        'parts_replacement' => 'Thay linh kiện',
                                    ][$history->service_type] ?? 'Dịch vụ' }}
                                    · {{ $history->serviced_at->format('d/m/Y') }}
                                </p>
                                <p class="mt-1 text-sm">{{ $history->description }}</p>
                                @if ($history->parts_replaced)
                                    <p class="mt-1 text-sm"><strong>Linh kiện:</strong> {{ $history->parts_replaced }}</p>
                                @endif
                            </article>
                        @empty
                            <p class="mt-2 text-sm text-slate-600">Chưa có lịch sử dịch vụ.</p>
                        @endforelse
                    </div>
                @endif
            </section>
        @endforeach
    </div>
</div>
@endsection
