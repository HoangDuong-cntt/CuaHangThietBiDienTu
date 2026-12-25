<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeMoneyInputsMiddleware;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Role;
use App\Models\StoreSetting;
use App\Models\TradeInDevice;
use App\Models\User;
use App\Support\MoneyFormat;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class MoneyInputFormattingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $adminRole = Role::where('name', 'admin')->first();

        $this->admin = User::create([
            'name' => 'Admin Money Test',
            'email' => 'admin_money_test@smarttech.vn',
            'phone' => '0909000999',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'role_id' => $adminRole?->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_money_format_helper_formats_numeric_and_dotted_inputs(): void
    {
        $this->assertSame('', MoneyFormat::input(null));
        $this->assertSame('', MoneyFormat::input(''));
        $this->assertSame('100.000', MoneyFormat::input(100000));
        $this->assertSame('100.000', MoneyFormat::input('100000.00'));
        $this->assertSame('15.490.000', MoneyFormat::input('15.490.000'));
        $this->assertSame('-500.000', MoneyFormat::input(-500000));
        $this->assertSame('0', MoneyFormat::input(0));
    }

    public function test_middleware_normalizes_money_keys_and_preserves_decimals_and_non_money_fields(): void
    {
        $middleware = new NormalizeMoneyInputsMiddleware;

        $request = Request::create('/admin/test', 'POST', [
            'base_price' => '15.490.000',
            'sale_price' => '14.200.000',
            'adjust_value' => '-500.000',
            'discount_value' => '15.5',
            'battery_wh' => '21.06',
            'screen_size' => '15.6',
            'weight_grams' => '1250',
            'variants' => [
                [
                    'price' => '16.000.000',
                    'sale_price' => '15.000.000',
                    'stock_quantity' => '10',
                ],
            ],
            'zones' => [
                'same_province' => [
                    'extra_kg_fee' => '10.000',
                    'fees' => [
                        'standard' => '30.000',
                        'express' => '50.000',
                        'same_day' => '80.000',
                    ],
                ],
            ],
        ]);

        $captured = [];
        $middleware->handle($request, function (Request $nextRequest) use (&$captured): Response {
            $captured = $nextRequest->all();

            return response('ok');
        });

        $this->assertSame('15490000', $captured['base_price']);
        $this->assertSame('14200000', $captured['sale_price']);
        $this->assertSame('-500000', $captured['adjust_value']);
        $this->assertSame('15.5', $captured['discount_value']);
        $this->assertSame('21.06', $captured['battery_wh']);
        $this->assertSame('15.6', $captured['screen_size']);
        $this->assertSame('1250', $captured['weight_grams']);
        $this->assertSame('16000000', $captured['variants'][0]['price']);
        $this->assertSame('15000000', $captured['variants'][0]['sale_price']);
        $this->assertSame('10', $captured['variants'][0]['stock_quantity']);
        $this->assertSame('10000', $captured['zones']['same_province']['extra_kg_fee']);
        $this->assertSame('30000', $captured['zones']['same_province']['fees']['standard']);
        $this->assertSame('50000', $captured['zones']['same_province']['fees']['express']);
        $this->assertSame('80000', $captured['zones']['same_province']['fees']['same_day']);
    }

    public function test_admin_can_submit_dotted_vnd_amounts_to_products_coupons_trade_in_and_store_settings(): void
    {
        $category = Category::factory()->create(['name' => 'Laptop', 'slug' => 'laptop', 'is_visible' => true]);
        $brand = Brand::factory()->create(['name' => 'Apple', 'slug' => 'apple', 'is_visible' => true]);

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), [
                'name' => 'MacBook Air M3 Dotted Test',
                'sku_master' => 'MBA-M3-DOT-01',
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'base_price' => '28.990.000',
                'sale_price' => '25.490.000',
                'warranty_months' => 12,
                'battery_wh' => '52.6',
                'total_sold' => 0,
                'is_active' => '1',
                'variants' => [
                    [
                        'sku' => 'MBA-M3-DOT-01-8-256',
                        'color_name' => 'Bạc',
                        'color_hex' => '#e2e8f0',
                        'ram' => '8GB',
                        'storage' => '256GB',
                        'price' => '28.990.000',
                        'sale_price' => '25.490.000',
                        'stock_quantity' => 5,
                        'low_stock_threshold' => 2,
                        'is_active' => '1',
                    ],
                ],
            ])
            ->assertRedirect();

        $product = Product::where('sku_master', 'MBA-M3-DOT-01')->firstOrFail();
        $this->assertSame(28990000, (int) $product->base_price);
        $this->assertSame(25490000, (int) $product->sale_price);
        $this->assertSame(52.6, (float) $product->battery_wh);
        $this->assertSame(25490000, (int) $product->variants()->firstOrFail()->sale_price);

        $this->actingAs($this->admin)
            ->post(route('admin.coupons.store'), [
                'code' => 'DOTTED500K',
                'discount_type' => 'fixed_amount',
                'discount_value' => '500.000',
                'min_order_amount' => '10.000.000',
                'max_discount_amount' => '500.000',
                'usage_limit' => 50,
                'usage_limit_per_user' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $coupon = Coupon::where('code', 'DOTTED500K')->firstOrFail();
        $this->assertSame(500000, (int) $coupon->discount_value);
        $this->assertSame(10000000, (int) $coupon->min_order_amount);

        $tradeInDevice = TradeInDevice::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model_name' => 'MacBook Air M2',
            'storage_variant' => '256GB',
            'max_trade_in_price' => 15000000,
            'bonus_percent' => 10,
            'max_bonus_amount' => 2000000,
            'accept_non_working' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.trade-in.devices.bulk-adjust'), [
                'adjust_mode' => 'fixed_amount',
                'adjust_value' => '-500.000',
            ])
            ->assertRedirect();

        $this->assertSame(14500000, (int) $tradeInDevice->fresh()->max_trade_in_price);

        $this->actingAs($this->admin)
            ->put(route('admin.settings.store.update'), [
                'store_name' => 'SmartTech D&D Center',
                'store_phone' => '0909123456',
                'store_province' => 'Tỉnh Khánh Hòa',
                'store_ward' => 'Phường Nha Trang',
                'store_street_address' => '02 Nguyễn Đình Chiểu',
                'freeship_min_subtotal' => '5.500.000',
                'freeship_discount_amount' => '45.000',
                'zones' => [
                    'same_province' => [
                        'extra_kg_fee' => '12.000',
                        'fees' => [
                            'standard' => '25.000',
                            'express' => '45.000',
                            'same_day' => '75.000',
                        ],
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame('5500000', (string) StoreSetting::getValue('freeship_min_subtotal'));
        $this->assertSame('45000', (string) StoreSetting::getValue('freeship_discount_amount'));
    }

    public function test_edited_admin_views_render_vnd_inputs_with_dotted_formatting(): void
    {
        $category = Category::factory()->create(['name' => 'Laptop', 'slug' => 'laptop', 'is_visible' => true]);
        $brand = Brand::factory()->create(['name' => 'Dell', 'slug' => 'dell', 'is_visible' => true]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'base_price' => 24500000,
            'sale_price' => 22990000,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('data-vnd-input', false)
            ->assertSee('24.500.000', false)
            ->assertSee('22.990.000', false);

        $this->actingAs($this->admin)
            ->get(route('admin.settings.store.edit'))
            ->assertOk()
            ->assertSee('data-vnd-input', false)
            ->assertSee('5.000.000', false);

        $this->actingAs($this->admin)
            ->get(route('admin.loyalty.rules.edit'))
            ->assertOk()
            ->assertSee('data-vnd-input', false)
            ->assertSee('10.000', false);

        $this->actingAs($this->admin)
            ->get(route('admin.coupons.index'))
            ->assertOk()
            ->assertSee('data-vnd-input', false);

        $this->actingAs($this->admin)
            ->get(route('admin.trade-in.devices.index'))
            ->assertOk()
            ->assertSee('data-vnd-input', false);

        $this->actingAs($this->admin)
            ->get(route('admin.trade-in.settings.edit'))
            ->assertOk()
            ->assertSee('data-vnd-input', false);

        $this->actingAs($this->admin)
            ->get(route('admin.used-devices.index'))
            ->assertOk()
            ->assertSee('data-vnd-input', false);

        $this->actingAs($this->admin)
            ->get(route('admin.warranty-policies.index'))
            ->assertOk()
            ->assertSee('data-vnd-input', false);
    }
}
