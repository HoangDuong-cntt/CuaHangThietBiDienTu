@extends('layouts.client')

@section('title', 'Hủy đăng ký nhận thông báo có hàng - D&D.')

@section('content')
<div class="mx-auto max-w-2xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="rounded-3xl border border-slate-200/90 bg-white p-8 text-center shadow-xs space-y-5">
        @if ($cancelled)
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                <i class="fa-solid fa-bell-slash text-2xl"></i>
            </div>
            <div class="space-y-2">
                <h1 class="text-2xl font-black text-slate-900">Đã hủy nhận thông báo có hàng</h1>
                <p class="text-sm text-slate-600">
                    Chúng tôi sẽ không gửi email thông báo có hàng lại cho phiên bản này nữa.
                </p>
            </div>
        @elseif ($subscription !== null && $subscription->status === \App\Models\BackInStockSubscription::STATUS_NOTIFIED)
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                <i class="fa-solid fa-circle-check text-2xl"></i>
            </div>
            <div class="space-y-2">
                <h1 class="text-2xl font-black text-slate-900">Thông báo này đã được gửi trước đó</h1>
                <p class="text-sm text-slate-600">
                    Lượt đăng ký này đã hoàn tất gửi thông báo nên bạn sẽ không nhận thêm email nào khác cho yêu cầu này.
                </p>
            </div>
        @elseif ($subscription !== null && $subscription->status === \App\Models\BackInStockSubscription::STATUS_CANCELLED)
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-600">
                <i class="fa-solid fa-bell-slash text-2xl"></i>
            </div>
            <div class="space-y-2">
                <h1 class="text-2xl font-black text-slate-900">Đăng ký này đã được hủy trước đó</h1>
                <p class="text-sm text-slate-600">
                    Bạn đã hủy theo dõi thông báo cho phiên bản sản phẩm này.
                </p>
            </div>
        @else
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                <i class="fa-solid fa-circle-exclamation text-2xl"></i>
            </div>
            <div class="space-y-2">
                <h1 class="text-2xl font-black text-slate-900">Liên kết hủy đăng ký không hợp lệ</h1>
                <p class="text-sm text-slate-600">
                    Không tìm thấy lượt đăng ký tương ứng với liên kết này hoặc yêu cầu đã hết hiệu lực.
                </p>
            </div>
        @endif

        @if ($subscription?->product)
            <div class="rounded-2xl border border-slate-200/80 bg-slate-50 px-5 py-4 text-left text-xs space-y-1">
                <p class="font-bold text-slate-900 text-sm">{{ $subscription->product->name }}</p>
                @if ($variantLabel !== '')
                    <p class="text-slate-600">Phiên bản: <strong class="text-slate-800">{{ $variantLabel }}</strong></p>
                @endif
                <p class="text-slate-500">Email: {{ $subscription->email }}</p>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            @if ($subscription?->product)
                <a href="{{ route('products.show', array_filter(['slug' => $subscription->product->slug, 'variant' => $subscription->product_variant_id])) }}"
                   class="inline-flex items-center gap-2 rounded-full bg-blue-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-700 transition">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    <span>Xem lại sản phẩm</span>
                </a>
            @endif
            <a href="{{ route('shop.index') }}"
               class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-5 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                <span>Tiếp tục mua sắm</span>
            </a>
        </div>
    </div>
</div>
@endsection
