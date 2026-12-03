<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopCatalogPriceFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_page_renders_dual_price_range_slider_with_dynamic_bounds_and_query_values(): void
    {
        $category = Category::factory()->create(['is_visible' => true]);
        $brand = Brand::factory()->create(['is_visible' => true]);

        Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Laptop Văn Phòng Giá Mềm',
            'base_price' => 12000000,
            'sale_price' => null,
            'is_active' => true,
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Laptop Workstation Cao Cấp',
            'base_price' => 65000000,
            'sale_price' => 61500000,
            'is_active' => true,
        ]);

        $response = $this->get(route('shop.index', [
            'min_price' => 15,
            'max_price' => 40,
        ]));

        $response->assertOk()
            ->assertSee('id="price-slider-root"', false)
            ->assertSee('data-bound-max="62"', false)
            ->assertSee('id="price-slider-min"', false)
            ->assertSee('id="price-slider-max"', false)
            ->assertSee('id="price-input-min"', false)
            ->assertSee('id="price-input-max"', false)
            ->assertSee('15 triệu')
            ->assertSee('40 triệu')
            ->assertSee('15.000.000 đ')
            ->assertSee('40.000.000 đ')
            ->assertSee('Tùy chỉnh')
            ->assertSee('Đặt lại giá');
    }

    public function test_shop_price_filter_supports_millions_and_vnd_values(): void
    {
        $category = Category::factory()->create(['is_visible' => true]);
        $brand = Brand::factory()->create(['is_visible' => true]);

        Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Phụ Kiện 8 Triệu',
            'base_price' => 8000000,
            'sale_price' => null,
            'is_active' => true,
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Ultrabook 22 Triệu',
            'base_price' => 24000000,
            'sale_price' => 22000000,
            'is_active' => true,
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Workstation 55 Triệu',
            'base_price' => 55000000,
            'sale_price' => null,
            'is_active' => true,
        ]);

        $this->get(route('shop.index', ['min_price' => 15, 'max_price' => 30]))
            ->assertOk()
            ->assertSee('Ultrabook 22 Triệu')
            ->assertDontSee('Phụ Kiện 8 Triệu')
            ->assertDontSee('Workstation 55 Triệu');

        $this->get(route('shop.index', ['max_price' => 15000000]))
            ->assertOk()
            ->assertSee('Phụ Kiện 8 Triệu')
            ->assertDontSee('Ultrabook 22 Triệu')
            ->assertSee('15 triệu');
    }

    public function test_shop_empty_catalog_falls_back_to_default_price_slider_bounds(): void
    {
        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSee('data-bound-min="0"', false)
            ->assertSee('data-bound-max="100"', false)
            ->assertSee('Toàn dải')
            ->assertSee('100 triệu');
    }

    public function test_shop_rejects_inverted_or_negative_price_range(): void
    {
        $this->get(route('shop.index', ['min_price' => 40, 'max_price' => 15]))
            ->assertStatus(400);

        $this->get(route('shop.index', ['min_price' => -5]))
            ->assertStatus(400);
    }
}
