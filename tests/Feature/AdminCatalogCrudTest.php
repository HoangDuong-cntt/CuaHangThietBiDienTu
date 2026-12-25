<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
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

        // 3. Updating existing product can add/change colors on unlocked variants,
        //    but cannot alter color/ram/storage on locked variants (with orders)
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

        // Unlocked variant can change color and add a brand-new color variant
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
                    [
                        'sku' => 'HS-ORIG-01-BLU',
                        'color_name' => 'Xanh Đại Dương',
                        'color_hex' => '#2563EB',
                        'price' => 5000000,
                        'stock_quantity' => 3,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $existingProduct));

        $this->assertDatabaseHas('product_variants', [
            'id' => $origVariant->id,
            'color_name' => 'Tím Mộng Mơ',
        ]);
        $this->assertDatabaseHas('product_variants', [
            'sku' => 'HS-ORIG-01-BLU',
            'color_name' => 'Xanh Đại Dương',
        ]);

        // Lock $origVariant via an order, then attempt to change its color -> must fail
        $orderId = DB::table('orders')->insertGetId([
            'order_code' => 'ORD-LOCK-COLOR-01',
            'user_id' => $this->admin->id,
            'receiver_name' => 'Khách Test',
            'receiver_phone' => '0901234567',
            'shipping_address' => '123 Đường B',
            'subtotal' => 5000000,
            'total_amount' => 5000000,
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('order_items')->insert([
            'order_id' => $orderId,
            'product_variant_id' => $origVariant->id,
            'product_name' => $existingProduct->name,
            'variant_info' => 'Tím Mộng Mơ',
            'quantity' => 1,
            'unit_price' => 5000000,
            'total_price' => 5000000,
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
                        'color_name' => 'Đỏ Đô',
                        'color_hex' => '#DC2626',
                        'price' => 5000000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                ],
            ])
            ->assertSessionHasErrors('variants.0.color_name');
    }

    public function test_admin_can_instantly_delete_saved_product_image_and_enforce_ownership(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/custom-front.jpg', 'fake-image-bytes');

        $category = Category::create([
            'name' => 'Điện Thoại Test',
            'slug' => 'dien-thoai-test',
            'is_visible' => true,
            'sort_order' => 1,
        ]);
        $brand = Brand::create([
            'name' => 'Apple Test',
            'slug' => 'apple-test',
            'is_visible' => true,
        ]);

        $productA = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'iPhone 18 Pro Max Test',
            'slug' => 'iphone-18-pro-max-test',
            'sku_master' => 'IP18PM-TEST',
            'base_price' => 41990000,
            'warranty_months' => 12,
            'total_sold' => 0,
            'is_active' => true,
        ]);
        $variantA = $productA->variants()->create([
            'sku' => 'IP18PM-TEST-DEFAULT',
            'color_name' => 'Titan Đỏ Rượu',
            'price' => 41990000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);

        $defaultImage = ProductImage::create([
            'product_id' => $productA->id,
            'variant_id' => $variantA->id,
            'image_url' => '/images/catalog/phone-flagship.jpg',
            'angle_type' => 'main',
            'sort_order' => 0,
        ]);

        $uploadedImage = ProductImage::create([
            'product_id' => $productA->id,
            'variant_id' => $variantA->id,
            'image_url' => '/storage/products/custom-front.jpg',
            'angle_type' => 'main',
            'sort_order' => 1,
        ]);

        $productB = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Other Phone',
            'slug' => 'other-phone',
            'sku_master' => 'OTHER-PHONE-01',
            'base_price' => 20000000,
            'warranty_months' => 12,
            'total_sold' => 0,
            'is_active' => true,
        ]);
        $otherImage = ProductImage::create([
            'product_id' => $productB->id,
            'variant_id' => null,
            'image_url' => '/images/catalog/phone-flagship.jpg',
            'angle_type' => 'main',
            'sort_order' => 0,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.edit', $productA))
            ->assertOk()
            ->assertSee('Ảnh mặc định')
            ->assertSee(route('admin.products.images.destroy', [$productA, $defaultImage]), false);

        $this->actingAs($this->admin)
            ->deleteJson(route('admin.products.images.destroy', [$productA, $defaultImage]))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('product_images', ['id' => $defaultImage->id]);

        $this->actingAs($this->admin)
            ->deleteJson(route('admin.products.images.destroy', [$productA, $uploadedImage]))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('product_images', ['id' => $uploadedImage->id]);
        Storage::disk('public')->assertMissing('products/custom-front.jpg');

        // Cross-product image deletion must be rejected with 404
        $this->actingAs($this->admin)
            ->deleteJson(route('admin.products.images.destroy', [$productA, $otherImage]))
            ->assertNotFound();

        $this->assertDatabaseHas('product_images', ['id' => $otherImage->id]);
    }

    public function test_product_update_validates_battery_wh_and_screen_size_bounds_without_sql_overflow(): void
    {
        $category = Category::create([
            'name' => 'Điện Thoại Bounds',
            'slug' => 'dien-thoai-bounds',
            'is_visible' => true,
            'sort_order' => 1,
        ]);
        $brand = Brand::create([
            'name' => 'Apple Bounds',
            'slug' => 'apple-bounds',
            'is_visible' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'iPhone 18 Pro Max Bounds',
            'slug' => 'iphone-18-pro-max-bounds',
            'sku_master' => 'IP18PM-BNDS',
            'base_price' => 41990000,
            'warranty_months' => 12,
            'total_sold' => 0,
            'is_active' => true,
        ]);
        $variant = $product->variants()->create([
            'sku' => 'IP18PM-BNDS-DEFAULT',
            'price' => 41990000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'slug' => $product->slug,
                'sku_master' => $product->sku_master,
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'base_price' => 41990000,
                'warranty_months' => 12,
                'total_sold' => 0,
                'battery_wh' => 21063,
                'screen_size' => 150,
                'is_active' => '1',
                'variants' => [
                    [
                        'id' => $variant->id,
                        'sku' => $variant->sku,
                        'price' => 41990000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                ],
            ])
            ->assertSessionHasErrors(['battery_wh', 'screen_size']);

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'slug' => $product->slug,
                'sku_master' => $product->sku_master,
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'base_price' => 41990000,
                'warranty_months' => 12,
                'total_sold' => 0,
                'battery_wh' => 21.06,
                'screen_size' => 6.9,
                'is_active' => '1',
                'variants' => [
                    [
                        'id' => $variant->id,
                        'sku' => $variant->sku,
                        'price' => 41990000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'battery_wh' => 21.06,
            'screen_size' => 6.9,
        ]);
    }

    public function test_uploading_image_to_one_storage_variant_auto_syncs_to_same_color_variants_and_deduplicates_storage(): void
    {
        Storage::fake('public');

        $category = Category::create([
            'name' => 'Điện Thoại AutoSync',
            'slug' => 'dien-thoai-autosync',
            'is_visible' => true,
            'sort_order' => 1,
        ]);
        $brand = Brand::create([
            'name' => 'Apple AutoSync',
            'slug' => 'apple-autosync',
            'is_visible' => true,
        ]);

        $redPhoto = UploadedFile::fake()->image('iphone-red-front.jpg', 600, 600);

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), [
                'name' => 'iPhone 18 Pro Max Multi Storage',
                'sku_master' => 'IP18PM-MS',
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'base_price' => 41990000,
                'warranty_months' => 12,
                'total_sold' => 0,
                'is_active' => '1',
                'auto_sync_color_images' => '1',
                'variants' => [
                    [
                        'sku' => 'IP18PM-RED-256',
                        'color_name' => 'Đỏ',
                        'color_hex' => '#DC2626',
                        'storage' => '256GB',
                        'price' => 41990000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                        'images' => [
                            'main' => [$redPhoto],
                        ],
                    ],
                    [
                        'sku' => 'IP18PM-RED-512',
                        'color_name' => 'Đỏ',
                        'color_hex' => '#DC2626',
                        'storage' => '512GB',
                        'price' => 47990000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                    [
                        'sku' => 'IP18PM-RED-1TB',
                        'color_name' => 'đỏ',
                        'color_hex' => '#DC2626',
                        'storage' => '1TB',
                        'price' => 53990000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                    [
                        'sku' => 'IP18PM-RED-2TB',
                        'color_name' => '  Đỏ  ',
                        'color_hex' => '#DC2626',
                        'storage' => '2TB',
                        'price' => 59990000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                    [
                        'sku' => 'IP18PM-BLK-256',
                        'color_name' => 'Đen',
                        'color_hex' => '#111827',
                        'storage' => '256GB',
                        'price' => 41990000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                ],
            ])
            ->assertRedirect();

        $product = Product::where('sku_master', 'IP18PM-MS')->firstOrFail();
        $variantsBySku = $product->variants()->get()->keyBy('sku');

        $storedFiles = Storage::disk('public')->allFiles('products');
        $this->assertCount(1, $storedFiles);
        $expectedRawUrl = '/storage/'.$storedFiles[0];

        foreach (['IP18PM-RED-256', 'IP18PM-RED-512', 'IP18PM-RED-1TB', 'IP18PM-RED-2TB'] as $sku) {
            $variant = $variantsBySku->get($sku);
            $this->assertNotNull($variant);
            $this->assertDatabaseHas('product_images', [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'angle_type' => 'main',
                'image_url' => $expectedRawUrl,
            ]);
        }

        // Different color (Đen) must not receive Red's photo
        $blackVariant = $variantsBySku->get('IP18PM-BLK-256');
        $this->assertDatabaseMissing('product_images', [
            'product_id' => $product->id,
            'variant_id' => $blackVariant->id,
        ]);

        // Deleting with sync_same_color=1 deletes across all 4 Red variants and removes the physical file
        $red256Image = ProductImage::query()
            ->where('product_id', $product->id)
            ->where('variant_id', $variantsBySku->get('IP18PM-RED-256')->id)
            ->firstOrFail();

        $response = $this->actingAs($this->admin)
            ->deleteJson(route('admin.products.images.destroy', [$product, $red256Image]).'?sync_same_color=1')
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertCount(4, $response->json('deleted_ids'));
        $this->assertSame(0, ProductImage::where('product_id', $product->id)->count());
        Storage::disk('public')->assertMissing($storedFiles[0]);
    }

    public function test_disabling_auto_sync_keeps_uploaded_image_only_on_selected_variant(): void
    {
        Storage::fake('public');

        $category = Category::create([
            'name' => 'Điện Thoại NoSync',
            'slug' => 'dien-thoai-nosync',
            'is_visible' => true,
            'sort_order' => 1,
        ]);
        $brand = Brand::create([
            'name' => 'Apple NoSync',
            'slug' => 'apple-nosync',
            'is_visible' => true,
        ]);

        $redPhoto = UploadedFile::fake()->image('iphone-red-only-256.jpg', 600, 600);

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), [
                'name' => 'iPhone No AutoSync',
                'sku_master' => 'IP18PM-NOSYNC',
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'base_price' => 41990000,
                'warranty_months' => 12,
                'total_sold' => 0,
                'is_active' => '1',
                'auto_sync_color_images' => '0',
                'variants' => [
                    [
                        'sku' => 'IP18PM-NS-RED-256',
                        'color_name' => 'Đỏ',
                        'color_hex' => '#DC2626',
                        'storage' => '256GB',
                        'price' => 41990000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                        'images' => [
                            'main' => [$redPhoto],
                        ],
                    ],
                    [
                        'sku' => 'IP18PM-NS-RED-512',
                        'color_name' => 'Đỏ',
                        'color_hex' => '#DC2626',
                        'storage' => '512GB',
                        'price' => 47990000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                ],
            ])
            ->assertRedirect();

        $product = Product::where('sku_master', 'IP18PM-NOSYNC')->firstOrFail();
        $variantsBySku = $product->variants()->get()->keyBy('sku');

        $this->assertSame(1, $variantsBySku->get('IP18PM-NS-RED-256')->images()->count());
        $this->assertSame(0, $variantsBySku->get('IP18PM-NS-RED-512')->images()->count());
    }

    public function test_deleting_product_or_variant_cleans_storage_files_and_blocks_used_device_units(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/variant-a-only.jpg', 'bytes-a');
        Storage::disk('public')->put('products/variant-b-only.jpg', 'bytes-b');

        $category = Category::create([
            'name' => 'Cleanup Category',
            'slug' => 'cleanup-category',
            'is_visible' => true,
            'sort_order' => 1,
        ]);
        $brand = Brand::create([
            'name' => 'Cleanup Brand',
            'slug' => 'cleanup-brand',
            'is_visible' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Cleanup Test Phone',
            'slug' => 'cleanup-test-phone',
            'sku_master' => 'CLEANUP-01',
            'base_price' => 10000000,
            'warranty_months' => 12,
            'total_sold' => 0,
            'is_active' => true,
        ]);

        $variantA = $product->variants()->create([
            'sku' => 'CLEANUP-01-A',
            'color_name' => 'Đen',
            'color_hex' => '#111827',
            'storage' => '128GB',
            'price' => 10000000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);
        $variantB = $product->variants()->create([
            'sku' => 'CLEANUP-01-B',
            'color_name' => 'Trắng',
            'color_hex' => '#F8FAFC',
            'storage' => '256GB',
            'price' => 12000000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);

        ProductImage::create([
            'product_id' => $product->id,
            'variant_id' => $variantA->id,
            'image_url' => '/storage/products/variant-a-only.jpg',
            'angle_type' => 'main',
            'sort_order' => 1,
        ]);
        ProductImage::create([
            'product_id' => $product->id,
            'variant_id' => $variantB->id,
            'image_url' => '/storage/products/variant-b-only.jpg',
            'angle_type' => 'main',
            'sort_order' => 1,
        ]);

        // 1. Remove variantB via update -> variant-b-only.jpg must be deleted from disk, variant-a-only.jpg kept
        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'slug' => $product->slug,
                'sku_master' => $product->sku_master,
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'base_price' => 10000000,
                'warranty_months' => 12,
                'total_sold' => 0,
                'is_active' => '1',
                'variants' => [
                    [
                        'id' => $variantA->id,
                        'sku' => $variantA->sku,
                        'color_name' => 'Đen',
                        'color_hex' => '#111827',
                        'storage' => '128GB',
                        'price' => 10000000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        Storage::disk('public')->assertMissing('products/variant-b-only.jpg');
        Storage::disk('public')->assertExists('products/variant-a-only.jpg');

        // 2. Attach a Like New used_device_unit -> deleting product must be blocked
        $branchId = DB::table('branches')->insertGetId([
            'code' => 'CLN-BR',
            'name' => 'Chi nhánh Cleanup',
            'phone' => '18000000',
            'province' => 'TP. Hồ Chí Minh',
            'ward' => 'Phường Bến Nghé',
            'street_address' => '01 Nguyễn Huệ',
            'is_default' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $usedUnitId = DB::table('used_device_units')->insertGetId([
            'product_id' => $product->id,
            'product_variant_id' => $variantA->id,
            'branch_id' => $branchId,
            'imei' => '359999000011112',
            'cosmetic_grade' => '99%',
            'cost_price' => 7000000,
            'selling_price' => 8500000,
            'warranty_months' => 6,
            'status' => 'available',
            'is_published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        Storage::disk('public')->assertExists('products/variant-a-only.jpg');

        // 3. Remove used_device_unit and delete product -> product and variant-a-only.jpg are removed
        DB::table('used_device_units')->where('id', $usedUnitId)->delete();

        $this->actingAs($this->admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing('products/variant-a-only.jpg');
    }
}
