@extends('layouts.client')

@section('title', 'Cửa Hàng Thiết Bị Công Nghệ - D&D.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

    <!-- BREADCRUMB & HEADER BANNER (CHUẨN DESIGN SYSTEM D&D.) -->
    <div class="mb-8">
        <nav class="flex items-center gap-2 text-xs text-slate-500 mb-4">
            <a href="{{ route('home') }}" class="hover:text-blue-600 transition-colors">Trang chủ</a>
            <i class="fa-solid fa-chevron-right text-[10px] text-slate-400"></i>
            <span class="text-slate-800 font-medium">Cửa hàng</span>
            @if(request('category'))
                <i class="fa-solid fa-chevron-right text-[10px] text-slate-400"></i>
                <span class="text-blue-600 font-semibold">{{ request('category') }}</span>
            @endif
        </nav>

        @if(isset($categoryShopBanners) && $categoryShopBanners->isNotEmpty())
            <div class="grid grid-cols-1 {{ $categoryShopBanners->count() > 1 ? 'md:grid-cols-2' : '' }} gap-4 mb-2">
                @foreach($categoryShopBanners as $catBanner)
                    @php
                        $catShopHref = ! empty($catBanner->link_url) ? route('banners.go', $catBanner) : null;
                        $catShopTag = $catShopHref ? 'a' : 'div';
                    @endphp
                    <{{ $catShopTag }} @if($catShopHref) href="{{ $catShopHref }}" @if($catBanner->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif @endif
                       data-banner-impression="{{ $catBanner->id }}"
                       class="group relative rounded-2xl overflow-hidden border border-slate-200/80 bg-slate-900 shadow-sm aspect-[21/7] block">
                        <picture class="block w-full h-full">
                            @if(! empty($catBanner->mobile_image_url))
                                <source media="(max-width: 639px)" srcset="{{ $catBanner->mobile_image_url }}">
                            @endif
                            <img src="{{ $catBanner->image_url }}"
                                 alt="{{ $catBanner->alt_text ?: $catBanner->title }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                 onerror="this.src='/images/placeholder.svg'">
                        </picture>
                        @if($catBanner->show_overlay)
                            <div class="absolute inset-0 bg-gradient-to-r from-slate-950/90 via-slate-900/55 to-transparent"></div>
                            <div class="absolute inset-0 p-6 sm:p-8 flex flex-col justify-center max-w-xl space-y-2">
                                @if(! empty($catBanner->badge_text))
                                    <span class="px-2.5 py-0.5 rounded-full bg-blue-600 text-white text-[10px] font-bold uppercase tracking-wider w-fit">
                                        {{ $catBanner->badge_text }}
                                    </span>
                                @endif
                                <h1 class="text-xl sm:text-2xl font-black text-white leading-snug">{{ $catBanner->title }}</h1>
                                @if(! empty($catBanner->subtitle))
                                    <p class="text-xs sm:text-sm text-slate-200 line-clamp-2">{{ $catBanner->subtitle }}</p>
                                @endif
                            </div>
                        @endif
                    </{{ $catShopTag }}>
                @endforeach
            </div>
        @else
            <div class="bg-[#F5F7FA] rounded-2xl p-8 sm:p-10 border border-slate-200/60 relative overflow-hidden shadow-2xs">
                <div class="relative z-10 max-w-2xl space-y-2">
                    <span class="text-blue-600 font-bold text-[11px] uppercase tracking-wider block">
                        CÔNG NGHỆ TINH GỌN &bull; TRẢI NGHIỆM TRỌN VẸN
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                        Hệ Thống Thiết Bị Thông Minh D&D.
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 leading-relaxed font-normal">
                        Khám phá thiết bị công nghệ chính hãng từ Apple, Asus, Dell, MSI, Lenovo, Samsung, Xiaomi. Sử dụng bộ lọc thông số sâu và trợ lý AI để chọn máy ưng ý nhất!
                    </p>
                </div>
            </div>
        @endif
    </div>

    <!-- MAIN SHOP LAYOUT: SIDEBAR + PRODUCT GRID -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">

        <!-- ==================== SIDEBAR FILTER ==================== -->
        <aside class="lg:col-span-1 space-y-6">
            <form id="filter-form" action="{{ route('shop.index') }}" method="GET">
                @if(request('q'))
                    <input type="hidden" name="q" value="{{ request('q') }}">
                @endif
                @if(request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                @if(request('sort'))
                    <input type="hidden" name="sort" id="form-sort-input" value="{{ request('sort') }}">
                @endif

                <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-6">
                    <!-- Filter Header -->
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-sliders text-blue-600 text-sm"></i>
                            <h3 class="font-bold text-sm text-slate-900">Bộ Lọc Nâng Cao</h3>
                        </div>
                        <a href="{{ route('shop.index') }}" class="text-xs font-semibold text-slate-500 hover:text-red-600 transition-colors">
                            Xóa tất cả
                        </a>
                    </div>

                    <!-- 1. Danh Mục Sản Phẩm -->
                    <div>
                        <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-3 flex items-center gap-1.5">
                            <i class="fa-solid fa-layer-group text-blue-500 text-[10px]"></i>
                            <span>Danh Mục</span>
                        </h4>
                        <div class="space-y-1 text-xs">
                            <a href="{{ route('shop.index', array_merge(request()->except('category', 'page'))) }}"
                               class="flex items-center justify-between py-2 px-3 rounded-xl transition-all {{ !request('category') ? 'bg-blue-50 text-blue-700 font-bold ring-1 ring-blue-200/80' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                <span>Tất cả danh mục</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] tabular-nums font-semibold {{ !request('category') ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-500' }}">{{ $totalProductsCount ?? \App\Models\Product::where('is_active', true)->count() }}</span>
                            </a>
                            @foreach($categories as $cat)
                            @php
                                $activeCategorySlug = (string) request('category', '');
                                $isParentSelected = $activeCategorySlug === $cat->slug;
                                $isChildSelected = $cat->children->contains('slug', $activeCategorySlug);
                                $isCategoryExpanded = $isParentSelected || $isChildSelected;
                            @endphp
                            <div class="space-y-1">
                                <a href="{{ route('shop.index', array_merge(request()->except('page'), ['category' => $cat->slug])) }}"
                                   class="flex items-center justify-between py-2 px-3 rounded-xl transition-all {{ $isCategoryExpanded ? 'bg-blue-50 text-blue-700 font-bold ring-1 ring-blue-200/80' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                    <span class="truncate pr-2">{{ $cat->name }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] tabular-nums font-semibold shrink-0 {{ $isCategoryExpanded ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-500' }}">{{ $cat->products_count }}</span>
                                </a>
                                @if ($isCategoryExpanded && $cat->children->isNotEmpty())
                                    <div class="ml-3 pl-2.5 border-l-2 border-blue-100 space-y-1 py-0.5">
                                        @foreach ($cat->children as $child)
                                            @php
                                                $isCurrentChild = $activeCategorySlug === $child->slug;
                                            @endphp
                                            <a href="{{ route('shop.index', array_merge(request()->except('page'), ['category' => $child->slug])) }}"
                                               class="flex items-center justify-between py-1.5 px-2.5 rounded-lg transition-all {{ $isCurrentChild ? 'bg-blue-600 text-white font-semibold shadow-2xs' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                                                <span class="truncate pr-2">{{ $child->name }}</span>
                                                <span class="text-[10px] tabular-nums shrink-0 {{ $isCurrentChild ? 'text-blue-100 font-semibold' : 'text-slate-400' }}">{{ $child->products_count }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- 2. Thương Hiệu (Brands - Modern 2-Column Selectable Chips) -->
                    <div class="pt-5 border-t border-slate-100">
                        <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-3 flex items-center gap-1.5">
                            <i class="fa-solid fa-award text-blue-500 text-[10px]"></i>
                            <span>Thương Hiệu</span>
                        </h4>
                        @php
                            $selectedBrands = (array) (request('brands') ? (is_array(request('brands')) ? request('brands') : explode(',', request('brands'))) : []);
                        @endphp
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            @foreach($brands as $brand)
                                @php
                                    $isBrandSelected = in_array($brand->id, $selectedBrands);
                                @endphp
                                <label class="relative flex items-center justify-between gap-1.5 px-2.5 py-2 rounded-xl border cursor-pointer select-none transition-all {{ $isBrandSelected ? 'bg-blue-600 border-blue-600 text-white shadow-xs font-bold' : 'bg-slate-50/80 border-slate-200/80 text-slate-700 hover:bg-blue-50/70 hover:border-blue-300 hover:text-blue-700 font-medium' }}">
                                    <input
                                        type="checkbox"
                                        name="brands[]"
                                        value="{{ $brand->id }}"
                                        {{ $isBrandSelected ? 'checked' : '' }}
                                        onchange="document.getElementById('filter-form').submit()"
                                        class="sr-only"
                                    >
                                    <span class="truncate">{{ $brand->name }}</span>
                                    <span class="text-[10px] tabular-nums shrink-0 {{ $isBrandSelected ? 'text-blue-100 font-semibold' : 'text-slate-400' }}">{{ $brand->products_count }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- 3. Khoảng Giá (Price Filter + Hi-Tech Dual Range Slider) -->
                    @php
                        $toMillions = static function (mixed $raw): ?float {
                            if ($raw === null || $raw === '' || ! is_numeric($raw)) {
                                return null;
                            }
                            $value = (float) $raw;
                            $millions = $value >= 1000 ? $value / 1000000 : $value;

                            return round(max(0.0, $millions), 1);
                        };
                        $formatMillions = static fn (float $value): string => fmod($value, 1.0) === 0.0
                            ? (string) (int) $value
                            : rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
                        $formatVndFromMillions = static fn (float $millions): string => number_format((int) round($millions * 1000000), 0, ',', '.').' đ';

                        $catalogMaxMillions = max(10, (int) ceil(($priceBounds['max'] ?? 100000000) / 1000000));
                        $parsedMinMillions = $toMillions(request('min_price'));
                        $parsedMaxMillions = $toMillions(request('max_price'));

                        $sliderMin = 0;
                        $sliderMax = max($catalogMaxMillions, (int) ceil($parsedMinMillions ?? 0), (int) ceil($parsedMaxMillions ?? 0));

                        $sliderMinValue = $parsedMinMillions !== null ? min(max((float) $sliderMin, $parsedMinMillions), (float) $sliderMax) : (float) $sliderMin;
                        $sliderMaxValue = $parsedMaxMillions !== null ? max($sliderMinValue, min($parsedMaxMillions, (float) $sliderMax)) : (float) $sliderMax;

                        $sliderSpan = max(1.0, (float) ($sliderMax - $sliderMin));
                        $fillLeftPct = (($sliderMinValue - $sliderMin) / $sliderSpan) * 100;
                        $fillWidthPct = (($sliderMaxValue - $sliderMinValue) / $sliderSpan) * 100;
                        $hasCustomPriceFilter = request()->filled('min_price') || request()->filled('max_price');
                        $scaleMarks = [
                            $sliderMin,
                            round($sliderMax * 0.25, 1),
                            round($sliderMax * 0.5, 1),
                            round($sliderMax * 0.75, 1),
                            $sliderMax,
                        ];
                    @endphp
                    <div class="pt-4 border-t border-slate-100">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                                <i class="fa-solid fa-gauge-high text-blue-500"></i>
                                <span>Khoảng Giá</span>
                            </h4>
                            @if($hasCustomPriceFilter)
                                <a href="{{ route('shop.index', request()->except('page', 'min_price', 'max_price')) }}" class="text-[10px] font-bold text-blue-600 hover:text-rose-500 transition-colors">
                                    Đặt lại giá
                                </a>
                            @else
                                <span class="text-[10px] font-semibold text-slate-400 bg-slate-100 px-2 py-0.5 rounded-full">Triệu VNĐ</span>
                            @endif
                        </div>

                        <!-- Light Studio Tech Telemetry Slider Panel -->
                        <div
                            id="price-slider-root"
                            data-bound-min="{{ $sliderMin }}"
                            data-bound-max="{{ $sliderMax }}"
                            class="relative overflow-hidden rounded-2xl bg-[#F8FAFC] p-3.5 border border-slate-200/80 shadow-2xs mb-3"
                        >
                            <!-- Subtle D&D ambient blue glow -->
                            <div class="pointer-events-none absolute -top-10 -right-10 w-24 h-24 rounded-full bg-blue-100/70 blur-2xl"></div>

                            <!-- Micro Status Bar -->
                            <div class="relative z-10 flex items-center justify-between mb-2.5">
                                <div class="flex items-center gap-1.5">
                                    <span id="price-range-dot" class="w-1.5 h-1.5 rounded-full {{ $hasCustomPriceFilter ? 'bg-blue-600 animate-pulse' : 'bg-emerald-500' }}"></span>
                                    <span class="text-[9px] font-bold uppercase tracking-[0.12em] text-slate-400">Ngân sách chọn</span>
                                </div>
                                <span id="price-range-status" class="text-[9px] font-bold px-2 py-0.5 rounded-full {{ $hasCustomPriceFilter ? 'bg-blue-50 text-blue-700 border border-blue-200/80' : 'bg-white text-slate-500 border border-slate-200' }}">
                                    {{ $hasCustomPriceFilter ? 'Tùy chỉnh' : 'Toàn dải' }}
                                </span>
                            </div>

                            <!-- Studio Readout Cards -->
                            <div class="relative z-10 grid grid-cols-[1fr_auto_1fr] items-center gap-1.5 mb-3">
                                <div id="price-card-min" class="price-telemetry-card rounded-xl bg-white border border-slate-200/80 px-2.5 py-2 shadow-2xs min-w-0">
                                    <span class="block text-[9px] font-semibold uppercase tracking-wider text-slate-400">Từ mức</span>
                                    <span id="price-range-label-min" class="block text-xs font-extrabold text-slate-900 tabular-nums truncate mt-0.5">{{ $formatMillions($sliderMinValue) }} triệu</span>
                                    <span id="price-range-sub-min" class="block text-[10px] font-sans font-semibold text-blue-600 tabular-nums truncate">{{ $formatVndFromMillions($sliderMinValue) }}</span>
                                </div>

                                <div class="w-5 h-5 rounded-full bg-white border border-slate-200/80 flex items-center justify-center text-slate-400 text-[9px] shadow-2xs">
                                    <i class="fa-solid fa-arrows-left-right"></i>
                                </div>

                                <div id="price-card-max" class="price-telemetry-card rounded-xl bg-white border border-slate-200/80 px-2.5 py-2 shadow-2xs min-w-0 text-right">
                                    <span class="block text-[9px] font-semibold uppercase tracking-wider text-slate-400">Đến mức</span>
                                    <span id="price-range-label-max" class="block text-xs font-extrabold text-slate-900 tabular-nums truncate mt-0.5">{{ $formatMillions($sliderMaxValue) }} triệu</span>
                                    <span id="price-range-sub-max" class="block text-[10px] font-sans font-semibold text-blue-600 tabular-nums truncate">{{ $formatVndFromMillions($sliderMaxValue) }}</span>
                                </div>
                            </div>

                            <!-- Precision Glowing Dual Track -->
                            <div class="relative z-10 px-0.5">
                                <div class="price-range-slider">
                                    <div class="price-range-track"></div>
                                    <div
                                        id="price-slider-fill"
                                        class="price-range-fill"
                                        style="left: {{ number_format($fillLeftPct, 2, '.', '') }}%; width: {{ number_format($fillWidthPct, 2, '.', '') }}%;"
                                    ></div>
                                    <input
                                        type="range"
                                        id="price-slider-min"
                                        min="{{ $sliderMin }}"
                                        max="{{ $sliderMax }}"
                                        step="0.5"
                                        value="{{ $formatMillions($sliderMinValue) }}"
                                        aria-label="Giá tối thiểu theo triệu đồng"
                                        class="price-range-input"
                                    >
                                    <input
                                        type="range"
                                        id="price-slider-max"
                                        min="{{ $sliderMin }}"
                                        max="{{ $sliderMax }}"
                                        step="0.5"
                                        value="{{ $formatMillions($sliderMaxValue) }}"
                                        aria-label="Giá tối đa theo triệu đồng"
                                        class="price-range-input"
                                    >
                                </div>

                                <!-- Precision Calibration Ruler -->
                                <div class="flex items-start justify-between mt-1.5 px-0.5">
                                    @foreach($scaleMarks as $tickValue)
                                        <div class="flex flex-col items-center">
                                            <span class="w-px h-1.5 bg-slate-300 mb-0.5"></span>
                                            <span class="text-[9px] font-sans font-semibold text-slate-400 tabular-nums">{{ $formatMillions((float) $tickValue) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Synchronized Precision Inputs -->
                        <div class="grid grid-cols-2 gap-2 text-xs mb-2.5">
                            <div>
                                <label for="price-input-min" class="text-[10px] font-medium text-slate-400 block mb-1">Từ mức:</label>
                                <div class="relative flex items-center">
                                    <input
                                        type="number"
                                        id="price-input-min"
                                        name="min_price"
                                        min="0"
                                        step="any"
                                        value="{{ request('min_price') }}"
                                        placeholder="{{ $sliderMin }}"
                                        class="price-number-input w-full min-h-0 pl-3 pr-7 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-bold tabular-nums text-slate-900 focus:border-blue-500 focus:outline-hidden"
                                    >
                                    <span class="pointer-events-none absolute right-2.5 text-[10px] font-bold text-slate-400">tr</span>
                                </div>
                            </div>
                            <div>
                                <label for="price-input-max" class="text-[10px] font-medium text-slate-400 block mb-1">Đến mức:</label>
                                <div class="relative flex items-center">
                                    <input
                                        type="number"
                                        id="price-input-max"
                                        name="max_price"
                                        min="0"
                                        step="any"
                                        value="{{ request('max_price') }}"
                                        placeholder="{{ $sliderMax }}"
                                        class="price-number-input w-full min-h-0 pl-3 pr-7 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-bold tabular-nums text-slate-900 focus:border-blue-500 focus:outline-hidden"
                                    >
                                    <span class="pointer-events-none absolute right-2.5 text-[10px] font-bold text-slate-400">tr</span>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-full shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-sliders text-[10px]"></i>
                            <span>Áp dụng khoảng giá</span>
                        </button>

                        <!-- Quick Price Chips -->
                        <div class="grid grid-cols-2 gap-1.5 mt-2.5 text-[11px]">
                            <a href="{{ route('shop.index', array_merge(request()->except('page', 'min_price', 'max_price'), ['max_price' => 15])) }}" class="px-2.5 py-1.5 rounded-full text-center font-semibold border transition-all {{ request('max_price') == 15 && !request('min_price') ? 'bg-blue-50 text-blue-700 font-bold border-blue-200' : 'bg-slate-50 text-slate-600 hover:bg-blue-50/70 hover:text-blue-700 hover:border-blue-200 border-slate-200/70' }}">
                                &lt; 15 triệu
                            </a>
                            <a href="{{ route('shop.index', array_merge(request()->except('page', 'min_price', 'max_price'), ['min_price' => 15, 'max_price' => 25])) }}" class="px-2.5 py-1.5 rounded-full text-center font-semibold border transition-all {{ request('min_price') == 15 && request('max_price') == 25 ? 'bg-blue-50 text-blue-700 font-bold border-blue-200' : 'bg-slate-50 text-slate-600 hover:bg-blue-50/70 hover:text-blue-700 hover:border-blue-200 border-slate-200/70' }}">
                                15 - 25 triệu
                            </a>
                            <a href="{{ route('shop.index', array_merge(request()->except('page', 'min_price', 'max_price'), ['min_price' => 25, 'max_price' => 40])) }}" class="px-2.5 py-1.5 rounded-full text-center font-semibold border transition-all {{ request('min_price') == 25 && request('max_price') == 40 ? 'bg-blue-50 text-blue-700 font-bold border-blue-200' : 'bg-slate-50 text-slate-600 hover:bg-blue-50/70 hover:text-blue-700 hover:border-blue-200 border-slate-200/70' }}">
                                25 - 40 triệu
                            </a>
                            <a href="{{ route('shop.index', array_merge(request()->except('page', 'min_price', 'max_price'), ['min_price' => 40])) }}" class="px-2.5 py-1.5 rounded-full text-center font-semibold border transition-all {{ request('min_price') == 40 && !request('max_price') ? 'bg-blue-50 text-blue-700 font-bold border-blue-200' : 'bg-slate-50 text-slate-600 hover:bg-blue-50/70 hover:text-blue-700 hover:border-blue-200 border-slate-200/70' }}">
                                &gt; 40 triệu
                            </a>
                        </div>
                    </div>

                    <!-- 4. Lọc Theo Trọng Lượng (Weight Range) -->
                    <div class="pt-4 border-t border-slate-100">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2.5">
                            <i class="fa-solid fa-feather-pointed text-amber-500 mr-1"></i>Trọng Lượng Thực Tế
                        </h4>
                        <div class="flex flex-col gap-1.5 text-xs">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="weight" value="" {{ !request('weight') ? 'checked' : '' }} onchange="document.getElementById('filter-form').submit()" class="text-blue-600">
                                <span>Tất cả trọng lượng</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="weight" value="ultralight" {{ request('weight') === 'ultralight' ? 'checked' : '' }} onchange="document.getElementById('filter-form').submit()" class="text-blue-600">
                                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-feather text-slate-500 w-3.5 text-center"></i> Siêu nhẹ (&lt; 1.3 kg)</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="weight" value="standard" {{ request('weight') === 'standard' ? 'checked' : '' }} onchange="document.getElementById('filter-form').submit()" class="text-blue-600">
                                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-briefcase text-slate-500 w-3.5 text-center"></i> Tiêu chuẩn (1.3 - 1.8 kg)</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="weight" value="heavy" {{ request('weight') === 'heavy' ? 'checked' : '' }} onchange="document.getElementById('filter-form').submit()" class="text-blue-600">
                                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-laptop-code text-slate-500 w-3.5 text-center"></i> Gaming / Trạm (&gt; 1.8 kg)</span>
                            </label>
                        </div>
                    </div>

                    <!-- 5. Lọc Theo Dung Lượng Pin (Battery) -->
                    <div class="pt-4 border-t border-slate-100">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2.5">
                            <i class="fa-solid fa-battery-half text-emerald-500 mr-1"></i>Dung Lượng Pin
                        </h4>
                        <div class="flex flex-col gap-1.5 text-xs">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="battery" value="" {{ !request('battery') ? 'checked' : '' }} onchange="document.getElementById('filter-form').submit()" class="text-blue-600">
                                <span>Tất cả</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="battery" value="high" {{ request('battery') === 'high' ? 'checked' : '' }} onchange="document.getElementById('filter-form').submit()" class="text-blue-600">
                                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-battery-full text-emerald-600 w-3.5 text-center"></i> Pin khủng (&gt; 5.500 mAh / 70Wh)</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="battery" value="medium" {{ request('battery') === 'medium' ? 'checked' : '' }} onchange="document.getElementById('filter-form').submit()" class="text-blue-600">
                                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-bolt text-amber-500 w-3.5 text-center"></i> Trung bình (4.000 - 5.500 mAh)</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="battery" value="low" {{ request('battery') === 'low' ? 'checked' : '' }} onchange="document.getElementById('filter-form').submit()" class="text-blue-600">
                                <span>Tiêu chuẩn (&lt; 4.000 mAh)</span>
                            </label>
                        </div>
                    </div>

                    <!-- 6. Lọc Theo Màn Hình (Screen) -->
                    <div class="pt-4 border-t border-slate-100">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2.5">
                            <i class="fa-solid fa-display text-blue-500 mr-1"></i>Kích Thước Màn Hình
                        </h4>
                        <div class="flex flex-col gap-1.5 text-xs">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="screen" value="" {{ !request('screen') ? 'checked' : '' }} onchange="document.getElementById('filter-form').submit()" class="text-blue-600">
                                <span>Tất cả</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="screen" value="small" {{ request('screen') === 'small' ? 'checked' : '' }} onchange="document.getElementById('filter-form').submit()" class="text-blue-600">
                                <span>Nhỏ gọn (&lt; 14 inch)</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="screen" value="medium" {{ request('screen') === 'medium' ? 'checked' : '' }} onchange="document.getElementById('filter-form').submit()" class="text-blue-600">
                                <span>Phổ thông (14 - 15.6 inch)</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="screen" value="large" {{ request('screen') === 'large' ? 'checked' : '' }} onchange="document.getElementById('filter-form').submit()" class="text-blue-600">
                                <span>Màn lớn (&gt; 15.6 inch)</span>
                            </label>
                        </div>
                    </div>
                </div>
            </form>
        </aside>

        <!-- ==================== PRODUCT GRID ==================== -->
        <section class="lg:col-span-3">

            <!-- Control Bar (Total count + Sorting dropdown) -->
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs mb-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="text-xs text-slate-500">
                    Hiển thị <strong class="text-slate-900 font-bold">{{ $products->firstItem() ?? 0 }}-{{ $products->lastItem() ?? 0 }}</strong> trên tổng số <strong class="text-slate-900 font-bold">{{ $products->total() }}</strong> sản phẩm
                    @if(request('q'))
                        khớp từ khóa "<span class="text-blue-600 font-bold">{{ request('q') }}</span>"
                    @endif
                </div>

                <!-- Sorting Dropdown -->
                <div class="flex items-center gap-2 text-xs">
                    <label class="text-slate-400 font-medium shrink-0">Sắp xếp theo:</label>
                    <select
                        id="sort-select"
                        onchange="handleSortChange(this.value)"
                        class="px-3 py-1.5 bg-slate-50 hover:bg-slate-100 rounded-xl border border-slate-200 text-slate-700 text-xs font-semibold focus:outline-hidden focus:border-blue-500 cursor-pointer shadow-2xs"
                    >
                        <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Mới nhất</option>
                        <option value="sale" {{ request('sort') === 'sale' ? 'selected' : '' }}>Ưu đãi / Giảm sâu nhất</option>
                        <option value="price_asc" {{ request('sort') === 'price_asc' ? 'selected' : '' }}>Giá: Thấp đến Cao</option>
                        <option value="price_desc" {{ request('sort') === 'price_desc' ? 'selected' : '' }}>Giá: Cao đến Thấp</option>
                        <option value="bestseller" {{ request('sort') === 'bestseller' ? 'selected' : '' }}>Bán chạy nhất</option>
                        <option value="weight_asc" {{ request('sort') === 'weight_asc' ? 'selected' : '' }}>Trọng lượng nhẹ nhất</option>
                        <option value="battery_desc" {{ request('sort') === 'battery_desc' ? 'selected' : '' }}>Pin trâu nhất</option>
                    </select>
                </div>
            </div>

            <!-- Product Items Grid -->
            @if($products->isEmpty())
                <div class="bg-white rounded-3xl p-12 text-center border border-slate-200 shadow-xs">
                    <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 text-2xl mx-auto mb-4">
                        <i class="fa-solid fa-box-open"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-800 mb-1">Không tìm thấy sản phẩm nào</h3>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto mb-6">Thử thay đổi bộ lọc khoảng giá, thương hiệu hoặc từ khóa tìm kiếm để khám phá nhiều sản phẩm hơn.</p>
                    <a href="{{ route('shop.index') }}" class="px-6 py-2.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-colors inline-block shadow-sm">
                        Khôi phục bộ lọc
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                    @foreach($products as $product)
                    @php
                        $campaignDeal = ($campaignPricingMap ?? [])[$product->id] ?? null;
                        $displayPrice = $campaignDeal ? (float) $campaignDeal['final_price'] : (float) $product->current_price;
                        $displayComparePrice = $campaignDeal ? (float) $campaignDeal['original_price'] : (float) $product->base_price;
                        $showDiscount = $displayComparePrice > $displayPrice;
                        $discountPercent = $campaignDeal
                            ? (int) $campaignDeal['discount_percent']
                            : ($showDiscount && $displayComparePrice > 0 ? (int) round((($displayComparePrice - $displayPrice) / $displayComparePrice) * 100) : 0);
                    @endphp
                    <div class="tilt-card bg-white rounded-2xl p-4 border border-slate-200/90 hover:border-slate-300 transition-all duration-300 flex flex-col justify-between group relative shadow-2xs" data-tilt>

                        <!-- Badge Giảm giá hoặc Bán chạy -->
                        <div class="absolute top-6 left-6 z-10 flex flex-col gap-1">
                            @if($campaignDeal)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black tabular-nums bg-rose-600 text-white shadow-xs">
                                    <i class="fa-solid fa-bolt text-[9px]"></i>
                                    <span>HOT SALE{{ $discountPercent > 0 ? ' -'.$discountPercent.'%' : '' }}</span>
                                </span>
                            @elseif($showDiscount && $discountPercent > 0)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums bg-rose-50/95 text-rose-600 border border-rose-100 backdrop-blur-xs shadow-2xs">
                                    -{{ $discountPercent }}%
                                </span>
                            @endif
                            @if($product->total_sold > 150)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50/95 text-amber-800 border border-amber-200/80 backdrop-blur-xs shadow-2xs">
                                    <i class="fa-solid fa-fire-flame-curved text-orange-600 text-[9px]"></i>
                                    <span>Bán chạy</span>
                                </span>
                            @endif
                        </div>

                        @php
                            $isWishlisted = in_array($product->id, $wishlistProductIds ?? [], true);
                        @endphp
                        <!-- Wishlist Toggle Button -->
                        <button 
                            type="button" 
                            data-wishlist-btn="{{ $product->id }}"
                            aria-pressed="{{ $isWishlisted ? 'true' : 'false' }}"
                            onclick="toggleWishlist({{ $product->id }}, this)" 
                            class="absolute top-6 right-6 z-10 w-8 h-8 rounded-full bg-white/90 backdrop-blur-xs text-slate-500 hover:text-rose-500 hover:bg-white flex items-center justify-center shadow-xs border border-slate-200/80 transition-colors cursor-pointer"
                            title="{{ $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}"
                        >
                            <i class="{{ $isWishlisted ? 'fa-solid text-red-500' : 'fa-regular text-slate-500' }} fa-heart text-xs"></i>
                        </button>

                        <!-- Product Thumbnail -->
                        <div>
                            <a href="{{ route('products.show', $product->slug) }}" class="w-full h-48 rounded-xl bg-[#F1F5F9] overflow-hidden mb-3.5 block">
                                <img 
                                    src="{{ $product->images->first()?->image_url ?? '/images/placeholder.svg' }}" 
                                    alt="{{ $product->name }}" 
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
                                    onerror="this.src='/images/placeholder.svg'"
                                >
                            </a>

                            <!-- Brand & SKU -->
                            <div class="flex items-center justify-between text-[11px] mb-1">
                                <span class="font-extrabold text-blue-600 uppercase tracking-wider">{{ $product->brand?->name }}</span>
                                <span class="text-slate-500 font-mono text-[10px]">{{ $product->sku_master }}</span>
                            </div>

                            <!-- Product Name (Linked to Detail Page) -->
                            <a href="{{ route('products.show', $product->slug) }}" class="block mb-2">
                                <h3 class="font-bold text-sm text-slate-900 group-hover:text-blue-600 transition-colors line-clamp-2 leading-snug">
                                    {{ $product->name }}
                                </h3>
                            </a>

                            <!-- Key Specs Pills (Cân nặng, Pin, Màn hình) -->
                            <div class="flex flex-wrap gap-1.5 mb-3 text-[10px] font-medium text-slate-600 tabular-nums">
                                @if($product->weight_grams)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200/60" title="Trọng lượng thực tế">
                                        <i class="fa-solid fa-feather text-slate-500 text-[9px]"></i>
                                        <span>{{ $product->weight_grams < 1000 ? $product->weight_grams . 'g' : number_format($product->weight_grams / 1000, 2) . 'kg' }}</span>
                                    </span>
                                @endif
                                @if($product->battery_mah)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200/60" title="Dung lượng pin">
                                        <i class="fa-solid fa-battery-three-quarters text-emerald-600 text-[9px]"></i>
                                        <span>{{ number_format($product->battery_mah, 0, ',', '.') }}mAh</span>
                                    </span>
                                @endif
                                @if($product->screen_size)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200/60" title="Màn hình">
                                        <i class="fa-solid fa-display text-slate-500 text-[9px]"></i>
                                        <span>{{ $product->screen_size }}"</span>
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 border border-blue-100 text-blue-700" title="Thời hạn bảo hành">
                                    <i class="fa-solid fa-shield-halved text-[9px]"></i>
                                    <span>{{ $product->warranty_months > 0 ? $product->warranty_months . ' tháng bảo hành' : 'Không bảo hành' }}</span>
                                </span>
                            </div>
                        </div>

                        <!-- Price & Action Buttons -->
                        <div class="pt-3 border-t border-slate-100">
                            <div class="flex items-baseline gap-2 mb-3 tabular-nums">
                                <span class="text-base font-black {{ $campaignDeal ? 'text-rose-600' : 'text-slate-900' }}">
                                    {{ number_format($displayPrice, 0, ',', '.') }} đ
                                </span>
                                @if($showDiscount)
                                    <span class="text-xs text-slate-500 line-through">
                                        {{ number_format($displayComparePrice, 0, ',', '.') }} đ
                                    </span>
                                @endif
                            </div>

                            <!-- Action Bar: Đặt trước / Ưu tiên 24h / Thêm Giỏ + So Sánh + Hỏi AI -->
                            <div class="grid grid-cols-3 gap-1.5">
                                @if($product->isPreorderOpen())
                                    <a
                                        href="{{ route('products.show', $product->slug) }}#preorder-box"
                                        class="py-2 px-2 rounded-full bg-indigo-600 hover:bg-indigo-700 !text-white text-xs font-bold transition-all text-center flex items-center justify-center gap-1"
                                        title="Đặt trước giữ suất ưu tiên 24 giờ"
                                    >
                                        <i class="fa-solid fa-rocket text-[10px]"></i>
                                        <span>Đặt trước</span>
                                    </a>
                                @elseif($product->isInPreorderPriorityWindow())
                                    <a
                                        href="{{ route('products.show', $product->slug) }}"
                                        class="py-2 px-2 rounded-full bg-emerald-600 hover:bg-emerald-700 !text-white text-xs font-bold transition-all text-center flex items-center justify-center gap-1"
                                        title="Mở bán ưu tiên 24h cho khách đã đặt trước"
                                    >
                                        <i class="fa-solid fa-bolt text-[10px]"></i>
                                        <span>Ưu tiên</span>
                                    </a>
                                @else
                                    <button 
                                        type="button" 
                                        onclick="addToCart({{ $product->variants->first()?->id ?? $product->id }}, 1)" 
                                        class="py-2 px-2 rounded-full bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white text-xs font-bold transition-all text-center flex items-center justify-center gap-1 cursor-pointer"
                                        title="Thêm vào giỏ hàng"
                                    >
                                        <i class="fa-solid fa-cart-plus text-[11px]"></i>
                                        <span>+ Giỏ</span>
                                    </button>
                                @endif

                                <button 
                                    type="button" 
                                    onclick="addToCompare({{ $product->id }}, {{ $product->category?->getRoot()->id ?? $product->category_id }}, '{{ addslashes($product->category?->getRoot()->name ?? $product->category?->name) }}')" 
                                    class="py-2 px-2 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold text-center border border-slate-200/70 transition-colors flex items-center justify-center gap-1 cursor-pointer"
                                    title="So sánh với máy cùng loại"
                                >
                                    <i class="fa-solid fa-scale-balanced text-[11px]"></i>
                                    <span>So sánh</span>
                                </button>

                                @php
                                    $aiProductPayload = [
                                        'id' => $product->id,
                                        'name' => $product->name,
                                        'brand' => $product->brand?->name,
                                        'price_formatted' => number_format($product->current_price, 0, ',', '.').'đ',
                                        'image_url' => $product->images->first()?->image_url ?? '/images/placeholder.svg',
                                        'url' => route('products.show', $product->slug),
                                        'screen_size' => $product->screen_size !== null ? (float) $product->screen_size : null,
                                        'weight_grams' => $product->weight_grams,
                                        'battery_mah' => $product->battery_mah,
                                        'battery_wh' => $product->battery_wh !== null ? (float) $product->battery_wh : null,
                                        'warranty_months' => $product->warranty_months,
                                    ];
                                @endphp
                                <button
                                    type="button"
                                    data-ai-product="{{ json_encode($aiProductPayload, JSON_UNESCAPED_UNICODE) }}"
                                    onclick="window.SmartTechAI && window.SmartTechAI.openWithProduct(JSON.parse(this.dataset.aiProduct));"
                                    class="py-2 px-2 rounded-full bg-slate-900 hover:bg-blue-600 text-white text-xs font-semibold text-center transition-colors flex items-center justify-center gap-1 cursor-pointer"
                                    title="Hỏi AI về máy này"
                                >
                                    <i class="fa-solid fa-microchip text-[11px]"></i>
                                    <span>Hỏi AI</span>
                                </button>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="mt-8">
                    {{ $products->links() }}
                </div>
            @endif
        </section>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    initPriceRangeSlider();
});

function initPriceRangeSlider() {
    const root = document.getElementById('price-slider-root');
    const minRange = document.getElementById('price-slider-min');
    const maxRange = document.getElementById('price-slider-max');
    const fill = document.getElementById('price-slider-fill');
    const labelMin = document.getElementById('price-range-label-min');
    const labelMax = document.getElementById('price-range-label-max');
    const subMin = document.getElementById('price-range-sub-min');
    const subMax = document.getElementById('price-range-sub-max');
    const cardMin = document.getElementById('price-card-min');
    const cardMax = document.getElementById('price-card-max');
    const statusBadge = document.getElementById('price-range-status');
    const statusDot = document.getElementById('price-range-dot');
    const minInput = document.getElementById('price-input-min');
    const maxInput = document.getElementById('price-input-max');

    if (!root || !minRange || !maxRange || !fill || !labelMin || !labelMax || !minInput || !maxInput) {
        return;
    }

    const boundMin = parseFloat(root.dataset.boundMin || '0');
    const boundMax = parseFloat(root.dataset.boundMax || '100');
    const span = Math.max(1, boundMax - boundMin);

    function normalizeToMillions(raw) {
        if (raw === '' || raw === null || raw === undefined) return null;
        const parsed = parseFloat(raw);
        if (Number.isNaN(parsed) || parsed < 0) return null;
        const millions = parsed >= 1000 ? parsed / 1000000 : parsed;
        return Math.round(millions * 10) / 10;
    }

    function formatValue(val) {
        const rounded = Math.round(val * 10) / 10;
        return Number.isInteger(rounded) ? String(rounded) : String(rounded);
    }

    function formatVnd(millions) {
        const vnd = Math.round(millions * 1000000);
        return vnd.toLocaleString('vi-VN') + ' đ';
    }

    function setCardHighlight(target) {
        if (cardMin) cardMin.classList.toggle('is-active', target === 'min');
        if (cardMax) cardMax.classList.toggle('is-active', target === 'max');
    }

    function updateVisuals(minVal, maxVal) {
        const clampedMin = Math.min(Math.max(minVal, boundMin), boundMax);
        const clampedMax = Math.max(clampedMin, Math.min(maxVal, boundMax));
        const leftPct = ((clampedMin - boundMin) / span) * 100;
        const widthPct = ((clampedMax - clampedMin) / span) * 100;

        fill.style.left = `${leftPct}%`;
        fill.style.width = `${widthPct}%`;
        labelMin.textContent = `${formatValue(clampedMin)} triệu`;
        labelMax.textContent = `${formatValue(clampedMax)} triệu`;
        if (subMin) subMin.textContent = formatVnd(clampedMin);
        if (subMax) subMax.textContent = formatVnd(clampedMax);

        if (statusBadge) {
            const isCustom = clampedMin > boundMin || clampedMax < boundMax;
            statusBadge.textContent = isCustom ? 'Tùy chỉnh' : 'Toàn dải';
            statusBadge.className = isCustom
                ? 'text-[9px] font-bold px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200/80'
                : 'text-[9px] font-bold px-2 py-0.5 rounded-full bg-white text-slate-500 border border-slate-200';
            if (statusDot) {
                statusDot.className = isCustom
                    ? 'w-1.5 h-1.5 rounded-full bg-blue-600 animate-pulse'
                    : 'w-1.5 h-1.5 rounded-full bg-emerald-500';
            }
        }

        // Allow left thumb to remain draggable when both thumbs meet near the upper bound.
        if (clampedMin >= clampedMax - 0.5 && clampedMin >= boundMin + span * 0.8) {
            minRange.style.zIndex = '4';
            maxRange.style.zIndex = '3';
        } else {
            minRange.style.zIndex = '3';
            maxRange.style.zIndex = '4';
        }
    }

    minRange.addEventListener('pointerdown', () => setCardHighlight('min'));
    maxRange.addEventListener('pointerdown', () => setCardHighlight('max'));
    window.addEventListener('pointerup', () => setCardHighlight(null));

    minRange.addEventListener('input', function() {
        let minVal = parseFloat(minRange.value);
        const maxVal = parseFloat(maxRange.value);
        if (minVal > maxVal) {
            minVal = maxVal;
            minRange.value = String(minVal);
        }
        minInput.value = minVal <= boundMin ? '' : formatValue(minVal);
        setCardHighlight('min');
        updateVisuals(minVal, maxVal);
    });

    maxRange.addEventListener('input', function() {
        const minVal = parseFloat(minRange.value);
        let maxVal = parseFloat(maxRange.value);
        if (maxVal < minVal) {
            maxVal = minVal;
            maxRange.value = String(maxVal);
        }
        maxInput.value = maxVal >= boundMax ? '' : formatValue(maxVal);
        setCardHighlight('max');
        updateVisuals(minVal, maxVal);
    });

    function syncSlidersFromInputs(source) {
        const parsedMin = normalizeToMillions(minInput.value);
        const parsedMax = normalizeToMillions(maxInput.value);

        const nextMin = parsedMin === null ? boundMin : Math.min(Math.max(parsedMin, boundMin), boundMax);
        let nextMax = parsedMax === null ? boundMax : Math.min(Math.max(parsedMax, boundMin), boundMax);

        if (nextMax < nextMin) {
            nextMax = nextMin;
        }

        minRange.value = String(nextMin);
        maxRange.value = String(nextMax);
        setCardHighlight(source);
        updateVisuals(nextMin, nextMax);
    }

    minInput.addEventListener('input', () => syncSlidersFromInputs('min'));
    maxInput.addEventListener('input', () => syncSlidersFromInputs('max'));
    minInput.addEventListener('blur', () => setCardHighlight(null));
    maxInput.addEventListener('blur', () => setCardHighlight(null));

    updateVisuals(parseFloat(minRange.value), parseFloat(maxRange.value));
}

function handleSortChange(sortValue) {
    if (!sortValue) return;
    const params = new URLSearchParams(window.location.search);
    params.set('sort', sortValue);
    params.delete('page');
    window.location.href = window.location.pathname + '?' + params.toString();
}

function addToCompare(productId, rootCatId, rootCatName) {
    productId = parseInt(productId, 10);
    if (isNaN(productId) || productId <= 0) return;

    let ids = [];
    const compareCatId = localStorage.getItem('smarttech_compare_root_id');
    const compareCatName = localStorage.getItem('smarttech_compare_root_name') || 'khác';

    try {
        ids = JSON.parse(localStorage.getItem('smarttech_compare_ids') || '[]');
        if (!Array.isArray(ids)) ids = [];
    } catch (e) {
        ids = [];
    }

    ids = ids.map(id => parseInt(id, 10)).filter(id => !isNaN(id) && id > 0);

    // Ràng buộc nghiêm ngặt: Nếu đã có thiết bị trong bảng so sánh và thiết bị mới khác nhóm danh mục
    if (ids.length > 0 && compareCatId && rootCatId && parseInt(compareCatId, 10) !== parseInt(rootCatId, 10)) {
        const confirmChange = confirm(
            `Bảng so sánh hiện đang có thiết bị thuộc nhóm "${compareCatName}".\n\n` +
            `Hệ thống chỉ hỗ trợ so sánh giữa các thiết bị cùng nhóm danh mục (ví dụ: Máy tính với Máy tính, Điện thoại với Điện thoại).\n\n` +
            `Bạn có muốn tạo bảng so sánh mới cho nhóm "${rootCatName}" với thiết bị này không?`
        );

        if (!confirmChange) {
            return;
        }

        // Tạo bảng so sánh mới chỉ với thiết bị mới này
        ids = [productId];
        localStorage.setItem('smarttech_compare_ids', JSON.stringify(ids));
        if (rootCatId) {
            localStorage.setItem('smarttech_compare_root_id', rootCatId);
            localStorage.setItem('smarttech_compare_root_name', rootCatName);
        }
        window.location.href = `/compare?ids=${productId}`;
        return;
    }

    if (!ids.includes(productId)) {
        if (ids.length >= 3) {
            alert('Bảng so sánh đã đủ 3 thiết bị. Chuyển sang bảng so sánh để xem hoặc bỏ bớt máy.');
            window.location.href = `/compare?ids=${ids.join(',')}`;
            return;
        }
        ids.push(productId);
        localStorage.setItem('smarttech_compare_ids', JSON.stringify(ids));
        if (rootCatId) {
            localStorage.setItem('smarttech_compare_root_id', rootCatId);
            localStorage.setItem('smarttech_compare_root_name', rootCatName);
        }
    }

    window.location.href = `/compare?ids=${ids.join(',')}`;
}
</script>
@endpush
@endsection
