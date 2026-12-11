<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Notifications\AdminOperationalNotification;
use App\Observers\OrderObserver;
use App\Observers\ProductVariantObserver;
use App\Observers\ReviewObserver;
use App\Services\CartService;
use App\Services\CustomerCollectionService;
use App\Support\PasswordPolicy;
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
        //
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

            $view->with([
                'cartCount' => $cartCount,
                'wishlistProductIds' => $wishlistProductIds,
                'wishlistCount' => count($wishlistProductIds),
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
    }
}
