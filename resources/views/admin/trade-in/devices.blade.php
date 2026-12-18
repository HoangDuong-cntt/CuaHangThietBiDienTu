@extends('layouts.admin')

@section('title', 'Bảng giá Thu cũ đổi mới')

@section('content')
@php
    $devicesMap = [];
    foreach ($devices as $dev) {
        $devicesMap[$dev->id] = [
            'id' => $dev->id,
            'category_id' => $dev->category_id ? (string) $dev->category_id : '',
            'brand_id' => $dev->brand_id ? (string) $dev->brand_id : '',
            'model_name' => $dev->model_name,
            'storage_variant' => $dev->storage_variant ?? '',
            'max_trade_in_price' => (float) $dev->max_trade_in_price,
            'bonus_percent' => (int) $dev->bonus_percent,
            'max_bonus_amount' => (float) $dev->max_bonus_amount,
            'accept_non_working' => (bool) $dev->accept_non_working,
            'is_active' => (bool) $dev->is_active,
            'sort_order' => (int) $dev->sort_order,
            'update_url' => route('admin.trade-in.devices.update', $dev),
        ];
    }
@endphp

<div class="space-y-6" x-data="tradeInDeviceManager({
    storeUrl: '{{ route('admin.trade-in.devices.store') }}',
    csrfToken: '{{ csrf_token() }}',
    nextSortOrder: {{ (int) $stats['next_sort_order'] }},
    devicesMap: @js($devicesMap)
})" @keydown.escape.window="modalOpen = false">

    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Bảng giá Thu cũ đổi mới</h1>
            <p class="text-xs text-slate-500 mt-1">
                Cấu hình giá thu tối đa (máy đẹp Loại 1) và mức trợ giá lên đời cho từng dòng máy.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.trade-in.settings.edit') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold">
                <i class="fa-solid fa-sliders text-amber-600"></i>
                <span>Quy tắc định giá (%)</span>
            </a>
            <a href="{{ route('admin.trade-in.requests.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold">
                <i class="fa-solid fa-clipboard-list text-blue-600"></i>
                <span>Phiếu yêu cầu thu cũ</span>
            </a>
            <a href="{{ route('trade-in.index') }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold">
                <i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i>
                <span>Xem trang định giá</span>
            </a>
            <button type="button" @click="openCreate()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                <i class="fa-solid fa-plus"></i>
                <span>Thêm dòng máy</span>
            </button>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="rounded-2xl bg-white border border-slate-200 p-4 flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tổng dòng máy trong bảng giá</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <i class="fa-solid fa-mobile-screen-button"></i>
            </span>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-4 flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Đang nhận thu mua</p>
                <p class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $stats['active'] }}</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i class="fa-solid fa-circle-check"></i>
            </span>
        </div>
    </div>

    <!-- One-Click Sync from Product Catalog -->
    <section class="rounded-2xl bg-slate-950 text-white p-5 border border-slate-800 shadow-sm space-y-4">
        <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4">
            <div class="space-y-1 max-w-xl">
                <div class="inline-flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded bg-blue-500/20 text-blue-300 border border-blue-400/30 font-mono text-[10px] font-bold uppercase">AUTO SYNC CATALOG</span>
                    <h2 class="text-sm font-bold text-white">Đồng bộ tự động từ Kho Sản phẩm (không cần nhập tay)</h2>
                </div>
                <p class="text-xs text-slate-300">
                    Tự động kéo toàn bộ sản phẩm đang bán vào bảng giá thu cũ theo % giá bán (làm tròn 50.000đ). Tự bỏ qua các dòng đã có nên không làm mất giá bạn đã chỉnh.
                </p>
            </div>

            <form action="{{ route('admin.trade-in.devices.sync-catalog') }}" method="POST"
                  class="flex flex-wrap items-end gap-2.5 shrink-0">
                @csrf
                <div>
                    <label class="block text-[10px] text-slate-400 font-semibold mb-1">Danh mục</label>
                    <select name="category_id" class="h-9 px-2.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white">
                        <option value="">Tất cả danh mục</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 font-semibold mb-1">% Giá thu</label>
                    <input type="number" name="trade_in_percent" value="70" min="20" max="90" required
                           class="h-9 w-20 px-2.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 font-semibold mb-1">% Trợ giá</label>
                    <input type="number" name="bonus_percent" value="{{ $pricingRules['default_bonus_percent'] ?? 10 }}" min="0" max="50" required
                           class="h-9 w-16 px-2.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 font-semibold mb-1">Trần trợ giá (đ)</label>
                    <input type="text" inputmode="numeric" data-vnd-input name="max_bonus_amount" value="{{ \App\Support\MoneyFormat::input($pricingRules['default_max_bonus_amount'] ?? 3000000) }}" required
                           class="h-9 w-32 px-2.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white font-mono">
                </div>
                <button type="submit"
                        class="h-9 px-4 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold whitespace-nowrap cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-rotate"></i>
                    <span>Đồng bộ từ Kho SP</span>
                </button>
            </form>
        </div>

        <div class="pt-4 border-t border-slate-800 flex flex-col xl:flex-row xl:items-end justify-between gap-4">
            <div class="space-y-0.5 max-w-xl">
                <p class="text-xs font-bold text-amber-300 uppercase tracking-wider">Điều chỉnh giá thu hàng loạt</p>
                <p class="text-[11px] text-slate-400">Tăng/giảm nhanh giá thu tối đa theo % hoặc VNĐ (tự làm tròn theo bước {{ number_format($pricingRules['rounding_step'] ?? 50000, 0, ',', '.') }} đ).</p>
            </div>
            <form method="POST" action="{{ route('admin.trade-in.devices.bulk-adjust') }}" x-data="{ adjustMode: 'percent' }" class="flex flex-wrap items-end gap-2">
                @csrf
                <div>
                    <label class="block text-[10px] text-slate-400 font-semibold mb-1">Danh mục áp dụng</label>
                    <select name="category_id" class="h-9 px-2.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white">
                        <option value="">Toàn bộ bảng giá</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 font-semibold mb-1">Kiểu chỉnh</label>
                    <select name="adjust_mode" x-model="adjustMode" class="h-9 px-2.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white">
                        <option value="percent">Theo % (vd: -5, +10)</option>
                        <option value="fixed_amount">Theo VNĐ (vd: -500.000)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 font-semibold mb-1">Giá trị</label>
                    <input type="text" inputmode="text" data-vnd-input data-vnd-signed="1"
                           :data-vnd-enabled="adjustMode === 'fixed_amount' ? '1' : '0'"
                           name="adjust_value" :placeholder="adjustMode === 'fixed_amount' ? '-500.000 hoặc 500.000' : '-5 hoặc +10'" required
                           class="h-9 w-36 px-2.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white font-mono">
                </div>
                <button type="submit"
                        onclick="return confirm('Áp dụng điều chỉnh giá thu hàng loạt cho các dòng máy đã chọn?')"
                        class="h-9 px-4 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold whitespace-nowrap cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-bolt"></i>
                    <span>Áp dụng hàng loạt</span>
                </button>
            </form>
        </div>
    </section>

    <!-- Filter + Table -->
    <div class="rounded-2xl bg-white border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100">
            <form method="GET" action="{{ route('admin.trade-in.devices.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Tìm theo tên model, dung lượng..."
                       class="h-9 px-3 rounded-lg border border-slate-200 text-xs w-64">
                <select name="category_id" class="h-9 px-3 rounded-lg border border-slate-200 text-xs bg-white">
                    <option value="">Tất cả danh mục</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) $categoryId === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-9 px-4 rounded-lg bg-slate-900 text-white text-xs font-bold cursor-pointer">Lọc</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Thiết bị</th>
                        <th class="py-3 px-4">Danh mục / Hãng</th>
                        <th class="py-3 px-4 text-right">Giá thu tối đa</th>
                        <th class="py-3 px-4 text-right">Trợ giá lên đời</th>
                        <th class="py-3 px-4 text-center">Máy lỗi nặng</th>
                        <th class="py-3 px-4 text-center">Trạng thái</th>
                        <th class="py-3 px-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($devices as $dev)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4">
                                <p class="font-bold text-slate-900">{{ $dev->model_name }}</p>
                                @if($dev->storage_variant)
                                    <p class="text-[11px] text-slate-500">{{ $dev->storage_variant }}</p>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-600">
                                {{ $dev->category?->name ?? '—' }} · {{ $dev->brand?->name ?? '—' }}
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5"
                                     x-data="{ price: @js(\App\Support\MoneyFormat::input($dev->max_trade_in_price)), saving: false, saved: false }">
                                    <input type="text"
                                           inputmode="numeric"
                                           data-vnd-input
                                           x-model="price"
                                           @keydown.enter.prevent="saving = true; saved = false; saveQuickPrice('{{ route('admin.trade-in.devices.quick-price', $dev) }}', price).then(ok => { saving = false; if (ok) { saved = true; setTimeout(() => saved = false, 2000); } })"
                                           class="h-8 w-28 px-2 rounded-lg border border-slate-200 text-right font-mono font-bold text-slate-900 text-xs focus:border-blue-500 focus:outline-none">
                                    <button type="button"
                                            @click="saving = true; saved = false; saveQuickPrice('{{ route('admin.trade-in.devices.quick-price', $dev) }}', price).then(ok => { saving = false; if (ok) { saved = true; setTimeout(() => saved = false, 2000); } })"
                                            class="h-8 px-2 rounded-lg border text-[11px] font-bold cursor-pointer transition-colors"
                                            :class="saved ? 'bg-emerald-50 border-emerald-300 text-emerald-700' : 'bg-slate-50 hover:bg-blue-50 border-slate-200 text-slate-600 hover:text-blue-700'"
                                            title="Lưu nhanh giá thu">
                                        <i x-show="saving" class="fa-solid fa-spinner fa-spin"></i>
                                        <i x-show="!saving && saved" class="fa-solid fa-check"></i>
                                        <span x-show="!saving && !saved">Lưu</span>
                                    </button>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-right text-emerald-700 font-semibold">
                                {{ $dev->bonus_percent }}% (tối đa {{ number_format((float) $dev->max_bonus_amount, 0, ',', '.') }} đ)
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($dev->accept_non_working)
                                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[11px] font-semibold">Có nhận</span>
                                @else
                                    <span class="text-slate-400">Không</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <form action="{{ route('admin.trade-in.devices.toggle', $dev) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit"
                                            class="px-2.5 py-1 rounded-full text-[11px] font-bold border cursor-pointer {{ $dev->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' }}">
                                        {{ $dev->is_active ? 'Đang nhận' : 'Tạm ẩn' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                                <button type="button" @click="openEdit({{ $dev->id }})"
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                                    Sửa
                                </button>
                                <form action="{{ route('admin.trade-in.devices.destroy', $dev) }}" method="POST" class="inline"
                                      data-confirm="Thiết bị [{{ $dev->displayLabel() }}] sẽ bị xóa khỏi bảng giá thu cũ."
                                      data-confirm-title="Xóa khỏi bảng giá?"
                                      data-confirm-button="Xóa">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold cursor-pointer">
                                        Xóa
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400">Chưa có dòng máy nào trong bảng giá thu cũ.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($devices->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $devices->links() }}</div>
        @endif
    </div>

    <!-- Modal Create / Edit -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="modalOpen = false" class="w-full max-w-xl rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900" x-text="isEdit ? 'Cập nhật giá thu cũ' : 'Thêm thiết bị vào bảng giá thu cũ'"></h2>
                <button type="button" @click="modalOpen = false" class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form :action="formAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Danh mục</label>
                        <select name="category_id" x-model="formData.category_id" class="h-10 w-full px-3 rounded-lg border border-slate-200 text-xs bg-white">
                            <option value="">-- Chọn danh mục --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Thương hiệu</label>
                        <select name="brand_id" x-model="formData.brand_id" class="h-10 w-full px-3 rounded-lg border border-slate-200 text-xs bg-white">
                            <option value="">-- Chọn hãng --</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tên dòng máy <span class="text-rose-500">*</span></label>
                        <input type="text" name="model_name" x-model="formData.model_name" required
                               placeholder="VD: iPhone 15 Pro Max"
                               class="h-10 w-full px-3 rounded-lg border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Phiên bản / Dung lượng</label>
                        <input type="text" name="storage_variant" x-model="formData.storage_variant"
                               placeholder="VD: 256GB"
                               class="h-10 w-full px-3 rounded-lg border border-slate-200 text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Giá thu tối đa (đ) *</label>
                        <input type="text" inputmode="numeric" data-vnd-input name="max_trade_in_price" x-model="formData.max_trade_in_price" required
                               class="h-10 w-full px-3 rounded-lg border border-slate-200 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">% Trợ giá lên đời *</label>
                        <input type="number" name="bonus_percent" x-model="formData.bonus_percent" required min="0" max="50"
                               class="h-10 w-full px-3 rounded-lg border border-slate-200 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Trần trợ giá (đ) *</label>
                        <input type="text" inputmode="numeric" data-vnd-input name="max_bonus_amount" x-model="formData.max_bonus_amount" required
                               class="h-10 w-full px-3 rounded-lg border border-slate-200 text-xs font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center pt-1 text-xs">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Thứ tự hiển thị</label>
                        <input type="number" name="sort_order" x-model="formData.sort_order" min="0"
                               class="h-9 w-full px-3 rounded-lg border border-slate-200 text-xs font-mono">
                    </div>
                    <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer pt-4">
                        <input type="hidden" name="accept_non_working" value="0">
                        <input type="checkbox" name="accept_non_working" value="1" x-model="formData.accept_non_working">
                        <span>Nhận máy lỗi nặng</span>
                    </label>
                    <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer pt-4">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" x-model="formData.is_active">
                        <span>Đang nhận thu mua</span>
                    </label>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 cursor-pointer">Hủy</button>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">Lưu bảng giá</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function tradeInDeviceManager(config) {
    return {
        modalOpen: false,
        isEdit: false,
        formAction: config.storeUrl,
        formData: {
            category_id: '',
            brand_id: '',
            model_name: '',
            storage_variant: '',
            max_trade_in_price: '10.000.000',
            bonus_percent: 10,
            max_bonus_amount: '2.000.000',
            accept_non_working: false,
            is_active: true,
            sort_order: config.nextSortOrder,
        },
        openCreate() {
            this.isEdit = false;
            this.formAction = config.storeUrl;
            this.formData = {
                category_id: '',
                brand_id: '',
                model_name: '',
                storage_variant: '',
                max_trade_in_price: '10.000.000',
                bonus_percent: 10,
                max_bonus_amount: '2.000.000',
                accept_non_working: false,
                is_active: true,
                sort_order: config.nextSortOrder,
            };
            this.modalOpen = true;
            this.$nextTick(() => window.syncVndInputs && window.syncVndInputs());
        },
        openEdit(id) {
            const item = config.devicesMap?.[id];
            if (!item) return;
            this.isEdit = true;
            this.formAction = item.update_url;
            this.formData = {
                ...item,
                max_trade_in_price: window.formatVndInput ? window.formatVndInput(item.max_trade_in_price) : item.max_trade_in_price,
                max_bonus_amount: window.formatVndInput ? window.formatVndInput(item.max_bonus_amount) : item.max_bonus_amount,
            };
            this.modalOpen = true;
            this.$nextTick(() => window.syncVndInputs && window.syncVndInputs());
        },
        async saveQuickPrice(url, price) {
            const numericPrice = window.parseVnd ? window.parseVnd(price) : (Number(String(price || 0).replace(/\./g, '')) || 0);
            try {
                const res = await fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                    },
                    body: JSON.stringify({ max_trade_in_price: numericPrice }),
                });
                const json = await res.json();
                return Boolean(res.ok && json.success);
            } catch (e) {
                console.error(e);
                return false;
            }
        },
    };
}
</script>
@endsection
