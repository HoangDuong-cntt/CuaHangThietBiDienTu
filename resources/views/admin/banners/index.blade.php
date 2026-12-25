@extends('layouts.admin')

@section('title', 'Quản lý Banner & Tiếp thị')

@section('content')
@php
    $canReorder = $placement !== '' && $search === '' && $status === '' && $schedule === '' && $banners->currentPage() === 1 && $banners->count() > 1;
    $defaultCreatePlacement = $placement !== '' ? $placement : \App\Models\Banner::PLACEMENT_HERO_MAIN;
@endphp

<div class="space-y-6" x-data="bannerManager({
    storeUrl: '{{ route('admin.banners.store') }}',
    reorderUrl: '{{ route('admin.banners.reorder') }}',
    csrfToken: '{{ csrf_token() }}',
    defaultPlacement: '{{ $defaultCreatePlacement }}',
    nextSortOrder: {{ (int) $stats['next_sort_order'] }},
    canReorder: {{ $canReorder ? 'true' : 'false' }}
})" @keydown.escape.window="modalOpen = false; lightboxOpen = false; showPlacementMap = false; showMediaGallery = false">

    <!-- Page Header & Sub-Navigation -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 flex flex-wrap items-center gap-2.5">
                <span>Quản lý Banner &amp; Tiếp thị Trang chủ</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                    RETAIL MARKETING SUITE • 8 PLACEMENTS
                </span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Cấu hình banner 8 vị trí, ảnh riêng Mobile/Desktop, lịch chạy UTC+7, đính kèm Voucher và đo lường CTR.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" @click="showPlacementMap = !showPlacementMap"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold shadow-2xs transition-colors cursor-pointer">
                <i class="fa-solid fa-map-location-dot text-blue-500"></i>
                <span x-text="showPlacementMap ? 'Ẩn sơ đồ vị trí' : 'Sơ đồ vị trí trang chủ'"></span>
            </button>

            <a href="{{ route('admin.marketing.campaigns.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition-colors">
                <i class="fa-solid fa-bolt"></i>
                <span>Hot Sale</span>
            </a>

            <a href="{{ route('admin.marketing.homepage.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-violet-50 hover:bg-violet-100 text-violet-700 border border-violet-200 text-xs font-semibold transition-colors">
                <i class="fa-solid fa-sliders"></i>
                <span>Bố cục &amp; Lối tắt</span>
            </a>

            <a href="{{ route('admin.marketing.videos.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-slate-900 hover:bg-blue-600 text-white text-xs font-semibold transition-colors">
                <i class="fa-solid fa-play"></i>
                <span>Video Shorts</span>
            </a>

            <a href="{{ route('home') }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold shadow-2xs transition-colors">
                <i class="fa-solid fa-arrow-up-right-from-square text-[11px] text-slate-400"></i>
                <span>Xem trang chủ</span>
            </a>

            <button @click="openCreate()" type="button"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Thêm Banner mới</span>
            </button>
        </div>
    </div>

    <!-- Collapsible Visual Placement Map -->
    <div x-show="showPlacementMap" x-cloak x-transition class="p-4 rounded-2xl bg-slate-900 text-white border border-slate-800 shadow-lg space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
                <i class="fa-solid fa-layer-group text-blue-400"></i>
                <span>Sơ đồ vị trí hiển thị thực tế (Bấm vào từng ô để lọc nhanh)</span>
            </span>
            <span class="text-[11px] text-slate-400">Bố cục banner trang chủ</span>
        </div>
        <div class="grid grid-cols-12 gap-2 text-[11px] font-semibold text-center">
            <a href="{{ route('admin.banners.index', ['placement' => 'top_bar']) }}"
               class="col-span-12 py-2 px-3 rounded-lg bg-rose-600/90 hover:bg-rose-500 transition-colors flex items-center justify-center gap-2">
                <span>TOP BAR — Thanh thông báo đầu trang ({{ $stats['top_bar'] ?? 0 }})</span>
            </a>
            <div class="col-span-3 rounded-lg bg-slate-800 border border-slate-700 p-3 flex items-center justify-center text-slate-400">
                Mega Sidebar Danh mục
            </div>
            <a href="{{ route('admin.banners.index', ['placement' => 'hero_main']) }}"
               class="col-span-6 rounded-lg bg-blue-600/85 hover:bg-blue-500 p-4 flex flex-col items-center justify-center gap-1 transition-colors">
                <span>HERO MAIN — Slider chính kèm Tab</span>
                <span class="text-[10px] text-blue-100">{{ $stats['hero_main'] ?? 0 }} banner</span>
            </a>
            <a href="{{ route('admin.banners.index', ['placement' => 'hero_side']) }}"
               class="col-span-3 rounded-lg bg-indigo-600/85 hover:bg-indigo-500 p-4 flex flex-col items-center justify-center gap-1 transition-colors">
                <span>HERO SIDE — 3 ô phải</span>
                <span class="text-[10px] text-indigo-100">{{ $stats['hero_side'] ?? 0 }} banner</span>
            </a>
            <a href="{{ route('admin.banners.index', ['placement' => 'mid_strip']) }}"
               class="col-span-12 py-2.5 px-3 rounded-lg bg-amber-500/85 hover:bg-amber-500 text-slate-950 transition-colors">
                MID STRIP — Dải banner chuyên đề &amp; ưu đãi thanh toán ({{ $stats['mid_strip'] ?? 0 }})
            </a>
            <a href="{{ route('admin.banners.index', ['placement' => 'category_banner']) }}"
               class="col-span-6 py-2.5 px-3 rounded-lg bg-emerald-600/85 hover:bg-emerald-500 transition-colors">
                CATEGORY BANNER — Ngành hàng &amp; /shop ({{ $stats['category_banner'] ?? 0 }})
            </a>
            <a href="{{ route('admin.banners.index', ['placement' => 'brand_spotlight']) }}"
               class="col-span-6 py-2.5 px-3 rounded-lg bg-cyan-600/85 hover:bg-cyan-500 transition-colors">
                BRAND SPOTLIGHT — Chuyên trang thương hiệu ({{ $stats['brand_spotlight'] ?? 0 }})
            </a>
            <a href="{{ route('admin.banners.index', ['placement' => 'popup']) }}"
               class="col-span-6 py-2 px-3 rounded-lg bg-purple-600/85 hover:bg-purple-500 transition-colors">
                POPUP MODAL — Bật giữa trang ({{ $stats['popup'] ?? 0 }})
            </a>
            <a href="{{ route('admin.banners.index', ['placement' => 'floating_corner']) }}"
               class="col-span-6 py-2 px-3 rounded-lg bg-slate-700 hover:bg-slate-600 transition-colors">
                FLOATING CORNER — Widget góc dưới trái ({{ $stats['floating_corner'] ?? 0 }})
            </a>
            <a href="{{ route('admin.banners.index', ['placement' => 'side_left']) }}"
               class="col-span-6 py-2 px-3 rounded-lg bg-teal-600/85 hover:bg-teal-500 transition-colors">
                SIDE LEFT — Banner dọc lề trái ({{ $stats['side_left'] ?? 0 }})
            </a>
            <a href="{{ route('admin.banners.index', ['placement' => 'side_right']) }}"
               class="col-span-6 py-2 px-3 rounded-lg bg-sky-600/85 hover:bg-sky-500 transition-colors">
                SIDE RIGHT — Banner dọc lề phải ({{ $stats['side_right'] ?? 0 }})
            </a>
        </div>
    </div>

    <!-- KPI Metric Cards Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <span class="text-[11px] font-medium text-slate-500">Tổng Banner &amp; Trạng thái</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold text-slate-900 font-mono">{{ $stats['total'] }}</span>
                <span class="text-xs text-emerald-600 font-semibold">{{ $stats['live'] }} đang chạy thực tế</span>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <span class="text-[11px] font-medium text-amber-600 flex items-center gap-1.5">
                <i class="fa-regular fa-calendar-check"></i>
                <span>Lịch phát sóng (UTC+7)</span>
            </span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold text-amber-600 font-mono">{{ $stats['scheduled'] }}</span>
                <span class="text-xs text-slate-400">chờ chạy &bull; {{ $stats['expired'] }} hết hạn</span>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <span class="text-[11px] font-medium text-blue-600 flex items-center gap-1.5">
                <i class="fa-regular fa-eye"></i>
                <span>Tổng lượt hiển thị / Click</span>
            </span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold text-blue-600 font-mono">{{ number_format($stats['total_impressions']) }}</span>
                <span class="text-xs text-slate-500 font-mono">{{ number_format($stats['total_clicks']) }} click</span>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <span class="text-[11px] font-medium text-emerald-600 flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-pointer"></i>
                <span>Tỷ lệ nhấp trung bình (CTR)</span>
            </span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold text-emerald-600 font-mono">{{ number_format($stats['avg_ctr'], 2) }}%</span>
                <span class="text-xs text-slate-400">hiệu suất tiếp thị</span>
            </div>
        </div>
    </div>

    <!-- Placement Tabs (All 8 Retail Placements) -->
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.banners.index', array_filter(['search' => $search, 'status' => $status, 'schedule' => $schedule])) }}"
           class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all border {{ $placement === '' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' }}">
            Tất cả ({{ $stats['total'] }})
        </a>
        @foreach($placementLabels as $key => $label)
            <a href="{{ route('admin.banners.index', array_filter(['placement' => $key, 'search' => $search, 'status' => $status, 'schedule' => $schedule])) }}"
               class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all border {{ $placement === $key ? 'bg-blue-600 text-white border-blue-600 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:border-blue-300 hover:text-blue-600' }}">
                {{ $label }} ({{ $stats[$key] ?? 0 }})
            </a>
        @endforeach
    </div>

    <!-- Filter, Search & Bulk Actions Toolbar -->
    <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-xs space-y-3">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.banners.index') }}" class="flex-1 w-full flex flex-col sm:flex-row items-center gap-2.5">
                @if($placement !== '')
                    <input type="hidden" name="placement" value="{{ $placement }}">
                @endif

                <div class="relative flex-1 w-full">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Tìm theo tiêu đề, nhãn tab, mô tả hoặc link đích..."
                           class="w-full pl-9 pr-3 py-2 rounded-lg bg-white border border-slate-300 text-slate-800 text-xs placeholder:text-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                </div>

                <select name="status"
                        class="w-full sm:w-40 px-3 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs focus:outline-none focus:border-blue-500">
                    <option value="">Bật / Tắt</option>
                    <option value="active" @selected($status === 'active')>Đang bật</option>
                    <option value="inactive" @selected($status === 'inactive')>Đang tạm ẩn</option>
                </select>

                <select name="schedule"
                        class="w-full sm:w-44 px-3 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs focus:outline-none focus:border-blue-500">
                    <option value="">Mọi lịch chạy</option>
                    <option value="live" @selected($schedule === 'live')>Đang chạy thực tế</option>
                    <option value="scheduled" @selected($schedule === 'scheduled')>Chờ tới lịch chạy</option>
                    <option value="expired" @selected($schedule === 'expired')>Đã hết hạn lịch</option>
                    <option value="inactive" @selected($schedule === 'inactive')>Đang tạm ẩn</option>
                </select>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <button type="submit"
                            class="flex-1 sm:flex-none px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition-colors cursor-pointer">
                        Lọc
                    </button>

                    @if($search !== '' || $status !== '' || $schedule !== '' || $placement !== '')
                        <a href="{{ route('admin.banners.index') }}"
                           class="px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold transition-colors">
                            Đặt lại
                        </a>
                    @endif
                </div>
            </form>

            <div class="flex items-center gap-2 text-[11px]">
                @if($canReorder)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-100 font-medium">
                        <i class="fa-solid fa-grip-vertical text-blue-500"></i>
                        <span>Kéo thả các hàng để sắp xếp vị trí này</span>
                    </span>
                @elseif($placement === '')
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-600 border border-slate-200 font-medium">
                        <i class="fa-solid fa-layer-group"></i>
                        <span>Chọn 1 tab vị trí ở trên để kéo thả thứ tự</span>
                    </span>
                @elseif($search !== '' || $status !== '' || $schedule !== '')
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 font-medium">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>Xóa bộ lọc tìm kiếm để kéo thả sắp xếp</span>
                    </span>
                @endif

                <span x-show="reorderMessage" x-cloak
                      :class="reorderError ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
                      class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border font-semibold">
                    <span x-text="reorderMessage"></span>
                </span>
            </div>
        </div>

        <!-- Bulk Action Bar -->
        <div x-show="selectedIds.length > 0" x-cloak class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs font-semibold text-blue-700">
                Đã chọn <span class="font-mono font-bold" x-text="selectedIds.length"></span> banner
            </div>
            <form method="POST" action="{{ route('admin.banners.bulk-action') }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <template x-for="id in selectedIds" :key="id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <button type="submit" name="action" value="activate"
                        class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold cursor-pointer">
                    Bật hiển thị
                </button>
                <button type="submit" name="action" value="deactivate"
                        class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-xs font-semibold cursor-pointer">
                    Tạm ẩn
                </button>
                <button type="submit" name="action" value="delete"
                        data-confirm="Các banner đã chọn sẽ bị xóa vĩnh viễn."
                        data-confirm-title="Xóa các banner đã chọn?"
                        data-confirm-button="Xóa tất cả"
                        class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold cursor-pointer">
                    Xóa hàng loạt
                </button>
            </form>
        </div>
    </div>

    <!-- Banner List Table -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-3 w-10 text-center">
                            <input type="checkbox" @change="toggleSelectAll($event)" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                        </th>
                        <th class="py-3 px-3 w-16 text-center">Vị trí</th>
                        <th class="py-3 px-4 w-52">Ảnh xem trước</th>
                        <th class="py-3 px-4">Chiến dịch, Vị trí &amp; Lịch chạy</th>
                        <th class="py-3 px-3 w-36 text-center">Hiệu quả (CTR)</th>
                        <th class="py-3 px-3 w-32 text-center">Trạng thái</th>
                        <th class="py-3 px-4 w-48 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody id="banner-sortable-body" class="divide-y divide-slate-100 text-xs">
                    @forelse($banners as $banner)
                        @php
                            $scheduleState = $banner->scheduleState();
                            $placementBadgeClass = match ($banner->placement) {
                                \App\Models\Banner::PLACEMENT_TOP_BAR => 'bg-rose-50 text-rose-700 border-rose-200',
                                \App\Models\Banner::PLACEMENT_HERO_SIDE => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                \App\Models\Banner::PLACEMENT_MID_STRIP => 'bg-amber-50 text-amber-700 border-amber-200',
                                \App\Models\Banner::PLACEMENT_CATEGORY_BANNER => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                \App\Models\Banner::PLACEMENT_BRAND_SPOTLIGHT => 'bg-cyan-50 text-cyan-700 border-cyan-200',
                                \App\Models\Banner::PLACEMENT_POPUP => 'bg-purple-50 text-purple-700 border-purple-200',
                                \App\Models\Banner::PLACEMENT_FLOATING_CORNER => 'bg-slate-100 text-slate-700 border-slate-300',
                                \App\Models\Banner::PLACEMENT_SIDE_LEFT => 'bg-teal-50 text-teal-700 border-teal-200',
                                \App\Models\Banner::PLACEMENT_SIDE_RIGHT => 'bg-sky-50 text-sky-700 border-sky-200',
                                default => 'bg-blue-50 text-blue-700 border-blue-200',
                            };
                            $bannerPayload = [
                                'id' => $banner->id,
                                'placement' => $banner->placement,
                                'category_id' => $banner->category_id,
                                'coupon_id' => $banner->coupon_id,
                                'title' => $banner->title,
                                'alt_text' => $banner->alt_text,
                                'tab_label' => $banner->tab_label,
                                'badge_text' => $banner->badge_text,
                                'subtitle' => $banner->subtitle,
                                'image_url' => $banner->image_url,
                                'mobile_image_url' => $banner->mobile_image_url,
                                'link_url' => $banner->link_url,
                                'open_in_new_tab' => (bool) $banner->open_in_new_tab,
                                'cta_text' => $banner->cta_text,
                                'sort_order' => $banner->sort_order,
                                'show_overlay' => (bool) $banner->show_overlay,
                                'theme_preset' => $banner->theme_preset ?: 'default',
                                'bg_color' => $banner->bg_color,
                                'text_color' => $banner->text_color,
                                'is_active' => (bool) $banner->is_active,
                                'starts_at_local' => $banner->starts_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i') ?? '',
                                'expires_at_local' => $banner->expires_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i') ?? '',
                                'display_delay_seconds' => $banner->display_delay_seconds ?? 2,
                                'popup_frequency' => $banner->popup_frequency ?: 'once_per_day',
                                'popup_scope' => $banner->popup_scope ?: 'home',
                            ];
                        @endphp
                        <tr data-banner-id="{{ $banner->id }}"
                            @if($canReorder)
                                draggable="true"
                                @dragstart="onDragStart($event, {{ $banner->id }})"
                                @dragover.prevent="onDragOver($event, {{ $banner->id }})"
                                @dragleave="onDragLeave($event)"
                                @drop.prevent="onDrop($event, {{ $banner->id }})"
                                @dragend="onDragEnd()"
                            @endif
                            :class="{
                                'opacity-50 bg-blue-50/60': draggingId === {{ $banner->id }},
                                'ring-2 ring-inset ring-blue-400 bg-blue-50/40': dragOverId === {{ $banner->id }} && draggingId !== {{ $banner->id }}
                            }"
                            class="hover:bg-slate-50/70 transition-colors">

                            <td class="py-3.5 px-3 text-center">
                                <input type="checkbox"
                                       value="{{ $banner->id }}"
                                       @change="toggleSelect({{ $banner->id }})"
                                       :checked="selectedIds.includes({{ $banner->id }})"
                                       class="banner-row-checkbox rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                            </td>

                            <!-- Sort Order & Drag Handle -->
                            <td class="py-3.5 px-3 text-center">
                                <div class="inline-flex flex-col items-center gap-1 {{ $canReorder ? 'cursor-grab active:cursor-grabbing' : '' }}">
                                    @if($canReorder)
                                        <i class="fa-solid fa-grip-vertical text-slate-300 hover:text-slate-500 text-xs"></i>
                                    @endif
                                    <span class="banner-sort-badge inline-flex items-center justify-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono font-bold text-[11px] border border-slate-200">
                                        #{{ $banner->sort_order }}
                                    </span>
                                </div>
                            </td>

                            <!-- Thumbnail Preview -->
                            <td class="py-3.5 px-4">
                                <button type="button"
                                        @click="openLightbox('{{ e($banner->image_url) }}', '{{ e($banner->title) }}')"
                                        class="group relative block w-44 aspect-[16/6] rounded-xl overflow-hidden bg-slate-100 border border-slate-200 shadow-2xs cursor-zoom-in">
                                    <img src="{{ $banner->image_url }}"
                                         alt="{{ $banner->alt_text ?: $banner->title }}"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                         onerror="this.src='/images/placeholder.svg'">
                                    <div class="absolute bottom-1.5 left-1.5 flex items-center gap-1">
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $banner->show_overlay ? 'bg-slate-900/80 text-white' : 'bg-emerald-600/90 text-white' }}">
                                            {{ $banner->show_overlay ? 'Có chữ phủ' : 'Ảnh nguyên bản' }}
                                        </span>
                                        @if($banner->mobile_image_url)
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-blue-600/90 text-white" title="Có ảnh riêng cho Mobile">
                                                Mobile
                                            </span>
                                        @endif
                                    </div>
                                </button>
                            </td>

                            <!-- Title, Placement, Badge, Tab Label & Link -->
                            <td class="py-3.5 px-4">
                                <div class="space-y-1.5 max-w-xl">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $placementBadgeClass }}">
                                            {{ $placementLabels[$banner->placement] ?? $banner->placement }}
                                        </span>

                                        @if($banner->badge_text)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-rose-50 text-rose-700 border border-rose-200">
                                                {{ $banner->badge_text }}
                                            </span>
                                        @endif

                                        @if($banner->category)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <i class="fa-solid fa-folder text-[9px]"></i>
                                                {{ $banner->category->name }}
                                            </span>
                                        @endif

                                        @if($banner->coupon)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                <i class="fa-solid fa-ticket text-[9px]"></i>
                                                {{ $banner->coupon->code }}
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="font-bold text-slate-900 text-sm leading-snug">
                                        {{ $banner->title }}
                                    </h3>

                                    @if($banner->tab_label)
                                        <div class="text-[11px] text-slate-600">
                                            <span class="font-semibold text-slate-500">Tab slider:</span>
                                            <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-semibold text-slate-800">{{ $banner->tab_label }}</span>
                                        </div>
                                    @endif

                                    @if($banner->subtitle)
                                        <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed">
                                            {{ $banner->subtitle }}
                                        </p>
                                    @endif

                                    <div class="flex flex-wrap items-center gap-3 text-[11px] pt-0.5">
                                        @if($banner->link_url)
                                            <a href="{{ $banner->link_url }}" target="_blank" rel="noopener"
                                               class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-700 font-mono truncate max-w-xs">
                                                <i class="fa-solid fa-link text-[10px]"></i>
                                                <span class="truncate">{{ $banner->link_url }}</span>
                                            </a>
                                        @endif

                                        @if($banner->starts_at || $banner->expires_at)
                                            <span class="inline-flex items-center gap-1 text-slate-500 font-mono text-[10px]">
                                                <i class="fa-regular fa-clock"></i>
                                                <span>
                                                    {{ $banner->starts_at?->timezone(config('app.timezone'))->format('d/m H:i') ?? 'Ngay' }}
                                                    &rarr;
                                                    {{ $banner->expires_at?->timezone(config('app.timezone'))->format('d/m H:i') ?? 'Vô hạn' }}
                                                </span>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- CTR & Analytics -->
                            <td class="py-3.5 px-3 text-center">
                                <div class="inline-flex flex-col items-center gap-1">
                                    <div class="text-[11px] font-mono text-slate-700">
                                        <span class="font-bold">{{ number_format($banner->impressions_count ?? 0) }}</span>
                                        <span class="text-slate-400">view</span>
                                        &bull;
                                        <span class="font-bold text-blue-600">{{ number_format($banner->clicks_count ?? 0) }}</span>
                                        <span class="text-slate-400">click</span>
                                    </div>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-mono font-bold {{ $banner->ctrPercent() >= 2 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                        CTR {{ number_format($banner->ctrPercent(), 2) }}%
                                    </span>
                                    @if(($banner->impressions_count ?? 0) > 0 || ($banner->clicks_count ?? 0) > 0)
                                        <form action="{{ route('admin.banners.reset-metrics', $banner) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="text-[10px] text-slate-400 hover:text-rose-600 underline cursor-pointer">
                                                Đặt lại số liệu
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>

                            <!-- Active & Schedule Status -->
                            <td class="py-3.5 px-3 text-center">
                                <div class="flex flex-col items-center gap-1.5">
                                    <form action="{{ route('admin.banners.toggle-status', $banner) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                                title="Bấm để {{ $banner->is_active ? 'tạm ẩn' : 'hiển thị' }}"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-colors cursor-pointer {{ $banner->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $banner->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            <span>{{ $banner->is_active ? 'Hiển thị' : 'Tạm ẩn' }}</span>
                                        </button>
                                    </form>

                                    @if($scheduleState === 'live')
                                        <span class="text-[10px] font-semibold text-emerald-600">Đang phát sóng</span>
                                        @if($banner->expires_at && $banner->expires_at->gt(now()) && $banner->expires_at->lte(now()->copy()->addHours(48)))
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                Sắp hết hạn
                                            </span>
                                        @endif
                                    @elseif($scheduleState === 'scheduled')
                                        <span class="text-[10px] font-semibold text-amber-600">Chờ tới lịch chạy</span>
                                    @elseif($scheduleState === 'expired')
                                        <span class="text-[10px] font-semibold text-rose-600">Đã hết hạn lịch</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Action Buttons -->
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <button type="button"
                                            @click='openEdit(@json($bannerPayload))'
                                            title="Chỉnh sửa"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-blue-50 hover:border-blue-200 text-slate-700 hover:text-blue-700 text-xs font-semibold transition-colors cursor-pointer">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                        <span>Sửa</span>
                                    </button>

                                    <form action="{{ route('admin.banners.duplicate', $banner) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                                title="Nhân bản banner"
                                                class="inline-flex items-center justify-center p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 hover:text-slate-900 text-xs transition-colors cursor-pointer">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.banners.destroy', $banner) }}"
                                          method="POST"
                                          data-confirm="Banner [{{ $banner->title }}] sẽ bị xóa vĩnh viễn."
                                          data-confirm-title="Xóa banner?"
                                          data-confirm-button="Xóa">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                title="Xóa banner"
                                                class="inline-flex items-center justify-center p-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs transition-colors cursor-pointer">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 px-4 text-center">
                                <div class="flex flex-col items-center gap-2 text-slate-400">
                                    <i class="fa-regular fa-images text-3xl text-slate-300"></i>
                                    <p class="text-sm font-semibold text-slate-600">Chưa có banner nào phù hợp</p>
                                    <p class="text-xs text-slate-400">Nhấn nút "Thêm Banner mới" để tạo chiến dịch quảng cáo trên trang chủ.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($banners->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                {{ $banners->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Create / Edit Banner -->
    <div x-show="modalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-xs"
         x-transition.opacity>
        <div @click.away="modalOpen = false"
             class="w-full max-w-3xl rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">

            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                <div>
                    <h2 class="text-base font-bold text-slate-900" x-text="isEdit ? 'Chỉnh sửa Banner quảng cáo' : 'Thêm Banner quảng cáo mới'"></h2>
                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="dimensionHint()"></p>
                </div>
                <button type="button" @click="modalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form :action="formAction" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 max-h-[85vh] overflow-y-auto">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <!-- Preview Box with Desktop / Mobile Switcher -->
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Xem trước</span>
                            <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 text-[10px] font-bold">
                                <button type="button" @click="previewDevice = 'desktop'"
                                        :class="previewDevice === 'desktop' ? 'bg-slate-900 text-white' : 'text-slate-500 hover:text-slate-800'"
                                        class="px-2.5 py-1 rounded-md transition-colors cursor-pointer">
                                    Desktop
                                </button>
                                <button type="button" @click="previewDevice = 'mobile'"
                                        :class="previewDevice === 'mobile' ? 'bg-slate-900 text-white' : 'text-slate-500 hover:text-slate-800'"
                                        class="px-2.5 py-1 rounded-md transition-colors cursor-pointer">
                                    Mobile
                                </button>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                              :class="formData.show_overlay ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                              x-text="formData.show_overlay ? 'Chế độ: Ảnh + Chữ phủ' : 'Chế độ: Ảnh thiết kế nguyên bản'"></span>
                    </div>

                    <template x-if="formData.placement === 'top_bar'">
                        <div class="rounded-lg px-4 py-2.5 text-xs font-medium flex items-center justify-between gap-3"
                             :style="topBarPreviewStyle()">
                            <div class="flex items-center gap-2 min-w-0">
                                <span x-show="formData.badge_text" class="px-2 py-0.5 rounded-full text-[10px] font-bold" :class="themeBadgePreviewClass()" x-text="formData.badge_text"></span>
                                <span class="truncate font-semibold" x-text="formData.title || 'Nội dung thanh thông báo đầu trang...'"></span>
                            </div>
                            <span class="font-bold underline shrink-0" x-text="formData.cta_text || 'Khám phá ngay'"></span>
                        </div>
                    </template>

                    <template x-if="formData.placement !== 'top_bar'">
                        <div class="mx-auto transition-all space-y-2" :class="previewDevice === 'mobile' ? 'max-w-[260px]' : 'w-full'">
                            <div class="relative w-full rounded-xl overflow-hidden bg-slate-200 border border-slate-200"
                                 :class="previewDevice === 'mobile' ? 'aspect-[4/3]' : 'aspect-[16/6]'">
                                <img :src="(previewDevice === 'mobile' ? (mobilePreviewUrl || previewUrl) : previewUrl) || '/images/placeholder.svg'"
                                     alt="Banner preview"
                                     class="w-full h-full object-cover"
                                     onerror="this.src='/images/placeholder.svg'">
                                <div x-show="formData.show_overlay"
                                     class="absolute inset-0 bg-gradient-to-r from-slate-950/80 via-slate-900/45 to-transparent flex flex-col justify-end p-4 text-white space-y-1.5">
                                    <span x-show="formData.badge_text"
                                          class="px-2 py-0.5 rounded-full text-[10px] font-bold w-fit"
                                          :class="themeBadgePreviewClass()"
                                          x-text="formData.badge_text"></span>
                                    <div class="text-sm font-bold line-clamp-1" x-text="formData.title || 'Tiêu đề chiến dịch sẽ hiển thị tại đây'"></div>
                                    <div class="text-[11px] text-slate-200 line-clamp-1" x-text="formData.subtitle || 'Mô tả ngắn khuyến mãi...'"></div>
                                    <span x-show="formData.cta_text"
                                          class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[10px] font-bold w-fit"
                                          :class="themeCtaPreviewClass()"
                                          x-text="formData.cta_text"></span>
                                </div>
                            </div>

                            <div x-show="formData.placement === 'hero_main'" class="rounded-lg border border-blue-200 bg-blue-50/70 px-3 py-2 text-center">
                                <div class="text-[11px] font-extrabold text-blue-800" x-text="splitTabPreview().primary"></div>
                                <div x-show="splitTabPreview().secondary" class="text-[10px] font-medium text-blue-600" x-text="splitTabPreview().secondary"></div>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Vị trí hiển thị <span class="text-rose-500">*</span>
                        </label>
                        <select name="placement"
                                x-model="formData.placement"
                                class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                            @foreach($placementLabels as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Thứ tự hiển thị</label>
                        <input type="number"
                               name="sort_order"
                               x-model="formData.sort_order"
                               min="0"
                               max="9999"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-mono text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    </div>

                    <div x-show="formData.placement === 'category_banner' || formData.placement === 'side_left' || formData.placement === 'side_right'">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Áp dụng cho Ngành hàng (Category)</label>
                        <select name="category_id"
                                x-model="formData.category_id"
                                class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                            <option value="">Hiển thị chung (không giới hạn ngành hàng)</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Đính kèm Mã giảm giá (Voucher)</label>
                        <select name="coupon_id"
                                x-model="formData.coupon_id"
                                class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                            <option value="">Không đính kèm mã</option>
                            @foreach($coupons as $coupon)
                                <option value="{{ $coupon->id }}">
                                    {{ $coupon->code }} ({{ $coupon->discount_type === 'percent' ? ((int) $coupon->discount_value).'%' : number_format((float) $coupon->discount_value, 0, ',', '.').'đ' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Chủ đề màu sắc (Theme Preset)</label>
                        <select name="theme_preset"
                                x-model="formData.theme_preset"
                                class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                            @foreach($themePresets as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Tiêu đề Banner <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               name="title"
                               x-model="formData.title"
                               required
                               maxlength="255"
                               placeholder="Ví dụ: Siêu Hội Laptop AI 2026 - Giảm Đến 3 Triệu"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    </div>

                    <div x-show="formData.placement === 'hero_main'" class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Nhãn Tab dưới chân Slider (tách 2 dòng bằng dấu <code class="px-1 bg-slate-100 rounded">•</code> hoặc <code class="px-1 bg-slate-100 rounded">|</code>)
                        </label>
                        <input type="text"
                               name="tab_label"
                               x-model="formData.tab_label"
                               maxlength="80"
                               placeholder="Ví dụ: Laptop AI 2026 • Giảm đến 3TR"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nhãn nổi bật (Badge)</label>
                        <input type="text"
                               name="badge_text"
                               x-model="formData.badge_text"
                               maxlength="80"
                               placeholder="Ví dụ: HOT DEAL, FLASH SALE, FLAGSHIP 2026"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Chữ nút bấm (CTA Text)</label>
                        <input type="text"
                               name="cta_text"
                               x-model="formData.cta_text"
                               maxlength="60"
                               placeholder="Ví dụ: Săn deal ngay"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Mô tả ngắn (Subtitle)</label>
                        <input type="text"
                               name="subtitle"
                               x-model="formData.subtitle"
                               maxlength="255"
                               placeholder="Ví dụ: Áp dụng đến hết tháng này, hỗ trợ giao nhanh 2 giờ."
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Mô tả ảnh chuẩn SEO (Alt Text - tùy chọn)</label>
                        <input type="text"
                               name="alt_text"
                               x-model="formData.alt_text"
                               maxlength="255"
                               placeholder="Mặc định lấy theo tiêu đề banner nếu bỏ trống"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                    </div>

                    <!-- Desktop Image -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tải ảnh Desktop từ máy</label>
                        <input type="file"
                               name="image"
                               x-ref="imageInput"
                               @change="onFileChange($event)"
                               accept="image/jpeg,image/png,image/webp,image/gif"
                               class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Hoặc URL ảnh Desktop</label>
                        <input type="text"
                               name="image_url"
                               x-model="formData.image_url"
                               @input="onImageUrlInput()"
                               maxlength="2048"
                               placeholder="/images/banners/hero-laptop-ai.jpg"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-mono text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    </div>

                    <!-- Mobile Image -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tải ảnh riêng cho Mobile (tùy chọn)</label>
                        <input type="file"
                               name="image_mobile"
                               x-ref="mobileImageInput"
                               @change="onMobileFileChange($event)"
                               accept="image/jpeg,image/png,image/webp,image/gif"
                               class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Hoặc URL ảnh Mobile</label>
                        <div class="flex items-center gap-2">
                            <input type="text"
                                   name="mobile_image_url"
                                   x-model="formData.mobile_image_url"
                                   @input="onMobileUrlInput()"
                                   maxlength="2048"
                                   placeholder="Để trống sẽ tự dùng ảnh Desktop"
                                   class="flex-1 px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-mono text-slate-800 focus:outline-none focus:border-blue-500">
                            <button type="button"
                                    x-show="formData.mobile_image_url || mobilePreviewUrl"
                                    @click="clearMobileImage()"
                                    title="Gỡ ảnh mobile"
                                    class="px-2.5 py-2 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer">
                                Gỡ
                            </button>
                        </div>
                        <input type="hidden" name="remove_mobile_image" :value="removeMobileImage ? '1' : '0'">
                    </div>

                    <!-- Preset Media Library Picker -->
                    <div class="sm:col-span-2 rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-slate-700 flex items-center gap-1.5">
                                <i class="fa-regular fa-images text-blue-600"></i>
                                <span>Chọn nhanh từ Thư viện ảnh mẫu (1 click)</span>
                            </span>
                            <div class="flex items-center gap-2">
                                <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 text-[10px] font-bold">
                                    <button type="button" @click="mediaTarget = 'desktop'"
                                            :class="mediaTarget === 'desktop' ? 'bg-blue-600 text-white' : 'text-slate-600'"
                                            class="px-2 py-0.5 rounded cursor-pointer">Gán cho Desktop</button>
                                    <button type="button" @click="mediaTarget = 'mobile'"
                                            :class="mediaTarget === 'mobile' ? 'bg-indigo-600 text-white' : 'text-slate-600'"
                                            class="px-2 py-0.5 rounded cursor-pointer">Gán cho Mobile</button>
                                </div>
                                <button type="button" @click="showMediaGallery = !showMediaGallery"
                                        class="text-[11px] font-semibold text-blue-600 hover:underline cursor-pointer"
                                        x-text="showMediaGallery ? 'Thu gọn' : 'Mở thư viện ảnh'"></button>
                            </div>
                        </div>

                        <div x-show="showMediaGallery" x-cloak class="grid grid-cols-3 sm:grid-cols-5 gap-2 max-h-44 overflow-y-auto pt-1">
                            @foreach($mediaPresets as $preset)
                                <button type="button"
                                        @click="applyMediaPreset('{{ $preset['url'] }}')"
                                        class="group relative rounded-lg overflow-hidden border border-slate-200 hover:border-blue-500 bg-white aspect-[16/9] cursor-pointer text-left">
                                    <img src="{{ $preset['url'] }}" alt="{{ $preset['label'] }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                    <span class="absolute inset-x-0 bottom-0 px-1.5 py-0.5 bg-slate-950/75 text-[9px] text-white truncate">
                                        {{ $preset['label'] }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Top Bar / Custom Colors -->
                    <template x-if="formData.placement === 'top_bar' || formData.placement === 'floating_corner'">
                        <div class="sm:col-span-2 grid grid-cols-2 gap-4 p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Màu nền tùy chỉnh (Hex)</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" x-model="formData.bg_color" class="h-9 w-10 rounded border border-slate-300 cursor-pointer">
                                    <input type="text" name="bg_color" x-model="formData.bg_color" placeholder="#0F172A"
                                           class="flex-1 px-3 py-2 rounded-lg border border-slate-300 text-xs font-mono text-slate-800">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Màu chữ tùy chỉnh (Hex)</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" x-model="formData.text_color" class="h-9 w-10 rounded border border-slate-300 cursor-pointer">
                                    <input type="text" name="text_color" x-model="formData.text_color" placeholder="#FFFFFF"
                                           class="flex-1 px-3 py-2 rounded-lg border border-slate-300 text-xs font-mono text-slate-800">
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Sticky Side Banner Settings -->
                    <template x-if="formData.placement === 'side_left' || formData.placement === 'side_right'">
                        <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4 p-3 rounded-xl bg-teal-50/70 border border-teal-200">
                            <div>
                                <label class="block text-xs font-bold text-teal-900 mb-1">Phạm vi hiển thị Banner 2 bên</label>
                                <select name="popup_scope" x-model="formData.popup_scope"
                                        class="w-full px-3.5 py-2 rounded-lg border border-teal-200 bg-white text-xs text-slate-800">
                                    @foreach($popupScopes as $scopeKey => $scopeLabel)
                                        <option value="{{ $scopeKey }}">{{ $scopeLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex items-center text-[11px] text-teal-800 leading-relaxed">
                                <span>
                                    <strong>Mẹo thiết kế:</strong> Khuyên dùng ảnh dọc tỷ lệ <strong>9:16</strong> hoặc <strong>2:3</strong>. Nếu chọn thêm <em>Ngành hàng</em>, banner sẽ tự ưu tiên hiện khi khách xem ngành hàng / sản phẩm đó.
                                </span>
                            </div>
                        </div>
                    </template>

                    <!-- Popup Settings -->
                    <template x-if="formData.placement === 'popup'">
                        <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-4 p-3 rounded-xl bg-purple-50/70 border border-purple-200">
                            <div>
                                <label class="block text-xs font-bold text-purple-900 mb-1">Độ trễ bật Popup (giây)</label>
                                <input type="number" name="display_delay_seconds" x-model="formData.display_delay_seconds" min="0" max="60"
                                       class="w-full px-3.5 py-2 rounded-lg border border-purple-200 bg-white text-xs font-mono text-slate-800">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-purple-900 mb-1">Tần suất hiển thị</label>
                                <select name="popup_frequency" x-model="formData.popup_frequency"
                                        class="w-full px-3.5 py-2 rounded-lg border border-purple-200 bg-white text-xs text-slate-800">
                                    @foreach($popupFrequencies as $freqKey => $freqLabel)
                                        <option value="{{ $freqKey }}">{{ $freqLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-purple-900 mb-1">Phạm vi hiển thị</label>
                                <select name="popup_scope" x-model="formData.popup_scope"
                                        class="w-full px-3.5 py-2 rounded-lg border border-purple-200 bg-white text-xs text-slate-800">
                                    @foreach($popupScopes as $scopeKey => $scopeLabel)
                                        <option value="{{ $scopeKey }}">{{ $scopeLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </template>

                    <div class="sm:col-span-2 space-y-2">
                        <label class="block text-xs font-bold text-slate-700">Liên kết khi click (Link URL)</label>
                        <input type="text"
                               name="link_url"
                               x-model="formData.link_url"
                               maxlength="2048"
                               placeholder="/shop?category=laptop"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-mono text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">

                        <!-- Smart Link Builder -->
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <select @change="if($event.target.value){ formData.link_url = $event.target.value; $event.target.value = ''; }"
                                    class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-[11px] text-slate-700">
                                <option value="">+ Chọn nhanh Danh mục...</option>
                                @foreach($categories as $cat)
                                    <option value="/shop?category={{ $cat->slug }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>

                            <select @change="if($event.target.value){ formData.link_url = $event.target.value; $event.target.value = ''; }"
                                    class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-[11px] text-slate-700">
                                <option value="">+ Chọn nhanh Thương hiệu...</option>
                                @foreach($brands as $brand)
                                    <option value="/shop?brands={{ $brand->id }}">{{ $brand->name }}</option>
                                @endforeach
                            </select>

                            <select @change="if($event.target.value){ formData.link_url = $event.target.value; $event.target.value = ''; }"
                                    class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-[11px] text-slate-700">
                                <option value="">+ Trang khuyến mãi / Sản phẩm...</option>
                                <option value="/shop?sort=sale">Ưu đãi giảm giá sâu (/shop?sort=sale)</option>
                                <option value="/shop?sort=bestseller">Bán chạy nhất (/shop?sort=bestseller)</option>
                                <option value="/warranty">Tra cứu bảo hành (/warranty)</option>
                                <option value="/compare">So sánh sản phẩm (/compare)</option>
                                <option value="/tech-corner">Góc công nghệ (/tech-corner)</option>
                                @foreach($quickProducts as $qp)
                                    <option value="/products/{{ $qp->slug }}">SP: {{ \Illuminate\Support\Str::limit($qp->name, 32) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Bắt đầu hiển thị (UTC+7)</label>
                        <input type="datetime-local"
                               name="starts_at"
                               x-model="formData.starts_at"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-mono text-slate-800 focus:outline-none focus:border-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kết thúc hiển thị (UTC+7)</label>
                        <input type="datetime-local"
                               name="expires_at"
                               x-model="formData.expires_at"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-mono text-slate-800 focus:outline-none focus:border-blue-500">
                    </div>

                    <div class="sm:col-span-2 flex flex-wrap items-center gap-5 pt-1">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input type="hidden" name="show_overlay" value="0">
                            <input type="checkbox"
                                   name="show_overlay"
                                   value="1"
                                   x-model="formData.show_overlay"
                                   class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span class="text-xs font-semibold text-slate-700">Hiển thị chữ &amp; nút CTA phủ lên ảnh</span>
                        </label>

                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input type="hidden" name="open_in_new_tab" value="0">
                            <input type="checkbox"
                                   name="open_in_new_tab"
                                   value="1"
                                   x-model="formData.open_in_new_tab"
                                   class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span class="text-xs font-semibold text-slate-700">Mở liên kết ở tab mới</span>
                        </label>

                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox"
                                   name="is_active"
                                   value="1"
                                   x-model="formData.is_active"
                                   class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span class="text-xs font-semibold text-slate-700">Kích hoạt hiển thị banner</span>
                        </label>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button"
                            @click="modalOpen = false"
                            class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer">
                        Hủy bỏ
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                        <span x-text="isEdit ? 'Lưu thay đổi' : 'Tạo Banner'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Lightbox Modal -->
    <div x-show="lightboxOpen"
         x-cloak
         @click="lightboxOpen = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-6 bg-slate-900/80 backdrop-blur-xs"
         x-transition.opacity>
        <div @click.stop class="relative max-w-4xl w-full bg-white rounded-2xl overflow-hidden shadow-2xl border border-slate-200">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                <span class="text-xs font-bold text-slate-800" x-text="lightboxTitle"></span>
                <button type="button" @click="lightboxOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="bg-slate-100 p-4 flex items-center justify-center">
                <img :src="lightboxImage" :alt="lightboxTitle" class="max-h-[75vh] w-auto rounded-xl object-contain">
            </div>
        </div>
    </div>
</div>

<script>
function bannerManager(config) {
    return {
        modalOpen: false,
        showPlacementMap: false,
        showMediaGallery: false,
        mediaTarget: 'desktop',
        removeMobileImage: false,
        previewDevice: 'desktop',
        isEdit: false,
        formAction: config.storeUrl,
        previewUrl: '',
        mobilePreviewUrl: '',
        objectUrl: null,
        mobileObjectUrl: null,
        lightboxOpen: false,
        lightboxImage: '',
        lightboxTitle: '',
        draggingId: null,
        dragOverId: null,
        reorderMessage: '',
        reorderError: false,
        selectedIds: [],
        formData: {
            id: null,
            placement: config.defaultPlacement || 'hero_main',
            category_id: '',
            coupon_id: '',
            title: '',
            alt_text: '',
            tab_label: '',
            badge_text: '',
            subtitle: '',
            image_url: '',
            mobile_image_url: '',
            link_url: '',
            open_in_new_tab: false,
            cta_text: 'Khám phá ngay',
            sort_order: config.nextSortOrder,
            show_overlay: true,
            theme_preset: 'default',
            bg_color: '#0F172A',
            text_color: '#FFFFFF',
            is_active: true,
            starts_at: '',
            expires_at: '',
            display_delay_seconds: 2,
            popup_frequency: 'once_per_day',
            popup_scope: 'home',
        },

        splitTabPreview() {
            const raw = (this.formData.tab_label || '').trim();
            if (!raw) {
                return {
                    primary: (this.formData.title || 'Tên chiến dịch Hero').slice(0, 34),
                    secondary: this.formData.badge_text || null,
                };
            }
            const parts = raw.split(/\s*[•|]\s*/);
            return {
                primary: parts[0] || raw,
                secondary: parts[1] || null,
            };
        },

        themeBadgePreviewClass() {
            const map = {
                crimson: 'bg-rose-600 text-white',
                ocean: 'bg-blue-600 text-white',
                amber: 'bg-amber-400 text-slate-950',
                violet: 'bg-violet-600 text-white',
                dark: 'bg-slate-900 text-white border border-white/20',
                default: 'bg-rose-600 text-white',
            };
            return map[this.formData.theme_preset] || map.default;
        },

        themeCtaPreviewClass() {
            const map = {
                crimson: 'bg-rose-600 text-white',
                ocean: 'bg-blue-600 text-white',
                amber: 'bg-amber-400 text-slate-950',
                violet: 'bg-violet-600 text-white',
                dark: 'bg-white text-slate-900',
                default: 'bg-blue-600 text-white',
            };
            return map[this.formData.theme_preset] || map.default;
        },

        topBarPreviewStyle() {
            if (this.formData.bg_color && this.formData.bg_color !== '#0F172A') {
                return { backgroundColor: this.formData.bg_color, color: this.formData.text_color || '#FFFFFF' };
            }
            const presetBg = {
                crimson: { backgroundColor: '#E11D48', color: '#FFFFFF' },
                ocean: { backgroundColor: '#1D4ED8', color: '#FFFFFF' },
                amber: { backgroundColor: '#FBBF24', color: '#0F172A' },
                violet: { backgroundColor: '#6D28D9', color: '#FFFFFF' },
                dark: { backgroundColor: '#020617', color: '#F8FAFC' },
                default: { backgroundColor: '#0F172A', color: '#F8FAFC' },
            };
            return presetBg[this.formData.theme_preset] || presetBg.default;
        },

        applyMediaPreset(url) {
            if (this.mediaTarget === 'mobile') {
                this.clearMobileObjectUrl();
                if (this.$refs.mobileImageInput) this.$refs.mobileImageInput.value = '';
                this.formData.mobile_image_url = url;
                this.mobilePreviewUrl = url;
                this.removeMobileImage = false;
                this.previewDevice = 'mobile';
            } else {
                this.clearObjectUrl();
                if (this.$refs.imageInput) this.$refs.imageInput.value = '';
                this.formData.image_url = url;
                this.previewUrl = url;
                this.previewDevice = 'desktop';
            }
        },

        clearMobileImage() {
            this.clearMobileObjectUrl();
            if (this.$refs.mobileImageInput) this.$refs.mobileImageInput.value = '';
            this.formData.mobile_image_url = '';
            this.mobilePreviewUrl = '';
            this.removeMobileImage = true;
        },

        dimensionHint() {
            const hints = {
                top_bar: 'Thanh thông báo đầu trang: không bắt buộc ảnh, khuyên dùng tiêu đề ngắn gọn < 90 ký tự.',
                hero_main: 'Slider chính Hero: Desktop 1200x520px (16:7), Mobile 800x600px (4:3), tối đa 4MB.',
                hero_side: 'Banner phụ cột phải: khuyến nghị 600x260px (~21:9), tối đa 4MB.',
                mid_strip: 'Dải banner giữa trang: khuyến nghị 800x350px (~16:7), tối đa 4MB.',
                category_banner: 'Banner ngành hàng: khuyến nghị 1280x360px (full width trên trang chủ & /shop).',
                brand_spotlight: 'Chuyên trang thương hiệu: khuyến nghị 600x360px (card đối tác chính hãng).',
                popup: 'Popup mở trang: khuyến nghị 720x540px (4:3), tối đa 4MB.',
                floating_corner: 'Banner nổi góc dưới trái: khuyến nghị 480x320px nhỏ gọn, dễ tắt.',
            };
            return hints[this.formData.placement] || hints.hero_main;
        },

        toggleSelect(id) {
            if (this.selectedIds.includes(id)) {
                this.selectedIds = this.selectedIds.filter((item) => item !== id);
            } else {
                this.selectedIds.push(id);
            }
        },

        toggleSelectAll(event) {
            const checkboxes = Array.from(document.querySelectorAll('.banner-row-checkbox'));
            if (event.target.checked) {
                this.selectedIds = checkboxes.map((cb) => parseInt(cb.value, 10));
            } else {
                this.selectedIds = [];
            }
        },

        clearObjectUrl() {
            if (this.objectUrl) {
                URL.revokeObjectURL(this.objectUrl);
                this.objectUrl = null;
            }
        },

        clearMobileObjectUrl() {
            if (this.mobileObjectUrl) {
                URL.revokeObjectURL(this.mobileObjectUrl);
                this.mobileObjectUrl = null;
            }
        },

        openCreate() {
            this.clearObjectUrl();
            this.clearMobileObjectUrl();
            this.isEdit = false;
            this.showMediaGallery = false;
            this.mediaTarget = 'desktop';
            this.removeMobileImage = false;
            this.previewDevice = 'desktop';
            this.formAction = config.storeUrl;
            this.formData = {
                id: null,
                placement: config.defaultPlacement || 'hero_main',
                category_id: '',
                coupon_id: '',
                title: '',
                alt_text: '',
                tab_label: '',
                badge_text: '',
                subtitle: '',
                image_url: '',
                mobile_image_url: '',
                link_url: '/shop?category=laptop',
                open_in_new_tab: false,
                cta_text: 'Khám phá ngay',
                sort_order: config.nextSortOrder,
                show_overlay: true,
                theme_preset: 'default',
                bg_color: '#0F172A',
                text_color: '#FFFFFF',
                is_active: true,
                starts_at: '',
                expires_at: '',
                display_delay_seconds: 2,
                popup_frequency: 'once_per_day',
                popup_scope: 'home',
            };
            this.previewUrl = '';
            this.mobilePreviewUrl = '';
            if (this.$refs.imageInput) this.$refs.imageInput.value = '';
            if (this.$refs.mobileImageInput) this.$refs.mobileImageInput.value = '';
            this.modalOpen = true;
        },

        openEdit(banner) {
            this.clearObjectUrl();
            this.clearMobileObjectUrl();
            this.isEdit = true;
            this.showMediaGallery = false;
            this.mediaTarget = 'desktop';
            this.removeMobileImage = false;
            this.previewDevice = 'desktop';
            this.formAction = '/admin/banners/' + banner.id;
            this.formData = {
                id: banner.id,
                placement: banner.placement || 'hero_main',
                category_id: banner.category_id ? String(banner.category_id) : '',
                coupon_id: banner.coupon_id ? String(banner.coupon_id) : '',
                title: banner.title || '',
                alt_text: banner.alt_text || '',
                tab_label: banner.tab_label || '',
                badge_text: banner.badge_text || '',
                subtitle: banner.subtitle || '',
                image_url: banner.image_url || '',
                mobile_image_url: banner.mobile_image_url || '',
                link_url: banner.link_url || '',
                open_in_new_tab: Boolean(banner.open_in_new_tab),
                cta_text: banner.cta_text || '',
                sort_order: banner.sort_order ?? 0,
                show_overlay: banner.show_overlay !== undefined ? Boolean(banner.show_overlay) : true,
                theme_preset: banner.theme_preset || 'default',
                bg_color: banner.bg_color || '#0F172A',
                text_color: banner.text_color || '#FFFFFF',
                is_active: Boolean(banner.is_active),
                starts_at: banner.starts_at_local || '',
                expires_at: banner.expires_at_local || '',
                display_delay_seconds: banner.display_delay_seconds ?? 2,
                popup_frequency: banner.popup_frequency || 'once_per_day',
                popup_scope: banner.popup_scope || 'home',
            };
            this.previewUrl = banner.image_url || '';
            this.mobilePreviewUrl = banner.mobile_image_url || '';
            if (this.$refs.imageInput) this.$refs.imageInput.value = '';
            if (this.$refs.mobileImageInput) this.$refs.mobileImageInput.value = '';
            this.modalOpen = true;
        },

        onFileChange(event) {
            this.clearObjectUrl();
            const file = event.target.files?.[0];
            if (file) {
                this.objectUrl = URL.createObjectURL(file);
                this.previewUrl = this.objectUrl;
            } else {
                this.previewUrl = this.formData.image_url || '';
            }
        },

        onMobileFileChange(event) {
            this.clearMobileObjectUrl();
            const file = event.target.files?.[0];
            if (file) {
                this.mobileObjectUrl = URL.createObjectURL(file);
                this.mobilePreviewUrl = this.mobileObjectUrl;
                this.removeMobileImage = false;
            } else {
                this.mobilePreviewUrl = this.formData.mobile_image_url || '';
            }
        },

        onImageUrlInput() {
            if (!this.$refs.imageInput?.files?.length) {
                this.previewUrl = this.formData.image_url || '';
            }
        },

        onMobileUrlInput() {
            if (!this.$refs.mobileImageInput?.files?.length) {
                this.mobilePreviewUrl = this.formData.mobile_image_url || '';
                if (this.formData.mobile_image_url) {
                    this.removeMobileImage = false;
                }
            }
        },

        openLightbox(image, title) {
            this.lightboxImage = image;
            this.lightboxTitle = title;
            this.lightboxOpen = true;
        },

        onDragStart(event, bannerId) {
            if (!config.canReorder) return;
            this.draggingId = bannerId;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', String(bannerId));
        },

        onDragOver(event, targetId) {
            if (!config.canReorder || this.draggingId === null) return;
            this.dragOverId = targetId;
            event.dataTransfer.dropEffect = 'move';
        },

        onDragLeave() {
            this.dragOverId = null;
        },

        async onDrop(event, targetId) {
            if (!config.canReorder || this.draggingId === null || this.draggingId === targetId) {
                this.dragOverId = null;
                return;
            }

            const tbody = document.getElementById('banner-sortable-body');
            const draggedRow = tbody?.querySelector(`tr[data-banner-id="${this.draggingId}"]`);
            const targetRow = tbody?.querySelector(`tr[data-banner-id="${targetId}"]`);

            if (tbody && draggedRow && targetRow) {
                const rows = Array.from(tbody.querySelectorAll('tr[data-banner-id]'));
                const draggedIdx = rows.indexOf(draggedRow);
                const targetIdx = rows.indexOf(targetRow);

                if (draggedIdx < targetIdx) {
                    targetRow.after(draggedRow);
                } else {
                    targetRow.before(draggedRow);
                }

                await this.persistOrder(tbody);
            }

            this.dragOverId = null;
            this.draggingId = null;
        },

        onDragEnd() {
            this.draggingId = null;
            this.dragOverId = null;
        },

        async persistOrder(tbody) {
            const orderedRows = Array.from(tbody.querySelectorAll('tr[data-banner-id]'));
            const order = orderedRows.map((row) => parseInt(row.dataset.bannerId, 10));

            orderedRows.forEach((row, index) => {
                const badge = row.querySelector('.banner-sort-badge');
                if (badge) {
                    badge.textContent = '#' + (index + 1);
                }
            });

            try {
                const response = await fetch(config.reorderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                    },
                    body: JSON.stringify({ order }),
                });

                const data = await response.json();
                this.reorderError = !response.ok || !data.success;
                this.reorderMessage = data.message || (this.reorderError ? 'Không thể lưu thứ tự.' : 'Đã lưu thứ tự mới!');
            } catch (error) {
                this.reorderError = true;
                this.reorderMessage = 'Lỗi kết nối khi lưu thứ tự banner.';
            }

            setTimeout(() => {
                this.reorderMessage = '';
            }, 3500);
        }
    };
}
</script>
@endsection
