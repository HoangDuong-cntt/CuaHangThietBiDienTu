<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_chat_prompt_uses_dnd_ai_branding_and_includes_catalog_hint(): void
    {
        $keyboardCategory = Category::factory()->create([
            'name' => 'Chuột, Bàn Phím & Gear',
            'slug' => 'chuot-ban-phim',
        ]);

        Product::factory()->create([
            'category_id' => $keyboardCategory->id,
            'name' => 'Bàn phím cơ Logitech Pebble K380s',
            'slug' => 'ban-phim-logitech-pebble-k380s',
            'base_price' => 890000,
            'is_active' => true,
        ]);

        config(['services.gemini.api_key' => 'fake-gemini-key']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'D&D AI xin chào bạn! D&D. hiện có mẫu Bàn phím cơ Logitech Pebble K380s giá 890.000đ.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->postJson('/api/ai/chat', [
            'message' => 'Tư vấn bàn phím dưới 1 triệu',
            'session_id' => 'test-dnd-session',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        Http::assertSent(function (HttpRequest $request): bool {
            $prompt = (string) ($request['contents'][0]['parts'][0]['text'] ?? '');

            return str_contains($prompt, 'D&D AI')
                && str_contains($prompt, 'Bàn phím cơ Logitech Pebble K380s')
                && ! str_contains($prompt, 'SmartTech');
        });
    }

    public function test_ai_chat_fallback_reply_uses_dnd_branding_when_gemini_unavailable(): void
    {
        config(['services.gemini.api_key' => null]);

        $response = $this->postJson('/api/ai/chat', [
            'message' => 'Tư vấn laptop học tập',
            'session_id' => 'test-dnd-fallback',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $reply = (string) $response->json('reply');
        $this->assertStringContainsString('D&D.', $reply);
        $this->assertStringContainsString('D&D AI', $reply);
        $this->assertStringNotContainsString('SmartTech', $reply);
    }

    public function test_ai_summary_prompt_uses_dnd_branding(): void
    {
        $product = Product::factory()->create([
            'name' => 'D&D Ultrabook Air M4',
            'slug' => 'dd-ultrabook-air-m4',
        ]);

        config(['services.gemini.api_key' => 'fake-gemini-key']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => '{"pros":["Mỏng nhẹ"],"cons":["Ít cổng"],"target_users":"Sinh viên"}'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->postJson("/api/ai/summary/{$product->id}");

        $response->assertOk()
            ->assertJsonPath('success', true);

        Http::assertSent(function (HttpRequest $request): bool {
            $prompt = (string) ($request['contents'][0]['parts'][0]['text'] ?? '');

            return str_contains($prompt, 'D&D.') && ! str_contains($prompt, 'SmartTech');
        });
    }

    public function test_ai_generate_description_returns_generated_content(): void
    {
        config(['services.gemini.api_key' => 'fake-gemini-key']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => '<h3>Thiết kế đẳng cấp</h3><p>MacBook Air M4 mỏng nhẹ vượt trội.</p>'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->postJson('/api/ai/generate-description', [
            'product_name' => 'MacBook Air 13 inch M4',
            'brand' => 'Apple',
            'specs' => [
                'Trọng lượng' => '1240 g',
                'Màn hình' => '13.6 inch',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('description', '<h3>Thiết kế đẳng cấp</h3><p>MacBook Air M4 mỏng nhẹ vượt trội.</p>');

        Http::assertSent(function (HttpRequest $request): bool {
            $prompt = (string) ($request['contents'][0]['parts'][0]['text'] ?? '');

            return str_contains($prompt, 'MacBook Air 13 inch M4')
                && str_contains($prompt, 'Apple')
                && str_contains($prompt, '1240 g');
        });
    }

    public function test_ai_summary_preview_works_with_gemini_and_fallback_for_unsaved_product(): void
    {
        config(['services.gemini.api_key' => null]);

        $fallbackResponse = $this->postJson('/api/ai/summary-preview', [
            'product_name' => 'Ultrabook Demo 1kg',
            'weight_grams' => 1150,
            'battery_wh' => 75,
            'warranty_months' => 24,
        ]);

        $fallbackResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'summary' => ['pros', 'cons', 'target_users'],
            ]);

        $this->assertStringContainsString('1.15kg', implode(' ', $fallbackResponse->json('summary.pros')));
    }

    public function test_admin_product_forms_render_ai_action_buttons(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $adminRole = Role::where('name', 'admin')->first();

        $admin = User::create([
            'name' => 'Admin AI Tester',
            'email' => 'admin_ai_test@dnd.vn',
            'phone' => '0909000999',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'role_id' => $adminRole?->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $product = Product::factory()->create([
            'name' => 'MacBook Pro AI Test',
            'ai_summary' => [
                'pros' => ['Màn hình đẹp'],
                'cons' => ['Giá cao'],
                'target_users' => 'Lập trình viên',
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('id="btn-ai-generate-description"', false)
            ->assertSee('data-url="/api/ai/generate-description"', false)
            ->assertSee('id="btn-ai-generate-summary"', false)
            ->assertSee('data-summary-url="/api/ai/summary-preview"', false)
            ->assertSee('id="ai-summary-preview"', false);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('id="btn-ai-generate-description"', false)
            ->assertSee('id="btn-ai-generate-summary"', false)
            ->assertSee('data-summary-url="/api/ai/summary/'.$product->id.'"', false);
    }
}
