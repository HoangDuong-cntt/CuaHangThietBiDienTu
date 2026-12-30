<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full bg-slate-50">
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
        @php
            $currentUser = auth()->user();

            $sidebarGroups = [
                [
                    'key' => 'overview',
                    'label' => 'Tổng quan',
                    'dot' => 'bg-blue-500',
                    'items' => [
                        [
                            'label' => 'Dashboard Báo cáo',
                            'route' => 'admin.dashboard',
                            'active' => request()->routeIs('admin.dashboard'),
                            'permission' => 'view_dashboard',
                            'icon' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z',
                        ],
                        [
                            'label' => 'Trung tâm Thông báo',
                            'route' => 'admin.notifications.index',
                            'active' => request()->routeIs('admin.notifications.*'),
                            'permissions' => ['manage_orders', 'manage_reviews', 'manage_questions', 'view_inventory'],
                            'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
                        ],
                    ],
                ],
                [
                    'key' => 'sales',
                    'label' => 'Bán hàng & CSKH',
                    'dot' => 'bg-emerald-500',
                    'items' => [
                        [
                            'label' => 'Tra cứu SP nhanh (CSKH)',
                            'route' => 'admin.quick-lookup.index',
                            'active' => request()->routeIs('admin.quick-lookup.*'),
                            'permission' => 'quick_lookup',
                            'icon' => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z',
                        ],
                        [
                            'label' => 'Đơn hàng & Vận chuyển',
                            'route' => 'admin.orders.index',
                            'active' => request()->routeIs('admin.orders.*'),
                            'permission' => 'manage_orders',
                            'badge_key' => 'pending_orders',
                            'badge_count' => $sidebarPendingOrdersCount ?? 0,
                            'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
                        ],
                        [
                            'label' => 'Trả hàng / Hoàn tiền',
                            'route' => 'admin.order-returns.index',
                            'active' => request()->routeIs('admin.order-returns.*'),
                            'permission' => 'manage_orders',
                            'badge_key' => 'pending_returns',
                            'badge_count' => $sidebarPendingReturnsCount ?? 0,
                            'icon' => 'M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6',
                        ],
                        [
                            'label' => 'Đặt trước (Pre-order)',
                            'route' => 'admin.preorders.index',
                            'active' => request()->routeIs('admin.preorders.*'),
                            'permissions' => ['manage_orders', 'manage_products'],
                            'badge_key' => 'pending_preorders',
                            'badge_count' => $sidebarPendingPreordersCount ?? 0,
                            'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                        ],
                        [
                            'label' => 'Hội viên tích điểm',
                            'route' => 'admin.loyalty.members.index',
                            'active' => request()->routeIs('admin.loyalty.*'),
                            'permission' => 'manage_loyalty',
                            'icon' => 'M11.48 3.499a.562.562 0 011.04 0l2.125 5.11a.563.563 0 00.475.344l5.518.442c.499.04.701.663.321.988l-4.203 3.604a.563.563 0 00-.182.557l1.285 5.379a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0l-4.725 2.885a.562.562 0 01-.84-.61l1.285-5.379a.563.563 0 00-.182-.557L2.046 10.383a.562.562 0 01.321-.988l5.518-.442a.563.563 0 00.475-.344l2.125-5.11z',
                        ],
                        [
                            'label' => 'Đánh giá sản phẩm',
                            'route' => 'admin.reviews.index',
                            'active' => request()->routeIs('admin.reviews.*'),
                            'permission' => 'manage_reviews',
                            'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z',
                        ],
                        [
                            'label' => 'Hỏi & đáp sản phẩm',
                            'route' => 'admin.questions.index',
                            'active' => request()->routeIs('admin.questions.*'),
                            'permission' => 'manage_questions',
                            'badge_key' => 'unanswered_questions',
                            'badge_count' => $sidebarUnansweredQuestionsCount ?? 0,
                            'icon' => 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                        ],
                    ],
                ],
                [
                    'key' => 'warranty',
                    'label' => 'Bảo hành & Hậu mãi',
                    'dot' => 'bg-cyan-500',
                    'items' => [
                        [
                            'label' => 'Thiết bị bảo hành',
                            'route' => 'admin.devices.index',
                            'active' => request()->routeIs('admin.devices.*'),
                            'permission' => 'manage_warranty_devices',
                            'icon' => 'M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z',
                        ],
                        [
                            'label' => 'Phiếu yêu cầu bảo hành',
                            'route' => 'admin.warranty-claims.index',
                            'active' => request()->routeIs('admin.warranty-claims.*'),
                            'permission' => 'manage_warranty_devices',
                            'badge_key' => 'pending_warranty_claims',
                            'badge_count' => $sidebarPendingWarrantyClaimsCount ?? 0,
                            'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                        ],
                        [
                            'label' => 'Chính sách bảo hành',
                            'route' => 'admin.warranty-policies.index',
                            'active' => request()->routeIs('admin.warranty-policies.*'),
                            'permission' => 'manage_warranty_policies',
                            'icon' => 'M12 3l7 4v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V7l7-4zm-3 9l2 2 4-4',
                        ],
                    ],
                ],
                [
                    'key' => 'catalog',
                    'label' => 'Sản phẩm & Kho',
                    'dot' => 'bg-indigo-500',
                    'items' => [
                        [
                            'label' => 'Quản lý sản phẩm',
                            'route' => 'admin.products.index',
                            'active' => request()->routeIs('admin.products.*'),
                            'permission' => 'manage_products',
                            'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                        ],
                        [
                            'label' => 'Kho máy Like New (IMEI)',
                            'route' => 'admin.used-devices.index',
                            'active' => request()->routeIs('admin.used-devices.*'),
                            'permission' => 'manage_products',
                            'icon' => 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z',
                        ],
                        [
                            'label' => 'Điều chuyển chi nhánh',
                            'route' => 'admin.branch-transfers.index',
                            'active' => request()->routeIs('admin.branch-transfers.*'),
                            'permission' => 'manage_products',
                            'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
                        ],
                        [
                            'label' => 'Cảnh báo tồn kho',
                            'route' => 'admin.inventory.low-stock',
                            'active' => request()->routeIs('admin.inventory.low-stock*'),
                            'permission' => 'view_inventory',
                            'badge_key' => 'low_stock',
                            'badge_count' => $sidebarLowStockCount ?? 0,
                            'icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
                        ],
                        [
                            'label' => 'Chờ báo có hàng',
                            'route' => 'admin.inventory.back-in-stock.index',
                            'active' => request()->routeIs('admin.inventory.back-in-stock.*'),
                            'permission' => 'view_inventory',
                            'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
                        ],
                        [
                            'label' => 'Danh mục sản phẩm',
                            'route' => 'admin.categories.index',
                            'active' => request()->routeIs('admin.categories.*'),
                            'permission' => 'manage_categories',
                            'icon' => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z',
                        ],
                        [
                            'label' => 'Thương hiệu',
                            'route' => 'admin.brands.index',
                            'active' => request()->routeIs('admin.brands.*'),
                            'permission' => 'manage_categories',
                            'icon' => 'M7 7h.01M3 3h7l11 11-7 7L3 10V3z',
                        ],
                        [
                            'label' => 'Thông số kỹ thuật',
                            'route' => 'admin.specifications.index',
                            'active' => request()->routeIs('admin.specifications.*', 'admin.specification-groups.*'),
                            'permission' => 'manage_specifications',
                            'icon' => 'M4 6h16M4 12h10M4 18h16M18 10v4m-2-2h4',
                        ],
                    ],
                ],
                [
                    'key' => 'marketing',
                    'label' => 'Tiếp thị & Thu cũ',
                    'dot' => 'bg-rose-500',
                    'items' => [
                        [
                            'label' => 'Chiến dịch & Lịch Sale',
                            'route' => 'admin.marketing.campaigns.index',
                            'active' => request()->routeIs('admin.marketing.campaigns.*'),
                            'permission' => 'manage_campaigns',
                            'icon' => 'M13 10V3L4 14h7v7l9-11h-7z',
                        ],
                        [
                            'label' => 'Voucher & Giảm giá',
                            'route' => 'admin.coupons.index',
                            'active' => request()->routeIs('admin.coupons.*'),
                            'permission' => 'manage_coupons',
                            'icon' => 'M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z',
                        ],
                        [
                            'label' => 'Combo & Quà tặng kèm',
                            'route' => 'admin.product-promotions.index',
                            'active' => request()->routeIs('admin.product-promotions.*'),
                            'permission' => 'manage_coupons',
                            'icon' => 'M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7',
                        ],
                        [
                            'label' => 'Duyệt xác minh HSSV',
                            'route' => 'admin.student-verifications.index',
                            'active' => request()->routeIs('admin.student-verifications.*'),
                            'permission' => 'manage_coupons',
                            'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
                        ],
                        [
                            'label' => 'Banner & Quảng cáo',
                            'route' => 'admin.banners.index',
                            'active' => request()->routeIs('admin.banners.*'),
                            'permission' => 'manage_banners',
                            'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                        ],
                        [
                            'label' => 'Bố cục & Lối tắt',
                            'route' => 'admin.marketing.homepage.index',
                            'active' => request()->routeIs('admin.marketing.homepage.*'),
                            'permission' => 'manage_banners',
                            'icon' => 'M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z',
                        ],
                        [
                            'label' => 'Video Shorts & Review',
                            'route' => 'admin.marketing.videos.index',
                            'active' => request()->routeIs('admin.marketing.videos.*'),
                            'permission' => 'manage_videos',
                            'icon' => 'M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664zM21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                        ],
                        [
                            'label' => 'Góc công nghệ & Tin tức',
                            'route' => 'admin.marketing.tech-news.index',
                            'active' => request()->routeIs('admin.marketing.tech-news.*'),
                            'permission' => 'manage_tech_news',
                            'icon' => 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z',
                        ],
                        [
                            'label' => 'Phiếu Thu cũ đổi mới',
                            'route' => 'admin.trade-in.requests.index',
                            'active' => request()->routeIs('admin.trade-in.requests.*'),
                            'permission' => 'manage_trade_in',
                            'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
                        ],
                        [
                            'label' => 'Bảng giá Thu cũ',
                            'route' => 'admin.trade-in.devices.index',
                            'active' => request()->routeIs('admin.trade-in.devices.*'),
                            'permission' => 'manage_trade_in',
                            'icon' => 'M7 7h.01M3 3h7l11 11-7 7L3 10V3z',
                        ],
                        [
                            'label' => 'Quy tắc định giá Thu cũ',
                            'route' => 'admin.trade-in.settings.edit',
                            'active' => request()->routeIs('admin.trade-in.settings.*'),
                            'permission' => 'manage_trade_in',
                            'icon' => 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4',
                        ],
                    ],
                ],
                [
                    'key' => 'system',
                    'label' => 'Hệ thống & Nhân sự',
                    'dot' => 'bg-amber-500',
                    'items' => [
                        [
                            'label' => 'Ma trận Phân quyền',
                            'route' => 'admin.roles.index',
                            'active' => request()->routeIs('admin.roles.*'),
                            'permission' => 'manage_roles',
                            'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                        ],
                        [
                            'label' => 'Giám sát Trợ lý AI',
                            'route' => 'admin.ai-monitoring.index',
                            'active' => request()->routeIs('admin.ai-monitoring.*'),
                            'permission' => 'manage_roles',
                            'icon' => 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
                        ],
                        [
                            'label' => 'Quản lý Nhân sự',
                            'route' => 'admin.staff.index',
                            'active' => request()->routeIs('admin.staff.*'),
                            'permission' => 'manage_users',
                            'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
                        ],
                        [
                            'label' => 'Quản lý Chi nhánh',
                            'route' => 'admin.branches.index',
                            'active' => request()->routeIs('admin.branches.*'),
                            'permission' => 'manage_branches',
                            'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
                        ],
                        [
                            'label' => 'Địa chỉ & Vận chuyển',
                            'route' => 'admin.settings.store.edit',
                            'active' => request()->routeIs('admin.settings.*'),
                            'permission' => 'manage_store_settings',
                            'icon' => 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z',
                        ],
                    ],
                ],
            ];

            $visibleSidebarGroups = [];
            $defaultOpenGroups = [];

            foreach ($sidebarGroups as $group) {
                $allowedItems = array_values(array_filter(
                    $group['items'],
                    static function (array $item) use ($currentUser): bool {
                        if (isset($item['permissions']) && is_array($item['permissions'])) {
                            return $currentUser->hasAnyPermission($item['permissions']);
                        }

                        return $currentUser->hasPermission((string) ($item['permission'] ?? ''));
                    },
                ));

                if ($allowedItems === []) {
                    continue;
                }

                $hasActive = collect($allowedItems)->contains(static fn (array $item): bool => (bool) $item['active']);
                $group['items'] = $allowedItems;
                $group['has_active'] = $hasActive;
                $visibleSidebarGroups[] = $group;

                if ($hasActive || count($visibleSidebarGroups) <= 2) {
                    $defaultOpenGroups[$group['key']] = true;
                }
            }
        @endphp

        <div class="flex-1 min-h-0 flex flex-col"
             x-data="{
                 navSearch: '',
                 openGroups: (() => {
                     const defaults = @js($defaultOpenGroups);
                     try {
                         const saved = JSON.parse(localStorage.getItem('admin_sidebar_groups_v2') || '{}');
                         return Object.assign({}, saved, defaults);
                     } catch (_) {
                         return defaults;
                     }
                 })(),
                 toggleGroup(key) {
                     this.openGroups[key] = !this.openGroups[key];
                     try {
                         localStorage.setItem('admin_sidebar_groups_v2', JSON.stringify(this.openGroups));
                     } catch (_) {}
                 },
                 matchesSearch(label) {
                     const q = this.navSearch.trim().toLowerCase();
                     if (!q) return true;
                     return label.toLowerCase().includes(q);
                 }
             }">
            <div class="h-16 px-5 border-b border-slate-200 flex items-center justify-between shrink-0">
                <a href="{{ route('admin.entry') }}" class="flex items-center gap-2.5 group">
                    <span class="text-xl font-black tracking-tight text-slate-900 group-hover:text-blue-600 transition-colors">
                        D&D<span class="text-blue-600 font-extrabold text-2xl leading-none">.</span>
                    </span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-600 border border-blue-200 uppercase tracking-wider">
                        QUẢN TRỊ
                    </span>
                </a>

                <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-700 p-1">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Tìm nhanh nghiệp vụ trong bảng chọn -->
            @if(count($visibleSidebarGroups) > 1)
                <div class="px-3.5 pt-3 pb-1 shrink-0">
                    <div class="relative">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text"
                               x-model="navSearch"
                               placeholder="Tìm nhanh nghiệp vụ..."
                               class="w-full pl-8 pr-7 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-blue-400 focus:ring-1 focus:ring-blue-400 transition-colors">
                        <button type="button"
                                x-show="navSearch.length > 0"
                                @click="navSearch = ''"
                                class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs">&times;</button>
                    </div>
                </div>
            @endif

            <!-- Navigation Sections (6 Nhóm Accordion, tự ẩn hoàn toàn mục không có quyền) -->
            <nav class="flex-1 min-h-0 p-3 space-y-2 overflow-y-auto">
                @foreach($visibleSidebarGroups as $group)
                    @php
                        $groupItemLabels = array_column($group['items'], 'label');
                    @endphp
                    <div class="rounded-xl border border-transparent"
                         x-show="navSearch.trim() === '' || @js($groupItemLabels).some(l => matchesSearch(l))"
                         :class="openGroups['{{ $group['key'] }}'] ? 'bg-slate-50/70 border-slate-200/70 p-1.5' : 'px-1 py-0.5'">

                        <button type="button"
                                @click="toggleGroup('{{ $group['key'] }}')"
                                class="w-full flex items-center justify-between px-2 py-1.5 rounded-lg text-[10px] font-bold uppercase tracking-wider text-slate-500 hover:text-slate-900 hover:bg-slate-100/80 transition-colors cursor-pointer">
                            <span class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full {{ $group['dot'] }}"></span>
                                <span>{{ $group['label'] }}</span>
                            </span>
                            <span class="flex items-center gap-1.5">
                                <span class="px-1.5 py-0.2 rounded-full bg-white text-[9px] font-mono text-slate-400 border border-slate-200">
                                    {{ count($group['items']) }}
                                </span>
                                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150"
                                     :class="(openGroups['{{ $group['key'] }}'] || navSearch.trim() !== '') ? 'rotate-180' : ''"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </span>
                        </button>

                        <div x-show="openGroups['{{ $group['key'] }}'] || navSearch.trim() !== ''"
                             x-transition.opacity.duration.150ms
                             class="mt-1 space-y-0.5">
                            @foreach($group['items'] as $item)
                                @php
                                    $badgeCount = (int) ($item['badge_count'] ?? 0);
                                    $badgeKey = $item['badge_key'] ?? null;
                                @endphp
                                <a href="{{ route($item['route']) }}"
                                   x-show="matchesSearch(@js($item['label']))"
                                   class="admin-nav-link justify-between {{ $item['active'] ? 'active' : '' }}">
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <svg class="w-4 h-4 shrink-0 {{ $item['active'] ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $item['icon'] }}"/>
                                        </svg>
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>
                                    @if($badgeKey)
                                        <span data-sidebar-badge="{{ $badgeKey }}"
                                              class="px-1.5 py-0.2 rounded-full text-[10px] font-bold tabular-nums shrink-0 {{ $badgeCount > 0 ? '' : 'hidden' }} {{ $item['active'] ? 'bg-white/25 text-white' : ($badgeKey === 'low_stock' ? 'bg-rose-500 text-white' : 'bg-amber-500 text-white') }}">
                                            {{ $badgeCount > 99 ? '99+' : $badgeCount }}
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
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
                    <a href="{{ route('admin.entry') }}" class="hover:text-blue-600 transition-colors">Quản trị</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-900 font-semibold">@yield('title', 'Bảng điều khiển')</span>
                </div>
            </div>

            <!-- Header Action Controls -->
            <div class="flex items-center gap-2.5 sm:gap-3">
                <x-language-switcher variant="admin" />

                @if(auth()->user()->hasAnyPermission(['view_inventory', 'manage_orders', 'manage_reviews', 'manage_questions', 'manage_trade_in', 'manage_coupons']))
                    <!-- Chuông thông báo Quản trị hợp nhất + Real-time 8 giây -->
                    <div class="relative" x-data="{ notifOpen: false }">
                        <button type="button"
                                @click="notifOpen = !notifOpen"
                                aria-label="Thông báo quản trị"
                                title="Thông báo quản trị (Cập nhật trực tiếp)"
                                class="relative inline-flex items-center justify-center w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-blue-600 transition-colors shadow-2xs cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span id="admin-notif-badge"
                                  class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center shadow-xs tabular-nums {{ ($adminUnreadNotificationsCount ?? 0) > 0 ? '' : 'hidden' }}">
                                {{ ($adminUnreadNotificationsCount ?? 0) > 99 ? '99+' : ($adminUnreadNotificationsCount ?? 0) }}
                            </span>
                        </button>

                        <div x-show="notifOpen"
                             x-cloak
                             @click.outside="notifOpen = false"
                             x-transition.opacity.duration.150ms
                             class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-white border border-slate-200 shadow-xl overflow-hidden z-50">
                            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-slate-900">Thông báo Quản trị</span>
                                    <span id="admin-notif-unread-pill"
                                          class="px-1.5 py-0.2 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold tabular-nums {{ ($adminUnreadNotificationsCount ?? 0) > 0 ? '' : 'hidden' }}">
                                        {{ $adminUnreadNotificationsCount ?? 0 }} chưa đọc
                                    </span>
                                </div>
                                <form action="{{ route('admin.notifications.read-all') }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 cursor-pointer">
                                        Đọc tất cả
                                    </button>
                                </form>
                            </div>

                            @if(($expiringOrderCount ?? 0) > 0)
                                <div class="border-b border-amber-100 bg-amber-50/60 px-4 py-2 text-[11px] font-bold text-amber-800">
                                    Sắp hết thời gian giữ hàng (15 phút):
                                    @foreach($expiringOrders as $expOrder)
                                        <a href="{{ route('admin.orders.show', $expOrder->order_code) }}" class="underline ml-1">Đơn {{ $expOrder->order_code }}</a>
                                    @endforeach
                                </div>
                            @endif

                            <div id="admin-notif-list" class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                @forelse(($adminUnifiedNotifications ?? collect()) as $notif)
                                    @php
                                        $nData = is_array($notif->data) ? $notif->data : [];
                                        $isUnread = $notif->read_at === null;
                                        $sev = $nData['severity'] ?? 'info';
                                        $dotColor = in_array($sev, ['out_of_stock', 'high', 'critical'], true) ? 'bg-rose-500' : 'bg-amber-500';
                                    @endphp
                                    <a href="{{ $nData['url'] ?? route('admin.notifications.index') }}"
                                       class="block px-4 py-3 hover:bg-slate-50 transition-colors {{ $isUnread ? 'bg-blue-50/40' : 'bg-white' }}">
                                        <div class="flex items-start gap-2.5">
                                            <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 {{ $dotColor }}"></span>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-xs font-bold text-slate-900 truncate">{{ $nData['title'] ?? 'Thông báo quản trị' }}</div>
                                                <p class="text-[11px] text-slate-600 mt-0.5 leading-snug">{{ $nData['message'] ?? '' }}</p>
                                                <span class="block text-[10px] text-slate-400 mt-1">{{ $notif->created_at?->diffForHumans() }}</span>
                                            </div>
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-4 py-8 text-center">
                                        <div class="text-xs font-semibold text-slate-700">Chưa có thông báo vận hành mới</div>
                                        <p class="text-[11px] text-slate-400 mt-1">Đơn hàng mới, đánh giá và cảnh báo tồn kho sẽ tự động cập nhật trực tiếp tại đây.</p>
                                    </div>
                                @endforelse
                            </div>

                            <div class="px-4 py-2.5 border-t border-slate-100 bg-slate-50 flex items-center justify-between text-xs">
                                <a href="{{ route('admin.notifications.index') }}" class="font-semibold text-blue-600 hover:text-blue-700">
                                    Trung tâm thông báo &rarr;
                                </a>
                                @if(auth()->user()->hasPermission('view_inventory'))
                                    <a href="{{ route('admin.inventory.low-stock') }}" class="font-semibold text-rose-600 hover:text-rose-700">
                                        Cảnh báo kho
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                @if(auth()->user()->hasPermission('quick_lookup'))
                    <a href="{{ route('admin.quick-lookup.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-blue-200 bg-blue-50/80 hover:bg-blue-100 text-xs font-semibold text-blue-700 transition-colors shadow-2xs">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span class="hidden sm:inline">Tra cứu nhanh SP</span>
                    </a>
                @endif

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
            <div>Cửa Hàng Thiết Bị Điện Tử D&amp;D &bull; Phân hệ Quản trị 2026</div>
            <div class="text-[11px] text-emerald-600 font-semibold">Hệ thống sẵn sàng</div>
        </footer>

        @if(auth()->user()->hasAnyPermission(['view_inventory', 'manage_orders', 'manage_reviews', 'manage_questions', 'manage_trade_in', 'manage_coupons']))
            <div id="admin-realtime-toast-container"
                 class="fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 w-80 sm:w-96 max-w-[calc(100vw-2rem)] pointer-events-none"
                 aria-live="polite"></div>

            <script>
                (function initAdminRealtimeNotifications() {
                    const liveUrl = @js(route('admin.notifications.live'));
                    const storageKey = 'admin_notif_seen_' + @js((string) auth()->id());
                    const toastContainer = document.getElementById('admin-realtime-toast-container');
                    let isFetching = false;

                    function esc(val) {
                        return String(val ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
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
                            const arr = Array.from(seenSet).slice(-120);
                            sessionStorage.setItem(storageKey, JSON.stringify(arr));
                        } catch (_) {
                            // Bỏ qua nếu sessionStorage bị khóa
                        }
                    }

                    function toastVisualFor(item) {
                        const cat = item.category || '';
                        if (cat === 'inventory' || item.type === 'low_stock') {
                            return { ring: 'border-l-amber-500', badgeBg: 'bg-amber-100 text-amber-700', label: 'Tồn kho' };
                        }
                        if (cat === 'trade_in') {
                            return { ring: 'border-l-violet-600', badgeBg: 'bg-violet-100 text-violet-700', label: 'Thu cũ đổi mới' };
                        }
                        if (cat === 'student_verification') {
                            return { ring: 'border-l-indigo-600', badgeBg: 'bg-indigo-100 text-indigo-700', label: 'Xác minh HSSV' };
                        }
                        if (cat === 'order_returns') {
                            return { ring: 'border-l-amber-600', badgeBg: 'bg-amber-100 text-amber-800', label: 'Hoàn hàng' };
                        }
                        if (cat === 'orders' || cat === 'payments') {
                            return { ring: 'border-l-blue-600', badgeBg: 'bg-blue-100 text-blue-700', label: cat === 'payments' ? 'Thanh toán' : 'Đơn hàng' };
                        }
                        if (cat === 'reviews') {
                            return { ring: 'border-l-emerald-600', badgeBg: 'bg-emerald-100 text-emerald-700', label: 'Đánh giá' };
                        }
                        if (cat === 'questions') {
                            return { ring: 'border-l-cyan-600', badgeBg: 'bg-cyan-100 text-cyan-700', label: 'Hỏi & đáp' };
                        }
                        return { ring: 'border-l-slate-700', badgeBg: 'bg-slate-100 text-slate-700', label: 'Thông báo mới' };
                    }

                    function showAdminToast(item) {
                        if (!toastContainer) return;

                        while (toastContainer.children.length >= 3) {
                            toastContainer.firstElementChild?.remove();
                        }

                        const visual = toastVisualFor(item);
                        const card = document.createElement('div');
                        card.className = `pointer-events-auto rounded-2xl bg-white border border-slate-200 border-l-4 ${visual.ring} shadow-xl p-3.5 transition-all duration-300 opacity-0 translate-y-2`;
                        card.innerHTML = `
                            <div class="flex items-start justify-between gap-2">
                                <a href="${esc(item.url)}" class="min-w-0 flex-1 group">
                                    <div class="flex items-center gap-1.5 mb-1">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${visual.badgeBg}">${esc(visual.label)}</span>
                                        <span class="text-[10px] text-slate-400">${esc(item.time_ago || 'Vừa xong')}</span>
                                    </div>
                                    <div class="text-xs font-bold text-slate-900 group-hover:text-blue-600 transition-colors line-clamp-1">${esc(item.title)}</div>
                                    <p class="text-[11px] text-slate-600 mt-0.5 leading-snug line-clamp-2">${esc(item.message)}</p>
                                </a>
                                <button type="button" data-toast-close class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer shrink-0" aria-label="Đóng">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        `;

                        const removeToast = () => {
                            card.classList.add('opacity-0', 'translate-y-2');
                            setTimeout(() => card.remove(), 250);
                        };

                        let timer = setTimeout(removeToast, 7000);
                        card.addEventListener('mouseenter', () => clearTimeout(timer));
                        card.addEventListener('mouseleave', () => { timer = setTimeout(removeToast, 3500); });
                        card.querySelector('[data-toast-close]')?.addEventListener('click', removeToast);

                        toastContainer.appendChild(card);
                        requestAnimationFrame(() => {
                            card.classList.remove('opacity-0', 'translate-y-2');
                        });
                    }

                    function updateSidebarBadge(key, count) {
                        const el = document.querySelector(`[data-sidebar-badge="${key}"]`);
                        if (!el) return;
                        if (count > 0) {
                            el.textContent = count > 99 ? '99+' : String(count);
                            el.classList.remove('hidden');
                        } else {
                            el.classList.add('hidden');
                        }
                    }

                    async function syncAdminRealtime() {
                        if (isFetching || document.visibilityState === 'hidden') return;
                        isFetching = true;
                        try {
                            const res = await fetch(liveUrl, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                            if (!res.ok) return;
                            const data = await res.json();

                            const badge = document.getElementById('admin-notif-badge');
                            const pill = document.getElementById('admin-notif-unread-pill');
                            const unread = Number(data.unread_count || 0);

                            if (badge) {
                                if (unread > 0) {
                                    badge.textContent = unread > 99 ? '99+' : String(unread);
                                    badge.classList.remove('hidden');
                                } else {
                                    badge.classList.add('hidden');
                                }
                            }
                            if (pill) {
                                if (unread > 0) {
                                    pill.textContent = `${unread} chưa đọc`;
                                    pill.classList.remove('hidden');
                                } else {
                                    pill.classList.add('hidden');
                                }
                            }

                            const list = document.getElementById('admin-notif-list');
                            if (list && Array.isArray(data.items)) {
                                if (data.items.length === 0) {
                                    list.innerHTML = `<div class="px-4 py-8 text-center"><div class="text-xs font-semibold text-slate-700">Chưa có thông báo vận hành mới</div><p class="text-[11px] text-slate-400 mt-1">Đơn hàng mới, thu cũ đổi mới, đánh giá và cảnh báo tồn kho sẽ tự động cập nhật trực tiếp tại đây.</p></div>`;
                                } else {
                                    list.innerHTML = data.items.map(item => {
                                        const dot = ['out_of_stock', 'high', 'critical', 'urgent'].includes(item.severity) ? 'bg-rose-500' : 'bg-amber-500';
                                        const bg = item.is_unread ? 'bg-blue-50/40' : 'bg-white';
                                        return `<a href="${esc(item.url)}" class="block px-4 py-3 hover:bg-slate-50 transition-colors ${bg}"><div class="flex items-start gap-2.5"><span class="mt-1.5 w-2 h-2 rounded-full shrink-0 ${dot}"></span><div class="min-w-0 flex-1"><div class="text-xs font-bold text-slate-900 truncate">${esc(item.title)}</div><p class="text-[11px] text-slate-600 mt-0.5 leading-snug">${esc(item.message)}</p><span class="block text-[10px] text-slate-400 mt-1">${esc(item.time_ago)}</span></div></div></a>`;
                                    }).join('');
                                }

                                let seen = loadSeenIds();
                                if (seen === null) {
                                    seen = new Set(data.items.map(i => String(i.id)));
                                    saveSeenIds(seen);
                                } else {
                                    const freshUnread = data.items.filter(i => i.is_unread && !seen.has(String(i.id)));
                                    if (freshUnread.length > 0) {
                                        freshUnread.slice(0, 3).reverse().forEach(showAdminToast);
                                    }
                                    data.items.forEach(i => seen.add(String(i.id)));
                                    saveSeenIds(seen);
                                }
                            }

                            if (data.badges) {
                                updateSidebarBadge('low_stock', Number(data.badges.low_stock_count || 0));
                                updateSidebarBadge('pending_orders', Number(data.badges.pending_orders_count || 0));
                                updateSidebarBadge('pending_returns', Number(data.badges.pending_returns_count || 0));
                                updateSidebarBadge('pending_preorders', Number(data.badges.pending_preorders_count || 0));
                                updateSidebarBadge('unanswered_questions', Number(data.badges.unanswered_questions_count || 0));
                                updateSidebarBadge('pending_warranty_claims', Number(data.badges.pending_warranty_claims_count || 0));
                            }
                        } catch (_) {
                            // Bỏ qua lỗi mạng tạm thời
                        } finally {
                            isFetching = false;
                        }
                    }

                    syncAdminRealtime();
                    setInterval(syncAdminRealtime, 8000);
                    document.addEventListener('visibilitychange', () => {
                        if (document.visibilityState === 'visible') syncAdminRealtime();
                    });
                })();
            </script>
        @endif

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

    @stack('scripts')

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</body>
</html>
