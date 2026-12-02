<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSpecification;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\Specification;
use App\Models\SpecificationGroup;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminQuickLookupTest extends TestCase
{
    use RefreshDatabase;

    protected User $salesStaff;

    protected User $adminUser;

    protected User $customerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $salesRole = Role::where('name', 'sales_staff')->firstOrFail();

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $this->salesStaff = User::factory()->create([
            'role' => 'staff',
            'role_id' => $salesRole->id,
            'is_active' => true,
        ]);

        $this->customerUser = User::factory()->create([
            'role' => 'customer',
            'role_id' => null,
            'is_active' => true,
        ]);
    }

    public function test_guest_and_customer_cannot_access_cskh_quick_lookup(): void
    {
        $product = Product::factory()->create();

        $this->get(route('admin.quick-lookup.index'))->assertRedirect(route('login'));
        $this->getJson(route('admin.quick-lookup.search'))->assertUnauthorized();

        $this->actingAs($this->customerUser)
            ->get(route('admin.quick-lookup.index'))
            ->assertRedirect(route('home'));

        $this->actingAs($this->customerUser)
            ->getJson(route('admin.quick-lookup.show', $product))
            ->assertForbidden();
    }

    public function test_sales_cskh_staff_can_view_quick_lookup_and_specs(): void
    {
        $category = Category::factory()->create(['name' => 'Laptop', 'slug' => 'laptop']);
        $brand = Brand::factory()->create(['name' => 'Apple', 'slug' => 'apple']);
        $group = SpecificationGroup::create([
            'category_id' => $category->id,
            'name' => 'Hiệu năng',
            'sort_order' => 1,
        ]);
        $cpuSpec = Specification::create([
            'group_id' => $group->id,
            'name' => 'Vi xử lý',
            'unit' => null,
            'compare_rule' => 'none',
            'sort_order' => 1,
        ]);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'MacBook Pro 14 M4',
            'slug' => 'macbook-pro-14-m4',
            'sku_master' => 'MBP-14-M4',
            'base_price' => 45000000,
            'sale_price' => 42900000,
            'warranty_months' => 12,
            'weight_grams' => 1550,
            'battery_wh' => 72.4,
            'screen_size' => 14.2,
            'ai_summary' => [
                'pros' => ['Màn hình Mini-LED cực sáng'],
                'cons' => ['Giá cao'],
                'target_users' => 'Lập trình viên, thiết kế',
            ],
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'MBP14-M4-SLV',
            'color_name' => 'Bạc',
            'color_hex' => '#E2E8F0',
            'ram' => '16GB',
            'storage' => '512GB',
            'price' => 45000000,
            'sale_price' => 42900000,
            'stock_quantity' => 9,
            'low_stock_threshold' => 3,
            'is_active' => true,
        ]);

        ProductSpecification::create([
            'product_id' => $product->id,
            'specification_id' => $cpuSpec->id,
            'value_text' => 'Apple M4',
        ]);

        $response = $this->actingAs($this->salesStaff)
            ->get(route('admin.quick-lookup.index'));

        $response->assertOk();
        $response->assertSee('Tra cứu nhanh sản phẩm');
        $response->assertSee('MacBook Pro 14 M4');
        $response->assertSee('MBP14-M4-SLV');
        $response->assertSee('Apple M4');
        $response->assertSee('42.900.000₫');
        $response->assertDontSee(route('admin.products.edit', $product), false);
    }

    public function test_search_and_detail_endpoints_filter_by_sku_and_stock_and_role(): void
    {
        $inStockProduct = Product::factory()->create([
            'name' => 'iPhone 16 Pro Max',
            'sku_master' => 'IP16-PM',
        ]);
        ProductVariant::factory()->create([
            'product_id' => $inStockProduct->id,
            'sku' => 'IP16PM-DESERT',
            'color_name' => 'Titan Sa Mạc',
            'stock_quantity' => 15,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $outOfStockProduct = Product::factory()->create([
            'name' => 'Tai nghe Sony WH-1000XM5',
            'sku_master' => 'SONY-XM5',
        ]);
        ProductVariant::factory()->create([
            'product_id' => $outOfStockProduct->id,
            'sku' => 'SONY-XM5-BLK',
            'color_name' => 'Đen',
            'stock_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $skuSearch = $this->actingAs($this->salesStaff)
            ->getJson(route('admin.quick-lookup.search', ['q' => 'IP16PM-DESERT']));
        $skuSearch->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('products.0.id', $inStockProduct->id);

        $outOfStockFilter = $this->actingAs($this->salesStaff)
            ->getJson(route('admin.quick-lookup.search', ['stock' => 'out_of_stock']));
        $outOfStockFilter->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('products.0.id', $outOfStockProduct->id);

        $staffDetail = $this->actingAs($this->salesStaff)
            ->getJson(route('admin.quick-lookup.show', $inStockProduct));
        $staffDetail->assertOk()
            ->assertJsonPath('product.sku_master', 'IP16-PM')
            ->assertJsonPath('product.admin_edit_url', null);

        $adminDetail = $this->actingAs($this->adminUser)
            ->getJson(route('admin.quick-lookup.show', $inStockProduct));
        $adminDetail->assertOk()
            ->assertJsonPath('product.admin_edit_url', route('admin.products.edit', $inStockProduct));
    }
}
