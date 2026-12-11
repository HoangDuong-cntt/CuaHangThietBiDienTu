@extends('layouts.admin')

@section('title', 'Quản lý Phiếu Thu cũ đổi mới')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Phiếu Yêu Cầu Thu Cũ Đổi Mới</h1>
            <p class="text-xs text-slate-500 mt-1">Tiếp nhận lịch hẹn, thẩm định máy thực tế, chốt giá và cấp mã Voucher hoặc khấu trừ tại cửa hàng.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.trade-in.devices.index') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold">
                <i class="fa-solid fa-tags text-blue-600"></i>
                <span>Quản lý Bảng giá thu cũ</span>
            </a>
            <a href="{{ route('trade-in.index') }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                <i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i>
                <span>Trang định giá khách</span>
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white border border-slate-200 p-4">
            <p class="text-[11px] font-bold uppercase text-slate-400">Tổng phiếu</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-4">
            <p class="text-[11px] font-bold uppercase text-amber-500">Chờ xác nhận</p>
            <p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $stats['pending'] }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-4">
            <p class="text-[11px] font-bold uppercase text-blue-500">Đã hẹn thẩm định</p>
            <p class="text-2xl font-extrabold text-blue-600 mt-1">{{ $stats['scheduled'] }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-4">
            <p class="text-[11px] font-bold uppercase text-emerald-500">Đã hoàn tất</p>
            <p class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $stats['completed'] }}</p>
        </div>
    </div>

    <!-- Filter & Table -->
    <div class="rounded-2xl bg-white border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100">
            <form method="GET" action="{{ route('admin.trade-in.requests.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Tìm mã phiếu, tên khách, SĐT..."
                       class="h-9 px-3 rounded-lg border border-slate-200 text-xs w-64">
                <select name="status" class="h-9 px-3 rounded-lg border border-slate-200 text-xs bg-white">
                    <option value="">Tất cả trạng thái</option>
                    @foreach($statusLabels as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="branch_id" class="h-9 px-3 rounded-lg border border-slate-200 text-xs bg-white">
                    <option value="">Tất cả chi nhánh</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" @selected((string) $branchId === (string) $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-9 px-4 rounded-lg bg-slate-900 text-white text-xs font-bold cursor-pointer">Lọc</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Mã phiếu</th>
                        <th class="py-3 px-4">Khách hàng</th>
                        <th class="py-3 px-4">Thiết bị cũ → Máy mới</th>
                        <th class="py-3 px-4 text-right">Ước tính / Chốt</th>
                        <th class="py-3 px-4">Chi nhánh / Hẹn</th>
                        <th class="py-3 px-4 text-center">Trạng thái</th>
                        <th class="py-3 px-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($requests as $req)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4">
                                <p class="font-mono font-extrabold text-slate-900">{{ $req->request_code }}</p>
                                <p class="text-[11px] text-slate-400">{{ $req->created_at->format('d/m/Y H:i') }}</p>
                            </td>
                            <td class="py-3 px-4">
                                <p class="font-bold text-slate-900">{{ $req->customer_name }}</p>
                                <p class="text-[11px] font-mono text-slate-500">{{ $req->customer_phone }}</p>
                            </td>
                            <td class="py-3 px-4">
                                <p class="font-bold text-slate-900">{{ $req->deviceDisplayName() }}</p>
                                @if($req->targetProduct)
                                    <p class="text-[11px] text-blue-700 font-semibold">→ {{ $req->targetProduct->name }}</p>
                                @else
                                    <p class="text-[11px] text-slate-400">Chỉ bán lại máy cũ</p>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <p class="text-slate-600">{{ number_format((float) $req->estimated_total, 0, ',', '.') }} đ</p>
                                @if($req->final_total !== null)
                                    <p class="font-extrabold text-emerald-700">Chốt: {{ number_format((float) $req->final_total, 0, ',', '.') }} đ</p>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-600">
                                <p>{{ $req->branch?->name ?? 'Chưa chọn' }}</p>
                                @if($req->appointment_date)
                                    <p class="text-[11px] text-slate-400">{{ $req->appointment_date->format('d/m/Y') }} {{ $req->appointment_slot }}</p>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                                    {{ $req->statusLabel() }}
                                </span>
                                @if($req->issuedCoupon)
                                    <p class="mt-1 font-mono text-[10px] font-bold text-emerald-700">{{ $req->issuedCoupon->code }}</p>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('admin.trade-in.requests.show', $req) }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold">
                                    Thẩm định
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400">Chưa có phiếu yêu cầu thu cũ nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($requests->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $requests->links() }}</div>
        @endif
    </div>
</div>
@endsection
