@extends('layouts.admin')

@section('title', 'Cấu hình nhắc lịch bảo trì')
@section('page-heading', 'Nhắc lịch bảo trì')

@section('admin-navigation')
    <a href="{{ route('admin.service-requests.index') }}">Phiếu dịch vụ</a>
    <a href="{{ route('admin.maintenance-reminders.index') }}">Nhắc lịch</a>
@endsection

@section('admin-content')
    <div class="mb-5">
        <p class="eyebrow">CHĂM SÓC SAU BÁN</p>
        <h1 class="text-2xl font-black text-slate-900">Cấu hình nhắc lịch theo danh mục</h1>
        <p class="mt-2 max-w-3xl text-sm text-slate-600">
            Chỉ các quy tắc được bật mới gửi nhắc. Chu kỳ vệ sinh và kiểm tra pin tính từ lần dịch vụ gần nhất,
            hoặc ngày bắt đầu bảo hành nếu thiết bị chưa có lịch sử tương ứng.
        </p>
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

    <div class="space-y-4">
        @forelse ($categories as $category)
            @php($policies = $category->maintenanceReminderPolicies->keyBy('reminder_type'))
            <section class="card p-4 sm:p-5">
                <div class="mb-4">
                    <h2 class="text-lg font-bold text-slate-900">{{ $category->name }}</h2>
                    <p class="text-xs text-slate-500">Áp dụng cho thiết bị thuộc trực tiếp danh mục này.</p>
                </div>

                <form action="{{ route('admin.maintenance-reminders.update', $category) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="grid gap-4 lg:grid-cols-3">
                        @foreach (\App\Models\MaintenanceReminderPolicy::TYPES as $type => $label)
                            @php($policy = $policies->get($type))
                            <fieldset class="rounded-xl border border-slate-200 p-4">
                                <legend class="px-1 text-sm font-bold text-slate-800">{{ $label }}</legend>
                                <label class="mt-1 flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="policies[{{ $type }}][enabled]" value="1"
                                           @checked((bool) old("policies.{$type}.enabled", $policy?->is_enabled))
                                           class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                    Bật nhắc lịch này
                                </label>

                                @if ($type !== 'warranty_expiry')
                                    <label class="mt-3 block text-xs font-semibold text-slate-600">
                                        Chu kỳ (tháng)
                                        <input type="number" name="policies[{{ $type }}][interval_months]" min="1" max="120"
                                               value="{{ old("policies.{$type}.interval_months", $policy?->interval_months) }}"
                                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        @error("policies.{$type}.interval_months")
                                            <span class="mt-1 block text-rose-600">{{ $message }}</span>
                                        @enderror
                                    </label>
                                @endif

                                <label class="mt-3 block text-xs font-semibold text-slate-600">
                                    Nhắc trước (ngày)
                                    <input type="number" name="policies[{{ $type }}][lead_days]" min="0" max="365"
                                           value="{{ old("policies.{$type}.lead_days", $policy?->lead_days ?? 0) }}"
                                           required
                                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </label>
                            </fieldset>
                        @endforeach
                    </div>

                    <div class="mt-4 flex justify-end">
                        <button class="button button-primary" type="submit">Lưu quy tắc {{ $category->name }}</button>
                    </div>
                </form>
            </section>
        @empty
            <section class="card p-6 text-center text-sm text-slate-600">Chưa có danh mục để cấu hình.</section>
        @endforelse
    </div>
@endsection
