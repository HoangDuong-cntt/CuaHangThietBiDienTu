@extends('layouts.admin')

@section('title', 'Dashboard Báo cáo & Tổng kết')

@section('content')
@php
    $filters = $report['filters'];
    $kpis = $report['kpis'];
    $charts = $report['charts'];
    $actionItems = collect($report['action_center'])->filter(static fn (array $item): bool => auth()->user()->hasPermission($item['permission']))->values();
    $exportParams = array_filter([
        'preset' => $filters['preset'],
        'date_from' => $filters['preset'] === 'custom' ? $filters['date_from'] : null,
        'date_to' => $filters['preset'] === 'custom' ? $filters['date_to'] : null,
        'branch_id' => $filters['branch_id'],
        'aging_days' => $filters['aging_days'] ?? 60,
    ], static fn ($v): bool => $v !== null && $v !== '');
    $fmtVnd = static fn ($v): string => number_format((float) $v, 0, ',', '.').' đ';
    $canSeeSystemTab = auth()->user()->hasPermission('manage_users') || auth()->user()->hasPermission('manage_roles');

    $deltaBadge = static function (?float $delta, bool $invertColor = false, bool $onDark = false): array {
        if ($delta === null) {
            return [
                'text' => 'Kỳ gốc',
                'class' => $onDark ? 'bg-white/10 text-slate-300 border border-white/15' : 'bg-slate-100 text-slate-500 border border-slate-200',
            ];
        }
        $isPositive = $delta >= 0;
        $isGood = $invertColor ? ! $isPositive : $isPositive;
        $arrow = $delta > 0 ? '↑ ' : ($delta < 0 ? '↓ ' : '');

        if ($onDark) {
            return [
                'text' => $arrow.number_format(abs($delta), 1).'%',
                'class' => $isGood ? 'bg-emerald-400/20 text-emerald-200 border border-emerald-400/30' : 'bg-rose-400/20 text-rose-200 border border-rose-400/30',
            ];
        }

        return [
            'text' => $arrow.number_format(abs($delta), 1).'%',
            'class' => $isGood ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80' : 'bg-rose-50 text-rose-700 border border-rose-200/80',
        ];
    };

    $revDelta = $deltaBadge($kpis['net_revenue']['delta'], false, true);
    $ordDelta = $deltaBadge($kpis['orders']['delta']);
    $aovDelta = $deltaBadge($kpis['aov']['delta']);
    $cusDelta = $deltaBadge($kpis['customers']['delta']);

    $ordersTotal = max(1, (int) $kpis['orders']['total']);
    $completedPct = round(($kpis['orders']['completed'] / $ordersTotal) * 100, 1);
    $inProgressPct = round(($kpis['orders']['in_progress'] / $ordersTotal) * 100, 1);
    $cancelledPct = round(($kpis['orders']['cancelled'] / $ordersTotal) * 100, 1);
@endphp

