<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleMiddleware
{
    /**
     * @var list<string>
     */
    public const SUPPORTED_LOCALES = ['vi', 'en'];

    public const COOKIE_NAME = 'dnd_locale';

    /**
     * Áp dụng ngôn ngữ đã chọn (session ưu tiên, fallback cookie, mặc định vi).
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('app_locale')
            ?? $request->cookie(self::COOKIE_NAME)
            ?? 'vi';

        if (! is_string($locale) || ! in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = 'vi';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
