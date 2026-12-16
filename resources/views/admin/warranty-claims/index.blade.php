@extends('layouts.admin')

@section('title', 'Phiếu yêu cầu bảo hành')
@section('page-heading', 'Phiếu yêu cầu bảo hành')

@section('admin-content')
    @if (session('success'))
        <p class="flash-message mb-4" role="status">{{ session('success') }}</p>
    @endif

    <form method="GET" action="{{ route('admin.warranty-claims.index') }}" class="card mb-5 p-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[220px] flex-1">
            <label for="search" class="block text-xs font-semibold text-slate-600 mb-1">Tìm kiếm</label>
            <input
                id="search"
                name="search"
                type="text"
                value="{{ request('search') }}"
                placeholder="Mã phiếu, SĐT, tên thiết bị..."
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
        </div>
        <div class="min-w-[200px]">
            <label for="approval_status" class="block text-xs font-semibold text-slate-600 mb-1">Trạng thái duyệt</label>
            <select id="approval_status" name="approval_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Tất cả</option>
                @foreach ($approvalStatuses as $key => $label)
                    <option value="{{ $key }}" @selected(request('approval_status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="button button-primary" type="submit">Lọc</button>
    </form>

    <section class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Mã phiếu</th>
                        <th class="px-4 py-3">Khách hàng</th>
                        <th class="px-4 py-3">Thiết bị</th>
                        <th class="px-4 py-3">Nhóm lỗi</th>
                        <th class="px-4 py-3">Hình thức</th>
                        <th class="px-4 py-3">Trạng thái duyệt</th>
                        <th class="px-4 py-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($claims as $claim)
                        @php
                            $badgeClass = match ($claim->warranty_approval_status) {
                                'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono font-bold text-slate-900">{{ $claim->ticket_code }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900">{{ $claim->user?->name ?? 'Khách hàng' }}</p>
                                <p class="text-xs text-slate-500">{{ $claim->customer_phone }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900">{{ $claim->device_name }}</p>
                                <p class="text-xs text-slate-500">Mã BH: {{ $claim->device?->warranty_code ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $claim->issue_category_label }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $claim->service_method_label }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                    {{ $claim->warranty_approval_label }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a class="button button-secondary text-xs" href="{{ route('admin.warranty-claims.show', $claim) }}">
                                    Xem &amp; Duyệt
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">Chưa có phiếu yêu cầu bảo hành nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-4">{{ $claims->links() }}</div>
@endsection
