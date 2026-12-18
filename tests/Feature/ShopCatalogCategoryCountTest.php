<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductFilterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopCatalogCategoryCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_sidebar_aggregates_active_products_across_descendant_categories(): void
    {
        $brand = Brand::factory()->create(['is_visible' => true]);

        $laptop = Category::factory()->create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'parent_id' => null,
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $laptopGaming = Category::factory()->create([
            'name' => 'Laptop Gaming',
            'slug' => 'laptop-gaming',
            'parent_id' => $laptop->id,
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $laptopOffice = Category::factory()->create([
            'name' => 'Laptop Văn Phòng',
            'slug' => 'laptop-van-phong',
            'parent_id' => $laptop->id,
            'is_visible' => true,
            'sort_order' => 2,
        ]);

        $laptopGrandChild = Category::factory()->create([
            'name' => 'Laptop Gaming RTX',
            'slug' => 'laptop-gaming-rtx',
            'parent_id' => $laptopGaming->id,
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $tablet = Category::factory()->create([
            'name' => 'Máy Tính Bảng',
            'slug' => 'may-tinh-bang',
            'parent_id' => null,
            'is_visible' => true,
            'sort_order' => 2,
        ]);

        Product::factory()->count(2)->create([
            'category_id' => $laptopGaming->id,
            'brand_id' => $brand->id,
            'is_active' => true,
        ]);

        Product::factory()->create([
            'category_id' => $laptopOffice->id,
            'brand_id' => $brand->id,
            'is_active' => true,
        ]);

        Product::factory()->create([
            'category_id' => $laptopGrandChild->id,
            'brand_id' => $brand->id,
            'is_active' => true,
        ]);

        // Sản phẩm ngừng bán không được tính vào số lượng sidebar danh mục hoặc thương hiệu
        Product::factory()->create([
            'category_id' => $laptopGaming->id,
            'brand_id' => $brand->id,
            'is_active' => false,
        ]);

        Product::factory()->count(2)->create([
            'category_id' => $tablet->id,
            'brand_id' => $brand->id,
            'is_active' => true,
        ]);

        $facets = app(ProductFilterService::class)->getFilterFacets();
        $laptopFacet = $facets['categories']->firstWhere('id', $laptop->id);
        $tabletFacet = $facets['categories']->firstWhere('id', $tablet->id);
        $brandFacet = $facets['brands']->firstWhere('id', $brand->id);

        $this->assertSame(6, $facets['total_products']);
        $this->assertSame(4, $laptopFacet?->products_count);
        $this->assertSame(2, $tabletFacet?->products_count);
        $this->assertSame(6, $brandFacet?->products_count);

        $filteredByLaptop = app(ProductFilterService::class)->filter(['category' => 'laptop'], 12);
        $this->assertSame(4, $filteredByLaptop->total());

        // Trang /shop khi chưa chọn danh mục hiển thị tổng đồng bộ (Tất cả = 6, Laptop = 4, Tablet = 2)
        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSeeInOrder(['Tất cả danh mục', '6'])
            ->assertSeeInOrder(['Laptop', '4'])
            ->assertSeeInOrder(['Máy Tính Bảng', '2']);

        // Khi chọn danh mục cha Laptop -> mở rộng các danh mục con với số lượng con khớp từng mục
        $this->get(route('shop.index', ['category' => 'laptop']))
            ->assertOk()
            ->assertSeeInOrder(['Laptop Gaming', '3'])
            ->assertSeeInOrder(['Laptop Văn Phòng', '1']);

        // Khi chọn danh mục Tablet -> số lượng thương hiệu chỉ đếm sản phẩm trong Tablet (2 thay vì 6) và ẩn hãng có 0 sản phẩm
        $laptopOnlyBrand = Brand::factory()->create(['name' => 'MSI Only', 'is_visible' => true]);
        Product::factory()->create([
            'category_id' => $laptopGaming->id,
            'brand_id' => $laptopOnlyBrand->id,
            'is_active' => true,
        ]);

        $tabletFacets = app(ProductFilterService::class)->getFilterFacets(['category' => 'may-tinh-bang']);
        $this->assertSame(2, $tabletFacets['brands']->firstWhere('id', $brand->id)?->products_count);
        $this->assertNull($tabletFacets['brands']->firstWhere('id', $laptopOnlyBrand->id));
    }

    public function test_home_category_cards_and_products_index_use_dynamic_descendant_counts(): void
    {
        $brand = Brand::factory()->create(['is_visible' => true]);

        $laptop = Category::factory()->create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'parent_id' => null,
            'is_visible' => true,
        ]);
        $subLaptop = Category::factory()->create([
            'name' => 'Laptop Văn Phòng',
            'slug' => 'laptop-van-phong',
            'parent_id' => $laptop->id,
            'is_visible' => true,
        ]);
        $grandChild = Category::factory()->create([
            'name' => 'Laptop Siêu Nhẹ',
            'slug' => 'laptop-sieu-nhe',
            'parent_id' => $subLaptop->id,
            'is_visible' => true,
        ]);

        Product::factory()->create([
            'name' => 'Ultrabook Con',
            'category_id' => $subLaptop->id,
            'brand_id' => $brand->id,
            'is_active' => true,
        ]);
        Product::factory()->create([
            'name' => 'Ultrabook Cháu',
            'category_id' => $grandChild->id,
            'brand_id' => $brand->id,
            'is_active' => true,
        ]);

        $homeResponse = $this->get(route('home'))->assertOk();
        $cards = collect($homeResponse->viewData('categoryCards'));
        $laptopCard = $cards->firstWhere('slug', 'laptop');

        $this->assertSame(2, $laptopCard['count']);

        $this->get(route('products.index', ['category' => 'laptop']))
            ->assertOk()
            ->assertSee('Ultrabook Con')
            ->assertSee('Ultrabook Cháu');
    }
}
