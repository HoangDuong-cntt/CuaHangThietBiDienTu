<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\WarrantyPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarrantyPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_warranty_page_keeps_purchased_device_lookup_and_adds_product_tab(): void
    {
        $this->get(route('warranty.form'))
            ->assertOk()
            ->assertSee('Sản phẩm đang bán')
            ->assertSee('Máy đã mua')
            ->assertSee('name="identifier"', false)
            ->assertSee(route('warranty.lookup'), false);
    }

    public function test_public_suggestions_search_active_products_by_name_master_sku_and_variant_sku(): void
    {
        $product = Product::factory()->create([
            'name' => 'TEST Tai nghe',
            'sku_master' => 'TEST-HEADSET-001',
        ]);
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'TEST-HEADSET-BLACK',
        ]);
        Product::factory()->create([
            'name' => 'TEST Tai nghe đã ẩn',
            'is_active' => false,
        ]);

        $this->getJson(route('warranty.products.suggestions', ['q' => 'TEST Tai nghe']))
            ->assertOk()
            ->assertJsonPath('data.0.slug', $product->slug);

        $this->getJson(route('warranty.products.suggestions', ['q' => 'TEST-HEADSET-001']))
            ->assertOk()
            ->assertJsonPath('data.0.sku', 'TEST-HEADSET-001');

        $this->getJson(route('warranty.products.suggestions', ['q' => 'TEST-HEADSET-BLACK']))
            ->assertOk()
            ->assertJsonPath('data.0.slug', $product->slug)
            ->assertJsonMissing(['name' => 'TEST Tai nghe đã ẩn']);
    }

    public function test_policy_uses_product_override_then_category_content_and_product_warranty_months(): void
    {
        $parentCategory = Category::factory()->create();
        $category = Category::factory()->create(['parent_id' => $parentCategory->id]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'warranty_months' => 24,
        ]);
        $parentCategory->warrantyPolicy()->create([
            'coverage_scope' => 'TEST phạm vi danh mục gốc',
            'extended_plans' => [[
                'name' => 'TEST Mở rộng',
                'duration_months' => 12,
                'price' => 1250000,
                'description' => 'TEST áp dụng khi mua cùng sản phẩm',
            ]],
        ]);
        $category->warrantyPolicy()->create([
            'exclusions' => 'TEST trường hợp từ chối',
            'replacement_terms' => null,
            'process' => 'TEST quy trình danh mục',
            'estimated_processing_time' => null,
            'receiving_branches' => null,
        ]);
        $product->warrantyPolicy()->create([
            'coverage_scope' => 'TEST phạm vi riêng của sản phẩm',
        ]);

        $this->get(route('warranty.form', ['product' => $product->slug]))
            ->assertOk()
            ->assertSee('TEST phạm vi riêng của sản phẩm')
            ->assertSee('TEST trường hợp từ chối')
            ->assertSee('TEST quy trình danh mục')
            ->assertSee('24 tháng')
            ->assertSee('TEST Mở rộng')
            ->assertSee('1.250.000 ₫')
            ->assertSee('Đang cập nhật');

        $inheritingProduct = Product::factory()->create(['category_id' => $category->id]);
        $this->get(route('warranty.form', ['product' => $inheritingProduct->slug]))
            ->assertOk()
            ->assertSee('TEST phạm vi danh mục gốc');
    }

    public function test_missing_terms_render_as_updating_and_unconfigured_extended_plans_are_hidden(): void
    {
        $product = Product::factory()->create(['warranty_months' => 18]);

        $this->get(route('warranty.form', ['product' => $product->slug]))
            ->assertOk()
            ->assertSee('18 tháng')
            ->assertSee('Đang cập nhật')
            ->assertDontSee('Gói bảo hành mở rộng');
    }

    public function test_admin_can_save_category_policy_and_product_override_with_optional_plans(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->actingAs($admin)
            ->put(route('admin.warranty-policies.categories.update', $category), [
                'coverage_scope' => 'TEST phạm vi danh mục',
                'extended_plans' => [[
                    'name' => 'TEST Gói mở rộng',
                    'duration_months' => 12,
                    'price' => 850000,
                ]],
            ])
            ->assertRedirect(route('admin.warranty-policies.index', ['category_id' => $category->id]));

        $this->assertDatabaseHas('warranty_policies', [
            'category_id' => $category->id,
            'coverage_scope' => 'TEST phạm vi danh mục',
        ]);
        $this->actingAs($admin)
            ->get(route('admin.warranty-policies.index', ['category_id' => $category->id]))
            ->assertOk()
            ->assertSee('Lưu chính sách danh mục')
            ->assertSee('TEST phạm vi danh mục');

        $this->actingAs($admin)
            ->put(route('admin.warranty-policies.products.update', $product), [
                'coverage_scope' => 'TEST phạm vi riêng',
            ])
            ->assertRedirect(route('admin.warranty-policies.index', ['product_id' => $product->id]));

        $this->assertDatabaseHas('warranty_policies', [
            'product_id' => $product->id,
            'coverage_scope' => 'TEST phạm vi riêng',
        ]);
        $this->assertSame(
            'TEST phạm vi riêng',
            WarrantyPolicy::query()->where('product_id', $product->id)->value('coverage_scope'),
        );
        $this->actingAs($admin)
            ->get(route('admin.warranty-policies.index', ['product_id' => $product->id]))
            ->assertOk()
            ->assertSee('Lưu ghi đè sản phẩm')
            ->assertSee($product->sku_master);

        $this->get(route('warranty.form', ['product' => $product->slug]))
            ->assertOk()
            ->assertSee('TEST phạm vi riêng')
            ->assertSee('TEST Gói mở rộng')
            ->assertSee('850.000 ₫');
    }

    public function test_product_detail_has_in_page_policy_dialog_triggers_and_no_unverified_exchange_promise(): void
    {
        $product = Product::factory()->create([
            'name' => 'TEST Product Detail',
            'warranty_months' => 30,
        ]);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('id="product-warranty-policy"', false)
            ->assertSee('data-open-warranty-policy', false)
            ->assertSee('30 tháng')
            ->assertSee('Điều kiện đổi máy')
            ->assertDontSee('1 Đổi 1 trong 30 ngày')
            ->assertSee('Đang cập nhật');
    }
}
