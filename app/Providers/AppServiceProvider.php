<?php

namespace App\Providers;

use App\Services\CartService;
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

        view()->composer('layouts.client', function (View $view): void {
            $view->with('cartCount', app(CartService::class)->count(request()));
        });
    }
}
