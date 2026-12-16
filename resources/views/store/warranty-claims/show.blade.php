@extends('layouts.client')

@section('title', 'Chi tiết phiếu bảo hành '.$claim->ticket_code.' - D&D.')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8 space-y-6">
    @php
        $badgeClass = match ($claim->warranty_approval_status) {
            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-amber-50 text-amber-700 border-amber-200',
        };
    @endphp

    <div class="page-heading">
        <div>
            <p class="eyebrow">PHIẾU BẢO HÀNH</p>
            <h1>{{ $claim->ticket_code }}</h1>
        </div>
        <div class="flex items-center gap-3">
            <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $badgeClass }}">
                {{ $claim->warranty_approval_label }}
            </span>
            <a class="text-link" href="{{ route('warranty-claims.index') }}">&larr; Danh sách phiếu</a>
        </div>
    </div>

    @if (session('success'))
        <p class="flash-message" role="status">{{ session('success') }}</p>
    @endif

    @if ($claim->warranty_approval_status === 'approved')
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
            <p class="font-bold">Yêu cầu bảo hành đã được chấp nhận</p>
            <p class="mt-1">
                Vui lòng mang thiết bị kèm mã bảo hành <strong>{{ $claim->device?->warranty_code }}</strong>
                @if ($claim->branch)
                    tới chi nhánh <strong>{{ $claim->branch->name }}</strong>
                @endif
                hoặc chờ nhân viên liên hệ qua số <strong>{{ $claim->customer_phone }}</strong>.
            </p>
        </section>
    @elseif ($claim->warranty_approval_status === 'rejected')
        <section class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
            <p class="font-bold">Yêu cầu bảo hành bị từ chối</p>
            <p class="mt-1">Lý do: <strong>{{ $claim->rejection_reason }}</strong></p>
        </section>
    @else
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-bold">Đang chờ quản trị viên xét duyệt</p>
            <p class="mt-1">Hệ thống sẽ gửi thông báo ngay khi yêu cầu bảo hành của bạn được xử lý.</p>
        </section>
    @endif

    <section class="card p-6">
        <h2 class="text-base font-bold text-slate-900">Thông tin phiếu bảo hành</h2>
        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-slate-500">Thiết bị</dt>
                <dd class="font-semibold text-slate-900">{{ $claim->device_name }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Mã bảo hành</dt>
                <dd class="font-semibold text-slate-900">{{ $claim->device?->warranty_code ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Nhóm lỗi</dt>
                <dd class="font-semibold text-slate-900">{{ $claim->issue_category_label }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Hình thức tiếp nhận</dt>
                <dd class="font-semibold text-slate-900">{{ $claim->service_method_label }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Chi nhánh</dt>
                <dd class="font-semibold text-slate-900">{{ $claim->branch?->name ?? 'Gửi chuyển phát / Chưa chọn' }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Số điện thoại</dt>
                <dd class="font-semibold text-slate-900">{{ $claim->customer_phone }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-slate-500">Mô tả chi tiết</dt>
                <dd class="whitespace-pre-line font-semibold text-slate-900">{{ $claim->description }}</dd>
            </div>
        </dl>
    </section>

    <section class="card p-6">
        <h2 class="text-base font-bold text-slate-900">Lịch sử xử lý</h2>
        <div class="mt-4 space-y-3">
            @foreach ($claim->histories as $history)
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-slate-900">{{ \App\Models\ServiceRequest::STATUSES[$history->to_status] ?? $history->to_status }}</span>
                        <span class="text-xs text-slate-500">{{ $history->created_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    @if ($history->customer_note)
                        <p class="mt-1 text-slate-700">{{ $history->customer_note }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
