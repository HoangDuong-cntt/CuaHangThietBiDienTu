@extends('layouts.client')

@section('title', 'Phiếu bảo trì & sửa chữa - D&D.')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="eyebrow">HỖ TRỢ THIẾT BỊ</p>
            <h1 class="text-2xl font-black text-slate-900">Phiếu bảo trì &amp; sửa chữa</h1>
        </div>
        <a href="{{ route('service-requests.create') }}" class="button button-primary text-center">Đặt lịch dịch vụ</a>
    </div>

    @if (session('success'))
        <p class="flash-message mb-5" role="status">{{ session('success') }}</p>
    @endif

    @forelse ($serviceRequests as $serviceRequest)
        <article class="card mb-4 p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <a class="font-bold text-blue-700 hover:underline" href="{{ route('service-requests.show', $serviceRequest->ticket_code) }}">
                        {{ $serviceRequest->ticket_code }}
                    </a>
                    <p class="mt-1 text-sm text-slate-600">{{ $serviceRequest->service_type_label }} · {{ $serviceRequest->device_name }}</p>
                    <p class="text-xs text-slate-500">{{ $serviceRequest->appointmentSlot?->starts_at?->format('d/m/Y H:i') }} · {{ $serviceRequest->branch?->name }}</p>
                </div>
                <div class="flex items-center justify-between gap-3 sm:justify-end">
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">{{ $serviceRequest->status_label }}</span>
                    <a class="text-sm font-semibold text-blue-700" href="{{ route('service-requests.show', $serviceRequest->ticket_code) }}">Chi tiết</a>
                </div>
            </div>
        </article>
    @empty
        <section class="card p-6 text-center">
            <h2 class="font-bold text-slate-900">Bạn chưa có phiếu dịch vụ</h2>
            <p class="mt-2 text-sm text-slate-600">Tạo lịch để theo dõi tiến độ bảo trì hoặc sửa chữa thiết bị.</p>
        </section>
    @endforelse

    <div class="mt-5">{{ $serviceRequests->links() }}</div>
</div>
@endsection
