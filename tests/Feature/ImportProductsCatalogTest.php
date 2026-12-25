<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\ProductVariant;
use App\Models\Specification;
use App\Models\SpecificationGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportProductsCatalogTest extends TestCase
{
    use RefreshDatabase;

    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = storage_path('framework/testing/catalog-import-'.uniqid());
        File::ensureDirectoryExists($this->tempDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tempDir);

        parent::tearDown();
    }

    public function test_it_imports_products_from_json_and_is_idempotent(): void
    {
        $category = Category::query()->create([
            'name' => 'Laptop Gaming',
            'slug' => 'laptop-gaming',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        Brand::query()->create([
            'name' => 'Asus',
            'slug' => 'asus',
            'is_visible' => true,
        ]);

        $group = SpecificationGroup::query()->create([
            'category_id' => $category->id,
            'name' => 'Bộ xử lý',
            'sort_order' => 1,
        ]);

        $spec = Specification::query()->create([
            'group_id' => $group->id,
            'name' => 'Vi xử lý (CPU)',
            'compare_rule' => 'none',
            'sort_order' => 1,
        ]);

        $jsonPath = $this->tempDir.'/products.json';
        File::put($jsonPath, json_encode([
            [
                'name' => 'ASUS ROG Zephyrus G14 2026',
                'slug' => 'asus-rog-zephyrus-g14-2026',
                'sku_master' => 'ROG-G14-2026',
                'category' => 'laptop-gaming',
                'brand' => 'Asus',
                'base_price' => 45990000,
                'sale_price' => 42990000,
                'screen_size' => 14.0,
                'weight_grams' => 1500,
                'description' => 'Laptop gaming mỏng nhẹ OLED 120Hz.',
                'variants' => [
                    [
                        'sku' => 'ROG-G14-2026-GRY-32',
                        'color_name' => 'Xám Eclipse',
                        'color_hex' => '#374151',
                        'ram' => '32GB',
                        'storage' => '1TB SSD',
                        'price' => 45990000,
                        'sale_price' => 42990000,
                        'stock_quantity' => 5,
                    ],
                ],
                'specifications' => [
                    [
                        'specification_id' => $spec->id,
                        'value_text' => 'AMD Ryzen 9 8945HS',
                    ],
                ],
                'images' => [
                    'https://example.com/images/rog-g14-main.jpg',
                ],
            ],
        ], JSON_UNESCAPED_UNICODE));

        $this->artisan('catalog:import', [
            '--source' => 'file',
            '--path' => $jsonPath,
        ])->assertSuccessful();

        $this->assertDatabaseHas('products', [
            'slug' => 'asus-rog-zephyrus-g14-2026',
            'sku_master' => 'ROG-G14-2026',
            'category_id' => $category->id,
        ]);
        $this->assertDatabaseHas('product_variants', [
            'sku' => 'ROG-G14-2026-GRY-32',
            'ram' => '32GB',
            'stock_quantity' => 5,
        ]);
        $this->assertDatabaseHas('product_specifications', [
            'specification_id' => $spec->id,
            'value_text' => 'AMD Ryzen 9 8945HS',
        ]);
        $this->assertDatabaseHas('product_images', [
            'image_url' => 'https://example.com/images/rog-g14-main.jpg',
            'angle_type' => 'main',
        ]);

        // Re-running without --update-existing skips instead of duplicating
        $this->artisan('catalog:import', [
            '--source' => 'file',
            '--path' => $jsonPath,
        ])->assertSuccessful();

        $this->assertSame(1, Product::query()->count());
        $this->assertSame(1, ProductVariant::query()->count());
        $this->assertSame(1, ProductSpecification::query()->count());
        $this->assertSame(1, ProductImage::query()->count());
    }

    public function test_dry_run_does_not_write_to_database(): void
    {
        Category::query()->create([
            'name' => 'Điện Thoại',
            'slug' => 'smartphones',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $jsonPath = $this->tempDir.'/dry-run.json';
        File::put($jsonPath, json_encode([
            [
                'name' => 'Test Phone Dry Run',
                'category' => 'smartphones',
                'brand' => 'Acme',
                'base_price' => 12000000,
            ],
        ]));

        $this->artisan('catalog:import', [
            '--source' => 'file',
            '--path' => $jsonPath,
            '--dry-run' => true,
        ])->assertSuccessful();

        $this->assertSame(0, Product::query()->count());
        $this->assertSame(0, Brand::query()->count());
    }

    public function test_it_scrapes_public_json_ld_url_and_downloads_image(): void
    {
        Storage::fake('public');

        Category::query()->create([
            'name' => 'Máy Tính Bảng',
            'slug' => 'tablets',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $html = <<<'HTML'
        <!doctype html>
        <html lang="vi">
        <head>
            <meta charset="utf-8">
            <script type="application/ld+json">
            {
                "@context": "https://schema.org",
                "@type": "Product",
                "name": "iPad Air M3 11 inch Wi-Fi 256GB",
                "sku": "IPAD-AIR-M3-256",
                "description": "Tablet mỏng nhẹ chip Apple M3.",
                "brand": { "@type": "Brand", "name": "Apple" },
                "image": ["https://cdn.example.com/ipad-air-m3.jpg"],
                "offers": {
                    "@type": "Offer",
                    "price": "19.990.000",
                    "priceCurrency": "VND"
                }
            }
            </script>
        </head>
        <body><h1>iPad Air M3</h1></body>
        </html>
        HTML;

        Http::fake([
            'https://shop.example.com/ipad-air-m3' => Http::response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']),
            'https://cdn.example.com/ipad-air-m3.jpg' => Http::response('fake-image-bytes', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $exportPath = $this->tempDir.'/scraped.json';

        $this->artisan('catalog:import', [
            '--source' => 'url',
            '--url' => ['https://shop.example.com/ipad-air-m3'],
            '--category' => 'tablets',
            '--delay-ms' => 0,
            '--download-images' => true,
            '--export-json' => $exportPath,
        ])->assertSuccessful();

        $this->assertDatabaseHas('products', [
            'sku_master' => 'IPAD-AIR-M3-256',
            'name' => 'iPad Air M3 11 inch Wi-Fi 256GB',
            'base_price' => 19990000,
        ]);
        $this->assertDatabaseHas('brands', ['slug' => 'apple']);
        $this->assertTrue(File::exists($exportPath));

        Storage::disk('public')->assertExists('products/ipad-air-m3-11-inch-wi-fi-256gb-main.jpg');
    }

    public function test_it_stops_gracefully_on_blocked_or_challenge_responses(): void
    {
        Category::query()->create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        Http::fake([
            'https://blocked.example.com/product' => Http::response('Forbidden', 403),
            'https://challenge.example.com/product' => Http::response('<html><body>Just a moment... cf-challenge</body></html>', 200),
        ]);

        $this->artisan('catalog:import', [
            '--source' => 'url',
            '--url' => [
                'https://blocked.example.com/product',
                'https://challenge.example.com/product',
            ],
            '--category' => 'laptop',
            '--delay-ms' => 0,
        ])->assertSuccessful();

        $this->assertSame(0, Product::query()->count());
    }
}
