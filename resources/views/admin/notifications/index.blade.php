@extends('layouts.admin')

@section('title', 'Thông báo quản trị')

@php
    $categoryLabels = [
        '' => 'Tất cả',
        'orders' => 'Đơn hàng',
        'order_returns' => 'Hoàn hàng / Hoàn tiền',
        'preorders' => 'Đặt trước (Pre-order)',
        'payments' => 'Thanh toán',
        'reviews' => 'Đánh giá',
        'questions' => 'Hỏi & đáp',
        'inventory' => 'Tồn kho',
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-black text-slate-900">Thông báo quản trị</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $unreadCount }} thông báo chưa đọc</p>
            </div>
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="category" value="{{ $category }}">
                    <input type="hidden" name="unread" value="{{ $unreadOnly ? '1' : '' }}">
                    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        Đánh dấu tất cả đã đọc
                    </button>
                </form>
            @endif
        </div>

        @if(session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <!-- Tabs phân loại thông báo -->
        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
            <div class="border-b border-slate-200 bg-slate-50">
                <nav class="-mx-4 flex overflow-x-auto whitespace-nowrap sm:-mx-0 sm:flex-nowrap sm:justify-center" aria-label="Tabs">
                    @foreach($categoryLabels as $catValue => $catLabel)
                        <?php
                            $isActive = $category === $catValue;
                            $unreadForCat = ($categoryStats[$catValue]['unread'] ?? 0);
                        ?>
                        <a href="{{ route('admin.notifications.index', array_merge(request()->query(), ['category' => $catValue])) }}"
                           class="{{ $isActive ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}
                                  flex items-center gap-1.5 px-4 py-4 text-sm font-medium transition-all border-b-2"
                           id="tab-{{ $catValue }}">
                            <span>{{ $catLabel }}</span>
                            @if($unreadForCat > 0)
                                <span class="ml-1 inline-flex items-center rounded-full bg-blue-100 px-1.5 py-0.5 text-xs font-semibold text-blue-800">{{ $unreadForCat }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="p-4 sm:p-6">
                <!-- Bộ lọc nhanh (giữ nguyên chức năng) -->
                <form method="GET" action="{{ route('admin.notifications.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center mb-4">
                    <input type="hidden" name="category" value="{{ $category }}">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 sm:hidden">
                        <input type="checkbox" name="unread" value="1" @checked($unreadOnly) class="rounded border-slate-300">
                        Chỉ chưa đọc
                    </label>
                    <div class="flex-1">
                        <button type="submit" class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 sm:w-auto">
                            {{ $unreadOnly ? 'Tất cả' : 'Chỉ chưa đọc' }}
                        </button>
                    </div>
                    @if($unreadOnly)
                        <a href="{{ route('admin.notifications.index', array_merge(request()->query(), ['unread' => null])) }}"
                           class="ml-2 text-sm text-blue-600 hover:text-blue-700">Bỏ lọc</a>
                    @endif
                </form>

                <!-- Danh sách thông báo -->
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    @forelse($notifications as $notification)
                        @php
                            $data = $notification->data;
                            $severityClass = match ($data['severity'] ?? 'normal') {
                                'urgent' => 'bg-rose-100 text-rose-700',
                                'high' => 'bg-amber-100 text-amber-700',
                                'success' => 'bg-emerald-100 text-emerald-700',
                                default => 'bg-slate-100 text-slate-600',
                            };
                            $severityLabel = match ($data['severity'] ?? 'normal') {
                                'urgent' => 'Khẩn cấp',
                                'high' => 'Cần xử lý',
                                'success' => 'Hoàn tất',
                                default => 'Bình thường',
                            };
                            $categoryLabel = match ($data['category'] ?? '') {
                                'orders' => 'Đơn hàng',
                                'order_returns' => 'Hoàn hàng / Hoàn tiền',
                                'preorders' => 'Đặt trước (Pre-order)',
                                'payments' => 'Thanh toán',
                                'reviews' => 'Đánh giá',
        'questions' => 'Hỏi & đáp',
                                'inventory' => 'Tồn kho',
                                'trade_in' => 'Thu cũ đổi mới',
                                'student_verification' => 'Xác minh HSSV',
                                default => 'Vận hành',
                            };
                        @endphp
                        <article class="flex flex-col gap-3 border-b border-slate-100 p-4 last:border-b-0 sm:flex-row sm:items-start sm:justify-between {{ $notification->read_at ? 'bg-white' : 'bg-blue-50/40' }}">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="font-bold text-slate-900">{{ $data['title'] ?? 'Thông báo' }}</h2>
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-600">{{ $categoryLabel }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $severityClass }}">{{ $severityLabel }}</span>
                                    @unless($notification->read_at)
                                        <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-bold text-blue-700">Chưa đọc</span>
                                    @endunless
                                </div>
                                <p class="mt-1 text-sm text-slate-600">{{ $data['message'] ?? '' }}</p>
                                <time class="mt-2 block text-xs text-slate-400" datetime="{{ $notification->created_at->toIso8601String() }}">
                                    {{ $notification->created_at->diffForHumans() }}
                                </time>
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                @if(!empty($data['url']))
                                    <a href="{{ $data['url'] }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">Mở xử lý</a>
                                @endif
                                @unless($notification->read_at)
                                    <form method="POST" action="{{ route('admin.notifications.read', $notification->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="category" value="{{ $category }}">
                                        <input type="hidden" name="unread" value="{{ $unreadOnly ? '1' : '' }}">
                                        <button class="text-sm font-semibold text-slate-600 hover:text-slate-900">Đánh dấu đã đọc</button>
                                    </form>
                                @endunless
                            </div>
                        </article>
                    @empty
                        <p class="px-6 py-12 text-center text-sm text-slate-500">
                            {{ $category ? 'Không có thông báo ' . $categoryLabels[$category] . '.' : 'Không có thông báo.' }}
                        </p>
                    @endforelse
                </div>

                {{ $notifications->links() }}
            </div>
        </div>
    </div>
@endsection
