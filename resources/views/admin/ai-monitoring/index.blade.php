@extends('layouts.admin')

@section('title', 'Giám sát Trợ lý AI')

@section('content')
@php
    $maxQuestionCount = max(1, (int) ($topQuestions->max('ask_count') ?? 1));
    $maxProductCount = max(1, (int) ($topProducts->max('ask_count') ?? 1));
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-black tracking-tight text-slate-900">Giám sát Trợ lý AI</h1>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200/80 text-[11px] font-bold">
                    <i class="fa-solid fa-robot text-[10px]"></i>
                    Lịch sử &amp; Thống kê câu hỏi
                </span>
            </div>
            <p class="text-xs text-slate-500">
                Theo dõi các câu hỏi khách hàng thường xuyên hỏi Trợ lý AI để tối ưu nội dung mô tả, thông số và tư vấn sản phẩm.
            </p>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('admin.ai-monitoring.index') }}" class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs grid grid-cols-1 md:grid-cols-2 xl:grid-cols-6 gap-3 items-end">
        <div class="xl:col-span-2">
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Tìm kiếm nội dung</label>
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Nhập từ khóa câu hỏi, câu trả lời hoặc session..."
                   class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:ring-blue-500">
        </div>

        <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Ngữ cảnh</label>
            <select name="scope" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                <option value="all" @selected($filters['scope'] === 'all')>Tất cả câu hỏi</option>
                <option value="product" @selected($filters['scope'] === 'product')>Có gắn sản phẩm</option>
                <option value="general" @selected($filters['scope'] === 'general')>Tư vấn chung</option>
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Sản phẩm</label>
            <select name="product_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                <option value="">Tất cả sản phẩm</option>
                @foreach($productOptions as $option)
                    <option value="{{ $option->id }}" @selected((int) $filters['product_id'] === (int) $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Từ ngày / Đến ngày</label>
            <div class="grid grid-cols-2 gap-1.5">
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}"
                       class="w-full rounded-xl border border-slate-200 px-2 py-2 text-[11px] text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}"
                       class="w-full rounded-xl border border-slate-200 px-2 py-2 text-[11px] text-slate-800 focus:border-blue-500 focus:ring-blue-500">
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition-all cursor-pointer">
                <i class="fa-solid fa-filter text-[10px]"></i>
                Lọc
            </button>
            <a href="{{ route('admin.ai-monitoring.index') }}" class="inline-flex items-center justify-center px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-all">
                Đặt lại
            </a>
        </div>
    </form>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Tổng lượt hội thoại</span>
                <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i class="fa-solid fa-comments text-sm"></i>
                </span>
            </div>
            <div class="mt-3 text-2xl font-black font-mono text-slate-900">{{ number_format($stats['total_messages']) }}</div>
            <div class="mt-1 text-[11px] text-slate-500">Theo bộ lọc hiện tại</div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Phiên trò chuyện duy nhất</span>
                <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="fa-solid fa-users text-sm"></i>
                </span>
            </div>
            <div class="mt-3 text-2xl font-black font-mono text-slate-900">{{ number_format($stats['unique_sessions']) }}</div>
            <div class="mt-1 text-[11px] text-slate-500">Đếm theo `session_id`</div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Câu hỏi gắn sản phẩm</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fa-solid fa-box-open text-sm"></i>
                </span>
            </div>
            <div class="mt-3 text-2xl font-black font-mono text-slate-900">{{ number_format($stats['product_context_count']) }}</div>
            <div class="mt-1 text-[11px] text-slate-500">
                Chiếm {{ $stats['total_messages'] > 0 ? round(($stats['product_context_count'] / $stats['total_messages']) * 100, 1) : 0 }}% tổng câu hỏi
            </div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Lượt hỏi 7 ngày qua</span>
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fa-solid fa-chart-line text-sm"></i>
                </span>
            </div>
            <div class="mt-3 text-2xl font-black font-mono text-slate-900">{{ number_format($stats['last_7_days_count']) }}</div>
            <div class="mt-1 text-[11px] text-slate-500">Từ {{ now()->subDays(6)->format('d/m') }} đến hôm nay</div>
        </div>
    </div>

    <!-- Top Questions & Top Products -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <div class="xl:col-span-7 rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900">Top câu hỏi thường gặp</h2>
                <p class="text-[11px] text-slate-500">Gộp không phân biệt chữ hoa/thường và khoảng trắng thừa</p>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($topQuestions as $idx => $item)
                    @php
                        $pct = round(((int) $item->ask_count / $maxQuestionCount) * 100, 1);
                    @endphp
                    <div class="px-6 py-3.5 hover:bg-slate-50/70 transition-colors">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                <span class="w-6 text-center font-mono text-xs font-extrabold shrink-0 {{ $idx === 0 ? 'text-amber-500' : 'text-slate-400' }}">
                                    #{{ $idx + 1 }}
                                </span>
                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <div class="text-xs font-semibold text-slate-900 break-words">{{ $item->sample_question }}</div>
                                    <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-blue-500" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-xs font-mono font-bold text-indigo-700">{{ number_format($item->ask_count) }} lượt</div>
                                <div class="text-[10px] text-slate-400">
                                    {{ $item->last_asked_at ? \Illuminate\Support\Carbon::parse($item->last_asked_at)->format('d/m/Y H:i') : '—' }}
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-xs text-slate-400">Chưa có dữ liệu câu hỏi AI phù hợp với bộ lọc.</div>
                @endforelse
            </div>
        </div>

        <div class="xl:col-span-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900">Top sản phẩm được hỏi AI nhiều nhất</h2>
                <p class="text-[11px] text-slate-500">Ưu tiên bổ sung thông số chi tiết cho các máy này</p>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($topProducts as $idx => $item)
                    @php
                        $pct = round(((int) $item->ask_count / $maxProductCount) * 100, 1);
                    @endphp
                    <div class="px-6 py-3.5 hover:bg-slate-50/70 transition-colors">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="font-mono text-xs font-extrabold {{ $idx === 0 ? 'text-amber-500' : 'text-slate-400' }}">#{{ $idx + 1 }}</span>
                                    @if($item->product)
                                        <a href="{{ route('admin.products.edit', $item->product->id) }}" class="text-xs font-bold text-slate-900 hover:text-blue-600 truncate">
                                            {{ $item->product->name }}
                                        </a>
                                    @else
                                        <span class="text-xs font-semibold text-slate-500">Sản phẩm #{{ $item->product_id }}</span>
                                    @endif
                                </div>
                                <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-mono font-bold shrink-0">
                                {{ number_format($item->ask_count) }} câu
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-xs text-slate-400">Chưa có câu hỏi nào gắn ngữ cảnh sản phẩm.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Conversation Log Table -->
    <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Lịch sử hội thoại chi tiết</h2>
                <p class="text-[11px] text-slate-500">Hiển thị {{ $logs->count() }} / {{ number_format($logs->total()) }} bản ghi mới nhất</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">Thời gian</th>
                        <th class="px-5 py-3">Khách hàng / Phiên</th>
                        <th class="px-5 py-3">Sản phẩm</th>
                        <th class="px-5 py-3">Câu hỏi khách hàng</th>
                        <th class="px-5 py-3">Phản hồi của AI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/60 align-top" x-data="{ expanded: false }">
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-500 font-mono text-[11px]">
                                {{ $log->created_at?->format('d/m/Y H:i:s') ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($log->user)
                                    <div class="font-semibold text-slate-900">{{ $log->user->name }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $log->user->email }}</div>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-semibold">Khách vãng lai</span>
                                @endif
                                <div class="text-[10px] font-mono text-slate-400 mt-0.5">{{ \Illuminate\Support\Str::limit($log->session_id, 18) }}</div>
                            </td>
                            <td class="px-5 py-3.5 max-w-[180px]">
                                @if($log->product)
                                    <a href="{{ route('admin.products.edit', $log->product->id) }}" class="font-semibold text-blue-700 hover:underline line-clamp-2">
                                        {{ $log->product->name }}
                                    </a>
                                    <div class="text-[10px] font-mono text-slate-400">{{ $log->product->sku_master }}</div>
                                @else
                                    <span class="text-slate-400 italic">Tư vấn chung</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 max-w-[260px]">
                                <p class="text-slate-800 whitespace-pre-line break-words">{{ $log->user_message }}</p>
                            </td>
                            <td class="px-5 py-3.5 max-w-[360px]">
                                <p class="text-slate-600 whitespace-pre-line break-words" x-show="!expanded">{{ \Illuminate\Support\Str::limit($log->ai_response, 180) }}</p>
                                <p class="text-slate-600 whitespace-pre-line break-words" x-show="expanded" x-cloak>{{ $log->ai_response }}</p>
                                @if(mb_strlen((string) $log->ai_response) > 180)
                                    <button type="button" @click="expanded = !expanded" class="mt-1 text-[11px] font-semibold text-blue-600 hover:text-blue-700 cursor-pointer">
                                        <span x-show="!expanded">Xem đầy đủ</span>
                                        <span x-show="expanded" x-cloak>Thu gọn</span>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-xs text-slate-400">Chưa có lịch sử hội thoại AI nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
