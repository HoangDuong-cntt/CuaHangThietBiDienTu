<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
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
}
