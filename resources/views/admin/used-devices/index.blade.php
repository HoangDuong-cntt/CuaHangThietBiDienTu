@extends('layouts.admin')

@section('title', 'Kho máy Like New (IMEI)')

@section('content')
@php
    $unitsForJs = $units->getCollection()->mapWithKeys(function (\App\Models\UsedDeviceUnit $u) use ($qcChecklistLabels): array {
        $qc = $u->latestQcReport;
        $checklist = [];
        foreach (array_keys($qcChecklistLabels) as $k) {
            $checklist[$k] = is_array($qc?->checklist) ? (bool) ($qc->checklist[$k] ?? true) : true;
        }

        return [
            $u->id => [
                'id' => $u->id,
                'imei' => $u->imei,
                'serial_number' => $u->serial_number,
                'product_name' => $u->product?->name ?? '—',
                'variant_label' => collect([$u->variant?->color_name, $u->variant?->ram, $u->variant?->storage])->filter()->join(' · '),
                'branch_id' => $u->branch_id,
                'cosmetic_grade' => $u->cosmetic_grade,
                'battery_health_percent' => $u->battery_health_percent,
                'charge_cycles' => $u->charge_cycles,
                'origin_market' => $u->origin_market,
                'selling_price' => (int) round((float) $u->selling_price),
                'compare_at_price' => $u->compare_at_price !== null ? (int) round((float) $u->compare_at_price) : '',
                'warranty_months' => $u->warranty_months,
                'appearance_notes' => $u->appearance_notes ?? '',
                'accessories_included' => $u->accessories_included ?? '',
                'status' => $u->status,
                'is_published' => (bool) $u->is_published,
                'update_url' => route('admin.used-devices.update', $u),
                'qc_url' => route('admin.used-devices.qc.store', $u),
                'images' => $u->images->map(fn ($img): array => [
                    'id' => $img->id,
                    'url' => $img->image_url,
                    'caption' => $img->caption,
                    'delete_url' => route('admin.used-devices.images.destroy', [$u, $img]),
                ])->values()->all(),
                'qc' => [
                    'checklist' => $checklist,
                    'overall_result' => $qc?->overall_result ?? \App\Models\UsedDeviceQcReport::RESULT_PASSED,
                    'summary_note' => $qc?->summary_note ?? '',
                ],
            ],
        ];
    });
@endphp

