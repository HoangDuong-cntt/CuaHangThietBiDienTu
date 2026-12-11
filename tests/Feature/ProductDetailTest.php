<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdp_displays_base_price_when_sale_price_is_null_and_deduplicates_configs(): void
    {
        $category = Category::create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'is_visible' => true,
            'sort_order' => 1,
        ]);
        $brand = Brand::create([
            'name' => 'Apple',
            'slug' => 'apple',
            'is_visible' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'MacBook Pro Test',
            'slug' => 'macbook-pro-test',
            'sku_master' => 'MBP-TEST',
            'base_price' => 45000000,
            'sale_price' => null,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        // 2 colors x 1 config = 2 variants, should render 1 config button for 16GB - 512GB
        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'MBP-TEST-BLK-16-512',
            'color_name' => 'Đen',
            'color_hex' => '#111111',
            'ram' => '16GB',
            'storage' => '512GB',
            'price' => 45000000,
            'sale_price' => null,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);
        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'MBP-TEST-SLV-16-512',
            'color_name' => 'Bạc',
            'color_hex' => '#CCCCCC',
            'ram' => '16GB',
            'storage' => '512GB',
            'price' => 46000000,
            'sale_price' => null,
            'stock_quantity' => 3,
            'is_active' => true,
        ]);

        $response = $this->get(route('products.show', $product->slug));

        $response->assertOk()
            ->assertSee('45.000.000₫')
            ->assertSee('Tích khoảng')
            ->assertSee('4.500 điểm')
            ->assertDontSee('>0₫<', false);

        $html = $response->getContent();
        $this->assertSame(1, substr_count((string) $html, 'data-config-key="16GB|512GB"'));
    }

    public function test_pdp_prefers_initial_variant_with_color_and_image_over_empty_default_variant(): void
    {
        $category = Category::create([
            'name' => 'Điện thoại',
            'slug' => 'dien-thoai',
            'is_visible' => true,
            'sort_order' => 1,
        ]);
        $brand = Brand::create([
            'name' => 'Apple',
            'slug' => 'apple',
            'is_visible' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'iPhone 18 Pro Max 256GB',
            'slug' => 'iphone-18-pro-max-256gb-test',
            'sku_master' => 'IP18PM-256-TEST',
            'base_price' => 41990000,
            'sale_price' => 41490000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        // Legacy empty default variant created during Excel import (no color, no images)
        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'IP18PM-256-TEST-DEFAULT',
            'color_name' => null,
            'ram' => null,
            'storage' => null,
            'price' => 41990000,
            'sale_price' => 41490000,
            'stock_quantity' => 0,
            'is_active' => true,
        ]);

        // Real color + storage variant with uploaded image
        $burgundyVariant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'IP18PM-256-DOBURGUNDY-12GB-256GB',
            'color_name' => 'Đỏ Burgundy',
            'color_hex' => '#7C1D2E',
            'ram' => '12GB',
            'storage' => '256GB',
            'price' => 41990000,
            'sale_price' => 41490000,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        ProductImage::create([
            'product_id' => $product->id,
            'variant_id' => $burgundyVariant->id,
            'image_url' => '/images/catalog/phone-flagship.jpg',
            'angle_type' => 'main',
            'sort_order' => 1,
        ]);

        $response = $this->get(route('products.show', $product->slug));

        $response->assertOk()
            ->assertSee('src="/images/catalog/phone-flagship.jpg"', false)
            ->assertSee('data-initial-variant-id="'.$burgundyVariant->id.'"', false)
            ->assertSee('IP18PM-256-DOBURGUNDY-12GB-256GB')
            ->assertSee('Còn hàng (10 máy sẵn tại kho)');
    }
}
