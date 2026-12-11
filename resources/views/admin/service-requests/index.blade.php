@extends('layouts.admin')

@section('title', 'Phiếu bảo trì & sửa chữa')
@section('page-heading', 'Phiếu bảo trì & sửa chữa')

@section('admin-navigation')
    <a href="{{ route('admin.orders.index') }}">Đơn hàng</a>
    <a href="{{ route('admin.service-requests.index') }}">Phiếu dịch vụ</a>
    <a href="{{ route('admin.service-slots.index') }}">Khung giờ</a>
@endsection

@section('admin-content')
    @if (session('success'))
        <p class="flash-message mb-4" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <div class="form-errors mb-4" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="page-heading">
        <div>
            <p class="eyebrow">CHĂM SÓC SAU BÁN</p>
            <h1>Phiếu dịch vụ</h1>
        </div>
        <a href="{{ route('admin.service-slots.index') }}" class="button button-secondary">Quản lý khung giờ</a>
    </div>

    <form action="{{ route('admin.service-requests.index') }}" method="GET" class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
        <label class="text-sm font-semibold text-slate-700">Mã phiếu / số điện thoại
            <input name="search" value="{{ request('search') }}" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="text-sm font-semibold text-slate-700">Trạng thái
            <select name="status" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Tất cả trạng thái</option>
                @foreach ($statuses as $status => $label)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-semibold text-slate-700">Chi nhánh
            <select name="branch_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Tất cả chi nhánh</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((int) request('branch_id') === $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex items-end gap-2">
            <button type="submit" class="button button-primary">Lọc phiếu</button>
            <a href="{{ route('admin.service-requests.index') }}" class="button button-secondary">Xóa lọc</a>
        </div>
    </form>

    <div class="space-y-3">
        @forelse ($serviceRequests as $serviceRequest)
            <article class="card p-4 sm:p-5">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="min-w-0">
                        <a class="font-bold text-blue-700 hover:underline" href="{{ route('admin.service-requests.show', $serviceRequest) }}">{{ $serviceRequest->ticket_code }}</a>
                        <p class="mt-1 text-sm font-semibold text-slate-800">{{ $serviceRequest->device_name }} · {{ $serviceRequest->service_type_label }}</p>
                        <p class="text-sm text-slate-600">{{ $serviceRequest->user?->name ?? 'Tài khoản đã xóa' }} · {{ $serviceRequest->customer_phone }}</p>
                        <p class="text-xs text-slate-500">{{ $serviceRequest->branch?->name ?? '—' }} · {{ $serviceRequest->appointmentSlot?->starts_at?->format('d/m/Y H:i') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700">{{ $serviceRequest->status_label }}</span>
                        <span class="text-xs text-slate-500">{{ $serviceRequest->assignedTechnician?->name ?? 'Chưa phân công' }}</span>
                        <a class="text-sm font-semibold text-blue-700" href="{{ route('admin.service-requests.show', $serviceRequest) }}">Quản lý</a>
                    </div>
                </div>
            </article>
        @empty
            <section class="card p-6 text-center text-sm text-slate-600">Chưa có phiếu dịch vụ phù hợp.</section>
        @endforelse
    </div>

    <div class="mt-5">{{ $serviceRequests->links() }}</div>
@endsection
