<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\Specification;
use App\Models\SpecificationGroup;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCatalogCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $adminRole = Role::where('name', 'admin')->first();

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin_catalog_test@smarttech.vn',
            'phone' => '0909000002',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'role_id' => $adminRole?->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_admin_can_crud_categories_with_parent_child_hierarchy(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.categories.index'))
            ->assertOk();

        // Create parent category
        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Laptop Test',
                'sort_order' => 1,
                'is_visible' => '1',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $parent = Category::where('slug', 'laptop-test')->firstOrFail();

        // Create child category
        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Laptop Gaming Test',
                'parent_id' => $parent->id,
                'sort_order' => 2,
                'is_visible' => '1',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $child = Category::where('slug', 'laptop-gaming-test')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);

        // Cannot delete parent while child exists
        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $parent))
            ->assertSessionHas('error');

        // Update child
        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $child), [
                'name' => 'Laptop Gaming Pro',
                'slug' => 'laptop-gaming-pro',
                'parent_id' => $parent->id,
                'sort_order' => 3,
                'is_visible' => '1',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $child->id,
            'name' => 'Laptop Gaming Pro',
            'slug' => 'laptop-gaming-pro',
        ]);

        // Delete child then parent
        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $child))
            ->assertRedirect(route('admin.categories.index'));

        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $parent))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $parent->id]);
    }

    public function test_admin_can_crud_brands_including_logo_upload(): void
    {
        Storage::fake('public');

        $logo = UploadedFile::fake()->image('brand-logo.png', 200, 200);

        $this->actingAs($this->admin)
            ->post(route('admin.brands.store'), [
                'name' => 'Brand Upload Test',
                'logo_file' => $logo,
                'is_visible' => '1',
            ])
            ->assertRedirect(route('admin.brands.index'));

        $brand = Brand::where('slug', 'brand-upload-test')->firstOrFail();
        $this->assertStringStartsWith('/storage/brands/', (string) $brand->getRawOriginal('logo_url'));

        // Update brand
        $this->actingAs($this->admin)
            ->put(route('admin.brands.update', $brand), [
                'name' => 'Brand Updated',
                'slug' => 'brand-updated',
                'logo_url' => $brand->getRawOriginal('logo_url'),
                'is_visible' => '1',
            ])
            ->assertRedirect(route('admin.brands.index'));

        $this->assertDatabaseHas('brands', ['id' => $brand->id, 'name' => 'Brand Updated']);

        // Delete brand
        $this->actingAs($this->admin)
            ->delete(route('admin.brands.destroy', $brand))
            ->assertRedirect(route('admin.brands.index'));

        $this->assertDatabaseMissing('brands', ['id' => $brand->id]);
    }

    public function test_admin_can_create_update_delete_product_and_inherit_parent_category_specs(): void
    {
        $parentCategory = Category::create([
            'name' => 'Laptop Cha',
            'slug' => 'laptop-cha',
            'is_visible' => true,
            'sort_order' => 1,
        ]);
        $childCategory = Category::create([
            'parent_id' => $parentCategory->id,
            'name' => 'Laptop Con',
            'slug' => 'laptop-con',
            'is_visible' => true,
            'sort_order' => 1,
        ]);
        $brand = Brand::create([
            'name' => 'Asus Test',
            'slug' => 'asus-test',
            'is_visible' => true,
        ]);
        $specGroup = SpecificationGroup::create([
            'category_id' => $parentCategory->id,
            'name' => 'CPU & RAM',
            'sort_order' => 1,
        ]);
        $spec = Specification::create([
            'group_id' => $specGroup->id,
            'name' => 'Vi xử lý',
            'unit' => null,
            'compare_rule' => 'none',
            'sort_order' => 1,
        ]);

        // Store product under child category with parent category specification
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), [
                'name' => 'ROG Zephyrus Test',
                'sku_master' => 'ROG-TEST-001',
                'category_id' => $childCategory->id,
                'brand_id' => $brand->id,
                'base_price' => 35000000,
                'sale_price' => 32000000,
                'warranty_months' => 24,
                'total_sold' => 0,
                'is_active' => '1',
                'variants' => [
                    [
                        'sku' => 'ROG-TEST-001-BLK-16-512',
                        'color_name' => 'Đen',
                        'color_hex' => '#111111',
                        'ram' => '16GB',
                        'storage' => '512GB',
                        'price' => 35000000,
                        'sale_price' => 32000000,
                        'stock_quantity' => 10,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                ],
                'specifications' => [
                    $spec->id => 'Intel Core Ultra 9',
                ],
            ])
            ->assertRedirect();

        $product = Product::where('sku_master', 'ROG-TEST-001')->firstOrFail();
        $variant = $product->variants()->firstOrFail();

        $this->assertDatabaseHas('product_specifications', [
            'product_id' => $product->id,
            'specification_id' => $spec->id,
            'value_text' => 'Intel Core Ultra 9',
        ]);

        // Update product & variant
        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), [
                'name' => 'ROG Zephyrus Updated',
                'slug' => $product->slug,
                'sku_master' => 'ROG-TEST-001',
                'category_id' => $childCategory->id,
                'brand_id' => $brand->id,
                'base_price' => 36000000,
                'sale_price' => 33000000,
                'warranty_months' => 24,
                'total_sold' => 1,
                'is_active' => '1',
                'variants' => [
                    [
                        'id' => $variant->id,
                        'sku' => 'ROG-TEST-001-BLK-16-512',
                        'color_name' => 'Đen',
                        'color_hex' => '#111111',
                        'ram' => '16GB',
                        'storage' => '512GB',
                        'price' => 36000000,
                        'sale_price' => 33000000,
                        'stock_quantity' => 8,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                ],
                'specifications' => [
                    $spec->id => 'Intel Core Ultra 9 285H',
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'ROG Zephyrus Updated']);
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_quantity' => 8]);

        // Delete product
        $this->actingAs($this->admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_new_products_require_existing_category_and_brand(): void
    {
        $createFormResponse = $this->actingAs($this->admin)
            ->get(route('admin.products.create'));

        $createFormResponse
            ->assertOk()
            ->assertSee('name="category_id" id="category-select" required', false)
            ->assertSee('Chọn thương hiệu');
        $this->assertMatchesRegularExpression(
            '/<select name="brand_id"\s+required\b/',
            (string) $createFormResponse->getContent(),
        );

        $productData = [
            'name' => 'Product without taxonomy',
            'sku_master' => 'PRODUCT-TAXONOMY-001',
            'base_price' => 100000,
            'warranty_months' => 12,
            'total_sold' => 0,
            'variants' => [
                [
                    'sku' => 'PRODUCT-TAXONOMY-001-V1',
                    'price' => 100000,
                    'stock_quantity' => 0,
                    'low_stock_threshold' => 2,
                ],
            ],
        ];

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $productData)
            ->assertSessionHasErrors(['category_id', 'brand_id']);

        $productData['category_id'] = PHP_INT_MAX;
        $productData['brand_id'] = PHP_INT_MAX;

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $productData)
            ->assertSessionHasErrors(['category_id', 'brand_id']);

        $category = Category::create([
            'name' => 'Legacy product category',
            'slug' => 'legacy-product-category',
            'is_visible' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => null,
            'name' => 'Legacy brandless product',
            'slug' => 'legacy-brandless-product',
            'sku_master' => 'LEGACY-BRANDLESS-001',
            'base_price' => 100000,
            'warranty_months' => 12,
            'total_sold' => 0,
            'is_active' => true,
        ]);

        $editFormResponse = $this->actingAs($this->admin)
            ->get(route('admin.products.edit', $product));

        $editFormResponse
            ->assertOk()
            ->assertSee('Không có thương hiệu');
        $this->assertDoesNotMatchRegularExpression(
            '/<select name="brand_id"\s+required\b/',
            (string) $editFormResponse->getContent(),
        );

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'slug' => $product->slug,
                'sku_master' => $product->sku_master,
                'category_id' => $category->id,
                'brand_id' => '',
                'base_price' => 100000,
                'warranty_months' => 12,
                'total_sold' => 0,
                'variants' => [
                    [
                        'sku' => 'LEGACY-BRANDLESS-001-V1',
                        'price' => 100000,
                        'stock_quantity' => 0,
                        'low_stock_threshold' => 2,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'brand_id' => null]);
    }

    public function test_edit_form_strips_html_from_description_and_locks_sku_when_variant_has_orders(): void
    {
        $category = Category::create([
            'name' => 'Phụ kiện',
            'slug' => 'phu-kien-test',
            'is_visible' => true,
            'sort_order' => 1,
        ]);
        $brand = Brand::create([
            'name' => 'Lenovo Test',
            'slug' => 'lenovo-test',
            'is_visible' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Bàn phím Lenovo',
            'slug' => 'ban-phim-lenovo',
            'sku_master' => 'LEN-KB-01',
            'base_price' => 2690000,
            'sale_price' => 2390000,
            'warranty_months' => 12,
            'description' => '<p><strong>Bàn phím không dây</strong> chính hãng.</p>',
            'total_sold' => 1,
            'is_active' => true,
        ]);
        $variant = $product->variants()->create([
            'sku' => 'LEN-KB-01-V1',
            'color_name' => 'Đen Nhung',
            'color_hex' => '#111214',
            'price' => 2690000,
            'sale_price' => 2390000,
            'stock_quantity' => 12,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $orderId = DB::table('orders')->insertGetId([
            'order_code' => 'ORD-TEST-001',
            'user_id' => $this->admin->id,
            'receiver_name' => 'Khách Test',
            'receiver_phone' => '0901234567',
            'shipping_address' => '123 Đường A',
            'subtotal' => 2390000,
            'total_amount' => 2390000,
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('order_items')->insert([
            'order_id' => $orderId,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_info' => 'Đen Nhung',
            'quantity' => 1,
            'unit_price' => 2390000,
            'total_price' => 2390000,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Bàn phím không dây chính hãng.')
            ->assertDontSee('&lt;p&gt;&lt;strong&gt;', false)
            ->assertSee('Đã có đơn hàng · Khóa SKU');

        // Attempt to change SKU while updating stock: SKU must remain unchanged, stock updates
        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'slug' => $product->slug,
                'sku_master' => $product->sku_master,
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'base_price' => 2690000,
                'sale_price' => 2390000,
                'warranty_months' => 12,
                'total_sold' => 1,
                'is_active' => '1',
                'variants' => [
                    [
                        'id' => $variant->id,
                        'sku' => 'HACKED-NEW-SKU',
                        'color_name' => 'Đen Nhung',
                        'color_hex' => '#111214',
                        'price' => 2690000,
                        'sale_price' => 2390000,
                        'stock_quantity' => 20,
                        'low_stock_threshold' => 5,
                        'is_active' => '1',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'sku' => 'LEN-KB-01-V1',
            'stock_quantity' => 20,
        ]);
    }

    public function test_product_validation_requires_color_name_with_hex_and_blocks_duplicate_variant_combos(): void
    {
        $category = Category::create([
            'name' => 'Laptop Validation',
            'slug' => 'laptop-validation',
            'is_visible' => true,
            'sort_order' => 1,
        ]);
        $brand = Brand::create([
            'name' => 'Dell Validation',
            'slug' => 'dell-validation',
            'is_visible' => true,
        ]);

        // 1. Missing color_name when color_hex is provided
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), [
                'name' => 'Dell XPS Test',
                'sku_master' => 'DELL-XPS-01',
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'base_price' => 30000000,
                'warranty_months' => 12,
                'total_sold' => 0,
                'variants' => [
                    [
                        'sku' => 'DELL-XPS-01-V1',
                        'color_name' => '',
                        'color_hex' => '#111827',
                        'price' => 30000000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                    ],
                ],
            ])
            ->assertSessionHasErrors('variants.0.color_name');

        // 2. Duplicate (color_name, ram, storage) combination
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), [
                'name' => 'Dell XPS Test',
                'sku_master' => 'DELL-XPS-02',
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'base_price' => 30000000,
                'warranty_months' => 12,
                'total_sold' => 0,
                'variants' => [
                    [
                        'sku' => 'DELL-XPS-02-V1',
                        'color_name' => 'Bạc',
                        'color_hex' => '#CBD5E1',
                        'ram' => '16GB',
                        'storage' => '512GB',
                        'price' => 30000000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                    ],
                    [
                        'sku' => 'DELL-XPS-02-V2',
                        'color_name' => 'bạc',
                        'color_hex' => '#CBD5E1',
                        'ram' => '16GB',
                        'storage' => '512GB',
                        'price' => 30000000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                    ],
                ],
            ])
            ->assertSessionHasErrors('variants.1.color_name');

        // 3. Updating existing product with a color outside its original colors must fail
        $existingProduct = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Headset Original Colors',
            'slug' => 'headset-original-colors',
            'sku_master' => 'HS-ORIG-01',
            'base_price' => 5000000,
            'warranty_months' => 12,
            'total_sold' => 0,
            'is_active' => true,
        ]);
        $origVariant = $existingProduct->variants()->create([
            'sku' => 'HS-ORIG-01-WHT',
            'color_name' => 'Trắng Ngọc',
            'color_hex' => '#F8FAFC',
            'price' => 5000000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $existingProduct), [
                'name' => $existingProduct->name,
                'slug' => $existingProduct->slug,
                'sku_master' => $existingProduct->sku_master,
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'base_price' => 5000000,
                'warranty_months' => 12,
                'total_sold' => 0,
                'is_active' => '1',
                'variants' => [
                    [
                        'id' => $origVariant->id,
                        'sku' => $origVariant->sku,
                        'color_name' => 'Tím Mộng Mơ',
                        'color_hex' => '#7C3AED',
                        'price' => 5000000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                ],
            ])
            ->assertSessionHasErrors('variants.0.color_name');
    }
}
