<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\WarrantyPolicy;
use Database\Seeders\CategorySeeder;
use Database\Seeders\WarrantyPolicySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarrantyPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_every_category_and_product_without_overwriting_custom_terms(): void
    {
        $this->seed(CategorySeeder::class);
        $duplicateLaptopCategory = Category::factory()->create([
            'name' => 'laptop gaming',
            'slug' => 'laptop-gaming-2',
        ]);
        $laptopCategory = Category::query()->where('slug', 'laptop-gaming')->firstOrFail();
        $product = Product::factory()->create([
            'name' => 'TEST MacBook warranty terms',
            'sku_master' => 'TEST-MACBOOK-WARRANTY',
            'category_id' => $laptopCategory->id,
            'warranty_months' => 18,
        ]);
        $customCategory = Category::query()->where('slug', 'smartphones')->firstOrFail();
        $customCategory->warrantyPolicy()->create([
            'coverage_scope' => 'TEST category policy kept',
        ]);
        $customProduct = Product::factory()->create([
            'category_id' => $customCategory->id,
        ]);
        $customProduct->warrantyPolicy()->create([
            'coverage_scope' => 'TEST product policy kept',
        ]);

        $this->seed(WarrantyPolicySeeder::class);

        foreach (Category::query()->get() as $category) {
            $this->assertDatabaseHas('warranty_policies', [
                'category_id' => $category->id,
            ]);
        }

        $phonePolicy = Category::query()->where('slug', 'iphone')->firstOrFail()->warrantyPolicy;
        $customPhonePolicy = $customCategory->fresh()->warrantyPolicy;
        $laptopCategoryPolicy = Category::query()->where('slug', 'laptop-gaming')->firstOrFail()->warrantyPolicy;
        $audioPolicy = Category::query()->where('slug', 'headphones-speakers')->firstOrFail()->warrantyPolicy;
        $gearPolicy = Category::query()->where('slug', 'mice-keyboards')->firstOrFail()->warrantyPolicy;
        $laptopPolicy = WarrantyPolicy::query()->where('product_id', $product->id)->firstOrFail();
        $activeBranch = Branch::query()->active()->firstOrFail();

        $this->assertNotNull($duplicateLaptopCategory->fresh()->warrantyPolicy);
        $this->assertStringContainsString('TEST category policy kept', $customPhonePolicy->coverage_scope);
        $this->assertStringContainsString('pin và phụ kiện', mb_strtolower($phonePolicy->coverage_scope));
        $this->assertStringContainsString('30 ngày', $audioPolicy->replacement_terms);
        $this->assertStringNotContainsString('Đề xuất', $phonePolicy->coverage_scope);
        $this->assertStringNotContainsString('cần đối chiếu', mb_strtolower($phonePolicy->coverage_scope));
        $this->assertStringNotContainsString('12-24', $laptopCategoryPolicy->coverage_scope);
        $this->assertStringNotContainsString('6-12', $audioPolicy->coverage_scope);
        $this->assertStringNotContainsString('12-24', $gearPolicy->coverage_scope);
        $this->assertStringContainsString('hao mòn tự nhiên', $gearPolicy->exclusions);
        $this->assertNull($laptopPolicy->coverage_scope);
        $this->assertNull($laptopPolicy->replacement_terms);
        $this->assertTrue($laptopPolicy->branches->contains('id', $activeBranch->id));
        $this->assertSame(
            'TEST product policy kept',
            WarrantyPolicy::query()->where('product_id', $customProduct->id)->value('coverage_scope'),
        );

        $this->seed(WarrantyPolicySeeder::class);

        $this->assertSame(
            Category::query()->count() + Product::query()->count(),
            WarrantyPolicy::query()->count(),
        );
    }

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
            'name' => 'Máy tính bảng TEST',
            'sku_master' => 'TAB-ABC-123',
        ]);
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'TAB-VARIANT-007',
        ]);
        Product::factory()->create([
            'name' => 'TEST Tai nghe đã ẩn',
            'is_active' => false,
        ]);

        $this->getJson(route('warranty.products.suggestions', ['q' => 'MAY TINH']))
            ->assertOk()
            ->assertJsonPath('data.0.slug', $product->slug);

        $this->getJson(route('warranty.products.suggestions', ['q' => 'tab - abc 123']))
            ->assertOk()
            ->assertJsonPath('data.0.sku', 'TAB-ABC-123');

        $this->getJson(route('warranty.products.suggestions', ['q' => 'tab variant 007']))
            ->assertOk()
            ->assertJsonPath('data.0.slug', $product->slug)
            ->assertJsonMissing(['name' => 'TEST Tai nghe đã ẩn']);
    }

    public function test_suggestions_return_no_results_for_short_blank_missing_hidden_or_deleted_products(): void
    {
        $hidden = Product::factory()->create([
            'name' => 'Hidden SEARCH-ONLY',
            'is_active' => false,
        ]);
        $deleted = Product::factory()->create([
            'name' => 'Deleted SEARCH-ONLY',
        ]);
        $deleted->delete();

        foreach (['', ' ', 'a', '---'] as $keyword) {
            $this->getJson(route('warranty.products.suggestions', ['q' => $keyword]))
                ->assertOk()
                ->assertExactJson(['data' => []]);
        }

        $this->getJson(route('warranty.products.suggestions', ['q' => 'NO-SUCH-PRODUCT']))
            ->assertOk()
            ->assertExactJson(['data' => []]);

        $this->getJson(route('warranty.products.suggestions', ['q' => 'SEARCH-ONLY']))
            ->assertOk()
            ->assertJsonMissing(['slug' => $hidden->slug])
            ->assertJsonMissing(['slug' => $deleted->slug]);

        $this->get(route('warranty.form', ['product' => $hidden->slug]))->assertNotFound();
        $this->get(route('warranty.form', ['product' => $deleted->slug]))->assertNotFound();
    }

    public function test_missing_product_image_and_zero_warranty_term_render_without_misleading_values(): void
    {
        $product = Product::factory()->create([
            'name' => 'TEST No image and no warranty',
            'warranty_months' => 0,
        ]);

        $this->getJson(route('warranty.products.suggestions', ['q' => 'No image']))
            ->assertOk()
            ->assertJsonPath('data.0.image_url', null)
            ->assertJsonPath('data.0.warranty_months', 0);

        $this->get(route('warranty.form', ['product' => $product->slug]))
            ->assertOk()
            ->assertSee('/images/placeholder.svg')
            ->assertSee('Không bảo hành')
            ->assertSee('Đang cập nhật')
            ->assertDontSee('0 tháng')
            ->assertDontSee('>null<', false);
    }

    public function test_policy_uses_product_override_then_category_content_and_product_warranty_months(): void
    {
        $parentCategory = Category::factory()->create();
        $category = Category::factory()->create(['parent_id' => $parentCategory->id]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'warranty_months' => 24,
        ]);
        $branch = Branch::query()->active()->firstOrFail();
        $parentPolicy = $parentCategory->warrantyPolicy()->create([
            'coverage_scope' => 'TEST phạm vi danh mục gốc',
            'extended_plans' => [[
                'name' => 'TEST Mở rộng',
                'duration_months' => 12,
                'price' => 1250000,
                'description' => 'TEST áp dụng khi mua cùng sản phẩm',
            ]],
        ]);
        $parentPolicy->branches()->attach($branch);
        $category->warrantyPolicy()->create([
            'exclusions' => 'TEST trường hợp từ chối',
            'replacement_terms' => null,
            'process' => 'TEST quy trình danh mục',
            'estimated_processing_time' => null,
            'receiving_branches' => null,
        ]);
        $product->warrantyPolicy()->create([
            'coverage_scope' => 'TEST phạm vi riêng của sản phẩm',
            'extended_plans' => [],
        ]);

        $this->get(route('warranty.form', ['product' => $product->slug]))
            ->assertOk()
            ->assertSee('TEST phạm vi riêng của sản phẩm')
            ->assertSee('TEST trường hợp từ chối')
            ->assertSee('TEST quy trình danh mục')
            ->assertSee('24 tháng')
            ->assertSee('TEST Mở rộng')
            ->assertSee('1.250.000 ₫')
            ->assertSee('Đang cập nhật')
            ->assertSee($branch->name)
            ->assertSee($branch->full_address)
            ->assertSee($branch->phone);

        $inheritingProduct = Product::factory()->create(['category_id' => $category->id]);
        $this->get(route('warranty.form', ['product' => $inheritingProduct->slug]))
            ->assertOk()
            ->assertSee('TEST phạm vi danh mục gốc');

        $blankOverrideProduct = Product::factory()->create(['category_id' => $category->id]);
        $blankOverrideProduct->warrantyPolicy()->create([
            'coverage_scope' => " \n ",
            'exclusions' => ' ',
            'extended_plans' => [],
        ]);
        $this->get(route('warranty.form', ['product' => $blankOverrideProduct->slug]))
            ->assertOk()
            ->assertSee('TEST phạm vi danh mục gốc')
            ->assertSee('TEST trường hợp từ chối')
            ->assertSee('TEST Mở rộng');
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
        $branch = Branch::query()->active()->firstOrFail();
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->actingAs($admin)
            ->put(route('admin.warranty-policies.categories.update', $category), [
                'coverage_scope' => 'TEST phạm vi danh mục',
                'branch_ids' => [$branch->id],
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
        $categoryPolicy = WarrantyPolicy::query()->where('category_id', $category->id)->firstOrFail();
        $this->assertDatabaseHas('branch_warranty_policy', [
            'branch_id' => $branch->id,
            'warranty_policy_id' => $categoryPolicy->id,
        ]);
        $this->actingAs($admin)
            ->get(route('admin.warranty-policies.index', ['category_id' => $category->id]))
            ->assertOk()
            ->assertSee('Lưu chính sách danh mục')
            ->assertSee('TEST phạm vi danh mục')
            ->assertSee('rows="8"', false)
            ->assertSee($branch->name);

        $this->actingAs($admin)
            ->put(route('admin.warranty-policies.products.update', $product), [
                'coverage_scope' => 'TEST phạm vi riêng',
                'branch_ids' => [$branch->id],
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
        $productPolicy = WarrantyPolicy::query()->where('product_id', $product->id)->firstOrFail();
        $this->assertDatabaseHas('branch_warranty_policy', [
            'branch_id' => $branch->id,
            'warranty_policy_id' => $productPolicy->id,
        ]);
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

    public function test_admin_rejects_missing_or_inactive_branches_and_invalid_extended_plans(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $inactiveBranch = Branch::query()->active()->firstOrFail();
        $inactiveBranch->update(['is_active' => false]);
        $product = Product::factory()->create();
        $updateUrl = route('admin.warranty-policies.products.update', $product);

        $this->actingAs($admin)->put($updateUrl, [])
            ->assertSessionHasErrors('branch_ids');

        $this->put($updateUrl, [
            'branch_ids' => [$inactiveBranch->id],
        ])->assertSessionHasErrors('branch_ids.0');

        $activeBranch = Branch::query()->create([
            'code' => 'TEST-ACTIVE',
            'name' => 'TEST Active Branch',
            'phone' => '0912345678',
            'province' => 'TEST Province',
            'ward' => 'TEST Ward',
            'street_address' => 'TEST Street',
        ]);
        $this->put($updateUrl, [
            'branch_ids' => [$activeBranch->id],
            'extended_plans' => [[
                'name' => '',
                'price' => -1,
            ]],
        ])->assertSessionHasErrors([
            'extended_plans.0.name',
            'extended_plans.0.price',
        ]);
    }

    public function test_admin_policy_content_is_escaped_and_preserves_line_breaks(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $branch = Branch::query()->active()->firstOrFail();
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $content = "TEST first line\n<script>alert(1)</script>\n".rtrim(str_repeat("TEST long warranty line.\n", 350));

        $this->actingAs($admin)
            ->put(route('admin.warranty-policies.products.update', $product), [
                'coverage_scope' => $content,
                'branch_ids' => [$branch->id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $response = $this->get(route('warranty.form', ['product' => $product->slug]))
            ->assertOk()
            ->assertSee('TEST first line')
            ->assertSee('whitespace-pre-line', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $response->getContent());
        $this->assertSame(
            $content,
            WarrantyPolicy::query()->where('product_id', $product->id)->value('coverage_scope'),
        );
    }

    public function test_product_policy_updates_do_not_cross_products_and_retries_do_not_duplicate_rows(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $branch = Branch::query()->active()->firstOrFail();
        $productA = Product::factory()->create();
        $productB = Product::factory()->create();
        $payloadA = [
            'coverage_scope' => 'TEST only product A',
            'branch_ids' => [$branch->id],
        ];

        $this->actingAs($admin)
            ->put(route('admin.warranty-policies.products.update', $productA), $payloadA)
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->put(route('admin.warranty-policies.products.update', $productA), $payloadA)
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->put(route('admin.warranty-policies.products.update', $productB), [
            'coverage_scope' => 'TEST only product B',
            'branch_ids' => [$branch->id],
        ])->assertRedirect();

        $this->assertSame(
            'TEST only product A',
            WarrantyPolicy::query()->where('product_id', $productA->id)->value('coverage_scope'),
        );
        $this->assertSame(
            'TEST only product B',
            WarrantyPolicy::query()->where('product_id', $productB->id)->value('coverage_scope'),
        );
        $this->assertSame(1, WarrantyPolicy::query()->where('product_id', $productA->id)->count());
    }

    public function test_inactive_assigned_branch_is_not_shown_to_customers(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $branch = Branch::query()->active()->firstOrFail();
        $policy = $category->warrantyPolicy()->create([
            'coverage_scope' => 'TEST branch visibility',
        ]);
        $policy->branches()->attach($branch);
        $branch->update(['is_active' => false]);

        $this->get(route('warranty.form', ['product' => $product->slug]))
            ->assertOk()
            ->assertSee('TEST branch visibility')
            ->assertDontSee($branch->name)
            ->assertSee('Chưa cập nhật chi nhánh tiếp nhận.');
    }

    public function test_warranty_policy_admin_routes_require_login_and_manage_products_permission(): void
    {
        $product = Product::factory()->create();
        $adminIndex = route('admin.warranty-policies.index');
        $updateUrl = route('admin.warranty-policies.products.update', $product);

        $this->get($adminIndex)->assertRedirect(route('login'));

        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->get($adminIndex)->assertRedirect('/');
        $this->put($updateUrl, [])->assertRedirect('/');

        $staffWithoutPermission = User::factory()->create(['role' => 'staff', 'role_id' => null]);
        $this->actingAs($staffWithoutPermission)->get($adminIndex)->assertForbidden();
        $this->put($updateUrl, [])->assertForbidden();
    }

    public function test_data_migration_replaces_seed_copy_without_overwriting_custom_policy_values(): void
    {
        $category = Category::factory()->create(['slug' => 'laptop-migration-test']);
        $product = Product::factory()->create(['category_id' => $category->id]);
        $categoryPolicy = $category->warrantyPolicy()->create([
            'coverage_scope' => 'Thời hạn bảo hành máy đề xuất 12-24 tháng; cần đối chiếu nhà phân phối.',
            'replacement_terms' => 'Đề xuất đổi mới trong 15-30 ngày.',
            'exclusions' => 'TEST shared exclusions',
            'process' => 'TEST shared process',
            'extended_plans' => [[
                'name' => 'TEST shared plan',
                'price' => 100,
            ]],
        ]);
        $productPolicy = $product->warrantyPolicy()->create([
            'coverage_scope' => 'Sản phẩm: TEST. Dữ liệu hiện ghi nhận thời hạn bảo hành 12 tháng.',
            'exclusions' => $categoryPolicy->exclusions,
            'replacement_terms' => $categoryPolicy->replacement_terms,
            'process' => $categoryPolicy->process,
            'extended_plans' => $categoryPolicy->extended_plans,
        ]);
        $customProduct = Product::factory()->create(['category_id' => $category->id]);
        $customProductPolicy = $customProduct->warrantyPolicy()->create([
            'coverage_scope' => 'TEST custom product override',
            'exclusions' => $categoryPolicy->exclusions,
        ]);
        $customCategory = Category::factory()->create(['slug' => 'custom-policy-migration-test']);
        $customCategoryPolicy = $customCategory->warrantyPolicy()->create([
            'coverage_scope' => 'TEST custom category copy',
            'replacement_terms' => 'TEST custom replacement',
        ]);
        $incorrectMacBook = Product::factory()->create([
            'name' => 'MacBook Air 13 inch M3 (2024)',
            'sku_master' => 'MBA-M4-13',
        ]);

        $migration = require database_path('migrations/2026_12_11_154013_normalize_warranty_policy_defaults_and_product_skus.php');
        $migration->up();

        $this->assertSame(
            'Laptop được bảo hành chính hãng theo thời hạn hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial. Pin, bộ sạc và phụ kiện áp dụng thời hạn, điều kiện riêng do nhà sản xuất công bố.',
            $categoryPolicy->fresh()->coverage_scope,
        );
        $this->assertStringContainsString('30 ngày', $categoryPolicy->fresh()->replacement_terms);
        $this->assertNull($productPolicy->fresh()->coverage_scope);
        $this->assertNull($productPolicy->fresh()->exclusions);
        $this->assertNull($productPolicy->fresh()->extended_plans);
        $this->assertSame('TEST custom product override', $customProductPolicy->fresh()->coverage_scope);
        $this->assertNull($customProductPolicy->fresh()->exclusions);
        $this->assertSame('TEST custom category copy', $customCategoryPolicy->fresh()->coverage_scope);
        $this->assertSame('TEST custom replacement', $customCategoryPolicy->fresh()->replacement_terms);
        $this->assertSame('MacBook Air 13 inch M4 2025', $incorrectMacBook->fresh()->name);

        $categoryPolicy->update([
            'coverage_scope' => 'Thời hạn bảo hành máy thường 12-24 tháng tùy model.',
        ]);
        $legacyCopyMigration = require database_path('migrations/2026_12_11_154937_normalize_legacy_warranty_duration_copy.php');
        $legacyCopyMigration->up();

        $this->assertStringNotContainsString('12-24', $categoryPolicy->fresh()->coverage_scope);
    }
}
