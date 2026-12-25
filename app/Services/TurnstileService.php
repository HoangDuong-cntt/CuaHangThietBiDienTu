<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TurnstileService
{
    public function isEnabled(): bool
    {
        return (bool) config('services.turnstile.enabled', true);
    }

    public function siteKey(): string
    {
        return trim((string) config('services.turnstile.site_key', ''));
    }

    public function secretKey(): string
    {
        return trim((string) config('services.turnstile.secret_key', ''));
    }

    public function isConfigured(): bool
    {
        return $this->siteKey() !== '' && $this->secretKey() !== '';
    }

    /**
     * Xác thực mã phản hồi Cloudflare Turnstile ở phía máy chủ.
     *
     * @return array{success: bool, message: ?string, error_codes: list<string>}
     */
    public function verify(?string $token, ?string $remoteIp = null): array
    {
        if (! $this->isEnabled()) {
            return [
                'success' => true,
                'message' => null,
                'error_codes' => [],
            ];
        }

        $cleanToken = trim((string) $token);

        if ($cleanToken === '') {
            return [
                'success' => false,
                'message' => 'Vui lòng hoàn tất xác minh "Tôi không phải là người máy" trước khi đăng ký.',
                'error_codes' => ['missing-input-response'],
            ];
        }

        $secret = $this->secretKey();
        if ($secret === '') {
            Log::error('Cloudflare Turnstile secret key chưa được cấu hình.');

            return [
                'success' => false,
                'message' => 'Hệ thống xác minh chống bot chưa được cấu hình đầy đủ. Vui lòng thử lại sau.',
                'error_codes' => ['missing-input-secret'],
            ];
        }

        $verifyUrl = (string) config('services.turnstile.verify_url', 'https://challenges.cloudflare.com/turnstile/v0/siteverify');

        $payload = [
            'secret' => $secret,
            'response' => $cleanToken,
        ];

        if (is_string($remoteIp) && trim($remoteIp) !== '') {
            $payload['remoteip'] = trim($remoteIp);
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(8)
                ->post($verifyUrl, $payload);

            if (! $response->successful()) {
                Log::warning('Cloudflare Turnstile siteverify trả về HTTP lỗi.', [
                    'status' => $response->status(),
                    'ip' => $remoteIp,
                ]);

                return [
                    'success' => false,
                    'message' => 'Không thể kết nối tới dịch vụ xác minh Cloudflare. Vui lòng thử lại sau giây lát.',
                    'error_codes' => ['http-error'],
                ];
            }

            $body = $response->json();
            $passed = is_array($body) && ($body['success'] ?? false) === true;
            $errorCodes = is_array($body['error-codes'] ?? null)
                ? array_values(array_map('strval', $body['error-codes']))
                : [];

            if (! $passed) {
                Log::info('Cloudflare Turnstile xác minh thất bại.', [
                    'ip' => $remoteIp,
                    'error_codes' => $errorCodes,
                ]);

                return [
                    'success' => false,
                    'message' => 'Xác minh chống bot không thành công hoặc đã hết hạn. Vui lòng thực hiện lại bước xác minh.',
                    'error_codes' => $errorCodes,
                ];
            }

            return [
                'success' => true,
                'message' => null,
                'error_codes' => [],
            ];
        } catch (Throwable $exception) {
            Log::warning('Lỗi kết nối tới Cloudflare Turnstile siteverify.', [
                'ip' => $remoteIp,
                'error' => $exception->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Không thể kết nối tới máy chủ xác minh chống bot. Vui lòng thử lại sau giây lát.',
                'error_codes' => ['connection-exception'],
            ];
        }
    }
}
