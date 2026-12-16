@extends('layouts.client')

@section('title', 'Thiết bị của tôi - D&D.')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="page-heading">
        <div>
            <p class="eyebrow">BẢO HÀNH</p>
            <h1>Thiết bị của tôi</h1>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a class="text-link" href="{{ route('warranty-claims.index') }}">Phiếu bảo hành của tôi</a>
            <a class="text-link" href="{{ route('orders.index') }}">Đơn hàng của tôi</a>
        </div>
    </div>

    @if ($devices->isEmpty())
        <section class="card empty-state">
            <h2>Chưa có thiết bị được cấp mã bảo hành</h2>
            <p>Mã bảo hành sẽ xuất hiện tại đây sau khi đơn hàng được giao.</p>
            <a class="button button-primary" href="{{ route('shop.index') }}">Khám phá sản phẩm</a>
        </section>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($devices as $device)
                @php
                    $isCovered = $device->status === 'active' && $device->warranty_expires_at->greaterThanOrEqualTo(today());
                    $daysRemaining = $isCovered ? (int) today()->diffInDays($device->warranty_expires_at, false) : 0;
                    $imageUrl = $device->variant->product->images->first()?->image_url;
                @endphp
                <article class="card flex flex-col gap-3 p-4">
                    @if ($imageUrl)
                        <img src="{{ $imageUrl }}" alt="{{ $device->variant->product->name }}" class="h-48 w-full rounded-xl object-contain">
                    @else
                        <div class="flex h-48 items-center justify-center rounded-xl bg-slate-100 text-sm text-slate-500">Chưa có hình ảnh</div>
                    @endif
                    <div>
                        <h2 class="font-bold">{{ $device->variant->product->name }}</h2>
                        <p class="text-sm text-slate-600">{{ $device->variant->sku }}</p>
                    </div>
                    <p class="text-sm">Mã bảo hành: <strong class="break-all">{{ $device->warranty_code ?: 'Chưa cấp mã' }}</strong></p>
                    @if ($device->status !== 'active')
                        <p class="text-sm font-semibold text-amber-700">
                            {{ $device->status === 'returned' ? 'Đã trả hàng — mã đã khóa' : 'Đã đổi máy — mã cũ đã khóa' }}
                        </p>
                    @elseif ($isCovered)
                        <p class="text-sm font-semibold text-emerald-700">Còn bảo hành {{ $daysRemaining }} ngày</p>
                    @else
                        <p class="text-sm text-slate-600">Đã hết hạn bảo hành</p>
                    @endif
                    <p class="text-sm text-slate-600">Hết hạn: {{ $device->warranty_expires_at->format('d/m/Y') }}</p>
                    <div class="mt-auto flex flex-wrap gap-2 pt-2">
                        <a class="button button-secondary" href="{{ route('warranty.form', ['identifier' => $device->warranty_code]) }}">Tra cứu</a>
                        @if ($isCovered)
                            <a class="button button-primary" href="{{ route('warranty-claims.create', ['device_id' => $device->id]) }}">Gửi bảo hành</a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-6">{{ $devices->links() }}</div>
    @endif
</div>
@endsection
