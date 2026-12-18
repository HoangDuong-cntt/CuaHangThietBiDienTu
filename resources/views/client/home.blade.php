@extends('layouts.client')

@section('title', 'D&D - Tinh Chọn Công Nghệ, Trọn Vẹn Trải Nghiệm')

@section('content')
@php
    $bannerUrlChecker = app(\App\Services\BannerService::class);
    $heroMainBanners = ($bannerGroups[\App\Models\Banner::PLACEMENT_HERO_MAIN] ?? collect())->values();
    $heroSideBanners = ($bannerGroups[\App\Models\Banner::PLACEMENT_HERO_SIDE] ?? collect())->take(3)->values();
    $midStripBanners = ($bannerGroups[\App\Models\Banner::PLACEMENT_MID_STRIP] ?? collect())->values();
    $categorySpotlights = ($bannerGroups[\App\Models\Banner::PLACEMENT_CATEGORY_BANNER] ?? collect())->values();
    $brandSpotlights = ($bannerGroups[\App\Models\Banner::PLACEMENT_BRAND_SPOTLIGHT] ?? collect())->values();
    $couponsMap = $bannerCouponsMap ?? [];

    if ($heroMainBanners->isEmpty()) {
        $heroMainBanners = collect([
            (object) [
                'id' => null,
                'title' => 'Nâng tầm công việc. Khởi nguồn cảm hứng.',
                'alt_text' => null,
                'tab_label' => 'Laptop AI 2026 • Giảm 3TR',
                'badge_text' => 'HOT DEAL',
                'subtitle' => 'Thiết bị bạn yêu. Hiệu năng bạn cần. Đổi mới 30 ngày • Bảo hành 12-24 tháng.',
                'image_url' => asset('images/banners/hero-laptop-ai.jpg'),
                'mobile_image_url' => null,
                'link_url' => route('shop.index', ['category' => 'laptop']),
                'open_in_new_tab' => false,
                'cta_text' => 'Khám phá máy tính',
                'show_overlay' => true,
                'coupon_id' => null,
            ],
            (object) [
                'id' => null,
                'title' => 'Chuẩn mực nhiếp ảnh. Sức mạnh trong tay.',
                'alt_text' => null,
                'tab_label' => 'Flagship 2026 • Ưu đãi lớn',
                'badge_text' => 'FLAGSHIP 2026',
                'subtitle' => 'Màn hình OLED sắc nét, chip flagship vượt trội, thu cũ đổi mới trợ giá cao.',
                'image_url' => asset('images/banners/hero-flagship-phone.jpg'),
                'mobile_image_url' => null,
                'link_url' => route('shop.index', ['category' => 'smartphones']),
                'open_in_new_tab' => false,
                'cta_text' => 'Khám phá điện thoại',
                'show_overlay' => true,
                'coupon_id' => null,
            ],
            (object) [
                'id' => null,
                'title' => 'Bàn phím cơ không dây. Tối giản góc làm việc.',
                'alt_text' => null,
                'tab_label' => 'Phụ kiện Studio • Giảm 50%',
                'badge_text' => 'FLASH SALE',
                'subtitle' => 'Khung nhôm nguyên khối kết nối đa thiết bị, giao nhanh trong 2 giờ.',
                'image_url' => asset('images/catalog/accessories-kit.jpg'),
                'mobile_image_url' => null,
                'link_url' => route('shop.index', ['category' => 'accessories']),
                'open_in_new_tab' => false,
                'cta_text' => 'Khám phá phụ kiện',
                'show_overlay' => true,
                'coupon_id' => null,
            ],
            (object) [
                'id' => null,
                'title' => 'Máy tính bảng thế hệ mới. Siêu mỏng, siêu mạnh.',
                'alt_text' => null,
                'tab_label' => 'Tablet Pro • Tặng bút',
                'badge_text' => 'MỚI RA MẮT',
                'subtitle' => 'Màn hình sắc nét chuẩn màu chuyên nghiệp, tặng ưu đãi bút và bàn phím rời.',
                'image_url' => asset('images/catalog/tablet-pro.jpg'),
                'mobile_image_url' => null,
                'link_url' => route('shop.index', ['category' => 'tablets']),
                'open_in_new_tab' => false,
                'cta_text' => 'Khám phá tablet',
                'show_overlay' => true,
                'coupon_id' => null,
            ],
        ]);
    }

    $categoryIconMap = [
        'laptop' => 'fa-solid fa-laptop',
        'smartphones' => 'fa-solid fa-mobile-screen-button',
        'tablets' => 'fa-solid fa-tablet-screen-button',
        'workstation-laptops' => 'fa-solid fa-desktop',
        'audio' => 'fa-solid fa-headphones',
        'accessories' => 'fa-solid fa-keyboard',
    ];
    $hasSideColumn = $heroSideBanners->isNotEmpty();

    $resolveBannerHref = static function ($banner) use ($bannerUrlChecker, $bannerCategorySlugsMap): ?string {
        if (! empty($banner->id)) {
            if (! empty($banner->link_url)) {
                return route('banners.go', $banner->id);
            }
            if (! empty($banner->category_id) && ! empty($bannerCategorySlugsMap[(int) $banner->category_id])) {
                return route('banners.go', $banner->id);
            }

            return null;
        }

        return (! empty($banner->link_url) && $bannerUrlChecker->isSafeUrl($banner->link_url))
            ? $banner->link_url
            : null;
    };

    $resolveBadgeClass = static function ($banner): string {
        if ($banner instanceof \App\Models\Banner) {
            return $banner->themeBadgeClass();
        }

        return 'bg-rose-600 text-white';
    };

    $resolveCtaClass = static function ($banner): string {
        if ($banner instanceof \App\Models\Banner) {
            return $banner->themeCtaClass();
        }

        return 'bg-blue-600 hover:bg-blue-500 text-white shadow-blue-600/25';
    };

    $resolveTabParts = static function ($banner): array {
        if ($banner instanceof \App\Models\Banner) {
            return $banner->splitTabLabel();
        }

        $raw = trim((string) ($banner->tab_label ?? ''));
        if ($raw === '') {
            return [
                'primary' => \Illuminate\Support\Str::limit((string) ($banner->title ?? ''), 34),
                'secondary' => $banner->badge_text ?? null,
            ];
        }
        $parts = preg_split('/\s*[•|]\s*/u', $raw, 2);

        return [
            'primary' => trim((string) ($parts[0] ?? $raw)),
            'secondary' => isset($parts[1]) && trim((string) $parts[1]) !== '' ? trim((string) $parts[1]) : null,
        ];
    };
@endphp

