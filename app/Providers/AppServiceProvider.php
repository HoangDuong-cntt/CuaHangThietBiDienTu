<?php

namespace App\Providers;

use App\Services\CartService;
use App\Services\CustomerCollectionService;
use App\Support\PasswordPolicy;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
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
    }
}
