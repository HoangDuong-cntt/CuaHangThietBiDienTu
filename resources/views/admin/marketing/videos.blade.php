@extends('layouts.admin')

@section('title', 'Video Review & YouTube Shorts')

@section('content')
@php
    $canReorder = $search === '' && $status === '' && $videos->currentPage() === 1 && $videos->count() > 1;
    $videoPayloads = [];
    foreach ($videos as $v) {
        $videoPayloads[$v->id] = [
            'id' => $v->id,
            'title' => $v->title,
            'video_url' => $v->video_url,
            'youtube_id' => $v->youtube_id,
            'thumbnail_url' => $v->thumbnail_url ?? '',
            'resolved_thumbnail_url' => $v->resolvedThumbnailUrl(),
            'channel_name' => $v->channel_name ?? '',
            'badge_text' => $v->badge_text ?? '',
            'duration_label' => $v->duration_label ?? '',
            'product_id' => $v->product_id ? (string) $v->product_id : '',
            'product' => $v->product ? [
                'id' => $v->product->id,
                'name' => $v->product->name,
                'sku' => $v->product->sku_master,
                'price_formatted' => number_format((float) ($v->product->sale_price ?? $v->product->base_price), 0, ',', '.').' đ',
                'image_url' => $v->product->images->first()?->image_url ?? '/images/placeholder.svg',
            ] : null,
            'is_short' => (bool) $v->is_short,
            'sort_order' => (int) $v->sort_order,
            'is_active' => (bool) $v->is_active,
            'update_url' => route('admin.marketing.videos.update', $v),
        ];
    }

    $initialProductsPayload = $candidateProducts->map(static fn ($p): array => [
        'id' => $p->id,
        'name' => $p->name,
        'sku' => $p->sku_master,
        'price_formatted' => number_format((float) ($p->sale_price ?? $p->base_price), 0, ',', '.').' đ',
        'image_url' => $p->images->first()?->image_url ?? '/images/placeholder.svg',
    ])->values()->all();
@endphp

