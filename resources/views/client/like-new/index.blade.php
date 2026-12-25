@extends('layouts.client')

@section('title', 'Điện thoại cũ Like New (Kiểm định theo IMEI) - D&D.')

@section('content')
<div class="bg-slate-50/70 border-b border-slate-200/80">
    <!-- Hero Banner -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 lg:py-10">
        <div class="rounded-3xl bg-gradient-to-br from-slate-900 via-slate-900 to-blue-950 text-white p-6 sm:p-8 lg:p-10 shadow-xl overflow-hidden relative">
            <div class="absolute -right-24 -top-24 w-72 h-72 rounded-full bg-blue-500/20 blur-3xl pointer-events-none"></div>
            <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <div class="lg:col-span-8 space-y-3">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-bold uppercase tracking-wider text-blue-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        <span>D&amp;D Certified Pre-Owned · Minh bạch từng mã IMEI</span>
                    </div>
                    <h1 class="text-2xl sm:text-4xl font-black tracking-tight leading-tight">
                        Điện thoại Like New <span class="text-blue-400">Chọn Đúng Từng Chiếc IMEI</span>
                    </h1>
                    <p class="text-sm text-slate-300 max-w-2xl leading-relaxed">
                        Xem ảnh chụp thực tế của chính chiếc máy bạn sẽ mua, công khai % pin, số lần sạc, mã vùng xuất xứ và phiếu kiểm định QC 8 hạng mục. Bảo hành điện tử kích hoạt tự động theo IMEI.
                    </p>
                </div>

                <div class="lg:col-span-4 grid grid-cols-2 gap-2.5 text-xs">
                    <div class="p-3 rounded-2xl bg-white/10 border border-white/10">
                        <p class="font-extrabold text-white"><i class="fa-solid fa-clipboard-check text-emerald-400 mr-1.5"></i>Test QC 8 bước</p>
                        <p class="text-[11px] text-slate-300 mt-0.5">Face ID, màn hình, zin áp suất</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-white/10 border border-white/10">
                        <p class="font-extrabold text-white"><i class="fa-solid fa-camera text-blue-300 mr-1.5"></i>Ảnh chụp thật</p>
                        <p class="text-[11px] text-slate-300 mt-0.5">Chụp riêng từng số IMEI</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-white/10 border border-white/10">
                        <p class="font-extrabold text-white"><i class="fa-solid fa-lock text-amber-300 mr-1.5"></i>Giữ máy 15 phút</p>
                        <p class="text-[11px] text-slate-300 mt-0.5">Khóa IMEI chống trùng đơn</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-white/10 border border-white/10">
                        <p class="font-extrabold text-white"><i class="fa-solid fa-arrows-rotate text-cyan-300 mr-1.5"></i>Thu cũ đổi mới</p>
                        <p class="text-[11px] text-slate-300 mt-0.5">Trợ giá lên đời siêu nhanh</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Model Summary Strip -->
        @if($modelSummaries->isNotEmpty())
            <div class="mt-6">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Dòng máy đang có sẵn nhiều lựa chọn</h2>
                    <a href="{{ route('trade-in.index') }}" class="text-xs font-bold text-blue-600 hover:underline">
                        Muốn lên đời từ máy cũ? Định giá Thu cũ ngay &rarr;
                    </a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    @foreach($modelSummaries as $summary)
                        @php
                            $mProduct = $summary['product'];
                            $thumb = $mProduct?->images?->first()?->image_url ?? '/images/placeholder.svg';
                        @endphp
                        @if($mProduct)
                            <a href="{{ route('like-new.show', $mProduct->slug) }}"
                               class="group rounded-2xl bg-white border border-slate-200/90 hover:border-blue-400 p-3 transition-all shadow-2xs hover:shadow-md flex flex-col justify-between">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-11 h-11 rounded-xl bg-slate-50 border border-slate-100 overflow-hidden shrink-0">
                                        <img src="{{ $thumb }}" alt="{{ $mProduct->name }}" class="w-full h-full object-contain p-1" onerror="this.src='/images/placeholder.svg'">
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-900 group-hover:text-blue-600 line-clamp-2 leading-snug">{{ $mProduct->name }}</p>
                                    </div>
                                </div>
                                <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                                    <span class="font-extrabold text-blue-600 tabular-nums">Từ {{ number_format($summary['min_price'] / 1000000, 1) }}tr</span>
                                    <span class="px-1.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">{{ $summary['count'] }} máy</span>
                                </div>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>

