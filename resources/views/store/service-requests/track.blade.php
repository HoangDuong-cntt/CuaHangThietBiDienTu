@extends('layouts.client')

@section('title', 'Tra cứu phiếu dịch vụ - D&D.')

@section('content')
<div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
    <section class="card p-5 sm:p-7">
        <p class="eyebrow">HỖ TRỢ THIẾT BỊ</p>
        <h1 class="text-2xl font-black text-slate-900">Tra cứu tiến độ phiếu</h1>
        <p class="mt-2 text-sm text-slate-600">Nhập mã phiếu và số điện thoại đã đăng ký. Tra cứu công khai chỉ hiển thị trạng thái và ghi chú dành cho khách hàng.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form action="{{ route('service-requests.track') }}" method="POST" class="mt-5 space-y-4">
            @csrf
            <x-honeypot suffix="service-track" />
            <label class="block text-sm font-semibold text-slate-700" for="ticket_code">Mã phiếu
                <input id="ticket_code" name="ticket_code" value="{{ old('ticket_code') }}" autocomplete="off" maxlength="20" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5">
            </label>
            <label class="block text-sm font-semibold text-slate-700" for="customer_phone">Số điện thoại đã đăng ký
                <input id="customer_phone" name="customer_phone" value="{{ old('customer_phone') }}" inputmode="tel" maxlength="20" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5">
            </label>
            <button class="button button-primary w-full sm:w-auto" type="submit">Tra cứu phiếu</button>
        </form>
    </section>

    @if (! empty($searched))
        @if ($serviceRequest)
            <section class="card mt-5 p-5 sm:p-7" aria-live="polite">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs text-slate-500">Mã phiếu</p>
                        <h2 class="text-lg font-black text-slate-900">{{ $serviceRequest->ticket_code }}</h2>
                    </div>
                    <span class="w-fit rounded-full bg-blue-50 px-3 py-1.5 text-sm font-bold text-blue-700">{{ $serviceRequest->status_label }}</span>
                </div>
                <p class="mt-3 text-sm text-slate-600">{{ $serviceRequest->service_type_label }} · {{ $serviceRequest->service_method_label }} · {{ $serviceRequest->branch?->name }}</p>
                <p class="mt-1 text-sm text-slate-600">Lịch hẹn: {{ $serviceRequest->appointmentSlot?->starts_at?->format('d/m/Y H:i') ?? '—' }}</p>
                <ol class="mt-5 space-y-4 border-l-2 border-blue-100 pl-4">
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
        @else
            <p class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">
                Không tìm thấy phiếu phù hợp. Vui lòng kiểm tra lại mã phiếu và số điện thoại.
            </p>
        @endif
    @endif
</div>
@endsection