<div class="space-y-6" x-data="{ activeTab: 'overview' }">

    <!-- Executive Header -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">
                    Dashboard Báo cáo &amp; Tổng kết
                </h1>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/80">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    {{ $filters['period_label'] }}
                </span>
                @if($filters['branch_id'] !== null)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        <i class="fa-solid fa-store text-[10px] text-slate-500"></i>
                        {{ $filters['branch_name'] }}
                    </span>
                @endif
            </div>
            <p class="text-xs text-slate-500">
                Tổng quan dòng tiền thực thu, tiền chờ thu COD, hiệu suất bán lẻ đa chi nhánh, máy cũ Like New và hậu mãi.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.dashboard.export-excel', $exportParams) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition-all">
                <i class="fa-solid fa-file-excel"></i>
                <span>Xuất Excel (.xlsx)</span>
            </a>

            <a href="{{ route('admin.dashboard.export-csv', $exportParams) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white hover:bg-emerald-50 text-slate-700 hover:text-emerald-700 border border-slate-200 hover:border-emerald-200 text-xs font-semibold shadow-2xs transition-all">
                <i class="fa-solid fa-file-csv text-emerald-600"></i>
                <span>Xuất CSV</span>
            </a>

            <a href="{{ route('admin.dashboard.export-pdf', $exportParams) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-xs transition-all">
                <i class="fa-solid fa-file-pdf text-rose-400"></i>
                <span>Xuất Báo cáo PDF</span>
            </a>
        </div>
    </div>

    <!-- Segmented Filter Bar -->
    <form method="GET" action="{{ route('admin.dashboard') }}" class="p-3 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-xl bg-slate-100/90">
            @foreach($presets as $key => $label)
                @if($key !== 'custom')
                    <a href="{{ route('admin.dashboard', array_filter(['preset' => $key, 'branch_id' => $filters['branch_id']])) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $filters['preset'] === $key ? 'bg-white text-blue-700 shadow-2xs ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900' }}">
                        {{ $label }}
                    </a>
                @endif
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="preset" value="custom">
            <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-slate-50 border border-slate-200">
                <i class="fa-regular fa-calendar text-slate-400 text-xs"></i>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}"
                       class="bg-transparent text-xs font-mono text-slate-700 focus:outline-none">
                <span class="text-slate-400 text-xs">&rarr;</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}"
                       class="bg-transparent text-xs font-mono text-slate-700 focus:outline-none">
            </div>

            <select name="branch_id" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium text-slate-700 focus:bg-white focus:border-blue-500 focus:outline-none">
                <option value="">Tất cả chi nhánh</option>
                @foreach($report['branches'] as $b)
                    <option value="{{ $b->id }}" @selected($filters['branch_id'] === $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>

            <button type="submit" class="px-4 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-2xs cursor-pointer transition-colors">
                Áp dụng
            </button>
        </div>
    </form>

    <!-- TIER 1: 4 Spacious Hero KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
        <!-- Card 1: Hero Dark Revenue Card -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-slate-800 to-blue-950 text-white p-5 shadow-md flex flex-col justify-between gap-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-300">Doanh thu thuần</div>
                    <div class="text-2xl font-black font-mono tabular-nums tracking-tight mt-1.5">
                        {{ $fmtVnd($kpis['net_revenue']['value']) }}
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold shrink-0 {{ $revDelta['class'] }}">
                    {{ $revDelta['text'] }}
                </span>
            </div>

            <div class="pt-3 border-t border-white/10 grid grid-cols-2 gap-3 text-[11px]">
                <div>
                    <div class="text-slate-400">Doanh thu gộp</div>
                    <div class="font-mono font-bold text-slate-100 mt-0.5">{{ $fmtVnd($kpis['net_revenue']['gross_revenue']) }}</div>
                </div>
                <div>
                    <div class="text-slate-400">Hoàn trả đã chi</div>
                    <div class="font-mono font-bold text-rose-300 mt-0.5">-{{ $fmtVnd($kpis['net_revenue']['refunded_amount']) }}</div>
                </div>
            </div>
        </div>

        <!-- Card 2: Orders & Fulfillment Funnel Bar -->
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between gap-3.5">
            <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-bag-shopping text-sm"></i>
                    </div>
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Tổng đơn hàng</div>
                        <div class="text-2xl font-black font-mono tabular-nums text-slate-900 leading-tight mt-0.5">
                            {{ number_format($kpis['orders']['total']) }}
                        </div>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold shrink-0 {{ $ordDelta['class'] }}">
                    {{ $ordDelta['text'] }}
                </span>
            </div>

            <div class="space-y-2">
                <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden flex">
                    <div class="bg-emerald-500 h-full" style="width: {{ $completedPct }}%" title="Hoàn thành: {{ $completedPct }}%"></div>
                    <div class="bg-blue-500 h-full" style="width: {{ $inProgressPct }}%" title="Đang xử lý: {{ $inProgressPct }}%"></div>
                    <div class="bg-rose-400 h-full" style="width: {{ $cancelledPct }}%" title="Đã hủy: {{ $cancelledPct }}%"></div>
                </div>
                <div class="flex items-center justify-between text-[11px] text-slate-500">
                    <span><strong class="text-emerald-600">{{ $kpis['orders']['completed'] }}</strong> xong</span>
                    <span><strong class="text-blue-600">{{ $kpis['orders']['in_progress'] }}</strong> đang xử lý</span>
                    <span><strong class="text-rose-600">{{ $kpis['orders']['cancelled'] }}</strong> hủy ({{ $kpis['orders']['cancel_rate'] }}%)</span>
                </div>
            </div>
        </div>

        <!-- Card 3: AOV & Pending COD Cashflow -->
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between gap-3.5">
            <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-wallet text-sm"></i>
                    </div>
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Giá trị đơn TB (AOV)</div>
                        <div class="text-2xl font-black font-mono tabular-nums text-slate-900 leading-tight mt-0.5">
                            {{ $fmtVnd($kpis['aov']['value']) }}
                        </div>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold shrink-0 {{ $aovDelta['class'] }}">
                    {{ $aovDelta['text'] }}
                </span>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]">
                <span class="text-slate-500">
                    <i class="fa-solid fa-truck-fast text-amber-500 mr-1"></i>Chờ thu COD ({{ $kpis['net_revenue']['pending_cod_count'] }} đơn)
                </span>
                <strong class="font-mono text-amber-700">{{ $fmtVnd($kpis['net_revenue']['pending_cod_revenue']) }}</strong>
            </div>
        </div>

        <!-- Card 4: Customers, Students & Promo Spend -->
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between gap-3.5">
            <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-users text-sm"></i>
                    </div>
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Khách mới &amp; HSSV</div>
                        <div class="text-2xl font-black font-mono tabular-nums text-slate-900 leading-tight mt-0.5">
                            +{{ number_format($kpis['customers']['new_customers']) }}
                        </div>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold shrink-0 {{ $cusDelta['class'] }}">
                    {{ $cusDelta['text'] }}
                </span>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                <span>Quay lại: <strong class="text-emerald-700">{{ $kpis['customers']['repeat_rate'] }}%</strong></span>
                <span>Giảm giá: <strong class="font-mono text-slate-800">{{ $kpis['discounts']['ratio_of_gross'] }}%</strong> DT</span>
            </div>
        </div>
    </div>

    <!-- TIER 2: Smart Action Strip -->
    @if($actionItems->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2.5 p-3 rounded-2xl bg-white border border-slate-200/80 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 px-2 flex items-center gap-1.5">
                <i class="fa-solid fa-bell text-rose-500"></i>
                Cần xử lý:
            </span>
            @foreach($actionItems as $item)
                @php
                    $hasWork = $item['count'] > 0;
                    $activeTone = match ($item['tone']) {
                        'amber' => 'bg-amber-50 border-amber-200 text-amber-800 hover:bg-amber-100',
                        'rose' => 'bg-rose-50 border-rose-200 text-rose-800 hover:bg-rose-100',
                        'indigo' => 'bg-indigo-50 border-indigo-200 text-indigo-800 hover:bg-indigo-100',
                        'orange' => 'bg-orange-50 border-orange-200 text-orange-800 hover:bg-orange-100',
                        'blue' => 'bg-blue-50 border-blue-200 text-blue-800 hover:bg-blue-100',
                        default => 'bg-emerald-50 border-emerald-200 text-emerald-800 hover:bg-emerald-100',
                    };
                @endphp
                <a href="{{ $item['route'] }}"
                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-semibold transition-all {{ $hasWork ? $activeTone : 'bg-slate-50 border-slate-200/80 text-slate-500 hover:bg-slate-100' }}">
                    @if($hasWork)
                        <span class="w-1.5 h-1.5 rounded-full bg-current animate-pulse"></span>
                    @endif
                    <i class="{{ $item['icon'] }} text-[11px]"></i>
                    <span>{{ $item['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-md font-mono font-bold text-[11px] {{ $hasWork ? 'bg-white/80' : 'bg-slate-200/70 text-slate-600' }}">
                        {{ number_format($item['count']) }}
                    </span>
                </a>
            @endforeach
        </div>
    @endif

    <!-- Quick-Switch Tabs -->
    <div class="border-b border-slate-200 flex flex-wrap items-center gap-1">
        <button type="button" @click="activeTab = 'overview'"
                :class="activeTab === 'overview' ? 'border-blue-600 text-blue-700 bg-blue-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-100/70'"
                class="px-4 py-2.5 border-b-2 rounded-t-xl text-xs font-bold transition-all cursor-pointer">
            <i class="fa-solid fa-chart-line mr-1.5"></i>Tổng quan Kinh doanh
        </button>

        <button type="button" @click="activeTab = 'inventory'"
                :class="activeTab === 'inventory' ? 'border-blue-600 text-blue-700 bg-blue-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-100/70'"
                class="px-4 py-2.5 border-b-2 rounded-t-xl text-xs font-bold transition-all cursor-pointer">
            <i class="fa-solid fa-boxes-stacked mr-1.5"></i>Sản phẩm, Kho &amp; Chi nhánh
        </button>

        <button type="button" @click="activeTab = 'marketing'"
                :class="activeTab === 'marketing' ? 'border-blue-600 text-blue-700 bg-blue-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-100/70'"
                class="px-4 py-2.5 border-b-2 rounded-t-xl text-xs font-bold transition-all cursor-pointer">
            <i class="fa-solid fa-bullhorn mr-1.5"></i>Like New, Hậu mãi &amp; Marketing
        </button>

        @if($canSeeSystemTab)
            <button type="button" @click="activeTab = 'system'"
                    :class="activeTab === 'system' ? 'border-blue-600 text-blue-700 bg-blue-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-100/70'"
                    class="px-4 py-2.5 border-b-2 rounded-t-xl text-xs font-bold transition-all cursor-pointer">
                <i class="fa-solid fa-shield-halved mr-1.5"></i>Hệ thống &amp; Nhân sự
            </button>
        @endif
    </div>

    <!-- TAB 1: TỔNG QUAN KINH DOANH -->
    <div x-show="activeTab === 'overview'" class="space-y-6">
        <!-- Charts Row 1 -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <!-- Revenue & Orders Combined Area Chart -->
            <div class="xl:col-span-8 rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Biểu đồ Doanh thu thuần &amp; Lượng đơn hàng</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Theo dõi xu hướng doanh thu thực thu (VNĐ) và số đơn phát sinh theo thời gian</p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] font-medium text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>Doanh thu thuần</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-400/70"></span>Số đơn</span>
                    </div>
                </div>
                <div class="h-72 relative">
                    <canvas id="revenueTrendChart"></canvas>
                </div>
            </div>

            <!-- Order Status Breakdown -->
            <div class="xl:col-span-4 rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs flex flex-col justify-between">
                <div class="mb-3">
                    <h3 class="text-sm font-bold text-slate-900">Phân bổ Trạng thái Đơn</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Tỷ trọng theo từng bước vận hành</p>
                </div>
                @if(count($charts['order_statuses']['items']) > 0)
                    <div class="h-44 relative my-2">
                        <canvas id="orderStatusChart"></canvas>
                    </div>
                    <div class="mt-3 pt-3 border-t border-slate-100 space-y-1.5 max-h-36 overflow-y-auto">
                        @foreach($charts['order_statuses']['items'] as $st)
                            <div class="flex items-center justify-between text-xs">
                                <span class="inline-flex items-center gap-2 text-slate-700">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $st['color'] }}"></span>
                                    <span>{{ $st['label'] }}</span>
                                </span>
                                <span class="font-mono text-slate-800 font-semibold">
                                    {{ number_format($st['count']) }} <span class="text-[10px] text-slate-400 font-normal">({{ $st['percent'] }}%)</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="flex-1 flex flex-col items-center justify-center text-xs text-slate-400 py-12 gap-2">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300"></i>
                        <span>Chưa có đơn hàng trong kỳ đã chọn.</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Operational Row 2: Recent Orders & Top Products with Real Thumbnails -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <!-- Recent Orders Table -->
            <div class="xl:col-span-7 rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden flex flex-col">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Đơn hàng gần đây trong kỳ</h3>
                        <p class="text-[11px] text-slate-500">Cập nhật mới nhất theo bộ lọc đang chọn</p>
                    </div>
                    @if(auth()->user()->hasPermission('manage_orders'))
                        <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                            Xem tất cả &rarr;
                        </a>
                    @endif
                </div>
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50/80 border-b border-slate-100 text-[10px] uppercase tracking-wider text-slate-500 font-semibold">
                            <tr>
                                <th class="py-3 px-5">Mã đơn / Thời gian</th>
                                <th class="py-3 px-3">Khách hàng</th>
                                <th class="py-3 px-3">Thanh toán</th>
                                <th class="py-3 px-3 text-right">Tổng tiền</th>
                                <th class="py-3 px-5 text-right">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($report['recent_orders'] as $ord)
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-3 px-5">
                                        @if(auth()->user()->hasPermission('manage_orders'))
                                            <a href="{{ route('admin.orders.show', $ord['order_code']) }}" class="font-mono font-bold text-blue-600 hover:underline">
                                                {{ $ord['order_code'] }}
                                            </a>
                                        @else
                                            <span class="font-mono font-bold text-slate-900">{{ $ord['order_code'] }}</span>
                                        @endif
                                        <div class="text-[10px] text-slate-400 font-mono mt-0.5">{{ $ord['created_at_formatted'] }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-semibold text-slate-800">{{ $ord['receiver_name'] }}</div>
                                        <div class="text-[10px] text-slate-400 font-mono">{{ $ord['receiver_phone'] }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="text-slate-700 font-medium">{{ $ord['payment_method_label'] }}</div>
                                        <div class="text-[10px] {{ $ord['payment_status'] === 'paid' ? 'text-emerald-600 font-semibold' : 'text-amber-600' }}">
                                            {{ $ord['payment_status'] === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 text-right font-mono font-bold text-slate-900">
                                        {{ $fmtVnd($ord['total_amount']) }}
                                    </td>
                                    <td class="py-3 px-5 text-right">
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $ord['status_badge'] }}">
                                            {{ $ord['status_label'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-10 text-center text-slate-400">
                                        Chưa có đơn hàng nào trong khoảng thời gian này. Thử chuyển sang tab <strong>Toàn bộ</strong>.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Top Products with Thumbnails & Revenue Share -->
            <div class="xl:col-span-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden flex flex-col">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Top Sản phẩm Bán chạy</h3>
                        <p class="text-[11px] text-slate-500">Xếp hạng theo doanh thu thực thu</p>
                    </div>
                    @if(auth()->user()->hasPermission('manage_products'))
                        <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                            Sản phẩm &rarr;
                        </a>
                    @endif
                </div>
                <div class="divide-y divide-slate-100 flex-1">
                    @forelse($report['top_products'] as $idx => $prod)
                        <div class="px-5 py-3.5 flex items-center gap-3.5 hover:bg-slate-50/70 transition-colors">
                            <span class="w-5 text-center font-mono text-xs font-extrabold {{ $idx === 0 ? 'text-amber-500' : 'text-slate-400' }}">
                                #{{ $idx + 1 }}
                            </span>
                            <img src="{{ $prod['image_url'] }}" alt="{{ $prod['name'] }}"
                                 class="w-11 h-11 rounded-xl object-cover bg-slate-100 border border-slate-200/80 shrink-0"
                                 onerror="this.src='/images/placeholder.svg'">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="text-xs font-bold text-slate-900 truncate">{{ $prod['name'] }}</div>
                                    <div class="text-xs font-mono font-bold text-blue-700 shrink-0">{{ $fmtVnd($prod['revenue']) }}</div>
                                </div>
                                <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-blue-500 to-indigo-500" style="width: {{ $prod['bar_percent'] }}%"></div>
                                </div>
                                <div class="flex items-center justify-between text-[10px] text-slate-500">
                                    <span>Đã bán <strong class="text-slate-700">{{ number_format($prod['qty_sold']) }}</strong> · {{ $prod['revenue_share'] }}% DT</span>
                                    <span class="{{ $prod['stock_remaining'] <= 5 ? 'text-rose-600 font-bold' : '' }}">Tồn: {{ number_format($prod['stock_remaining']) }}</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-12 text-center text-xs text-slate-400">Chưa có sản phẩm bán ra trong kỳ đã chọn.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Aging / Slow-moving Stock -->
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Sản phẩm Tồn kho lâu ngày</h3>
                    <p class="text-[11px] text-slate-500">
                        Biến thể đang còn hàng nhưng chưa phát sinh bán trong
                        <strong class="text-slate-700">{{ $filters['aging_days'] ?? 60 }} ngày</strong> gần nhất
                    </p>
                </div>
                <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100/90 self-start sm:self-auto">
                    @foreach([30, 60, 90] as $daysOption)
                        <a href="{{ route('admin.dashboard', array_merge($exportParams, ['aging_days' => $daysOption])) }}"
                           class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-all {{ (int) ($filters['aging_days'] ?? 60) === $daysOption ? 'bg-white text-amber-700 shadow-2xs ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900' }}">
                            {{ $daysOption }} ngày
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3">SKU</th>
                            <th class="px-5 py-3">Sản phẩm / Biến thể</th>
                            <th class="px-5 py-3 text-right">Tồn kho</th>
                            <th class="px-5 py-3 text-right">Giá trị tồn ước tính</th>
                            <th class="px-5 py-3">Lần bán cuối</th>
                            <th class="px-5 py-3 text-center">Tồn đọng</th>
                            <th class="px-5 py-3 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($report['aging_stock'] ?? [] as $item)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">{{ $item['sku'] }}</td>
                                <td class="px-5 py-3 min-w-[200px]">
                                    <div class="font-bold text-slate-900">{{ $item['product_name'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $item['variant_label'] }}</div>
                                </td>
                                <td class="px-5 py-3 text-right font-mono font-bold text-slate-800 whitespace-nowrap">{{ number_format($item['stock_quantity']) }}</td>
                                <td class="px-5 py-3 text-right font-mono text-slate-700 whitespace-nowrap">{{ $fmtVnd($item['inventory_value']) }}</td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    @if($item['never_sold'])
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">Chưa từng bán</span>
                                    @else
                                        <span class="font-mono text-[11px] text-slate-600">{{ $item['last_sold_at'] }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold border {{ $item['days_idle'] >= 90 ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                                        {{ number_format($item['days_idle']) }} ngày
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    @if(auth()->user()->hasPermission('manage_products'))
                                        <a href="{{ route('admin.products.edit', $item['product_id']) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                                            Sửa &rarr;
                                        </a>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-xs text-slate-400">
                                    Không có biến thể nào tồn kho quá {{ $filters['aging_days'] ?? 60 }} ngày.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Charts Row 3: Payment Methods & Category Revenue -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Cơ cấu Thanh toán &amp; Giao nhận</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Phân bổ doanh thu theo cổng thanh toán và hình thức nhận hàng</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-xl bg-blue-50/60 border border-blue-200/70">
                        <div class="flex items-center justify-between text-[11px] font-bold text-blue-700">
                            <span>Giao tận nơi</span>
                            <i class="fa-solid fa-truck"></i>
                        </div>
                        <div class="text-lg font-black font-mono text-slate-900 mt-1">{{ number_format($charts['fulfillment_types']['delivery_count']) }} đơn</div>
                        <div class="text-[11px] font-mono text-slate-600">{{ $fmtVnd($charts['fulfillment_types']['delivery_revenue']) }}</div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-200/70">
                        <div class="flex items-center justify-between text-[11px] font-bold text-emerald-700">
                            <span>Nhận tại chi nhánh</span>
                            <i class="fa-solid fa-store"></i>
                        </div>
                        <div class="text-lg font-black font-mono text-slate-900 mt-1">{{ number_format($charts['fulfillment_types']['pickup_count']) }} đơn</div>
                        <div class="text-[11px] font-mono text-slate-600">{{ $fmtVnd($charts['fulfillment_types']['pickup_revenue']) }}</div>
                    </div>
                </div>

                @if(count($charts['payment_methods']['revenues']) > 0)
                    <div class="h-52 relative">
                        <canvas id="paymentMethodChart"></canvas>
                    </div>
                @else
                    <div class="text-center text-xs text-slate-400 py-8">Chưa có giao dịch ghi nhận doanh thu trong kỳ.</div>
                @endif
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs flex flex-col">
                <div class="mb-4">
                    <h3 class="text-sm font-bold text-slate-900">Doanh thu theo Danh mục sản phẩm</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Nhóm ngành hàng đóng góp doanh thu cao nhất</p>
                </div>
                @if(count($charts['category_revenues']['revenues']) > 0)
                    <div class="h-64 relative flex-1">
                        <canvas id="categoryRevenueChart"></canvas>
                    </div>
                @else
                    <div class="flex-1 flex items-center justify-center text-xs text-slate-400 py-12">
                        Chưa có doanh thu danh mục trong kỳ đã chọn.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- TAB 2: SẢN PHẨM, KHO & CHI NHÁNH -->
    <div x-show="activeTab === 'inventory'" x-cloak class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-arrow-down-long"></i>
                </div>
                <div>
                    <div class="text-[11px] font-semibold uppercase text-slate-500">Tổng nhập kho trong kỳ</div>
                    <div class="text-2xl font-black font-mono text-emerald-600 mt-0.5">+{{ number_format($report['stock_movements_summary']['inbound_qty']) }}</div>
                </div>
            </div>
            <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-arrow-up-long"></i>
                </div>
                <div>
                    <div class="text-[11px] font-semibold uppercase text-slate-500">Tổng xuất kho trong kỳ</div>
                    <div class="text-2xl font-black font-mono text-rose-600 mt-0.5">-{{ number_format($report['stock_movements_summary']['outbound_qty']) }}</div>
                </div>
            </div>
            <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-clipboard-list"></i>
                </div>
                <div>
                    <div class="text-[11px] font-semibold uppercase text-slate-500">Phiếu biến động kho</div>
                    <div class="text-2xl font-black font-mono text-slate-900 mt-0.5">{{ number_format($report['stock_movements_summary']['movements_count']) }}</div>
                </div>
            </div>
        </div>

        <!-- Branch Performance (with Online channel so totals reconcile 100%) -->
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Hiệu suất Kinh doanh theo Chi nhánh &amp; Kênh Online</h3>
                    <p class="text-[11px] text-slate-500">Tổng hợp doanh thu thực thu, số đơn, tồn kho máy Like New và cảnh báo tồn theo từng điểm bán</p>
                </div>
                @if(auth()->user()->hasPermission('manage_branches'))
                    <a href="{{ route('admin.branches.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Quản lý Chi nhánh &rarr;</a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 border-b border-slate-100 text-[10px] uppercase tracking-wider text-slate-500 font-semibold">
                        <tr>
                            <th class="py-3 px-6">Chi nhánh / Kênh</th>
                            <th class="py-3 px-4 text-right">Số đơn</th>
                            <th class="py-3 px-4 text-right">Doanh thu thực thu</th>
                            <th class="py-3 px-4 w-44">Tỷ trọng doanh thu</th>
                            <th class="py-3 px-4 text-right">Like New sẵn bán</th>
                            <th class="py-3 px-6 text-right">SKU cảnh báo tồn</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($report['branch_performance'] as $branch)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 px-6">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900">{{ $branch['name'] }}</span>
                                        @if(! empty($branch['is_online_channel']))
                                            <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 text-[9px] font-bold uppercase">ONLINE</span>
                                        @endif
                                    </div>
                                    <div class="text-[10px] font-mono text-slate-400">{{ $branch['code'] }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono font-semibold">{{ number_format($branch['orders_count']) }}</td>
                                <td class="py-3.5 px-4 text-right font-mono font-bold text-emerald-700">{{ $fmtVnd($branch['revenue']) }}</td>
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full rounded-full bg-blue-600" style="width: {{ $branch['revenue_share'] }}%"></div>
                                        </div>
                                        <span class="font-mono text-[11px] text-slate-600 w-10 text-right">{{ $branch['revenue_share'] }}%</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono text-blue-600 font-semibold">{{ number_format($branch['like_new_available']) }}</td>
                                <td class="py-3.5 px-6 text-right font-mono {{ $branch['low_stock_skus'] > 0 ? 'text-rose-600 font-bold' : 'text-slate-500' }}">
                                    {{ number_format($branch['low_stock_skus']) }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-slate-400">Chưa có dữ liệu chi nhánh.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Low Stock Alert Panel -->
        @if(auth()->user()->hasPermission('view_inventory') && ! empty($inventorySummary))
            <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-xs">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-rose-50/40">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Cảnh báo tồn kho cần nhập hàng</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 border border-rose-200">Hết hàng: {{ $inventorySummary['out_of_stock'] }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-orange-700 border border-orange-200">Nguy cấp: {{ $inventorySummary['critical'] }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 border border-amber-200">Sắp hết: {{ $inventorySummary['low'] }}</span>
                    </div>
                    <a href="{{ route('admin.inventory.low-stock') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700 whitespace-nowrap">
                        Xử lý &amp; Nhập hàng nhanh &rarr;
                    </a>
                </div>

                @if(($urgentInventoryItems ?? collect())->isNotEmpty())
                    <div class="divide-y divide-slate-100">
                        @foreach($urgentInventoryItems as $invItem)
                            <div class="px-6 py-3 flex items-center justify-between gap-4 hover:bg-slate-50/70 text-xs">
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-900 truncate">
                                        {{ $invItem['product_name'] }}
                                        @if($invItem['variant_label'] !== '')
                                            <span class="text-slate-500 font-normal">&middot; {{ $invItem['variant_label'] }}</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        <code class="font-mono text-slate-600">{{ $invItem['sku'] }}</code>
                                        &middot; {{ $invItem['branch_name'] }}
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 shrink-0 tabular-nums">
                                    <span class="font-bold {{ $invItem['stock_quantity'] === 0 ? 'text-rose-600' : 'text-amber-600' }}">
                                        Còn {{ $invItem['stock_quantity'] }}/{{ $invItem['threshold'] }}
                                    </span>
                                    @if($invItem['suggested_reorder_qty'] > 0)
                                        <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200/70 font-semibold text-[11px]">
                                            Đề xuất +{{ $invItem['suggested_reorder_qty'] }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="px-6 py-4 text-xs text-emerald-700 bg-emerald-50/40 font-medium">
                        Toàn bộ tồn kho các chi nhánh đang ở mức an toàn.
                    </div>
                @endif
            </div>
        @endif
    </div>

    <!-- TAB 3: LIKE NEW, HẬU MÃI & MARKETING -->
    <div x-show="activeTab === 'marketing'" x-cloak class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Like New -->
            <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Máy cũ Like New (IMEI)</h3>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                        Biên lãi {{ $report['like_new_summary']['gross_margin_percent'] }}%
                    </span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                        <div class="text-slate-500 text-[11px]">Sẵn bán</div>
                        <div class="text-xl font-black font-mono text-slate-900 mt-0.5">{{ number_format($report['like_new_summary']['available_count']) }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200/70">
                        <div class="text-amber-700 text-[11px]">Chờ kiểm định QC</div>
                        <div class="text-xl font-black font-mono text-amber-800 mt-0.5">{{ number_format($report['like_new_summary']['qc_pending_count']) }}</div>
                    </div>
                </div>
                <div class="pt-3 border-t border-slate-100 text-xs space-y-1.5">
                    <div class="flex justify-between"><span class="text-slate-500">Đã bán trong kỳ:</span><strong class="font-mono">{{ number_format($report['like_new_summary']['sold_in_period']) }} máy</strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">Doanh thu Like New:</span><strong class="font-mono text-blue-700">{{ $fmtVnd($report['like_new_summary']['sold_revenue']) }}</strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">Lãi gộp ước tính:</span><strong class="font-mono text-emerald-600">{{ $fmtVnd($report['like_new_summary']['estimated_gross_profit']) }}</strong></div>
                </div>
            </div>

            <!-- Trade-in -->
            <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Thu cũ Đổi mới</h3>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Chốt {{ $report['trade_in_summary']['conversion_rate'] }}%
                    </span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                        <div class="text-slate-500 text-[11px]">Tổng phiếu kỳ này</div>
                        <div class="text-xl font-black font-mono text-slate-900 mt-0.5">{{ number_format($report['trade_in_summary']['total_in_period']) }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200/70">
                        <div class="text-emerald-700 text-[11px]">Đã hoàn tất</div>
                        <div class="text-xl font-black font-mono text-emerald-800 mt-0.5">{{ number_format($report['trade_in_summary']['completed_count']) }}</div>
                    </div>
                </div>
                <div class="pt-3 border-t border-slate-100 text-xs space-y-1.5">
                    <div class="flex justify-between"><span class="text-slate-500">Đang chờ thẩm định:</span><strong class="font-mono text-amber-600">{{ number_format($report['trade_in_summary']['pending_count']) }} phiếu</strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">Tổng giá trị thu mua:</span><strong class="font-mono text-slate-900">{{ $fmtVnd($report['trade_in_summary']['completed_value']) }}</strong></div>
                </div>
            </div>

            <!-- Loyalty, Returns & Ratings -->
            <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs space-y-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Hậu mãi, Hội viên &amp; Đánh giá</h3>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between"><span class="text-slate-500">Đổi/Trả trong kỳ:</span><strong class="font-mono text-rose-600">{{ number_format($kpis['returns_warranty']['return_requests']) }} yêu cầu</strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">Bảo hành trong kỳ:</span><strong class="font-mono text-indigo-600">{{ number_format($kpis['returns_warranty']['warranty_claims']) }} phiếu</strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">Điểm Loyalty cấp / đổi:</span><strong class="font-mono"><span class="text-emerald-600">+{{ number_format($report['marketing_summary']['loyalty_earned']) }}</span> / <span class="text-rose-600">-{{ number_format($report['marketing_summary']['loyalty_redeemed']) }}</span></strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">HSSV đã xác minh:</span><strong class="font-mono text-blue-600">{{ number_format($report['marketing_summary']['verified_students']) }} (TSV: {{ number_format($report['marketing_summary']['verified_freshmen']) }})</strong></div>
                    <div class="flex justify-between pt-2.5 border-t border-slate-100">
                        <span class="text-slate-500">Đánh giá trung bình:</span>
                        <strong class="font-mono text-amber-600">
                            <i class="fa-solid fa-star text-[10px]"></i>
                            {{ $report['marketing_summary']['avg_rating'] }}/5 ({{ number_format($report['marketing_summary']['total_approved_reviews']) }})
                        </strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Top Coupons with Usage Progress -->
            <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Top Voucher được sử dụng nhiều</h3>
                    @if(auth()->user()->hasPermission('manage_coupons'))
                        <a href="{{ route('admin.coupons.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Quản lý Voucher &rarr;</a>
                    @endif
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($report['marketing_summary']['top_coupons'] as $coupon)
                        @php
                            $usagePct = $coupon->usage_limit ? min(100, round(($coupon->used_count / max(1, $coupon->usage_limit)) * 100, 1)) : 0;
                        @endphp
                        <div class="px-6 py-3.5 space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-slate-900">{{ $coupon->code }}</span>
                                    @if($coupon->is_student_only)
                                        <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[9px] font-bold">HSSV</span>
                                    @endif
                                    <span class="text-slate-500">
                                        ({{ $coupon->discount_type === 'percentage' ? rtrim(rtrim((string) $coupon->discount_value, '0'), '.').'%' : $fmtVnd($coupon->discount_value) }})
                                    </span>
                                </div>
                                <span class="font-mono font-bold text-slate-700">
                                    {{ number_format($coupon->used_count) }}{{ $coupon->usage_limit ? '/'.number_format($coupon->usage_limit) : ' lượt' }}
                                </span>
                            </div>
                            @if($coupon->usage_limit)
                                <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full {{ $usagePct >= 80 ? 'bg-rose-500' : 'bg-blue-500' }}" style="width: {{ $usagePct }}%"></div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="py-8 text-center text-xs text-slate-400">Chưa có mã giảm giá.</div>
                    @endforelse
                </div>
            </div>

            <!-- Marketing Campaigns -->
            <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Chiến dịch Khuyến mãi &amp; Lịch Cron</h3>
                    @if(auth()->user()->hasPermission('manage_campaigns'))
                        <a href="{{ route('admin.marketing.campaigns.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Cấu hình lịch &rarr;</a>
                    @endif
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($report['marketing_summary']['active_campaigns'] as $campaign)
                        <div class="px-6 py-3.5 flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 truncate">{{ $campaign->name }}</div>
                                <div class="text-[11px] text-slate-500 font-mono mt-0.5">
                                    {{ $campaign->starts_at?->format('d/m/Y') ?? 'Ngay lập tức' }} &rarr; {{ $campaign->expires_at?->format('d/m/Y') ?? 'Không giới hạn' }}
                                    &middot; {{ $campaign->campaign_products_count }} SP
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border shrink-0 {{ $campaign->scheduleStatusBadgeClasses() }}">
                                {{ $campaign->scheduleStatusLabel() }}
                            </span>
                        </div>
                    @empty
                        <div class="py-8 text-center text-xs text-slate-400">Chưa có chiến dịch khuyến mãi nào.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 4: HỆ THỐNG & NHÂN SỰ -->
    @if($canSeeSystemTab)
        <div x-show="activeTab === 'system'" x-cloak class="space-y-6">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
                    <div class="text-[11px] font-semibold text-slate-500">Tổng khách hàng</div>
                    <div class="text-2xl font-black font-mono text-slate-900 mt-1">{{ number_format($stats['total_customers']) }}</div>
                </div>
                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
                    <div class="text-[11px] font-semibold text-slate-500">Tổng nhân sự</div>
                    <div class="text-2xl font-black font-mono text-blue-600 mt-1">{{ number_format($stats['total_staff']) }}</div>
                </div>
                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
                    <div class="text-[11px] font-semibold text-slate-500">Nhóm vai trò (Roles)</div>
                    <div class="text-2xl font-black font-mono text-slate-900 mt-1">{{ number_format($stats['total_roles']) }}</div>
                </div>
                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
                    <div class="text-[11px] font-semibold text-slate-500">Quyền hạn RBAC</div>
                    <div class="text-2xl font-black font-mono text-amber-600 mt-1">{{ number_format($stats['total_permissions']) }}</div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-xs">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Nhân sự quản trị gần đây</h3>
                    <div class="flex items-center gap-3">
                        @if(auth()->user()->hasPermission('manage_roles'))
                            <a href="{{ route('admin.roles.index') }}" class="text-xs font-semibold text-slate-600 hover:text-blue-600">Ma trận RBAC</a>
                        @endif
                        @if(auth()->user()->hasPermission('manage_users'))
                            <a href="{{ route('admin.staff.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Quản lý Nhân sự &rarr;</a>
                        @endif
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-100 text-slate-500 font-semibold text-[10px] uppercase">
                            <tr>
                                <th class="py-3 px-6">Nhân sự</th>
                                <th class="py-3 px-4">Số điện thoại</th>
                                <th class="py-3 px-4">Vai trò</th>
                                <th class="py-3 px-4 text-center">Trạng thái</th>
                                <th class="py-3 px-6 text-right">Khởi tạo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($recentStaff as $staff)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3.5 px-6">
                                        <div class="font-semibold text-slate-900">{{ $staff->name }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $staff->email }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono">{{ $staff->phone ?? '—' }}</td>
                                    <td class="py-3.5 px-4">{{ $staff->roleModel?->display_name ?? ucfirst((string) $staff->role) }}</td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $staff->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                            {{ $staff->is_active ? 'Hoạt động' : 'Tạm khóa' }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-6 text-right font-mono text-slate-500">{{ $staff->created_at?->format('d/m/Y') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-6 text-center text-slate-400">Chưa có nhân sự.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') {
        return;
    }

    Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
    Chart.defaults.color = '#64748b';

    const formatVnd = (val) => new Intl.NumberFormat('vi-VN').format(Math.round(Number(val) || 0)) + ' đ';
    const compactVnd = (val) => new Intl.NumberFormat('vi-VN', { notation: 'compact', maximumFractionDigits: 1 }).format(val);
    const chartsData = @json($charts);

    const tooltipStyle = {
        backgroundColor: '#0f172a',
        titleColor: '#f8fafc',
        bodyColor: '#e2e8f0',
        borderColor: '#334155',
        borderWidth: 1,
        padding: 10,
        cornerRadius: 10,
        displayColors: true,
    };

    const revCanvas = document.getElementById('revenueTrendChart');
    if (revCanvas && chartsData.revenue_series) {
        const ctx = revCanvas.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 280);
        gradient.addColorStop(0, 'rgba(37, 99, 235, 0.24)');
        gradient.addColorStop(1, 'rgba(37, 99, 235, 0.01)');

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartsData.revenue_series.labels,
                datasets: [
                    {
                        type: 'line',
                        label: 'Doanh thu thuần',
                        data: chartsData.revenue_series.net_revenue,
                        borderColor: '#2563eb',
                        backgroundColor: gradient,
                        borderWidth: 2.5,
                        pointRadius: 2.5,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#2563eb',
                        pointBorderWidth: 2,
                        tension: 0.35,
                        fill: true,
                        yAxisID: 'y',
                    },
                    {
                        type: 'bar',
                        label: 'Số đơn hàng',
                        data: chartsData.revenue_series.orders_count,
                        backgroundColor: 'rgba(16, 185, 129, 0.28)',
                        hoverBackgroundColor: 'rgba(16, 185, 129, 0.5)',
                        borderRadius: 6,
                        maxBarThickness: 22,
                        yAxisID: 'y1',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...tooltipStyle,
                        callbacks: {
                            label: (item) => item.dataset.yAxisID === 'y'
                                ? ` ${item.dataset.label}: ${formatVnd(item.parsed.y)}`
                                : ` ${item.dataset.label}: ${item.parsed.y} đơn`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { maxRotation: 0, autoSkipPadding: 14, font: { size: 11 } }
                    },
                    y: {
                        position: 'left',
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: '#f1f5f9' },
                        ticks: { callback: (v) => compactVnd(v), font: { size: 11 } }
                    },
                    y1: {
                        position: 'right',
                        beginAtZero: true,
                        border: { display: false },
                        grid: { drawOnChartArea: false },
                        ticks: { precision: 0, font: { size: 11 } }
                    }
                }
            }
        });
    }

    const statusCanvas = document.getElementById('orderStatusChart');
    if (statusCanvas && chartsData.order_statuses?.counts?.length) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: chartsData.order_statuses.labels,
                datasets: [{
                    data: chartsData.order_statuses.counts,
                    backgroundColor: chartsData.order_statuses.colors,
                    borderWidth: 3,
                    borderColor: '#ffffff',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...tooltipStyle,
                        callbacks: { label: (item) => ` ${item.label}: ${item.parsed} đơn` }
                    }
                }
            }
        });
    }

    const paymentCanvas = document.getElementById('paymentMethodChart');
    if (paymentCanvas && chartsData.payment_methods?.revenues?.length) {
        new Chart(paymentCanvas, {
            type: 'bar',
            data: {
                labels: chartsData.payment_methods.labels,
                datasets: [{
                    label: 'Doanh thu',
                    data: chartsData.payment_methods.revenues,
                    backgroundColor: ['#2563eb', '#10b981', '#f59e0b', '#6366f1', '#ec4899', '#0ea5e9'],
                    borderRadius: 8,
                    maxBarThickness: 22
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { ...tooltipStyle, callbacks: { label: (item) => ` ${formatVnd(item.parsed.x)}` } }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: '#f1f5f9' },
                        ticks: { callback: (v) => compactVnd(v), font: { size: 11 } }
                    },
                    y: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 11, weight: '600' } } }
                }
            }
        });
    }

    const catCanvas = document.getElementById('categoryRevenueChart');
    if (catCanvas && chartsData.category_revenues?.revenues?.length) {
        new Chart(catCanvas, {
            type: 'bar',
            data: {
                labels: chartsData.category_revenues.labels,
                datasets: [{
                    label: 'Doanh thu',
                    data: chartsData.category_revenues.revenues,
                    backgroundColor: '#3b82f6',
                    hoverBackgroundColor: '#1d4ed8',
                    borderRadius: 8,
                    maxBarThickness: 22
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { ...tooltipStyle, callbacks: { label: (item) => ` ${formatVnd(item.parsed.x)}` } }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: '#f1f5f9' },
                        ticks: { callback: (v) => compactVnd(v), font: { size: 11 } }
                    },
                    y: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 11, weight: '600' } } }
                }
            }
        });
    }
});
</script>
@endsection
