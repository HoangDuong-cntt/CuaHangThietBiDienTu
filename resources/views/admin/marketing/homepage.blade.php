@extends('layouts.admin')

@section('title', 'Bố cục & Lối tắt Trang chủ')

@section('content')
<div class="space-y-8" x-data="homepageManager({
    reorderSectionsUrl: '{{ route('admin.marketing.homepage.sections.reorder') }}',
    reorderShortcutsUrl: '{{ route('admin.marketing.homepage.shortcuts.reorder') }}',
    storeShortcutUrl: '{{ route('admin.marketing.homepage.shortcuts.store') }}',
    csrfToken: '{{ csrf_token() }}'
})" @keydown.escape.window="shortcutModalOpen = false">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 flex items-center gap-2.5">
                <span>Bố cục Khối Trang chủ &amp; Lối tắt Tiếp thị</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-violet-50 text-violet-700 border border-violet-200">
                    HOMEPAGE BUILDER
                </span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Kéo thả sắp xếp thứ tự các phần trên trang chủ, bật/tắt nhanh từng khối và quản lý dải lối tắt ưu đãi (Quick Promo Shortcuts).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.banners.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold">
                <i class="fa-regular fa-images text-blue-500"></i>
                <span>Quản lý Banner</span>
            </a>

            <a href="{{ route('admin.marketing.campaigns.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold">
                <i class="fa-solid fa-bolt text-rose-500"></i>
                <span>Chiến dịch Hot Sale</span>
            </a>

            <a href="{{ route('admin.marketing.videos.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold">
                <i class="fa-solid fa-play text-blue-600"></i>
                <span>Video Shorts</span>
            </a>

            <a href="{{ route('home') }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                <i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i>
                <span>Xem trang chủ</span>
            </a>
        </div>
    </div>

    <!-- 1. QUICK PROMO SHORTCUTS -->
    <section class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/70">
            <div>
                <h2 class="text-sm font-bold text-slate-900">1. Lối tắt Đặc quyền &amp; Khuyến mãi (Quick Promo Shortcuts)</h2>
                <p class="text-[11px] text-slate-500">Hiển thị ngay dưới khối Hero (VD: Hot Sale, Thu cũ đổi mới, Máy cũ Like New, HSSV, Bảo hành...).</p>
            </div>
            <div class="flex items-center gap-2">
                <span x-show="shortcutMessage" x-cloak class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-semibold" x-text="shortcutMessage"></span>
                <button type="button" @click="openCreateShortcut()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">
                    <i class="fa-solid fa-plus"></i>
                    <span>Thêm lối tắt</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-2.5 px-4 w-20 text-center">Thứ tự</th>
                        <th class="py-2.5 px-4">Icon / Tên lối tắt</th>
                        <th class="py-2.5 px-4">Nhãn Badge</th>
                        <th class="py-2.5 px-4">Liên kết</th>
                        <th class="py-2.5 px-4 text-center">Trạng thái</th>
                        <th class="py-2.5 px-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody id="shortcuts-sortable-body" class="divide-y divide-slate-100 text-xs">
                    @forelse($shortcuts as $shortcut)
                        @php
                            $shortcutPayload = [
                                'id' => $shortcut->id,
                                'title' => $shortcut->title,
                                'icon_class' => $shortcut->icon_class ?: 'fa-solid fa-bolt',
                                'image_url' => $shortcut->image_url,
                                'badge_text' => $shortcut->badge_text,
                                'badge_color' => $shortcut->badge_color ?: 'rose',
                                'link_url' => $shortcut->link_url,
                                'sort_order' => $shortcut->sort_order,
                                'is_active' => (bool) $shortcut->is_active,
                            ];
                        @endphp
                        <tr data-shortcut-id="{{ $shortcut->id }}"
                            draggable="true"
                            @dragstart="dragStartShortcut($event, {{ $shortcut->id }})"
                            @dragover.prevent
                            @drop.prevent="dropShortcut($event, {{ $shortcut->id }})"
                            class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 text-center cursor-grab">
                                <span class="shortcut-sort-badge inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[11px] font-bold">
                                    <i class="fa-solid fa-grip-vertical text-slate-400"></i>
                                    <span class="sort-num">#{{ $shortcut->sort_order }}</span>
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                        <i class="{{ $shortcut->icon_class ?: 'fa-solid fa-bolt' }}"></i>
                                    </span>
                                    <span class="font-bold text-slate-800">{{ $shortcut->title }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                @if($shortcut->badge_text)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        {{ $shortcut->badge_text }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px] text-blue-600">{{ $shortcut->link_url }}</td>
                            <td class="py-3 px-4 text-center">
                                <form action="{{ route('admin.marketing.homepage.shortcuts.toggle', $shortcut) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit"
                                            class="px-2.5 py-1 rounded-full text-[11px] font-semibold border cursor-pointer {{ $shortcut->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                        {{ $shortcut->is_active ? 'Hiển thị' : 'Tạm ẩn' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 px-4 text-right space-x-1">
                                <button type="button" @click='openEditShortcut(@json($shortcutPayload))'
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-blue-50 text-xs font-semibold cursor-pointer">
                                    Sửa
                                </button>
                                <form action="{{ route('admin.marketing.homepage.shortcuts.destroy', $shortcut) }}" method="POST" class="inline"
                                      data-confirm="Lối tắt [{{ $shortcut->title }}] sẽ bị xóa."
                                      data-confirm-title="Xóa lối tắt?"
                                      data-confirm-button="Xóa">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 text-xs font-semibold cursor-pointer">
                                        Xóa
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-xs text-slate-400">Chưa có lối tắt khuyến mãi nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- 2. HOMEPAGE SECTIONS ORDER & VISIBILITY -->
    <section class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <div>
                <h2 class="text-sm font-bold text-slate-900">2. Thứ tự &amp; Hiển thị các khối Trang chủ (Kéo thả để sắp xếp)</h2>
                <p class="text-[11px] text-slate-500">Bật/tắt hoặc đổi tiêu đề từng khu vực trên trang chủ mà không cần chỉnh sửa code.</p>
            </div>
            <span x-show="sectionMessage" x-cloak class="px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold" x-text="sectionMessage"></span>
        </div>

        <div id="sections-sortable-body" class="divide-y divide-slate-100">
            @foreach($sections as $section)
                <form method="POST"
                      action="{{ route('admin.marketing.homepage.sections.update', $section) }}"
                      data-section-id="{{ $section->id }}"
                      draggable="true"
                      @dragstart="dragStartSection($event, {{ $section->id }})"
                      @dragover.prevent
                      @drop.prevent="dropSection($event, {{ $section->id }})"
                      class="p-4 flex flex-col lg:flex-row lg:items-center gap-3 hover:bg-slate-50/60">
                    @csrf
                    @method('PUT')

                    <div class="flex items-center gap-3 lg:w-56 shrink-0 cursor-grab">
                        <i class="fa-solid fa-grip-vertical text-slate-300"></i>
                        <span class="section-sort-badge px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[11px] font-bold text-slate-700">#{{ $section->sort_order }}</span>
                        <span class="text-[11px] font-mono text-blue-600 font-semibold">{{ $section->key }}</span>
                    </div>

                    <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <input type="text" name="title" value="{{ $section->title }}" required maxlength="180"
                               class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-800">
                        <input type="text" name="subtitle" value="{{ $section->subtitle }}" maxlength="255" placeholder="Mô tả phụ..."
                               class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs text-slate-600">
                    </div>

                    <div class="flex items-center justify-between lg:justify-end gap-3 shrink-0">
                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none text-xs font-semibold text-slate-700">
                            <input type="hidden" name="is_visible" value="0">
                            <input type="checkbox" name="is_visible" value="1" @checked($section->is_visible) class="rounded border-slate-300 text-blue-600">
                            <span>Hiển thị</span>
                        </label>
                        <button type="submit"
                                class="px-3.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                            Lưu
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </section>

    <!-- Modal Create / Edit Shortcut -->
    <div x-show="shortcutModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-xs">
        <div @click.away="shortcutModalOpen = false" class="w-full max-w-lg rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <h3 class="text-base font-bold text-slate-900" x-text="shortcutIsEdit ? 'Chỉnh sửa Lối tắt' : 'Thêm Lối tắt mới'"></h3>
                <button type="button" @click="shortcutModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form :action="shortcutFormAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="shortcutIsEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tên lối tắt <span class="text-rose-500">*</span></label>
                    <input type="text" name="title" x-model="shortcutData.title" required maxlength="80" placeholder="Ví dụ: Thu cũ đổi mới"
                           class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs">
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-700">Chọn Biểu tượng (Icon trực quan)</label>
                    <div class="flex items-center gap-2">
                        <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center text-base shrink-0">
                            <i :class="shortcutData.icon_class || 'fa-solid fa-bolt'"></i>
                        </span>
                        <input type="text" name="icon_class" x-model="shortcutData.icon_class" maxlength="80" placeholder="fa-solid fa-bolt"
                               class="flex-1 px-3 py-2 rounded-lg border border-slate-300 text-xs font-mono">
                    </div>
                    <div class="grid grid-cols-8 gap-1.5 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                        <template x-for="ic in iconPresets" :key="ic">
                            <button type="button" @click="shortcutData.icon_class = ic"
                                    :class="shortcutData.icon_class === ic ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:border-blue-400'"
                                    class="h-8 rounded-lg border flex items-center justify-center text-xs transition-colors cursor-pointer">
                                <i :class="ic"></i>
                            </button>
                        </template>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Màu Badge</label>
                    <select name="badge_color" x-model="shortcutData.badge_color" class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs">
                        @foreach($badgeColors as $colorKey => $colorLabel)
                            <option value="{{ $colorKey }}">{{ $colorLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Badge nổi bật (tùy chọn)</label>
                        <input type="text" name="badge_text" x-model="shortcutData.badge_text" maxlength="30" placeholder="HOT / -50% / 0%"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Thứ tự</label>
                        <input type="number" name="sort_order" x-model="shortcutData.sort_order" min="0"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-mono">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-slate-700">Đường dẫn liên kết <span class="text-rose-500">*</span></label>
                    <input type="text" name="link_url" x-model="shortcutData.link_url" required maxlength="2048" placeholder="/shop?sort=sale"
                           class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-mono">
                    <div class="grid grid-cols-2 gap-2">
                        <select @change="if($event.target.value){ shortcutData.link_url = $event.target.value; $event.target.value = ''; }"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-slate-50 text-[11px]">
                            <option value="">+ Chọn Danh mục / Trang...</option>
                            <option value="/uu-dai-hssv">Đặc quyền Ưu đãi HSSV (/uu-dai-hssv)</option>
                            <option value="#ai-chat">Mở hộp thoại Tư vấn AI (#ai-chat)</option>
                            <option value="/thu-cu-doi-moi">Thu cũ đổi mới (/thu-cu-doi-moi)</option>
                            <option value="/shop?sort=sale">Ưu đãi giảm giá sâu</option>
                            <option value="/shop?sort=bestseller">Sản phẩm bán chạy</option>
                            <option value="/warranty">Tra cứu bảo hành</option>
                            <option value="/compare">So sánh sản phẩm</option>
                            @foreach($categories as $cat)
                                <option value="/shop?category={{ $cat->slug }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        <select @change="if($event.target.value){ shortcutData.link_url = $event.target.value; $event.target.value = ''; }"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-slate-50 text-[11px]">
                            <option value="">+ Chọn Thương hiệu...</option>
                            @foreach($brands as $brand)
                                <option value="/shop?brands={{ $brand->id }}">{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="shortcutData.is_active" class="rounded border-slate-300 text-blue-600">
                    <span class="text-xs font-semibold text-slate-700">Kích hoạt hiển thị lối tắt</span>
                </label>

                <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="shortcutModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold cursor-pointer">Hủy</button>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">Lưu lối tắt</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function homepageManager(config) {
    return {
        shortcutModalOpen: false,
        shortcutIsEdit: false,
        shortcutFormAction: config.storeShortcutUrl,
        sectionMessage: '',
        shortcutMessage: '',
        draggingSectionId: null,
        draggingShortcutId: null,
        iconPresets: [
            'fa-solid fa-bolt', 'fa-solid fa-fire', 'fa-solid fa-percent', 'fa-solid fa-tag',
            'fa-solid fa-arrows-rotate', 'fa-solid fa-credit-card', 'fa-solid fa-graduation-cap', 'fa-solid fa-shield-halved',
            'fa-solid fa-laptop', 'fa-solid fa-mobile-screen-button', 'fa-solid fa-tablet-screen-button', 'fa-solid fa-headphones',
            'fa-solid fa-keyboard', 'fa-solid fa-desktop', 'fa-solid fa-wand-magic-sparkles', 'fa-solid fa-gift',
            'fa-solid fa-truck-fast', 'fa-solid fa-star', 'fa-solid fa-award', 'fa-solid fa-ticket',
            'fa-solid fa-scale-balanced', 'fa-solid fa-bag-shopping', 'fa-solid fa-clock', 'fa-solid fa-crown',
        ],
        shortcutData: {
            title: '',
            icon_class: 'fa-solid fa-bolt',
            badge_text: '',
            badge_color: 'rose',
            link_url: '/shop',
            sort_order: 1,
            is_active: true,
        },

        openCreateShortcut() {
            this.shortcutIsEdit = false;
            this.shortcutFormAction = config.storeShortcutUrl;
            this.shortcutData = {
                title: '',
                icon_class: 'fa-solid fa-bolt',
                badge_text: 'HOT',
                badge_color: 'rose',
                link_url: '/shop?sort=bestseller',
                sort_order: 1,
                is_active: true,
            };
            this.shortcutModalOpen = true;
        },

        openEditShortcut(item) {
            this.shortcutIsEdit = true;
            this.shortcutFormAction = '/admin/marketing/homepage/shortcuts/' + item.id;
            this.shortcutData = { ...item };
            this.shortcutModalOpen = true;
        },

        dragStartSection(e, id) {
            this.draggingSectionId = id;
            e.dataTransfer.effectAllowed = 'move';
        },

        async dropSection(e, targetId) {
            if (!this.draggingSectionId || this.draggingSectionId === targetId) return;
            const wrap = document.getElementById('sections-sortable-body');
            const dragged = wrap.querySelector(`[data-section-id="${this.draggingSectionId}"]`);
            const target = wrap.querySelector(`[data-section-id="${targetId}"]`);
            if (dragged && target) {
                const items = Array.from(wrap.querySelectorAll('[data-section-id]'));
                if (items.indexOf(dragged) < items.indexOf(target)) {
                    target.after(dragged);
                } else {
                    target.before(dragged);
                }
                const ordered = Array.from(wrap.querySelectorAll('[data-section-id]'));
                ordered.forEach((el, idx) => {
                    const badge = el.querySelector('.section-sort-badge');
                    if (badge) badge.textContent = '#' + (idx + 1);
                });
                const order = ordered.map((el) => parseInt(el.dataset.sectionId, 10));
                const res = await fetch(config.reorderSectionsUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrfToken },
                    body: JSON.stringify({ order }),
                });
                const data = await res.json();
                if (data.success) {
                    this.sectionMessage = data.message;
                    setTimeout(() => { this.sectionMessage = ''; }, 3000);
                }
            }
            this.draggingSectionId = null;
        },

        dragStartShortcut(e, id) {
            this.draggingShortcutId = id;
            e.dataTransfer.effectAllowed = 'move';
        },

        async dropShortcut(e, targetId) {
            if (!this.draggingShortcutId || this.draggingShortcutId === targetId) return;
            const wrap = document.getElementById('shortcuts-sortable-body');
            const dragged = wrap.querySelector(`[data-shortcut-id="${this.draggingShortcutId}"]`);
            const target = wrap.querySelector(`[data-shortcut-id="${targetId}"]`);
            if (dragged && target) {
                const items = Array.from(wrap.querySelectorAll('[data-shortcut-id]'));
                if (items.indexOf(dragged) < items.indexOf(target)) {
                    target.after(dragged);
                } else {
                    target.before(dragged);
                }
                const ordered = Array.from(wrap.querySelectorAll('[data-shortcut-id]'));
                ordered.forEach((el, idx) => {
                    const num = el.querySelector('.sort-num');
                    if (num) num.textContent = '#' + (idx + 1);
                });
                const order = ordered.map((el) => parseInt(el.dataset.shortcutId, 10));
                const res = await fetch(config.reorderShortcutsUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrfToken },
                    body: JSON.stringify({ order }),
                });
                const data = await res.json();
                if (data.success) {
                    this.shortcutMessage = data.message;
                    setTimeout(() => { this.shortcutMessage = ''; }, 3000);
                }
            }
            this.draggingShortcutId = null;
        }
    };
}
</script>
@endsection
