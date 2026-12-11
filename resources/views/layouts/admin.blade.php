<!DOCTYPE html>
<html lang="vi" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Quản trị hệ thống') - D&D Admin</title>

    <!-- Google Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Styles & Bundled Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .admin-sidebar {
            background-color: #ffffff !important;
            border-right: 1px solid #e2e8f0 !important;
        }
        .admin-nav-link {
            color: #475569 !important;
            display: flex;
            align-items: center;
            gap: 0.625rem;
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.75rem;
            font-weight: 500;
            transition: all 0.15s ease;
        }
        .admin-nav-link:hover {
            color: #1d4ed8 !important;
            background-color: #f8fafc !important;
        }
        .admin-nav-link:hover svg {
            color: #1d4ed8 !important;
        }
        .admin-nav-link.active {
            color: #ffffff !important;
            background-color: #2563eb !important;
            font-weight: 600;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }
        .admin-nav-link.active svg {
            color: #ffffff !important;
        }
    </style>
</head>
<body class="min-h-full flex bg-slate-50 text-slate-800 antialiased selection:bg-blue-600 selection:text-white" x-data="{ sidebarOpen: false }">

    <!-- Mobile Sidebar Backdrop -->
    <div x-show="sidebarOpen"
         x-cloak
         @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-xs lg:hidden"
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
    </div>

    <!-- Sidebar (Clean Light White - Cohesive with Store Theme) -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="admin-sidebar fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 ease-in-out lg:sticky lg:top-0 lg:bottom-auto lg:h-screen lg:self-start shrink-0 shadow-sm lg:shadow-none">

        <!-- Brand & Workspace Header -->
        <div class="flex-1 min-h-0 flex flex-col">
            <div class="h-16 px-5 border-b border-slate-200 flex items-center justify-between shrink-0">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 group">
                    <span class="text-xl font-black tracking-tight text-slate-900 group-hover:text-blue-600 transition-colors">
                        D&D<span class="text-blue-600 font-extrabold text-2xl leading-none">.</span>
                    </span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-blue-50 text-blue-600 border border-blue-200 uppercase tracking-wider">
                        ADMIN
                    </span>
                </a>

                <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-700 p-1">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Navigation Sections -->
            <nav class="flex-1 min-h-0 p-3.5 space-y-5 overflow-y-auto">

                <!-- Group: CORE / TỔNG QUAN -->
                @if(auth()->user()->hasPermission('view_dashboard'))
                    <div class="space-y-1">
                        <span class="px-3 text-[10px] font-mono uppercase tracking-wider text-slate-400 font-bold">TỔNG QUAN</span>

                        <a href="{{ route('admin.dashboard') }}"
                           class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.dashboard') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                            </svg>
                            <span>Dashboard Báo cáo</span>
                        </a>
                    </div>
                @endif

                <!-- Group: BẢO MẬT & PHÂN QUYỀN (RBAC) -->
                @if(auth()->user()->hasPermission('manage_roles') || auth()->user()->hasPermission('manage_users'))
                    <div class="space-y-1">
                        <span class="px-3 text-[10px] font-mono uppercase tracking-wider text-slate-400 font-bold">BẢO MẬT &amp; NHÂN SỰ</span>

                        @if(auth()->user()->hasPermission('manage_roles'))
                            <a href="{{ route('admin.roles.index') }}"
                               class="admin-nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.roles.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                                <span>Ma trận Phân quyền (RBAC)</span>
                            </a>
                        @endif

                        @if(auth()->user()->hasPermission('manage_users'))
                            <a href="{{ route('admin.staff.index') }}"
                               class="admin-nav-link {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.staff.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                                </svg>
                                <span>Quản lý Nhân sự</span>
                            </a>
                        @endif

                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.branches.index') }}"
                               class="admin-nav-link {{ request()->routeIs('admin.branches.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.branches.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                <span>Quản lý Chi nhánh</span>
                            </a>

                            <a href="{{ route('admin.settings.store.edit') }}"
                               class="admin-nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.settings.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span>Địa chỉ &amp; Vận chuyển</span>
                            </a>
                        @endif
                    </div>
                @endif

                <!-- Group: CÁC MODULE CHUYÊN MÔN -->
                @if(auth()->user()->isStaff() || auth()->user()->hasPermission('manage_products') || auth()->user()->hasPermission('manage_categories') || auth()->user()->hasPermission('manage_orders') || auth()->user()->hasPermission('view_inventory') || auth()->user()->hasPermission('manage_coupons') || auth()->user()->hasPermission('manage_reviews') || auth()->user()->hasPermission('manage_banners') || auth()->user()->hasPermission('manage_loyalty'))
                    <div class="space-y-1">
                        <span class="px-3 text-[10px] font-mono uppercase tracking-wider text-slate-400 font-bold">NGHIỆP VỤ CỬA HÀNG</span>

                        @if(auth()->user()->isStaff())
                            <a href="{{ route('admin.quick-lookup.index') }}"
                               class="admin-nav-link {{ request()->routeIs('admin.quick-lookup.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.quick-lookup.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <span>Tra cứu SP nhanh (CSKH)</span>
                            </a>
                        @endif

                        @if(auth()->user()->hasPermission('manage_orders') || auth()->user()->hasPermission('view_inventory') || auth()->user()->isStaff())
                            <a href="{{ route('admin.orders.index') }}"
                               class="admin-nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.orders.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                </svg>
                                <span>Đơn hàng &amp; Vận chuyển</span>
                            </a>

                            @if(auth()->user()->hasPermission('manage_orders'))
                                <a href="{{ route('admin.service-requests.index') }}"
                                   class="admin-nav-link {{ request()->routeIs('admin.service-requests.*', 'admin.service-slots.*') ? 'active' : '' }}">
                                    <svg class="w-4 h-4 {{ request()->routeIs('admin.service-requests.*', 'admin.service-slots.*') ? 'text-white' : 'text-blue-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h8m-8 5h8m-8 5h4m-7 4h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                    </svg>
                                    <span>Phiếu bảo trì &amp; lịch hẹn</span>
                                </a>
                                <a href="{{ route('admin.maintenance-reminders.index') }}"
                                   class="admin-nav-link {{ request()->routeIs('admin.maintenance-reminders.*') ? 'active' : '' }}">
                                    <svg class="w-4 h-4 {{ request()->routeIs('admin.maintenance-reminders.*') ? 'text-white' : 'text-amber-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                    </svg>
                                    <span>Nhắc lịch bảo trì</span>
                                </a>
                            @endif

                            <a href="{{ route('admin.inventory.low-stock') }}"
                               class="admin-nav-link {{ request()->routeIs('admin.inventory.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.inventory.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                <span>Cảnh báo tồn kho</span>
                            </a>
                        @endif

                        @if(auth()->user()->hasPermission('manage_coupons'))
                            <a href="{{ route('admin.coupons.index') }}"
                               class="admin-nav-link {{ request()->routeIs('admin.coupons.*') ? 'active' : '' }} justify-between">
                                <div class="flex items-center gap-2.5">
                                    <svg class="w-4 h-4 {{ request()->routeIs('admin.coupons.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                                    </svg>
                                    <span>Voucher &amp; Giảm giá</span>
                                </div>
                            </a>
                        @endif

                        @if(auth()->user()->hasPermission('manage_loyalty'))
                            <a href="{{ route('admin.loyalty.members.index') }}"
                               class="admin-nav-link {{ request()->routeIs('admin.loyalty.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.loyalty.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.11a.563.563 0 00.475.344l5.518.442c.499.04.701.663.321.988l-4.203 3.604a.563.563 0 00-.182.557l1.285 5.379a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0l-4.725 2.885a.562.562 0 01-.84-.61l1.285-5.379a.563.563 0 00-.182-.557L2.046 10.383a.562.562 0 01.321-.988l5.518-.442a.563.563 0 00.475-.344l2.125-5.11z"/>
                                </svg>
                                <span>Hội viên tích điểm</span>
                            </a>
                        @endif

                        @if(auth()->user()->hasPermission('manage_products'))
                            <a href="{{ route('admin.products.index') }}" class="admin-nav-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.products.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                </svg>
                                <span>Quản lý sản phẩm</span>
                            </a>
                            <a href="{{ route('admin.warranty-policies.index') }}" class="admin-nav-link {{ request()->routeIs('admin.warranty-policies.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3l7 4v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V7l7-4zm-3 9l2 2 4-4"/></svg>
                                <span>Chính sách bảo hành</span>
                            </a>
                            <a href="{{ route('admin.specifications.index') }}" class="admin-nav-link {{ request()->routeIs('admin.specifications.*', 'admin.specification-groups.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.specifications.*', 'admin.specification-groups.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h10M4 18h16M18 10v4m-2-2h4"/></svg>
                                <span>Thông số kỹ thuật</span>
                            </a>
                        @endif

                        @if(auth()->user()->hasPermission('manage_categories'))
                            <a href="{{ route('admin.categories.index') }}" class="admin-nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.categories.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
                                <span>Danh mục sản phẩm</span>
                            </a>
                            <a href="{{ route('admin.brands.index') }}" class="admin-nav-link {{ request()->routeIs('admin.brands.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.brands.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M3 3h7l11 11-7 7L3 10V3z"/></svg>
                                <span>Thương hiệu</span>
                            </a>
                        @endif

                        @if(auth()->user()->hasPermission('manage_reviews'))
                            <a href="{{ route('admin.reviews.index') }}" class="admin-nav-link {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.reviews.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                </svg>
                                <span>Đánh giá sản phẩm</span>
                            </a>
                        @endif

                        @if(auth()->user()->hasPermission('manage_banners'))
                            <a href="{{ route('admin.banners.index') }}" class="admin-nav-link {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.banners.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span>Banner &amp; Quảng cáo</span>
                            </a>
                            <a href="{{ route('admin.marketing.campaigns.index') }}" class="admin-nav-link {{ request()->routeIs('admin.marketing.campaigns.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.marketing.campaigns.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                <span>Chiến dịch Hot Sale</span>
                            </a>
                            <a href="{{ route('admin.marketing.homepage.index') }}" class="admin-nav-link {{ request()->routeIs('admin.marketing.homepage.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.marketing.homepage.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/>
                                </svg>
                                <span>Bố cục &amp; Lối tắt</span>
                            </a>
                            <a href="{{ route('admin.marketing.videos.index') }}" class="admin-nav-link {{ request()->routeIs('admin.marketing.videos.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.marketing.videos.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>Video Shorts &amp; Review</span>
                            </a>
                        @endif

                        @if(auth()->user()->hasPermission('manage_trade_in'))
                            <a href="{{ route('admin.trade-in.requests.index') }}" class="admin-nav-link {{ request()->routeIs('admin.trade-in.requests.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.trade-in.requests.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                <span>Phiếu Thu cũ đổi mới</span>
                            </a>
                            <a href="{{ route('admin.trade-in.devices.index') }}" class="admin-nav-link {{ request()->routeIs('admin.trade-in.devices.*') ? 'active' : '' }}">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.trade-in.devices.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M3 3h7l11 11-7 7L3 10V3z"/>
                                </svg>
                                <span>Bảng giá Thu cũ</span>
                            </a>
                        @endif

                    </div>
                @endif

            </nav>
        </div>

        <!-- User Profile Quick Bar (Bottom) -->
        <div class="p-3 border-t border-slate-200 bg-slate-50 shrink-0">
            <div class="flex items-center justify-between p-2 rounded-lg bg-white border border-slate-200 shadow-2xs">
                <div class="flex items-center gap-2.5 overflow-hidden">
                    <div class="w-7 h-7 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-xs uppercase shrink-0">
                        {{ substr(auth()->user()->name, 0, 1) }}
                    </div>
                    <div class="flex flex-col overflow-hidden">
                        <span class="text-xs font-semibold text-slate-800 truncate">{{ auth()->user()->name }}</span>
                        <span class="text-[10px] font-mono text-slate-500 uppercase leading-none">
                            {{ auth()->user()->roleModel->display_name ?? auth()->user()->role }}
                        </span>
                    </div>
                </div>

                <a href="{{ route('home') }}" title="Xem website" class="p-1.5 text-slate-400 hover:text-blue-600 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                </a>
            </div>
        </div>

    </aside>

    <!-- Main Workspace Area (Clean Light Canvas #f8fafc) -->
    <div class="flex-1 flex flex-col min-w-0 bg-slate-50">

        <!-- Top Operational Header (Pure White, Crisp Border) -->
        <header class="h-16 px-4 sm:px-6 lg:px-8 border-b border-slate-200/80 bg-white/95 backdrop-blur-md sticky top-0 z-30 flex items-center justify-between gap-4 shadow-xs">

            <div class="flex items-center gap-4">
                <button @click="sidebarOpen = true" class="lg:hidden text-slate-600 hover:text-slate-900 p-1">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <!-- Breadcrumb -->
                <div class="flex items-center gap-2 text-xs font-medium text-slate-500">
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-blue-600 transition-colors">Admin</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-900 font-semibold">@yield('title', 'Bảng điều khiển')</span>
                </div>
            </div>

            <!-- Header Action Controls -->
            <div class="flex items-center gap-3">
                @if(auth()->user()->hasPermission('view_inventory') || auth()->user()->hasPermission('manage_orders') || auth()->user()->hasPermission('manage_reviews'))
                    <details class="relative">
                        <summary aria-label="Thông báo quản trị" title="Thông báo quản trị"
                                 class="relative flex h-9 w-9 list-none cursor-pointer items-center justify-center rounded-full border border-slate-200 text-slate-600 transition-colors hover:bg-slate-50 hover:text-blue-600 [&::-webkit-details-marker]:hidden">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 004 0"/>
                            </svg>
                            @php($combinedAdminNotificationCount = $adminNotificationCount + ($adminUnreadNotificationsCount ?? 0))
                            @if($combinedAdminNotificationCount > 0)
                                <span class="absolute -right-1 -top-1 min-w-4 rounded-full bg-rose-600 px-1 text-center text-[10px] font-bold leading-4 text-white">
                                    {{ $combinedAdminNotificationCount > 99 ? '99+' : $combinedAdminNotificationCount }}
                                </span>
                            @endif
                        </summary>

                        <div class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:w-96">
                            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                                <span class="text-sm font-bold text-slate-800">Thông báo quản trị</span>
                                <span class="text-xs font-medium text-slate-500">{{ $adminUnreadNotificationCount + ($adminUnreadNotificationsCount ?? 0) }} chưa đọc</span>
                            </div>

                            <div class="max-h-80 overflow-y-auto">
                                @foreach($adminNotifications as $notification)
                                    <a href="{{ $notification->data['url'] }}"
                                       class="block border-b border-slate-100 px-4 py-3 transition-colors hover:bg-slate-50">
                                        <span class="block text-sm font-semibold text-slate-800">{{ $notification->data['title'] }}</span>
                                        <span class="mt-1 block text-xs text-slate-600">{{ $notification->data['message'] }}</span>
                                        <span class="mt-1 block text-[11px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</span>
                                    </a>
                                @endforeach

                                @foreach(($adminRecentNotifications ?? collect()) as $notification)
                                    @php($notificationData = is_array($notification->data) ? $notification->data : [])
                                    <form action="{{ route('admin.notifications.low-stock.read', $notification->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="w-full border-b border-slate-100 px-4 py-3 text-left transition-colors hover:bg-slate-50">
                                            <span class="block text-sm font-semibold text-slate-800">{{ $notificationData['title'] ?? 'Cảnh báo tồn kho' }}</span>
                                            <span class="mt-1 block text-xs text-slate-600">{{ $notificationData['message'] ?? '' }}</span>
                                            <span class="mt-1 block text-[11px] text-slate-400">{{ $notification->created_at?->diffForHumans() }}</span>
                                        </button>
                                    </form>
                                @endforeach

                                @if($expiringOrderCount > 0)
                                    <div class="border-b border-slate-100 px-4 py-2 text-xs font-bold uppercase tracking-wide text-amber-700">
                                        Sắp hết thời gian giữ hàng (15 phút)
                                    </div>
                                    @foreach($expiringOrders as $order)
                                        <a href="{{ route('admin.orders.show', $order->order_code) }}"
                                           class="block border-b border-slate-100 px-4 py-3 transition-colors hover:bg-amber-50">
                                            <span class="block text-sm font-semibold text-slate-800">Đơn {{ $order->order_code }}</span>
                                            <span class="mt-1 block text-xs text-slate-600">Cần xử lý trước {{ $order->inventory_reservation_expires_at->format('H:i') }}</span>
                                        </a>
                                    @endforeach
                                @endif

                                @if(auth()->user()->hasPermission('view_inventory'))
                                    <div class="border-b border-slate-100 px-4 py-2 text-xs font-bold uppercase tracking-wide text-rose-700">
                                        Tồn kho dưới 10 ({{ $lowStockNotificationCount }} biến thể)
                                    </div>
                                    @forelse($lowStockNotifications as $variant)
                                        <a href="{{ route('admin.quick-lookup.show', $variant->product_id) }}"
                                           class="block border-b border-slate-100 px-4 py-3 transition-colors last:border-b-0 hover:bg-slate-50">
                                            <span class="block truncate text-sm font-semibold text-slate-800">
                                                {{ $variant->product->name }}{{ $variant->color_name ? ' · '.$variant->color_name : '' }}
                                            </span>
                                            <span class="mt-1 block text-xs text-slate-500">
                                                SKU {{ $variant->sku }} · Còn {{ $variant->stock_quantity }} sản phẩm
                                            </span>
                                        </a>
                                    @empty
                                        <p class="px-4 py-3 text-center text-xs text-slate-500">Không có biến thể dưới 10 sản phẩm.</p>
                                    @endforelse
                                    @if($lowStockNotificationCount > $lowStockNotifications->count())
                                        <p class="border-t border-slate-100 px-4 py-2 text-xs text-slate-500">
                                            Còn {{ $lowStockNotificationCount - $lowStockNotifications->count() }} biến thể khác.
                                        </p>
                                    @endif
                                    <a href="{{ route('admin.inventory.low-stock', ['under_ten' => 1]) }}"
                                       class="block border-t border-slate-100 px-4 py-3 text-center text-xs font-semibold text-blue-700 hover:bg-blue-50">
                                        Xem danh sách dưới 10 sản phẩm
                                    </a>
                                @endif

                                @if($adminNotificationCount === 0)
                                    <p class="px-4 py-5 text-center text-sm text-slate-500">Không có thông báo cần xử lý.</p>
                                @endif
                            </div>

                            <a href="{{ route('admin.notifications.index') }}"
                               class="block border-t border-slate-100 px-4 py-3 text-center text-xs font-semibold text-blue-700 hover:bg-blue-50">
                                Xem tất cả thông báo
                            </a>
                        </div>
                    </details>
                @endif

                <a href="{{ route('admin.quick-lookup.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-blue-200 bg-blue-50/80 hover:bg-blue-100 text-xs font-semibold text-blue-700 transition-colors shadow-2xs">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <span class="hidden sm:inline">Tra cứu nhanh SP</span>
                </a>

                <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors shadow-2xs">
                    <svg class="w-3.5 h-3.5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Về Cửa Hàng</span>
                </a>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition-colors">
                        Đăng xuất
                    </button>
                </form>
            </div>
        </header>

        <!-- Flash Alerts -->
        <div class="p-4 sm:px-6 lg:px-8 pb-0 w-full">
            @if(session('success'))
                <div class="flex items-center gap-3 p-3.5 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-medium shadow-xs">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="flex items-center gap-3 p-3.5 rounded-xl border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium shadow-xs">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="p-3.5 rounded-xl border border-rose-200 bg-rose-50 text-rose-800 text-xs space-y-1">
                    <p class="font-bold">Vui lòng kiểm tra lại thông tin:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <!-- Main Workspace Body -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            @hasSection('admin-content')
                @yield('admin-content')
            @else
                @yield('content')
            @endif
        </main>

        <!-- Clean Footer -->
        <footer class="h-12 px-6 border-t border-slate-200 bg-white text-slate-500 text-xs flex items-center justify-between">
            <div>D&D. Store &bull; Phân hệ Quản trị 2026</div>
            <div class="font-mono text-[11px] text-slate-400">STATUS: READY</div>
        </footer>

    </div>

    <!-- Shared Admin Confirmation Modal -->
    <div id="admin-confirm-modal"
         class="fixed inset-0 z-[100] hidden items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="admin-confirm-title">
        <div id="admin-confirm-backdrop"
             class="fixed inset-0 bg-slate-900/55 backdrop-blur-xs transition-opacity duration-150 opacity-0"></div>
        <div id="admin-confirm-panel"
             class="relative w-full max-w-md rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden transition-all duration-150 opacity-0 scale-95">
            <div class="p-6">
                <div class="flex items-start gap-4">
                    <div id="admin-confirm-icon-wrap"
                         class="w-11 h-11 rounded-full flex items-center justify-center shrink-0 bg-rose-100 text-rose-600">
                        <i id="admin-confirm-icon" class="fa-solid fa-trash-can text-base"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <h3 id="admin-confirm-title" class="text-base font-bold text-slate-900 leading-snug">
                                Xác nhận thao tác
                            </h3>
                            <button type="button"
                                    id="admin-confirm-close"
                                    class="p-1 -mt-1 -mr-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                                    aria-label="Đóng">
                                <i class="fa-solid fa-xmark text-sm"></i>
                            </button>
                        </div>
                        <p id="admin-confirm-message" class="mt-2 text-xs text-slate-600 leading-relaxed break-words"></p>
                    </div>
                </div>
            </div>
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button"
                        id="admin-confirm-cancel"
                        class="px-4 py-2 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-semibold transition-colors cursor-pointer">
                    Hủy
                </button>
                <button type="button"
                        id="admin-confirm-ok"
                        class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                    Xác nhận
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const modal = document.getElementById('admin-confirm-modal');
            const backdrop = document.getElementById('admin-confirm-backdrop');
            const panel = document.getElementById('admin-confirm-panel');
            const titleEl = document.getElementById('admin-confirm-title');
            const messageEl = document.getElementById('admin-confirm-message');
            const iconWrapEl = document.getElementById('admin-confirm-icon-wrap');
            const iconEl = document.getElementById('admin-confirm-icon');
            const cancelBtn = document.getElementById('admin-confirm-cancel');
            const closeBtn = document.getElementById('admin-confirm-close');
            const okBtn = document.getElementById('admin-confirm-ok');

            if (!modal || !backdrop || !panel) return;

            const VARIANTS = {
                danger: {
                    iconWrap: 'w-11 h-11 rounded-full flex items-center justify-center shrink-0 bg-rose-100 text-rose-600',
                    icon: 'fa-solid fa-trash-can text-base',
                    okBtn: 'px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer',
                    defaultTitle: 'Xác nhận xóa?',
                    defaultOk: 'Xóa',
                },
                warning: {
                    iconWrap: 'w-11 h-11 rounded-full flex items-center justify-center shrink-0 bg-amber-100 text-amber-600',
                    icon: 'fa-solid fa-triangle-exclamation text-base',
                    okBtn: 'px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer',
                    defaultTitle: 'Xác nhận thao tác?',
                    defaultOk: 'Tiếp tục',
                },
                primary: {
                    iconWrap: 'w-11 h-11 rounded-full flex items-center justify-center shrink-0 bg-blue-100 text-blue-600',
                    icon: 'fa-solid fa-circle-check text-base',
                    okBtn: 'px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer',
                    defaultTitle: 'Xác nhận thực hiện?',
                    defaultOk: 'Xác nhận',
                },
            };

            let activeResolve = null;

            function closeModal(result) {
                if (!activeResolve) return;
                const resolve = activeResolve;
                activeResolve = null;

                backdrop.classList.remove('opacity-100');
                backdrop.classList.add('opacity-0');
                panel.classList.remove('opacity-100', 'scale-100');
                panel.classList.add('opacity-0', 'scale-95');

                setTimeout(() => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    resolve(result);
                }, 140);
            }

            window.adminConfirm = function (options) {
                if (activeResolve) {
                    closeModal(false);
                }

                const opts = typeof options === 'string' ? { message: options } : (options || {});
                const variant = VARIANTS[opts.variant] || VARIANTS.danger;

                titleEl.textContent = opts.title || variant.defaultTitle;
                messageEl.textContent = opts.message || '';
                iconWrapEl.className = variant.iconWrap;
                iconEl.className = variant.icon;
                okBtn.className = variant.okBtn;
                okBtn.textContent = opts.confirmText || variant.defaultOk;

                modal.classList.remove('hidden');
                modal.classList.add('flex');

                requestAnimationFrame(() => {
                    backdrop.classList.remove('opacity-0');
                    backdrop.classList.add('opacity-100');
                    panel.classList.remove('opacity-0', 'scale-95');
                    panel.classList.add('opacity-100', 'scale-100');
                    cancelBtn.focus();
                });

                return new Promise((resolve) => {
                    activeResolve = resolve;
                });
            };

            backdrop.addEventListener('click', () => closeModal(false));
            cancelBtn.addEventListener('click', () => closeModal(false));
            closeBtn.addEventListener('click', () => closeModal(false));
            okBtn.addEventListener('click', () => closeModal(true));

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && activeResolve) {
                    event.preventDefault();
                    closeModal(false);
                }
            });

            function readOptionsFromElement(el) {
                return {
                    message: el.dataset.confirm || '',
                    title: el.dataset.confirmTitle || '',
                    confirmText: el.dataset.confirmButton || '',
                    variant: el.dataset.confirmVariant || 'danger',
                };
            }

            document.addEventListener('submit', async (event) => {
                const form = event.target instanceof HTMLFormElement ? event.target.closest('form[data-confirm]') : null;
                if (!form || form.dataset.confirmed === '1') {
                    return;
                }

                event.preventDefault();
                const submitter = event.submitter || null;
                const accepted = await window.adminConfirm(readOptionsFromElement(form));
                if (accepted) {
                    form.dataset.confirmed = '1';
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit(submitter || undefined);
                    } else {
                        form.submit();
                    }
                    setTimeout(() => { delete form.dataset.confirmed; }, 0);
                }
            }, true);

            document.addEventListener('click', async (event) => {
                const target = event.target instanceof Element ? event.target.closest('button[data-confirm]') : null;
                if (!target || target.dataset.confirmed === '1') {
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();
                const accepted = await window.adminConfirm(readOptionsFromElement(target));
                if (accepted) {
                    target.dataset.confirmed = '1';
                    target.click();
                    setTimeout(() => { delete target.dataset.confirmed; }, 0);
                }
            }, true);
        })();
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</body>
</html>
