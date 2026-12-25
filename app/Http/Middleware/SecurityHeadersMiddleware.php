<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gắn HTTP Security Headers (CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy) để giảm thiểu XSS và Clickjacking.
 */
class SecurityHeadersMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', $this->buildContentSecurityPolicy());
        }

        return $response;
    }

    private function buildContentSecurityPolicy(): string
    {
        [$hotHttpOrigin, $hotWsOrigin] = $this->resolveViteHotOrigins();

        $scriptSrc = array_filter([
            "'self'",
            "'unsafe-inline'",
            "'unsafe-eval'",
            'https://cdn.jsdelivr.net',
            'https://challenges.cloudflare.com',
            $hotHttpOrigin,
        ]);

        $styleSrc = array_filter([
            "'self'",
            "'unsafe-inline'",
            'https://fonts.googleapis.com',
            'https://cdnjs.cloudflare.com',
            $hotHttpOrigin,
        ]);

        $connectSrc = array_filter([
            "'self'",
            'https://provinces.open-api.vn',
            'https://challenges.cloudflare.com',
            $hotHttpOrigin,
            $hotWsOrigin,
        ]);

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://challenges.cloudflare.com",
            'script-src '.implode(' ', $scriptSrc),
            'style-src '.implode(' ', $styleSrc),
            "font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com",
            "img-src 'self' data: blob: https:",
            'connect-src '.implode(' ', $connectSrc),
        ];

        return implode('; ', $directives);
    }

    /**
     * Cho phép Vite HMR hoạt động bình thường khi đang chạy npm run dev ở môi trường local.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveViteHotOrigins(): array
    {
        $hotPath = public_path('hot');
        if (! is_file($hotPath)) {
            return [null, null];
        }

        $hotUrl = trim((string) file_get_contents($hotPath));
        $parsed = parse_url($hotUrl);
        if (! is_array($parsed) || empty($parsed['host'])) {
            return [null, null];
        }

        $scheme = $parsed['scheme'] ?? 'http';
        $host = $parsed['host'];
        $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';
        $wsScheme = $scheme === 'https' ? 'wss' : 'ws';

        return [
            "{$scheme}://{$host}{$port}",
            "{$wsScheme}://{$host}{$port}",
        ];
    }
}
