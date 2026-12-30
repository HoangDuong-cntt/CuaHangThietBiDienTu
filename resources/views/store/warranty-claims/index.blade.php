@extends('layouts.client')

@section('title', 'Phiếu bảo hành của tôi - D&D.')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8 space-y-6">
    <div class="page-heading">
        <div>
            <p class="eyebrow">BẢO HÀNH</p>
            <h1>Phiếu yêu cầu bảo hành</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a class="button button-secondary" href="{{ route('devices.index') }}">Thiết bị của tôi</a>
            <a class="button button-primary" href="{{ route('warranty-claims.create') }}">+ Gửi phiếu bảo hành</a>
        </div>
    </div>

    @if (session('success'))
        <p class="flash-message" role="status">{{ session('success') }}</p>
    @endif

    @if ($claims->isEmpty())
        <section class="card empty-state">
            <h2>Chưa có phiếu yêu cầu bảo hành</h2>
            <p>Bạn có thể chọn thiết bị còn hạn bảo hành để gửi yêu cầu xét duyệt tới cửa hàng.</p>
            <a class="button button-primary" href="{{ route('warranty-claims.create') }}">Tạo phiếu bảo hành</a>
        </section>
    @else
        <div class="grid gap-4">
            @foreach ($claims as $claim)
                @php
                    $badgeClass = match ($claim->warranty_approval_status) {
                        'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                        default => 'bg-amber-50 text-amber-700 border-amber-200',
                    };
                    $progressClass = match ($claim->status) {
                        'completed' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                        'in_warranty' => 'bg-blue-50 text-blue-700 border-blue-200',
                        'accepted' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                    };
                @endphp
                <article class="card p-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-sm font-bold text-slate-900">{{ $claim->ticket_code }}</span>
                            <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                {{ $claim->warranty_approval_label }}
                            </span>
                            @if ($claim->warranty_approval_status === 'approved')
                                <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $progressClass }}">
                                    {{ $claim->warrantyStatusLabel() }}
                                </span>
                            @endif
                        </div>
                        <h2 class="font-bold text-slate-900">{{ $claim->device_name }}</h2>
                        <p class="text-sm text-slate-600">
                            Nhóm lỗi: <strong>{{ $claim->issue_category_label }}</strong>
                            · Hình thức: <strong>{{ $claim->service_method_label }}</strong>
                        </p>
                        @if ($claim->warranty_approval_status === 'rejected' && $claim->rejection_reason)
                            <p class="text-sm text-rose-700">Lý do từ chối: {{ $claim->rejection_reason }}</p>
                        @endif
                        <p class="text-xs text-slate-500">Gửi lúc {{ $claim->created_at->format('d/m/Y H:i') }}</p>
                    </div>
                    <a class="button button-secondary shrink-0" href="{{ route('warranty-claims.show', $claim->ticket_code) }}">
                        Xem chi tiết
                    </a>
                </article>
            @endforeach
        </div>

        <div>{{ $claims->links() }}</div>
    @endif
</div>
@endsection
