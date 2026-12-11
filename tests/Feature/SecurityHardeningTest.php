<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_responses_include_csp_and_security_headers_and_http_only_session_config(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString('https://provinces.open-api.vn', $csp);
        $this->assertStringContainsString('https://cdn.jsdelivr.net', $csp);
        $this->assertTrue((bool) config('session.http_only'));
    }

    public function test_html_sanitizer_strips_xss_vectors_while_preserving_safe_vietnamese_html(): void
    {
        $dirty = '<h3 onclick="alert(1)">Đánh giá bàn phím cơ &amp; chuột</h3>'
            .'<p><strong>Hiệu năng ổn định</strong> cho công việc.</p>'
            .'<script>alert("xss")</script>'
            .'<svg onload="alert(2)"><circle /></svg>'
            .'<iframe src="https://evil.example"></iframe>'
            .'<a href="javascript:alert(3)">Link xấu</a>'
            .'<a href="https://dnd.vn/specs" target="_blank">Xem thông số</a>';

        $clean = HtmlSanitizer::clean($dirty);

        $this->assertIsString($clean);
        $this->assertStringContainsString('<h3>Đánh giá bàn phím cơ &amp; chuột</h3>', $clean);
        $this->assertStringContainsString('<p><strong>Hiệu năng ổn định</strong> cho công việc.</p>', $clean);
        $this->assertStringContainsString('href="https://dnd.vn/specs"', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('alert(', $clean);
        $this->assertStringNotContainsString('<svg', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onload', $clean);
    }

    public function test_product_detail_neutralizes_dangerous_html_in_description(): void
    {
        $product = Product::factory()->create([
            'name' => 'Laptop An Toàn D&D',
            'slug' => 'laptop-an-toan-dd',
            'description' => '<p><strong>Thiết kế mỏng nhẹ</strong></p><script>window.pwned=1;</script><img src="x" onerror="alert(9)">',
            'is_active' => true,
        ]);

        $response = $this->get(route('products.show', $product->slug));

        $response->assertOk()
            ->assertSee('Thiết kế mỏng nhẹ')
            ->assertDontSee('<script>window.pwned=1;</script>', false)
            ->assertDontSee('onerror="alert(9)"', false);
    }

    public function test_admin_product_save_sanitizes_html_description_before_storing(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $adminRole = Role::where('name', 'admin')->first();

        $admin = User::create([
            'name' => 'Security Admin',
            'email' => 'security_admin@dnd.vn',
            'phone' => '0909888777',
            'password' => Hash::make('StrongPass#2026!'),
            'role' => 'admin',
            'role_id' => $adminRole?->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $category = Category::factory()->create(['is_visible' => true]);
        $brand = Brand::factory()->create(['is_visible' => true]);

        $response = $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'MacBook Sanitized Test',
                'sku_master' => 'MB-SEC-01',
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'base_price' => 30000000,
                'warranty_months' => 12,
                'total_sold' => 0,
                'is_active' => '1',
                'description' => '<p><strong>Pin bền bỉ</strong></p><script>stealCookie()</script>',
                'variants' => [
                    [
                        'sku' => 'MB-SEC-01-V1',
                        'price' => 30000000,
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                ],
            ]);

        $stored = Product::where('sku_master', 'MB-SEC-01')->firstOrFail();
        $response->assertRedirect(route('admin.products.edit', $stored));
        $this->assertSame('<p><strong>Pin bền bỉ</strong></p>', $stored->description);
    }
}
