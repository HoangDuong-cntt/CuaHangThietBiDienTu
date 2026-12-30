@extends('layouts.client')

@section('title', 'Đặt trước sản phẩm sắp ra mắt (Pre-order) - D&D.')

@section('content')
@php
    $user = auth()->user();
    $openProducts = $products->filter(fn ($p) => $p->isPreorderOpen())->values();
    $priorityProducts = $products->filter(fn ($p) => $p->isInPreorderPriorityWindow())->values();
    $publicProducts = $products->filter(fn ($p) => $p->isPreorderPublicOpen())->values();
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    {{-- Hero Banner --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-indigo-950 to-blue-900 p-6 sm:p-10 text-white shadow-xl">
        <div class="relative z-10 grid gap-8 lg:grid-cols-12 items-center">
            <div class="lg:col-span-7 space-y-4">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/15 border border-white/20 px-3.5 py-1 text-xs font-extrabold uppercase tracking-wider text-blue-200">
                    <i class="fa-solid fa-rocket text-amber-300"></i>
                    Pre-order · Giữ suất ưu tiên 24 giờ
                </span>
                <h1 class="text-2xl sm:text-4xl font-black tracking-tight leading-tight">
                    Đặt trước siêu phẩm sắp ra mắt — Mua &amp; thanh toán sớm trước 1 ngày
                </h1>
                <p class="text-sm text-slate-200 leading-relaxed max-w-2xl">
                    Không cần đăng nhập vẫn đặt trước được! Chỉ cần để lại thông tin để nhận <strong>mã giữ suất ưu tiên</strong>.
                    Ngay khi sản phẩm nhập về chính thức, hệ thống sẽ gửi thông báo tức thì để bạn <strong>mua và xác nhận thanh toán trước 24 giờ</strong> so với khách chưa đặt trước.
                </p>
                <div class="flex flex-wrap gap-3 pt-1 text-xs font-semibold">
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-2 border border-white/15">
                        <i class="fa-solid fa-clock text-amber-300"></i> Ưu tiên mua trước 24 giờ
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-2 border border-white/15">
                        <i class="fa-solid fa-gift text-emerald-300"></i> Giữ trọn ưu đãi mở bán
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-2 border border-white/15">
                        <i class="fa-solid fa-envelope-open-text text-sky-300"></i> Báo hàng về tự động qua Email &amp; Web
                    </span>
                </div>
            </div>

            {{-- Khối tra cứu suất đặt trước cho khách vãng lai --}}
            <div class="lg:col-span-5">
                <div class="rounded-2xl bg-white text-slate-800 p-5 shadow-2xl space-y-4">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wider text-blue-600">Dành cho khách đã đặt trước</p>
                        <h2 class="text-base font-black text-slate-900 mt-0.5">Tra cứu &amp; Mở khóa suất ưu tiên</h2>
                        <p class="text-xs text-slate-500 mt-1">Nhập Mã đặt trước và SĐT đã đăng ký để xem trạng thái hoặc mua ngay trong 24h ưu tiên.</p>
                    </div>

                    <form action="{{ route('preorders.unlock') }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Mã đặt trước</label>
                            <input type="text"
                                   name="preorder_code"
                                   value="{{ old('preorder_code', $lookupCode) }}"
                                   placeholder="VD: PRE-261230-ABC123"
                                   required
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono uppercase focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại đăng ký</label>
                            <input type="text"
                                   name="customer_phone"
                                   value="{{ old('customer_phone', $lookupPhone) }}"
                                   placeholder="VD: 0901234567"
                                   required
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                        </div>
                        <button type="submit" class="w-full rounded-xl bg-blue-600 hover:bg-blue-700 py-2.5 text-xs font-extrabold !text-white transition cursor-pointer">
                            <i class="fa-solid fa-key mr-1.5"></i> Tra cứu / Mở khóa suất ưu tiên
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 space-y-1" role="alert">
            @foreach ($errors->all() as $error)
                <p><i class="fa-solid fa-circle-exclamation mr-1"></i>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- Danh sách suất đặt trước của khách đã đăng nhập --}}
    @if ($myPreorders->isNotEmpty())
        <section class="rounded-3xl border border-blue-200 bg-blue-50/40 p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Suất đặt trước của bạn</h2>
                    <p class="text-xs text-slate-500">Theo dõi các sản phẩm bạn đã giữ suất và mở nhanh trang xác nhận mua ưu tiên.</p>
                </div>
                <a href="{{ route('preorders.my') }}" class="text-xs font-bold text-blue-600 hover:underline">Xem tất cả &rarr;</a>
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($myPreorders->take(4) as $item)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 flex items-center justify-between gap-4">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-extrabold text-slate-900">{{ $item->preorder_code }}</span>
                                <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $item->statusBadgeClasses() }}">{{ $item->statusLabel() }}</span>
                            </div>
                            <p class="text-sm font-bold text-slate-800 truncate">{{ $item->product?->name }} ({{ $item->variantLabel() }}) × {{ $item->quantity }}</p>
                            @if ($item->isPriorityActive() && $item->priority_expires_at)
                                <p class="text-[11px] font-semibold text-emerald-700">
                                    Hạn ưu tiên: {{ $item->priority_expires_at->format('H:i d/m/Y') }}
                                </p>
                            @endif
                        </div>
                        <a href="{{ route('preorders.claim', $item->access_token) }}"
                           class="shrink-0 rounded-xl px-3.5 py-2 text-xs font-extrabold {{ $item->canConfirmPurchase() ? 'bg-emerald-600 hover:bg-emerald-700 !text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-800' }}">
                            {{ $item->canConfirmPurchase() ? 'Mua ưu tiên ngay' : 'Xem chi tiết' }}
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Khối 1: Sản phẩm đang mở Đặt trước --}}
    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-xl font-black text-slate-900">Đang nhận Đặt trước (Sắp về hàng)</h2>
                <p class="text-xs text-slate-500">Chọn sản phẩm bên dưới để đăng ký giữ suất ưu đãi và nhận quyền mua trước 24 giờ.</p>
            </div>
            <span class="rounded-full bg-indigo-50 border border-indigo-200 px-3 py-1 text-xs font-bold text-indigo-700">{{ $openProducts->count() }} sản phẩm</span>
        </div>

        @if ($openProducts->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                Hiện chưa có dòng sản phẩm mới nào đang mở nhận đặt trước. Quay lại sau hoặc khám phá các sản phẩm đang mở bán tại <a href="{{ route('shop.index') }}" class="font-bold text-blue-600 hover:underline">Cửa hàng</a>.
            </div>
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($openProducts as $product)
                    @php
                        $thumb = $product->images->first()?->image_url ?? '/images/placeholder.svg';
                        $reservedQty = $product->preorderReservedQuantity();
                        $remainingSlots = $product->preorderRemainingSlots();
                        $isFull = $product->isPreorderFull();
                        $price = (float) ($product->sale_price ?? $product->base_price);
                    @endphp
                    <article class="rounded-3xl border border-slate-200 bg-white overflow-hidden shadow-xs hover:shadow-lg transition-all flex flex-col">
                        <div class="relative bg-slate-50 p-5 flex items-center justify-center h-56">
                            <img src="{{ $thumb }}" alt="{{ $product->name }}" class="max-h-44 object-contain">
                            <span class="absolute top-3 left-3 rounded-full bg-indigo-600 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-white shadow-xs">
                                <i class="fa-solid fa-clock mr-1"></i> Đặt trước
                            </span>
                            @if ($remainingSlots !== null)
                                <span class="absolute top-3 right-3 rounded-full bg-white/95 border border-slate-200 px-2.5 py-1 text-[10px] font-extrabold {{ $isFull ? 'text-rose-600' : 'text-slate-700' }}">
                                    {{ $isFull ? 'Hết suất' : "Còn {$remainingSlots}/{$product->preorder_limit} suất" }}
                                </span>
                            @endif
                        </div>

                        <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                            <div class="space-y-2.5">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-blue-600">{{ $product->brand?->name ?? 'Chính hãng' }}</p>
                                <a href="{{ route('products.show', $product->slug) }}" class="block text-base font-extrabold text-slate-900 hover:text-blue-600 line-clamp-2">
                                    {{ $product->name }}
                                </a>
                                <p class="text-xl font-black text-slate-900 tabular-nums">
                                    {{ number_format($price, 0, ',', '.') }} ₫
                                    <span class="text-[11px] font-medium text-slate-500">giá dự kiến</span>
                                </p>

                                @if ($product->preorder_release_at)
                                    <div class="rounded-xl border border-indigo-100 bg-indigo-50/70 px-3 py-2 text-xs">
                                        <p class="text-[11px] font-semibold text-indigo-700">Mở bán dự kiến: {{ $product->preorder_release_at->format('H:i d/m/Y') }}</p>
                                        <p class="font-mono font-extrabold text-indigo-950 mt-0.5" data-countdown-target="{{ $product->preorder_release_at->toIso8601String() }}">
                                            Đang tính đếm ngược...
                                        </p>
                                    </div>
                                @endif

                                @if ($product->preorder_perk_text)
                                    <p class="text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2">
                                        <i class="fa-solid fa-gift mr-1"></i>{{ $product->preorder_perk_text }}
                                    </p>
                                @endif

                                <p class="text-[11px] text-slate-500">
                                    Đã có <strong class="text-slate-800">{{ $reservedQty }}</strong> máy được giữ suất · Ưu tiên mua sớm <strong>{{ $product->preorderPriorityHours() }} giờ</strong>.
                                </p>
                            </div>

                            <div class="flex items-center gap-2 pt-2">
                                <a href="{{ route('products.show', $product->slug) }}#preorder-box"
                                   class="flex-1 text-center rounded-xl py-2.5 px-3 text-xs font-extrabold transition {{ $isFull ? 'bg-slate-200 text-slate-500 pointer-events-none' : 'bg-indigo-600 hover:bg-indigo-700 !text-white' }}">
                                    {{ $isFull ? 'Đã hết suất đặt trước' : 'Đặt trước ngay' }}
                                </a>
                                <a href="{{ route('products.show', $product->slug) }}"
                                   class="rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                    Chi tiết
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Khối 2: Sản phẩm hàng đã về — Đang mở bán ưu tiên 24 giờ --}}
    @if ($priorityProducts->isNotEmpty())
        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-xl font-black text-slate-900">Hàng đã về · Đang mở bán ưu tiên 24 giờ</h2>
                    <p class="text-xs text-slate-500">Chỉ khách đã đặt trước mới được xác nhận mua &amp; thanh toán trong khung giờ này. Khách chưa đặt trước chờ hết đếm ngược để mua đại trà.</p>
                </div>
                <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-bold text-emerald-700">{{ $priorityProducts->count() }} sản phẩm</span>
            </div>

            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($priorityProducts as $product)
                    @php
                        $thumb = $product->images->first()?->image_url ?? '/images/placeholder.svg';
                        $price = (float) ($product->sale_price ?? $product->base_price);
                    @endphp
                    <article class="rounded-3xl border-2 border-emerald-200 bg-white overflow-hidden shadow-xs flex flex-col">
                        <div class="relative bg-emerald-50/40 p-5 flex items-center justify-center h-52">
                            <img src="{{ $thumb }}" alt="{{ $product->name }}" class="max-h-40 object-contain">
                            <span class="absolute top-3 left-3 rounded-full bg-emerald-600 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-white">
                                <i class="fa-solid fa-bolt mr-1"></i> Ưu tiên 24h
                            </span>
                        </div>
                        <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                            <div class="space-y-2">
                                <a href="{{ route('products.show', $product->slug) }}" class="block text-base font-extrabold text-slate-900 hover:text-blue-600">
                                    {{ $product->name }}
                                </a>
                                <p class="text-xl font-black text-slate-900 tabular-nums">{{ number_format($price, 0, ',', '.') }} ₫</p>
                                @if ($product->preorder_public_sale_at)
                                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs">
                                        <p class="text-[11px] font-semibold text-amber-800">Mở bán đại trà sau:</p>
                                        <p class="font-mono font-extrabold text-amber-950 mt-0.5" data-countdown-target="{{ $product->preorder_public_sale_at->toIso8601String() }}">
                                            Đang tính đếm ngược...
                                        </p>
                                    </div>
                                @endif
                            </div>
                            <a href="{{ route('products.show', $product->slug) }}"
                               class="w-full text-center rounded-xl bg-emerald-600 hover:bg-emerald-700 py-2.5 px-3 text-xs font-extrabold !text-white transition">
                                Xem &amp; Mua ưu tiên
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Khối 3: Vừa mở bán đại trà --}}
    @if ($publicProducts->isNotEmpty())
        <section class="space-y-4">
            <h2 class="text-lg font-extrabold text-slate-900">Đã hoàn tất Pre-order · Đang mở bán chính thức</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($publicProducts->take(8) as $product)
                    @php $thumb = $product->images->first()?->image_url ?? '/images/placeholder.svg'; @endphp
                    <a href="{{ route('products.show', $product->slug) }}" class="rounded-2xl border border-slate-200 bg-white p-4 hover:border-blue-300 transition flex items-center gap-3">
                        <img src="{{ $thumb }}" alt="{{ $product->name }}" class="w-16 h-16 object-contain shrink-0">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 line-clamp-2">{{ $product->name }}</p>
                            <p class="text-sm font-black text-blue-600 mt-1 tabular-nums">{{ number_format((float) ($product->sale_price ?? $product->base_price), 0, ',', '.') }} ₫</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function initPreorderCountdowns() {
        const nodes = document.querySelectorAll('[data-countdown-target]');
        if (!nodes.length) return;

        function render() {
            const now = Date.now();
            nodes.forEach((el) => {
                const targetMs = Date.parse(el.dataset.countdownTarget || '');
                if (Number.isNaN(targetMs)) return;
                const diff = Math.max(0, Math.floor((targetMs - now) / 1000));
                if (diff <= 0) {
                    el.textContent = 'Đã đến giờ mở bán!';
                    return;
                }
                const days = Math.floor(diff / 86400);
                const hours = Math.floor((diff % 86400) / 3600);
                const mins = Math.floor((diff % 3600) / 60);
                const secs = diff % 60;
                const pad = (n) => String(n).padStart(2, '0');
                el.textContent = days > 0
                    ? `${days} ngày ${pad(hours)}:${pad(mins)}:${pad(secs)}`
                    : `${pad(hours)} giờ ${pad(mins)} phút ${pad(secs)} giây`;
            });
        }

        render();
        setInterval(render, 1000);
    })();
</script>
@endpush