<!-- Filter Bar & Units Catalog -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <form method="GET" action="{{ route('like-new.index') }}"
          class="rounded-2xl bg-white border border-slate-200 p-4 shadow-2xs space-y-3">
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">
            <div class="flex-1 min-w-0">
                <input type="text" name="q" value="{{ $filters['q'] }}"
                       placeholder="Tìm theo tên máy, màu sắc, dung lượng hoặc 4 số cuối IMEI..."
                       class="!min-h-[40px] !h-[40px] !py-2 !px-3.5 !rounded-xl !text-xs w-full border-slate-200 bg-slate-50 focus:bg-white">
            </div>

            <div class="w-full lg:w-44 shrink-0">
                <select name="grade" class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200 bg-white">
                    <option value="">Tất cả ngoại hình</option>
                    @foreach($grades as $gKey => $gLabel)
                        <option value="{{ $gKey }}" @selected($filters['grade'] === $gKey)>{{ $gLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full lg:w-36 shrink-0">
                <select name="min_battery" class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200 bg-white">
                    <option value="">Tất cả % pin</option>
                    <option value="95" @selected((int) $filters['min_battery'] === 95)>Pin từ 95%</option>
                    <option value="90" @selected((int) $filters['min_battery'] === 90)>Pin từ 90%</option>
                    <option value="85" @selected((int) $filters['min_battery'] === 85)>Pin từ 85%</option>
                    <option value="80" @selected((int) $filters['min_battery'] === 80)>Pin từ 80%</option>
                </select>
            </div>

            <div class="w-full lg:w-36 shrink-0">
                <select name="origin" class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200 bg-white">
                    <option value="">Mọi xuất xứ</option>
                    @foreach($origins as $origin)
                        <option value="{{ $origin }}" @selected($filters['origin'] === $origin)>Mã {{ $origin }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full lg:w-48 shrink-0">
                <select name="branch_id" class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200 bg-white">
                    <option value="">Tất cả chi nhánh</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" @selected((int) $filters['branch_id'] === $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
            <div class="flex flex-wrap items-center gap-2">
                <div class="w-40 shrink-0">
                    <select name="brand_id" class="!min-h-[36px] !h-[36px] !py-1 !px-3 !rounded-xl !text-xs w-full border-slate-200 bg-white">
                        <option value="">Tất cả hãng</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" @selected((int) $filters['brand_id'] === $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-44 shrink-0">
                    <select name="sort" class="!min-h-[36px] !h-[36px] !py-1 !px-3 !rounded-xl !text-xs w-full border-slate-200 bg-white">
                        <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Giá thấp đến cao</option>
                        <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Giá cao đến thấp</option>
                        <option value="battery_desc" @selected($filters['sort'] === 'battery_desc')>Pin cao nhất trước</option>
                        <option value="newest" @selected($filters['sort'] === 'newest')>Mới về kho nhất</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="text-xs text-slate-500 mr-1">Tìm thấy <strong class="text-slate-900">{{ $units->total() }}</strong> máy sẵn hàng</span>
                <button type="submit"
                        class="h-[36px] px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-colors cursor-pointer">
                    Áp dụng bộ lọc
                </button>
                @if(collect($filters)->except('sort')->filter()->isNotEmpty())
                    <a href="{{ route('like-new.index') }}"
                       class="h-[36px] px-3 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-semibold inline-flex items-center">
                        Xóa lọc
                    </a>
                @endif
            </div>
        </div>
    </form>

    <!-- Units Grid -->
    @if($units->isEmpty())
        <div class="rounded-3xl bg-white border border-slate-200 p-12 text-center space-y-3">
            <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-2xl mx-auto">
                <i class="fa-solid fa-mobile-screen"></i>
            </div>
            <h2 class="text-lg font-extrabold text-slate-900">Không tìm thấy chiếc máy Like New phù hợp</h2>
            <p class="text-sm text-slate-500 max-w-md mx-auto">
                Thử nới lỏng tiêu chí % pin, chi nhánh hoặc ngoại hình để xem thêm các máy đã kiểm định QC 8 hạng mục đang có sẵn.
            </p>
            <a href="{{ route('like-new.index') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold">
                Xem tất cả máy Like New
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            @foreach($units as $unit)
                @php
                    $discount = $unit->discountPercent();
                    $qc = $unit->latestQcReport;
                @endphp
                <article class="group rounded-2xl bg-white border border-slate-200/90 hover:border-blue-400 hover:shadow-lg transition-all overflow-hidden flex flex-col">
                    <a href="{{ route('like-new.show', ['slug' => $unit->product->slug, 'unit' => $unit->id]) }}"
                       class="relative aspect-[4/3] bg-slate-50 overflow-hidden block">
                        <img src="{{ $unit->primaryImageUrl() }}"
                             alt="{{ $unit->product->name }}"
                             class="w-full h-full object-contain p-4 group-hover:scale-105 transition-transform duration-300"
                             onerror="this.src='/images/placeholder.svg'">

                        <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                            <span class="px-2.5 py-1 rounded-full bg-slate-900/90 text-white text-[10px] font-extrabold tracking-wide">
                                {{ $unit->gradeLabel() }}
                            </span>
                            @if($discount)
                                <span class="px-2 py-1 rounded-full bg-rose-600 text-white text-[10px] font-extrabold">
                                    -{{ $discount }}%
                                </span>
                            @endif
                        </div>

                        <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between gap-2 text-[10px]">
                            <span class="px-2 py-0.5 rounded-full bg-white/95 border border-slate-200 text-slate-700 font-bold shadow-2xs">
                                <i class="fa-solid fa-battery-three-quarters text-emerald-600 mr-1"></i>Pin {{ $unit->battery_health_percent }}%
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-white/95 border border-slate-200 text-slate-700 font-mono font-bold shadow-2xs">
                                {{ $unit->origin_market }}
                            </span>
                        </div>
                    </a>

                    <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                                <span class="font-semibold text-blue-600">{{ $unit->product->brand?->name }}</span>
                                <span class="font-mono text-slate-400">IMEI {{ $unit->maskedImei() }}</span>
                            </div>

                            <h3 class="text-sm font-extrabold text-slate-900 leading-snug line-clamp-2 group-hover:text-blue-600 transition-colors">
                                <a href="{{ route('like-new.show', ['slug' => $unit->product->slug, 'unit' => $unit->id]) }}">
                                    {{ $unit->product->name }}
                                </a>
                            </h3>

                            <p class="text-xs text-slate-500">
                                {{ collect([$unit->variant?->color_name, $unit->variant?->ram, $unit->variant?->storage])->filter()->join(' · ') }}
                            </p>

                            <div class="flex flex-wrap items-center gap-1.5 pt-1 text-[11px]">
                                @if($qc)
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/80 font-semibold">
                                        <i class="fa-solid fa-check mr-0.5"></i>QC {{ $qc->passedCount() }}/8
                                    </span>
                                @endif
                                @if($unit->charge_cycles !== null)
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-medium">
                                        {{ $unit->charge_cycles }} lần sạc
                                    </span>
                                @endif
                                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-medium">
                                    BH {{ $unit->warranty_months }} tháng
                                </span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 space-y-2.5">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-lg font-black text-slate-900 tabular-nums">{{ number_format((float) $unit->selling_price, 0, ',', '.') }} ₫</span>
                                @if($unit->compare_at_price && (float) $unit->compare_at_price > (float) $unit->selling_price)
                                    <span class="text-xs text-slate-400 line-through tabular-nums">{{ number_format((float) $unit->compare_at_price, 0, ',', '.') }} ₫</span>
                                @endif
                            </div>

                            <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                                <span class="truncate"><i class="fa-solid fa-location-dot text-slate-400 mr-1"></i>{{ $unit->branch?->name ?? 'Chi nhánh chính' }}</span>
                                <a href="{{ route('like-new.show', ['slug' => $unit->product->slug, 'unit' => $unit->id]) }}"
                                   class="shrink-0 font-bold text-blue-600 hover:text-blue-700">
                                    Xem máy này &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if($units->hasPages())
            <div class="pt-4">
                {{ $units->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
