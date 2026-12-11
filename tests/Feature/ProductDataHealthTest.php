<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDataHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_product_data_warnings_without_automatic_changes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $samsung = Brand::factory()->create(['name' => 'Samsung', 'slug' => 'samsung']);
        $mistypedBrand = Brand::factory()->create(['name' => 'Samsng', 'slug' => 'samsng']);
        $hiddenBrand = Brand::factory()->create([
            'name' => 'TEST Hidden Brand',
            'slug' => 'test-hidden-brand',
            'is_visible' => false,
        ]);
        $emptyNameBrand = Brand::factory()->create([
            'name' => '',
            'slug' => 'test-empty-name-brand',
        ]);
        $missingBrandProduct = Product::factory()->create([
            'name' => 'TEST Missing Brand Product',
            'brand_id' => null,
        ]);
        $pricedProduct = Product::factory()->create([
            'name' => 'TEST Mistyped Brand Product',
            'brand_id' => $mistypedBrand->id,
            'base_price' => 100000,
            'sale_price' => 120000,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $pricedProduct->id,
            'sku' => 'TEST-PRICE-WARNING',
            'price' => 90000,
            'sale_price' => 110000,
        ]);
        $hiddenBrandProduct = Product::factory()->create([
            'name' => 'TEST Hidden Brand Product',
            'brand_id' => $hiddenBrand->id,
        ]);
        $emptyNameBrandProduct = Product::factory()->create([
            'name' => 'TEST Empty Brand Name Product',
            'brand_id' => $emptyNameBrand->id,
        ]);
        ProductImage::query()->create([
            'product_id' => $hiddenBrandProduct->id,
            'image_url' => '/images/catalog/laptop-silver.jpg',
            'angle_type' => 'main',
            'sort_order' => 0,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.data-health'))
            ->assertOk()
            ->assertSee('TEST Missing Brand Product')
            ->assertSee('Thiếu thương hiệu.')
            ->assertSee('TEST Mistyped Brand Product')
            ->assertSee('Tên thương hiệu gần giống "Samsung"')
            ->assertSee('Giá khuyến mãi sản phẩm cao hơn giá niêm yết.')
            ->assertSee('Giá khuyến mãi biến thể TEST-PRICE-WARNING cao hơn giá niêm yết.')
            ->assertSee('TEST Hidden Brand Product')
            ->assertSee('Thương hiệu đang ẩn khỏi danh sách hiển thị.')
            ->assertSee('TEST Empty Brand Name Product')
            ->assertSee('Thương hiệu chưa có tên hợp lệ.')
            ->assertSee('không tự sửa dữ liệu');

        $this->assertDatabaseHas('products', [
            'id' => $missingBrandProduct->id,
            'brand_id' => null,
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $pricedProduct->id,
            'brand_id' => $mistypedBrand->id,
            'sale_price' => 120000,
        ]);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'sale_price' => 110000,
        ]);
        $this->assertDatabaseHas('brands', [
            'id' => $samsung->id,
            'name' => 'Samsung',
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $emptyNameBrandProduct->id,
            'brand_id' => $emptyNameBrand->id,
        ]);
    }

    public function test_customer_cannot_open_admin_product_data_warnings(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.products.data-health'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');
    }
}
