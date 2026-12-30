@extends('layouts.client')

@section('title', 'Suất Đặt trước của tôi - D&D.')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-extrabold uppercase tracking-wider text-indigo-600">PRE-ORDER</p>
            <h1 class="text-2xl font-black text-slate-900 mt-0.5">Suất Đặt trước của tôi</h1>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('preorders.index') }}" class="rounded-xl bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-xs font-extrabold !text-white">
                Khám phá sản phẩm đặt trước
            </a>
        </div>
    </div>

    @if ($preorders->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center space-y-3">
            <p class="text-sm font-bold text-slate-700">Bạn chưa có suất đặt trước nào.</p>
            <p class="text-xs text-slate-500">Đăng ký đặt trước sản phẩm mới để được giữ suất ưu đãi và mua sớm trước 24 giờ.</p>
            <a href="{{ route('preorders.index') }}" class="inline-flex rounded-xl bg-blue-600 px-4 py-2 text-xs font-extrabold !text-white">
                Xem sản phẩm sắp ra mắt
            </a>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($preorders as $preorder)
                @php $thumb = $preorder->product?->images->first()?->image_url ?? '/images/placeholder.svg'; @endphp
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-4 min-w-0">
                        <img src="{{ $thumb }}" alt="{{ $preorder->product?->name }}" class="w-16 h-16 rounded-xl border border-slate-100 bg-slate-50 object-contain p-1.5 shrink-0">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-extrabold text-slate-900">{{ $preorder->preorder_code }}</span>
                                <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $preorder->statusBadgeClasses() }}">
                                    {{ $preorder->statusLabel() }}
                                </span>
                            </div>
                            <p class="text-sm font-extrabold text-slate-900 truncate">{{ $preorder->product?->name }}</p>
                            <p class="text-xs text-slate-600">{{ $preorder->variantLabel() }} × {{ $preorder->quantity }} · Đăng ký lúc {{ $preorder->created_at?->format('H:i d/m/Y') }}</p>
                            @if ($preorder->priority_expires_at && $preorder->isPriorityActive())
                                <p class="text-xs font-bold text-emerald-700">
                                    Hàng đã về! Xác nhận mua ưu tiên trước {{ $preorder->priority_expires_at->format('H:i d/m/Y') }}
                                </p>
                            @endif
                            @if ($preorder->convertedOrder)
                                <p class="text-xs font-semibold text-blue-700">
                                    Đã tạo đơn hàng: <span class="font-mono">{{ $preorder->convertedOrder->order_code }}</span>
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('preorders.claim', $preorder->access_token) }}"
                           class="rounded-xl px-4 py-2 text-xs font-extrabold transition {{ $preorder->canConfirmPurchase() ? 'bg-emerald-600 hover:bg-emerald-700 !text-white' : 'border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-800' }}">
                            {{ $preorder->canConfirmPurchase() ? 'Mua & Thanh toán ưu tiên' : 'Xem chi tiết' }}
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4">{{ $preorders->links() }}</div>
    @endif
</div>
@endsection
