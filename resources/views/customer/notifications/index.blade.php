@extends('layouts.client')

@section('title', 'Thông báo của tôi - D&D.')

@section('content')
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">TÀI KHOẢN CỦA TÔI</p>
                <h1 class="mt-1 text-2xl font-black text-slate-900">Thông báo</h1>
            </div>
            <a href="{{ route('maintenance-notification-preferences.edit') }}" class="text-sm font-semibold text-blue-700 hover:underline">
                Cài đặt nhắc lịch
            </a>
        </div>

        @if (session('success'))
            <p class="flash-message mb-4" role="status">{{ session('success') }}</p>
        @endif

        @if ($notifications->contains(fn ($notification) => $notification->read_at === null))
            <form action="{{ route('notifications.read-all') }}" method="POST" class="mb-4 text-right">
                @csrf
                @method('PATCH')
                <button type="submit" class="text-sm font-semibold text-blue-700 hover:underline">Đánh dấu tất cả đã đọc</button>
            </form>
        @endif

        <div class="space-y-3">
            @forelse ($notifications as $notification)
                <article class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between {{ $notification->read_at ? 'opacity-75' : 'border-blue-200 bg-blue-50/40' }}">
                    <div>
                        <h2 class="font-bold text-slate-900">{{ $notification->data['title'] ?? 'Thông báo' }}</h2>
                        <p class="mt-1 text-sm text-slate-700">{{ $notification->data['message'] ?? '' }}</p>
                        <p class="mt-2 text-xs text-slate-500">{{ $notification->created_at->format('d/m/Y H:i') }}</p>
                        @if (isset($notification->data['url']))
                            <a href="{{ $notification->data['url'] }}" class="mt-2 inline-block text-sm font-semibold text-blue-700 hover:underline">
                                Xem chi tiết →
                            </a>
                        @elseif (isset($notification->data['reminder_type']))
                            <a href="{{ route('service-requests.create') }}" class="mt-2 inline-block text-sm font-semibold text-blue-700 hover:underline">
                                Đặt lịch dịch vụ
                            </a>
                        @endif
                    </div>
                    @if (! $notification->read_at)
                        <form action="{{ route('notifications.read', $notification->id) }}" method="POST" class="shrink-0">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="text-sm font-semibold text-slate-600 hover:text-blue-700">Đánh dấu đã đọc</button>
                        </form>
                    @endif
                </article>
            @empty
                <section class="card p-6 text-center">
                    <h2 class="font-bold text-slate-900">Chưa có thông báo</h2>
                    <p class="mt-2 text-sm text-slate-600">Thông báo nhắc lịch sẽ hiển thị tại đây khi có lịch đến hạn.</p>
                </section>
            @endforelse
        </div>

        <div class="mt-5">{{ $notifications->links() }}</div>
    </div>
@endsection
