@extends('layouts.client')

@section('title', 'Cài đặt nhắc lịch - D&D.')

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <p class="eyebrow">TÀI KHOẢN CỦA TÔI</p>
        <h1 class="mt-1 text-2xl font-black text-slate-900">Cài đặt nhắc lịch bảo trì</h1>
        <p class="mt-2 text-sm text-slate-600">Chọn cách bạn muốn nhận nhắc vệ sinh, kiểm tra thiết bị và hạn bảo hành.</p>

        @if (session('success'))
            <p class="flash-message mt-5" role="status">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <div class="form-errors mt-5" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('maintenance-notification-preferences.update') }}" method="POST" class="card mt-5 space-y-4 p-5 sm:p-6">
            @csrf
            @method('PUT')

            @php($settings = [
                'reminders_enabled' => ['Tất cả nhắc lịch', 'Tắt mục này để ngừng mọi nhắc lịch bảo trì.'],
                'email_enabled' => ['Email', 'Gửi nhắc lịch đến email tài khoản.'],
                'in_app_enabled' => ['Thông báo trong tài khoản', 'Lưu thông báo trong hộp thư tài khoản.'],
                'sms_enabled' => ['SMS', $user->phone
                    ? 'Hiện SMS chỉ được ghi log nội bộ, chưa gửi đến nhà cung cấp.'
                    : 'Hãy thêm số điện thoại vào hồ sơ để bật tùy chọn này. SMS hiện chỉ được ghi log nội bộ.'],
            ])

            @foreach ($settings as $key => [$label, $description])
                @php($default = $key === 'sms_enabled' ? false : true)
                <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                    <input type="hidden" name="{{ $key }}" value="0">
                    <input type="checkbox" name="{{ $key }}" value="1"
                           @checked((bool) old($key, $preference?->$key ?? $default))
                           class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <span>
                        <span class="block text-sm font-bold text-slate-800">{{ $label }}</span>
                        <span class="mt-1 block text-xs text-slate-500">{{ $description }}</span>
                    </span>
                </label>
            @endforeach

            <button type="submit" class="button button-primary w-full sm:w-auto">Lưu cài đặt</button>
        </form>

        <a href="{{ route('notifications.index') }}" class="mt-5 inline-flex text-sm font-semibold text-blue-700 hover:underline">
            Xem thông báo trong tài khoản
        </a>
    </div>
@endsection
