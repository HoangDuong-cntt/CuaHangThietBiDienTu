<?php

namespace App\Providers;

use App\Services\CartService;
use App\Services\CustomerCollectionService;
use App\Services\LogSmsGateway;
use App\Services\SmsGateway;
use App\Support\PasswordPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->app->bind(SmsGateway::class, LogSmsGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn (): Password => PasswordPolicy::rule());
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

            $view->with([
                'cartCount' => $cartCount,
                'wishlistProductIds' => $wishlistProductIds,
                'wishlistCount' => count($wishlistProductIds),
            ]);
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
