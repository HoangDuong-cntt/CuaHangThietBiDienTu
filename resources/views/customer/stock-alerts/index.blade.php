@extends('layouts.client')

@section('title', 'Sản phẩm chờ có hàng - D&D.')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8 space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="eyebrow">TÀI KHOẢN CỦA TÔI</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Thông báo có hàng lại</h1>
            <p class="mt-1 text-sm text-slate-500">
                Theo dõi các phiên bản sản phẩm mới bạn đang chờ nhập kho. Hệ thống sẽ gửi email và chuông thông báo ngay khi có hàng.
            </p>
        </div>
        <a href="{{ route('shop.index') }}"
           class="inline-flex items-center gap-2 self-start rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:border-blue-300 hover:text-blue-600 transition">
            <i class="fa-solid fa-store"></i>
            <span>Khám phá sản phẩm</span>
        </a>
    </div>

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
            <i class="fa-solid fa-circle-check mr-1.5"></i>{{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800" role="alert">
            <i class="fa-solid fa-circle-exclamation mr-1.5"></i>{{ session('error') }}
        </div>
    @endif

    <div class="space-y-3">
        @forelse ($subscriptions as $subscription)
            @php
                $product = $subscription->product;
                $variant = $subscription->variant;
                $variantLabel = $variant !== null ? $backInStockService->formatVariantLabel($variant) : '';
                $thumbUrl = $product?->images->first()?->image_url ?? '/images/placeholder.svg';
                $currentPrice = $variant !== null
                    ? (float) ($variant->sale_price ?? $variant->price)
                    : (float) ($product?->sale_price ?? $product?->base_price ?? 0);
                $inStockNow = $variant !== null && (int) $variant->stock_quantity > 0;
                $statusClasses = match ($subscription->status) {
                    \App\Models\BackInStockSubscription::STATUS_PENDING => 'bg-amber-50 text-amber-800 border-amber-200',
                    \App\Models\BackInStockSubscription::STATUS_NOTIFIED => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    default => 'bg-slate-100 text-slate-600 border-slate-200',
                };
            @endphp
            <article class="rounded-2xl border border-slate-200/90 bg-white p-4 sm:p-5 shadow-2xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div class="flex items-start gap-4 min-w-0">
                    <div class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border border-slate-100 bg-slate-100">
                        <img src="{{ $thumbUrl }}" alt="{{ $product?->name ?? 'Sản phẩm' }}" class="h-full w-full object-cover" onerror="this.src='/images/placeholder.svg'">
                    </div>
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $statusClasses }}">
                                {{ $subscription->statusLabel() }}
                            </span>
                            @if ($inStockNow)
                                <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-bold text-blue-700">
                                    <i class="fa-solid fa-bolt text-[10px]"></i> Đang có hàng ({{ $variant->stock_quantity }})
                                </span>
                            @endif
                        </div>

                        <h2 class="text-sm font-extrabold text-slate-900">
                            @if ($product)
                                <a href="{{ route('products.show', array_filter(['slug' => $product->slug, 'variant' => $variant?->id])) }}" class="hover:text-blue-600 transition">
                                    {{ $product->name }}
                                </a>
                            @else
                                Sản phẩm không còn tồn tại
                            @endif
                        </h2>

                        @if ($variantLabel !== '')
                            <p class="text-xs text-slate-600">
                                Phiên bản: <strong class="text-slate-800">{{ $variantLabel }}</strong>
                                @if ($variant?->sku)
                                    <span class="text-slate-400">· SKU: {{ $variant->sku }}</span>
                                @endif
                            </p>
                        @endif

                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                            @if ($currentPrice > 0)
                                <span class="font-bold text-slate-800 tabular-nums">{{ number_format($currentPrice, 0, ',', '.') }} ₫</span>
                            @endif
                            <span>Email: {{ $subscription->email }}</span>
                            <span>Đăng ký: {{ $subscription->created_at?->format('d/m/Y H:i') }}</span>
                            @if ($subscription->notified_at)
                                <span class="text-emerald-700">Đã báo lúc: {{ $subscription->notified_at->format('d/m/Y H:i') }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0 self-end sm:self-center">
                    @if ($product)
                        <a href="{{ route('products.show', array_filter(['slug' => $product->slug, 'variant' => $variant?->id])) }}"
                           class="inline-flex items-center gap-1.5 rounded-full {{ $inStockNow ? 'bg-blue-600 text-white hover:bg-blue-700' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }} px-4 py-2 text-xs font-bold transition">
                            <span>{{ $inStockNow ? 'Mua ngay' : 'Xem sản phẩm' }}</span>
                        </a>
                    @endif

                    @if ($subscription->status === \App\Models\BackInStockSubscription::STATUS_PENDING)
                        <form action="{{ route('my-stock-alerts.destroy', $subscription) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-rose-50 px-4 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                <i class="fa-solid fa-bell-slash text-[11px]"></i>
                                <span>Hủy theo dõi</span>
                            </button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <section class="rounded-3xl border border-slate-200/80 bg-white p-10 text-center space-y-3">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    <i class="fa-regular fa-bell-slash text-xl"></i>
                </div>
                <h2 class="text-base font-bold text-slate-900">Bạn chưa đăng ký nhận thông báo sản phẩm nào</h2>
                <p class="text-sm text-slate-500">
                    Khi phiên bản sản phẩm bạn muốn mua tạm hết hàng, hãy bấm <strong>"Đăng ký nhận thông báo khi có hàng"</strong> để được báo ngay khi nhập kho.
                </p>
                <div class="pt-1">
                    <a href="{{ route('shop.index') }}"
                       class="inline-flex items-center gap-2 rounded-full bg-blue-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-700 transition">
                        <span>Xem cửa hàng</span>
                    </a>
                </div>
            </section>
        @endforelse
    </div>

    @if ($subscriptions->hasPages())
        <div class="pt-2">{{ $subscriptions->links() }}</div>
    @endif
</div>
@endsection
