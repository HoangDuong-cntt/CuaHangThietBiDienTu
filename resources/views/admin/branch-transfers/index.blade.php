@extends('layouts.admin')

@section('title', 'Điều chuyển máy Like New liên chi nhánh')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-blue-600">Luân chuyển tồn kho IMEI</p>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-0.5">Điều chuyển máy Like New liên chi nhánh</h1>
            <p class="text-xs text-slate-500 mt-1">Khi phiếu chuyển sang "Đã đến chi nhánh đích" hoặc "Hoàn tất", hệ thống tự động cập nhật chi nhánh mới và mở bán lại cho chiếc IMEI.</p>
        </div>
        <a href="{{ route('admin.used-devices.index') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 shrink-0">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Về kho máy Like New</span>
        </a>
    </div>

    <!-- Status Filter Pills -->
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.branch-transfers.index') }}"
           class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition-colors {{ $statusFilter === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
            Tất cả
        </a>
        @foreach($statuses as $stKey => $stLabel)
            <a href="{{ route('admin.branch-transfers.index', ['status' => $stKey]) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition-colors {{ $statusFilter === $stKey ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                {{ $stLabel }}
            </a>
        @endforeach
    </div>

    <!-- Transfers Table -->
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden shadow-2xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-4 py-3">Mã phiếu &amp; Thiết bị</th>
                        <th class="px-4 py-3">Tuyến điều chuyển</th>
                        <th class="px-4 py-3">Khách đặt cọc</th>
                        <th class="px-4 py-3">Tiền cọc &amp; Dự kiến</th>
                        <th class="px-4 py-3">Trạng thái &amp; Cập nhật</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($transfers as $transfer)
                        @php
                            $badgeClass = match ($transfer->status) {
                                \App\Models\BranchTransfer::STATUS_ARRIVED, \App\Models\BranchTransfer::STATUS_COMPLETED => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                \App\Models\BranchTransfer::STATUS_IN_TRANSIT => 'bg-blue-50 text-blue-700 border-blue-200',
                                \App\Models\BranchTransfer::STATUS_CANCELLED => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-amber-50 text-amber-800 border-amber-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-3.5 align-top">
                                <p class="font-mono font-extrabold text-slate-900">{{ $transfer->transfer_code }}</p>
                                <p class="font-semibold text-slate-800 mt-0.5">{{ $transfer->unit?->product?->name ?? '—' }}</p>
                                <p class="text-[11px] font-mono text-slate-500">IMEI: {{ $transfer->unit?->imei ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="flex items-center gap-2 font-semibold text-slate-800">
                                    <span>{{ $transfer->fromBranch?->name ?? '—' }}</span>
                                    <i class="fa-solid fa-arrow-right text-blue-600 text-[10px]"></i>
                                    <span class="text-blue-700">{{ $transfer->toBranch?->name ?? '—' }}</span>
                                </div>
                                @if($transfer->note)
                                    <p class="text-[11px] text-slate-500 mt-1 max-w-xs">{{ $transfer->note }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <p class="font-bold text-slate-900">{{ $transfer->customer_name ?? $transfer->user?->name ?? 'Nội bộ' }}</p>
                                <p class="font-mono text-slate-600">{{ $transfer->customer_phone ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <p class="font-extrabold text-emerald-700 tabular-nums">{{ number_format((float) $transfer->deposit_amount, 0, ',', '.') }} đ</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    Dự kiến: {{ $transfer->eta_date?->format('d/m/Y') ?? '—' }}
                                </p>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="space-y-2">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full border text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $transfer->statusLabel() }}
                                    </span>
                                    <form method="POST" action="{{ route('admin.branch-transfers.status.update', $transfer) }}"
                                          class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <div class="w-44 shrink-0">
                                            <select name="status" class="!min-h-[34px] !h-[34px] !py-1 !px-2.5 !rounded-lg !text-xs w-full border-slate-200 bg-white">
                                                @foreach($statuses as $stKey => $stLabel)
                                                    <option value="{{ $stKey }}" @selected($transfer->status === $stKey)>{{ $stLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <button type="submit"
                                                class="h-[34px] px-3 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold cursor-pointer">
                                            Cập nhật
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <p class="text-sm font-bold text-slate-700">Chưa có phiếu điều chuyển liên chi nhánh nào</p>
                                <p class="text-xs text-slate-500 mt-1">Khi khách đặt cọc chuyển máy từ chi nhánh khác trên trang /like-new, phiếu sẽ xuất hiện tại đây.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transfers->hasPages())
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/60">
                {{ $transfers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
