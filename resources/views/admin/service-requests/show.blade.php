@extends('layouts.admin')

@section('title', 'Quản lý phiếu '.$serviceRequest->ticket_code)
@section('page-heading', 'Quản lý phiếu dịch vụ')

@section('admin-navigation')
    <a href="{{ route('admin.service-requests.index') }}">Phiếu dịch vụ</a>
    <a href="{{ route('admin.service-slots.index') }}">Khung giờ</a>
@endsection

@section('admin-content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="eyebrow">MÃ PHIẾU</p>
            <h1 class="text-2xl font-black text-slate-900">{{ $serviceRequest->ticket_code }}</h1>
        </div>
        <span class="rounded-full bg-blue-50 px-3 py-1.5 text-sm font-bold text-blue-700">{{ $serviceRequest->status_label }}</span>
    </div>

    @if (session('success'))
        <p class="flash-message mb-4" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <div class="form-errors mb-4" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <section class="card mb-5 p-5">
        <h2 class="text-lg font-bold text-slate-900">Thông tin yêu cầu</h2>
        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-slate-500">Khách hàng</dt><dd class="font-semibold">{{ $serviceRequest->user?->name ?? 'Tài khoản đã xóa' }} · {{ $serviceRequest->customer_phone }}</dd></div>
            <div><dt class="text-slate-500">Thiết bị</dt><dd class="font-semibold">{{ $serviceRequest->device_name }}</dd></div>
            <div><dt class="text-slate-500">Serial / IMEI</dt><dd class="font-semibold">{{ $serviceRequest->serial_number ?: $serviceRequest->imei ?: '—' }}</dd></div>
            <div><dt class="text-slate-500">Loại dịch vụ</dt><dd class="font-semibold">{{ $serviceRequest->service_type_label }}</dd></div>
            <div><dt class="text-slate-500">Hình thức</dt><dd class="font-semibold">{{ $serviceRequest->service_method_label }}</dd></div>
            <div><dt class="text-slate-500">Chi nhánh</dt><dd class="font-semibold">{{ $serviceRequest->branch?->name ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Lịch hẹn</dt><dd class="font-semibold">{{ $serviceRequest->appointmentSlot?->starts_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Được tạo lúc</dt><dd class="font-semibold">{{ $serviceRequest->created_at->format('d/m/Y H:i') }}</dd></div>
            @if ($serviceRequest->service_address)
                <div class="sm:col-span-2"><dt class="text-slate-500">Địa chỉ phục vụ</dt><dd class="font-semibold">{{ $serviceRequest->service_address }}{{ $serviceRequest->service_province ? ', '.$serviceRequest->service_province : '' }}</dd></div>
            @endif
            <div class="sm:col-span-2"><dt class="text-slate-500">Mô tả lỗi / yêu cầu</dt><dd class="whitespace-pre-line font-semibold">{{ $serviceRequest->description }}</dd></div>
        </dl>
    </section>

    <div class="mb-5 grid gap-5 lg:grid-cols-2">
        <section class="card p-5">
            <h2 class="font-bold text-slate-900">Phân công kỹ thuật viên</h2>
            <form action="{{ route('admin.service-requests.assignment', $serviceRequest) }}" method="POST" class="mt-3 flex flex-col gap-3 sm:flex-row">
                @csrf
                @method('PATCH')
                <select name="assigned_technician_id" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Chưa phân công</option>
                    @foreach ($technicians as $technician)
                        <option value="{{ $technician->id }}" @selected($serviceRequest->assigned_technician_id === $technician->id)>{{ $technician->name }}</option>
                    @endforeach
                </select>
                <button class="button button-secondary" type="submit">Lưu phân công</button>
            </form>
        </section>

        @if ($serviceRequest->status === 'inspecting')
            <section class="card border-amber-200 p-5">
                <h2 class="font-bold text-slate-900">Gửi báo giá ngoài bảo hành</h2>
                <form action="{{ route('admin.service-requests.quote', $serviceRequest) }}" method="POST" class="mt-3 space-y-3">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="text-sm font-semibold text-slate-700">Tiền công (VNĐ)
                            <input name="labor_amount" type="text" inputmode="numeric" data-vnd-input value="{{ \App\Support\MoneyFormat::input(old('labor_amount', 0)) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </label>
                        <label class="text-sm font-semibold text-slate-700">Tiền linh kiện (VNĐ)
                            <input name="parts_amount" type="text" inputmode="numeric" data-vnd-input value="{{ \App\Support\MoneyFormat::input(old('parts_amount', 0)) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </label>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="parts_required" value="1" @checked(old('parts_required')) class="rounded border-slate-300">
                        Cần chờ linh kiện sau khi khách duyệt
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">Linh kiện dự kiến
                        <textarea name="parts_description" rows="2" maxlength="2000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('parts_description') }}</textarea>
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">Ghi chú báo giá gửi khách
                        <textarea name="quote_note" rows="2" maxlength="2000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('quote_note') }}</textarea>
                    </label>
                    <button class="button button-primary" type="submit">Gửi báo giá chờ xác nhận</button>
                </form>
            </section>
        @endif
    </div>

    @if ($serviceRequest->quote_sent_at)
        <section class="card mb-5 p-5">
            <h2 class="font-bold text-slate-900">Báo giá</h2>
            <p class="mt-2 text-sm text-slate-700">Tiền công: {{ number_format((float) $serviceRequest->labor_amount, 0, ',', '.') }} ₫ · Linh kiện: {{ number_format((float) $serviceRequest->parts_amount, 0, ',', '.') }} ₫</p>
            <p class="text-sm font-bold text-slate-900">Tổng: {{ number_format((float) $serviceRequest->labor_amount + (float) $serviceRequest->parts_amount, 0, ',', '.') }} ₫</p>
            @if ($serviceRequest->customer_approved_at)
                <p class="mt-1 text-sm text-emerald-700">Khách đã đồng ý lúc {{ $serviceRequest->customer_approved_at->format('d/m/Y H:i') }}.</p>
            @elseif ($serviceRequest->customer_rejected_at)
                <p class="mt-1 text-sm text-rose-700">Khách đã từ chối lúc {{ $serviceRequest->customer_rejected_at->format('d/m/Y H:i') }}.</p>
            @else
                <p class="mt-1 text-sm text-amber-700">Đang chờ khách xác nhận.</p>
            @endif
        </section>
    @endif

    @if ($nextStatuses !== [])
        <section class="card mb-5 p-5">
            <h2 class="font-bold text-slate-900">Cập nhật trạng thái</h2>
            <form action="{{ route('admin.service-requests.status.update', $serviceRequest) }}" method="POST" class="mt-3 space-y-3">
                @csrf
                @method('PATCH')
                <label class="block text-sm font-semibold text-slate-700">Trạng thái tiếp theo
                    <select name="status" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="">Chọn trạng thái</option>
                        @foreach ($nextStatuses as $status => $label)
                            <option value="{{ $status }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-semibold text-slate-700">Ghi chú nội bộ / lý do hủy
                    <textarea name="internal_note" rows="2" maxlength="2000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </label>
                <label class="block text-sm font-semibold text-slate-700">Ghi chú hiển thị với khách (nếu cần)
                    <textarea name="customer_note" rows="2" maxlength="1000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </label>
                <label class="block text-sm font-semibold text-slate-700">Linh kiện thực tế đã thay (nếu có)
                    <textarea name="parts_replaced" rows="2" maxlength="2000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">{{ $serviceRequest->parts_replaced }}</textarea>
                </label>
                <button class="button button-primary" type="submit">Lưu trạng thái</button>
            </form>
        </section>
    @endif

    @if ($serviceRequest->attachments->isNotEmpty())
        <section class="card mb-5 p-5">
            <h2 class="font-bold text-slate-900">Ảnh đính kèm</h2>
            <ul class="mt-2 space-y-2">
                @foreach ($serviceRequest->attachments as $attachment)
                    <li><a class="text-sm font-semibold text-blue-700 hover:underline" href="{{ route('service-request-attachments.show', $attachment) }}">{{ $attachment->original_name }} ({{ number_format($attachment->size / 1024, 0) }} KB)</a></li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="card p-5">
        <h2 class="font-bold text-slate-900">Lịch sử thay đổi</h2>
        <ol class="mt-4 space-y-4 border-l-2 border-blue-100 pl-4">
            @foreach ($serviceRequest->histories as $history)
                <li class="relative">
                    <span class="absolute -left-[1.4rem] top-1 h-3 w-3 rounded-full bg-blue-600"></span>
                    <p class="font-semibold text-slate-900">
                        {{ $history->from_status ? (\App\Models\ServiceRequest::STATUSES[$history->from_status] ?? $history->from_status).' → ' : '' }}
                        {{ \App\Models\ServiceRequest::STATUSES[$history->to_status] ?? $history->to_status }}
                    </p>
                    <p class="text-xs text-slate-500">{{ $history->created_at->format('d/m/Y H:i') }} · {{ $history->actor?->name ?? 'Hệ thống' }}</p>
                    @if ($history->internal_note)
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">Nội bộ: {{ $history->internal_note }}</p>
                    @endif
                    @if ($history->customer_note)
                        <p class="mt-1 whitespace-pre-line text-sm text-blue-700">Khách hàng: {{ $history->customer_note }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
@endsection