<div class="space-y-12 sm:space-y-14 py-6 sm:py-8 bg-white overflow-hidden">
    @foreach($orderedHomepageSections as $section)
        @if($section->key === 'hero_center')
            <!-- ==================== HERO COMMAND CENTER (CELLPHONES / FPT SHOP) ==================== -->
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">

                    <!-- Cột Trái: Category Mega Sidebar (Desktop) -->
                    <aside class="hidden lg:flex lg:col-span-3 flex-col rounded-2xl bg-white border border-slate-200/80 shadow-xs relative z-30">
                        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                                <i class="fa-solid fa-bars-staggered text-blue-600 text-xs"></i>
                                <span>Danh mục sản phẩm</span>
                            </span>
                            <a href="{{ route('shop.index') }}" class="text-[11px] font-semibold text-blue-600 hover:text-blue-700">
                                Tất cả &rarr;
                            </a>
                        </div>

                        <ul class="flex-1 py-1.5 divide-y divide-slate-50">
                            @forelse($categories->take(7) as $cat)
                                @php
                                    $catIcon = $categoryIconMap[$cat->slug] ?? 'fa-solid fa-microchip';
                                    $hasChildren = $cat->relationLoaded('children') && $cat->children->isNotEmpty();
                                @endphp
                                <li class="group/cat relative">
                                    <a href="{{ route('shop.index', ['category' => $cat->slug]) }}"
                                       class="px-4 py-2.5 flex items-center justify-between gap-2.5 text-xs font-semibold text-slate-700 hover:bg-blue-50/70 hover:text-blue-700 transition-colors">
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <span class="w-7 h-7 rounded-lg bg-slate-50 group-hover/cat:bg-blue-600 text-slate-500 group-hover/cat:text-white flex items-center justify-center shrink-0 transition-colors">
                                                <i class="{{ $catIcon }} text-xs"></i>
                                            </span>
                                            <span class="truncate">{{ $cat->name }}</span>
                                        </span>
                                        <span class="flex items-center gap-1.5 shrink-0">
                                            @if(($cat->products_count ?? 0) > 0)
                                                <span class="text-[10px] font-mono tabular-nums text-slate-500">{{ $cat->products_count }}</span>
                                            @endif
                                            <i class="fa-solid fa-chevron-right text-[9px] text-slate-400 group-hover/cat:text-blue-500"></i>
                                        </span>
                                    </a>

                                    @if($hasChildren)
                                        <div class="hidden group-hover/cat:block absolute left-full top-0 ml-2 w-72 rounded-2xl bg-white border border-slate-200 shadow-2xl p-4 z-50">
                                            <div class="flex items-center justify-between pb-2.5 mb-2.5 border-b border-slate-100">
                                                <span class="text-xs font-extrabold text-slate-900">{{ $cat->name }}</span>
                                                <a href="{{ route('shop.index', ['category' => $cat->slug]) }}" class="text-[11px] font-semibold text-blue-600 hover:underline">
                                                    Xem tất cả &rarr;
                                                </a>
                                            </div>
                                            <div class="space-y-1">
                                                @foreach($cat->children as $child)
                                                    <a href="{{ route('shop.index', ['category' => $child->slug]) }}"
                                                       class="flex items-center justify-between px-2.5 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-blue-50 hover:text-blue-700 transition-colors">
                                                        <span class="truncate">{{ $child->name }}</span>
                                                        @if(($child->products_count ?? 0) > 0)
                                                            <span class="text-[10px] font-mono tabular-nums text-slate-500">{{ $child->products_count }} SP</span>
                                                        @endif
                                                    </a>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </li>
                            @empty
                                <li class="px-4 py-6 text-center text-xs text-slate-500">Đang cập nhật danh mục</li>
                            @endforelse
                        </ul>

                        <div class="p-3 border-t border-slate-100 bg-slate-50/70 rounded-b-2xl flex items-center justify-between gap-2">
                            <a href="{{ route('compare.index') }}" class="text-[11px] font-semibold text-slate-600 hover:text-blue-600 flex items-center gap-1.5">
                                <i class="fa-solid fa-scale-balanced text-blue-600"></i>
                                <span>So sánh máy</span>
                            </a>
                            <button type="button" onclick="window.SmartTechAI && window.SmartTechAI.openChat();"
                                    class="text-[11px] font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-microchip"></i>
                                <span>Hỏi AI</span>
                            </button>
                        </div>
                    </aside>

                    <!-- Cột Giữa: Main Banner Slider + Thanh Tab Tiêu Đề Chiến Dịch -->
                    <div class="{{ $hasSideColumn ? 'lg:col-span-6' : 'lg:col-span-9' }} flex flex-col rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
                        <div id="retail-hero-slider" class="relative flex-1 min-h-[260px] sm:min-h-[340px] lg:min-h-[370px] overflow-hidden bg-slate-900 group">
                            <div id="retail-hero-track" class="flex h-full transition-transform duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] will-change-transform">
                                @foreach($heroMainBanners as $banner)
                                    @php
                                        $safeLink = $resolveBannerHref($banner);
                                        $showOverlay = $banner->show_overlay ?? true;
                                        $bannerCoupon = ! empty($banner->coupon_id) ? ($couponsMap[$banner->coupon_id] ?? null) : null;
                                    @endphp
                                    <div class="retail-hero-slide w-full h-full shrink-0 relative overflow-hidden"
                                         @if(! empty($banner->id)) data-banner-impression="{{ $banner->id }}" @endif>
                                        @if(! $showOverlay && $safeLink)
                                            <a href="{{ $safeLink }}"
                                               @if(! empty($banner->open_in_new_tab)) target="_blank" rel="noopener noreferrer" @endif
                                               class="block w-full h-full"
                                               aria-label="{{ $banner->title }}">
                                                <picture class="block w-full h-full">
                                                    @if(! empty($banner->mobile_image_url))
                                                        <source media="(max-width: 639px)" srcset="{{ $banner->mobile_image_url }}">
                                                    @endif
                                                    <img src="{{ $banner->image_url }}"
                                                         alt="{{ $banner->alt_text ?: $banner->title }}"
                                                         class="w-full h-full object-cover object-center group-hover:scale-[1.02] transition-transform duration-700 ease-out"
                                                         onerror="this.src='/images/placeholder.svg'">
                                                </picture>
                                            </a>
                                        @else
                                            <picture class="block w-full h-full">
                                                @if(! empty($banner->mobile_image_url))
                                                    <source media="(max-width: 639px)" srcset="{{ $banner->mobile_image_url }}">
                                                @endif
                                                <img src="{{ $banner->image_url }}"
                                                     alt="{{ $banner->alt_text ?: $banner->title }}"
                                                     class="w-full h-full object-cover object-center group-hover:scale-[1.02] transition-transform duration-700 ease-out"
                                                     onerror="this.src='/images/placeholder.svg'">
                                            </picture>

                                            @if($showOverlay)
                                                <div class="absolute inset-0 bg-gradient-to-r from-slate-950/90 via-slate-900/55 to-slate-900/10"></div>

                                                <div class="absolute inset-0 p-6 sm:p-8 lg:p-10 flex flex-col justify-end sm:justify-center max-w-xl space-y-3">
                                                    @if(! empty($banner->badge_text))
                                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full {{ $resolveBadgeClass($banner) }} text-[10px] font-extrabold uppercase tracking-wider w-fit shadow-xs">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-300 animate-pulse"></span>
                                                            <span>{{ $banner->badge_text }}</span>
                                                        </span>
                                                    @endif

                                                    @if($loop->first)
                                                        <h1 class="text-xl sm:text-2xl lg:text-[28px] font-black text-white tracking-[-0.025em] leading-snug line-clamp-2">
                                                            {{ $banner->title }}
                                                        </h1>
                                                    @else
                                                        <h2 class="text-xl sm:text-2xl lg:text-[28px] font-black text-white tracking-[-0.025em] leading-snug line-clamp-2">
                                                            {{ $banner->title }}
                                                        </h2>
                                                    @endif

                                                    @if(! empty($banner->subtitle))
                                                        <p class="text-xs sm:text-sm text-slate-200/95 leading-relaxed line-clamp-2">
                                                            {{ $banner->subtitle }}
                                                        </p>
                                                    @endif

                                                    <div class="pt-1 flex flex-wrap items-center gap-2.5">
                                                        @if($safeLink)
                                                            <a href="{{ $safeLink }}"
                                                               @if(! empty($banner->open_in_new_tab)) target="_blank" rel="noopener noreferrer" @endif
                                                               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full {{ $resolveCtaClass($banner) }} text-xs font-bold shadow-lg transition-all">
                                                                <span>{{ $banner->cta_text ?: 'Khám phá ưu đãi' }}</span>
                                                                <span class="text-xs">&rarr;</span>
                                                            </a>
                                                        @endif

                                                        @if($bannerCoupon)
                                                            <button type="button"
                                                                    onclick="window.copyPromoCode && window.copyPromoCode('{{ $bannerCoupon->code }}')"
                                                                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-full bg-white/15 hover:bg-white/25 backdrop-blur-xs border border-white/25 text-white text-xs font-bold cursor-pointer">
                                                                <i class="fa-solid fa-ticket text-amber-300"></i>
                                                                <span>Mã: <span class="font-mono">{{ $bannerCoupon->code }}</span></span>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            @if($heroMainBanners->count() > 1)
                                <button type="button"
                                        onclick="window.prevRetailHero && window.prevRetailHero()"
                                        class="absolute left-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full dnd-glass hover:bg-white text-slate-700 hover:text-blue-600 flex items-center justify-center transition-all shadow-sm opacity-90 sm:opacity-0 sm:group-hover:opacity-100 cursor-pointer"
                                        aria-label="Banner chính trước">
                                    <i class="fa-solid fa-chevron-left text-xs"></i>
                                </button>
                                <button type="button"
                                        onclick="window.nextRetailHero && window.nextRetailHero()"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full dnd-glass hover:bg-white text-slate-700 hover:text-blue-600 flex items-center justify-center transition-all shadow-sm opacity-90 sm:opacity-0 sm:group-hover:opacity-100 cursor-pointer"
                                        aria-label="Banner chính tiếp theo">
                                    <i class="fa-solid fa-chevron-right text-xs"></i>
                                </button>
                            @endif
                        </div>

                        <!-- Thanh Tab Tiêu đề 2 dòng dưới chân Slider (Signature CellphoneS / FPT Shop) -->
                        <div class="border-t border-slate-200/80 bg-white overflow-x-auto">
                            <div class="grid min-w-[480px] sm:min-w-0 divide-x divide-slate-100"
                                 style="grid-template-columns: repeat({{ max(1, $heroMainBanners->count()) }}, minmax(0, 1fr));"
                                 role="tablist"
                                 aria-label="Chiến dịch nổi bật">
                                @foreach($heroMainBanners as $idx => $banner)
                                    @php $tabParts = $resolveTabParts($banner); @endphp
                                    <button type="button"
                                            data-retail-tab="{{ $idx }}"
                                            onclick="window.goToRetailHero && window.goToRetailHero({{ $idx }})"
                                            class="retail-hero-tab relative overflow-hidden px-3 py-2.5 text-center transition-all cursor-pointer border-t-2 {{ $idx === 0 ? 'border-blue-600 bg-blue-50/50 text-blue-700' : 'border-transparent text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                                        <span class="block text-[11px] font-extrabold leading-tight line-clamp-1">{{ $tabParts['primary'] }}</span>
                                        @if(! empty($tabParts['secondary']))
                                            <span class="block text-[10px] font-medium opacity-80 leading-tight mt-0.5 line-clamp-1">{{ $tabParts['secondary'] }}</span>
                                        @endif
                                        @if($heroMainBanners->count() > 1)
                                            <span class="retail-tab-progress absolute bottom-0 left-0 h-0.5 bg-blue-600 transition-all"
                                                  style="width: {{ $idx === 0 ? '100%' : '0%' }}; opacity: {{ $idx === 0 ? '1' : '0' }};"></span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Cột Phải: Banner Phụ Khuyến Mãi (Hero Side Stack) -->
                    @if($hasSideColumn)
                        <div class="lg:col-span-3 grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-1 gap-3">
                            @foreach($heroSideBanners as $sideBanner)
                                @php
                                    $sideLink = $resolveBannerHref($sideBanner);
                                    $sideOverlay = $sideBanner->show_overlay ?? true;
                                @endphp
                                @if($sideLink)
                                <a href="{{ $sideLink }}"
                                   @if(! empty($sideBanner->open_in_new_tab)) target="_blank" rel="noopener noreferrer" @endif
                                @else
                                <div
                                @endif
                                   @if(! empty($sideBanner->id)) data-banner-impression="{{ $sideBanner->id }}" @endif
                                   class="group relative rounded-2xl overflow-hidden border border-slate-200/80 bg-slate-900 shadow-xs min-h-[120px] lg:min-h-0 lg:flex-1 block">
                                    <picture class="block w-full h-full">
                                        @if(! empty($sideBanner->mobile_image_url))
                                            <source media="(max-width: 639px)" srcset="{{ $sideBanner->mobile_image_url }}">
                                        @endif
                                        <img src="{{ $sideBanner->image_url }}"
                                             alt="{{ $sideBanner->alt_text ?: $sideBanner->title }}"
                                             loading="lazy"
                                             class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500 ease-out"
                                             onerror="this.src='/images/placeholder.svg'">
                                    </picture>

                                    @if($sideOverlay)
                                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/45 to-slate-900/10"></div>
                                        <div class="absolute inset-0 p-3.5 flex flex-col justify-end space-y-1">
                                            @if(! empty($sideBanner->badge_text))
                                                <span class="px-2 py-0.5 rounded-full {{ $resolveBadgeClass($sideBanner) }} text-[9px] font-black uppercase tracking-wider w-fit">
                                                    {{ $sideBanner->badge_text }}
                                                </span>
                                            @endif
                                            <div class="text-xs font-extrabold text-white leading-snug line-clamp-2 group-hover:text-blue-200 transition-colors">
                                                {{ $sideBanner->title }}
                                            </div>
                                            @if(! empty($sideBanner->subtitle))
                                                <div class="text-[10px] text-slate-300 line-clamp-1">
                                                    {{ $sideBanner->subtitle }}
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                @if($sideLink)
                                </a>
                                @else
                                </div>
                                @endif
                            @endforeach
                        </div>
                    @endif

                </div>
            </section>

        @elseif($section->key === 'quick_shortcuts' && isset($marketingShortcuts) && $marketingShortcuts->isNotEmpty())
            <!-- ==================== QUICK PROMO SHORTCUTS (CELLPHONES / TGDĐ) ==================== -->
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-3 sm:grid-cols-6 gap-3">
                    @foreach($marketingShortcuts as $shortcut)
                        @php
                            $badgeClass = match ($shortcut->badge_color) {
                                'blue' => 'bg-blue-600 text-white',
                                'amber' => 'bg-amber-400 text-slate-950',
                                'emerald' => 'bg-emerald-600 text-white',
                                'violet' => 'bg-violet-600 text-white',
                                default => 'bg-rose-600 text-white',
                            };
                        @endphp
                        <a href="{{ $shortcut->link_url }}"
                           class="group relative rounded-2xl bg-slate-50/90 hover:bg-white border border-slate-200/80 hover:border-blue-300 p-3.5 flex flex-col items-center text-center gap-2 shadow-2xs hover:shadow-md transition-all">
                            @if(! empty($shortcut->badge_text))
                                <span class="absolute -top-2 right-2 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider shadow-xs {{ $badgeClass }}">
                                    {{ $shortcut->badge_text }}
                                </span>
                            @endif
                            <div class="w-10 h-10 rounded-xl bg-white group-hover:bg-blue-600 text-blue-600 group-hover:text-white border border-slate-200/70 flex items-center justify-center text-base transition-colors shadow-2xs">
                                <i class="{{ $shortcut->icon_class ?: 'fa-solid fa-bolt' }}"></i>
                            </div>
                            <span class="text-[11px] font-bold text-slate-800 group-hover:text-blue-600 leading-tight line-clamp-2">
                                {{ $shortcut->title }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>

        @elseif($section->key === 'usp_bar')
            <!-- ==================== VALUE PROPOSITIONS (4 USPs) ==================== -->
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6 py-4 border-y border-slate-100">
                    <div class="flex items-center gap-3.5 p-2">
                        <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 text-sm shadow-2xs">
                            <i class="fa-solid fa-shield-check"></i>
                        </div>
                        <div>
                            <div class="font-bold text-slate-900 text-xs sm:text-sm">100% chính hãng</div>
                            <div class="text-[11px] text-slate-600">An tâm từ lần chạm đầu tiên</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3.5 p-2">
                        <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 text-sm shadow-2xs">
                            <i class="fa-solid fa-truck-fast"></i>
                        </div>
                        <div>
                            <div class="font-bold text-slate-900 text-xs sm:text-sm">Giao nhanh toàn quốc</div>
                            <div class="text-[11px] text-slate-600">Miễn phí với đơn từ 2 triệu</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3.5 p-2">
                        <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 text-sm shadow-2xs">
                            <i class="fa-solid fa-rotate-left"></i>
                        </div>
                        <div>
                            <div class="font-bold text-slate-900 text-xs sm:text-sm">Đổi mới 30 ngày</div>
                            <div class="text-[11px] text-slate-600">Nếu có lỗi từ nhà sản xuất</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3.5 p-2">
                        <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 text-sm shadow-2xs">
                            <i class="fa-solid fa-headset"></i>
                        </div>
                        <div>
                            <div class="font-bold text-slate-900 text-xs sm:text-sm">Tư vấn tận tâm</div>
                            <div class="text-[11px] text-slate-600">Đúng nhu cầu, đúng ngân sách</div>
                        </div>
                    </div>
                </div>
            </section>

        @elseif($section->key === 'hot_sale' && ! empty($formattedCampaigns))
            <!-- ==================== HOT SALE / FLASH SALE COUNTDOWN BLOCK ==================== -->
            @foreach($formattedCampaigns as $bundle)
                @php
                    $camp = $bundle['campaign'];
                    $campProducts = $bundle['products'];
                    $campCount = count($campProducts);
                    $campPalette = match ($camp->theme_color) {
                        'blue' => [
                            'bg' => 'from-blue-950 via-indigo-900 to-slate-900',
                            'glow1' => 'bg-cyan-400/20',
                            'glow2' => 'bg-blue-500/20',
                            'badge' => 'bg-amber-300 text-slate-950',
                            'btn' => 'bg-blue-600 hover:bg-blue-700 shadow-blue-600/25',
                            'price' => 'text-blue-700',
                            'progress_bg' => 'bg-blue-50 border-blue-200/80',
                            'progress_fill' => 'from-blue-500 to-indigo-500',
                            'progress_text' => 'text-blue-950',
                            'promo_badge' => 'bg-blue-600 text-white',
                        ],
                        'amber' => [
                            'bg' => 'from-amber-700 via-orange-600 to-rose-700',
                            'glow1' => 'bg-yellow-300/25',
                            'glow2' => 'bg-orange-400/20',
                            'badge' => 'bg-white text-orange-700',
                            'btn' => 'bg-orange-600 hover:bg-orange-700 shadow-orange-600/25',
                            'price' => 'text-orange-600',
                            'progress_bg' => 'bg-amber-50 border-amber-200/80',
                            'progress_fill' => 'from-amber-500 to-orange-500',
                            'progress_text' => 'text-amber-950',
                            'promo_badge' => 'bg-orange-600 text-white',
                        ],
                        'violet' => [
                            'bg' => 'from-violet-950 via-purple-800 to-indigo-950',
                            'glow1' => 'bg-fuchsia-400/20',
                            'glow2' => 'bg-violet-400/20',
                            'badge' => 'bg-amber-300 text-slate-950',
                            'btn' => 'bg-violet-600 hover:bg-violet-700 shadow-violet-600/25',
                            'price' => 'text-violet-700',
                            'progress_bg' => 'bg-violet-50 border-violet-200/80',
                            'progress_fill' => 'from-violet-500 to-fuchsia-500',
                            'progress_text' => 'text-violet-950',
                            'promo_badge' => 'bg-violet-600 text-white',
                        ],
                        'slate' => [
                            'bg' => 'from-slate-950 via-zinc-900 to-slate-900',
                            'glow1' => 'bg-rose-500/20',
                            'glow2' => 'bg-amber-400/15',
                            'badge' => 'bg-amber-400 text-slate-950',
                            'btn' => 'bg-rose-600 hover:bg-rose-700 shadow-rose-600/25',
                            'price' => 'text-rose-600',
                            'progress_bg' => 'bg-rose-50 border-rose-200/80',
                            'progress_fill' => 'from-rose-500 to-orange-500',
                            'progress_text' => 'text-rose-950',
                            'promo_badge' => 'bg-rose-600 text-white',
                        ],
                        default => [
                            'bg' => 'from-rose-700 via-red-600 to-orange-600',
                            'glow1' => 'bg-amber-300/25',
                            'glow2' => 'bg-rose-400/20',
                            'badge' => 'bg-amber-300 text-slate-950',
                            'btn' => 'bg-rose-600 hover:bg-rose-700 shadow-rose-600/25',
                            'price' => 'text-rose-600',
                            'progress_bg' => 'bg-rose-50 border-rose-200/80',
                            'progress_fill' => 'from-rose-500 to-orange-500',
                            'progress_text' => 'text-rose-950',
                            'promo_badge' => 'bg-rose-600 text-white',
                        ],
                    };
                    $gridLayoutClass = match ($campCount) {
                        1 => 'grid-cols-1 max-w-sm mx-auto',
                        2 => 'grid-cols-1 sm:grid-cols-2 max-w-3xl mx-auto',
                        3 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
                        default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
                    };
                    $campCategories = collect($campProducts)
                        ->filter(static fn ($item): bool => ! empty($item['category_slug']) && ! empty($item['category_name']))
                        ->pluck('category_name', 'category_slug')
                        ->unique()
                        ->all();
                @endphp
                <section id="hot-sale-campaign-{{ $camp->id }}" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="relative overflow-hidden rounded-[28px] bg-gradient-to-br {{ $campPalette['bg'] }} p-5 sm:p-7 lg:p-8 shadow-xl ring-1 ring-white/15 text-white space-y-6">
                        <div class="absolute -top-24 -right-24 w-72 h-72 rounded-full {{ $campPalette['glow1'] }} blur-3xl pointer-events-none"></div>
                        <div class="absolute -bottom-24 -left-24 w-72 h-72 rounded-full {{ $campPalette['glow2'] }} blur-3xl pointer-events-none"></div>

                        <!-- Campaign Header -->
                        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full {{ $campPalette['badge'] }} text-[10px] font-black uppercase tracking-wider shadow-xs">
                                        <i class="fa-solid fa-bolt"></i>
                                        <span>{{ $camp->badge_text ?: 'HOT SALE' }}</span>
                                    </span>
                                    <h2 class="text-xl sm:text-2xl lg:text-[28px] font-black tracking-tight text-white leading-tight">
                                        {{ $camp->name }}
                                    </h2>
                                </div>
                                @if(! empty($camp->subtitle))
                                    <p class="text-xs sm:text-sm text-white/80 max-w-2xl">{{ $camp->subtitle }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                @if($camp->expires_at)
                                    <div class="inline-flex items-center gap-2.5 bg-black/30 backdrop-blur-md px-3.5 py-2 rounded-2xl border border-white/15 shadow-xs"
                                         data-countdown-end="{{ $camp->expires_at->timezone(config('app.timezone'))->toIso8601String() }}">
                                        <span class="text-[11px] font-semibold text-white/80 hidden sm:inline">Kết thúc sau:</span>
                                        <div class="flex items-center gap-1.5 font-mono tabular-nums">
                                            <div class="flex flex-col items-center">
                                                <span class="cd-days min-w-[30px] text-center px-2 py-1 rounded-lg bg-white text-slate-950 text-xs font-black leading-none">00</span>
                                                <span class="text-[8px] font-sans font-bold uppercase tracking-wider text-white/70 mt-0.5">Ngày</span>
                                            </div>
                                            <span class="text-white/50 font-bold -mt-3">:</span>
                                            <div class="flex flex-col items-center">
                                                <span class="cd-hours min-w-[30px] text-center px-2 py-1 rounded-lg bg-white text-slate-950 text-xs font-black leading-none">00</span>
                                                <span class="text-[8px] font-sans font-bold uppercase tracking-wider text-white/70 mt-0.5">Giờ</span>
                                            </div>
                                            <span class="text-white/50 font-bold -mt-3">:</span>
                                            <div class="flex flex-col items-center">
                                                <span class="cd-mins min-w-[30px] text-center px-2 py-1 rounded-lg bg-white text-slate-950 text-xs font-black leading-none">00</span>
                                                <span class="text-[8px] font-sans font-bold uppercase tracking-wider text-white/70 mt-0.5">Phút</span>
                                            </div>
                                            <span class="text-white/50 font-bold -mt-3">:</span>
                                            <div class="flex flex-col items-center">
                                                <span class="cd-secs min-w-[30px] text-center px-2 py-1 rounded-lg bg-amber-300 text-slate-950 text-xs font-black leading-none">00</span>
                                                <span class="text-[8px] font-sans font-bold uppercase tracking-wider text-white/70 mt-0.5">Giây</span>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if(! empty($camp->link_url) && $bannerUrlChecker->isSafeUrl($camp->link_url))
                                    <a href="{{ $camp->link_url }}"
                                       class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-white text-slate-950 hover:bg-amber-300 text-xs font-extrabold shadow-xs transition-all">
                                        <span>Xem tất cả</span>
                                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                    </a>
                                @endif

                                @if($campCount > 4)
                                    <div class="flex items-center gap-1.5">
                                        <button type="button"
                                                onclick="window.prevHotSale && window.prevHotSale({{ $camp->id }})"
                                                class="w-9 h-9 rounded-full bg-white/15 hover:bg-white text-white hover:text-slate-900 border border-white/25 flex items-center justify-center transition-colors cursor-pointer"
                                                aria-label="Sản phẩm Hot Sale trước">
                                            <i class="fa-solid fa-chevron-left text-xs"></i>
                                        </button>
                                        <button type="button"
                                                onclick="window.nextHotSale && window.nextHotSale({{ $camp->id }})"
                                                class="w-9 h-9 rounded-full bg-white/15 hover:bg-white text-white hover:text-slate-900 border border-white/25 flex items-center justify-center transition-colors cursor-pointer"
                                                aria-label="Sản phẩm Hot Sale tiếp theo">
                                            <i class="fa-solid fa-chevron-right text-xs"></i>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Campaign Banner (Full visibility — never crops text or products) -->
                        @if(! empty($camp->banner_image_url) && $bannerUrlChecker->isSafeUrl($camp->banner_image_url))
                            <div class="relative z-10 rounded-2xl overflow-hidden border border-white/15 bg-black/35 shadow-lg">
                                <img src="{{ $camp->banner_image_url }}"
                                     alt=""
                                     aria-hidden="true"
                                     class="absolute inset-0 w-full h-full object-cover scale-110 blur-2xl opacity-45 pointer-events-none select-none">
                                <div class="relative flex items-center justify-center">
                                    <img src="{{ $camp->banner_image_url }}"
                                         alt="{{ $camp->name }}"
                                         class="w-full h-auto max-h-[240px] sm:max-h-[300px] object-contain mx-auto">
                                </div>
                            </div>
                        @endif

                        <!-- Category Filter Pills -->
                        @if(count($campCategories) >= 2)
                            <div class="relative z-10 flex flex-wrap items-center gap-2">
                                <button type="button"
                                        onclick="window.filterHotSaleCategory && window.filterHotSaleCategory({{ $camp->id }}, 'all', this)"
                                        class="hs-cat-tab-{{ $camp->id }} px-4 py-1.5 rounded-full text-xs font-bold bg-white text-slate-950 shadow-xs cursor-pointer transition-all">
                                    Tất cả ({{ $campCount }})
                                </button>
                                @foreach($campCategories as $cSlug => $cName)
                                    <button type="button"
                                            onclick="window.filterHotSaleCategory && window.filterHotSaleCategory({{ $camp->id }}, '{{ $cSlug }}', this)"
                                            class="hs-cat-tab-{{ $camp->id }} px-4 py-1.5 rounded-full text-xs font-semibold bg-white/10 hover:bg-white/20 text-white border border-white/15 cursor-pointer transition-all">
                                        {{ $cName }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <!-- Products Showcase -->
                        @if($campCount > 4)
                            <div id="hot-sale-slider-{{ $camp->id }}" class="relative z-10 overflow-hidden py-1" data-hs-carousel="{{ $camp->id }}">
                                <div class="flex transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] -mx-2 will-change-transform" id="hot-sale-grid-{{ $camp->id }}">
                                    @foreach($campProducts as $prod)
                                        @php
                                            $isHotSaleSoldOut = $prod['stock_limit'] && ($prod['remaining_slots'] ?? 1) === 0;
                                            $barWidth = ($prod['sold_count'] ?? 0) > 0 ? max(10, min(100, (int) ($prod['sold_percentage'] ?? 0))) : 0;
                                        @endphp
                                        <div data-hs-category="{{ $prod['category_slug'] ?? 'other' }}"
                                             data-hot-sale-card
                                             data-campaign-id="{{ $camp->id }}"
                                             data-product-id="{{ $prod['id'] }}"
                                             class="hs-card-{{ $camp->id }} hs-slide-{{ $camp->id }} w-full sm:w-1/2 lg:w-1/4 shrink-0 px-2">
                                            <div class="h-full rounded-2xl bg-white text-slate-900 p-4 shadow-lg ring-1 ring-black/5 hover:-translate-y-1 hover:shadow-xl transition-all duration-300 flex flex-col justify-between group">
                                                <div>
                                                    <div class="relative mb-3.5 rounded-xl bg-gradient-to-b from-slate-50 to-slate-100/80 border border-slate-100 p-3">
                                                        <span class="absolute top-2.5 left-2.5 z-10 px-2.5 py-0.5 rounded-full {{ $campPalette['promo_badge'] }} text-[10px] font-black uppercase tracking-wide shadow-xs">
                                                            {{ $prod['promo_badge'] }}
                                                        </span>
                                                        @if(($prod['discount_percent'] ?? 0) > 0)
                                                            <span class="absolute top-2.5 right-2.5 z-10 px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-200 text-[10px] font-black tabular-nums">
                                                                -{{ $prod['discount_percent'] }}%
                                                            </span>
                                                        @endif
                                                        <a href="{{ route('products.show', $prod['slug']) }}" class="flex items-center justify-center w-full h-44 overflow-hidden">
                                                            <img src="{{ $prod['image_url'] }}"
                                                                 alt="{{ $prod['name'] }}"
                                                                 loading="lazy"
                                                                 class="max-w-full max-h-full object-contain group-hover:scale-105 transition-transform duration-500"
                                                                 onerror="this.src='/images/placeholder.svg'">
                                                        </a>
                                                    </div>

                                                    @if(! empty($prod['category_name']))
                                                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1 truncate">{{ $prod['category_name'] }}</p>
                                                    @endif

                                                    <a href="{{ route('products.show', $prod['slug']) }}" class="block">
                                                        <h3 class="font-bold text-sm text-slate-900 group-hover:text-blue-600 line-clamp-2 leading-snug min-h-[2.5rem] mb-2 transition-colors">
                                                            {{ $prod['name'] }}
                                                        </h3>
                                                    </a>

                                                    <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 mb-3 tabular-nums">
                                                        <span class="text-lg font-black {{ $campPalette['price'] }}">{{ $prod['price_formatted'] }}</span>
                                                        @if($prod['is_on_sale'])
                                                            <span class="text-xs text-slate-400 line-through">{{ $prod['base_price_formatted'] }}</span>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="space-y-2.5 pt-2 border-t border-slate-100">
                                                    @if($prod['stock_limit'])
                                                        <div class="w-full h-5 rounded-full {{ $campPalette['progress_bg'] }} border overflow-hidden relative flex items-center justify-center">
                                                            <div data-hs-progress-bar
                                                                 class="absolute inset-y-0 left-0 bg-gradient-to-r {{ $campPalette['progress_fill'] }} rounded-full transition-all duration-500"
                                                                 style="width: {{ $barWidth }}%;"></div>
                                                            <span data-hs-sold-text
                                                                  data-sold-count="{{ $prod['sold_count'] }}"
                                                                  class="relative z-10 text-[10px] font-extrabold {{ $barWidth > 55 ? 'text-white' : $campPalette['progress_text'] }} tabular-nums inline-flex items-center gap-1">
                                                                @if(($prod['remaining_slots'] ?? 1) === 0)
                                                                    Cháy suất ưu đãi ({{ $prod['sold_count'] }}/{{ $prod['stock_limit'] }})
                                                                @else
                                                                    <i class="fa-solid fa-fire-flame-curved {{ $barWidth > 55 ? 'text-amber-200' : 'text-orange-500' }} text-[9px]"></i>
                                                                    <span>Đã bán {{ $prod['sold_count'] }}/{{ $prod['stock_limit'] }} suất</span>
                                                                @endif
                                                            </span>
                                                        </div>
                                                    @endif

                                                    <button type="button"
                                                            data-hs-buy-btn
                                                            onclick="addToCart({{ $prod['default_variant_id'] ?? $prod['id'] }}, 1)"
                                                            @disabled($isHotSaleSoldOut)
                                                            class="w-full py-2.5 px-4 rounded-xl text-xs font-extrabold transition-all shadow-sm {{ $isHotSaleSoldOut ? 'bg-slate-200 text-slate-500 cursor-not-allowed shadow-none' : $campPalette['btn'].' text-white cursor-pointer active:scale-[0.98]' }}">
                                                        {{ $isHotSaleSoldOut ? 'Đã hết suất ưu đãi' : 'Săn deal ngay +' }}
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="relative z-10 grid {{ $gridLayoutClass }} gap-4 sm:gap-5" id="hot-sale-grid-{{ $camp->id }}">
                                @foreach($campProducts as $prod)
                                    @php
                                        $isHotSaleSoldOut = $prod['stock_limit'] && ($prod['remaining_slots'] ?? 1) === 0;
                                        $barWidth = ($prod['sold_count'] ?? 0) > 0 ? max(10, min(100, (int) ($prod['sold_percentage'] ?? 0))) : 0;
                                    @endphp
                                    <div data-hs-category="{{ $prod['category_slug'] ?? 'other' }}"
                                         data-hot-sale-card
                                         data-campaign-id="{{ $camp->id }}"
                                         data-product-id="{{ $prod['id'] }}"
                                         class="hs-card-{{ $camp->id }} rounded-2xl bg-white text-slate-900 p-4 sm:p-5 shadow-lg ring-1 ring-black/5 hover:-translate-y-1 hover:shadow-xl transition-all duration-300 flex flex-col justify-between group">
                                        <div>
                                            <div class="relative mb-3.5 rounded-xl bg-gradient-to-b from-slate-50 to-slate-100/80 border border-slate-100 p-3">
                                                <span class="absolute top-2.5 left-2.5 z-10 px-2.5 py-0.5 rounded-full {{ $campPalette['promo_badge'] }} text-[10px] font-black uppercase tracking-wide shadow-xs">
                                                    {{ $prod['promo_badge'] }}
                                                </span>
                                                @if(($prod['discount_percent'] ?? 0) > 0)
                                                    <span class="absolute top-2.5 right-2.5 z-10 px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-200 text-[10px] font-black tabular-nums">
                                                        -{{ $prod['discount_percent'] }}%
                                                    </span>
                                                @endif
                                                <a href="{{ route('products.show', $prod['slug']) }}" class="flex items-center justify-center w-full h-48 overflow-hidden">
                                                    <img src="{{ $prod['image_url'] }}"
                                                         alt="{{ $prod['name'] }}"
                                                         loading="lazy"
                                                         class="max-w-full max-h-full object-contain group-hover:scale-105 transition-transform duration-500"
                                                         onerror="this.src='/images/placeholder.svg'">
                                                </a>
                                            </div>

                                            @if(! empty($prod['category_name']))
                                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1 truncate">{{ $prod['category_name'] }}</p>
                                            @endif

                                            <a href="{{ route('products.show', $prod['slug']) }}" class="block">
                                                <h3 class="font-bold text-sm text-slate-900 group-hover:text-blue-600 line-clamp-2 leading-snug min-h-[2.5rem] mb-2 transition-colors">
                                                    {{ $prod['name'] }}
                                                </h3>
                                            </a>

                                            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 mb-3 tabular-nums">
                                                <span class="text-lg font-black {{ $campPalette['price'] }}">{{ $prod['price_formatted'] }}</span>
                                                @if($prod['is_on_sale'])
                                                    <span class="text-xs text-slate-400 line-through">{{ $prod['base_price_formatted'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="space-y-2.5 pt-2 border-t border-slate-100">
                                            @if($prod['stock_limit'])
                                                <div class="w-full h-5 rounded-full {{ $campPalette['progress_bg'] }} border overflow-hidden relative flex items-center justify-center">
                                                    <div data-hs-progress-bar
                                                         class="absolute inset-y-0 left-0 bg-gradient-to-r {{ $campPalette['progress_fill'] }} rounded-full transition-all duration-500"
                                                         style="width: {{ $barWidth }}%;"></div>
                                                    <span data-hs-sold-text
                                                          data-sold-count="{{ $prod['sold_count'] }}"
                                                          class="relative z-10 text-[10px] font-extrabold {{ $barWidth > 55 ? 'text-white' : $campPalette['progress_text'] }} tabular-nums inline-flex items-center gap-1">
                                                        @if(($prod['remaining_slots'] ?? 1) === 0)
                                                            Cháy suất ưu đãi ({{ $prod['sold_count'] }}/{{ $prod['stock_limit'] }})
                                                        @else
                                                            <i class="fa-solid fa-fire-flame-curved {{ $barWidth > 55 ? 'text-amber-200' : 'text-orange-500' }} text-[9px]"></i>
                                                            <span>Đã bán {{ $prod['sold_count'] }}/{{ $prod['stock_limit'] }} suất</span>
                                                        @endif
                                                    </span>
                                                </div>
                                            @endif

                                            <button type="button"
                                                    data-hs-buy-btn
                                                    onclick="addToCart({{ $prod['default_variant_id'] ?? $prod['id'] }}, 1)"
                                                    @disabled($isHotSaleSoldOut)
                                                    class="w-full py-2.5 px-4 rounded-xl text-xs font-extrabold transition-all shadow-sm {{ $isHotSaleSoldOut ? 'bg-slate-200 text-slate-500 cursor-not-allowed shadow-none' : $campPalette['btn'].' text-white cursor-pointer active:scale-[0.98]' }}">
                                                {{ $isHotSaleSoldOut ? 'Đã hết suất ưu đãi' : 'Săn deal ngay +' }}
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach

        @elseif($section->key === 'mid_strip' && $midStripBanners->isNotEmpty())
            <!-- ==================== DẢI BANNER CHUYÊN ĐỀ & ƯU ĐÃI THANH TOÁN (MID STRIP) ==================== -->
            <section id="mid-strip-banners" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-5">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-[-0.02em]">{{ $section->title }}</h2>
                        <p class="text-xs sm:text-sm text-slate-600 mt-0.5">{{ $section->subtitle }}</p>
                    </div>

                    @if($midStripBanners->count() > 3)
                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                    onclick="window.prevMidStrip && window.prevMidStrip()"
                                    class="w-9 h-9 rounded-full bg-white border border-slate-200 hover:border-blue-300 hover:bg-blue-50 text-slate-600 hover:text-blue-600 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
                                    aria-label="Ưu đãi trước">
                                <i class="fa-solid fa-chevron-left text-xs"></i>
                            </button>
                            <button type="button"
                                    onclick="window.nextMidStrip && window.nextMidStrip()"
                                    class="w-9 h-9 rounded-full bg-white border border-slate-200 hover:border-blue-300 hover:bg-blue-50 text-slate-600 hover:text-blue-600 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
                                    aria-label="Ưu đãi tiếp theo">
                                <i class="fa-solid fa-chevron-right text-xs"></i>
                            </button>
                        </div>
                    @endif
                </div>

                @if($midStripBanners->count() <= 3)
                    @php
                        $midGridCols = match ($midStripBanners->count()) {
                            1 => 'md:grid-cols-1',
                            2 => 'md:grid-cols-2',
                            default => 'md:grid-cols-3',
                        };
                    @endphp
                    <div class="grid grid-cols-1 {{ $midGridCols }} gap-4">
                        @foreach($midStripBanners as $stripBanner)
                            @php
                                $stripLink = $resolveBannerHref($stripBanner);
                                $stripTag = $stripLink ? 'a' : 'div';
                                $stripOverlay = $stripBanner->show_overlay ?? true;
                            @endphp
                            <{{ $stripTag }} @if($stripLink) href="{{ $stripLink }}" @if(! empty($stripBanner->open_in_new_tab)) target="_blank" rel="noopener noreferrer" @endif @endif
                               @if(! empty($stripBanner->id)) data-banner-impression="{{ $stripBanner->id }}" @endif
                               class="group relative rounded-2xl overflow-hidden border border-slate-200/80 bg-slate-900 shadow-2xs hover:shadow-md transition-all aspect-[16/7] block">
                                <picture class="block w-full h-full">
                                    @if(! empty($stripBanner->mobile_image_url))
                                        <source media="(max-width: 639px)" srcset="{{ $stripBanner->mobile_image_url }}">
                                    @endif
                                    <img src="{{ $stripBanner->image_url }}"
                                         alt="{{ $stripBanner->alt_text ?: $stripBanner->title }}"
                                         loading="lazy"
                                         class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500 ease-out"
                                         onerror="this.src='/images/placeholder.svg'">
                                </picture>

                                @if($stripOverlay)
                                    <div class="absolute inset-0 bg-gradient-to-r from-slate-950/90 via-slate-900/55 to-slate-900/15"></div>
                                    <div class="absolute inset-0 p-5 flex flex-col justify-end space-y-1.5">
                                        @if(! empty($stripBanner->badge_text))
                                            <span class="px-2.5 py-0.5 rounded-full {{ $resolveBadgeClass($stripBanner) }} text-[10px] font-bold uppercase tracking-wider w-fit">
                                                {{ $stripBanner->badge_text }}
                                            </span>
                                        @endif
                                        <h3 class="text-sm sm:text-base font-black text-white leading-snug line-clamp-2">
                                            {{ $stripBanner->title }}
                                        </h3>
                                        @if(! empty($stripBanner->subtitle))
                                            <p class="text-[11px] text-slate-200 line-clamp-1">
                                                {{ $stripBanner->subtitle }}
                                            </p>
                                        @endif
                                    </div>
                                @endif
                            </{{ $stripTag }}>
                        @endforeach
                    </div>
                @else
                    <div id="mid-strip-slider" class="relative overflow-hidden py-1">
                        <div id="mid-strip-track" class="flex transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] -mx-2 will-change-transform">
                            @foreach($midStripBanners as $stripBanner)
                                @php
                                    $stripLink = $resolveBannerHref($stripBanner);
                                    $stripTag = $stripLink ? 'a' : 'div';
                                    $stripOverlay = $stripBanner->show_overlay ?? true;
                                @endphp
                                <div class="mid-strip-slide w-full sm:w-1/2 lg:w-1/3 shrink-0 px-2"
                                     @if(! empty($stripBanner->id)) data-banner-impression="{{ $stripBanner->id }}" @endif>
                                    <{{ $stripTag }} @if($stripLink) href="{{ $stripLink }}" @if(! empty($stripBanner->open_in_new_tab)) target="_blank" rel="noopener noreferrer" @endif @endif
                                       class="group relative rounded-2xl overflow-hidden border border-slate-200/80 bg-slate-900 shadow-2xs hover:shadow-md transition-all aspect-[16/7] block">
                                        <picture class="block w-full h-full">
                                            @if(! empty($stripBanner->mobile_image_url))
                                                <source media="(max-width: 639px)" srcset="{{ $stripBanner->mobile_image_url }}">
                                            @endif
                                            <img src="{{ $stripBanner->image_url }}"
                                                 alt="{{ $stripBanner->alt_text ?: $stripBanner->title }}"
                                                 loading="lazy"
                                                 class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500 ease-out"
                                                 onerror="this.src='/images/placeholder.svg'">
                                        </picture>

                                        @if($stripOverlay)
                                            <div class="absolute inset-0 bg-gradient-to-r from-slate-950/90 via-slate-900/55 to-slate-900/15"></div>
                                            <div class="absolute inset-0 p-5 flex flex-col justify-end space-y-1.5">
                                                @if(! empty($stripBanner->badge_text))
                                                    <span class="px-2.5 py-0.5 rounded-full {{ $resolveBadgeClass($stripBanner) }} text-[10px] font-bold uppercase tracking-wider w-fit">
                                                        {{ $stripBanner->badge_text }}
                                                    </span>
                                                @endif
                                                <h3 class="text-sm sm:text-base font-black text-white leading-snug line-clamp-2">
                                                    {{ $stripBanner->title }}
                                                </h3>
                                                @if(! empty($stripBanner->subtitle))
                                                    <p class="text-[11px] text-slate-200 line-clamp-1">
                                                        {{ $stripBanner->subtitle }}
                                                    </p>
                                                @endif
                                            </div>
                                        @endif
                                    </{{ $stripTag }}>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

        @elseif($section->key === 'categories_grid')
            <!-- ==================== BẠN ĐANG TÌM GÌ? (6 CATEGORIES) ==================== -->
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="mb-6">
                    <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-[-0.02em]">{{ $section->title }}</h2>
                    <p class="text-xs sm:text-sm text-slate-600 mt-0.5">{{ $section->subtitle }}</p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                    <a href="{{ route('shop.index', ['category' => 'laptop']) }}"
                       class="tilt-card group p-5 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200/80 hover:border-blue-300 shadow-2xs transition-all flex flex-col items-center text-center"
                       data-tilt>
                        <div class="w-12 h-12 rounded-xl bg-slate-50 group-hover:bg-blue-600 text-slate-600 group-hover:text-white flex items-center justify-center text-xl mb-3 transition-colors shadow-2xs">
                            <i class="fa-solid fa-laptop"></i>
                        </div>
                        <h3 class="font-bold text-xs text-slate-800 group-hover:text-blue-600 transition-colors">Máy tính xách tay</h3>
                    </a>

                    <a href="{{ route('shop.index', ['category' => 'smartphones']) }}"
                       class="tilt-card group p-5 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200/80 hover:border-blue-300 shadow-2xs transition-all flex flex-col items-center text-center"
                       data-tilt>
                        <div class="w-12 h-12 rounded-xl bg-slate-50 group-hover:bg-blue-600 text-slate-600 group-hover:text-white flex items-center justify-center text-xl mb-3 transition-colors shadow-2xs">
                            <i class="fa-solid fa-mobile-screen-button"></i>
                        </div>
                        <h3 class="font-bold text-xs text-slate-800 group-hover:text-blue-600 transition-colors">Điện thoại</h3>
                    </a>

                    <a href="{{ route('shop.index', ['category' => 'tablets']) }}"
                       class="tilt-card group p-5 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200/80 hover:border-blue-300 shadow-2xs transition-all flex flex-col items-center text-center"
                       data-tilt>
                        <div class="w-12 h-12 rounded-xl bg-slate-50 group-hover:bg-blue-600 text-slate-600 group-hover:text-white flex items-center justify-center text-xl mb-3 transition-colors shadow-2xs">
                            <i class="fa-solid fa-tablet-screen-button"></i>
                        </div>
                        <h3 class="font-bold text-xs text-slate-800 group-hover:text-blue-600 transition-colors">Máy tính bảng</h3>
                    </a>

                    <a href="{{ route('shop.index', ['category' => 'workstation-laptops']) }}"
                       class="tilt-card group p-5 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200/80 hover:border-blue-300 shadow-2xs transition-all flex flex-col items-center text-center"
                       data-tilt>
                        <div class="w-12 h-12 rounded-xl bg-slate-50 group-hover:bg-blue-600 text-slate-600 group-hover:text-white flex items-center justify-center text-xl mb-3 transition-colors shadow-2xs">
                            <i class="fa-solid fa-desktop"></i>
                        </div>
                        <h3 class="font-bold text-xs text-slate-800 group-hover:text-blue-600 transition-colors">Màn hình</h3>
                    </a>

                    <a href="{{ route('shop.index', ['category' => 'audio']) }}"
                       class="tilt-card group p-5 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200/80 hover:border-blue-300 shadow-2xs transition-all flex flex-col items-center text-center"
                       data-tilt>
                        <div class="w-12 h-12 rounded-xl bg-slate-50 group-hover:bg-blue-600 text-slate-600 group-hover:text-white flex items-center justify-center text-xl mb-3 transition-colors shadow-2xs">
                            <i class="fa-solid fa-headphones"></i>
                        </div>
                        <h3 class="font-bold text-xs text-slate-800 group-hover:text-blue-600 transition-colors">Âm thanh</h3>
                    </a>

                    <a href="{{ route('shop.index', ['category' => 'accessories']) }}"
                       class="tilt-card group p-5 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200/80 hover:border-blue-300 shadow-2xs transition-all flex flex-col items-center text-center"
                       data-tilt>
                        <div class="w-12 h-12 rounded-xl bg-slate-50 group-hover:bg-blue-600 text-slate-600 group-hover:text-white flex items-center justify-center text-xl mb-3 transition-colors shadow-2xs">
                            <i class="fa-solid fa-computer-mouse"></i>
                        </div>
                        <h3 class="font-bold text-xs text-slate-800 group-hover:text-blue-600 transition-colors">Phụ kiện</h3>
                    </a>
                </div>
            </section>

        @elseif($section->key === 'category_spotlights' && $categorySpotlights->isNotEmpty())
            <!-- ==================== BANNER NGÀNH HÀNG CHUYÊN BIỆT ==================== -->
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="mb-5">
                    <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-[-0.02em]">{{ $section->title }}</h2>
                    <p class="text-xs sm:text-sm text-slate-600 mt-0.5">{{ $section->subtitle }}</p>
                </div>

                <div class="grid grid-cols-1 {{ $categorySpotlights->count() > 1 ? 'md:grid-cols-2' : '' }} gap-4">
                    @foreach($categorySpotlights as $catBanner)
                        @php
                            $catHref = $resolveBannerHref($catBanner);
                            $catTag = $catHref ? 'a' : 'div';
                        @endphp
                        <{{ $catTag }} @if($catHref) href="{{ $catHref }}" @if(! empty($catBanner->open_in_new_tab)) target="_blank" rel="noopener noreferrer" @endif @endif
                           data-banner-impression="{{ $catBanner->id }}"
                           class="group relative rounded-3xl overflow-hidden border border-slate-200/80 bg-slate-900 shadow-sm hover:shadow-lg transition-all aspect-[21/8] block">
                            <picture class="block w-full h-full">
                                @if(! empty($catBanner->mobile_image_url))
                                    <source media="(max-width: 639px)" srcset="{{ $catBanner->mobile_image_url }}">
                                @endif
                                <img src="{{ $catBanner->image_url }}"
                                     alt="{{ $catBanner->alt_text ?: $catBanner->title }}"
                                     loading="lazy"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                     onerror="this.src='/images/placeholder.svg'">
                            </picture>
                            @if($catBanner->show_overlay)
                                <div class="absolute inset-0 bg-gradient-to-r from-slate-950/90 via-slate-900/55 to-transparent"></div>
                                <div class="absolute inset-0 p-6 sm:p-8 flex flex-col justify-center max-w-md space-y-2">
                                    @if(! empty($catBanner->badge_text))
                                        <span class="px-2.5 py-0.5 rounded-full {{ $resolveBadgeClass($catBanner) }} text-[10px] font-black uppercase tracking-wider w-fit">
                                            {{ $catBanner->badge_text }}
                                        </span>
                                    @endif
                                    <h3 class="text-base sm:text-xl font-black text-white leading-snug">{{ $catBanner->title }}</h3>
                                    @if(! empty($catBanner->subtitle))
                                        <p class="text-xs text-slate-200 line-clamp-2">{{ $catBanner->subtitle }}</p>
                                    @endif
                                    @if($catHref)
                                        <span class="text-xs font-bold text-blue-300 group-hover:text-white transition-colors pt-1">
                                            {{ $catBanner->cta_text ?: 'Khám phá ngay' }} &rarr;
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </{{ $catTag }}>
                    @endforeach
                </div>
            </section>

        @elseif($section->key === 'brand_spotlight' && $brandSpotlights->isNotEmpty())
            <!-- ==================== CHUYÊN TRANG THƯƠNG HIỆU CHÍNH HÃNG ==================== -->
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="mb-5">
                    <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-[-0.02em]">{{ $section->title }}</h2>
                    <p class="text-xs sm:text-sm text-slate-600 mt-0.5">{{ $section->subtitle }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($brandSpotlights as $brandBanner)
                        @php
                            $brandHref = $resolveBannerHref($brandBanner);
                            $brandTag = $brandHref ? 'a' : 'div';
                        @endphp
                        <{{ $brandTag }} @if($brandHref) href="{{ $brandHref }}" @if(! empty($brandBanner->open_in_new_tab)) target="_blank" rel="noopener noreferrer" @endif @endif
                           data-banner-impression="{{ $brandBanner->id }}"
                           class="group relative rounded-2xl overflow-hidden border border-slate-200/80 bg-slate-900 shadow-2xs hover:shadow-md transition-all aspect-[16/10] block">
                            <picture class="block w-full h-full">
                                @if(! empty($brandBanner->mobile_image_url))
                                    <source media="(max-width: 639px)" srcset="{{ $brandBanner->mobile_image_url }}">
                                @endif
                                <img src="{{ $brandBanner->image_url }}"
                                     alt="{{ $brandBanner->alt_text ?: $brandBanner->title }}"
                                     loading="lazy"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                     onerror="this.src='/images/placeholder.svg'">
                            </picture>
                            @if($brandBanner->show_overlay)
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/35 to-transparent"></div>
                                <div class="absolute inset-0 p-4 flex flex-col justify-end space-y-1">
                                    @if(! empty($brandBanner->badge_text))
                                        <span class="px-2 py-0.5 rounded-full {{ $resolveBadgeClass($brandBanner) }} text-[9px] font-black uppercase tracking-wider w-fit">
                                            {{ $brandBanner->badge_text }}
                                        </span>
                                    @endif
                                    <h3 class="text-sm font-black text-white leading-snug line-clamp-1">{{ $brandBanner->title }}</h3>
                                    @if(! empty($brandBanner->subtitle))
                                        <p class="text-[11px] text-slate-200 line-clamp-1">{{ $brandBanner->subtitle }}</p>
                                    @endif
                                </div>
                            @endif
                        </{{ $brandTag }}>
                    @endforeach
                </div>
            </section>

        @elseif($section->key === 'featured_tabs')
            <!-- ==================== ĐƯỢC YÊU THÍCH. ĐÁNG ĐỂ SỞ HỮU. ==================== -->
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-[-0.02em]">{{ $section->title }}</h2>
                        <p class="text-xs sm:text-sm text-slate-600 mt-0.5">{{ $section->subtitle }}</p>
                    </div>
                    <a href="{{ route('shop.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700 flex items-center gap-1 group">
                        <span>Xem tất cả sản phẩm</span>
                        <span class="text-xs group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>
                </div>

                <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none mb-6">
                    <button type="button" onclick="switchFeaturedTab('featured', this)"
                            class="tab-btn px-5 py-2 rounded-full text-xs font-bold transition-all bg-slate-900 text-white shadow-xs cursor-pointer" data-tab="featured">
                        Nổi bật
                    </button>
                    <button type="button" onclick="switchFeaturedTab('study', this)"
                            class="tab-btn px-5 py-2 rounded-full text-xs font-medium transition-all bg-slate-100 hover:bg-slate-200 text-slate-600 cursor-pointer" data-tab="study">
                        Học tập &amp; làm việc
                    </button>
                    <button type="button" onclick="switchFeaturedTab('creative', this)"
                            class="tab-btn px-5 py-2 rounded-full text-xs font-medium transition-all bg-slate-100 hover:bg-slate-200 text-slate-600 cursor-pointer" data-tab="creative">
                        Sáng tạo nội dung
                    </button>
                    <button type="button" onclick="switchFeaturedTab('entertainment', this)"
                            class="tab-btn px-5 py-2 rounded-full text-xs font-medium transition-all bg-slate-100 hover:bg-slate-200 text-slate-600 cursor-pointer" data-tab="entertainment">
                        Giải trí
                    </button>
                </div>

                <div id="featured-products-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @php
                        $badges = ['Bán chạy', 'Tiết kiệm 2 triệu', 'Giảm 15%', 'Lựa chọn của D&D'];
                        $badgeColors = [
                            'bg-blue-50 text-blue-600 border-blue-100',
                            'bg-amber-50 text-amber-700 border-amber-100',
                            'bg-orange-50 text-orange-600 border-orange-100',
                            'bg-teal-50 text-teal-700 border-teal-100',
                        ];
                    @endphp

                    @foreach($featuredProducts as $index => $product)
                        @php
                            $badgeText = $badges[$index % count($badges)];
                            $badgeColor = $badgeColors[$index % count($badgeColors)];
                            $isWishlisted = in_array($product['id'], $wishlistProductIds ?? [], true);
                        @endphp
                        <div class="tilt-card group relative rounded-2xl bg-white p-4 border border-slate-200/80 hover:border-slate-300 shadow-2xs transition-all flex flex-col justify-between" data-tilt>
                            <div class="absolute top-6 left-6 z-10">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $badgeColor }} shadow-2xs">
                                    {{ $badgeText }}
                                </span>
                            </div>

                            <button type="button"
                                    data-wishlist-btn="{{ $product['id'] }}"
                                    aria-pressed="{{ $isWishlisted ? 'true' : 'false' }}"
                                    onclick="toggleWishlist({{ $product['id'] }}, this)"
                                    class="absolute top-6 right-6 z-10 w-8 h-8 rounded-full bg-white/85 backdrop-blur-xs text-slate-400 hover:text-rose-500 hover:bg-white flex items-center justify-center shadow-xs border border-slate-200/80 transition-colors cursor-pointer"
                                    title="{{ $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}">
                                <i class="{{ $isWishlisted ? 'fa-solid text-red-500' : 'fa-regular text-slate-400' }} fa-heart text-xs"></i>
                            </button>

                            <a href="{{ route('products.show', $product['slug']) }}" class="w-full h-48 rounded-2xl bg-[#F1F5F9] overflow-hidden mb-3.5 block relative">
                                <img src="{{ $product['image_url'] }}"
                                     alt="{{ $product['name'] }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
                                     onerror="this.src='/images/placeholder.svg'">
                            </a>

                            <div class="space-y-1.5 flex-1">
                                @if(($product['reviews_count'] ?? 0) > 0)
                                    <div class="flex items-center gap-1.5 text-[11px] text-amber-500 font-semibold">
                                        <i class="fa-solid fa-star text-[10px]"></i>
                                        <span>{{ number_format((float) $product['average_rating'], 1) }} ({{ $product['reviews_count'] }} đánh giá)</span>
                                    </div>
                                @else
                                    <div class="flex items-center gap-1.5 text-[11px] text-slate-500 font-medium">
                                        <i class="fa-regular fa-star text-[10px] text-slate-400"></i>
                                        <span>Chưa có đánh giá</span>
                                    </div>
                                @endif

                                <a href="{{ route('products.show', $product['slug']) }}" class="block">
                                    <h3 class="font-bold text-sm text-slate-900 group-hover:text-blue-600 transition-colors line-clamp-1 leading-snug">
                                        {{ $product['name'] }}
                                    </h3>
                                </a>

                                <div class="text-[11px] text-slate-600 font-medium truncate">
                                    @if(! empty($product['screen_size']))
                                        <span>{{ $product['screen_size'] }}" &bull; </span>
                                    @endif
                                    @if(! empty($product['weight_grams']))
                                        <span>{{ $product['weight_grams'] < 1000 ? $product['weight_grams'].'g' : number_format($product['weight_grams']/1000, 1).'kg' }} &bull; </span>
                                    @endif
                                    <span>{{ $product['warranty_months'] > 0 ? $product['warranty_months'] . ' tháng bảo hành' : 'Không bảo hành' }}</span>
                                </div>
                            </div>

                            <div class="pt-3 mt-3 border-t border-slate-100">
                                <div class="flex items-baseline justify-between gap-2 mb-3">
                                    <div class="tabular-nums">
                                        <span class="text-sm font-extrabold text-slate-900">{{ $product['price_formatted'] }}</span>
                                        @if($product['is_on_sale'])
                                            <span class="text-[11px] text-slate-500 line-through ml-1.5">{{ $product['base_price_formatted'] }}</span>
                                        @endif
                                    </div>
                                    <span class="text-[10px] text-emerald-600 font-medium flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Còn hàng
                                    </span>
                                </div>

                                <button type="button"
                                        onclick="addToCart({{ $product['default_variant_id'] ?? $product['id'] }}, 1)"
                                        class="w-full py-2.5 px-4 rounded-full bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white text-xs font-bold transition-all text-center flex items-center justify-center gap-1.5 cursor-pointer shadow-2xs hover:shadow-xs">
                                    <span>Thêm vào giỏ</span>
                                    <span class="font-normal text-sm leading-none">+</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

        @elseif($section->key === 'ai_assistant')
            <!-- ==================== TRỢ LÝ AI (PRECISION TECH STUDIO) ==================== -->
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rounded-3xl bg-slate-950 p-8 sm:p-12 border border-slate-800 shadow-lg relative overflow-hidden">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center relative z-10">
                        <div class="lg:col-span-6 space-y-4">
                            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-500/15 text-blue-300 font-bold text-[10px] tracking-wider uppercase border border-blue-500/30">
                                <i class="fa-solid fa-microchip text-[10px]"></i>
                                <span>{{ $section->title }}</span>
                            </span>

                            <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black text-white tracking-[-0.025em] leading-tight">
                                Không rành công nghệ?<br>
                                Đã có D&amp;D hiểu bạn.
                            </h2>

                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed max-w-md">
                                Chia sẻ nhu cầu và ngân sách. Trợ lý AI sẽ giúp bạn đối chiếu cấu hình và chọn thiết bị phù hợp chỉ trong vài phút.
                            </p>

                            <div class="pt-2">
                                <button type="button"
                                        onclick="window.SmartTechAI && window.SmartTechAI.openChat();"
                                        class="px-6 py-3 rounded-full bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-md shadow-blue-600/25 transition-colors inline-flex items-center gap-2 cursor-pointer">
                                    <span>Tìm thiết bị phù hợp</span>
                                    <span class="text-xs">&rarr;</span>
                                </button>
                            </div>
                        </div>

                        <div class="lg:col-span-6">
                            <div class="rounded-2xl bg-slate-900 p-5 border border-slate-800 shadow-sm space-y-3.5 max-w-md ml-auto">
                                <div class="flex items-center gap-1.5 text-emerald-400 font-semibold text-[11px]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                    <span>Sẵn sàng tư vấn cấu hình</span>
                                </div>

                                <div class="p-3.5 rounded-2xl bg-slate-800/90 text-xs text-slate-100 font-medium border border-slate-700/60">
                                    Tôi cần máy tính học thiết kế, ngân sách 25 triệu.
                                </div>

                                <div class="p-3.5 rounded-2xl bg-slate-950 border border-slate-800 text-xs text-slate-200 space-y-2.5">
                                    <div class="flex items-start gap-2">
                                        <i class="fa-solid fa-microchip text-blue-400 text-xs mt-0.5 shrink-0"></i>
                                        <p class="text-[11px] leading-relaxed text-slate-300">
                                            Gợi ý máy có RAM từ 16GB và màn hình chuẩn màu 100% sRGB để bạn làm đồ họa mượt mà hơn.
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap gap-1.5 pt-0.5">
                                        <a href="{{ route('shop.index', ['category' => 'workstation-laptops']) }}"
                                           class="px-3 py-1 rounded-full bg-slate-800 hover:bg-blue-600 text-slate-200 hover:text-white font-medium text-[10px] border border-slate-700 transition-colors">
                                            Màn hình chuẩn màu
                                        </a>
                                        <a href="{{ route('shop.index', ['category' => 'laptop']) }}"
                                           class="px-3 py-1 rounded-full bg-slate-800 hover:bg-blue-600 text-slate-200 hover:text-white font-medium text-[10px] border border-slate-700 transition-colors">
                                            Bộ nhớ 16GB
                                        </a>
                                        <a href="{{ route('shop.index', ['weight' => 'ultralight']) }}"
                                           class="px-3 py-1 rounded-full bg-slate-800 hover:bg-blue-600 text-slate-200 hover:text-white font-medium text-[10px] border border-slate-700 transition-colors">
                                            Mỏng nhẹ
                                        </a>
                                    </div>
                                </div>

                                <div class="pt-1 text-right">
                                    <a href="{{ route('shop.index', ['category' => 'workstation-laptops']) }}" class="text-xs font-semibold text-blue-400 hover:text-blue-300 inline-flex items-center justify-end gap-1 transition-colors">
                                        <span>Khám phá 3 lựa chọn dành cho bạn</span>
                                        <span class="text-xs">&rarr;</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        @elseif($section->key === 'video_shorts' && ! empty($marketingVideos))
            <!-- ==================== VIDEO REVIEW & YOUTUBE SHORTS (CELLPHONES S-REVIEW STYLE) ==================== -->
            <section id="video-shorts-section" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-black uppercase tracking-wider">
                                <i class="fa-brands fa-youtube text-rose-600 text-xs"></i>
                                <span>SHORTS REVIEW</span>
                            </span>
                            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-[-0.02em]">{{ $section->title }}</h2>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600">{{ $section->subtitle }}</p>
                    </div>

                    <div class="flex items-center justify-between sm:justify-end gap-3">
                        @if(count($marketingVideos) > 2)
                            <div class="flex items-center gap-1.5">
                                <button type="button"
                                        onclick="window.prevVideoShort && window.prevVideoShort()"
                                        class="w-9 h-9 rounded-full bg-white border border-slate-200 hover:border-blue-300 hover:bg-blue-50 text-slate-600 hover:text-blue-600 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
                                        aria-label="Video trước">
                                    <i class="fa-solid fa-chevron-left text-xs"></i>
                                </button>
                                <button type="button"
                                        onclick="window.nextVideoShort && window.nextVideoShort()"
                                        class="w-9 h-9 rounded-full bg-white border border-slate-200 hover:border-blue-300 hover:bg-blue-50 text-slate-600 hover:text-blue-600 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
                                        aria-label="Video tiếp theo">
                                    <i class="fa-solid fa-chevron-right text-xs"></i>
                                </button>
                            </div>
                        @endif

                        <a href="{{ route('tech-corner.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700 flex items-center gap-1 group whitespace-nowrap pl-1">
                            <span>Xem tin công nghệ</span>
                            <span class="text-xs group-hover:translate-x-0.5 transition-transform">&nearr;</span>
                        </a>
                    </div>
                </div>

                <div id="video-shorts-slider" class="relative overflow-hidden py-1">
                    <div id="video-shorts-track" class="flex transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] -mx-2 will-change-transform">
                        @foreach($marketingVideos as $vIdx => $vItem)
                            <div class="video-short-slide w-1/2 sm:w-1/3 lg:w-1/5 shrink-0 px-2">
                                <div class="group rounded-2xl bg-slate-950 border border-slate-200/80 shadow-xs hover:shadow-lg transition-all overflow-hidden flex flex-col">
                                    <button type="button"
                                            onclick="window.openVideoShortModal && window.openVideoShortModal({{ $vIdx }})"
                                            class="relative aspect-[9/16] w-full overflow-hidden bg-slate-900 text-left cursor-pointer block focus:outline-hidden">
                                        <img src="{{ $vItem['thumbnail_url'] }}"
                                             alt="{{ $vItem['title'] }}"
                                             loading="lazy"
                                             class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500 ease-out"
                                             onerror="this.src='/images/placeholder.svg'">

                                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/95 via-slate-950/20 to-slate-950/25"></div>

                                        <div class="absolute top-2.5 inset-x-2.5 flex items-center justify-between gap-1.5">
                                            <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[9px] font-black uppercase tracking-wider shadow-xs">
                                                {{ $vItem['badge_text'] }}
                                            </span>
                                            @if(! empty($vItem['duration_label']))
                                                <span class="px-2 py-0.5 rounded-full bg-slate-950/75 text-white font-mono tabular-nums text-[10px] border border-white/15">
                                                    {{ $vItem['duration_label'] }}
                                                </span>
                                            @endif
                                        </div>

                                        <div class="absolute inset-0 flex items-center justify-center">
                                            <span class="w-12 h-12 rounded-full bg-white/90 group-hover:bg-blue-600 text-slate-900 group-hover:text-white flex items-center justify-center shadow-xl transition-all group-hover:scale-110">
                                                <i class="fa-solid fa-play ml-0.5 text-sm"></i>
                                            </span>
                                        </div>

                                        <div class="absolute bottom-3 inset-x-3 space-y-1">
                                            <div class="flex items-center gap-1.5 text-[10px] text-slate-300 font-semibold">
                                                <i class="fa-brands fa-youtube text-rose-500"></i>
                                                <span class="truncate">{{ $vItem['channel_name'] }}</span>
                                            </div>
                                            <h3 class="text-xs sm:text-[13px] font-extrabold text-white leading-snug line-clamp-2">
                                                {{ $vItem['title'] }}
                                            </h3>
                                        </div>
                                    </button>

                                    @if(! empty($vItem['product']))
                                        @php $vp = $vItem['product']; @endphp
                                        <a href="{{ route('products.show', $vp['slug']) }}"
                                           class="p-2.5 bg-white hover:bg-slate-50 border-t border-slate-100 flex items-center gap-2 transition-colors">
                                            <img src="{{ $vp['image_url'] }}"
                                                 alt="{{ $vp['name'] }}"
                                                 class="w-9 h-9 rounded-lg object-cover bg-slate-100 border border-slate-200/70 shrink-0"
                                                 onerror="this.src='/images/placeholder.svg'">
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[11px] font-bold text-slate-900 truncate">{{ $vp['name'] }}</div>
                                                <div class="text-[11px] font-black text-blue-600 tabular-nums">{{ $vp['price_formatted'] }}</div>
                                            </div>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

        @elseif($section->key === 'tech_corner')
            <!-- ==================== GÓC CÔNG NGHỆ ==================== -->
            <section id="tech-corner" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-[-0.02em]">{{ $section->title }}</h2>
                            <span id="tech-news-badge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-100 text-[10px] font-bold text-blue-600">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                                <span>Đang tải tin mới...</span>
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600">{{ $section->subtitle }}</p>
                    </div>

                    <div class="flex items-center justify-between sm:justify-end gap-3">
                        <div class="flex items-center gap-1.5">
                            <button type="button" id="tech-news-prev" onclick="window.prevTechNewsSlide && window.prevTechNewsSlide()"
                                    class="w-9 h-9 rounded-full bg-white border border-slate-200 hover:border-blue-300 hover:bg-blue-50 text-slate-600 hover:text-blue-600 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
                                    aria-label="Tin công nghệ trước">
                                <i class="fa-solid fa-chevron-left text-xs"></i>
                            </button>
                            <button type="button" id="tech-news-next" onclick="window.nextTechNewsSlide && window.nextTechNewsSlide()"
                                    class="w-9 h-9 rounded-full bg-white border border-slate-200 hover:border-blue-300 hover:bg-blue-50 text-slate-600 hover:text-blue-600 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
                                    aria-label="Tin công nghệ tiếp theo">
                                <i class="fa-solid fa-chevron-right text-xs"></i>
                            </button>
                        </div>

                        <a href="{{ route('tech-corner.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700 flex items-center gap-1 group whitespace-nowrap pl-1">
                            <span>Khám phá góc công nghệ</span>
                            <span class="text-xs group-hover:translate-x-0.5 transition-transform">&nearr;</span>
                        </a>
                    </div>
                </div>

                <div id="tech-news-slider" class="relative overflow-hidden py-1">
                    <div id="tech-news-track" class="flex transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] -mx-3 will-change-transform">
                        <div class="tech-news-slide w-full sm:w-1/2 lg:w-1/3 shrink-0 px-3" data-curated-slide="true">
                            <a href="{{ route('tech-corner.show', 'minimalist-workspace') }}" class="tilt-card rounded-2xl bg-white border border-slate-200/80 overflow-hidden shadow-2xs hover:shadow-md transition-all group flex flex-col h-full" data-tilt>
                                <div class="h-48 bg-[#F8FAFC] overflow-hidden relative shrink-0">
                                    <img src="{{ asset('images/blog-workspace.jpg') }}" alt="Gọn một góc bàn. Rộng một khoảng sáng tạo." class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out" onerror="this.src='/images/placeholder.svg'">
                                    <span class="absolute top-3 left-3 px-2.5 py-0.5 rounded-full bg-white/90 backdrop-blur-xs text-[10px] font-bold text-slate-700 border border-slate-200/80 shadow-2xs">Góc công nghệ D&amp;D</span>
                                </div>
                                <div class="p-5 flex-1 flex flex-col justify-between gap-3">
                                    <div class="space-y-2">
                                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">GÓC LÀM VIỆC</span>
                                        <h3 class="font-bold text-sm text-slate-900 group-hover:text-blue-600 transition-colors leading-snug line-clamp-2">Gọn một góc bàn. Rộng một khoảng sáng tạo.</h3>
                                        <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">Cách sắp xếp lại bàn làm việc tối giản với màn hình rời, bàn phím không dây và ánh sáng dịu.</p>
                                    </div>
                                    <div class="pt-2 border-t border-slate-100 text-[11px] text-slate-500 font-medium flex items-center justify-between">
                                        <span>5 phút đọc &bull; Cảm hứng mỗi ngày</span>
                                        <span>&nearr;</span>
                                    </div>
                                </div>
                            </a>
                        </div>

                        <div class="tech-news-slide w-full sm:w-1/2 lg:w-1/3 shrink-0 px-3" data-curated-slide="true">
                            <a href="{{ route('tech-corner.show', 'choosing-your-first-computer') }}" class="tilt-card rounded-2xl bg-white border border-slate-200/80 overflow-hidden shadow-2xs hover:shadow-md transition-all group flex flex-col h-full" data-tilt>
                                <div class="h-48 bg-[#F8FAFC] overflow-hidden relative shrink-0">
                                    <img src="{{ asset('images/blog-first-laptop.jpg') }}" alt="Chọn máy tính đầu tiên: Bắt đầu từ điều bạn cần." class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out" onerror="this.src='/images/placeholder.svg'">
                                    <span class="absolute top-3 left-3 px-2.5 py-0.5 rounded-full bg-white/90 backdrop-blur-xs text-[10px] font-bold text-slate-700 border border-slate-200/80 shadow-2xs">Góc công nghệ D&amp;D</span>
                                </div>
                                <div class="p-5 flex-1 flex flex-col justify-between gap-3">
                                    <div class="space-y-2">
                                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">TƯ VẤN CHỌN MUA</span>
                                        <h3 class="font-bold text-sm text-slate-900 group-hover:text-blue-600 transition-colors leading-snug line-clamp-2">Chọn máy tính đầu tiên: Bắt đầu từ điều bạn cần.</h3>
                                        <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">Xác định đúng nhu cầu học tập, di chuyển hay đồ họa để chọn đúng máy ngay từ đầu.</p>
                                    </div>
                                    <div class="pt-2 border-t border-slate-100 text-[11px] text-slate-500 font-medium flex items-center justify-between">
                                        <span>7 phút đọc &bull; Hướng dẫn chọn mua</span>
                                        <span>&nearr;</span>
                                    </div>
                                </div>
                            </a>
                        </div>

                        <div class="tech-news-slide w-full sm:w-1/2 lg:w-1/3 shrink-0 px-3" data-curated-slide="true">
                            <a href="{{ route('tech-corner.show', 'everyday-battery-care') }}" class="tilt-card rounded-2xl bg-white border border-slate-200/80 overflow-hidden shadow-2xs hover:shadow-md transition-all group flex flex-col h-full" data-tilt>
                                <div class="h-48 bg-[#F8FAFC] overflow-hidden relative shrink-0">
                                    <img src="{{ asset('images/blog-battery-habits.jpg') }}" alt="Pin bền hơn từ những thói quen nhỏ mỗi ngày." class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out" onerror="this.src='/images/placeholder.svg'">
                                    <span class="absolute top-3 left-3 px-2.5 py-0.5 rounded-full bg-white/90 backdrop-blur-xs text-[10px] font-bold text-slate-700 border border-slate-200/80 shadow-2xs">Góc công nghệ D&amp;D</span>
                                </div>
                                <div class="p-5 flex-1 flex flex-col justify-between gap-3">
                                    <div class="space-y-2">
                                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">MẸO HAY MỖI NGÀY</span>
                                        <h3 class="font-bold text-sm text-slate-900 group-hover:text-blue-600 transition-colors leading-snug line-clamp-2">Pin bền hơn từ những thói quen nhỏ mỗi ngày.</h3>
                                        <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">Những mẹo sạc và bảo vệ pin đơn giản giúp thiết bị duy trì hiệu năng lâu dài.</p>
                                    </div>
                                    <div class="pt-2 border-t border-slate-100 text-[11px] text-slate-500 font-medium flex items-center justify-between">
                                        <span>4 phút đọc &bull; Sử dụng thông minh</span>
                                        <span>&nearr;</span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <div id="tech-news-dots" class="flex items-center justify-center gap-2 mt-5" role="tablist" aria-label="Trang tin công nghệ"></div>
            </section>

        @elseif($section->key === 'newsletter')
            <!-- ==================== NEWSLETTER ==================== -->
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rounded-3xl bg-[#F8FAFC] border border-slate-200/70 p-8 sm:p-10 flex flex-col md:flex-row items-center justify-between gap-6 shadow-2xs">
                    <div class="space-y-1 text-center md:text-left">
                        <h3 class="text-lg font-bold text-slate-900 tracking-tight">{{ $section->title }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600">{{ $section->subtitle }}</p>
                    </div>

                    <div class="w-full md:w-auto max-w-md shrink-0">
                        <form onsubmit="event.preventDefault(); window.showToast('Cảm ơn bạn đã đăng ký nhận tin từ D&D.!'); this.reset();" class="flex flex-col sm:flex-row gap-2">
                            <input type="email" placeholder="Địa chỉ thư điện tử của bạn" required
                                   class="px-5 py-3 rounded-full bg-white border border-slate-200 text-slate-800 placeholder-slate-500 text-xs focus:outline-hidden focus:border-blue-500 w-full sm:w-64 shadow-2xs">
                            <button type="submit"
                                    class="px-6 py-3 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-colors whitespace-nowrap shadow-xs cursor-pointer flex items-center justify-center gap-1.5">
                                <span>Đăng ký nhận tin</span>
                                <span class="text-xs">&rarr;</span>
                            </button>
                        </form>
                        <p class="text-[11px] text-slate-500 mt-2 text-center md:text-left">Bằng việc đăng ký, bạn đồng ý với Chính sách bảo mật của D&amp;D</p>
                    </div>
                </div>
            </section>
        @endif
    @endforeach
</div>

@if(! empty($marketingVideos))
    <!-- ==================== IN-PAGE VIDEO SHORTS PLAYER MODAL (CELLPHONES STYLE) ==================== -->
    <div id="video-short-modal"
         onclick="if (event.target === this && window.closeVideoShortModal) window.closeVideoShortModal()"
         class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-xs">
        <div class="w-full max-w-4xl rounded-3xl bg-slate-950 border border-slate-800 shadow-2xl overflow-hidden grid grid-cols-1 md:grid-cols-12">
            <!-- Left Adaptive Player (9:16 Shorts or 16:9 Landscape) -->
            <div id="video-short-frame-wrap" class="md:col-span-7 bg-black flex items-center justify-center relative">
                <iframe id="video-short-iframe"
                        src=""
                        title="Video Review D&D"
                        class="w-full aspect-[9/16] max-h-[560px] border-0"
                        allow="autoplay; accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen></iframe>
            </div>

            <!-- Right Details & Attached Product Panel -->
            <div class="md:col-span-5 p-5 sm:p-6 flex flex-col justify-between bg-slate-950 text-white border-t md:border-t-0 md:border-l border-slate-800 space-y-5">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span id="video-modal-badge" class="px-2.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-black uppercase tracking-wider">
                            SHORTS
                        </span>
                        <button type="button"
                                onclick="window.closeVideoShortModal && window.closeVideoShortModal()"
                                class="w-8 h-8 rounded-full bg-slate-900 hover:bg-slate-800 text-slate-300 hover:text-white flex items-center justify-center cursor-pointer"
                                aria-label="Đóng trình phát video">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div id="video-modal-channel" class="text-xs font-semibold text-blue-400 flex items-center gap-1.5">
                        <i class="fa-brands fa-youtube text-rose-500"></i>
                        <span>D&amp;D Review</span>
                    </div>

                    <h3 id="video-modal-title" class="text-base sm:text-lg font-extrabold text-white leading-snug"></h3>

                    <!-- Navigation between videos inside modal -->
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button type="button"
                                onclick="window.switchModalVideo && window.switchModalVideo(-1)"
                                class="px-3 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-slate-200 cursor-pointer flex items-center gap-1.5">
                            <i class="fa-solid fa-chevron-left text-[10px]"></i>
                            <span>Video trước</span>
                        </button>
                        <button type="button"
                                onclick="window.switchModalVideo && window.switchModalVideo(1)"
                                class="px-3 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-slate-200 cursor-pointer flex items-center gap-1.5">
                            <span>Video kế</span>
                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        </button>
                        <a id="video-modal-external-link"
                           href="#"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="px-3 py-1.5 rounded-full bg-slate-900 hover:bg-rose-600/90 border border-slate-800 text-xs font-semibold text-slate-200 hover:text-white inline-flex items-center gap-1.5 transition-colors">
                            <i class="fa-brands fa-youtube text-rose-500"></i>
                            <span>Mở trên YouTube</span>
                        </a>
                    </div>
                </div>

                <!-- Tagged Product Box -->
                <div id="video-modal-product-box" class="hidden rounded-2xl bg-slate-900 border border-slate-800 p-4 space-y-3">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Sản phẩm xuất hiện trong video</span>
                    <div class="flex items-center gap-3">
                        <img id="video-modal-product-img" src="/images/placeholder.svg" alt="Sản phẩm"
                             class="w-14 h-14 rounded-xl object-cover bg-white shrink-0"
                             onerror="this.src='/images/placeholder.svg'">
                        <div class="min-w-0 flex-1">
                            <div id="video-modal-product-name" class="text-xs font-bold text-white line-clamp-2"></div>
                            <div id="video-modal-product-price" class="text-sm font-black text-blue-400 tabular-nums mt-0.5"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <a id="video-modal-product-link" href="#"
                           class="py-2 px-3 rounded-full bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold text-center transition-colors">
                            Xem chi tiết
                        </a>
                        <button type="button" id="video-modal-product-cart"
                                class="py-2 px-3 rounded-full bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold text-center transition-colors cursor-pointer">
                            Thêm vào giỏ +
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

@push('scripts')
@php
    $videoShortsPayload = $marketingVideos ?? [];
@endphp
<script>
    // ==================== VIDEO REVIEW & YOUTUBE SHORTS CAROUSEL + PLAYER ====================
    (function initVideoShortsSection() {
        const items = @json($videoShortsPayload);
        const track = document.getElementById('video-shorts-track');
        const modal = document.getElementById('video-short-modal');
        const iframe = document.getElementById('video-short-iframe');
        const badgeEl = document.getElementById('video-modal-badge');
        const channelEl = document.getElementById('video-modal-channel');
        const titleEl = document.getElementById('video-modal-title');
        const externalEl = document.getElementById('video-modal-external-link');
        const prodBox = document.getElementById('video-modal-product-box');
        const prodImg = document.getElementById('video-modal-product-img');
        const prodName = document.getElementById('video-modal-product-name');
        const prodPrice = document.getElementById('video-modal-product-price');
        const prodLink = document.getElementById('video-modal-product-link');
        const prodCart = document.getElementById('video-modal-product-cart');

        let carouselIdx = 0;
        let activeVideoIdx = 0;
        const trackedVideoIds = new Set();

        function getPerView() {
            const w = window.innerWidth;
            if (w >= 1024) return 5;
            if (w >= 640) return 3;
            return 2;
        }

        function updateTrack() {
            if (!track) return;
            const total = track.querySelectorAll('.video-short-slide').length;
            const perView = getPerView();
            const maxIdx = Math.max(0, total - perView);
            if (carouselIdx > maxIdx) carouselIdx = maxIdx;
            if (carouselIdx < 0) carouselIdx = 0;
            const shiftPct = (carouselIdx * 100) / perView;
            track.style.transform = `translate3d(-${shiftPct}%, 0, 0)`;
        }

        window.nextVideoShort = () => {
            if (!track) return;
            const total = track.querySelectorAll('.video-short-slide').length;
            const maxIdx = Math.max(0, total - getPerView());
            carouselIdx = carouselIdx >= maxIdx ? 0 : carouselIdx + 1;
            updateTrack();
        };

        window.prevVideoShort = () => {
            if (!track) return;
            const total = track.querySelectorAll('.video-short-slide').length;
            const maxIdx = Math.max(0, total - getPerView());
            carouselIdx = carouselIdx <= 0 ? maxIdx : carouselIdx - 1;
            updateTrack();
        };

        window.addEventListener('resize', updateTrack);

        function loadVideoIntoModal(index) {
            if (!Array.isArray(items) || items.length === 0 || !modal || !iframe) return;
            activeVideoIdx = ((index % items.length) + items.length) % items.length;
            const video = items[activeVideoIdx];
            if (!video) return;

            iframe.className = video.is_short
                ? 'w-full max-w-[340px] aspect-[9/16] max-h-[560px] border-0 mx-auto'
                : 'w-full aspect-video max-h-[460px] border-0';
            iframe.src = `${video.embed_url}&autoplay=1`;
            if (externalEl) externalEl.href = video.video_url || `https://www.youtube.com/watch?v=${encodeURIComponent(video.youtube_id || '')}`;
            if (badgeEl) badgeEl.textContent = video.badge_text || 'SHORTS';
            if (channelEl) {
                const span = channelEl.querySelector('span');
                if (span) span.textContent = video.channel_name || 'D&D Review';
            }
            if (titleEl) titleEl.textContent = video.title || '';

            if (prodBox && video.product) {
                if (prodImg) prodImg.src = video.product.image_url || '/images/placeholder.svg';
                if (prodName) prodName.textContent = video.product.name || '';
                if (prodPrice) prodPrice.textContent = video.product.price_formatted || '';
                if (prodLink) prodLink.href = `/products/${encodeURIComponent(video.product.slug || '')}`;
                if (prodCart) {
                    const variantId = video.product.default_variant_id || video.product.id;
                    prodCart.onclick = () => window.addToCart && window.addToCart(variantId, 1);
                }
                prodBox.classList.remove('hidden');
            } else if (prodBox) {
                prodBox.classList.add('hidden');
            }

            if (video.id && !trackedVideoIds.has(video.id)) {
                trackedVideoIds.add(video.id);
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                fetch(`/marketing/videos/${video.id}/view`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                }).catch(() => {});
            }
        }

        window.openVideoShortModal = (index) => {
            if (!modal) return;
            loadVideoIntoModal(index);
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        };

        window.switchModalVideo = (delta) => {
            loadVideoIntoModal(activeVideoIdx + delta);
        };

        window.closeVideoShortModal = () => {
            if (!modal || !iframe) return;
            modal.classList.add('hidden');
            iframe.src = '';
            document.body.classList.remove('overflow-hidden');
        };

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                window.closeVideoShortModal();
            }
        });
    })();
</script>
<script>
    // ==================== HOT SALE CATEGORY FILTER & CAROUSEL ====================
    const hsCarouselState = {};

    function getHotSalePerView() {
        const w = window.innerWidth;
        if (w >= 1024) return 4;
        if (w >= 640) return 2;
        return 1;
    }

    function updateHotSaleCarousel(campaignId) {
        const track = document.getElementById('hot-sale-grid-' + campaignId);
        const slider = document.getElementById('hot-sale-slider-' + campaignId);
        if (!track || !slider) return;

        const visibleSlides = Array.from(track.querySelectorAll('.hs-slide-' + campaignId))
            .filter((el) => !el.classList.contains('hidden'));
        const perView = getHotSalePerView();
        const maxIdx = Math.max(0, visibleSlides.length - perView);
        let idx = hsCarouselState[campaignId] || 0;
        if (idx > maxIdx) idx = maxIdx;
        if (idx < 0) idx = 0;
        hsCarouselState[campaignId] = idx;

        const shiftPct = (idx * 100) / perView;
        track.style.transform = `translate3d(-${shiftPct}%, 0, 0)`;
    }

    window.nextHotSale = function(campaignId) {
        const track = document.getElementById('hot-sale-grid-' + campaignId);
        if (!track) return;
        const visibleCount = Array.from(track.querySelectorAll('.hs-slide-' + campaignId))
            .filter((el) => !el.classList.contains('hidden')).length;
        const maxIdx = Math.max(0, visibleCount - getHotSalePerView());
        const current = hsCarouselState[campaignId] || 0;
        hsCarouselState[campaignId] = current >= maxIdx ? 0 : current + 1;
        updateHotSaleCarousel(campaignId);
    };

    window.prevHotSale = function(campaignId) {
        const track = document.getElementById('hot-sale-grid-' + campaignId);
        if (!track) return;
        const visibleCount = Array.from(track.querySelectorAll('.hs-slide-' + campaignId))
            .filter((el) => !el.classList.contains('hidden')).length;
        const maxIdx = Math.max(0, visibleCount - getHotSalePerView());
        const current = hsCarouselState[campaignId] || 0;
        hsCarouselState[campaignId] = current <= 0 ? maxIdx : current - 1;
        updateHotSaleCarousel(campaignId);
    };

    window.addEventListener('resize', () => {
        document.querySelectorAll('[data-hs-carousel]').forEach((el) => {
            const cid = el.getAttribute('data-hs-carousel');
            if (cid) updateHotSaleCarousel(cid);
        });
    });

    window.filterHotSaleCategory = function(campaignId, slug, btn) {
        document.querySelectorAll('.hs-cat-tab-' + campaignId).forEach((el) => {
            el.className = 'hs-cat-tab-' + campaignId + ' px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white/15 hover:bg-white/25 text-white cursor-pointer';
        });
        if (btn) {
            btn.className = 'hs-cat-tab-' + campaignId + ' px-3.5 py-1.5 rounded-full text-xs font-bold bg-white text-slate-900 shadow-xs cursor-pointer';
        }
        document.querySelectorAll('.hs-card-' + campaignId).forEach((card) => {
            if (slug === 'all' || card.getAttribute('data-hs-category') === slug) {
                card.classList.remove('hidden');
            } else {
                card.classList.add('hidden');
            }
        });
        hsCarouselState[campaignId] = 0;
        updateHotSaleCarousel(campaignId);
    };

    // ==================== FLASH SALE REALTIME COUNTDOWN ====================
    (function initHotSaleCountdowns() {
        const boxes = document.querySelectorAll('[data-countdown-end]');
        if (boxes.length === 0) return;

        function pad(n) {
            return String(Math.max(0, n)).padStart(2, '0');
        }

        function updateAll() {
            const now = Date.now();
            boxes.forEach((box) => {
                const target = Date.parse(box.getAttribute('data-countdown-end') || '');
                if (Number.isNaN(target)) return;
                const diff = Math.max(0, Math.floor((target - now) / 1000));
                const days = Math.floor(diff / 86400);
                const hours = Math.floor((diff % 86400) / 3600);
                const mins = Math.floor((diff % 3600) / 60);
                const secs = diff % 60;

                const dEl = box.querySelector('.cd-days');
                const hEl = box.querySelector('.cd-hours');
                const mEl = box.querySelector('.cd-mins');
                const sEl = box.querySelector('.cd-secs');

                if (dEl) dEl.textContent = pad(days);
                if (hEl) hEl.textContent = pad(hours);
                if (mEl) mEl.textContent = pad(mins);
                if (sEl) sEl.textContent = pad(secs);
            });
        }

        updateAll();
        setInterval(updateAll, 1000);
    })();

    // ==================== HOT SALE REALTIME SOLD COUNT SYNC ====================
    (function initHotSaleRealtimeSync() {
        const cards = document.querySelectorAll('[data-hot-sale-card]');
        if (cards.length === 0) return;

        let isFetching = false;

        async function refreshHotSaleStats() {
            if (isFetching || document.visibilityState === 'hidden') return;
            isFetching = true;
            try {
                const response = await fetch('/api/campaigns/live-stats', {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                if (!response.ok) return;
                const payload = await response.json();
                const campaigns = payload.campaigns || {};

                cards.forEach((card) => {
                    const campId = card.getAttribute('data-campaign-id');
                    const prodId = card.getAttribute('data-product-id');
                    const stat = campaigns[campId] && campaigns[campId][prodId];
                    if (!stat) return;

                    const bar = card.querySelector('[data-hs-progress-bar]');
                    const soldEl = card.querySelector('[data-hs-sold-text]');
                    const buyBtn = card.querySelector('[data-hs-buy-btn]');

                    if (bar) {
                        const pct = Number(stat.sold_count) > 0
                            ? Math.max(10, Math.min(100, Number(stat.sold_percentage) || 0))
                            : 0;
                        bar.style.width = `${pct}%`;
                    }

                    if (soldEl && stat.stock_limit !== null) {
                        const prevSold = Number(soldEl.getAttribute('data-sold-count') || 0);
                        soldEl.setAttribute('data-sold-count', String(stat.sold_count));

                        if (stat.is_sold_out) {
                            soldEl.innerHTML = `Cháy suất ưu đãi (${stat.sold_count}/${stat.stock_limit})`;
                        } else {
                            soldEl.innerHTML = `<i class="fa-solid fa-fire-flame-curved text-orange-600 text-[9px]"></i><span>Đã bán ${stat.sold_count}/${stat.stock_limit} suất</span>`;
                        }

                        if (prevSold !== stat.sold_count) {
                            soldEl.classList.add('scale-105', 'transition-transform');
                            setTimeout(() => soldEl.classList.remove('scale-105'), 600);
                        }
                    }

                    if (buyBtn) {
                        if (stat.is_sold_out) {
                            buyBtn.disabled = true;
                            buyBtn.textContent = 'Đã hết suất ưu đãi';
                            buyBtn.className = 'w-full py-2 px-4 rounded-full text-xs font-bold transition-colors bg-slate-200 text-slate-500 cursor-not-allowed';
                        } else {
                            buyBtn.disabled = false;
                            buyBtn.textContent = 'Săn deal ngay +';
                            buyBtn.className = 'w-full py-2 px-4 rounded-full text-xs font-bold transition-colors bg-rose-600 hover:bg-rose-700 text-white cursor-pointer';
                        }
                    }
                });
            } catch (_) {
                // Bỏ qua lỗi mạng tạm thời, sẽ tự thử lại ở chu kỳ sau
            } finally {
                isFetching = false;
            }
        }

        setInterval(refreshHotSaleStats, 5000);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                refreshHotSaleStats();
            }
        });
        window.addEventListener('pageshow', refreshHotSaleStats);
    })();

    // ==================== RETAIL HERO SLIDER (TAB BAR SYNCED) ====================
    (function initRetailHeroSlider() {
        const slider = document.getElementById('retail-hero-slider');
        const track = document.getElementById('retail-hero-track');
        if (!slider || !track) return;

        const slides = track.querySelectorAll('.retail-hero-slide');
        const tabs = document.querySelectorAll('.retail-hero-tab');
        if (slides.length <= 1) return;

        let currentIndex = 0;
        let autoplayTimer = null;

        function updateTabs(index) {
            tabs.forEach((tab, i) => {
                const prog = tab.querySelector('.retail-tab-progress');
                if (i === index) {
                    tab.className = 'retail-hero-tab relative overflow-hidden px-3 py-2.5 text-center transition-all cursor-pointer border-t-2 border-blue-600 bg-blue-50/50 text-blue-700';
                    if (prog) {
                        prog.style.transition = 'none';
                        prog.style.width = '0%';
                        prog.style.opacity = '1';
                        void prog.offsetWidth;
                        prog.style.transition = 'width 5200ms linear';
                        prog.style.width = '100%';
                    }
                } else {
                    tab.className = 'retail-hero-tab relative overflow-hidden px-3 py-2.5 text-center transition-all cursor-pointer border-t-2 border-transparent text-slate-500 hover:bg-slate-50 hover:text-slate-800';
                    if (prog) {
                        prog.style.transition = 'none';
                        prog.style.width = '0%';
                        prog.style.opacity = '0';
                    }
                }
            });
        }

        function goTo(index, resetTimer = true) {
            currentIndex = ((index % slides.length) + slides.length) % slides.length;
            track.style.transform = `translate3d(-${currentIndex * 100}%, 0, 0)`;
            updateTabs(currentIndex);
            if (resetTimer) {
                startAutoplay();
            }
        }

        function stopAutoplay() {
            if (autoplayTimer) {
                clearInterval(autoplayTimer);
                autoplayTimer = null;
            }
        }

        function startAutoplay() {
            stopAutoplay();
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            autoplayTimer = setInterval(() => {
                goTo(currentIndex + 1, false);
            }, 5200);
        }

        window.goToRetailHero = (idx) => goTo(idx, true);
        window.nextRetailHero = () => goTo(currentIndex + 1, true);
        window.prevRetailHero = () => goTo(currentIndex - 1, true);

        slider.addEventListener('mouseenter', stopAutoplay);
        slider.addEventListener('mouseleave', startAutoplay);

        let touchStartX = 0;
        slider.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0]?.screenX || 0;
            stopAutoplay();
        }, { passive: true });
        slider.addEventListener('touchend', (e) => {
            const diff = touchStartX - (e.changedTouches[0]?.screenX || 0);
            if (Math.abs(diff) > 45) {
                if (diff > 0) {
                    window.nextRetailHero();
                } else {
                    window.prevRetailHero();
                }
            } else {
                startAutoplay();
            }
        }, { passive: true });

        updateTabs(0);
        startAutoplay();
    })();

    // ==================== MID STRIP PROMO CAROUSEL (> 3 BANNERS) ====================
    (function initMidStripSlider() {
        const slider = document.getElementById('mid-strip-slider');
        const track = document.getElementById('mid-strip-track');
        if (!slider || !track) return;

        const slides = track.querySelectorAll('.mid-strip-slide');
        let currentIndex = 0;

        function getPerView() {
            if (window.innerWidth >= 1024) return 3;
            if (window.innerWidth >= 640) return 2;
            return 1;
        }

        function getMaxIndex() {
            return Math.max(0, slides.length - getPerView());
        }

        function updatePosition() {
            const maxIdx = getMaxIndex();
            if (currentIndex > maxIdx) currentIndex = maxIdx;
            const shiftPct = (currentIndex * 100) / getPerView();
            track.style.transform = `translate3d(-${shiftPct}%, 0, 0)`;
        }

        window.nextMidStrip = () => {
            const maxIdx = getMaxIndex();
            currentIndex = currentIndex >= maxIdx ? 0 : currentIndex + 1;
            updatePosition();
        };

        window.prevMidStrip = () => {
            const maxIdx = getMaxIndex();
            currentIndex = currentIndex <= 0 ? maxIdx : currentIndex - 1;
            updatePosition();
        };

        window.addEventListener('resize', updatePosition);
    })();

    // ==================== TECH NEWS API CAROUSEL SLIDER ====================
    (function initTechNewsSlider() {
        const slider = document.getElementById('tech-news-slider');
        const track = document.getElementById('tech-news-track');
        const dotsWrap = document.getElementById('tech-news-dots');
        const badgeEl = document.getElementById('tech-news-badge');
        if (!slider || !track) return;

        const esc = window.escapeHtml || ((val) => String(val ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m])));
        const isSafeUrl = (u) => typeof u === 'string' && (/^https?:\/\//i.test(u) || u.startsWith('/'));

        let currentIndex = 0;
        let autoplayTimer = null;

        function getPerView() {
            const w = window.innerWidth;
            if (w >= 1024) return 3;
            if (w >= 640) return 2;
            return 1;
        }

        function getSlideCount() {
            return track.querySelectorAll('.tech-news-slide').length;
        }

        function getMaxIndex() {
            return Math.max(0, getSlideCount() - getPerView());
        }

        function renderDots() {
            if (!dotsWrap) return;
            const perView = getPerView();
            const total = getSlideCount();
            const pages = Math.max(1, Math.ceil(total / perView));
            const maxIdx = getMaxIndex();

            if (pages <= 1) {
                dotsWrap.innerHTML = '';
                return;
            }

            const activePage = currentIndex >= maxIdx ? pages - 1 : Math.floor(currentIndex / perView);

            dotsWrap.innerHTML = Array.from({ length: pages }, (_, p) => {
                const isActive = p === activePage;
                return `<button type="button" data-tech-page="${p}" aria-label="Trang tin ${p + 1}" class="h-2 rounded-full transition-all cursor-pointer ${isActive ? 'w-6 bg-blue-600' : 'w-2 bg-slate-300 hover:bg-slate-400'}"></button>`;
            }).join('');

            dotsWrap.querySelectorAll('[data-tech-page]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const page = parseInt(btn.getAttribute('data-tech-page'), 10) || 0;
                    goTo(Math.min(page * getPerView(), getMaxIndex()), true);
                });
            });
        }

        function updatePosition() {
            const perView = getPerView();
            const maxIdx = getMaxIndex();
            if (currentIndex > maxIdx) {
                currentIndex = maxIdx;
            }
            const shiftPct = (currentIndex * 100) / perView;
            track.style.transform = `translate3d(-${shiftPct}%, 0, 0)`;
            renderDots();
        }

        function goTo(index, resetTimer = true) {
            const maxIdx = getMaxIndex();
            if (maxIdx <= 0) {
                currentIndex = 0;
                updatePosition();
                return;
            }
            if (index > maxIdx) {
                currentIndex = 0;
            } else if (index < 0) {
                currentIndex = maxIdx;
            } else {
                currentIndex = index;
            }
            updatePosition();
            if (resetTimer) {
                startNewsAutoplay();
            }
        }

        function stopNewsAutoplay() {
            if (autoplayTimer) {
                clearInterval(autoplayTimer);
                autoplayTimer = null;
            }
        }

        function startNewsAutoplay() {
            stopNewsAutoplay();
            if (getMaxIndex() <= 0 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            autoplayTimer = setInterval(() => {
                goTo(currentIndex + 1, false);
            }, 5500);
        }

        window.nextTechNewsSlide = () => goTo(currentIndex + 1, true);
        window.prevTechNewsSlide = () => goTo(currentIndex - 1, true);

        slider.addEventListener('mouseenter', stopNewsAutoplay);
        slider.addEventListener('mouseleave', startNewsAutoplay);

        let touchStartX = 0;
        slider.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0]?.screenX || 0;
            stopNewsAutoplay();
        }, { passive: true });
        slider.addEventListener('touchend', (e) => {
            const diff = touchStartX - (e.changedTouches[0]?.screenX || 0);
            if (Math.abs(diff) > 45) {
                if (diff > 0) {
                    window.nextTechNewsSlide();
                } else {
                    window.prevTechNewsSlide();
                }
            } else {
                startNewsAutoplay();
            }
        }, { passive: true });

        window.addEventListener('resize', updatePosition);

        function buildNewsSlideHtml(item) {
            const safeUrl = isSafeUrl(item.url) ? esc(item.url) : '#tech-corner';
            const safeImg = isSafeUrl(item.image) ? esc(item.image) : '/images/blog-workspace.jpg';
            const safeTitle = esc(item.title);
            const safeExcerpt = esc(item.excerpt);
            const safeCategory = esc(item.category_label || 'TIN CÔNG NGHỆ');
            const safeSource = esc(item.source || 'Tin công nghệ');
            const safeDate = esc(item.published_at || 'Vừa cập nhật');
            const externalAttrs = item.is_external ? ' target="_blank" rel="noopener noreferrer"' : '';

            return `
                <div class="tech-news-slide w-full sm:w-1/2 lg:w-1/3 shrink-0 px-3">
                    <a href="${safeUrl}"${externalAttrs} class="tilt-card rounded-2xl bg-white border border-slate-200/80 overflow-hidden shadow-2xs hover:shadow-md transition-all group flex flex-col h-full" data-tilt>
                        <div class="h-48 bg-[#F8FAFC] overflow-hidden relative shrink-0">
                            <img src="${safeImg}" alt="${safeTitle}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out" onerror="this.src='/images/blog-workspace.jpg'">
                            <span class="absolute top-3 left-3 px-2.5 py-0.5 rounded-full bg-slate-900/80 backdrop-blur-xs text-[10px] font-bold text-white shadow-2xs">${safeSource}</span>
                        </div>
                        <div class="p-5 flex-1 flex flex-col justify-between gap-3">
                            <div class="space-y-2">
                                <span class="text-[10px] font-bold text-blue-600/85 uppercase tracking-wider block">${safeCategory}</span>
                                <h3 class="font-bold text-sm text-slate-900 group-hover:text-blue-600 transition-colors leading-snug line-clamp-2">${safeTitle}</h3>
                                <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed">${safeExcerpt}</p>
                            </div>
                            <div class="pt-2 border-t border-slate-100 text-[11px] text-slate-500 font-medium flex items-center justify-between">
                                <span>${safeDate}</span>
                                <span>&nearr;</span>
                            </div>
                        </div>
                    </a>
                </div>
            `;
        }

        updatePosition();

        fetch('/api/tech-news?limit=9', {
            headers: { Accept: 'application/json' },
        })
            .then((res) => (res.ok ? res.json() : null))
            .then((data) => {
                if (!data || !data.success || !Array.isArray(data.items) || data.items.length === 0) {
                    if (badgeEl) {
                        badgeEl.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span><span>Góc công nghệ D&amp;D</span>';
                    }
                    return;
                }

                if (data.source === 'live') {
                    const liveHtml = data.items.map(buildNewsSlideHtml).join('');
                    const curatedNodes = Array.from(track.querySelectorAll('[data-curated-slide="true"]'));
                    const curatedHtml = curatedNodes.map((el) => el.outerHTML).join('');
                    track.innerHTML = liveHtml + curatedHtml;

                    if (badgeEl) {
                        const firstSource = esc(data.items[0]?.source || 'API Tin công nghệ');
                        badgeEl.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200/80 text-[10px] font-bold text-emerald-700';
                        badgeEl.innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span><span>Live • ${firstSource}</span>`;
                    }
                } else if (badgeEl) {
                    badgeEl.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span><span>Góc công nghệ D&amp;D</span>';
                }

                currentIndex = 0;
                updatePosition();
                startNewsAutoplay();
                if (window.initTiltEffects) {
                    window.initTiltEffects();
                }
            })
            .catch(() => {
                if (badgeEl) {
                    badgeEl.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span><span>Góc công nghệ D&amp;D</span>';
                }
            });
    })();

    // ==================== FEATURED PRODUCTS TAB SWITCHER ====================
    async function switchFeaturedTab(tabName, btn) {
        document.querySelectorAll('.tab-btn').forEach(b => {
            b.className = 'tab-btn px-5 py-2 rounded-full text-xs font-medium transition-all bg-slate-100 hover:bg-slate-200 text-slate-600 cursor-pointer';
        });
        btn.className = 'tab-btn px-5 py-2 rounded-full text-xs font-bold transition-all bg-slate-900 text-white shadow-xs cursor-pointer';

        const grid = document.getElementById('featured-products-grid');
        grid.innerHTML = Array(4).fill(0).map(() => `
        <div class="rounded-2xl bg-white p-4 border border-slate-200/80 animate-pulse space-y-3">
            <div class="w-full h-44 bg-slate-100 rounded-2xl"></div>
            <div class="h-3 bg-slate-100 rounded-sm w-1/3"></div>
            <div class="h-4 bg-slate-100 rounded-sm w-3/4"></div>
            <div class="h-4 bg-slate-100 rounded-sm w-1/2"></div>
        </div>
    `).join('');

        const badges = ['Bán chạy', 'Tiết kiệm 2 triệu', 'Giảm 15%', 'Lựa chọn của D&D'];
        const badgeColors = [
            'bg-blue-50 text-blue-600 border-blue-100',
            'bg-amber-50 text-amber-700 border-amber-100',
            'bg-orange-50 text-orange-600 border-orange-100',
            'bg-teal-50 text-teal-700 border-teal-100',
        ];

        try {
            const res = await fetch(`/api/products/featured-tabs?tab=${encodeURIComponent(tabName)}`);
            const data = await res.json();

            if (data.success && data.products) {
                const wishlistIds = window.__wishlistProductIds || [];
                const esc = window.escapeHtml || ((val) => String(val ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m])));
                grid.innerHTML = data.products.map((p, idx) => {
                    const pid = parseInt(p.id, 10) || 0;
                    const variantId = parseInt(p.default_variant_id || p.id, 10) || 0;
                    const isWishlisted = wishlistIds.includes(pid);
                    const safeSlug = encodeURIComponent(String(p.slug || ''));
                    const safeName = esc(p.name);
                    const safeImg = esc(p.image_url || '/images/placeholder.svg');
                    const safePrice = esc(p.price_formatted);
                    const safeBasePrice = esc(p.base_price_formatted);
                    return `
                    <div class="tilt-card group relative rounded-2xl bg-white p-4 border border-slate-200/80 hover:border-slate-300 shadow-2xs transition-all flex flex-col justify-between" data-tilt>
                        <div class="absolute top-6 left-6 z-10">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border ${badgeColors[idx % badgeColors.length]} shadow-2xs">
                                ${badges[idx % badges.length]}
                            </span>
                        </div>

                        <button type="button" data-wishlist-btn="${pid}" aria-pressed="${isWishlisted ? 'true' : 'false'}" onclick="toggleWishlist(${pid}, this)"
                            class="absolute top-6 right-6 z-10 w-8 h-8 rounded-full bg-white/85 backdrop-blur-xs text-slate-400 hover:text-rose-500 hover:bg-white flex items-center justify-center shadow-xs border border-slate-200/80 transition-colors cursor-pointer"
                            title="${isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích'}">
                            <i class="${isWishlisted ? 'fa-solid text-red-500' : 'fa-regular text-slate-400'} fa-heart text-xs"></i>
                        </button>

                        <a href="/products/${safeSlug}" class="w-full h-48 rounded-2xl bg-[#F1F5F9] overflow-hidden mb-3.5 block relative">
                            <img src="${safeImg}" alt="${safeName}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out" onerror="this.src='/images/placeholder.svg'">
                        </a>

                        <div class="space-y-1.5 flex-1">
                            ${(p.reviews_count || 0) > 0 ? `
                            <div class="flex items-center gap-1.5 text-[11px] text-amber-500 font-semibold">
                                <i class="fa-solid fa-star text-[10px]"></i>
                                <span>${Number(p.average_rating || 0).toFixed(1)} (${p.reviews_count} đánh giá)</span>
                            </div>` : `
                            <div class="flex items-center gap-1.5 text-[11px] text-slate-500 font-medium">
                                <i class="fa-regular fa-star text-[10px] text-slate-400"></i>
                                <span>Chưa có đánh giá</span>
                            </div>`}

                            <a href="/products/${safeSlug}" class="block">
                                <h3 class="font-bold text-sm text-slate-900 group-hover:text-blue-600 transition-colors line-clamp-1 leading-snug">${safeName}</h3>
                            </a>

                            <div class="text-[11px] text-slate-600 font-medium truncate">
                                ${p.screen_size ? `<span>${esc(p.screen_size)}" &bull; </span>` : ''}
                                ${p.weight_grams ? `<span>${p.weight_grams < 1000 ? esc(p.weight_grams) + 'g' : (Number(p.weight_grams)/1000).toFixed(1) + 'kg'} &bull; </span>` : ''}
                                <span>${p.warranty_months > 0 ? `${parseInt(p.warranty_months, 10)} tháng bảo hành` : 'Không bảo hành'}</span>
                            </div>
                        </div>

                        <div class="pt-3 mt-3 border-t border-slate-100">
                            <div class="flex items-baseline justify-between gap-2 mb-3">
                                <div class="tabular-nums">
                                    <span class="text-sm font-extrabold text-slate-900">${safePrice}</span>
                                    ${p.is_on_sale ? `<span class="text-[11px] text-slate-500 line-through ml-1.5">${safeBasePrice}</span>` : ''}
                                </div>
                                <span class="text-[10px] text-emerald-600 font-medium flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Còn hàng
                                </span>
                            </div>

                            <button type="button" onclick="addToCart(${variantId}, 1)"
                                class="w-full py-2.5 px-4 rounded-full bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white text-xs font-bold transition-all text-center flex items-center justify-center gap-1.5 cursor-pointer shadow-2xs hover:shadow-xs">
                                <span>Thêm vào giỏ</span>
                                <span class="font-normal text-sm leading-none">+</span>
                            </button>
                        </div>
                    </div>
                `;
                }).join('');

                if (window.syncWishlistButtons) window.syncWishlistButtons();
                if (window.initTiltEffects) window.initTiltEffects();
            }
        } catch (e) {
            console.error('Lỗi khi chuyển tab sản phẩm:', e);
        }
    }
</script>
@endpush
@endsection
