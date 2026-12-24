<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSpecification;
use App\Models\Role;
use App\Models\Specification;
use App\Models\SpecificationGroup;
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

    private function createAdminUser(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $adminRole = Role::query()->where('name', 'admin')->first();

        return User::query()->create([
            'name' => 'Admin AI Tester',
            'email' => 'admin_ai_'.uniqid().'@dnd.vn',
            'phone' => '0909000999',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'role_id' => $adminRole?->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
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

        $response = $this->actingAs($this->createAdminUser())->postJson("/api/ai/summary/{$product->id}");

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

        $response = $this->actingAs($this->createAdminUser())->postJson('/api/ai/generate-description', [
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

        $fallbackResponse = $this->actingAs($this->createAdminUser())->postJson('/api/ai/summary-preview', [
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
        $admin = $this->createAdminUser();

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

    public function test_ai_product_context_endpoint_returns_active_product_details_and_specs(): void
    {
        $brand = Brand::factory()->create(['name' => 'Apple', 'is_visible' => true]);
        $category = Category::factory()->create(['name' => 'Laptop Văn Phòng', 'is_visible' => true]);
        $product = Product::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'MacBook Air 13 inch M4 2025',
            'base_price' => 27990000,
            'sale_price' => 26490000,
            'screen_size' => 13.6,
            'weight_grams' => 1240,
            'battery_mah' => 4500,
            'battery_wh' => 52.6,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $group = SpecificationGroup::query()->create([
            'category_id' => $category->id,
            'name' => 'Hiệu năng',
            'sort_order' => 1,
        ]);
        $spec = Specification::query()->create([
            'group_id' => $group->id,
            'name' => 'Vi xử lý',
            'unit' => '',
            'data_type' => 'text',
            'is_comparable' => true,
            'sort_order' => 1,
        ]);
        ProductSpecification::query()->create([
            'product_id' => $product->id,
            'specification_id' => $spec->id,
            'value_text' => 'Apple M4 10-core',
        ]);

        $this->getJson("/api/ai/product-context/{$product->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('product.id', $product->id)
            ->assertJsonPath('product.name', 'MacBook Air 13 inch M4 2025')
            ->assertJsonPath('product.brand', 'Apple')
            ->assertJsonPath('product.price_formatted', '26.490.000đ')
            ->assertJsonPath('product.specs.0.name', 'Vi xử lý')
            ->assertJsonPath('product.specs.0.value', 'Apple M4 10-core');

        $inactive = Product::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'is_active' => false,
        ]);

        $this->getJson("/api/ai/product-context/{$inactive->id}")
            ->assertNotFound();
    }

    public function test_ai_chat_with_product_context_returns_product_specific_fallback_when_gemini_unavailable(): void
    {
        config(['services.gemini.api_key' => null]);

        $brand = Brand::factory()->create(['name' => 'Apple']);
        $category = Category::factory()->create(['name' => 'Laptop']);
        $product = Product::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'MacBook Air 15 inch M4 2025',
            'base_price' => 31490000,
            'sale_price' => null,
            'screen_size' => 15.3,
            'weight_grams' => 1510,
            'battery_mah' => 5600,
            'battery_wh' => 66.5,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/ai/chat', [
            'message' => 'Máy này nặng bao nhiêu?',
            'product_id' => $product->id,
            'session_id' => 'test-product-fallback',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $reply = (string) $response->json('reply');
        $this->assertStringContainsString('MacBook Air 15 inch M4 2025', $reply);
        $this->assertStringContainsString('31.490.000đ', $reply);
        $this->assertStringContainsString('1.51 kg', $reply);
    }

    public function test_compare_and_shop_pages_pass_product_payload_into_ask_ai_buttons(): void
    {
        $brand = Brand::factory()->create(['name' => 'Apple', 'is_visible' => true]);
        $category = Category::factory()->create(['name' => 'Laptop', 'is_visible' => true]);
        $product = Product::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'MacBook Air 13 inch M4 2025',
            'base_price' => 26490000,
            'is_active' => true,
        ]);

        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSee('id="ai-product-context-bar"', false)
            ->assertSee('openWithProduct(JSON.parse(this.dataset.aiProduct))', false)
            ->assertSee('MacBook Air 13 inch M4 2025');

        $this->get(route('compare.index', ['ids' => $product->id]))
            ->assertOk()
            ->assertSee('id="ai-product-context-bar"', false)
            ->assertSee('openWithProduct(JSON.parse(this.dataset.aiProduct))', false)
            ->assertSee('Hỏi AI về máy này');
    }
}
