<?php

namespace App\Providers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\ProductPreorder;
use App\Models\ProductQuestion;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\StoreSetting;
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
use App\Services\MarketingVideoService;
use App\Services\OrderReturnService;
use App\Services\RateLimitLockService;
use App\Services\SeasonalThemeService;
use App\Services\TechCornerService;
use App\Support\PasswordPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use SocialiteProviders\Discord\Provider as DiscordProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    private const LOW_STOCK_NOTIFICATION_THRESHOLD = 10;

    private const LOW_STOCK_NOTIFICATION_LIMIT = 5;

    private const EXPIRING_ORDER_NOTIFICATION_WINDOW_MINUTES = 15;

    private const EXPIRING_ORDER_NOTIFICATION_LIMIT = 5;

    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Order::observe(OrderObserver::class);
        ProductVariant::observe(ProductVariantObserver::class);
        Review::observe(ReviewObserver::class);

        $requestHost = request()->getHost();
        if (
            str_contains($requestHost, 'ngrok')
            || str_contains($requestHost, 'trycloudflare.com')
            || strtolower((string) request()->header('x-forwarded-proto')) === 'https'
            || str_starts_with((string) config('app.url'), 'https://')
        ) {
            URL::forceScheme('https');
        }

        Password::defaults(fn (): Password => PasswordPolicy::rule());
        Carbon::setLocale(config('app.locale', 'vi'));
        $this->configureVietnameseAuthEmails();
        $this->configureRateLimiting();
        $this->configureSocialiteProviders();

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
                    $adminTypes = [LowStockAlertNotification::class, AdminOperationalNotification::class];
                    $unreadCount = $authUser->unreadNotifications()
                        ->whereNotIn('type', $adminTypes)
                        ->count();
                    $recentNotifications = $authUser->notifications()
                        ->whereNotIn('type', $adminTypes)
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
                'storePhone' => StoreSetting::originAddress()['phone'],
                'seasonalTheme' => app(SeasonalThemeService::class)->resolve(),
                'activeRateLimitLock' => app(RateLimitLockService::class)->activeFor($request),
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

            $bannerService = app(BannerService::class);
            $sideLeftAll = $bannerGroups[Banner::PLACEMENT_SIDE_LEFT] ?? new Collection;
            $sideRightAll = $bannerGroups[Banner::PLACEMENT_SIDE_RIGHT] ?? new Collection;

            $view->with([
                'activeBanners' => $activeBanners,
                'bannerGroups' => $bannerGroups,
                'bannerCouponsMap' => $bannerCouponsMap,
                'bannerCategorySlugsMap' => $bannerCategorySlugsMap,
                'topBarBanners' => $bannerGroups[Banner::PLACEMENT_TOP_BAR] ?? collect(),
                'popupBanner' => ($bannerGroups[Banner::PLACEMENT_POPUP] ?? collect())->first(),
                'floatingBanner' => ($bannerGroups[Banner::PLACEMENT_FLOATING_CORNER] ?? collect())->first(),
                'sideLeftBanners' => $bannerService->resolveSideBannersForRequest($request, $sideLeftAll, 3),
                'sideRightBanners' => $bannerService->resolveSideBannersForRequest($request, $sideRightAll, 3),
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
                'techCornerShopArticles' => app(TechCornerService::class)->shopArticles(),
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
            $expiringOrderCount = 0;
            $expiringOrders = collect();
            $adminUnifiedNotifications = collect();
            $adminUnreadNotificationsCount = 0;
            $sidebarLowStockCount = 0;
            $sidebarPendingOrdersCount = 0;
            $sidebarPendingReturnsCount = 0;
            $sidebarPendingPreordersCount = 0;
            $sidebarPendingWarrantyClaimsCount = 0;
            $sidebarUnansweredQuestionsCount = 0;

            if ($user !== null && $user->isStaff()) {
                $allowedCategories = [];
                if ($user->hasPermission('manage_orders')) {
                    $allowedCategories = ['orders', 'order_returns', 'preorders', 'payments'];

                    if (Schema::hasTable('order_return_requests')) {
                        $sidebarPendingReturnsCount = OrderReturnRequest::query()
                            ->whereIn('status', OrderReturnService::IN_PROGRESS_STATUSES)
                            ->count();
                    }

                    if (Schema::hasTable('orders')) {
                        $sidebarPendingOrdersCount = Order::query()->where('status', 'pending')->count();

                        if (Schema::hasColumn('orders', 'inventory_reservation_status')) {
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
                    }
                }

                if ($user->hasPermission('manage_reviews')) {
                    $allowedCategories[] = 'reviews';
                }

                if ($user->hasPermission('manage_questions')) {
                    $allowedCategories[] = 'questions';

                    if (Schema::hasTable('product_questions')) {
                        $sidebarUnansweredQuestionsCount = ProductQuestion::query()->unanswered()->count();
                    }
                }

                if ($user->hasPermission('view_inventory')) {
                    $allowedCategories[] = 'inventory';

                    if (Schema::hasTable('product_variants')) {
                        $sidebarLowStockCount = (int) (app(InventoryAlertService::class)->getCachedSummary()['total_actionable'] ?? 0);
                    }
                }

                if ($user->hasPermission('manage_trade_in')) {
                    $allowedCategories[] = 'trade_in';
                }

                if ($user->hasPermission('manage_coupons')) {
                    $allowedCategories[] = 'student_verification';
                }

                if ($user->hasAnyPermission(['manage_orders', 'manage_products']) && Schema::hasTable('product_preorders')) {
                    $sidebarPendingPreordersCount = ProductPreorder::query()
                        ->whereIn('status', ProductPreorder::PENDING_FULFILLMENT_STATUSES)
                        ->count();
                }

                if ($user->hasPermission('manage_warranty_devices') && Schema::hasTable('service_requests')) {
                    $sidebarPendingWarrantyClaimsCount = ServiceRequest::query()
                        ->where('service_type', 'warranty')
                        ->where('warranty_approval_status', 'pending')
                        ->count();
                }

                if (Schema::hasTable('notifications') && ($allowedCategories !== [] || $user->hasPermission('view_inventory'))) {
                    $notifQuery = $user->notifications()
                        ->where(function ($query) use ($allowedCategories, $user): void {
                            if ($allowedCategories !== []) {
                                $query->where(function ($q) use ($allowedCategories): void {
                                    $q->where('type', AdminOperationalNotification::class)
                                        ->whereIn('data->category', $allowedCategories);
                                });
                            }

                            if ($user->hasPermission('view_inventory')) {
                                $query->orWhere('type', LowStockAlertNotification::class);
                            }
                        });

                    $adminUnreadNotificationsCount = (clone $notifQuery)->whereNull('read_at')->count();
                    $adminUnifiedNotifications = (clone $notifQuery)
                        ->latest()
                        ->limit(10)
                        ->get();
                }
            }

            $view->with([
                'expiringOrderCount' => $expiringOrderCount,
                'expiringOrders' => $expiringOrders,
                'adminUnifiedNotifications' => $adminUnifiedNotifications,
                'adminUnreadNotificationsCount' => $adminUnreadNotificationsCount,
                'sidebarLowStockCount' => $sidebarLowStockCount,
                'sidebarPendingOrdersCount' => $sidebarPendingOrdersCount,
                'sidebarPendingReturnsCount' => $sidebarPendingReturnsCount,
                'sidebarPendingPreordersCount' => $sidebarPendingPreordersCount,
                'sidebarPendingWarrantyClaimsCount' => $sidebarPendingWarrantyClaimsCount,
                'sidebarUnansweredQuestionsCount' => $sidebarUnansweredQuestionsCount,
            ]);
        });
    }

    private function configureSocialiteProviders(): void
    {
        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('discord', DiscordProvider::class);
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

                $previousUrl = (string) url()->previous();
                $sameOriginPrevious = $previousUrl !== ''
                    && str_starts_with($previousUrl, $request->getSchemeAndHttpHost());

                $backUrl = match (true) {
                    $request->routeIs('orders.track') => route('orders.track.form'),
                    $request->routeIs('warranty.lookup') => route('warranty.form'),
                    $request->routeIs('register.post') => route('register'),
                    $request->routeIs('login.post') => route('login'),
                    $request->routeIs('password.email') => route('password.request'),
                    $request->routeIs('checkout.store') => route('checkout.create'),
                    $sameOriginPrevious && ($request->isMethod('POST') || $previousUrl !== $request->fullUrl()) => $previousUrl,
                    default => route('home'),
                };

                $lock = app(RateLimitLockService::class)->record(
                    request: $request,
                    actionLabel: $actionLabel,
                    message: $message,
                    retryAfter: $retryAfter,
                    backUrl: $backUrl,
                );

                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => $lock['message'],
                        'action_label' => $lock['action_label'],
                        'retry_after' => $lock['retry_after'],
                        'total_seconds' => $lock['total_seconds'],
                        'unlock_at' => $lock['unlock_at'],
                        'server_now' => $lock['server_now'],
                        'back_url' => $lock['back_url'],
                        'lock_screen' => true,
                    ], 429, $headers);
                }

                return response()->view('components.rate-limit-overlay-host', [
                    'rateLimitLock' => $lock,
                    'isRateLimitOverlayHost' => true,
                ], 429, $headers);
            };
        };

        RateLimiter::for('auth-login', static function (Request $request) use ($limitResponse): array {
            $email = strtolower(trim((string) $request->input('email', '')));

            return [
                Limit::perMinute(20)
                    ->by((string) $request->ip())
                    ->response($limitResponse('đăng nhập')),
                Limit::perMinute(5)
                    ->by($email.'|'.$request->ip())
                    ->response($limitResponse('đăng nhập')),
            ];
        });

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

        RateLimiter::for('ui-translate', static function (Request $request) use ($limitResponse): Limit {
            $key = (string) ($request->user()?->getKey() ?: $request->ip());

            return Limit::perMinute(15)
                ->by($key)
                ->response($limitResponse('dịch giao diện'));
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

        RateLimiter::for('reviews-submit', static function (Request $request) use ($limitResponse): array {
            $key = ($request->user()?->getKey() ?: 'guest').'|'.$request->ip();

            return [
                Limit::perMinute(3)
                    ->by('reviews-minute:'.$key)
                    ->response($limitResponse('gửi đánh giá sản phẩm')),
                Limit::perHour(10)
                    ->by('reviews-hour:'.$key)
                    ->response($limitResponse('gửi đánh giá sản phẩm')),
            ];
        });

        RateLimiter::for('questions-submit', static function (Request $request) use ($limitResponse): array {
            $key = ($request->user()?->getKey() ?: 'guest').'|'.$request->ip();

            return [
                Limit::perMinute(3)
                    ->by('questions-minute:'.$key)
                    ->response($limitResponse('gửi câu hỏi sản phẩm')),
                Limit::perHour(15)
                    ->by('questions-hour:'.$key)
                    ->response($limitResponse('gửi câu hỏi sản phẩm')),
            ];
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

        RateLimiter::for('back-in-stock-subscribe', static function (Request $request) use ($limitResponse): array {
            $email = mb_strtolower(trim((string) $request->input('email', $request->user()?->email ?? '')));

            return [
                Limit::perMinute(10)
                    ->by('bis-ip:'.$request->ip())
                    ->response($limitResponse('đăng ký nhận thông báo có hàng')),
                Limit::perMinute(10)
                    ->by('bis-email:'.$email.'|'.$request->ip())
                    ->response($limitResponse('đăng ký nhận thông báo có hàng')),
            ];
        });
    }
}
