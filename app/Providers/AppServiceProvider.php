<?php

namespace App\Providers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Notifications\AdminOperationalNotification;
use App\Notifications\LowStockAlertNotification;
use App\Observers\OrderObserver;
use App\Observers\ProductVariantObserver;
use App\Observers\ReviewObserver;
use App\Services\BannerService;
use App\Services\CartService;
use App\Services\CustomerCollectionService;
use App\Services\HomepageMarketingService;
use App\Services\InventoryAlertService;
use App\Services\LogSmsGateway;
use App\Services\MarketingVideoService;
use App\Services\SmsGateway;
use App\Support\PasswordPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    private const LOW_STOCK_NOTIFICATION_THRESHOLD = 10;

    private const LOW_STOCK_NOTIFICATION_LIMIT = 5;

    private const EXPIRING_ORDER_NOTIFICATION_WINDOW_MINUTES = 15;

    private const EXPIRING_ORDER_NOTIFICATION_LIMIT = 5;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsGateway::class, LogSmsGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Order::observe(OrderObserver::class);
        ProductVariant::observe(ProductVariantObserver::class);
        Review::observe(ReviewObserver::class);

        if (str_contains(request()->getHost(), 'ngrok')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn (): Password => PasswordPolicy::rule());
        Carbon::setLocale(config('app.locale', 'vi'));
        $this->configureVietnameseAuthEmails();
        $this->configureRateLimiting();

        view()->composer(['layouts.client', 'client.home', 'client.shop.index', 'products.show', 'products.index'], function (View $view): void {
            $request = request();

            if (! $request->attributes->has('resolved_wishlist_ids')) {
                $wishlistProductIds = app(CustomerCollectionService::class)->getWishlistProductIds($request);
                $request->attributes->set('resolved_wishlist_ids', $wishlistProductIds);
            } else {
                $wishlistProductIds = (array) $request->attributes->get('resolved_wishlist_ids', []);
            }

            if (! $request->attributes->has('resolved_cart_count')) {
                $cartCount = app(CartService::class)->count($request);
                $request->attributes->set('resolved_cart_count', $cartCount);
            } else {
                $cartCount = (int) $request->attributes->get('resolved_cart_count', 0);
            }

            if (! $request->attributes->has('resolved_header_notifications')) {
                $unreadCount = 0;
                $recentNotifications = collect();
                $authUser = $request->user();

                if ($authUser !== null && Schema::hasTable('notifications')) {
                    $unreadCount = $authUser->unreadNotifications()
                        ->where('type', '!=', LowStockAlertNotification::class)
                        ->count();
                    $recentNotifications = $authUser->notifications()
                        ->where('type', '!=', LowStockAlertNotification::class)
                        ->latest()
                        ->limit(8)
                        ->get();
                }

                $request->attributes->set('resolved_header_notifications', [
                    'unread' => $unreadCount,
                    'recent' => $recentNotifications,
                ]);
            }
            $headerNotifs = (array) $request->attributes->get('resolved_header_notifications', [
                'unread' => 0,
                'recent' => collect(),
            ]);

            $view->with([
                'cartCount' => $cartCount,
                'wishlistProductIds' => $wishlistProductIds,
                'wishlistCount' => count($wishlistProductIds),
                'headerUnreadNotificationsCount' => (int) ($headerNotifs['unread'] ?? 0),
                'headerRecentNotifications' => $headerNotifs['recent'] ?? collect(),
            ]);
        });

        view()->composer(['layouts.client', 'client.home', 'client.shop.index'], function (View $view): void {
            $request = request();

            if (! $request->attributes->has('resolved_active_banners')) {
                $bannerService = app(BannerService::class);
                $activeBanners = $bannerService->getActiveBanners();
                $bannerGroups = $bannerService->getGroupedActiveBanners();
                $bannerCouponsMap = $bannerService->getAttachedCouponsMap($activeBanners);
                $bannerCategorySlugsMap = $bannerService->getCategorySlugsMap($activeBanners);

                $request->attributes->set('resolved_active_banners', $activeBanners);
                $request->attributes->set('resolved_banner_groups', $bannerGroups);
                $request->attributes->set('resolved_banner_coupons', $bannerCouponsMap);
                $request->attributes->set('resolved_banner_category_slugs', $bannerCategorySlugsMap);
            }

            $activeBanners = $request->attributes->get('resolved_active_banners');
            $bannerGroups = $request->attributes->get('resolved_banner_groups');
            $bannerCouponsMap = $request->attributes->get('resolved_banner_coupons');
            $bannerCategorySlugsMap = $request->attributes->get('resolved_banner_category_slugs');

            $view->with([
                'activeBanners' => $activeBanners,
                'bannerGroups' => $bannerGroups,
                'bannerCouponsMap' => $bannerCouponsMap,
                'bannerCategorySlugsMap' => $bannerCategorySlugsMap,
                'topBarBanners' => $bannerGroups[Banner::PLACEMENT_TOP_BAR] ?? collect(),
                'popupBanner' => ($bannerGroups[Banner::PLACEMENT_POPUP] ?? collect())->first(),
                'floatingBanner' => ($bannerGroups[Banner::PLACEMENT_FLOATING_CORNER] ?? collect())->first(),
            ]);
        });

        view()->composer('client.home', function (View $view): void {
            $marketingService = app(HomepageMarketingService::class);
            $liveCampaigns = $marketingService->getLiveCampaignsWithProducts();

            $formattedCampaigns = $liveCampaigns->map(static function ($campaign) use ($marketingService): array {
                return [
                    'campaign' => $campaign,
                    'products' => $campaign->campaignProducts
                        ->map(static fn ($item): array => $marketingService->formatCampaignProduct($item))
                        ->values()
                        ->all(),
                ];
            })->all();

            $view->with([
                'homepageSections' => $marketingService->getSectionsMap(),
                'orderedHomepageSections' => $marketingService->getOrderedVisibleSections(),
                'marketingShortcuts' => $marketingService->getActiveShortcuts(),
                'liveCampaigns' => $liveCampaigns,
                'formattedCampaigns' => $formattedCampaigns,
                'marketingVideos' => app(MarketingVideoService::class)->getActiveVideos(),
            ]);
        });

        view()->composer('client.shop.index', function (View $view): void {
            $request = request();
            $categoryBanners = collect();

            if ($request->filled('category')) {
                $catSlug = (string) $request->query('category');
                $category = Category::query()->where('slug', $catSlug)->first(['id']);
                if ($category !== null) {
                    $categoryBanners = app(BannerService::class)
                        ->getActiveBannersForPlacement(Banner::PLACEMENT_CATEGORY_BANNER, (int) $category->id);
                }
            }

            $view->with([
                'categoryShopBanners' => $categoryBanners,
            ]);
        });

        view()->composer('layouts.admin', function (View $view): void {
            $user = request()->user();
            $lowStockNotificationCount = 0;
            $lowStockNotifications = collect();
            $expiringOrderCount = 0;
            $expiringOrders = collect();
            $adminNotifications = collect();
            $adminUnreadNotificationCount = 0;
            $adminPersistentNonInventoryUnreadCount = 0;

            if ($user !== null) {
                if ($user->hasPermission('view_inventory')) {
                    $lowStockVariants = ProductVariant::query()
                        ->where('is_active', true)
                        ->where('stock_quantity', '<', self::LOW_STOCK_NOTIFICATION_THRESHOLD);

                    $lowStockNotificationCount = (clone $lowStockVariants)->count();
                    $lowStockNotifications = (clone $lowStockVariants)
                        ->with('product')
                        ->orderBy('stock_quantity')
                        ->limit(self::LOW_STOCK_NOTIFICATION_LIMIT)
                        ->get();
                }

                if ($user->hasPermission('manage_orders')) {
                    $expiringOrdersQuery = Order::query()
                        ->where('status', 'pending')
                        ->whereIn('payment_status', ['unpaid', 'failed'])
                        ->where('inventory_reservation_status', 'reserved')
                        ->whereBetween('inventory_reservation_expires_at', [
                            now(),
                            now()->addMinutes(self::EXPIRING_ORDER_NOTIFICATION_WINDOW_MINUTES),
                        ]);

                    $expiringOrderCount = (clone $expiringOrdersQuery)->count();
                    $expiringOrders = (clone $expiringOrdersQuery)
                        ->orderBy('inventory_reservation_expires_at')
                        ->limit(self::EXPIRING_ORDER_NOTIFICATION_LIMIT)
                        ->get();
                }

                $allowedCategories = [];
                if ($user->hasPermission('manage_orders')) {
                    $allowedCategories = ['orders', 'payments'];
                }
                if ($user->hasPermission('manage_reviews')) {
                    $allowedCategories[] = 'reviews';
                }
                if ($user->hasPermission('view_inventory')) {
                    $allowedCategories[] = 'inventory';
                }

                $unreadNotifications = $user->unreadNotifications()
                    ->where('type', AdminOperationalNotification::class)
                    ->whereIn('data->category', $allowedCategories);

                $adminUnreadNotificationCount = (clone $unreadNotifications)->count();
                $adminPersistentNonInventoryUnreadCount = (clone $unreadNotifications)
                    ->where('data->category', '!=', 'inventory')
                    ->count();
                $adminNotifications = (clone $unreadNotifications)
                    ->latest()
                    ->limit(5)
                    ->get();
            }

            $view->with([
                'lowStockNotificationCount' => $lowStockNotificationCount,
                'lowStockNotifications' => $lowStockNotifications,
                'expiringOrderCount' => $expiringOrderCount,
                'expiringOrders' => $expiringOrders,
                'adminNotifications' => $adminNotifications,
                'adminUnreadNotificationCount' => $adminUnreadNotificationCount,
                'adminNotificationCount' => $lowStockNotificationCount + $expiringOrderCount + $adminPersistentNonInventoryUnreadCount,
            ]);
        });
        view()->composer('layouts.admin', function (View $view): void {
            $request = request();
            $authUser = $request->user();
            $adminUnreadCount = 0;
            $adminRecentNotifications = collect();
            $sidebarLowStockCount = 0;

            if ($authUser !== null && $authUser->isStaff()) {
                if (Schema::hasTable('notifications') && $authUser->hasPermission('view_inventory')) {
                    $adminUnreadCount = $authUser->unreadNotifications()
                        ->where('type', LowStockAlertNotification::class)
                        ->count();
                    $adminRecentNotifications = $authUser->notifications()
                        ->where('type', LowStockAlertNotification::class)
                        ->latest()
                        ->limit(10)
                        ->get();
                }

                if ($authUser->hasPermission('view_inventory') && Schema::hasTable('product_variants')) {
                    $sidebarLowStockCount = (int) (app(InventoryAlertService::class)->getCachedSummary()['total_actionable'] ?? 0);
                }
            }

            $view->with([
                'adminUnreadNotificationsCount' => $adminUnreadCount,
                'adminRecentNotifications' => $adminRecentNotifications,
                'sidebarLowStockCount' => $sidebarLowStockCount,
            ]);
        });
    }

    private function configureVietnameseAuthEmails(): void
    {
        VerifyEmail::toMailUsing(function (object $notifiable, string $url): MailMessage {
            $name = isset($notifiable->name) && is_string($notifiable->name) && $notifiable->name !== ''
                ? $notifiable->name
                : 'Quý khách';

            return (new MailMessage)
                ->subject('Xác thực địa chỉ email tài khoản - '.config('app.name'))
                ->greeting('Xin chào '.$name.',')
                ->line('Cảm ơn bạn đã đăng ký tài khoản tại '.config('app.name').'.')
                ->line('Vui lòng nhấn vào nút bên dưới để hoàn tất xác thực địa chỉ email của bạn.')
                ->action('Xác thực địa chỉ email', $url)
                ->line('Nếu bạn không tạo tài khoản này, vui lòng bỏ qua email này.')
                ->salutation("Trân trọng,\n".config('app.name'));
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $name = isset($notifiable->name) && is_string($notifiable->name) && $notifiable->name !== ''
                ? $notifiable->name
                : 'Quý khách';
            $email = method_exists($notifiable, 'getEmailForPasswordReset')
                ? $notifiable->getEmailForPasswordReset()
                : ($notifiable->email ?? '');
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $email,
            ], false));
            $expireMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            return (new MailMessage)
                ->subject('Yêu cầu đặt lại mật khẩu - '.config('app.name'))
                ->greeting('Xin chào '.$name.',')
                ->line('Chúng tôi đã nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.')
                ->action('Đặt lại mật khẩu', $url)
                ->line("Liên kết đặt lại mật khẩu này sẽ hết hạn sau {$expireMinutes} phút.")
                ->line('Nếu bạn không yêu cầu đặt lại mật khẩu, bạn có thể an tâm bỏ qua email này.')
                ->salutation("Trân trọng,\n".config('app.name'));
        });
    }

    private function configureRateLimiting(): void
    {
        $limitResponse = static function (string $actionLabel): \Closure {
            return static function (Request $request, array $headers) use ($actionLabel) {
                $retryAfter = max(1, (int) ($headers['Retry-After'] ?? 60));
                $message = "Bạn đang {$actionLabel} quá nhanh. Vui lòng thử lại sau {$retryAfter} giây.";

                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                        'retry_after' => $retryAfter,
                    ], 429, $headers);
                }

                $previousUrl = url()->previous();
                $backUrl = ($previousUrl !== '' && $previousUrl !== $request->fullUrl())
                    ? $previousUrl
                    : route('home');

                return response()->view('errors.429', [
                    'message' => $message,
                    'actionLabel' => $actionLabel,
                    'retryAfter' => $retryAfter,
                    'backUrl' => $backUrl,
                ], 429, $headers);
            };
        };

        RateLimiter::for('auth-register', static function (Request $request) use ($limitResponse): array {
            $email = strtolower(trim((string) $request->input('email', '')));

            return [
                Limit::perMinute(10)
                    ->by((string) $request->ip())
                    ->response($limitResponse('đăng ký tài khoản')),
                Limit::perMinute(3)
                    ->by($email.'|'.$request->ip())
                    ->response($limitResponse('đăng ký tài khoản')),
            ];
        });

        RateLimiter::for('auth-password-reset', static function (Request $request) use ($limitResponse): array {
            $email = strtolower(trim((string) $request->input('email', '')));

            return [
                Limit::perMinute(5)
                    ->by((string) $request->ip())
                    ->response($limitResponse('gửi yêu cầu khôi phục mật khẩu')),
                Limit::perMinute(3)
                    ->by($email.'|'.$request->ip())
                    ->response($limitResponse('gửi yêu cầu khôi phục mật khẩu')),
            ];
        });

        RateLimiter::for('ai-assistant', static function (Request $request) use ($limitResponse): Limit {
            $key = (string) ($request->user()?->getKey() ?: $request->ip());

            return Limit::perMinute(15)
                ->by($key)
                ->response($limitResponse('gửi yêu cầu tới trợ lý AI'));
        });

        RateLimiter::for('ai-read', static function (Request $request) use ($limitResponse): Limit {
            $key = (string) ($request->user()?->getKey() ?: $request->ip());

            return Limit::perMinute(60)
                ->by($key)
                ->response($limitResponse('tải thông tin sản phẩm AI'));
        });

        RateLimiter::for('coupon-check', static function (Request $request) use ($limitResponse): Limit {
            $key = ($request->user()?->getKey() ?: 'guest').'|'.$request->ip();

            return Limit::perMinute(15)
                ->by($key)
                ->response($limitResponse('kiểm tra mã giảm giá'));
        });

        RateLimiter::for('checkout-submit', static function (Request $request) use ($limitResponse): Limit {
            $key = ($request->user()?->getKey() ?: 'guest').'|'.$request->ip();

            return Limit::perMinute(6)
                ->by($key)
                ->response($limitResponse('gửi thao tác đơn hàng'));
        });

        RateLimiter::for('order-lookup', static function (Request $request) use ($limitResponse): Limit {
            return Limit::perMinute(12)
                ->by((string) $request->ip())
                ->response($limitResponse('tra cứu thông tin đơn hàng'));
        });

        RateLimiter::for('warranty-lookup', static function (Request $request) use ($limitResponse): array {
            $identifier = mb_strtoupper(trim((string) $request->input('identifier', '')));
            if ($identifier === '' && $request->filled('order_code')) {
                $identifier = mb_strtoupper(trim((string) $request->input('order_code', '')));
            }
            $normalizedIdentifier = preg_replace('/[\s-]+/', '', $identifier) ?? '';
            if (preg_match('/^[0-9+().-]+$/', $identifier) === 1) {
                $normalizedIdentifier = preg_replace('/\D+/', '', $identifier) ?? '';
            }
            $identifierHash = hash('sha256', $normalizedIdentifier === '' ? (string) $request->ip() : $normalizedIdentifier);

            return [
                Limit::perMinute(12)
                    ->by('warranty-ip:'.$request->ip())
                    ->response($limitResponse('tra cứu bảo hành')),
                Limit::perMinute(6)
                    ->by('warranty-identifier:'.$identifierHash)
                    ->response($limitResponse('tra cứu bảo hành')),
            ];
        });

        RateLimiter::for('service-request-lookup', static function (Request $request) use ($limitResponse): array {
            $ticketCode = mb_strtoupper(trim((string) $request->input('ticket_code', '')));
            $phone = preg_replace('/\D+/', '', (string) $request->input('customer_phone', '')) ?? '';
            $lookupHash = hash('sha256', $ticketCode.'|'.$phone);

            return [
                Limit::perMinute(12)
                    ->by('service-request-lookup-ip:'.$request->ip())
                    ->response($limitResponse('tra cứu phiếu dịch vụ')),
                Limit::perMinute(6)
                    ->by('service-request-lookup:'.$lookupHash)
                    ->response($limitResponse('tra cứu phiếu dịch vụ')),
            ];
        });

        RateLimiter::for('reviews-submit', static function (Request $request) use ($limitResponse): Limit {
            $key = ($request->user()?->getKey() ?: 'guest').'|'.$request->ip();

            return Limit::perMinute(6)
                ->by($key)
                ->response($limitResponse('gửi đánh giá sản phẩm'));
        });

        RateLimiter::for('cart-actions', static function (Request $request) use ($limitResponse): Limit {
            $key = ($request->user()?->getKey() ?: 'guest').'|'.$request->ip();

            return Limit::perMinute(45)
                ->by($key)
                ->response($limitResponse('thao tác giỏ hàng hoặc yêu thích'));
        });

        RateLimiter::for('catalog-search', static function (Request $request) use ($limitResponse): Limit {
            return Limit::perMinute(90)
                ->by((string) $request->ip())
                ->response($limitResponse('tìm kiếm và lọc sản phẩm'));
        });
    }
}