<div class="space-y-6"
     x-data="{
         unitsMap: @js($unitsForJs),
         createOpen: false,
         editOpen: false,
         qcOpen: false,
         activeUnit: null,
         openEdit(id) {
             this.activeUnit = JSON.parse(JSON.stringify(this.unitsMap[id] || null));
             if (this.activeUnit) {
                 if (window.formatVndInput) {
                     this.activeUnit.selling_price = this.activeUnit.selling_price !== null && this.activeUnit.selling_price !== undefined && this.activeUnit.selling_price !== ''
                         ? window.formatVndInput(this.activeUnit.selling_price)
                         : '';
                     this.activeUnit.compare_at_price = this.activeUnit.compare_at_price !== null && this.activeUnit.compare_at_price !== undefined && this.activeUnit.compare_at_price !== ''
                         ? window.formatVndInput(this.activeUnit.compare_at_price)
                         : '';
                 }
                 this.editOpen = true;
                 this.$nextTick(() => window.syncVndInputs && window.syncVndInputs());
             }
         },
         openQc(id) {
             this.activeUnit = JSON.parse(JSON.stringify(this.unitsMap[id] || null));
             if (this.activeUnit) this.qcOpen = true;
         }
     }">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-blue-600">Quản trị tồn kho cá thể hóa theo IMEI</p>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-0.5">Kho máy cũ Like New (IMEI)</h1>
            <p class="text-xs text-slate-500 mt-1">Quản lý từng chiếc điện thoại cũ theo IMEI duy nhất, kiểm định QC 8 hạng mục, ảnh chụp thật và giữ chỗ chống trùng đơn.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('like-new.index') }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 transition-colors">
                <i class="fa-solid fa-arrow-up-right-from-square text-slate-400"></i>
                <span>Xem trang /like-new</span>
            </a>
            <a href="{{ route('admin.branch-transfers.index') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-xs font-bold text-amber-800 transition-colors">
                <i class="fa-solid fa-truck-arrow-right"></i>
                <span>Điều chuyển chi nhánh</span>
            </a>
            <button type="button" @click="createOpen = true"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                <i class="fa-solid fa-plus"></i>
                <span>Nhập máy Like New</span>
            </button>
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3.5">
        <a href="{{ route('admin.used-devices.index', ['status' => 'qc_pending']) }}"
           class="rounded-2xl bg-white border border-slate-200 p-4 hover:border-amber-300 transition-colors">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase text-slate-500">Chờ kiểm định QC</span>
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
            </div>
            <p class="text-2xl font-black text-slate-900 mt-1.5 tabular-nums">{{ $stats['qc_pending'] }}</p>
            <p class="text-[11px] text-amber-700 font-medium mt-0.5">Cần test 8 hạng mục</p>
        </a>

        <a href="{{ route('admin.used-devices.index', ['status' => 'available']) }}"
           class="rounded-2xl bg-white border border-slate-200 p-4 hover:border-emerald-300 transition-colors">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase text-slate-500">Đang đăng bán</span>
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
            </div>
            <p class="text-2xl font-black text-emerald-700 mt-1.5 tabular-nums">{{ $stats['available'] }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Hiển thị trên /like-new</p>
        </a>

        <a href="{{ route('admin.used-devices.index', ['status' => 'locked']) }}"
           class="rounded-2xl bg-white border border-slate-200 p-4 hover:border-blue-300 transition-colors">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase text-slate-500">Đang khóa giữ 15p</span>
                <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
            </div>
            <p class="text-2xl font-black text-blue-700 mt-1.5 tabular-nums">{{ $stats['locked'] }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Chống trùng đơn IMEI</p>
        </a>

        <a href="{{ route('admin.used-devices.index', ['status' => 'in_transfer']) }}"
           class="rounded-2xl bg-white border border-slate-200 p-4 hover:border-violet-300 transition-colors">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase text-slate-500">Đang điều chuyển</span>
                <span class="w-2.5 h-2.5 rounded-full bg-violet-500"></span>
            </div>
            <p class="text-2xl font-black text-violet-700 mt-1.5 tabular-nums">{{ $stats['in_transfer'] }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Luân chuyển chi nhánh</p>
        </a>

        <a href="{{ route('admin.used-devices.index', ['status' => 'sold']) }}"
           class="rounded-2xl bg-white border border-slate-200 p-4 hover:border-slate-300 transition-colors col-span-2 md:col-span-1">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase text-slate-500">Đã bán / Xuất kho</span>
                <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
            </div>
            <p class="text-2xl font-black text-slate-800 mt-1.5 tabular-nums">{{ $stats['sold'] }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Đã gắn bảo hành IMEI</p>
        </a>
    </div>

    <!-- Filter Toolbar -->
    <form method="GET" action="{{ route('admin.used-devices.index') }}"
          class="rounded-2xl bg-white border border-slate-200 p-3.5 flex flex-col lg:flex-row lg:items-center gap-3">
        <div class="flex-1 min-w-0">
            <input type="text" name="search" value="{{ $filters['search'] }}"
                   placeholder="Tìm theo IMEI, Serial hoặc tên dòng máy..."
                   class="!min-h-[38px] !h-[38px] !py-1.5 !px-3.5 !rounded-xl !text-xs w-full border-slate-200 bg-slate-50 focus:bg-white">
        </div>

        <div class="w-full lg:w-44 shrink-0">
            <select name="status" class="!min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200 bg-white">
                <option value="all">Tất cả trạng thái</option>
                @foreach($statuses as $stKey => $stLabel)
                    <option value="{{ $stKey }}" @selected($filters['status'] === $stKey)>{{ $stLabel }}</option>
                @endforeach
            </select>
        </div>

        <div class="w-full lg:w-44 shrink-0">
            <select name="grade" class="!min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200 bg-white">
                <option value="all">Tất cả phân hạng</option>
                @foreach($grades as $gKey => $gLabel)
                    <option value="{{ $gKey }}" @selected($filters['grade'] === $gKey)>{{ $gLabel }}</option>
                @endforeach
            </select>
        </div>

        <div class="w-full lg:w-48 shrink-0">
            <select name="branch_id" class="!min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200 bg-white">
                <option value="">Tất cả chi nhánh</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" @selected((int) $filters['branch_id'] === $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <button type="submit"
                    class="h-[38px] px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition-colors cursor-pointer">
                Lọc kho
            </button>
            @if($filters['search'] !== '' || $filters['status'] !== 'all' || $filters['grade'] !== 'all' || $filters['branch_id'] !== null)
                <a href="{{ route('admin.used-devices.index') }}"
                   class="h-[38px] px-3 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-semibold inline-flex items-center">
                    Đặt lại
                </a>
            @endif
        </div>
    </form>

    <!-- Inventory Table -->
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden shadow-2xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-4 py-3">Thiết bị &amp; IMEI</th>
                        <th class="px-4 py-3">Tình trạng &amp; Pin</th>
                        <th class="px-4 py-3">Chi nhánh</th>
                        <th class="px-4 py-3">Giá bán</th>
                        <th class="px-4 py-3">QC &amp; Trạng thái</th>
                        <th class="px-4 py-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($units as $unit)
                        @php
                            $statusColors = match ($unit->status) {
                                \App\Models\UsedDeviceUnit::STATUS_AVAILABLE => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                \App\Models\UsedDeviceUnit::STATUS_QC_PENDING => 'bg-amber-50 text-amber-800 border-amber-200',
                                \App\Models\UsedDeviceUnit::STATUS_LOCKED => 'bg-blue-50 text-blue-700 border-blue-200',
                                \App\Models\UsedDeviceUnit::STATUS_IN_TRANSFER => 'bg-violet-50 text-violet-700 border-violet-200',
                                \App\Models\UsedDeviceUnit::STATUS_SOLD => 'bg-slate-100 text-slate-600 border-slate-200',
                                default => 'bg-rose-50 text-rose-700 border-rose-200',
                            };
                            $qc = $unit->latestQcReport;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-4 py-3.5 align-top">
                                <div class="flex items-start gap-3">
                                    <div class="relative w-12 h-12 rounded-xl border border-slate-200 bg-slate-50 overflow-hidden shrink-0">
                                        <img src="{{ $unit->primaryImageUrl() }}" alt="{{ $unit->product?->name }}"
                                             class="w-full h-full object-cover" onerror="this.src='/images/placeholder.svg'">
                                        <span class="absolute bottom-0.5 right-0.5 px-1 py-0.2 rounded bg-slate-900/75 text-white text-[9px] font-bold">
                                            {{ $unit->images->count() }} ảnh
                                        </span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate max-w-[240px]">{{ $unit->product?->name ?? '—' }}</p>
                                        <p class="text-[11px] text-slate-500">
                                            {{ collect([$unit->variant?->color_name, $unit->variant?->ram, $unit->variant?->storage])->filter()->join(' · ') }}
                                        </p>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                            <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 font-mono text-[11px] font-bold">
                                                IMEI: {{ $unit->imei }}
                                            </code>
                                            @if($unit->tradeInRequest)
                                                <a href="{{ route('admin.trade-in.requests.show', $unit->tradeInRequest) }}"
                                                   class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold hover:underline">
                                                    Thu cũ {{ $unit->tradeInRequest->request_code }}
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-3.5 align-top space-y-1">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-bold">
                                    {{ $unit->gradeLabel() }}
                                </span>
                                <div class="flex items-center gap-2 text-[11px] text-slate-700 font-semibold">
                                    <span class="{{ $unit->battery_health_percent >= 90 ? 'text-emerald-700' : 'text-amber-700' }}">
                                        <i class="fa-solid fa-battery-three-quarters mr-0.5"></i>Pin {{ $unit->battery_health_percent }}%
                                    </span>
                                    @if($unit->charge_cycles !== null)
                                        <span class="text-slate-400">·</span>
                                        <span class="text-slate-600">{{ $unit->charge_cycles }} lần sạc</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-500">
                                    Mã máy: <strong class="text-slate-700">{{ $unit->origin_market }}</strong> · BH {{ $unit->warranty_months }} tháng
                                </p>
                            </td>

                            <td class="px-4 py-3.5 align-top">
                                <p class="font-bold text-slate-800">{{ $unit->branch?->name ?? '—' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $unit->branch?->province ?? '' }}</p>
                            </td>

                            <td class="px-4 py-3.5 align-top">
                                <p class="font-extrabold text-slate-900 text-sm tabular-nums">{{ number_format((float) $unit->selling_price, 0, ',', '.') }} đ</p>
                                @if($unit->compare_at_price && (float) $unit->compare_at_price > (float) $unit->selling_price)
                                    <p class="text-[11px] text-slate-400 line-through tabular-nums">{{ number_format((float) $unit->compare_at_price, 0, ',', '.') }} đ</p>
                                @endif
                                @if($unit->discountPercent())
                                    <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded bg-rose-50 text-rose-600 text-[10px] font-bold">
                                        Tiết kiệm {{ $unit->discountPercent() }}%
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-3.5 align-top space-y-1.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-full border text-[11px] font-bold {{ $statusColors }}">
                                        {{ $unit->statusLabel() }}
                                    </span>
                                    @if($unit->status === \App\Models\UsedDeviceUnit::STATUS_AVAILABLE)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $unit->is_published ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-600' }}">
                                            {{ $unit->is_published ? 'Đang đăng web' : 'Đang ẩn' }}
                                        </span>
                                    @endif
                                </div>

                                @if($qc)
                                    <p class="text-[11px] font-semibold {{ $qc->overall_result === 'failed' ? 'text-rose-600' : 'text-emerald-700' }}">
                                        <i class="fa-solid fa-clipboard-check mr-1"></i>QC: {{ $qc->passedCount() }}/{{ count($qcChecklistLabels) }} ({{ $qc->resultLabel() }})
                                    </p>
                                @else
                                    <p class="text-[11px] text-amber-700 font-medium">
                                        <i class="fa-regular fa-clock mr-1"></i>Chưa lập phiếu QC
                                    </p>
                                @endif

                                @if($unit->status === \App\Models\UsedDeviceUnit::STATUS_LOCKED && $unit->locked_until)
                                    <p class="text-[11px] text-blue-700 font-semibold">
                                        Giữ đến {{ $unit->locked_until->format('H:i d/m') }}
                                        @if($unit->lockedByOrder)
                                            · <a href="{{ route('admin.orders.show', $unit->lockedByOrder->order_code) }}" class="underline">{{ $unit->lockedByOrder->order_code }}</a>
                                        @endif
                                    </p>
                                @endif
                            </td>

                            <td class="px-4 py-3.5 align-top text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    <button type="button" @click="openQc({{ $unit->id }})"
                                            class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold cursor-pointer">
                                        <i class="fa-solid fa-list-check mr-1"></i>QC
                                    </button>
                                    <button type="button" @click="openEdit({{ $unit->id }})"
                                            class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-[11px] font-bold cursor-pointer">
                                        <i class="fa-regular fa-pen-to-square mr-1"></i>Sửa / Ảnh
                                    </button>
                                    @if($unit->status === \App\Models\UsedDeviceUnit::STATUS_AVAILABLE)
                                        <form method="POST" action="{{ route('admin.used-devices.toggle-publish', $unit) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="px-2.5 py-1.5 rounded-lg border text-[11px] font-bold cursor-pointer {{ $unit->is_published ? 'bg-slate-100 hover:bg-slate-200 text-slate-700 border-slate-200' : 'bg-blue-600 hover:bg-blue-700 text-white border-blue-600' }}">
                                                {{ $unit->is_published ? 'Ẩn web' : 'Đăng bán' }}
                                            </button>
                                        </form>
                                    @elseif($unit->status !== \App\Models\UsedDeviceUnit::STATUS_AVAILABLE)
                                        <form method="POST" action="{{ route('admin.used-devices.restock', $unit) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    data-confirm="Đưa máy IMEI [{{ $unit->imei }}] về trạng thái Sẵn sàng bán?"
                                                    data-confirm-title="Hoàn kho / Nhả khóa IMEI?"
                                                    data-confirm-button="Hoàn kho ngay"
                                                    class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold cursor-pointer">
                                                Hoàn kho
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <p class="text-sm font-bold text-slate-700">Chưa có chiếc máy Like New nào khớp bộ lọc</p>
                                <p class="text-xs text-slate-500 mt-1">Bấm nút "Nhập máy Like New" hoặc nhập từ phiếu Thu cũ đổi mới đã hoàn tất.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($units->hasPages())
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/60">
                {{ $units->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL 1: NHẬP MÁY LIKE NEW MỚI THEO IMEI -->
    <div x-show="createOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div @click.outside="createOpen = false"
             class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-2xl">
            <div class="sticky top-0 z-10 px-5 py-4 bg-white border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Nhập kho máy cũ Like New theo IMEI</h2>
                    <p class="text-xs text-slate-500">Mỗi chiếc máy có IMEI duy nhất, ảnh chụp thực tế và thông số pin riêng.</p>
                </div>
                <button type="button" @click="createOpen = false" class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.used-devices.store') }}" enctype="multipart/form-data" class="p-5 space-y-4 text-xs">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Dòng máy &amp; Phiên bản (SKU gốc) <span class="text-rose-500">*</span></label>
                        <select name="product_variant_id" required class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200">
                            <option value="">-- Chọn Model / Màu / Dung lượng --</option>
                            @foreach($variants as $v)
                                <option value="{{ $v->id }}">
                                    {{ $v->product?->name }} — {{ collect([$v->color_name, $v->ram, $v->storage])->filter()->join(' / ') ?: $v->sku }}
                                    (Máy mới: {{ number_format((float) $v->currentPrice(), 0, ',', '.') }}đ)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Mã IMEI (10–20 chữ số) <span class="text-rose-500">*</span></label>
                        <input type="text" name="imei" required placeholder="VD: 358912098765432"
                               class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Serial Number (nếu có)</label>
                        <input type="text" name="serial_number" placeholder="VD: F2LZN981Q6X"
                               class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Chi nhánh lưu kho <span class="text-rose-500">*</span></label>
                        <select name="branch_id" required class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200">
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->province }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Phân hạng ngoại hình <span class="text-rose-500">*</span></label>
                        <select name="cosmetic_grade" required class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200">
                            @foreach($grades as $gKey => $gLabel)
                                <option value="{{ $gKey }}">{{ $gLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Dung lượng pin (%) <span class="text-rose-500">*</span></label>
                        <input type="number" name="battery_health_percent" value="96" min="50" max="100" required
                               class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Số lần sạc</label>
                        <input type="number" name="charge_cycles" value="85" min="0" max="5000"
                               class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Xuất xứ / Mã vùng <span class="text-rose-500">*</span></label>
                        <select name="origin_market" required class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200">
                            @foreach($origins as $origin)
                                <option value="{{ $origin }}">{{ $origin }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Bảo hành mặc định (tháng) <span class="text-rose-500">*</span></label>
                        <input type="number" name="warranty_months" value="6" min="0" max="36" required
                               class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Giá nhập / giá thu (đ)</label>
                        <input type="text" inputmode="numeric" data-vnd-input name="cost_price" placeholder="VD: 16.500.000"
                               class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Giá bán Like New (đ) <span class="text-rose-500">*</span></label>
                        <input type="text" inputmode="numeric" data-vnd-input name="selling_price" required placeholder="VD: 19.990.000"
                               class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Giá niêm yết máy mới (đ)</label>
                        <input type="text" inputmode="numeric" data-vnd-input name="compare_at_price" placeholder="Để trống = lấy theo giá SKU"
                               class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Trạng thái nhập kho</label>
                        <select name="status" class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200">
                            <option value="qc_pending">Chờ kiểm định QC</option>
                            <option value="available">Sẵn sàng bán ngay</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Phụ kiện đi kèm</label>
                        <input type="text" name="accessories_included" value="Cáp sạc nhanh zin, que chọc SIM, dán cường lực"
                               class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Ghi chú ngoại hình chi tiết (vết xước / cấn / zin áp suất)</label>
                        <textarea name="appearance_notes" rows="2" placeholder="VD: Zin nguyên bản chưa sửa chữa, màn hình không trầy, viền có 1 vết xước mảnh 1mm góc dưới..."
                                  class="w-full p-3 rounded-xl border border-slate-200 text-xs"></textarea>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Ảnh chụp thực tế của riêng chiếc máy này (tối đa 6 ảnh)</label>
                        <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp"
                               class="w-full p-2.5 rounded-xl border border-dashed border-slate-300 bg-slate-50 text-xs">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="inline-flex items-center gap-2 cursor-pointer font-semibold text-slate-700">
                            <input type="checkbox" name="is_published" value="1" checked class="rounded border-slate-300 text-blue-600">
                            <span>Đăng công khai lên trang /like-new ngay nếu chọn "Sẵn sàng bán"</span>
                        </label>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="createOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50 cursor-pointer">
                        Hủy
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">
                        Lưu vào kho IMEI
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: CẬP NHẬT MÁY & ẢNH CHỤP THẬT -->
    <div x-show="editOpen && activeUnit" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div @click.outside="editOpen = false"
             class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-2xl">
            <div class="sticky top-0 z-10 px-5 py-4 bg-white border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900" x-text="'Cập nhật máy · ' + (activeUnit?.product_name || '')"></h2>
                    <p class="text-xs font-mono text-slate-500" x-text="'IMEI: ' + (activeUnit?.imei || '') + ' · ' + (activeUnit?.variant_label || '')"></p>
                </div>
                <button type="button" @click="editOpen = false" class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <div class="p-5 space-y-5 text-xs">
                <!-- Existing Real Photos with 1-click delete -->
                <template x-if="activeUnit && activeUnit.images && activeUnit.images.length > 0">
                    <div class="space-y-2">
                        <p class="font-bold text-slate-700">Ảnh chụp thực tế hiện có (<span x-text="activeUnit.images.length"></span>)</p>
                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                            <template x-for="img in activeUnit.images" :key="img.id">
                                <div class="relative group rounded-xl overflow-hidden border border-slate-200 aspect-square bg-slate-50">
                                    <img :src="img.url" class="w-full h-full object-cover">
                                    <form method="POST" :action="img.delete_url" class="absolute top-1 right-1">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Xóa ảnh này"
                                                class="w-6 h-6 rounded-full bg-rose-600/90 hover:bg-rose-700 text-white text-[10px] flex items-center justify-center cursor-pointer shadow-xs">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <form method="POST" :action="activeUnit?.update_url" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Chi nhánh lưu kho</label>
                            <select name="branch_id" x-model="activeUnit.branch_id" required class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200">
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Phân hạng ngoại hình</label>
                            <select name="cosmetic_grade" x-model="activeUnit.cosmetic_grade" required class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200">
                                @foreach($grades as $gKey => $gLabel)
                                    <option value="{{ $gKey }}">{{ $gLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Pin (%)</label>
                            <input type="number" name="battery_health_percent" x-model="activeUnit.battery_health_percent" min="50" max="100" required
                                   class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Số lần sạc</label>
                            <input type="number" name="charge_cycles" x-model="activeUnit.charge_cycles" min="0" max="5000"
                                   class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Mã vùng / Xuất xứ</label>
                            <select name="origin_market" x-model="activeUnit.origin_market" required class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200">
                                @foreach($origins as $origin)
                                    <option value="{{ $origin }}">{{ $origin }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Bảo hành mặc định (tháng)</label>
                            <input type="number" name="warranty_months" x-model="activeUnit.warranty_months" min="0" max="36" required
                                   class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Giá bán Like New (đ)</label>
                            <input type="text" inputmode="numeric" data-vnd-input name="selling_price" x-model="activeUnit.selling_price" required
                                   class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Giá niêm yết máy mới (đ)</label>
                            <input type="text" inputmode="numeric" data-vnd-input name="compare_at_price" x-model="activeUnit.compare_at_price"
                                   class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Phụ kiện đi kèm</label>
                            <input type="text" name="accessories_included" x-model="activeUnit.accessories_included"
                                   class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Ghi chú ngoại hình</label>
                            <textarea name="appearance_notes" x-model="activeUnit.appearance_notes" rows="2"
                                      class="w-full p-3 rounded-xl border border-slate-200 text-xs"></textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Tải thêm ảnh chụp thực tế</label>
                            <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp"
                                   class="w-full p-2.5 rounded-xl border border-dashed border-slate-300 bg-slate-50 text-xs">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer font-semibold text-slate-700">
                                <input type="checkbox" name="is_published" value="1" :checked="activeUnit?.is_published" class="rounded border-slate-300 text-blue-600">
                                <span>Hiển thị công khai trên trang /like-new (chỉ có hiệu lực khi trạng thái là Sẵn sàng bán)</span>
                            </label>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="editOpen = false"
                                class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50 cursor-pointer">
                            Đóng
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">
                            Lưu thay đổi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 3: PHIẾU KIỂM ĐỊNH QC 8 HẠNG MỤC -->
    <div x-show="qcOpen && activeUnit" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div @click.outside="qcOpen = false"
             class="w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-2xl">
            <div class="sticky top-0 z-10 px-5 py-4 bg-white border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Phiếu kiểm định kỹ thuật QC (8 hạng mục)</h2>
                    <p class="text-xs font-mono text-slate-500" x-text="(activeUnit?.product_name || '') + ' · IMEI ' + (activeUnit?.imei || '')"></p>
                </div>
                <button type="button" @click="qcOpen = false" class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" :action="activeUnit?.qc_url" class="p-5 space-y-4 text-xs">
                @csrf

                <div class="space-y-2">
                    <p class="font-bold text-slate-700">Đánh dấu các hạng mục đã kiểm tra ĐẠT CHUẨN:</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach($qcChecklistLabels as $key => $label)
                            <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                <input type="checkbox"
                                       name="checklist[{{ $key }}]"
                                       value="1"
                                       :checked="activeUnit?.qc?.checklist?.['{{ $key }}'] ?? true"
                                       class="rounded border-slate-300 text-emerald-600">
                                <span class="font-semibold text-slate-800">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kết luận thẩm định QC <span class="text-rose-500">*</span></label>
                    <select name="overall_result" x-model="activeUnit.qc.overall_result" required
                            class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200">
                        <option value="passed">Đạt chuẩn 100% — Đủ điều kiện bán</option>
                        <option value="passed_with_notes">Đạt chuẩn có lưu ý nhỏ — Đủ điều kiện bán</option>
                        <option value="failed">Không đạt — Giữ lại Chờ QC &amp; ẩn khỏi web</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Ghi chú kỹ thuật viên kiểm định</label>
                    <textarea name="summary_note" x-model="activeUnit.qc.summary_note" rows="3"
                              placeholder="VD: Zin nguyên bản, áp suất tốt, Face ID & True Tone hoạt động hoàn hảo, đã vệ sinh loa..."
                              class="w-full p-3 rounded-xl border border-slate-200 text-xs"></textarea>
                </div>

                <label class="inline-flex items-center gap-2 cursor-pointer font-semibold text-emerald-800 bg-emerald-50 border border-emerald-200 px-3 py-2 rounded-xl w-full">
                    <input type="checkbox" name="auto_publish" value="1" checked class="rounded border-emerald-300 text-emerald-600">
                    <span>Tự động mở bán lên trang /like-new ngay sau khi lưu phiếu QC Đạt chuẩn</span>
                </label>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="qcOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50 cursor-pointer">
                        Đóng
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
                        Lưu phiếu QC
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
