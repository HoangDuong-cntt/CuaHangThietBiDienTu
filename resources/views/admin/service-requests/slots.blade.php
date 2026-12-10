@extends('layouts.admin')

@section('title', 'Quản lý khung giờ dịch vụ')
@section('page-heading', 'Khung giờ dịch vụ')

@section('admin-navigation')
    <a href="{{ route('admin.service-requests.index') }}">Phiếu dịch vụ</a>
    <a href="{{ route('admin.service-slots.index') }}">Khung giờ</a>
@endsection

@section('admin-content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="eyebrow">LỊCH NHẬN DỊCH VỤ</p>
            <h1 class="text-2xl font-black text-slate-900">Quản lý khung giờ</h1>
        </div>
        <a href="{{ route('admin.service-requests.index') }}" class="text-sm font-semibold text-blue-700">Danh sách phiếu</a>
    </div>

    @if (session('success'))
        <p class="flash-message mb-4" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <div class="form-errors mb-4" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <section class="card mb-6 p-5">
        <h2 class="text-lg font-bold text-slate-900">Tạo khung giờ thủ công</h2>
        <p class="mt-1 text-sm text-slate-600">Mỗi khung có chi nhánh, hình thức phục vụ, giờ bắt đầu/kết thúc và công suất riêng.</p>
        <form action="{{ route('admin.service-slots.store') }}" method="POST" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            <label class="text-sm font-semibold text-slate-700">Chi nhánh
                <select name="branch_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">Chọn chi nhánh</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((int) old('branch_id') === $branch->id)>{{ $branch->name }} · {{ $branch->province }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Hình thức
                <select name="method" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach ($methods as $method => $label)
                        <option value="{{ $method }}" @selected(old('method') === $method)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Công suất
                <input type="number" name="capacity" min="1" max="1000" value="{{ old('capacity', 1) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="text-sm font-semibold text-slate-700">Bắt đầu
                <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="text-sm font-semibold text-slate-700">Kết thúc
                <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <div class="flex items-end"><button class="button button-primary" type="submit">Tạo khung giờ</button></div>
        </form>
    </section>

    <div class="space-y-4">
        @forelse ($slots as $slot)
            <section class="card p-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-bold text-slate-900">{{ $slot->branch->name }} · {{ $methods[$slot->method] }}</h2>
                        <p class="text-sm text-slate-600">{{ $slot->starts_at->format('d/m/Y H:i') }}–{{ $slot->ends_at->format('H:i') }}</p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $slot->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                        {{ $slot->is_active ? 'Đang mở' : 'Đã khóa' }} · {{ $slot->booked_count }}/{{ $slot->capacity }} lịch
                    </span>
                </div>
                <form action="{{ route('admin.service-slots.update', $slot) }}" method="POST" class="grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2 lg:grid-cols-3">
                    @csrf
                    @method('PUT')
                    <label class="text-xs font-semibold text-slate-600">Chi nhánh
                        <select name="branch_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($slotBranches as $branch)
                                <option value="{{ $branch->id }}" @selected($slot->branch_id === $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Hình thức
                        <select name="method" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($methods as $method => $label)
                                <option value="{{ $method }}" @selected($slot->method === $method)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Công suất
                        <input type="number" name="capacity" min="1" max="1000" value="{{ $slot->capacity }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Bắt đầu
                        <input type="datetime-local" name="starts_at" value="{{ $slot->starts_at->format('Y-m-d\TH:i') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Kết thúc
                        <input type="datetime-local" name="ends_at" value="{{ $slot->ends_at->format('Y-m-d\TH:i') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </label>
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="is_active" value="1" @checked($slot->is_active) class="rounded border-slate-300">
                            Mở nhận lịch
                        </label>
                        <button class="button button-secondary" type="submit">Lưu thay đổi</button>
                    </div>
                </form>
            </section>
        @empty
            <section class="card p-6 text-center text-sm text-slate-600">Chưa có khung giờ dịch vụ nào.</section>
        @endforelse
    </div>
    <div class="mt-5">{{ $slots->links() }}</div>
@endsection
