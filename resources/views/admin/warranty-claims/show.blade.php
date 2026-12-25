@extends('layouts.admin')

@section('title', 'Duyệt phiếu bảo hành '.$claim->ticket_code)
@section('page-heading', 'Duyệt phiếu yêu cầu bảo hành')

@section('admin-content')
    @php
        $badgeClass = match ($claim->warranty_approval_status) {
            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-amber-50 text-amber-700 border-amber-200',
        };
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="eyebrow">MÃ PHIẾU BẢO HÀNH</p>
            <h1 class="text-2xl font-black text-slate-900">{{ $claim->ticket_code }}</h1>
        </div>
        <div class="flex items-center gap-3">
            <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $badgeClass }}">
                {{ $claim->warranty_approval_label }}
            </span>
            <a class="text-link" href="{{ route('admin.warranty-claims.index') }}">&larr; Danh sách phiếu</a>
        </div>
    </div>

    @if (session('success'))
        <p class="flash-message mb-4" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <div class="form-errors mb-4" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="card mb-5 p-5">
        <h2 class="text-lg font-bold text-slate-900">Thông tin phiếu yêu cầu</h2>
        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-slate-500">Khách hàng</dt><dd class="font-semibold">{{ $claim->user?->name ?? 'Tài khoản đã xóa' }} · {{ $claim->customer_phone }}</dd></div>
            <div>
                <dt class="text-slate-500">Thiết bị</dt>
                <dd class="font-semibold">
                    {{ $claim->device_name }}
                    @if (! empty($unitIndex) && $unitIndex['total'] > 1)
                        <span class="ml-1 inline-flex rounded-full bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-xs font-bold text-indigo-700">
                            Máy #{{ $unitIndex['position'] }}/{{ $unitIndex['total'] }}
                        </span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-slate-500">Đơn hàng</dt>
                <dd class="font-semibold">
                    @if ($claim->device?->order)
                        <a class="text-blue-700 hover:underline" href="{{ route('admin.orders.show', $claim->device->order->order_code) }}">
                            {{ $claim->device->order->order_code }}
                        </a>
                        @if (! empty($siblingSummary) && $siblingSummary['total'] > 1)
                            <span class="ml-1 text-xs font-normal text-slate-500">
                                ({{ $siblingSummary['active'] }}/{{ $siblingSummary['total'] }} máy còn hoạt động · {{ $siblingSummary['open_claims'] }} máy đang có phiếu BH · {{ $siblingSummary['returned'] }} đã trả)
                            </span>
                        @endif
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div><dt class="text-slate-500">Mã bảo hành</dt><dd class="font-mono font-semibold">{{ $claim->device?->warranty_code ?? '—' }}</dd></div>
            <div>
                <dt class="text-slate-500">IMEI / Serial trên hệ thống</dt>
                <dd class="font-mono font-semibold">
                    @if ($claim->device?->imei || $claim->device?->serial_number)
                        {{ collect([$claim->device?->imei ? 'IMEI: '.$claim->device->imei : null, $claim->device?->serial_number ? 'SN: '.$claim->device->serial_number : null])->filter()->implode(' · ') }}
                    @else
                        <span class="font-sans text-amber-700">Chưa gán IMEI/Serial</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-slate-500">IMEI / Serial khách báo</dt>
                <dd class="font-mono font-semibold">
                    {{ collect([$claim->imei ? 'IMEI: '.$claim->imei : null, $claim->serial_number ? 'SN: '.$claim->serial_number : null])->filter()->implode(' · ') ?: '—' }}
                </dd>
            </div>
            <div><dt class="text-slate-500">Hạn bảo hành</dt><dd class="font-semibold">{{ $claim->device?->warranty_expires_at?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Nhóm lỗi khách chọn</dt><dd class="font-semibold">{{ $claim->issue_category_label }}</dd></div>
            <div><dt class="text-slate-500">Hình thức tiếp nhận</dt><dd class="font-semibold">{{ $claim->service_method_label }}</dd></div>
            <div><dt class="text-slate-500">Chi nhánh</dt><dd class="font-semibold">{{ $claim->branch?->name ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Gửi lúc</dt><dd class="font-semibold">{{ $claim->created_at->format('d/m/Y H:i') }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-slate-500">Mô tả chi tiết</dt><dd class="whitespace-pre-line font-semibold">{{ $claim->description }}</dd></div>
        </dl>
    </section>

    @if ($claim->warranty_approval_status === 'pending')
        <section class="card mb-5 p-5 border-blue-200" x-data="{ showReject: {{ $errors->has('rejection_reason') ? 'true' : 'false' }}, reason: @js(old('rejection_reason', '')) }">
            <h2 class="text-lg font-bold text-slate-900">Xét duyệt bảo hành</h2>
            <p class="text-sm text-slate-600 mt-1">Chọn <strong>Có</strong> để chấp nhận bảo hành hoặc <strong>Không</strong> để từ chối. Hệ thống sẽ gửi thông báo ngay đến khách hàng.</p>

            <div class="mt-4 flex flex-col gap-3">
                <form action="{{ route('admin.warranty-claims.approve', $claim) }}" method="POST" class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 space-y-3">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="approve_imei" class="block text-xs font-semibold text-slate-700 mb-1">Xác nhận / Gán IMEI cho máy này (tùy chọn)</label>
                            <input
                                id="approve_imei"
                                name="imei"
                                type="text"
                                value="{{ old('imei', $claim->device?->imei ?: $claim->imei) }}"
                                placeholder="Nhập IMEI để định danh cố định máy trong đơn"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-mono"
                            >
                        </div>
                        <div>
                            <label for="approve_serial" class="block text-xs font-semibold text-slate-700 mb-1">Xác nhận / Gán Serial (tùy chọn)</label>
                            <input
                                id="approve_serial"
                                name="serial_number"
                                type="text"
                                value="{{ old('serial_number', $claim->device?->serial_number ?: $claim->serial_number) }}"
                                placeholder="Nhập Serial nếu có"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-mono"
                            >
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 cursor-pointer">
                            Có — Duyệt bảo hành
                        </button>
                        <button type="button" @click="showReject = !showReject" class="rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-rose-700 cursor-pointer">
                            Không — Từ chối bảo hành
                        </button>
                    </div>
                </form>
            </div>

            <form x-show="showReject" x-cloak action="{{ route('admin.warranty-claims.reject', $claim) }}" method="POST" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 space-y-3">
                @csrf
                <p class="text-sm font-bold text-rose-900">Chọn nhanh hoặc nhập lý do từ chối:</p>
                <div class="flex flex-wrap gap-2">
                    @foreach (['Thiết bị đã hết hạn bảo hành', 'Lỗi vật lý do rơi vỡ / vào nước', 'Không thuộc phạm vi bảo hành của hãng'] as $preset)
                        <button type="button" @click="reason = @js($preset)" class="rounded-lg border border-rose-300 bg-white px-3 py-1 text-xs font-medium text-rose-800 hover:bg-rose-100 cursor-pointer">
                            {{ $preset }}
                        </button>
                    @endforeach
                </div>
                <textarea
                    name="rejection_reason"
                    x-model="reason"
                    rows="3"
                    required
                    placeholder="Nhập lý do từ chối gửi tới khách hàng..."
                    class="w-full rounded-lg border border-rose-300 bg-white px-3 py-2 text-sm"
                ></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showReject = false" class="button button-secondary text-xs">Hủy</button>
                    <button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700 cursor-pointer">
                        Xác nhận từ chối &amp; Gửi thông báo
                    </button>
                </div>
            </form>
        </section>
    @else
        <section class="card mb-5 p-5">
            <h2 class="text-base font-bold text-slate-900">Kết quả xét duyệt</h2>
            <p class="mt-2 text-sm text-slate-700">
                Trạng thái: <strong>{{ $claim->warranty_approval_label }}</strong>
                @if ($claim->reviewer)
                    · Người duyệt: <strong>{{ $claim->reviewer->name }}</strong>
                @endif
                @if ($claim->reviewed_at)
                    · Lúc: {{ $claim->reviewed_at->format('d/m/Y H:i') }}
                @endif
            </p>
            @if ($claim->rejection_reason)
                <p class="mt-1 text-sm text-rose-700">Lý do từ chối: <strong>{{ $claim->rejection_reason }}</strong></p>
            @endif
        </section>
    @endif

    <section class="card p-5">
        <h2 class="text-base font-bold text-slate-900">Lịch sử phiếu</h2>
        <div class="mt-3 space-y-2.5">
            @foreach ($claim->histories as $history)
                <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold">{{ \App\Models\ServiceRequest::STATUSES[$history->to_status] ?? $history->to_status }}</span>
                        <span class="text-xs text-slate-500">{{ $history->created_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    @if ($history->customer_note)
                        <p class="mt-1 text-slate-700">{{ $history->customer_note }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endsection