<div class="space-y-6" x-data="marketingVideoManager({
    storeUrl: '{{ route('admin.marketing.videos.store') }}',
    inspectUrl: '{{ route('admin.marketing.videos.inspect') }}',
    reorderUrl: '{{ route('admin.marketing.videos.reorder') }}',
    productSearchUrl: '{{ route('admin.marketing.campaigns.products.search') }}',
    csrfToken: '{{ csrf_token() }}',
    nextSortOrder: {{ (int) $stats['next_sort_order'] }},
    canReorder: {{ $canReorder ? 'true' : 'false' }},
    videosMap: @js($videoPayloads),
    initialProducts: @js($initialProductsPayload)
})" @keydown.escape.window="modalOpen = false; previewOpen = false">

    <!-- Page Header & Sub-Navigation -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 flex flex-wrap items-center gap-2.5">
                <span>Video Review &amp; YouTube Shorts Trang chủ</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-900 text-white">
                    S-REVIEW • 9:16
                </span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Dán link YouTube Shorts / Video hoặc đồng bộ tự động từ kênh YouTube để hiển thị khối Video Review trên trang chủ, kèm nút mua sản phẩm liên kết.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.banners.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold">
                <i class="fa-regular fa-images text-blue-600"></i>
                <span>Banner</span>
            </a>

            <a href="{{ route('admin.marketing.campaigns.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold">
                <i class="fa-solid fa-bolt text-rose-600"></i>
                <span>Hot Sale</span>
            </a>

            <a href="{{ route('admin.marketing.homepage.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold">
                <i class="fa-solid fa-sliders text-slate-600"></i>
                <span>Bố cục &amp; Lối tắt</span>
            </a>

            <a href="{{ route('home') }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold">
                <i class="fa-solid fa-arrow-up-right-from-square text-[11px] text-slate-500"></i>
                <span>Xem trang chủ</span>
            </a>

            <button type="button" @click="openCreate()"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs cursor-pointer">
                <i class="fa-solid fa-plus"></i>
                <span>Thêm Video / Shorts</span>
            </button>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Tổng Video đã thêm</p>
                <p class="text-2xl font-bold font-mono tabular-nums text-slate-900 mt-1">{{ number_format($stats['total']) }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                <i class="fa-brands fa-youtube text-lg text-rose-600"></i>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Đang hiển thị</p>
                <p class="text-2xl font-bold font-mono tabular-nums text-emerald-600 mt-1">{{ number_format($stats['active']) }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i class="fa-solid fa-circle-play text-lg"></i>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Tổng lượt mở xem</p>
                <p class="text-2xl font-bold font-mono tabular-nums text-blue-600 mt-1">{{ number_format($stats['views']) }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <i class="fa-solid fa-eye text-lg"></i>
            </div>
        </div>
    </div>

    <!-- Auto Sync From YouTube Channel RSS Feed (Zero API Key) -->
    <section class="rounded-2xl bg-slate-950 text-white p-5 border border-slate-800 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1 max-w-xl">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded bg-blue-600/20 text-blue-300 border border-blue-500/30 font-mono text-[10px] font-bold uppercase">
                        RSS AUTO SYNC
                    </span>
                    <h2 class="text-sm font-bold text-white">Đồng bộ tự động từ Kênh YouTube (Không cần API Key)</h2>
                </div>
                <p class="text-xs text-slate-300">
                    Hỗ trợ dán link kênh <code class="font-mono text-blue-300">https://www.youtube.com/@tenkenh</code>, <code class="font-mono text-blue-300">/channel/UC...</code> hoặc <strong>Channel ID</strong> (<code class="font-mono text-blue-300">UC...</code>). Tự động kéo video mới nhất cùng tiêu đề &amp; ảnh thật từ YouTube.
                </p>
            </div>

            <form action="{{ route('admin.marketing.videos.sync-rss') }}" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                @csrf
                <input type="text"
                       name="channel_input"
                       value="{{ old('channel_input', $defaultChannelId) }}"
                       placeholder="VD: https://www.youtube.com/@vatvostudio"
                       required
                       class="min-h-0 h-10 px-3.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white placeholder-slate-400 focus:border-blue-500 w-full sm:w-80">
                <select name="limit" class="min-h-0 h-10 px-3 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white w-full sm:w-28">
                    <option value="5">5 video</option>
                    <option value="8" selected>8 video</option>
                    <option value="12">12 video</option>
                    <option value="15">15 video</option>
                </select>
                <button type="submit"
                        class="h-10 px-4 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold whitespace-nowrap cursor-pointer inline-flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-rotate"></i>
                    <span>Đồng bộ ngay</span>
                </button>
            </form>
        </div>
    </section>

    <!-- Search, Filter & Reorder Status -->
    <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3 bg-slate-50/70">
            <form action="{{ route('admin.marketing.videos.index') }}" method="GET" class="flex flex-wrap items-center gap-2 flex-1">
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Tìm theo tiêu đề, mã YouTube ID, tên kênh..."
                       class="min-h-0 h-9 px-3 rounded-lg border border-slate-200 text-xs bg-white w-full sm:w-64">

                <select name="status" class="min-h-0 h-9 px-3 rounded-lg border border-slate-200 text-xs bg-white w-auto">
                    <option value="">Tất cả trạng thái</option>
                    <option value="active" @selected($status === 'active')>Đang hiển thị</option>
                    <option value="inactive" @selected($status === 'inactive')>Đang tạm ẩn</option>
                </select>

                <button type="submit" class="h-9 px-3.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                    Lọc
                </button>

                @if($search !== '' || $status !== '')
                    <a href="{{ route('admin.marketing.videos.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900 px-2">
                        Xóa lọc
                    </a>
                @endif
            </form>

            <div class="flex items-center gap-2 text-xs">
                <span x-show="reorderMessage" x-cloak class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold" x-text="reorderMessage"></span>
                @if($canReorder)
                    <span class="text-[11px] text-slate-500 flex items-center gap-1.5">
                        <i class="fa-solid fa-grip-vertical text-slate-400"></i>
                        <span>Kéo thả các dòng để đổi thứ tự hiển thị</span>
                    </span>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4 w-20 text-center">Thứ tự</th>
                        <th class="py-3 px-4 w-24">Poster 9:16</th>
                        <th class="py-3 px-4">Tiêu đề &amp; Nguồn YouTube</th>
                        <th class="py-3 px-4">Sản phẩm gắn kèm</th>
                        <th class="py-3 px-4 text-center">Lượt mở</th>
                        <th class="py-3 px-4 text-center">Trạng thái</th>
                        <th class="py-3 px-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody id="videos-sortable-body" class="divide-y divide-slate-100 text-xs">
                    @forelse($videos as $video)
                        <tr data-video-id="{{ $video->id }}"
                            @if($canReorder)
                                draggable="true"
                                @dragstart="dragStart($event, {{ $video->id }})"
                                @dragover.prevent
                                @drop.prevent="dropOn({{ $video->id }})"
                            @endif
                            class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 text-center {{ $canReorder ? 'cursor-grab' : '' }}">
                                <span class="video-sort-badge inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[11px] font-bold">
                                    @if($canReorder)
                                        <i class="fa-solid fa-grip-vertical text-slate-400"></i>
                                    @endif
                                    <span class="sort-num">#{{ $video->sort_order }}</span>
                                </span>
                            </td>

                            <td class="py-3 px-4">
                                <button type="button"
                                        @click="openPreview({{ $video->id }})"
                                        class="relative w-12 aspect-[9/16] rounded-lg overflow-hidden bg-slate-900 border border-slate-200 group cursor-pointer block"
                                        title="Xem thử video">
                                    <img src="{{ $video->resolvedThumbnailUrl() }}"
                                         alt="{{ $video->title }}"
                                         class="w-full h-full object-cover"
                                         onerror="this.src='/images/placeholder.svg'">
                                    <span class="absolute inset-0 bg-slate-950/35 group-hover:bg-slate-950/15 flex items-center justify-center transition-colors">
                                        <i class="fa-solid fa-play text-white text-[10px]"></i>
                                    </span>
                                </button>
                            </td>

                            <td class="py-3 px-4 max-w-sm">
                                <div class="font-bold text-slate-900 line-clamp-2 leading-snug">{{ $video->title }}</div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[10px]">
                                    <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 font-mono font-semibold">
                                        YT: {{ $video->youtube_id }}
                                    </span>
                                    @if($video->badge_text)
                                        <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 font-bold uppercase">
                                            {{ $video->badge_text }}
                                        </span>
                                    @endif
                                    @if($video->duration_label)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono">{{ $video->duration_label }}</span>
                                    @endif
                                    <span class="px-1.5 py-0.5 rounded {{ $video->source_type === 'youtube_rss' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $video->source_type === 'youtube_rss' ? 'YouTube RSS' : 'Thủ công' }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-1 truncate">
                                    {{ $video->channel_name ?: 'D&D Review' }} &bull;
                                    <a href="{{ $video->video_url }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline">Mở link gốc &nearr;</a>
                                </div>
                            </td>

                            <td class="py-3 px-4">
                                @if($video->product)
                                    <div class="font-semibold text-slate-800 line-clamp-1 max-w-[200px]">{{ $video->product->name }}</div>
                                    <div class="text-[11px] text-blue-600 font-bold tabular-nums mt-0.5">
                                        {{ number_format((float) ($video->product->sale_price ?? $video->product->base_price), 0, ',', '.') }} đ
                                    </div>
                                @else
                                    <span class="text-slate-400">Chưa gắn sản phẩm</span>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-center font-mono font-bold tabular-nums text-slate-800">
                                {{ number_format($video->views_count) }}
                            </td>

                            <td class="py-3 px-4 text-center">
                                <form action="{{ route('admin.marketing.videos.toggle-status', $video) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border cursor-pointer {{ $video->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $video->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        <span>{{ $video->is_active ? 'Hiển thị' : 'Tạm ẩn' }}</span>
                                    </button>
                                </form>
                            </td>

                            <td class="py-3 px-4 text-right space-x-1 whitespace-nowrap">
                                <button type="button" @click="openEdit({{ $video->id }})"
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-blue-50 hover:text-blue-700 text-xs font-semibold cursor-pointer">
                                    Sửa
                                </button>

                                <form action="{{ route('admin.marketing.videos.destroy', $video) }}" method="POST" class="inline"
                                      data-confirm="Video [{{ $video->title }}] sẽ bị xóa vĩnh viễn."
                                      data-confirm-title="Xóa video?"
                                      data-confirm-button="Xóa">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-semibold cursor-pointer">
                                        Xóa
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-xs text-slate-500">
                                Chưa có video YouTube Shorts nào. Bấm <strong>Thêm Video / Shorts</strong> hoặc đồng bộ từ RSS Kênh YouTube ở trên.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($videos->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $videos->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Create / Edit Video -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="modalOpen = false" class="w-full max-w-3xl rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <div>
                    <h2 class="text-base font-bold text-slate-900" x-text="isEdit ? 'Cập nhật Video Review / Shorts' : 'Thêm Video YouTube Shorts mới'"></h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Hỗ trợ link YouTube Shorts, Watch, youtu.be hoặc Video ID 11 ký tự.</p>
                </div>
                <button type="button" @click="modalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form :action="formAction" method="POST" enctype="multipart/form-data" class="p-6 max-h-[82vh] overflow-y-auto">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
                    <!-- Left Form Fields -->
                    <div class="md:col-span-8 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Liên kết YouTube / YouTube Shorts <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input type="text"
                                       name="video_url"
                                       x-model="formData.video_url"
                                       @input="onVideoUrlInput()"
                                       placeholder="https://www.youtube.com/shorts/xxxxxxxxxxx"
                                       required
                                       class="min-h-0 h-10 flex-1 px-3 rounded-lg border border-slate-200 text-xs font-mono">
                                <button type="button"
                                        @click="fetchYouTubeMetadata(true)"
                                        :disabled="!detectedId || inspecting"
                                        class="h-10 px-3 rounded-lg bg-slate-900 hover:bg-blue-600 disabled:opacity-50 text-white text-xs font-semibold whitespace-nowrap cursor-pointer inline-flex items-center justify-center gap-1.5">
                                    <i class="fa-solid fa-wand-magic-sparkles text-[11px]"></i>
                                    <span x-text="inspecting ? 'Đang lấy...' : 'Lấy tiêu đề & ảnh thật'"></span>
                                </button>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px]">
                                <template x-if="detectedId">
                                    <span class="text-emerald-700 font-semibold">
                                        <i class="fa-solid fa-circle-check mr-1"></i>YouTube ID: <code class="font-mono" x-text="detectedId"></code>
                                    </span>
                                </template>
                                <template x-if="inspectMessage">
                                    <span class="font-semibold" :class="inspectError ? 'text-rose-600' : 'text-blue-600'" x-text="inspectMessage"></span>
                                </template>
                                <template x-if="formData.video_url && !detectedId">
                                    <span class="text-rose-600 font-semibold">
                                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>Chưa nhận diện được mã video YouTube (11 ký tự)
                                    </span>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Tiêu đề hiển thị <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   name="title"
                                   x-model="formData.title"
                                   placeholder="VD: Trên tay iPhone 16 Pro Max sau 30 ngày dùng thực tế"
                                   required
                                   class="min-h-0 h-10 w-full px-3 rounded-lg border border-slate-200 text-xs">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tên kênh / Nguồn</label>
                                <input type="text" name="channel_name" x-model="formData.channel_name" placeholder="D&D Review"
                                       class="min-h-0 h-10 w-full px-3 rounded-lg border border-slate-200 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nhãn Badge</label>
                                <input type="text" name="badge_text" x-model="formData.badge_text" placeholder="SHORTS / MỞ HỘP"
                                       class="min-h-0 h-10 w-full px-3 rounded-lg border border-slate-200 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Thời lượng</label>
                                <input type="text" name="duration_label" x-model="formData.duration_label" placeholder="0:58"
                                       class="min-h-0 h-10 w-full px-3 rounded-lg border border-slate-200 text-xs font-mono">
                            </div>
                        </div>

                        <div class="relative" @click.outside="productDropdownOpen = false">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Gắn sản phẩm để khách mua ngay khi xem</label>
                            <input type="hidden" name="product_id" :value="formData.product_id">

                            <template x-if="selectedProduct">
                                <div class="mb-2 flex items-center gap-2.5 p-2 rounded-xl border border-blue-200 bg-blue-50/70">
                                    <img :src="selectedProduct.image_url || '/images/placeholder.svg'"
                                         :alt="selectedProduct.name"
                                         class="w-10 h-10 rounded-lg object-cover bg-white border border-slate-200 shrink-0"
                                         onerror="this.src='/images/placeholder.svg'">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-bold text-slate-900 truncate" x-text="selectedProduct.name"></p>
                                        <p class="text-[11px] text-slate-600 flex items-center gap-2">
                                            <span class="font-mono text-[10px] text-slate-500" x-show="selectedProduct.sku" x-text="selectedProduct.sku"></span>
                                            <span class="font-semibold text-blue-700" x-text="selectedProduct.price_formatted"></span>
                                        </p>
                                    </div>
                                    <button type="button"
                                            @click="clearSelectedProduct()"
                                            title="Bỏ gắn sản phẩm"
                                            class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-white transition-colors cursor-pointer shrink-0">
                                        <i class="fa-solid fa-xmark text-xs"></i>
                                    </button>
                                </div>
                            </template>

                            <div class="relative">
                                <i class="fa-solid fa-magnifying-glass text-slate-400 text-[11px] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                <input type="text"
                                       x-model="productQuery"
                                       @focus="openProductDropdown()"
                                       @input="onProductQueryInput()"
                                       @keydown.escape.stop="productDropdownOpen = false"
                                       autocomplete="off"
                                       placeholder="Gõ tên hoặc mã SKU sản phẩm để tìm nhanh..."
                                       class="min-h-0 h-10 w-full pl-8 pr-8 rounded-lg border border-slate-200 text-xs bg-white focus:border-blue-500 focus:outline-none">
                                <div class="absolute right-2.5 top-1/2 -translate-y-1/2 flex items-center">
                                    <i x-show="productSearching" class="fa-solid fa-spinner fa-spin text-blue-500 text-xs"></i>
                                    <button type="button"
                                            x-show="!productSearching && productQuery"
                                            @click="productQuery = ''; fetchProductResults('');"
                                            class="text-slate-400 hover:text-slate-600 cursor-pointer"
                                            aria-label="Xóa từ khóa">
                                        <i class="fa-solid fa-circle-xmark text-xs"></i>
                                    </button>
                                </div>
                            </div>

                            <div x-show="productDropdownOpen"
                                 x-cloak
                                 class="absolute left-0 right-0 mt-1 z-30 rounded-xl bg-white border border-slate-200 shadow-xl overflow-hidden">
                                <div class="px-3 py-1.5 bg-slate-50 border-b border-slate-100 flex items-center justify-between text-[10px] font-semibold text-slate-500">
                                    <span x-text="productQuery.trim() ? 'Kết quả tìm kiếm' : 'Sản phẩm gợi ý (gõ để tìm trong toàn bộ kho)'"></span>
                                    <span x-text="productResults.length + ' SP'"></span>
                                </div>
                                <div class="max-h-60 overflow-y-auto divide-y divide-slate-100">
                                    <template x-if="!productSearching && productResults.length === 0">
                                        <div class="px-3 py-4 text-center text-xs text-slate-400">
                                            Không tìm thấy sản phẩm phù hợp.
                                        </div>
                                    </template>
                                    <template x-for="item in productResults" :key="item.id">
                                        <button type="button"
                                                @click="selectProduct(item)"
                                                class="w-full px-3 py-2 flex items-center gap-2.5 text-left hover:bg-blue-50 transition-colors cursor-pointer"
                                                :class="String(formData.product_id) === String(item.id) ? 'bg-blue-50/80' : ''">
                                            <img :src="item.image_url || '/images/placeholder.svg'"
                                                 :alt="item.name"
                                                 class="w-9 h-9 rounded-lg object-cover bg-slate-100 border border-slate-200 shrink-0"
                                                 onerror="this.src='/images/placeholder.svg'">
                                            <div class="flex-1 min-w-0">
                                                <p class="text-xs font-semibold text-slate-800 truncate" x-text="item.name"></p>
                                                <p class="text-[11px] text-slate-500 flex items-center gap-2">
                                                    <span class="font-mono text-[10px]" x-show="item.sku" x-text="item.sku"></span>
                                                    <span class="font-semibold text-blue-600" x-text="item.price_formatted"></span>
                                                </p>
                                            </div>
                                            <i x-show="String(formData.product_id) === String(item.id)"
                                               class="fa-solid fa-check text-blue-600 text-xs shrink-0"></i>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tải ảnh bìa riêng (tùy chọn)</label>
                                <input type="file" name="thumbnail_file" accept="image/*" @change="onFileSelect($event)"
                                       class="text-xs text-slate-600">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Hoặc dán link ảnh bìa</label>
                                <input type="text" name="thumbnail_url" x-model="formData.thumbnail_url"
                                       placeholder="Bỏ trống để tự lấy thumbnail YouTube"
                                       class="min-h-0 h-10 w-full px-3 rounded-lg border border-slate-200 text-xs">
                            </div>
                        </div>

                        <template x-if="isEdit && formData.thumbnail_url">
                            <label class="inline-flex items-center gap-2 text-xs text-rose-700 font-semibold cursor-pointer">
                                <input type="checkbox" name="remove_thumbnail" value="1" x-model="removeThumbnail">
                                <span>Xóa ảnh bìa tùy chỉnh &amp; quay về thumbnail mặc định từ YouTube</span>
                            </label>
                        </template>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-1">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Thứ tự</label>
                                <input type="number" name="sort_order" x-model="formData.sort_order" min="0"
                                       class="min-h-0 h-10 w-full px-3 rounded-lg border border-slate-200 text-xs font-mono">
                            </div>

                            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer pt-5">
                                <input type="hidden" name="is_short" value="0">
                                <input type="checkbox" name="is_short" value="1" x-model="formData.is_short">
                                <span>Khung dọc 9:16 (Shorts)</span>
                            </label>

                            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer pt-5">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" x-model="formData.is_active">
                                <span>Hiển thị ngay</span>
                            </label>
                        </div>
                    </div>

                    <!-- Right Live 9:16 Preview + In-Form Playback Test -->
                    <div class="md:col-span-4 flex flex-col items-center justify-start bg-slate-50 rounded-2xl p-4 border border-slate-200/80 space-y-3">
                        <div class="w-full flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Xem trước thẻ</span>
                            <template x-if="detectedId">
                                <button type="button"
                                        @click="inlinePlayPreview = !inlinePlayPreview"
                                        class="px-2 py-1 rounded-md text-[10px] font-bold cursor-pointer transition-colors"
                                        :class="inlinePlayPreview ? 'bg-rose-600 text-white' : 'bg-blue-600 text-white hover:bg-blue-700'">
                                    <span x-text="inlinePlayPreview ? 'Dừng phát thử' : 'Phát thử video'"></span>
                                </button>
                            </template>
                        </div>

                        <div class="relative w-44 rounded-2xl overflow-hidden bg-slate-900 shadow-lg border border-slate-800"
                             :class="formData.is_short ? 'aspect-[9/16]' : 'aspect-video w-full'">
                            <template x-if="inlinePlayPreview && detectedId">
                                <iframe :src="`https://www.youtube-nocookie.com/embed/${detectedId}?autoplay=1&rel=0`"
                                        class="w-full h-full border-0"
                                        allow="autoplay; encrypted-media; picture-in-picture"
                                        allowfullscreen></iframe>
                            </template>

                            <template x-if="!inlinePlayPreview">
                                <div class="w-full h-full relative">
                                    <img :src="resolvedPreviewPoster()"
                                         alt="Preview poster"
                                         class="w-full h-full object-cover"
                                         onerror="this.src='/images/placeholder.svg'">
                                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
                                    <button type="button"
                                            @click="if (detectedId) inlinePlayPreview = true"
                                            class="absolute inset-0 flex items-center justify-center cursor-pointer">
                                        <div class="w-11 h-11 rounded-full bg-white/90 text-slate-900 flex items-center justify-center shadow-lg">
                                            <i class="fa-solid fa-play ml-0.5 text-sm"></i>
                                        </div>
                                    </button>
                                    <div class="absolute top-2.5 left-2.5 flex items-center gap-1">
                                        <span class="px-2 py-0.5 rounded-full bg-blue-600 text-white text-[9px] font-black uppercase"
                                              x-text="formData.badge_text || 'SHORTS'"></span>
                                        <span x-show="formData.duration_label"
                                              class="px-1.5 py-0.5 rounded-full bg-slate-950/80 text-white font-mono text-[9px]"
                                              x-text="formData.duration_label"></span>
                                    </div>
                                    <div class="absolute bottom-2.5 inset-x-2.5 space-y-0.5">
                                        <div class="text-[10px] text-slate-300 font-semibold truncate" x-text="formData.channel_name || 'D&D Review'"></div>
                                        <div class="text-xs font-extrabold text-white line-clamp-2 leading-snug" x-text="formData.title || 'Tiêu đề video review...'"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="modalOpen = false"
                            class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 cursor-pointer">
                        Hủy
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">
                        Lưu Video
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Quick Preview Player Inside Admin -->
    <div x-show="previewOpen" x-cloak @click="closePreview()" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-xs">
        <div @click.stop class="w-full max-w-md rounded-2xl bg-slate-950 border border-slate-800 overflow-hidden shadow-2xl">
            <div class="px-4 py-3 border-b border-slate-800 flex items-center justify-between text-white">
                <span class="text-xs font-bold truncate" x-text="previewTitle"></span>
                <button type="button" @click="closePreview()" class="text-slate-400 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="aspect-[9/16] bg-black">
                <iframe x-show="previewEmbedUrl"
                        :src="previewEmbedUrl"
                        class="w-full h-full border-0"
                        allow="autoplay; encrypted-media; picture-in-picture"
                        allowfullscreen></iframe>
            </div>
        </div>
    </div>
</div>

<script>
function marketingVideoManager(config) {
    return {
        modalOpen: false,
        previewOpen: false,
        inlinePlayPreview: false,
        inspecting: false,
        inspectMessage: '',
        inspectError: false,
        inspectTimer: null,
        previewTitle: '',
        previewEmbedUrl: '',
        isEdit: false,
        formAction: config.storeUrl,
        detectedId: '',
        filePreviewUrl: '',
        removeThumbnail: false,
        draggingId: null,
        reorderMessage: '',
        productQuery: '',
        productResults: config.initialProducts || [],
        productDropdownOpen: false,
        productSearching: false,
        productSearchTimer: null,
        selectedProduct: null,
        formData: {
            title: '',
            video_url: '',
            thumbnail_url: '',
            channel_name: 'D&D Review',
            badge_text: 'SHORTS',
            duration_label: '0:58',
            product_id: '',
            sort_order: config.nextSortOrder,
            is_short: true,
            is_active: true,
        },
        extractYoutubeId(raw) {
            const val = String(raw || '').trim();
            if (!val) return '';
            if (/^[A-Za-z0-9_-]{11}$/.test(val)) return val;
            try {
                const u = new URL(val);
                const host = u.hostname.toLowerCase();
                if (!host.includes('youtube.com') && !host.includes('youtu.be') && !host.includes('youtube-nocookie.com')) {
                    return '';
                }
                if (host.includes('youtu.be')) {
                    const seg = u.pathname.replace(/^\/+/, '').split('/')[0] || '';
                    return /^[A-Za-z0-9_-]{11}$/.test(seg) ? seg : '';
                }
                const pathMatch = u.pathname.match(/^\/(?:shorts|embed|live|v)\/([A-Za-z0-9_-]{11})(?:$|\/)/);
                if (pathMatch) return pathMatch[1];
                const v = u.searchParams.get('v') || '';
                return /^[A-Za-z0-9_-]{11}$/.test(v) ? v : '';
            } catch (e) {
                return '';
            }
        },
        onVideoUrlInput() {
            this.detectedId = this.extractYoutubeId(this.formData.video_url);
            this.inlinePlayPreview = false;
            this.inspectMessage = '';
            this.inspectError = false;
            clearTimeout(this.inspectTimer);
            if (!this.detectedId || this.isEdit) return;
            this.inspectTimer = setTimeout(() => {
                if (!this.formData.title.trim()) {
                    this.fetchYouTubeMetadata(false);
                }
            }, 450);
        },
        async fetchYouTubeMetadata(overwriteTitle = true) {
            if (!this.detectedId || !config.inspectUrl) return;
            this.inspecting = true;
            this.inspectMessage = '';
            this.inspectError = false;
            try {
                const res = await fetch(config.inspectUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                    },
                    body: JSON.stringify({ video_url: this.formData.video_url }),
                });
                const json = await res.json();
                if (!res.ok || !json.success || !json.data) {
                    this.inspectError = true;
                    this.inspectMessage = json.message || 'Không lấy được thông tin từ YouTube.';
                    return;
                }
                if (overwriteTitle || !this.formData.title.trim()) {
                    this.formData.title = json.data.title || this.formData.title;
                }
                if (overwriteTitle || !this.formData.channel_name.trim() || this.formData.channel_name === 'D&D Review') {
                    this.formData.channel_name = json.data.channel_name || this.formData.channel_name;
                }
                if (json.data.thumbnail_url && !this.filePreviewUrl) {
                    this.formData.thumbnail_url = json.data.thumbnail_url;
                }
                this.formData.is_short = Boolean(json.data.is_short);
                this.inspectMessage = 'Đã đồng bộ tiêu đề & ảnh thật từ YouTube!';
            } catch (e) {
                this.inspectError = true;
                this.inspectMessage = 'Lỗi kết nối YouTube oEmbed.';
            } finally {
                this.inspecting = false;
            }
        },
        resolvedPreviewPoster() {
            if (this.filePreviewUrl) return this.filePreviewUrl;
            if (!this.removeThumbnail && this.formData.thumbnail_url) return this.formData.thumbnail_url;
            if (this.detectedId) return `https://i.ytimg.com/vi/${this.detectedId}/hqdefault.jpg`;
            return '/images/placeholder.svg';
        },
        onFileSelect(evt) {
            const file = evt.target.files?.[0];
            if (this.filePreviewUrl) {
                URL.revokeObjectURL(this.filePreviewUrl);
                this.filePreviewUrl = '';
            }
            if (file) {
                this.filePreviewUrl = URL.createObjectURL(file);
                this.inlinePlayPreview = false;
            }
        },
        openProductDropdown() {
            this.productDropdownOpen = true;
            if (!this.productQuery.trim() && this.productResults.length === 0) {
                this.productResults = config.initialProducts || [];
            }
        },
        onProductQueryInput() {
            this.productDropdownOpen = true;
            clearTimeout(this.productSearchTimer);
            const q = this.productQuery.trim();
            if (!q) {
                this.productSearching = false;
                this.productResults = config.initialProducts || [];
                return;
            }
            this.productSearchTimer = setTimeout(() => {
                this.fetchProductResults(q);
            }, 250);
        },
        async fetchProductResults(query) {
            if (!config.productSearchUrl) return;
            this.productSearching = true;
            try {
                const url = `${config.productSearchUrl}?q=${encodeURIComponent(query)}`;
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                });
                const json = await res.json();
                if (res.ok && json.success && Array.isArray(json.products)) {
                    this.productResults = json.products;
                }
            } catch (e) {
                console.error(e);
            } finally {
                this.productSearching = false;
            }
        },
        selectProduct(item) {
            this.formData.product_id = String(item.id);
            this.selectedProduct = item;
            this.productQuery = '';
            this.productDropdownOpen = false;
        },
        clearSelectedProduct() {
            this.formData.product_id = '';
            this.selectedProduct = null;
        },
        openCreate() {
            this.isEdit = false;
            this.inlinePlayPreview = false;
            this.inspectMessage = '';
            this.inspectError = false;
            this.formAction = config.storeUrl;
            this.removeThumbnail = false;
            this.filePreviewUrl = '';
            this.selectedProduct = null;
            this.productQuery = '';
            this.productResults = config.initialProducts || [];
            this.productDropdownOpen = false;
            this.formData = {
                title: '',
                video_url: '',
                thumbnail_url: '',
                channel_name: 'D&D Review',
                badge_text: 'SHORTS',
                duration_label: '0:58',
                product_id: '',
                sort_order: config.nextSortOrder,
                is_short: true,
                is_active: true,
            };
            this.detectedId = '';
            this.modalOpen = true;
        },
        openEdit(videoId) {
            const item = config.videosMap?.[videoId];
            if (!item) return;
            this.isEdit = true;
            this.formAction = item.update_url;
            this.removeThumbnail = false;
            this.filePreviewUrl = '';
            this.selectedProduct = item.product || null;
            this.productQuery = '';
            this.productResults = config.initialProducts || [];
            this.productDropdownOpen = false;
            this.formData = {
                title: item.title,
                video_url: item.video_url,
                thumbnail_url: item.thumbnail_url || '',
                channel_name: item.channel_name || '',
                badge_text: item.badge_text || '',
                duration_label: item.duration_label || '',
                product_id: item.product_id || '',
                sort_order: item.sort_order,
                is_short: Boolean(item.is_short),
                is_active: Boolean(item.is_active),
            };
            this.detectedId = item.youtube_id || this.extractYoutubeId(item.video_url);
            this.modalOpen = true;
        },
        openPreview(videoId) {
            const item = config.videosMap?.[videoId];
            if (!item) return;
            this.previewTitle = item.title;
            this.previewEmbedUrl = `https://www.youtube-nocookie.com/embed/${item.youtube_id}?autoplay=1&rel=0`;
            this.previewOpen = true;
        },
        closePreview() {
            this.previewOpen = false;
            this.previewEmbedUrl = '';
        },
        dragStart(evt, id) {
            if (!config.canReorder) return;
            this.draggingId = id;
            if (evt.dataTransfer) {
                evt.dataTransfer.effectAllowed = 'move';
            }
        },
        async dropOn(targetId) {
            if (!config.canReorder || !this.draggingId || this.draggingId === targetId) return;
            const tbody = document.getElementById('videos-sortable-body');
            if (!tbody) return;
            const dragEl = tbody.querySelector(`tr[data-video-id="${this.draggingId}"]`);
            const targetEl = tbody.querySelector(`tr[data-video-id="${targetId}"]`);
            if (!dragEl || !targetEl) return;

            const rows = Array.from(tbody.querySelectorAll('tr[data-video-id]'));
            if (rows.indexOf(dragEl) < rows.indexOf(targetEl)) {
                targetEl.after(dragEl);
            } else {
                targetEl.before(dragEl);
            }
            this.draggingId = null;

            const orderedIds = Array.from(tbody.querySelectorAll('tr[data-video-id]')).map((tr, i) => {
                const num = tr.querySelector('.sort-num');
                if (num) num.textContent = `#${i + 1}`;
                return Number(tr.getAttribute('data-video-id'));
            });

            try {
                const res = await fetch(config.reorderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                    },
                    body: JSON.stringify({ order: orderedIds }),
                });
                const json = await res.json();
                if (json.success) {
                    this.reorderMessage = json.message || 'Đã lưu thứ tự mới!';
                    setTimeout(() => { this.reorderMessage = ''; }, 2500);
                }
            } catch (e) {
                console.error(e);
            }
        }
    };
}
</script>
@endsection
