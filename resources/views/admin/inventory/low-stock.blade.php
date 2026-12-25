@extends('layouts.admin')

@section('title', 'Cảnh báo tồn kho & Nhập hàng')

@section('content')
@php
    $scope = $filters['scope'] ?? 'branch';
    $activeSeverity = $filters['severity'] ?? '';
    $defaultBranchId = $branches->firstWhere('is_default', true)?->id ?? $branches->first()?->id;
@endphp

<div class="space-y-6"
     x-data="{
         restockModal: false,
         thresholdModal: false,
         restockData: {
             branch_id: '{{ $defaultBranchId ?? '' }}',
             product_variant_id: '',
             product_name: '',
             variant_label: '',
             sku: '',
             branch_name: '',
             current_stock: 0,
             suggested_qty: 5,
             quantity_added: 5,
             unit_cost: '',
             note: ''
         },
         thresholdData: {
             branch_id: '',
             product_variant_id: '',
             product_name: '',
             sku: '',
             branch_name: '',
             low_stock_threshold: 5
         },
         openRestock(item) {
             this.restockData = {
                 branch_id: item.branch_id || '{{ $defaultBranchId ?? '' }}',
                 product_variant_id: item.variant_id,
                 product_name: item.product_name,
                 variant_label: item.variant_label,
                 sku: item.sku,
                 branch_name: item.branch_name,
                 current_stock: item.stock_quantity,
                 suggested_qty: item.suggested_reorder_qty > 0 ? item.suggested_reorder_qty : 5,
                 quantity_added: item.suggested_reorder_qty > 0 ? item.suggested_reorder_qty : 5,
                 unit_cost: '',
                 note: ''
             };
             this.restockModal = true;
         },
         openThreshold(item) {
             this.thresholdData = {
                 branch_id: item.branch_id || '',
                 product_variant_id: item.variant_id,
                 product_name: item.product_name,
                 sku: item.sku,
                 branch_name: item.branch_name,
                 low_stock_threshold: item.threshold
             };
             this.thresholdModal = true;
         }
     }">

    <!-- Header & Primary Actions -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Cảnh báo tồn kho &amp; Điều phối nhập hàng</h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 tabular-nums">
                    {{ $summary['total_actionable'] }} cảnh báo cần xử lý
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Theo dõi tồn kho thực tế theo từng chi nhánh, dự báo số ngày còn đủ bán dựa trên tốc độ 30 ngày và nhập hàng nhanh tại chỗ.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Chuyển chế độ Theo chi nhánh / Toàn hệ thống -->
            <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 shadow-2xs">
                <a href="{{ route('admin.inventory.low-stock', array_merge(request()->except('page', 'branch_id'), ['scope' => 'branch'])) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-semibold transition-colors {{ $scope === 'branch' ? 'bg-blue-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Theo chi nhánh
                </a>
                <a href="{{ route('admin.inventory.low-stock', array_merge(request()->except('page', 'branch_id'), ['scope' => 'global'])) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-semibold transition-colors {{ $scope === 'global' ? 'bg-blue-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Toàn hệ thống
                </a>
            </div>

            <a href="{{ route('admin.inventory.low-stock.export', request()->query()) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Xuất phiếu nhập hàng (CSV)</span>
            </a>
        </div>
    </div>

    <!-- 4 Thẻ KPI phân cấp mức độ (Click để lọc nhanh) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        <a href="{{ route('admin.inventory.low-stock', array_merge(request()->except('page'), ['severity' => $activeSeverity === 'out_of_stock' ? '' : 'out_of_stock'])) }}"
           class="group rounded-xl border p-4 bg-white transition-all hover:shadow-sm {{ $activeSeverity === 'out_of_stock' ? 'border-rose-500 ring-2 ring-rose-100' : 'border-slate-200' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-rose-600">Hết hàng (0)</span>
                <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center font-black text-xs">0</span>
            </div>
            <div class="mt-2 text-2xl font-black text-slate-900 tabular-nums">{{ $summary['out_of_stock'] }}</div>
            <p class="mt-1 text-[11px] text-slate-500">Mất doanh thu ngay lập tức · Ưu tiên nhập gấp</p>
        </a>

        <a href="{{ route('admin.inventory.low-stock', array_merge(request()->except('page'), ['severity' => $activeSeverity === 'critical' ? '' : 'critical'])) }}"
           class="group rounded-xl border p-4 bg-white transition-all hover:shadow-sm {{ $activeSeverity === 'critical' ? 'border-orange-500 ring-2 ring-orange-100' : 'border-slate-200' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-orange-600">Nguy cấp</span>
                <span class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center font-black text-xs">!</span>
            </div>
            <div class="mt-2 text-2xl font-black text-slate-900 tabular-nums">{{ $summary['critical'] }}</div>
            <p class="mt-1 text-[11px] text-slate-500">Tồn &le; 40% ngưỡng hoặc dự báo hết trong &le; 3 ngày</p>
        </a>

        <a href="{{ route('admin.inventory.low-stock', array_merge(request()->except('page'), ['severity' => $activeSeverity === 'low' ? '' : 'low'])) }}"
           class="group rounded-xl border p-4 bg-white transition-all hover:shadow-sm {{ $activeSeverity === 'low' ? 'border-amber-500 ring-2 ring-amber-100' : 'border-slate-200' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-amber-600">Sắp hết hàng</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center font-black text-xs">&darr;</span>
            </div>
            <div class="mt-2 text-2xl font-black text-slate-900 tabular-nums">{{ $summary['low'] }}</div>
            <p class="mt-1 text-[11px] text-slate-500">Chạm ngưỡng cảnh báo · Cần lên đơn nhà cung cấp</p>
        </a>

        <a href="{{ route('admin.inventory.low-stock', array_merge(request()->except('page'), ['severity' => $activeSeverity === 'dead_stock' ? '' : 'dead_stock'])) }}"
           class="group rounded-xl border p-4 bg-white transition-all hover:shadow-sm {{ $activeSeverity === 'dead_stock' ? 'border-violet-500 ring-2 ring-violet-100' : 'border-slate-200' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-violet-600">Tồn chậm (&gt;60 ngày)</span>
                <span class="w-8 h-8 rounded-lg bg-violet-50 text-violet-600 flex items-center justify-center font-black text-xs">60d</span>
            </div>
            <div class="mt-2 text-2xl font-black text-slate-900 tabular-nums">{{ $summary['dead_stock'] }}</div>
            <p class="mt-1 text-[11px] text-slate-500">Chưa phát sinh đơn · Gợi ý chạy Hot Sale / Xả kho</p>
        </a>
    </div>

    <!-- Bộ lọc đa chiều -->
    <form method="GET" action="{{ route('admin.inventory.low-stock') }}"
          class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
        <input type="hidden" name="scope" value="{{ $scope }}">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Tìm theo tên sản phẩm / SKU</label>
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="VD: iPhone 16, MBP-M4..."
                       class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-blue-500 focus:outline-none">
            </div>

            @if($scope === 'branch')
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Chi nhánh</label>
                    <select name="branch_id" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-blue-500 focus:outline-none">
                        <option value="">Tất cả chi nhánh</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected((int) $filters['branch_id'] === (int) $b->id)>
                                {{ $b->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Mức độ</label>
                <select name="severity" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-blue-500 focus:outline-none">
                    <option value="">Tất cả cần nhập hàng</option>
                    <option value="out_of_stock" @selected($activeSeverity === 'out_of_stock')>Hết hàng (0)</option>
                    <option value="critical" @selected($activeSeverity === 'critical')>Nguy cấp</option>
                    <option value="low" @selected($activeSeverity === 'low')>Sắp hết hàng</option>
                    <option value="dead_stock" @selected($activeSeverity === 'dead_stock')>Tồn chậm (&gt;60 ngày)</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Danh mục</label>
                <select name="category_id" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-blue-500 focus:outline-none">
                    <option value="">Tất cả danh mục</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((int) $filters['category_id'] === (int) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition-colors cursor-pointer">
                    Lọc dữ liệu
                </button>
                <a href="{{ route('admin.inventory.low-stock', ['scope' => $scope]) }}"
                   class="px-3 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold transition-colors">
                    Đặt lại
                </a>
            </div>
        </div>
    </form>

    <!-- Bảng danh sách cảnh báo tồn kho -->
    <div class="rounded-xl border border-slate-200 bg-white overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[10px] tracking-wider font-bold">
                        <th class="py-3 px-4">Sản phẩm &amp; Biến thể</th>
                        <th class="py-3 px-4">Chi nhánh</th>
                        <th class="py-3 px-4">Mức độ</th>
                        <th class="py-3 px-4 min-w-[150px]">Tồn / Ngưỡng</th>
                        <th class="py-3 px-4 text-right">Bán 30 ngày &amp; Dự báo</th>
                        <th class="py-3 px-4 text-right">Đề xuất nhập</th>
                        @if($canMutateInventory)
                            <th class="py-3 px-4 text-right">Thao tác nhanh</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($alerts as $item)
                        @php
                            $badgeClass = match ($item['severity']) {
                                'out_of_stock' => 'bg-rose-100 text-rose-700 border-rose-200',
                                'critical' => 'bg-orange-100 text-orange-700 border-orange-200',
                                'low' => 'bg-amber-100 text-amber-700 border-amber-200',
                                default => 'bg-violet-100 text-violet-700 border-violet-200',
                            };
                            $barClass = match ($item['severity']) {
                                'out_of_stock' => 'bg-rose-500',
                                'critical' => 'bg-orange-500',
                                'low' => 'bg-amber-500',
                                default => 'bg-violet-500',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">{{ $item['product_name'] }}</div>
                                <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                                    @if($item['variant_label'] !== '')
                                        <span class="text-[11px] text-slate-500">{{ $item['variant_label'] }}</span>
                                    @endif
                                    <code class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 text-[10px] font-mono">{{ $item['sku'] }}</code>
                                </div>
                            </td>

                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold text-[11px]">
                                    {{ $item['branch_name'] }}
                                </span>
                            </td>

                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[10px] font-bold whitespace-nowrap {{ $badgeClass }}">
                                    {{ $item['severity_label'] }}
                                </span>
                            </td>

                            <td class="py-3 px-4">
                                <div class="flex items-center justify-between text-[11px] font-bold tabular-nums mb-1">
                                    <span class="{{ $item['stock_quantity'] === 0 ? 'text-rose-600' : 'text-slate-900' }}">
                                        {{ $item['stock_quantity'] }} cái
                                    </span>
                                    <span class="text-slate-400 font-normal">ngưỡng {{ $item['threshold'] }}</span>
                                </div>
                                <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full {{ $barClass }}" style="width: {{ max(4, $item['stock_percent']) }}%"></div>
                                </div>
                            </td>

                            <td class="py-3 px-4 text-right tabular-nums">
                                <div class="font-semibold text-slate-800">{{ $item['sold_30d'] }} cái / 30 ngày</div>
                                @if($item['days_of_supply'] !== null)
                                    <div class="text-[11px] {{ $item['days_of_supply'] <= 3 ? 'text-rose-600 font-bold' : 'text-slate-500' }}">
                                        Còn đủ bán ~{{ $item['days_of_supply'] }} ngày
                                    </div>
                                @else
                                    <div class="text-[11px] text-slate-400">Chưa có sức mua 30d</div>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-right tabular-nums">
                                @if($item['suggested_reorder_qty'] > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 font-bold text-xs">
                                        +{{ $item['suggested_reorder_qty'] }}
                                    </span>
                                @else
                                    <span class="text-slate-400 text-[11px]">Không cần nhập</span>
                                @endif
                            </td>

                            @if($canMutateInventory)
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if($item['severity'] !== 'dead_stock')
                                            <button type="button"
                                                    @click="openRestock(@js($item))"
                                                    class="px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-semibold transition-colors cursor-pointer">
                                                + Nhập kho
                                            </button>
                                        @endif
                                        <button type="button"
                                                @click="openThreshold(@js($item))"
                                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-[11px] font-semibold transition-colors cursor-pointer">
                                            Sửa ngưỡng
                                        </button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canMutateInventory ? 7 : 6 }}" class="py-10 text-center text-slate-500">
                                <div class="font-semibold text-slate-700">Tuyệt vời! Không có mặt hàng nào khớp bộ lọc cảnh báo.</div>
                                <div class="text-[11px] text-slate-400 mt-1">Tồn kho hiện tại đang ở mức an toàn.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($alerts->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">
                {{ $alerts->links() }}
            </div>
        @endif
    </div>

    <!-- Lịch sử nhập kho & điều chỉnh ngưỡng gần đây -->
    <div class="rounded-xl border border-slate-200 bg-white overflow-hidden shadow-xs">
        <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Lịch sử nhập kho &amp; cập nhật ngưỡng gần đây</h2>
                <p class="text-[11px] text-slate-500">Ghi nhận tự động mọi thao tác nhập bổ sung hoặc điều chỉnh ngưỡng cảnh báo.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                        <th class="py-2.5 px-4">Thời gian</th>
                        <th class="py-2.5 px-4">Loại</th>
                        <th class="py-2.5 px-4">Sản phẩm / SKU</th>
                        <th class="py-2.5 px-4">Chi nhánh</th>
                        <th class="py-2.5 px-4 text-right">Biến động</th>
                        <th class="py-2.5 px-4">Nhân sự &amp; Ghi chú</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentMovements as $mv)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-4 text-slate-500 whitespace-nowrap">
                                {{ $mv->created_at?->diffForHumans() }}
                                <div class="text-[10px] text-slate-400">{{ $mv->created_at?->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="py-2.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $mv->type === 'restock' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                    {{ $mv->typeLabel() }}
                                </span>
                            </td>
                            <td class="py-2.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $mv->variant?->product?->name ?? 'Sản phẩm' }}</div>
                                <code class="text-[10px] text-slate-500">{{ $mv->variant?->sku }}</code>
                            </td>
                            <td class="py-2.5 px-4 text-slate-700">{{ $mv->branch?->name ?? 'Toàn hệ thống' }}</td>
                            <td class="py-2.5 px-4 text-right tabular-nums">
                                @if($mv->quantity_change !== 0)
                                    <span class="font-bold {{ $mv->quantity_change > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $mv->quantity_change > 0 ? '+' : '' }}{{ $mv->quantity_change }}
                                    </span>
                                    <span class="text-[11px] text-slate-400">({{ $mv->quantity_before }} &rarr; {{ $mv->quantity_after }})</span>
                                @else
                                    <span class="text-[11px] text-slate-400">Tồn: {{ $mv->quantity_after }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-4">
                                <div class="font-medium text-slate-700">{{ $mv->user?->name ?? 'Hệ thống' }}</div>
                                @if($mv->note)
                                    <div class="text-[11px] text-slate-500">{{ $mv->note }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400 text-xs">Chưa có lịch sử nhập kho nào được ghi nhận.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Nhập hàng nhanh -->
    @if($canMutateInventory)
        <div x-show="restockModal" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div @click.outside="restockModal = false" class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-xl p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Nhập hàng bổ sung nhanh</h3>
                    <button @click="restockModal = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                    <div class="font-bold text-slate-900" x-text="restockData.product_name"></div>
                    <div class="text-slate-500">
                        SKU: <code class="font-mono text-slate-700" x-text="restockData.sku"></code>
                        &middot; Tồn hiện tại: <strong class="text-rose-600" x-text="restockData.current_stock"></strong>
                    </div>
                </div>

                <form action="{{ route('admin.inventory.restock') }}" method="POST" class="space-y-3.5">
                    @csrf
                    <input type="hidden" name="product_variant_id" :value="restockData.product_variant_id">

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Chi nhánh nhập kho <span class="text-rose-500">*</span></label>
                        <select name="branch_id" x-model="restockData.branch_id" required
                                class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:border-blue-500 focus:outline-none">
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-semibold text-slate-700">Số lượng nhập thêm <span class="text-rose-500">*</span></label>
                            <button type="button"
                                    @click="restockData.quantity_added = restockData.suggested_qty"
                                    class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 cursor-pointer">
                                Dùng SL đề xuất (+<span x-text="restockData.suggested_qty"></span>)
                            </button>
                        </div>
                        <input type="number" name="quantity_added" x-model="restockData.quantity_added" min="1" max="100000" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs font-bold focus:border-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Giá vốn nhập / cái (tùy chọn, VNĐ)</label>
                        <input type="text" inputmode="numeric" data-vnd-input name="unit_cost" x-model="restockData.unit_cost" placeholder="VD: 22.500.000"
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs font-mono focus:border-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Ghi chú / Mã phiếu nhập</label>
                        <input type="text" name="note" x-model="restockData.note" placeholder="VD: Nhập lô NCC Apple #PN-1211"
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:border-blue-500 focus:outline-none">
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="restockModal = false"
                                class="px-3.5 py-2 rounded-lg bg-slate-100 text-slate-600 text-xs font-semibold cursor-pointer">Hủy</button>
                        <button type="submit"
                                class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs cursor-pointer">Xác nhận nhập kho</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Sửa ngưỡng cảnh báo -->
        <div x-show="thresholdModal" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div @click.outside="thresholdModal = false" class="w-full max-w-sm bg-white rounded-2xl border border-slate-200 shadow-xl p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Cập nhật ngưỡng cảnh báo</h3>
                    <button @click="thresholdModal = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                </div>

                <div class="text-xs text-slate-600">
                    <div class="font-bold text-slate-900" x-text="thresholdData.product_name"></div>
                    <div class="mt-0.5">SKU: <code class="font-mono" x-text="thresholdData.sku"></code> &middot; <span x-text="thresholdData.branch_name"></span></div>
                </div>

                <form action="{{ route('admin.inventory.threshold') }}" method="POST" class="space-y-3.5">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="branch_id" :value="thresholdData.branch_id">
                    <input type="hidden" name="product_variant_id" :value="thresholdData.product_variant_id">

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Ngưỡng cảnh báo mới <span class="text-rose-500">*</span></label>
                        <input type="number" name="low_stock_threshold" x-model="thresholdData.low_stock_threshold" min="0" max="100000" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs font-bold focus:border-blue-500 focus:outline-none">
                        <p class="text-[11px] text-slate-400 mt-1">Hệ thống sẽ cảnh báo khi tồn kho nhỏ hơn hoặc bằng mốc này.</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="thresholdModal = false"
                                class="px-3.5 py-2 rounded-lg bg-slate-100 text-slate-600 text-xs font-semibold cursor-pointer">Hủy</button>
                        <button type="submit"
                                class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs cursor-pointer">Lưu ngưỡng</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
