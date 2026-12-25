<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocaleMiddleware;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LocaleSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_switch_locale_between_vietnamese_and_english_across_all_pages(): void
    {
        // Mặc định là Tiếng Việt
        $this->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('<html lang="vi"', false)
            ->assertSee('VI · Tiếng Việt')
            ->assertSee('EN · English');

        // Chuyển sang Tiếng Anh
        $switchToEn = $this->from(route('student-deals.index'))
            ->post(route('locale.switch'), ['locale' => 'en']);

        $switchToEn->assertRedirect(route('student-deals.index'));
        $switchToEn->assertCookie(SetLocaleMiddleware::COOKIE_NAME, 'en');
        $switchToEn->assertSessionHas('app_locale', 'en');

        // Các trang khác đều tự động mang lang="en"
        $this->withSession(['app_locale' => 'en'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="en"', false);

        $this->withSession(['app_locale' => 'en'])
            ->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('<html lang="en"', false);

        // Chuyển lại về Tiếng Việt
        $this->post(route('locale.switch'), ['locale' => 'vi'])
            ->assertCookie(SetLocaleMiddleware::COOKIE_NAME, 'vi')
            ->assertSessionHas('app_locale', 'vi');

        $this->withSession(['app_locale' => 'vi'])
            ->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('<html lang="vi"', false);
    }

    public function test_invalid_locale_falls_back_safely_to_vietnamese(): void
    {
        $this->post(route('locale.switch'), ['locale' => 'fr'])
            ->assertSessionHas('app_locale', 'vi')
            ->assertCookie(SetLocaleMiddleware::COOKIE_NAME, 'vi');
    }

    public function test_ui_translate_api_translates_and_caches_results(): void
    {
        Cache::flush();
        Config::set('services.gemini.api_key', 'test-fake-key');
        Config::set('services.gemini.model', 'gemini-3.5-flash-lite');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        '0' => 'Weekend Super Tech Sale',
                                        '1' => 'Free shipping nationwide',
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        // Lần 1: gọi Gemini và lưu cache
        $this->postJson(route('api.ui.translate'), [
            'target' => 'en',
            'texts' => [
                'Siêu hội công nghệ cuối tuần',
                'Miễn phí vận chuyển toàn quốc',
            ],
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('translations.Siêu hội công nghệ cuối tuần', 'Weekend Super Tech Sale')
            ->assertJsonPath('translations.Miễn phí vận chuyển toàn quốc', 'Free shipping nationwide');

        Http::assertSentCount(1);

        // Lần 2: đọc thẳng từ Cache, không gọi lại Gemini
        $this->postJson(route('api.ui.translate'), [
            'target' => 'en',
            'texts' => [
                'Siêu hội công nghệ cuối tuần',
            ],
        ])
            ->assertOk()
            ->assertJsonPath('translations.Siêu hội công nghệ cuối tuần', 'Weekend Super Tech Sale');

        Http::assertSentCount(1);
    }

    public function test_legacy_vietnamese_urls_permanently_redirect_to_english_routes(): void
    {
        $this->get('/uu-dai-hssv')->assertStatus(301)->assertRedirect('/student-deals');
        $this->get('/may-cu')->assertStatus(301)->assertRedirect('/like-new');
        $this->get('/may-cu/iphone-15-pro')->assertStatus(301)->assertRedirect(route('like-new.show', ['slug' => 'iphone-15-pro']));
        $this->get('/thu-cu-doi-moi')->assertStatus(301)->assertRedirect('/trade-in');

        $this->get('/student-deals')->assertOk();
        $this->get('/like-new')->assertOk();
        $this->get('/trade-in')->assertOk();

        // Legacy Vietnamese category query slug redirects 301 to English slug
        Category::create([
            'name' => 'Điện Thoại',
            'slug' => 'smartphones',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $this->get('/shop?category=dien-thoai')
            ->assertStatus(301)
            ->assertRedirect(route('shop.index', ['category' => 'smartphones']));
    }

    public function test_email_and_pdf_templates_render_bilingual_content_by_locale(): void
    {
        app()->setLocale('en');
        $enHtml = view('mail.student-verification-otp', [
            'studentName' => 'Test Student',
            'schoolName' => 'HCMUS',
            'otpCode' => '123456',
            'expiresMinutes' => 10,
        ])->render();

        $this->assertStringContainsString('<html lang="en">', $enHtml);
        $this->assertStringContainsString('School Email Verification Code', $enHtml);

        app()->setLocale('vi');
        $viHtml = view('mail.student-verification-otp', [
            'studentName' => 'Test Student',
            'schoolName' => 'HCMUS',
            'otpCode' => '123456',
            'expiresMinutes' => 10,
        ])->render();

        $this->assertStringContainsString('<html lang="vi">', $viHtml);
        $this->assertStringContainsString('Mã xác minh email trường học', $viHtml);
    }

    public function test_ui_translate_api_falls_back_to_google_gtx_when_gemini_key_is_missing(): void
    {
        Cache::flush();
        Config::set('services.gemini.api_key', '');

        Http::fake([
            'translate.googleapis.com/*' => Http::response([
                [
                    ["Curated technology.\n§§§\nSecure Payment", "Tinh chọn công nghệ.\n§§§\nThanh toán an toàn"],
                ],
            ], 200),
        ]);

        $this->postJson(route('api.ui.translate'), [
            'target' => 'en',
            'texts' => [
                'Tinh chọn công nghệ.',
                'Thanh toán an toàn',
            ],
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('translations', [
                'Tinh chọn công nghệ.' => 'Curated technology.',
                'Thanh toán an toàn' => 'Secure Payment',
            ]);

        Http::assertSentCount(1);
    }

    public function test_ui_translate_api_uses_fast_gtx_first_parallel_pool_without_calling_gemini(): void
    {
        Cache::flush();
        Config::set('services.ui_translation.provider', 'gtx_first');
        Config::set('services.gemini.api_key', 'test-fake-key');

        Http::fake([
            'translate.googleapis.com/*' => Http::response([
                [
                    ["Weekend Hot Sale\n§§§\nFree Express Delivery", "Hot Sale Cuối Tuần\n§§§\nMiễn phí giao hỏa tốc"],
                ],
            ], 200),
        ]);

        // Lần 1: gọi Google GTX (không gọi Gemini) và lưu cache theo lô
        $this->postJson(route('api.ui.translate'), [
            'target' => 'en',
            'texts' => [
                'Hot Sale Cuối Tuần',
                'Miễn phí giao hỏa tốc',
            ],
        ])
            ->assertOk()
            ->assertJsonPath('translations', [
                'Hot Sale Cuối Tuần' => 'Weekend Hot Sale',
                'Miễn phí giao hỏa tốc' => 'Free Express Delivery',
            ]);

        Http::assertSentCount(1);
        Http::assertNotSent(static fn ($req): bool => str_contains($req->url(), 'generativelanguage.googleapis.com'));

        // Lần 2: đọc thẳng từ Cache::many(), không phát sinh HTTP call
        $this->postJson(route('api.ui.translate'), [
            'target' => 'en',
            'texts' => [
                'Hot Sale Cuối Tuần',
                'Miễn phí giao hỏa tốc',
            ],
        ])
            ->assertOk()
            ->assertJsonPath('translations.Hot Sale Cuối Tuần', 'Weekend Hot Sale');

        Http::assertSentCount(1);
    }

    public function test_i18n_warmup_command_preloads_categories_into_translation_cache(): void
    {
        Cache::flush();
        Config::set('services.ui_translation.provider', 'gtx_first');

        Category::create([
            'name' => 'Máy tính xách tay cao cấp',
            'slug' => 'premium-laptops',
            'is_visible' => true,
        ]);

        Http::fake([
            'translate.googleapis.com/*' => static function ($request) {
                $q = (string) ($request->data()['q'] ?? '');
                $parts = preg_split('/\n§§§\n/u', $q) ?: [$q];
                $translatedParts = array_map(
                    static fn (string $p): string => $p === 'Máy tính xách tay cao cấp' ? 'Premium Laptops' : 'EN: '.$p,
                    $parts,
                );

                return Http::response([
                    [
                        [implode("\n§§§\n", $translatedParts), $q],
                    ],
                ], 200);
            },
        ]);

        $this->artisan('i18n:warmup-en')->assertSuccessful();
        $callsAfterWarmup = count(Http::recorded());
        $this->assertGreaterThan(0, $callsAfterWarmup);

        // Subsequent API request hits cache directly (0 extra HTTP calls)
        $this->postJson(route('api.ui.translate'), [
            'target' => 'en',
            'texts' => ['Máy tính xách tay cao cấp'],
        ])
            ->assertOk()
            ->assertJsonPath('translations.Máy tính xách tay cao cấp', 'Premium Laptops');

        Http::assertSentCount($callsAfterWarmup);
    }
}
