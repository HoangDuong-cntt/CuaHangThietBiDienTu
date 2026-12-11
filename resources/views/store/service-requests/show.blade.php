@extends('layouts.client')

@section('title', 'Chi tiết phiếu '.$serviceRequest->ticket_code.' - D&D.')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
    <a href="{{ route('service-requests.index') }}" class="text-sm font-semibold text-blue-700">← Phiếu dịch vụ của tôi</a>

    @if (session('success'))
        <p class="flash-message mt-4" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <section class="card mt-5 p-5 sm:p-7">
        <div class="flex flex-col gap-3 border-b border-slate-200 pb-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="eyebrow">MÃ PHIẾU</p>
                <h1 class="text-2xl font-black text-slate-900">{{ $serviceRequest->ticket_code }}</h1>
                <p class="mt-1 text-sm text-slate-500">Tạo lúc {{ $serviceRequest->created_at->format('d/m/Y H:i') }}</p>
            </div>
            <span class="w-fit rounded-full bg-blue-50 px-3 py-1.5 text-sm font-bold text-blue-700">{{ $serviceRequest->status_label }}</span>
        </div>

        <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="text-slate-500">Thiết bị</dt><dd class="font-semibold">{{ $serviceRequest->device_name }}</dd></div>
            <div><dt class="text-slate-500">Loại dịch vụ</dt><dd class="font-semibold">{{ $serviceRequest->service_type_label }}</dd></div>
            <div><dt class="text-slate-500">Hình thức</dt><dd class="font-semibold">{{ $serviceRequest->service_method_label }}</dd></div>
            <div><dt class="text-slate-500">Chi nhánh</dt><dd class="font-semibold">{{ $serviceRequest->branch?->name ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Lịch hẹn</dt><dd class="font-semibold">{{ $serviceRequest->appointmentSlot?->starts_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Kỹ thuật viên</dt><dd class="font-semibold">{{ $serviceRequest->assignedTechnician?->name ?? 'Chưa phân công' }}</dd></div>
            @if ($serviceRequest->serial_number || $serviceRequest->imei)
                <div><dt class="text-slate-500">Serial / IMEI</dt><dd class="font-semibold">{{ $serviceRequest->serial_number ?: $serviceRequest->imei }}</dd></div>
            @endif
            @if ($serviceRequest->service_address)
                <div class="sm:col-span-2"><dt class="text-slate-500">Địa chỉ phục vụ</dt><dd class="font-semibold">{{ $serviceRequest->service_address }}{{ $serviceRequest->service_province ? ', '.$serviceRequest->service_province : '' }}</dd></div>
            @endif
            <div class="sm:col-span-2"><dt class="text-slate-500">Mô tả</dt><dd class="whitespace-pre-line font-semibold">{{ $serviceRequest->description }}</dd></div>
            @if ($serviceRequest->customer_response_note)
                <div class="sm:col-span-2"><dt class="text-slate-500">Phản hồi báo giá của bạn</dt><dd class="whitespace-pre-line font-semibold">{{ $serviceRequest->customer_response_note }}</dd></div>
            @endif
            @if ($serviceRequest->parts_replaced)
                <div class="sm:col-span-2"><dt class="text-slate-500">Linh kiện đã thay</dt><dd class="whitespace-pre-line font-semibold">{{ $serviceRequest->parts_replaced }}</dd></div>
            @endif
        </dl>
    </section>

    @if ($serviceRequest->status === 'awaiting_customer_approval')
        <section class="card mt-5 border-amber-200 p-5 sm:p-7">
            <h2 class="text-lg font-bold text-slate-900">Báo giá cần xác nhận</h2>
            <p class="mt-3 text-sm text-slate-600">Tiền công: <strong class="text-slate-900">{{ number_format((float) $serviceRequest->labor_amount, 0, ',', '.') }} ₫</strong></p>
            <p class="mt-1 text-sm text-slate-600">Linh kiện: <strong class="text-slate-900">{{ number_format((float) $serviceRequest->parts_amount, 0, ',', '.') }} ₫</strong></p>
            <p class="mt-1 text-sm font-bold text-slate-900">Tổng báo giá: {{ number_format((float) $serviceRequest->labor_amount + (float) $serviceRequest->parts_amount, 0, ',', '.') }} ₫</p>
            @if ($serviceRequest->parts_description)
                <p class="mt-2 text-sm text-slate-600">Linh kiện dự kiến: {{ $serviceRequest->parts_description }}</p>
            @endif
            @if ($serviceRequest->quote_note)
                <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $serviceRequest->quote_note }}</p>
            @endif
            <form action="{{ route('service-requests.quote-response', $serviceRequest->ticket_code) }}" method="POST" class="mt-5 space-y-3">
                @csrf
                <label class="block text-sm font-semibold text-slate-700" for="note">Ghi chú phản hồi (không bắt buộc)
                    <textarea id="note" name="note" rows="2" maxlength="1000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </label>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <button class="button button-primary" name="decision" value="approve" type="submit">Đồng ý báo giá</button>
                    <button class="button button-secondary" name="decision" value="reject" type="submit" onclick="return confirm('Từ chối báo giá sẽ hủy phiếu. Bạn có muốn tiếp tục?')">Từ chối và hủy phiếu</button>
                </div>
            </form>
        </section>
    @endif

    @if ($serviceRequest->attachments->isNotEmpty())
        <section class="card mt-5 p-5">
            <h2 class="font-bold text-slate-900">Ảnh đính kèm</h2>
            <ul class="mt-3 space-y-2">
                @foreach ($serviceRequest->attachments as $attachment)
                    <li><a class="text-sm font-semibold text-blue-700 hover:underline" href="{{ route('service-request-attachments.show', $attachment) }}">{{ $attachment->original_name }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="card mt-5 p-5 sm:p-7">
        <h2 class="text-lg font-bold text-slate-900">Lịch sử tiến độ</h2>
        <ol class="mt-4 space-y-4 border-l-2 border-blue-100 pl-4">
            @foreach ($serviceRequest->histories as $history)
                @continue($history->from_status === $history->to_status)
                <li class="relative">
                    <span class="absolute -left-[1.4rem] top-1 h-3 w-3 rounded-full bg-blue-600"></span>
                    <p class="font-semibold text-slate-900">{{ \App\Models\ServiceRequest::STATUSES[$history->to_status] ?? $history->to_status }}</p>
                    <p class="text-xs text-slate-500">{{ $history->created_at->format('d/m/Y H:i') }}</p>
                    @if ($history->customer_note)
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $history->customer_note }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
</div>
@endsection
