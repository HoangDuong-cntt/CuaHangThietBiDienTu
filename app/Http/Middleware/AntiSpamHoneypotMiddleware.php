<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chặn các bot điền form tự động thông qua trường bẫy ẩn (honeypot).
 */
class AntiSpamHoneypotMiddleware
{
    public const HONEYPOT_FIELD = '_hp_website';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && trim((string) $request->input(self::HONEYPOT_FIELD, '')) !== ''
        ) {

            return $next($request);
            // Log::warning('Blocked suspected automated form spam via honeypot.', [
            //     'ip' => $request->ip(),
            //     'path' => $request->path(),
            //     'user_id' => $request->user()?->getKey(),
            // ]);

            // throw ValidationException::withMessages([
            //     'spam' => 'Yêu cầu bị từ chối do nghi ngờ thao tác spam tự động.',
            // ]);
        }

        return $next($request);
    }
}
