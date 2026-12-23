<?php

namespace Tests\Feature;

use App\Services\GeminiService;
use App\Services\UiTranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiRateLimitFallbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Config::set('services.gemini.api_key', 'test-gemini-api-key');
        Config::set('services.gemini.model', 'gemini-primary-test');
        Config::set('services.gemini.fallback_model', 'gemini-fallback-test');
    }

    public function test_ai_chat_retries_once_to_fallback_model_when_primary_returns_429_and_caches_reply(): void
    {
        Http::fake([
            '*gemini-primary-test*' => Http::response([
                'error' => ['code' => 429, 'message' => 'Resource has been exhausted'],
            ], 429),
            '*gemini-fallback-test*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'D&D AI gợi ý bạn tham khảo dòng laptop mỏng nhẹ chính hãng tại D&D.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.99.1.1'])
            ->postJson('/api/ai/chat', [
                'message' => 'Tư vấn laptop học tập dưới 20 triệu',
                'session_id' => 'fallback-sess-1',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('reply', 'D&D AI gợi ý bạn tham khảo dòng laptop mỏng nhẹ chính hãng tại D&D.');

        // Câu hỏi lặp lại ở session khác phải lấy từ Cache, không gọi lại Gemini HTTP
        $this->withServerVariables(['REMOTE_ADDR' => '10.99.1.2'])
            ->postJson('/api/ai/chat', [
                'message' => 'Tư vấn laptop học tập dưới 20 triệu',
                'session_id' => 'fallback-sess-2',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('reply', 'D&D AI gợi ý bạn tham khảo dòng laptop mỏng nhẹ chính hãng tại D&D.');

        Http::assertSentCount(2);
        Http::assertSentInOrder([
            fn (ClientRequest $request): bool => str_contains($request->url(), 'gemini-primary-test:generateContent'),
            fn (ClientRequest $request): bool => str_contains($request->url(), 'gemini-fallback-test:generateContent'),
        ]);
    }

    public function test_ai_chat_returns_friendly_vietnamese_message_when_both_models_return_429(): void
    {
        Http::fake([
            '*' => Http::response([
                'error' => ['code' => 429, 'message' => 'Too many requests'],
            ], 429),
        ]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.99.1.3'])
            ->postJson('/api/ai/chat', [
                'message' => 'Cửa hàng có bán chuột gaming không?',
                'session_id' => 'rate-limit-sess-1',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $reply = (string) $response->json('reply');
        $this->assertStringContainsString('D&D AI', $reply);
        $this->assertStringContainsString('quá tải', $reply);

        Http::assertSentCount(2);
    }

    public function test_gemini_summary_caches_successful_result_across_calls(): void
    {
        Http::fake([
            '*gemini-primary-test*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'pros' => ['Hiệu năng ổn định', 'Thiết kế gọn nhẹ'],
                                        'cons' => ['Giá bán thuộc phân khúc cao'],
                                        'target_users' => 'Sinh viên và nhân viên văn phòng',
                                    ], JSON_UNESCAPED_UNICODE),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(GeminiService::class);
        $context = [
            'name' => 'MacBook Air M4 13 inch',
            'brand' => 'Apple',
            'category' => 'Laptop',
            'specs' => ['CPU' => 'Apple M4', 'RAM' => '16GB'],
        ];

        $first = $service->previewProductSummary($context);
        $second = $service->previewProductSummary($context);

        $this->assertSame($first, $second);
        $this->assertSame(['Hiệu năng ổn định', 'Thiết kế gọn nhẹ'], $first['pros']);
        Http::assertSentCount(1);
    }

    public function test_ui_translation_service_retries_once_on_429_and_enforces_route_rate_limit(): void
    {
        Http::fake([
            '*gemini-primary-test*' => Http::response(['error' => ['code' => 429]], 429),
            '*gemini-fallback-test*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => json_encode(['Cart', 'Checkout'])],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $translated = app(UiTranslationService::class)->translateBatch(['Giỏ hàng', 'Thanh toán'], 'en');

        $this->assertSame([
            'Giỏ hàng' => 'Cart',
            'Thanh toán' => 'Checkout',
        ], $translated);
        Http::assertSentCount(2);

        for ($i = 1; $i <= 15; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.99.2.1'])
                ->postJson(route('api.ui.translate'), [
                    'texts' => ['Giỏ hàng'],
                    'target' => 'en',
                ])
                ->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.99.2.1'])
            ->postJson(route('api.ui.translate'), [
                'texts' => ['Giỏ hàng'],
                'target' => 'en',
            ])
            ->assertStatus(429);
    }
}
