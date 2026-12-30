<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-seasonal-theme="{{ $seasonalTheme['key'] ?? 'default' }}" class="h-full bg-white">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ request()->hasSession() ? csrf_token() : '' }}">

    <title>@yield('title', 'D&D - Tinh Chọn Công Nghệ, Trọn Vẹn Trải Nghiệm')</title>

    <!-- Google Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Styles / Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #ffffff; }
    </style>
    @stack('styles')
</head>
<body class="flex flex-col min-h-screen bg-white text-slate-800 antialiased selection:bg-blue-600 selection:text-white">

    <!-- TOP ANNOUNCEMENT BAR (DYNAMIC FROM ADMIN OR FALLBACK) -->
    @php
        $resolveTopBarTheme = static function ($tb): array {
            if (! empty($tb->bg_color) || ! empty($tb->text_color)) {
                return [
                    'class' => 'border-black/10',
                    'bg' => $tb->bg_color ?: '#0F172A',
                    'text' => $tb->text_color ?: '#F8FAFC',
                ];
            }

            return match ($tb->theme_preset) {
                'crimson' => ['class' => 'bg-gradient-to-r from-rose-700 via-red-600 to-rose-700 text-white border-rose-800', 'bg' => '', 'text' => ''],
                'ocean' => ['class' => 'bg-gradient-to-r from-blue-700 via-indigo-700 to-blue-800 text-white border-blue-900', 'bg' => '', 'text' => ''],
                'amber' => ['class' => 'bg-amber-400 text-slate-950 border-amber-500', 'bg' => '', 'text' => ''],
                'violet' => ['class' => 'bg-gradient-to-r from-violet-700 via-purple-700 to-indigo-700 text-white border-violet-900', 'bg' => '', 'text' => ''],
                'dark' => ['class' => 'bg-slate-950 text-slate-100 border-slate-800', 'bg' => '', 'text' => ''],
                default => ['class' => 'bg-[#0F172A] text-slate-300 border-slate-900', 'bg' => '', 'text' => ''],
            };
        };

        $topBarList = ($topBarBanners ?? collect())->values();
        $firstTopBar = $topBarList->first();
        $firstTopTheme = $firstTopBar ? $resolveTopBarTheme($firstTopBar) : ['class' => 'bg-[#0F172A] text-slate-300 border-slate-900', 'bg' => '', 'text' => ''];
        $topBarClass = $firstTopTheme['class'];
    @endphp
    <div id="top-promo-bar"
         class="{{ $topBarClass }} text-xs sm:text-[13px] font-medium py-2 px-4 border-b transition-all duration-300">
        <div class="max-w-7xl mx-auto flex min-w-0 items-center justify-between gap-3">
            @if($topBarList->isNotEmpty())
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    @foreach($topBarList as $idx => $tb)
                        @php $tbTheme = $resolveTopBarTheme($tb); @endphp
                        <div class="top-bar-item {{ $idx === 0 ? 'flex' : 'hidden' }} items-center gap-2 min-w-0 w-full justify-between"
                             data-top-bar-idx="{{ $idx }}"
                             data-bar-class="{{ $tbTheme['class'] }}"
                             data-bar-bg="{{ $tbTheme['bg'] }}"
                             data-bar-text="{{ $tbTheme['text'] }}"
                             data-banner-impression="{{ $tb->id }}">
                            <div class="flex items-center gap-2 min-w-0">
                                @if(! empty($tb->badge_text))
                                    <span class="px-2 py-0.5 rounded-full bg-white/20 text-[10px] font-extrabold uppercase tracking-wider shrink-0">
                                        {{ $tb->badge_text }}
                                    </span>
                                @else
                                    <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                                @endif
                                <span class="truncate">{{ $tb->title }}</span>
                            </div>

                            @if(! empty($tb->link_url))
                                <a href="{{ route('banners.go', $tb) }}"
                                   @if($tb->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif
                                   class="font-bold hover:underline flex items-center gap-1 shrink-0 whitespace-nowrap">
                                    <span>{{ $tb->cta_text ?: 'Xem ngay' }}</span>
                                    <span class="text-sm">&rarr;</span>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
                <button type="button"
                        onclick="document.getElementById('top-promo-bar').classList.add('hidden'); sessionStorage.setItem('dnd_topbar_closed', '1');"
                        class="text-current/70 hover:text-current p-1 shrink-0 cursor-pointer"
                        aria-label="Đóng thanh thông báo">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            @else
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="inline-block w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span class="truncate">Giao hàng miễn phí cho đơn từ 2 triệu &bull; Đổi mới trong 30 ngày</span>
                </div>
                <a href="{{ route('shop.index') }}" class="shrink-0 text-white hover:text-blue-300 font-semibold transition-colors flex items-center gap-1.5">
                    <span>Khám phá ngay</span>
                    <span class="text-sm">&rarr;</span>
                </a>
            @endif
        </div>
    </div>

    <!-- MAIN NAVBAR -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-2 py-2 sm:flex-nowrap sm:h-20 sm:gap-6 sm:py-0">

                <!-- Logo D&D. -->
                <a href="{{ route('home') }}" class="flex items-center gap-1 shrink-0 group">
                    <span class="text-3xl sm:text-[34px] font-black tracking-tight text-slate-900 group-hover:text-blue-600 transition-colors leading-none">D&D<span class="text-blue-600 font-extrabold text-4xl leading-none">.</span></span>
                </a>

                <div class="order-3 w-full max-w-2xl relative sm:order-none sm:flex-1" id="autocomplete-wrapper">
                    <form action="{{ route('shop.index') }}" method="GET" class="relative">
                        <div class="relative flex items-center">
                                <input
                                    type="text"
                                    name="q"
                                    id="autocomplete-input"
                                    value="{{ request('q') }}"
                                    placeholder="Bạn đang tìm thiết bị nào?"
                                    autocomplete="off"
                                    class="w-full pl-5 pr-20 py-3 text-sm sm:text-[15px] bg-slate-100 hover:bg-slate-100/90 focus:bg-white text-slate-900
                                    rounded-full border border-transparent focus:border-slate-300 focus:outline-hidden focus:ring-2
                                    focus:ring-blue-500/10 transition-all placeholder:text-slate-400"
                                >

                                <!-- Nút xoá chữ -->
                                <button type="button" id="clear-search-btn" class="hidden absolute right-12 text-slate-400
                                hover:text-slate-600 text-sm p-1">
                                    <i class="fa-solid fa-circle-xmark"></i>
                                </button>

                                <!-- Nút kính lúp có thể click để tìm kiếm -->
                                <button type="submit" class="absolute right-3.5 text-slate-400 hover:text-blue-600 transition-colors p-1.5 flex
                                items-center justify-center cursor-pointer">
                                    <i class="fa-solid fa-magnifying-glass text-base"></i>
                                </button>
                            </div>
                    </form>

                    <!-- Autocomplete Dropdown Popup -->
                    <div id="autocomplete-dropdown" class="hidden absolute left-0 right-0 top-full mt-2 bg-white rounded-2xl shadow-2xl border border-slate-100 overflow-hidden z-50">
                        <div class="p-3 border-b border-slate-100 flex items-center justify-between text-xs text-slate-500 font-medium">
                            <span><i class="fa-solid fa-bolt text-amber-500 mr-1.5"></i>Gợi ý sản phẩm nhanh</span>
                            <span id="autocomplete-count" class="text-slate-400 font-normal"></span>
                        </div>
                        <div id="autocomplete-results" class="max-h-96 overflow-y-auto divide-y divide-slate-50">
                            <!-- Injected by JavaScript -->
                        </div>
                        <div class="p-2.5 bg-slate-50 text-center border-t border-slate-100">
                            <a href="#" id="view-all-search" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Xem tất cả kết quả &rarr;</a>
                        </div>
                    </div>
                </div>

                <!-- Navigation Links & Actions matching screenshot: Tư vấn | Tài khoản | Giỏ hàng -->
                <nav class="order-2 flex w-full items-center justify-between gap-1 shrink-0 sm:order-none sm:w-auto sm:justify-end sm:gap-3.5">
                    <!-- Tư vấn Button -->
                    <button 
                        type="button" 
                        onclick="window.SmartTechAI && window.SmartTechAI.openChat()" 
                        class="px-3.5 py-2 text-sm font-semibold text-slate-700 hover:text-blue-600 rounded-full hover:bg-slate-100 transition-colors flex items-center gap-2 cursor-pointer"
                        title="Tư vấn AI & CSKH"
                    >
                        <i class="fa-solid fa-headset text-slate-500 text-base"></i>
                        <span class="hidden sm:inline">Tư vấn</span>
                    </button>

                    @auth
                        <!-- Notification Bell Popover -->
                        @php
                            $unreadNotifCount = (int) ($headerUnreadNotificationsCount ?? 0);
                            $recentNotifs = $headerRecentNotifications ?? collect();
                        @endphp
                        <div class="relative" id="notif-menu-wrapper">
                            <button
                                type="button"
                                id="notif-menu-btn"
                                onclick="toggleNotifDropdown()"
                                class="relative w-10 h-10 rounded-full hover:bg-slate-100 text-slate-600 hover:text-blue-600 transition-colors flex items-center justify-center cursor-pointer"
                                title="Thông báo"
                                aria-label="Thông báo"
                            >
                                <i class="{{ $unreadNotifCount > 0 ? 'fa-solid fa-bell text-slate-800' : 'fa-regular fa-bell' }} text-lg"></i>
                                <span id="header-notif-badge"
                                      class="{{ $unreadNotifCount > 0 ? '' : 'hidden' }} absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-extrabold leading-none flex items-center justify-center ring-2 ring-white tabular-nums">
                                    {{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}
                                </span>
                            </button>

                            <div id="notif-dropdown"
                                 class="hidden fixed inset-x-3 top-auto mt-2 sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:w-96 bg-white rounded-2xl shadow-2xl border border-slate-200/80 z-50 overflow-hidden">
                                <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-extrabold text-slate-900">Thông báo</span>
                                        <span id="header-notif-subtitle"
                                              class="{{ $unreadNotifCount > 0 ? '' : 'hidden' }} px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold">
                                            {{ $unreadNotifCount }} chưa đọc
                                        </span>
                                    </div>
                                    <button type="button"
                                            id="header-notif-read-all-btn"
                                            onclick="markAllHeaderNotifsRead()"
                                            class="{{ $unreadNotifCount > 0 ? '' : 'hidden' }} text-[11px] font-semibold text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                        Đọc tất cả
                                    </button>
                                </div>

                                <div id="header-notif-list" class="max-h-96 overflow-y-auto divide-y divide-slate-100">
                                    @forelse($recentNotifs as $notif)
                                        @php
                                            $data = is_array($notif->data) ? $notif->data : [];
                                            $isUnread = $notif->read_at === null;
                                            $notifType = (string) ($data['type'] ?? '');
                                            $targetUrl = (string) ($data['url'] ?? (isset($data['reminder_type']) ? route('service-requests.create') : route('notifications.index')));
                                            $iconBg = match (true) {
                                                $notifType === 'order' => 'bg-emerald-100 text-emerald-700',
                                                $notifType === 'back_in_stock' => 'bg-emerald-100 text-emerald-700',
                                                $notifType === 'order_return' => 'bg-amber-100 text-amber-700',
                                                $notifType === 'preorder' => 'bg-indigo-100 text-indigo-700',
                                                $notifType === 'trade_in' => 'bg-blue-100 text-blue-600',
                                                $notifType === 'student_verification' => 'bg-indigo-100 text-indigo-600',
                                                $notifType === 'product_question_answered' => 'bg-cyan-100 text-cyan-700',
                                                isset($data['reminder_type']) => 'bg-amber-100 text-amber-600',
                                                default => 'bg-slate-100 text-slate-600',
                                            };
                                            $iconClass = match (true) {
                                                $notifType === 'order' => 'fa-solid fa-box-open',
                                                $notifType === 'back_in_stock' => 'fa-solid fa-bell',
                                                $notifType === 'order_return' => 'fa-solid fa-rotate-left',
                                                $notifType === 'preorder' => 'fa-solid fa-rocket',
                                                $notifType === 'trade_in' => 'fa-solid fa-arrows-rotate',
                                                $notifType === 'student_verification' => 'fa-solid fa-graduation-cap',
                                                $notifType === 'product_question_answered' => 'fa-solid fa-comments',
                                                isset($data['reminder_type']) => 'fa-solid fa-screwdriver-wrench',
                                                default => 'fa-regular fa-bell',
                                            };
                                        @endphp
                                        <a href="{{ $targetUrl }}"
                                           data-notif-id="{{ $notif->id }}"
                                           data-notif-unread="{{ $isUnread ? '1' : '0' }}"
                                           onclick="return handleHeaderNotifClick(event, this)"
                                           class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 transition-colors {{ $isUnread ? 'bg-blue-50/50' : '' }}">
                                            <span class="w-9 h-9 rounded-full {{ $iconBg }} flex items-center justify-center shrink-0 mt-0.5">
                                                <i class="{{ $iconClass }} text-xs"></i>
                                            </span>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-xs {{ $isUnread ? 'font-bold text-slate-900' : 'font-semibold text-slate-700' }} leading-snug">
                                                    {{ $data['title'] ?? 'Thông báo mới' }}
                                                </p>
                                                @if(!empty($data['message']))
                                                    <p class="text-[11px] text-slate-600 mt-0.5 line-clamp-2 leading-relaxed">
                                                        {{ $data['message'] }}
                                                    </p>
                                                @endif
                                                <p class="text-[10px] {{ $isUnread ? 'text-blue-600 font-semibold' : 'text-slate-400' }} mt-1">
                                                    {{ $notif->created_at?->diffForHumans() }}
                                                </p>
                                            </div>
                                            <span data-notif-dot
                                                  class="{{ $isUnread ? '' : 'hidden' }} w-2.5 h-2.5 rounded-full bg-blue-600 shrink-0 mt-2"></span>
                                        </a>
                                    @empty
                                        <div class="px-4 py-10 text-center space-y-2">
                                            <span class="w-11 h-11 rounded-full bg-slate-100 text-slate-400 inline-flex items-center justify-center">
                                                <i class="fa-regular fa-bell-slash text-base"></i>
                                            </span>
                                            <p class="text-xs font-semibold text-slate-600">Bạn chưa có thông báo nào</p>
                                            <p class="text-[11px] text-slate-400">Thông báo đơn hàng và thu cũ đổi mới sẽ hiện tại đây.</p>
                                        </div>
                                    @endforelse
                                </div>

                                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs">
                                    <a href="{{ route('notifications.index') }}"
                                       class="text-xs font-bold text-blue-600 hover:text-blue-800">
                                        Xem tất cả thông báo →
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endauth

                    <!-- Tài khoản Dropdown Menu -->
                    <div class="relative" id="user-menu-wrapper">
                        @guest
                            <button
                                type="button"
                                id="user-menu-btn"
                                onclick="toggleUserDropdown()" 
                                class="px-3.5 py-2 text-sm font-semibold text-slate-700 hover:text-blue-600 rounded-full hover:bg-slate-100 transition-colors flex items-center gap-2 cursor-pointer"
                                title="Tài khoản"
                            >
                                <i class="fa-regular fa-user text-slate-500 text-base"></i>
                                <span class="hidden sm:inline">Tài khoản</span>
                            </button>

                            <div id="user-dropdown" class="hidden absolute left-0 sm:left-auto sm:right-0 top-full mt-2 w-56 max-w-[calc(100vw-2rem)] bg-white rounded-2xl shadow-xl border border-slate-100 p-2 z-50 text-xs">
                                <a href="{{ route('login') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-semibold transition-colors">
                                    <i class="fa-solid fa-arrow-right-to-bracket text-blue-600 w-4"></i>
                                    <span>Đăng nhập</span>
                                </a>
                                <a href="{{ route('register') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-semibold transition-colors">
                                    <i class="fa-solid fa-user-plus text-emerald-600 w-4"></i>
                                    <span>Đăng ký tài khoản</span>
                                </a>
                                <div class="my-1 border-t border-slate-100"></div>
                                <a href="{{ route('orders.track.form') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-100 transition-colors">
                                    <i class="fa-solid fa-truck-fast text-slate-400 w-4"></i>
                                    <span>Tra cứu đơn hàng</span>
                                </a>
                                <a href="{{ route('preorders.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-100 transition-colors">
                                    <i class="fa-solid fa-rocket text-indigo-500 w-4"></i>
                                    <span>Đặt trước &amp; Tra cứu suất</span>
                                </a>
                                <a href="{{ route('warranty.form') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-100 transition-colors">
                                    <i class="fa-solid fa-shield-halved text-slate-400 w-4"></i>
                                    <span>Tra cứu bảo hành</span>
                                </a>
                            </div>
                        @else
                            <button
                                type="button"
                                id="user-menu-btn"
                                onclick="toggleUserDropdown()"
                                class="px-3.5 py-2 text-sm font-semibold text-slate-700 hover:text-blue-600 rounded-lg hover:bg-slate-100 transition-colors flex items-center gap-2 cursor-pointer"
                            >
                                @if(Auth::user()->avatar)
                                    <img src="{{ str_starts_with(Auth::user()->avatar, 'http') ? Auth::user()->avatar : asset('storage/' . Auth::user()->avatar) }}" alt="{{ Auth::user()->name }}" class="w-6 h-6 rounded-full object-cover">
                                @else
                                    <div class="w-6 h-6 rounded-full bg-blue-600 text-white text-xs font-bold flex items-center justify-center uppercase">
                                        {{ mb_substr(Auth::user()->name, 0, 1) }}
                                    </div>
                                @endif
                                <span class="hidden sm:inline max-w-[120px] truncate">{{ Auth::user()->name }}</span>
                                <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                            </button>

                            <div id="user-dropdown" class="hidden absolute left-0 sm:left-auto sm:right-0 top-full mt-2 w-60 max-w-[calc(100vw-2rem)] bg-white rounded-2xl shadow-xl border border-slate-100 p-2 z-50 text-xs">
                                <div class="px-3 py-2 border-b border-slate-100 mb-1 flex items-center gap-2.5">
                                    @if(Auth::user()->avatar)
                                        <img src="{{ str_starts_with(Auth::user()->avatar, 'http') ? Auth::user()->avatar : asset('storage/' . Auth::user()->avatar) }}" alt="{{ Auth::user()->name }}" class="w-8 h-8 rounded-full object-cover shrink-0">
                                    @else
                                        <div class="w-8 h-8 rounded-full bg-blue-600 text-white text-xs font-bold flex items-center justify-center uppercase shrink-0">
                                            {{ mb_substr(Auth::user()->name, 0, 1) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate">{{ Auth::user()->name }}</p>
                                        <p class="text-[11px] text-slate-400 truncate">{{ Auth::user()->email }}</p>
                                    </div>
                                </div>
                                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-medium transition-colors">
                                    <i class="fa-solid fa-id-card text-blue-600 w-4"></i>
                                    <span>Hồ sơ & Địa chỉ</span>
                                </a>
                                <a href="{{ route('orders.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-medium transition-colors">
                                    <i class="fa-solid fa-truck-fast text-emerald-600 w-4"></i>
                                    <span>Đơn hàng của tôi</span>
                                </a>
                                <a href="{{ route('orders.returns.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-medium transition-colors">
                                    <i class="fa-solid fa-rotate-left text-amber-600 w-4"></i>
                                    <span>Trả hàng / Hoàn tiền</span>
                                </a>
                                <a href="{{ route('preorders.my') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-medium transition-colors">
                                    <i class="fa-solid fa-rocket text-indigo-600 w-4"></i>
                                    <span>Suất Đặt trước của tôi</span>
                                </a>
                                <a href="{{ route('loyalty.show') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-medium transition-colors">
                                    <i class="fa-solid fa-star text-amber-500 w-4"></i>
                                    <span>Hội viên tích điểm</span>
                                </a>
                                <a href="{{ route('customer.trade-in.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-medium transition-colors">
                                    <i class="fa-solid fa-arrows-rotate text-blue-600 w-4"></i>
                                    <span>Phiếu Thu cũ đổi mới</span>
                                </a>
                                <a href="{{ route('devices.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-medium transition-colors">
                                    <i class="fa-solid fa-laptop text-cyan-600 w-4"></i>
                                    <span>Thiết bị của tôi</span>
                                </a>
                                <a href="{{ route('my-stock-alerts.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-medium transition-colors">
                                    <i class="fa-solid fa-bell text-rose-500 w-4"></i>
                                    <span>Thông báo có hàng</span>
                                </a>
                                <a href="{{ route('warranty-claims.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-medium transition-colors">
                                    <i class="fa-solid fa-file-shield text-emerald-600 w-4"></i>
                                    <span>Phiếu bảo hành</span>
                                </a>
                                <a href="{{ route('warranty.form') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-medium transition-colors">
                                    <i class="fa-solid fa-shield-halved text-amber-500 w-4"></i>
                                    <span>Tra cứu bảo hành</span>
                                </a>
                                @if(Auth::user()->isStaff() && Auth::user()->firstAccessibleAdminRoute() !== null)
                                    <div class="my-1 border-t border-slate-100"></div>
                                    <a href="{{ route('admin.entry') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-indigo-700 hover:bg-indigo-50 font-bold transition-colors">
                                        <i class="fa-solid fa-gauge-high text-indigo-600 w-4"></i>
                                        <span>Bảng quản trị Admin</span>
                                    </a>
                                @endif
                                <div class="my-1 border-t border-slate-100"></div>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-rose-600 hover:bg-rose-50 font-semibold transition-colors cursor-pointer text-left">
                                        <i class="fa-solid fa-arrow-right-from-bracket text-rose-500 w-4"></i>
                                        <span>Đăng xuất</span>
                                    </button>
                                </form>
                            </div>
                        @endguest
                    </div>

                    <!-- Giỏ hàng Button with live badge -->
                    <a href="{{ route('cart.index') }}"
                       data-u442-cart
                       aria-label="Giỏ hàng, {{ $cartCount ?? 0 }} sản phẩm"
                       class="u442-cart px-3.5 py-2 text-sm font-semibold text-slate-700 hover:text-blue-600 rounded-full hover:bg-slate-100 transition-colors flex items-center gap-2 relative"
                       title="Giỏ hàng">
                        <i class="u442-cart-ic fa-solid fa-cart-shopping text-slate-500 text-base" aria-hidden="true"></i>
                        <span class="hidden sm:inline">Giỏ hàng</span>
                        <span class="u442-bd min-w-[20px] h-[20px] px-1.5 bg-blue-600 text-[11px] font-bold text-white rounded-full flex items-center justify-center ml-0.5 tabular-nums" data-cart-count>{{ $cartCount ?? 0 }}</span>
                    </a>

                    <!-- Bộ chọn ngôn ngữ VI / EN -->
                    <x-language-switcher variant="store" />
                </nav>
            </div>
        </div>

        <!-- SECONDARY CATEGORY BAR (QUICK FILTERS) matching screenshot:
             Máy tính xách tay | Điện thoại | Máy tính bảng | Màn hình | Phụ kiện || Ưu đãi hôm nay | Góc công nghệ ↗ -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 border-t border-slate-100 py-3">
            <div class="flex items-center justify-between overflow-x-auto scrollbar-none text-[13px] xl:text-sm font-medium text-slate-600 gap-4 xl:gap-7 whitespace-nowrap">
                <div class="flex items-center gap-4 lg:gap-5 xl:gap-7">
                    <a href="{{ route('shop.index', ['category' => 'laptop']) }}" class="hover:text-blue-600 transition-colors flex items-center gap-1.5 {{ request('category') === 'laptop' ? 'text-blue-600 font-bold' : '' }}">
                        <span>Máy tính xách tay</span>
                    </a>
                    <a href="{{ route('shop.index', ['category' => 'smartphones']) }}" class="hover:text-blue-600 transition-colors flex items-center gap-1.5 {{ request('category') === 'smartphones' ? 'text-blue-600 font-bold' : '' }}">
                        <span>Điện thoại</span>
                    </a>
                    <a href="{{ route('shop.index', ['category' => 'tablets']) }}" class="hover:text-blue-600 transition-colors flex items-center gap-1.5 {{ request('category') === 'tablets' ? 'text-blue-600 font-bold' : '' }}">
                        <span>Máy tính bảng</span>
                    </a>
                    <a href="{{ route('shop.index', ['category' => 'workstation-laptops']) }}" class="hover:text-blue-600 transition-colors flex items-center gap-1.5 {{ request('category') === 'workstation-laptops' ? 'text-blue-600 font-bold' : '' }}">
                        <span>Màn hình</span>
                    </a>
                    <a href="{{ route('shop.index', ['category' => 'accessories']) }}" class="hover:text-blue-600 transition-colors flex items-center gap-1.5 {{ request('category') === 'accessories' ? 'text-blue-600 font-bold' : '' }}">
                        <span>Phụ kiện</span>
                    </a>
                </div>

                <div class="flex items-center gap-3.5 lg:gap-4 xl:gap-6 text-slate-600 pl-3.5 xl:pl-5 border-l border-slate-200">
                    <a href="{{ route('shop.index', ['sort' => 'sale']) }}" class="hover:text-blue-600 font-semibold transition-colors flex items-center gap-1">
                        <span>Ưu đãi hôm nay</span>
                    </a>
                    <a href="{{ route('preorders.index') }}" class="hover:text-indigo-600 font-semibold transition-colors flex items-center gap-1 {{ request()->routeIs('preorders.*') ? 'text-indigo-600 font-bold' : 'text-slate-600' }}">
                        <i class="fa-solid fa-rocket text-[11px] text-indigo-500"></i>
                        <span>Đặt trước</span>
                    </a>
                    <a href="{{ route('like-new.index') }}" class="hover:text-blue-600 font-semibold transition-colors flex items-center gap-1 {{ request()->routeIs('like-new.*') ? 'text-blue-600 font-bold' : 'text-slate-600' }}">
                        <span>Máy cũ Like New</span>
                    </a>
                    <a href="{{ route('trade-in.index') }}" class="hover:text-blue-600 font-semibold transition-colors flex items-center gap-1 {{ request()->routeIs('trade-in.*') ? 'text-blue-600 font-bold' : 'text-slate-600' }}">
                        <span>Thu cũ đổi mới</span>
                    </a>
                    <a href="{{ route('tech-corner.index') }}" class="hover:text-blue-600 font-semibold transition-colors flex items-center gap-1 {{ request()->routeIs('tech-corner.*') ? 'text-blue-600 font-bold' : 'text-slate-600' }}">
                        <span>Góc công nghệ</span>
                        <span class="text-xs">&nearr;</span>
                    </a>
                    <a href="{{ route('compare.index') }}" class="hover:text-blue-600 transition-colors flex items-center gap-1.5 text-xs xl:text-[13px] text-slate-600">
                        <i class="fa-solid fa-scale-balanced text-xs text-slate-500"></i>
                        <span>So sánh</span>
                    </a>
                    <button type="button" onclick="window.openWishlistDrawer && window.openWishlistDrawer()" class="px-2.5 py-1.5 rounded-full hover:bg-rose-50 hover:text-red-500 transition-colors flex items-center gap-1.5 text-xs xl:text-[13px] {{ ($wishlistCount ?? 0) > 0 ? 'text-red-500 font-semibold' : 'text-slate-600' }} cursor-pointer" title="Bộ sưu tập yêu thích & đã xem">
                        <i id="wishlist-header-icon" class="{{ ($wishlistCount ?? 0) > 0 ? 'fa-solid fa-heart text-red-500' : 'fa-regular fa-heart' }} text-xl leading-none"></i>
                        <span id="wishlist-badge" class="{{ ($wishlistCount ?? 0) > 0 ? '' : 'hidden' }} px-1.5 py-0.5 bg-red-500 text-[11px] leading-none font-bold text-white rounded-full tabular-nums">{{ ($wishlistCount ?? 0) > 0 ? $wishlistCount : '' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- PAGE CONTENT WITH BOUNDED STICKY SIDE RAILS -->
    <div class="relative flex-1">
        <x-sticky-side-banners
            :left-banners="$sideLeftBanners ?? collect()"
            :right-banners="$sideRightBanners ?? collect()"
            :coupons-map="$bannerCouponsMap ?? []"
        />

        <x-seasonal-effects :theme="$seasonalTheme ?? []" />

        <main class="relative z-10">
            @yield('content')
        </main>
    </div>

    <!-- FOOTER -->
    <footer class="relative z-20 bg-black text-white/90 text-sm mt-16 border-t border-neutral-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-10">
                <!-- Brand Column -->
                <div class="space-y-3">
                    <div class="flex items-center gap-1">
                        <span class="text-2xl font-black tracking-tight text-white">D&D<span class="text-neutral-400 font-extrabold text-3xl leading-none">.</span></span>
                    </div>
                    <p class="text-xs text-white/90 leading-relaxed font-medium">
                        Tinh chọn công nghệ.<br>Trọn vẹn trải nghiệm.
                    </p>
                    <p class="text-xs text-neutral-400">
                        Cùng bạn chọn đúng thiết bị mình cần.
                    </p>
                </div>

                <!-- Column: Khám phá D&D -->
                <div>
                    <h4 class="text-white text-xs font-bold uppercase tracking-wider mb-4">Khám phá D&D</h4>
                    <ul class="space-y-2.5 text-xs text-neutral-400">
                        <li><a href="{{ route('shop.index') }}" class="hover:text-white transition-colors">Cửa hàng thiết bị</a></li>
                        <li><a href="{{ route('shop.index', ['sort' => 'sale']) }}" class="hover:text-white transition-colors">Ưu đãi hôm nay</a></li>
                        <li><a href="{{ route('tech-corner.index') }}" class="hover:text-white transition-colors">Góc công nghệ</a></li>
                        <li><a href="{{ route('compare.index') }}" class="hover:text-white transition-colors">So sánh đối chiếu</a></li>
                    </ul>
                </div>

                <!-- Column: Hỗ trợ khách hàng -->
                <div>
                    <h4 class="text-white text-xs font-bold uppercase tracking-wider mb-4">Hỗ trợ khách hàng</h4>
                    <ul class="space-y-2.5 text-xs text-neutral-400">
                        <li><a href="{{ route('orders.track.form') }}" class="hover:text-white transition-colors">Tra cứu đơn hàng</a></li>
                        <li><a href="{{ route('warranty.form') }}" class="hover:text-white transition-colors">Đổi trả &amp; bảo hành</a></li>
                        <li><a href="{{ auth()->check() ? route('loyalty.show') : route('login') }}" class="hover:text-white transition-colors">Hội viên tích điểm</a></li>
                        <li><a href="{{ route('trade-in.index') }}" class="hover:text-white transition-colors">Thu cũ đổi mới</a></li>
                        <li>
                            <button type="button" onclick="window.SmartTechAI && window.SmartTechAI.openChat()" class="hover:text-white transition-colors cursor-pointer text-left">
                                Trợ lý tư vấn cấu hình
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Column: Luôn ở đây vì bạn -->
                <div>
                    <h4 class="text-white text-xs font-bold uppercase tracking-wider mb-4">Luôn ở đây vì bạn</h4>
                    <ul class="space-y-2 text-xs text-neutral-400">
                        <li>Liên hệ cửa hàng: <span class="font-bold text-white tabular-nums">{{ $storePhone }}</span></li>
                        <li class="text-neutral-400/85">08:00 - 21:00, mỗi ngày</li>
                        <li class="pt-1">
                            <button type="button" onclick="window.SmartTechAI && window.SmartTechAI.openChat()" class="text-xs text-white hover:text-neutral-300 font-semibold flex items-center gap-1 cursor-pointer">
                                <span>Kết nối với D&amp;D</span>
                                <span>&nearr;</span>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Bottom Bar with Copyright & Payment Methods -->
            <div class="border-t border-neutral-800 mt-12 pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-neutral-400 gap-4">
                <div>&copy; 2026 D&amp;D Studio. Công nghệ cho cuộc sống hiện đại.</div>
                <div class="flex items-center gap-6 text-[11px] text-neutral-400">
                    <span class="flex items-center gap-1.5"><i class="fa-solid fa-lock text-white/80"></i> Thanh toán an toàn</span>
                    <span>Thẻ ngân hàng</span>
                    <span>Chuyển khoản</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- FLOATING AI CHATBOT COMPONENT (Thành viên 3) -->
    @include('components.ai-chat')

    <!-- AUTOCOMPLETE JAVASCRIPT LOGIC -->
    <script>
        (function() {
            const input = document.getElementById('autocomplete-input');
            const dropdown = document.getElementById('autocomplete-dropdown');
            const resultsContainer = document.getElementById('autocomplete-results');
            const countLabel = document.getElementById('autocomplete-count');
            const viewAllLink = document.getElementById('view-all-search');
            const clearBtn = document.getElementById('clear-search-btn');
            let debounceTimer = null;

            if (!input || !dropdown) return;

            input.addEventListener('input', function() {
                const query = this.value.trim();

                if (query.length > 0) {
                    clearBtn.classList.remove('hidden');
                } else {
                    clearBtn.classList.add('hidden');
                    dropdown.classList.add('hidden');
                    return;
                }

                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    fetchAutocomplete(query);
                }, 280);
            });

            clearBtn.addEventListener('click', function() {
                input.value = '';
                clearBtn.classList.add('hidden');
                dropdown.classList.add('hidden');
                input.focus();
            });

            async function fetchAutocomplete(query) {
                try {
                    const res = await fetch(`/api/products/autocomplete?q=${encodeURIComponent(query)}`);
                    const json = await res.json();

                    if (!json.success || !json.results || json.results.length === 0) {
                        resultsContainer.innerHTML = `
                            <div class="p-6 text-center text-slate-400 text-xs">
                                <i class="fa-solid fa-face-frown text-slate-300 text-2xl mb-2 block"></i>
                                Không tìm thấy thiết bị nào khớp với "<strong>${escapeHtml(query)}</strong>"
                            </div>
                        `;
                        countLabel.textContent = '0 kết quả';
                        viewAllLink.href = `/shop?q=${encodeURIComponent(query)}`;
                        dropdown.classList.remove('hidden');
                        return;
                    }

                    countLabel.textContent = `${json.results.length} gợi ý hàng đầu`;
                    viewAllLink.href = `/shop?q=${encodeURIComponent(query)}`;

                    resultsContainer.innerHTML = json.results.map(item => `
                        <a href="/products/${encodeURIComponent(item.slug)}" class="flex items-center gap-3 p-3 hover:bg-slate-50 transition-colors group">
                            <div class="w-12 h-12 rounded-xl bg-[#F1F5F9] flex items-center justify-center overflow-hidden shrink-0">
                                <img src="${item.image_url}" alt="${escapeHtml(item.name)}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" onerror="this.src='/images/placeholder.svg'">
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[10px] font-bold text-blue-600 uppercase tracking-wider">${escapeHtml(item.brand || '')}</span>
                                    <span class="text-[10px] text-slate-400">• ${escapeHtml(item.sku)}</span>
                                </div>
                                <h4 class="text-xs font-semibold text-slate-900 truncate group-hover:text-blue-600 transition-colors">${escapeHtml(item.name)}</h4>
                                <div class="flex items-baseline gap-2 mt-0.5">
                                    <span class="text-xs font-bold text-slate-900">${item.sale_price ? item.sale_price : item.price}</span>
                                    ${item.sale_price ? `<span class="text-[10px] text-slate-400 line-through">${item.price}</span>` : ''}
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-right text-slate-300 text-xs group-hover:text-blue-500 group-hover:translate-x-0.5 transition-all"></i>
                        </a>
                    `).join('');

                    dropdown.classList.remove('hidden');
                } catch (e) {
                    console.error('Lỗi tìm kiếm gợi ý:', e);
                }
            }

            // Đóng dropdown khi click ra ngoài
            document.addEventListener('click', function(e) {
                if (!document.getElementById('autocomplete-wrapper').contains(e.target)) {
                    dropdown.classList.add('hidden');
                }
            });

            function escapeHtml(str) {
                return (str || '').replace(/[&<>"']/g, function(m) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
                });
            }
        })();
    </script>

    <!-- DRAWER: DANH SÁCH YÊU THÍCH & ĐÃ XEM GẦN ĐÂY (THÀNH VIÊN 3) -->
    <div id="wishlist-backdrop" onclick="closeWishlistDrawer()" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden transition-opacity opacity-0" style="display: none;"></div>
    <div id="wishlist-drawer" class="fixed top-0 right-0 bottom-0 w-full max-w-md bg-white shadow-2xl z-50 transform translate-x-full transition-transform duration-300 flex flex-col hidden" style="display: none; transform: translateX(100%);">
        <!-- Drawer Header -->
        <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-red-50 text-red-500 flex items-center justify-center text-sm shadow-xs border border-red-100">
                    <i class="fa-solid fa-heart"></i>
                </div>
                <div>
                    <h3 class="font-extrabold text-sm text-slate-800">Bộ Sưu Tập Của Bạn</h3>
                    <p class="text-[11px] text-slate-400">Yêu thích & Sản phẩm vừa xem</p>
                </div>
            </div>
            <button type="button" onclick="closeWishlistDrawer()" class="w-8 h-8 rounded-xl hover:bg-slate-200/60 text-slate-400 hover:text-slate-600 flex items-center justify-center transition-colors cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Drawer Tabs -->
        <div class="flex p-2 bg-slate-100/80 border-b border-slate-200/60 text-xs font-semibold gap-1">
            <button
                type="button"
                id="tab-btn-wishlist"
                onclick="switchWishlistTab('wishlist')"
                class="flex-1 py-2 px-3 rounded-xl bg-white text-slate-800 shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer"
            >
                <i class="fa-solid fa-heart text-red-500 text-xs"></i>
                <span>Yêu thích</span>
                <span id="drawer-wishlist-count" class="ml-1 px-1.5 py-0.2 bg-red-100 text-red-700 text-[10px] font-bold rounded-full">{{ $wishlistCount ?? 0 }}</span>
            </button>
            <button
                type="button"
                id="tab-btn-recent"
                onclick="switchWishlistTab('recent')"
                class="flex-1 py-2 px-3 rounded-xl text-slate-500 hover:text-slate-800 transition-all flex items-center justify-center gap-1.5 cursor-pointer"
            >
                <i class="fa-solid fa-clock-rotate-left text-blue-500 text-xs"></i>
                <span>Đã xem gần đây</span>
                <span id="drawer-recent-count" class="hidden ml-1 px-1.5 py-0.2 bg-blue-100 text-blue-700 text-[10px] font-bold rounded-full">0</span>
            </button>
        </div>

        <!-- Drawer Content List -->
        <div id="drawer-items-list" class="flex-1 overflow-y-auto p-4 space-y-3">
            @guest
                <div class="py-12 text-center text-slate-400 text-xs">
                    <div class="w-16 h-16 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center text-2xl mx-auto mb-3 border border-rose-100">
                        <i class="fa-solid fa-heart-circle-exclamation"></i>
                    </div>
                    <p class="font-bold text-slate-700 mb-1">Đăng nhập để lưu yêu thích</p>
                    <p class="text-slate-400 max-w-xs mx-auto mb-4">Chỉ tài khoản đã đăng nhập mới có thể thêm và đồng bộ sản phẩm yêu thích.</p>
                    <div class="flex items-center justify-center gap-2">
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-colors">
                            Đăng nhập ngay
                        </a>
                        <a href="{{ route('register') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition-colors">
                            Đăng ký
                        </a>
                    </div>
                </div>
            @else
                <div class="py-12 text-center text-slate-400 text-xs">
                    <i class="fa-regular fa-heart text-4xl text-slate-300 mb-3 block"></i>
                    <p class="font-bold text-slate-600 mb-1">Chưa có sản phẩm yêu thích</p>
                    <p class="text-slate-400 mb-4">Hãy bấm vào biểu tượng trái tim ở các sản phẩm bạn ưng ý nhé.</p>
                    <a href="{{ route('shop.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-colors">
                        Khám phá thiết bị ngay
                    </a>
                </div>
            @endguest
        </div>

        <!-- Drawer Footer -->
        <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between">
            <a href="{{ route('shop.index') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1">
                <span>Khám phá thêm sản phẩm</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
            <a href="{{ route('compare.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900 flex items-center gap-1">
                <i class="fa-solid fa-scale-balanced text-xs text-slate-400"></i>
                <span>Đến So Sánh</span>
            </a>
        </div>
    </div>

    <div id="client-runtime-config"
         hidden
         data-authenticated="{{ auth()->check() ? 'true' : 'false' }}"
         data-login-url="{{ route('login') }}"
         data-register-url="{{ route('register') }}"
         data-wishlist-product-ids="{{ json_encode($wishlistProductIds ?? []) }}"></div>

    <script>
        let currentDrawerTab = 'wishlist';
        const clientRuntimeConfig = document.getElementById('client-runtime-config').dataset;
        window.__isCustomerAuthenticated = clientRuntimeConfig.authenticated === 'true';
        window.__loginUrl = clientRuntimeConfig.loginUrl;
        window.__registerUrl = clientRuntimeConfig.registerUrl;
        window.__wishlistProductIds = JSON.parse(clientRuntimeConfig.wishlistProductIds)
            .map(id => parseInt(id, 10))
            .filter(id => !isNaN(id));

        function escapeDrawerHtml(str) {
            return String(str || '').replace(/[&<>"']/g, function(m) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
            });
        }
        window.escapeHtml = escapeDrawerHtml;

        function updateWishlistCountUI(count) {
            const safeCount = Math.max(0, parseInt(count, 10) || 0);
            const badge = document.getElementById('wishlist-badge');
            const headerIcon = document.getElementById('wishlist-header-icon');
            const countLabel = document.getElementById('drawer-wishlist-count');

            if (countLabel) {
                countLabel.textContent = safeCount;
            }
            if (badge) {
                badge.textContent = safeCount > 0 ? String(safeCount) : '';
                badge.classList.toggle('hidden', safeCount === 0);
            }
            if (headerIcon) {
                headerIcon.className = safeCount > 0
                    ? 'fa-solid fa-heart text-red-500 text-xl leading-none'
                    : 'fa-regular fa-heart text-xl leading-none';
            }
        }

        function syncWishlistButtons() {
            const ids = window.__wishlistProductIds || [];
            document.querySelectorAll('[data-wishlist-btn]').forEach(btn => {
                const pid = parseInt(btn.getAttribute('data-wishlist-btn'), 10);
                const active = ids.includes(pid);
                const icon = btn.querySelector('i');
                const label = btn.querySelector('[data-wishlist-label]');

                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                btn.title = active ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích';

                if (icon) {
                    icon.className = active
                        ? 'fa-solid fa-heart text-xs text-red-500'
                        : 'fa-regular fa-heart text-xs text-slate-400';
                }
                if (label) {
                    label.textContent = active ? 'Đã yêu thích' : 'Yêu thích';
                    btn.classList.toggle('border-rose-200', active);
                    btn.classList.toggle('bg-rose-50', active);
                    btn.classList.toggle('text-rose-600', active);
                    btn.classList.toggle('border-slate-200', !active);
                    btn.classList.toggle('bg-white', !active);
                    btn.classList.toggle('text-slate-600', !active);
                }
            });
        }

        function promptWishlistLogin(message = 'Vui lòng đăng nhập để thêm sản phẩm vào danh sách yêu thích.') {
            if (window.showToast) {
                window.showToast(message, 'error');
            }
            const drawer = document.getElementById('wishlist-drawer');
            if (drawer && drawer.classList.contains('hidden')) {
                openWishlistDrawer('wishlist');
            } else {
                switchWishlistTab('wishlist');
            }
        }

        window.toggleWishlist = async function(productId, btn) {
            const pid = parseInt(productId, 10);
            if (isNaN(pid) || pid <= 0) return;

            if (!window.__isCustomerAuthenticated) {
                promptWishlistLogin();
                return;
            }

            if (btn) btn.disabled = true;

            try {
                const res = await fetch('/api/wishlist/toggle', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({ product_id: pid })
                });
                const data = await res.json();
                if (res.status === 401 || data.requires_auth) {
                    window.__isCustomerAuthenticated = false;
                    promptWishlistLogin(data.message || 'Vui lòng đăng nhập để thêm sản phẩm vào danh sách yêu thích.');
                    return;
                }
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Không thể cập nhật danh sách yêu thích.');
                }

                if (Array.isArray(data.wishlist_ids)) {
                    window.__wishlistProductIds = data.wishlist_ids.map(id => parseInt(id, 10));
                } else if (data.is_favorited) {
                    if (!window.__wishlistProductIds.includes(pid)) {
                        window.__wishlistProductIds.unshift(pid);
                    }
                } else {
                    window.__wishlistProductIds = window.__wishlistProductIds.filter(id => id !== pid);
                }

                syncWishlistButtons();
                updateWishlistCountUI(typeof data.count !== 'undefined' ? data.count : window.__wishlistProductIds.length);

                const drawer = document.getElementById('wishlist-drawer');
                if (drawer && !drawer.classList.contains('hidden') && currentDrawerTab === 'wishlist') {
                    loadWishlistItems();
                }

                if (window.showToast && data.message) {
                    window.showToast(data.message, 'success');
                }
            } catch (e) {
                if (window.showToast) {
                    window.showToast(e.message || 'Có lỗi xảy ra khi cập nhật yêu thích.', 'error');
                }
            } finally {
                if (btn) btn.disabled = false;
            }
        };

        function openWishlistDrawer(tab = 'wishlist') {
            const backdrop = document.getElementById('wishlist-backdrop');
            const drawer = document.getElementById('wishlist-drawer');
            if (!drawer || !backdrop) return;

            backdrop.style.display = 'block';
            backdrop.classList.remove('hidden');
            drawer.style.display = 'flex';
            drawer.classList.remove('hidden');

            setTimeout(() => {
                backdrop.classList.remove('opacity-0');
                drawer.classList.remove('translate-x-full');
                drawer.style.transform = 'translateX(0)';
            }, 10);

            switchWishlistTab(tab);
        }

        function closeWishlistDrawer() {
            const backdrop = document.getElementById('wishlist-backdrop');
            const drawer = document.getElementById('wishlist-drawer');
            if (!drawer || !backdrop) return;

            backdrop.classList.add('opacity-0');
            drawer.classList.add('translate-x-full');
            drawer.style.transform = 'translateX(100%)';

            setTimeout(() => {
                backdrop.classList.add('hidden');
                backdrop.style.display = 'none';
                drawer.classList.add('hidden');
                drawer.style.display = 'none';
            }, 300);
        }

        function switchWishlistTab(tab) {
            currentDrawerTab = tab;
            const tabWishlist = document.getElementById('tab-btn-wishlist');
            const tabRecent = document.getElementById('tab-btn-recent');

            if (tab === 'wishlist') {
                tabWishlist.className = 'flex-1 py-2 px-3 rounded-xl bg-white text-slate-800 shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer';
                tabRecent.className = 'flex-1 py-2 px-3 rounded-xl text-slate-500 hover:text-slate-800 transition-all flex items-center justify-center gap-1.5 cursor-pointer';
                loadWishlistItems();
            } else {
                tabRecent.className = 'flex-1 py-2 px-3 rounded-xl bg-white text-slate-800 shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer';
                tabWishlist.className = 'flex-1 py-2 px-3 rounded-xl text-slate-500 hover:text-slate-800 transition-all flex items-center justify-center gap-1.5 cursor-pointer';
                loadRecentlyViewedItems();
            }
        }

        function renderCollectionCard(item, options = {}) {
            const detailUrl = `/products/${encodeURIComponent(item.slug)}`;
            const safeName = escapeDrawerHtml(item.name);
            const safeBrand = escapeDrawerHtml(item.brand || '');
            const safeRootCat = escapeDrawerHtml(item.root_category_name || '');
            const safePrice = escapeDrawerHtml(item.price || '');
            const safeImg = escapeDrawerHtml(item.image_url || '/images/placeholder.svg');

            return `
                <div class="p-3 rounded-2xl border border-slate-100 hover:border-slate-200 bg-white shadow-2xs flex items-center gap-3 transition-all group">
                    <a href="${detailUrl}" class="w-16 h-16 rounded-xl bg-[#F1F5F9] overflow-hidden flex items-center justify-center shrink-0">
                        <img src="${safeImg}" alt="${safeName}" class="w-full h-full object-cover group-hover:scale-105 transition-transform" onerror="this.src='/images/placeholder.svg'">
                    </a>
                    <div class="flex-1 min-w-0">
                        <span class="text-[10px] font-bold text-blue-600 uppercase">${safeBrand}</span>
                        <a href="${detailUrl}" class="block">
                            <h4 class="text-xs font-bold text-slate-900 truncate mb-1 group-hover:text-blue-600 transition-colors">${safeName}</h4>
                        </a>
                        <div class="text-xs font-black text-slate-900">${safePrice}</div>
                        <div class="flex items-center gap-2 mt-2">
                            <a href="${detailUrl}" class="text-[11px] font-semibold text-blue-600 hover:underline">
                                Xem chi tiết
                            </a>
                            <span class="text-slate-200 text-xs">•</span>
                            <button type="button" onclick="addToCompareFromDrawer(${item.id}, ${item.root_category_id || 0}, '${safeRootCat}')" class="text-[11px] text-slate-500 hover:text-slate-800 cursor-pointer">
                                + So sánh
                            </button>
                        </div>
                    </div>
                    ${options.showRemove ? `
                        <button
                            type="button"
                            onclick="removeWishlistItem(${item.id})"
                            class="w-7 h-7 rounded-lg hover:bg-red-50 text-slate-300 hover:text-red-500 flex items-center justify-center transition-colors shrink-0 cursor-pointer"
                            title="Xóa khỏi yêu thích"
                        >
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>
                    ` : ''}
                </div>
            `;
        }

        function renderWishlistLoginPrompt() {
            return `
                <div class="py-12 text-center text-slate-400 text-xs">
                    <div class="w-16 h-16 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center text-2xl mx-auto mb-3 border border-rose-100">
                        <i class="fa-solid fa-heart-circle-exclamation"></i>
                    </div>
                    <p class="font-bold text-slate-700 mb-1">Đăng nhập để lưu yêu thích</p>
                    <p class="text-slate-400 max-w-xs mx-auto mb-4">Chỉ tài khoản đã đăng nhập mới có thể thêm và đồng bộ sản phẩm yêu thích.</p>
                    <div class="flex items-center justify-center gap-2">
                        <a href="${escapeDrawerHtml(window.__loginUrl || '/login')}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-colors">
                            Đăng nhập ngay
                        </a>
                        <a href="${escapeDrawerHtml(window.__registerUrl || '/register')}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition-colors">
                            Đăng ký
                        </a>
                    </div>
                </div>
            `;
        }

        async function loadWishlistItems() {
            const listEl = document.getElementById('drawer-items-list');

            if (!window.__isCustomerAuthenticated) {
                window.__wishlistProductIds = [];
                syncWishlistButtons();
                updateWishlistCountUI(0);
                listEl.innerHTML = renderWishlistLoginPrompt();
                return;
            }

            listEl.innerHTML = `
                <div class="py-12 text-center text-slate-400 text-xs">
                    <i class="fa-solid fa-circle-notch fa-spin text-2xl text-red-500 mb-2 block"></i>
                    Đang tải danh sách yêu thích...
                </div>
            `;

            try {
                const res = await fetch('/api/wishlist');
                const data = await res.json();
                if (!data.authenticated) {
                    window.__isCustomerAuthenticated = false;
                    window.__wishlistProductIds = [];
                    syncWishlistButtons();
                    updateWishlistCountUI(0);
                    listEl.innerHTML = renderWishlistLoginPrompt();
                    return;
                }
                const items = data.items || [];

                window.__wishlistProductIds = items.map(item => parseInt(item.id, 10)).filter(id => !isNaN(id));
                syncWishlistButtons();
                updateWishlistCountUI(items.length);

                if (items.length === 0) {
                    listEl.innerHTML = `
                        <div class="py-12 text-center text-slate-400 text-xs">
                            <i class="fa-regular fa-heart text-4xl text-slate-300 mb-3 block"></i>
                            <p class="font-bold text-slate-600 mb-1">Chưa có sản phẩm yêu thích</p>
                            <p class="text-slate-400 mb-4">Hãy bấm vào biểu tượng trái tim ở các sản phẩm bạn ưng ý nhé.</p>
                            <a href="/shop" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-colors">
                                Khám phá thiết bị ngay
                            </a>
                        </div>
                    `;
                    return;
                }

                listEl.innerHTML = items.map(item => renderCollectionCard(item, { showRemove: true })).join('');
            } catch (e) {
                listEl.innerHTML = `<div class="p-6 text-center text-xs text-red-500">Lỗi khi tải danh sách: ${escapeDrawerHtml(e.message)}</div>`;
            }
        }

        async function loadRecentlyViewedItems() {
            const listEl = document.getElementById('drawer-items-list');
            const recentBadge = document.getElementById('drawer-recent-count');
            listEl.innerHTML = `
                <div class="py-12 text-center text-slate-400 text-xs">
                    <i class="fa-solid fa-circle-notch fa-spin text-2xl text-blue-500 mb-2 block"></i>
                    Đang tải sản phẩm vừa xem...
                </div>
            `;

            try {
                const res = await fetch('/api/recently-viewed');
                const data = await res.json();
                const items = data.items || [];

                if (recentBadge) {
                    recentBadge.textContent = items.length;
                    recentBadge.classList.toggle('hidden', items.length === 0);
                }

                if (items.length === 0) {
                    listEl.innerHTML = `
                        <div class="py-12 text-center text-slate-400 text-xs">
                            <i class="fa-solid fa-clock-rotate-left text-4xl text-slate-300 mb-3 block"></i>
                            <p class="font-bold text-slate-600 mb-1">Chưa có lịch sử xem</p>
                            <p class="text-slate-400 mb-4">Các thiết bị bạn xem qua sẽ tự động lưu lại ở đây.</p>
                            <a href="/shop" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-colors">
                                Khám phá thiết bị ngay
                            </a>
                        </div>
                    `;
                    return;
                }

                listEl.innerHTML = items.map(item => renderCollectionCard(item, { showRemove: false })).join('');
            } catch (e) {
                listEl.innerHTML = `<div class="p-6 text-center text-xs text-red-500">Lỗi khi tải lịch sử: ${escapeDrawerHtml(e.message)}</div>`;
            }
        }

        async function removeWishlistItem(productId) {
            await window.toggleWishlist(productId);
        }

        function addToCompareFromDrawer(productId, rootCatId, rootCatName) {
            productId = parseInt(productId, 10);
            if (isNaN(productId) || productId <= 0) return;

            let ids = [];
            const compareCatId = localStorage.getItem('smarttech_compare_root_id');
            const compareCatName = localStorage.getItem('smarttech_compare_root_name') || 'khác';

            try {
                ids = JSON.parse(localStorage.getItem('smarttech_compare_ids') || '[]');
                if (!Array.isArray(ids)) ids = [];
            } catch (e) {
                ids = [];
            }

            ids = ids.map(id => parseInt(id, 10)).filter(id => !isNaN(id) && id > 0);

            if (ids.length > 0 && compareCatId && rootCatId && parseInt(compareCatId, 10) !== parseInt(rootCatId, 10)) {
                const confirmChange = confirm(
                    `Bảng so sánh hiện đang có thiết bị thuộc nhóm "${compareCatName}".\n\n` +
                    `Hệ thống chỉ hỗ trợ so sánh giữa các thiết bị cùng nhóm danh mục (ví dụ: Máy tính với Máy tính, Điện thoại với Điện thoại).\n\n` +
                    `Bạn có muốn tạo bảng so sánh mới cho nhóm "${rootCatName}" với thiết bị này không?`
                );

                if (!confirmChange) {
                    return;
                }

                ids = [productId];
                localStorage.setItem('smarttech_compare_ids', JSON.stringify(ids));
                if (rootCatId) {
                    localStorage.setItem('smarttech_compare_root_id', rootCatId);
                    localStorage.setItem('smarttech_compare_root_name', rootCatName);
                }
                window.location.href = `/compare?ids=${productId}`;
                return;
            }

            if (!ids.includes(productId)) {
                if (ids.length >= 3) {
                    alert('Bảng so sánh đã đủ 3 thiết bị. Chuyển sang bảng so sánh để quản lý.');
                    window.location.href = `/compare?ids=${ids.join(',')}`;
                    return;
                }
                ids.push(productId);
                localStorage.setItem('smarttech_compare_ids', JSON.stringify(ids));
                if (rootCatId) {
                    localStorage.setItem('smarttech_compare_root_id', rootCatId);
                    localStorage.setItem('smarttech_compare_root_name', rootCatName);
                }
            }
            window.location.href = `/compare?ids=${ids.join(',')}`;
        }

        // Đóng User Dropdown khi click ra ngoài
        document.addEventListener('click', function(e) {
            const container = document.getElementById('user-menu-container');
            const dropdown = document.getElementById('user-dropdown');
            if (container && dropdown && !container.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });

        // Tự động đồng bộ badge & nút yêu thích khi load trang
        document.addEventListener('DOMContentLoaded', function() {
            syncWishlistButtons();
            if (!window.__isCustomerAuthenticated) {
                updateWishlistCountUI(0);
                return;
            }
            fetch('/api/wishlist')
                .then(r => r.json())
                .then(data => {
                    if (data && data.authenticated && Array.isArray(data.items)) {
                        window.__wishlistProductIds = data.items.map(item => parseInt(item.id, 10)).filter(id => !isNaN(id));
                        syncWishlistButtons();
                        updateWishlistCountUI(data.items.length);
                    }
                })
                .catch(() => {});
        });

        // Toggle User Account Dropdown
        function toggleUserDropdown() {
            const dropdown = document.getElementById('user-dropdown');
            const notifDropdown = document.getElementById('notif-dropdown');
            if (notifDropdown) {
                notifDropdown.classList.add('hidden');
            }
            if (dropdown) {
                dropdown.classList.toggle('hidden');
            }
        }

        function toggleNotifDropdown() {
            const notifDropdown = document.getElementById('notif-dropdown');
            const userDropdown = document.getElementById('user-dropdown');
            if (userDropdown) {
                userDropdown.classList.add('hidden');
            }
            if (notifDropdown) {
                notifDropdown.classList.toggle('hidden');
            }
        }

        function updateHeaderNotifBadge(count) {
            const badge = document.getElementById('header-notif-badge');
            const subtitle = document.getElementById('header-notif-subtitle');
            const readAllBtn = document.getElementById('header-notif-read-all-btn');
            const num = Math.max(0, Number(count || 0));

            if (badge) {
                if (num > 0) {
                    badge.textContent = num > 99 ? '99+' : String(num);
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }
            if (subtitle) {
                if (num > 0) {
                    subtitle.textContent = `${num} chưa đọc`;
                    subtitle.classList.remove('hidden');
                } else {
                    subtitle.classList.add('hidden');
                }
            }
            if (readAllBtn) {
                readAllBtn.classList.toggle('hidden', num <= 0);
            }
        }

        function handleHeaderNotifClick(event, anchor) {
            const isUnread = anchor.getAttribute('data-notif-unread') === '1';
            const notifId = anchor.getAttribute('data-notif-id');
            const href = anchor.getAttribute('href');

            if (!isUnread || !notifId) {
                return true;
            }

            event.preventDefault();
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            fetch(`/notifications/${encodeURIComponent(notifId)}/read`, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
            })
                .then(res => res.ok ? res.json() : null)
                .then(data => {
                    anchor.setAttribute('data-notif-unread', '0');
                    anchor.classList.remove('bg-blue-50/50');
                    anchor.querySelector('[data-notif-dot]')?.classList.add('hidden');
                    if (data && typeof data.unread_count !== 'undefined') {
                        updateHeaderNotifBadge(data.unread_count);
                    }
                })
                .catch(() => {})
                .finally(() => {
                    if (href) {
                        window.location.href = href;
                    }
                });

            return false;
        }

        function markAllHeaderNotifsRead() {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            fetch('/notifications/read-all', {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
            })
                .then(res => res.ok ? res.json() : null)
                .then(() => {
                    updateHeaderNotifBadge(0);
                    document.querySelectorAll('#header-notif-list [data-notif-unread="1"]').forEach(el => {
                        el.setAttribute('data-notif-unread', '0');
                        el.classList.remove('bg-blue-50/50');
                        el.querySelector('[data-notif-dot]')?.classList.add('hidden');
                    });
                })
                .catch(() => {});
        }

        // Real-time đồng bộ Chuông & Toast thông báo Khách hàng mỗi 10 giây (khi đã đăng nhập & tab đang mở)
        @auth
        (function initCustomerNotifRealtime() {
            const listEl = document.getElementById('header-notif-list');
            if (!listEl) return;
            const storageKey = 'customer_notif_seen_' + @js((string) auth()->id());
            let fetching = false;

            let toastContainer = document.getElementById('customer-realtime-toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.id = 'customer-realtime-toast-container';
                toastContainer.setAttribute('aria-live', 'polite');
                toastContainer.className = 'fixed bottom-24 left-4 right-4 sm:left-auto sm:right-5 sm:w-96 z-50 flex flex-col gap-2.5 pointer-events-none';
                document.body.appendChild(toastContainer);
            }

            function escHtml(v) {
                return String(v ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
            }

            function loadSeenIds() {
                try {
                    const raw = sessionStorage.getItem(storageKey);
                    if (raw === null) return null;
                    const parsed = JSON.parse(raw);
                    return Array.isArray(parsed) ? new Set(parsed) : new Set();
                } catch (_) {
                    return new Set();
                }
            }

            function saveSeenIds(seenSet) {
                try {
                    sessionStorage.setItem(storageKey, JSON.stringify(Array.from(seenSet).slice(-100)));
                } catch (_) {
                    // Bỏ qua nếu sessionStorage bị khóa
                }
            }

            function customerToastMeta(item) {
                const cat = item.category || '';
                if (cat === 'order') return { ring: 'border-l-emerald-500', badge: 'bg-emerald-100 text-emerald-700', label: 'Đơn hàng' };
                if (cat === 'trade_in') return { ring: 'border-l-blue-600', badge: 'bg-blue-100 text-blue-700', label: 'Thu cũ đổi mới' };
                if (cat === 'student_verification') return { ring: 'border-l-indigo-600', badge: 'bg-indigo-100 text-indigo-700', label: 'Ưu đãi HSSV' };
                if (cat === 'product_question_answered') return { ring: 'border-l-cyan-600', badge: 'bg-cyan-100 text-cyan-700', label: 'Hỏi & đáp' };
                return { ring: 'border-l-slate-700', badge: 'bg-slate-100 text-slate-700', label: 'Thông báo mới' };
            }

            function showCustomerNotifToast(item) {
                while (toastContainer.children.length >= 3) {
                    toastContainer.firstElementChild?.remove();
                }

                const meta = customerToastMeta(item);
                const card = document.createElement('div');
                card.className = `pointer-events-auto rounded-2xl bg-white border border-slate-200 border-l-4 ${meta.ring} shadow-2xl p-3.5 transition-all duration-300 opacity-0 translate-y-2`;
                card.innerHTML = `
                    <div class="flex items-start justify-between gap-2">
                        <a href="${escHtml(item.url)}"
                           data-notif-id="${escHtml(item.id)}"
                           data-notif-unread="1"
                           onclick="return handleHeaderNotifClick(event, this)"
                           class="min-w-0 flex-1 group">
                            <div class="flex items-center gap-1.5 mb-1">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${meta.badge}">${escHtml(meta.label)}</span>
                                <span class="text-[10px] text-slate-400">${escHtml(item.time_ago || 'Vừa xong')}</span>
                            </div>
                            <p class="text-xs font-bold text-slate-900 group-hover:text-blue-600 transition-colors line-clamp-1">${escHtml(item.title)}</p>
                            <p class="text-[11px] text-slate-600 mt-0.5 line-clamp-2 leading-snug">${escHtml(item.message)}</p>
                        </a>
                        <button type="button" data-toast-close class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer shrink-0" aria-label="Đóng">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>
                `;

                const dismiss = () => {
                    card.classList.add('opacity-0', 'translate-y-2');
                    setTimeout(() => card.remove(), 250);
                };

                let timer = setTimeout(dismiss, 7000);
                card.addEventListener('mouseenter', () => clearTimeout(timer));
                card.addEventListener('mouseleave', () => { timer = setTimeout(dismiss, 3500); });
                card.querySelector('[data-toast-close]')?.addEventListener('click', dismiss);

                toastContainer.appendChild(card);
                requestAnimationFrame(() => {
                    card.classList.remove('opacity-0', 'translate-y-2');
                });
            }

            async function syncCustomerNotifs() {
                if (fetching || document.visibilityState === 'hidden') return;
                fetching = true;
                try {
                    const res = await fetch('/notifications/live', { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                    if (!res.ok) return;
                    const data = await res.json();
                    updateHeaderNotifBadge(Number(data.unread_count || 0));

                    if (Array.isArray(data.items)) {
                        if (data.items.length > 0) {
                            listEl.innerHTML = data.items.map(item => `
                                <a href="${escHtml(item.url)}"
                                   data-notif-id="${escHtml(item.id)}"
                                   data-notif-unread="${item.is_unread ? '1' : '0'}"
                                   onclick="return handleHeaderNotifClick(event, this)"
                                   class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 transition-colors ${item.is_unread ? 'bg-blue-50/50' : ''}">
                                    <span data-notif-dot class="mt-1.5 w-2 h-2 rounded-full bg-blue-600 shrink-0 ${item.is_unread ? '' : 'hidden'}"></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-bold text-slate-900 truncate">${escHtml(item.title)}</p>
                                        <p class="text-[11px] text-slate-600 mt-0.5 line-clamp-2">${escHtml(item.message)}</p>
                                        <span class="block text-[10px] text-slate-400 mt-1">${escHtml(item.time_ago)}</span>
                                    </div>
                                </a>
                            `).join('');
                        }

                        let seen = loadSeenIds();
                        if (seen === null) {
                            seen = new Set(data.items.map(i => String(i.id)));
                            saveSeenIds(seen);
                        } else {
                            const freshUnread = data.items.filter(i => i.is_unread && !seen.has(String(i.id)));
                            if (freshUnread.length > 0) {
                                freshUnread.slice(0, 3).reverse().forEach(showCustomerNotifToast);
                            }
                            data.items.forEach(i => seen.add(String(i.id)));
                            saveSeenIds(seen);
                        }
                    }
                } catch (_) {
                    // Bỏ qua lỗi mạng tạm thời
                } finally {
                    fetching = false;
                }
            }

            syncCustomerNotifs();
            setInterval(syncCustomerNotifs, 10000);
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') syncCustomerNotifs();
            });
        })();
        @endauth

        // Close user & notification dropdowns when clicking outside or pressing Escape
        document.addEventListener('click', function(e) {
            const wrapper = document.getElementById('user-menu-wrapper');
            const dropdown = document.getElementById('user-dropdown');
            if (wrapper && dropdown && !wrapper.contains(e.target)) {
                dropdown.classList.add('hidden');
            }

            const notifWrapper = document.getElementById('notif-menu-wrapper');
            const notifDropdown = document.getElementById('notif-dropdown');
            if (notifWrapper && notifDropdown && !notifWrapper.contains(e.target)) {
                notifDropdown.classList.add('hidden');
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.getElementById('user-dropdown')?.classList.add('hidden');
                document.getElementById('notif-dropdown')?.classList.add('hidden');
            }
        });

        // ⌘K / Ctrl+K shortcut to focus search input
        document.addEventListener('keydown', function(e) {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                const searchInput = document.getElementById('autocomplete-input');
                if (searchInput) {
                    searchInput.focus();
                    searchInput.select();
                }
            }
        });

        // 3D Tilt Micro-interactions
        function initTiltEffects() {
            const tiltElements = document.querySelectorAll('.tilt-card, [data-tilt]');
            tiltElements.forEach(card => {
                if (card.dataset.tiltInitialized) return;
                card.dataset.tiltInitialized = 'true';
                
                card.addEventListener('mousemove', e => {
                    const rect = card.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;
                    const centerX = rect.width / 2;
                    const centerY = rect.height / 2;
                    const rotateX = ((y - centerY) / centerY) * -5;
                    const rotateY = ((x - centerX) / centerX) * 5;
                    card.style.transform = `perspective(1000px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg) translateY(-4px)`;
                });
                card.addEventListener('mouseleave', () => {
                    card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) translateY(0px)';
                });
            });
        }
        document.addEventListener('DOMContentLoaded', initTiltEffects);
        window.initTiltEffects = initTiltEffects;

        // Toast Notification System
        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const toast = document.createElement('div');
            const isSuccess = type === 'success';
            toast.className = `flex items-center gap-2.5 px-4 py-3 rounded-2xl shadow-xl text-xs font-semibold text-white transition-all transform duration-300 translate-y-2 opacity-0 ${isSuccess ? 'bg-zinc-900 border border-zinc-700' : 'bg-rose-600 border border-rose-500'}`;
            toast.innerHTML = `
                <i class="fa-solid ${isSuccess ? 'fa-circle-check text-emerald-400' : 'fa-circle-exclamation text-white'} text-sm"></i>
                <span>${escapeDrawerHtml(message)}</span>
            `;

            container.appendChild(toast);
            setTimeout(() => {
                toast.classList.remove('translate-y-2', 'opacity-0');
            }, 10);

            setTimeout(() => {
                toast.classList.add('opacity-0', 'translate-y-2');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        window.showToast = showToast;

        // AJAX Add to Cart Handler
        async function addToCart(variantId, quantity = 1, sourceEl = null) {
            const triggerEl = sourceEl || (window.event && window.event.currentTarget instanceof Element ? window.event.currentTarget : null);

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch('/cart/add', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        variant_id: variantId,
                        quantity: quantity
                    })
                });

                if (res.redirected) {
                    window.location.href = res.url;
                    return;
                }

                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const msg = Object.values(data.errors || {}).flat()[0] || data.message || 'Không thể thêm sản phẩm vào giỏ hàng.';
                    showToast(msg, 'error');
                    return;
                }

                const badges = document.querySelectorAll('[data-cart-count]');
                const current = badges.length > 0 ? (parseInt(badges[0].textContent.trim(), 10) || 0) : 0;
                const nextCount = typeof data.cart_count !== 'undefined' ? Number(data.cart_count) : current + quantity;

                if (window.DndAddToCartEffect && typeof window.DndAddToCartEffect.trigger === 'function') {
                    window.DndAddToCartEffect.trigger(triggerEl, nextCount);
                } else {
                    badges.forEach(badge => {
                        badge.textContent = nextCount;
                    });
                }

                showToast(data.message || 'Đã thêm sản phẩm vào giỏ hàng!', 'success');
            } catch (err) {
                window.location.href = `/cart`;
            }
        }
        window.addToCart = addToCart;
    </script>

    <x-add-to-cart-effects />

    <x-rate-limit-modal
        :lock="$rateLimitLock ?? ($activeRateLimitLock ?? null)"
        :overlay-host="(bool) ($isRateLimitOverlayHost ?? false)"
    />

    <!-- Global Toast Container -->
    <div id="toast-container" class="fixed bottom-6 right-6 z-50 flex flex-col gap-2 max-w-sm pointer-events-none"></div>

    <!-- Floating Corner Promo Banner (Bottom-Left) -->
    @if(! empty($floatingBanner))
        @php
            $floatingBg = ! empty($floatingBanner->bg_color) ? e($floatingBanner->bg_color) : '';
            $floatingText = ! empty($floatingBanner->text_color) ? e($floatingBanner->text_color) : '';
        @endphp
        <div id="floating-promo-widget"
             data-banner-id="{{ $floatingBanner->id }}"
             data-banner-impression="{{ $floatingBanner->id }}"
             data-promo-bg="{{ $floatingBg }}"
             data-promo-text="{{ $floatingText }}"
             class="hidden fixed bottom-5 left-5 z-30 w-52 sm:w-60 rounded-2xl overflow-hidden shadow-2xl border border-slate-200/90 bg-white group">
            <button type="button"
                    data-dismiss-floating-promo
                    class="absolute top-2 right-2 z-20 w-6 h-6 rounded-full bg-slate-900/75 hover:bg-slate-900 text-white flex items-center justify-center text-[11px] cursor-pointer"
                    aria-label="Đóng quảng cáo góc">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <a href="{{ route('banners.go', $floatingBanner) }}"
               @if($floatingBanner->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif
               class="block">
                <div class="aspect-[16/10] bg-slate-900 overflow-hidden relative">
                    <img src="{{ $floatingBanner->image_url }}"
                         alt="{{ $floatingBanner->alt_text ?: $floatingBanner->title }}"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                         onerror="this.src='/images/placeholder.svg'">
                    @if(! empty($floatingBanner->badge_text))
                        <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full {{ $floatingBanner->themeBadgeClass() }} text-[9px] font-black uppercase tracking-wider">
                            {{ $floatingBanner->badge_text }}
                        </span>
                    @endif
                </div>
                <div class="p-2.5 space-y-0.5">
                    <div class="text-xs font-extrabold leading-snug line-clamp-2">{{ $floatingBanner->title }}</div>
                    @if(! empty($floatingBanner->cta_text))
                        <div class="text-[10px] font-bold opacity-85 flex items-center gap-1">
                            <span>{{ $floatingBanner->cta_text }}</span>
                            <span>&rarr;</span>
                        </div>
                    @endif
                </div>
            </a>
        </div>
    @endif

    <!-- Welcome / Promo Popup Modal -->
    @if(! empty($popupBanner) && (($popupBanner->popup_scope ?: 'home') === 'all' || request()->routeIs('home')))
        @php
            $popupCoupon = $popupBanner->coupon_id ? ($bannerCouponsMap[$popupBanner->coupon_id] ?? null) : null;
        @endphp
        <div id="marketing-popup-modal"
             data-popup-id="{{ $popupBanner->id }}"
             data-popup-delay="{{ (int) ($popupBanner->display_delay_seconds ?? 2) }}"
             data-popup-frequency="{{ $popupBanner->popup_frequency ?: 'once_per_day' }}"
             role="dialog"
             aria-modal="true"
             aria-label="{{ $popupBanner->title }}"
             class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/65 backdrop-blur-xs">
            <div class="relative w-full max-w-lg rounded-3xl overflow-hidden bg-white shadow-2xl border border-slate-200">
                <button type="button"
                        onclick="window.closeMarketingPopup && window.closeMarketingPopup()"
                        class="absolute top-3 right-3 z-20 w-8 h-8 rounded-full bg-slate-900/75 hover:bg-slate-900 text-white flex items-center justify-center cursor-pointer transition-colors"
                        aria-label="Đóng popup quảng cáo">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>

                <a href="{{ route('banners.go', $popupBanner) }}"
                   @if($popupBanner->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif
                   class="block relative aspect-[4/3] bg-slate-900 overflow-hidden">
                    <picture>
                        @if(! empty($popupBanner->mobile_image_url))
                            <source media="(max-width: 639px)" srcset="{{ $popupBanner->mobile_image_url }}">
                        @endif
                        <img src="{{ $popupBanner->image_url }}"
                             alt="{{ $popupBanner->alt_text ?: $popupBanner->title }}"
                             class="w-full h-full object-cover"
                             onerror="this.src='/images/placeholder.svg'">
                    </picture>

                    @if($popupBanner->show_overlay)
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/35 to-transparent p-6 flex flex-col justify-end text-white space-y-1.5">
                            @if(! empty($popupBanner->badge_text))
                                <span class="px-2.5 py-0.5 rounded-full {{ $popupBanner->themeBadgeClass() }} text-[10px] font-black uppercase tracking-wider w-fit">
                                    {{ $popupBanner->badge_text }}
                                </span>
                            @endif
                            <h3 class="text-lg sm:text-xl font-black leading-snug">{{ $popupBanner->title }}</h3>
                            @if(! empty($popupBanner->subtitle))
                                <p class="text-xs text-slate-200 line-clamp-2">{{ $popupBanner->subtitle }}</p>
                            @endif
                        </div>
                    @endif
                </a>

                <div class="p-4 bg-white flex flex-wrap items-center justify-between gap-3">
                    @if($popupCoupon)
                        <button type="button"
                                onclick="window.copyPromoCode && window.copyPromoCode('{{ $popupCoupon->code }}')"
                                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 text-xs font-bold cursor-pointer">
                            <i class="fa-solid fa-ticket"></i>
                            <span>Lưu mã: <strong class="font-mono">{{ $popupCoupon->code }}</strong></span>
                            <i class="fa-regular fa-copy text-[11px]"></i>
                        </button>
                    @else
                        <span class="text-xs font-medium text-slate-500">Ưu đãi chính hãng độc quyền tại D&amp;D.</span>
                    @endif

                    <a href="{{ route('banners.go', $popupBanner) }}"
                       @if($popupBanner->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif
                       class="px-5 py-2.5 rounded-full {{ $popupBanner->themeCtaClass() }} text-xs font-bold shadow-xs transition-colors">
                        {{ $popupBanner->cta_text ?: 'Khám phá ngay' }} &rarr;
                    </a>
                </div>
            </div>
        </div>
    @endif

    <script>
        // Copy promo code helper
        window.copyPromoCode = function(code) {
            if (!code) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code).then(() => {
                    window.showToast && window.showToast(`Đã sao chép mã giảm giá [${code}]!`, 'success');
                }).catch(() => {
                    window.showToast && window.showToast(`Mã giảm giá của bạn: ${code}`, 'success');
                });
            } else {
                window.showToast && window.showToast(`Mã giảm giá của bạn: ${code}`, 'success');
            }
        };

        // Top Bar rotation + session dismiss
        (function initTopPromoBar() {
            const bar = document.getElementById('top-promo-bar');
            if (!bar) return;
            if (sessionStorage.getItem('dnd_topbar_closed') === '1') {
                bar.classList.add('hidden');
                return;
            }
            const items = bar.querySelectorAll('.top-bar-item');
            const applyTheme = (item) => {
                bar.style.backgroundColor = item.getAttribute('data-bar-bg') || '';
                bar.style.color = item.getAttribute('data-bar-text') || '';
            };
            if (items.length > 0) {
                applyTheme(items[0]);
            }
            if (items.length <= 1) return;
            const baseClass = 'text-xs sm:text-[13px] font-medium py-2 px-4 border-b transition-all duration-300';
            let idx = 0;
            setInterval(() => {
                items[idx].classList.add('hidden');
                items[idx].classList.remove('flex');
                idx = (idx + 1) % items.length;
                const next = items[idx];
                next.classList.remove('hidden');
                next.classList.add('flex');
                const cls = next.getAttribute('data-bar-class') || '';
                bar.className = `${cls} ${baseClass}`;
                applyTheme(next);
            }, 5000);
        })();

        // Floating Corner Widget
        (function initFloatingPromo() {
            const widget = document.getElementById('floating-promo-widget');
            if (!widget) return;
            const id = widget.getAttribute('data-banner-id');
            const background = widget.dataset.promoBg;
            const text = widget.dataset.promoText;
            if (background || text) {
                widget.style.backgroundColor = background || '#ffffff';
                widget.style.color = text || '#0f172a';
            }
            if (sessionStorage.getItem('dnd_floating_closed_' + id) === '1') {
                return;
            }
            widget.classList.remove('hidden');
            window.dismissFloatingPromo = function(bannerId) {
                widget.classList.add('hidden');
                sessionStorage.setItem('dnd_floating_closed_' + bannerId, '1');
            };
            widget.querySelector('[data-dismiss-floating-promo]')?.addEventListener('click', () => {
                window.dismissFloatingPromo(id);
            });
        })();

        // Popup Marketing Modal with frequency capping
        (function initMarketingPopup() {
            const modal = document.getElementById('marketing-popup-modal');
            if (!modal) return;

            const id = modal.getAttribute('data-popup-id');
            const delay = Math.max(0, parseInt(modal.getAttribute('data-popup-delay') || '2', 10)) * 1000;
            const freq = modal.getAttribute('data-popup-frequency') || 'once_per_day';
            const today = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Ho_Chi_Minh' }).format(new Date());
            const storageKey = 'dnd_popup_seen_' + id;

            let shouldShow = true;
            if (freq === 'once_per_session') {
                shouldShow = sessionStorage.getItem(storageKey) !== '1';
            } else if (freq === 'once_per_day') {
                shouldShow = localStorage.getItem(storageKey) !== today;
            }

            if (!shouldShow) return;

            function markSeen() {
                if (freq === 'once_per_session') {
                    sessionStorage.setItem(storageKey, '1');
                } else if (freq === 'once_per_day') {
                    localStorage.setItem(storageKey, today);
                }
            }

            window.closeMarketingPopup = function() {
                modal.classList.add('hidden');
                markSeen();
            };

            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    window.closeMarketingPopup();
                }
            });

            setTimeout(() => {
                modal.classList.remove('hidden');
                markSeen();
                window.trackBannerImpressions && window.trackBannerImpressions([parseInt(id, 10)]);
            }, delay);
        })();

        // Viewport Impression Tracker (IntersectionObserver)
        (function initBannerImpressionTracker() {
            const trackedIds = new Set();
            let pendingIds = [];
            let flushTimer = null;

            function sendBatch(ids) {
                if (!ids || ids.length === 0) return;
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                fetch('/api/banners/impressions', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ banner_ids: ids })
                }).catch(() => {});
            }

            window.trackBannerImpressions = function(ids) {
                const fresh = (ids || []).filter((id) => Number.isInteger(id) && id > 0 && !trackedIds.has(id));
                if (fresh.length === 0) return;
                fresh.forEach((id) => trackedIds.add(id));
                sendBatch(fresh);
            };

            function scheduleFlush() {
                if (flushTimer) return;
                flushTimer = setTimeout(() => {
                    const batch = pendingIds.splice(0, 20);
                    flushTimer = null;
                    sendBatch(batch);
                }, 400);
            }

            const elements = document.querySelectorAll('[data-banner-impression]');
            if (elements.length === 0 || !('IntersectionObserver' in window)) return;

            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    const id = parseInt(entry.target.getAttribute('data-banner-impression') || '0', 10);
                    if (id > 0 && !trackedIds.has(id)) {
                        trackedIds.add(id);
                        pendingIds.push(id);
                        scheduleFlush();
                    }
                    observer.unobserve(entry.target);
                });
            }, { threshold: 0.35 });

            elements.forEach((el) => observer.observe(el));
        })();
    </script>

    @stack('scripts')
</body>
</html>
