<?php

namespace Tests\Feature\Checkout;

use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShippingCalculationTest extends TestCase
{
    use RefreshDatabase;

    private function createCartForUser(User $user, int $weightGrams = 1500, int $salePrice = 1000000, int $quantity = 1): void
    {
        $category = Category::create([
            'name' => 'Laptop',
            'slug' => 'laptop-'.uniqid(),
            'is_visible' => true,
        ]);

        $brand = Brand::create([
            'name' => 'Apple',
            'slug' => 'apple-'.uniqid(),
            'is_visible' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Test Device',
            'slug' => 'test-device-'.uniqid(),
            'sku_master' => 'DEV-'.uniqid(),
            'base_price' => $salePrice,
            'sale_price' => $salePrice,
            'weight_grams' => $weightGrams,
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.uniqid(),
            'color_name' => 'Black',
            'price' => $salePrice,
            'sale_price' => $salePrice,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $cart = Cart::create(['user_id' => $user->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
        ]);
    }

    public function test_default_store_address_is_khanh_hoa(): void
    {
        $origin = StoreSetting::originAddress();

        $this->assertSame('Tỉnh Khánh Hòa', $origin['province']);
        $this->assertSame('Phường Bắc Nha Trang', $origin['ward']);
        $this->assertSame('02 Nguyễn Đình Chiểu', $origin['street_address']);
    }

    public function test_shipping_zones_and_weight_surcharge_from_khanh_hoa(): void
    {
        $shipping = app(ShippingService::class);

        // Nội tỉnh Khánh Hòa (kể cả tên cũ Phú Yên sau chuẩn hóa 34 tỉnh)
        $sameProvince = $shipping->quoteAllMethods('Phú Yên', 1500, 1000000);
        $this->assertSame('same_province', $sameProvince['standard']['zone']);
        $this->assertSame(15000, $sameProvince['standard']['fee']);
        $this->assertTrue($sameProvince['same_day']['available']);

        // Nội miền (Đà Nẵng - miền Trung)
        $sameRegion = $shipping->quoteAllMethods('Thành phố Đà Nẵng', 1500, 1000000);
        $this->assertSame('same_region', $sameRegion['standard']['zone']);
        $this->assertSame(22000, $sameRegion['standard']['fee']);
        $this->assertFalse($sameRegion['same_day']['available']);

        // Cận miền (TP.HCM - miền Nam, vượt 1.5kg -> làm tròn 2kg phụ phí = 2 * 7000 = 14000)
        $adjacent = $shipping->quoteAllMethods('Thành phố Hồ Chí Minh', 3500, 1000000);
        $this->assertSame('adjacent_region', $adjacent['standard']['zone']);
        $this->assertSame(14000, $adjacent['standard']['weight_surcharge']);
        $this->assertSame(44000, $adjacent['standard']['fee']);
    }

    public function test_freeship_discount_applies_when_subtotal_meets_threshold(): void
    {
        $shipping = app(ShippingService::class);

        // Đơn 6.000.000đ (>= 5.000.000đ) giao TP.HCM (cận miền 30.000đ) -> giảm hết 30.000đ -> còn 0đ
        $quotes = $shipping->quoteAllMethods('Thành phố Hồ Chí Minh', 1500, 6000000);

        $this->assertSame(30000, $quotes['standard']['original_fee']);
        $this->assertSame(30000, $quotes['standard']['freeship_discount']);
        $this->assertSame(0, $quotes['standard']['fee']);
    }

    public function test_only_admin_can_update_store_address_and_it_updates_shipping_zones(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $this->actingAs($staff)
            ->get(route('admin.settings.store.edit'))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)
            ->put(route('admin.settings.store.update'), [
                'store_name' => 'SmartTech HCM',
                'store_phone' => '0909999888',
                'store_province' => 'Thành phố Hồ Chí Minh',
                'store_ward' => 'Phường Bến Nghé',
                'store_street_address' => '10 Lê Lợi',
                'freeship_min_subtotal' => 5000000,
                'freeship_discount_amount' => 30000,
            ])
            ->assertRedirect();

        $shipping = app(ShippingService::class);
        $crossRegion = $shipping->quoteAllMethods('Thành phố Hà Nội', 1500, 1000000);
        $this->assertSame('cross_region', $crossRegion['standard']['zone']);
        $this->assertSame(38000, $crossRegion['standard']['fee']);
    }

    public function test_order_service_calculates_regional_shipping_and_blocks_same_day_outside_province(): void
    {
        $user = User::factory()->create();
        $this->createCartForUser($user, 1500, 1000000, 1);

        $orderService = app(OrderService::class);

        // Chặn Hỏa tốc khi giao ngoại tỉnh
        $this->expectException(ValidationException::class);
        $orderService->placeOrder($user, [
            'receiver_name' => 'Nguyen Van A',
            'receiver_phone' => '0901234567',
            'province' => 'Thành phố Hồ Chí Minh',
            'district' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Bến Thành',
            'street_address' => '123 Lê Lợi',
            'shipping_method' => 'same_day',
            'payment_method' => 'cod',
        ]);
    }

    public function test_order_service_saves_exact_calculated_shipping_fee(): void
    {
        $user = User::factory()->create();
        $this->createCartForUser($user, 1500, 1000000, 1);

        $orderService = app(OrderService::class);
        $order = $orderService->placeOrder($user, [
            'receiver_name' => 'Nguyen Van B',
            'receiver_phone' => '0901234567',
            'province' => 'Thành phố Hồ Chí Minh',
            'district' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Bến Thành',
            'street_address' => '123 Lê Lợi',
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
        ]);

        // Kho Khánh Hòa -> TP.HCM (Cận miền, <=2kg, đơn 1tr < 5tr) = 30.000đ
        $this->assertSame('30000.00', (string) $order->shipping_fee);
        $this->assertSame('1030000.00', (string) $order->total_amount);
    }

    public function test_admin_can_customize_shipping_rate_table_and_weight_rules(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->put(route('admin.settings.store.update'), [
                'store_name' => 'SmartTech Nha Trang',
                'store_phone' => '0901234567',
                'store_province' => 'Tỉnh Khánh Hòa',
                'store_ward' => 'Phường Bắc Nha Trang',
                'store_street_address' => '02 Nguyễn Đình Chiểu',
                'freeship_min_subtotal' => 5000000,
                'freeship_discount_amount' => 30000,
                'weight_free_threshold_grams' => 3000,
                'weight_default_item_grams' => 600,
                'zones' => [
                    'same_province' => [
                        'extra_kg_fee' => 4000,
                        'fees' => ['standard' => 12000, 'express' => 20000, 'same_day' => 40000],
                    ],
                    'same_region' => [
                        'extra_kg_fee' => 6000,
                        'fees' => ['standard' => 25000, 'express' => 38000],
                    ],
                    'adjacent_region' => [
                        'extra_kg_fee' => 10000,
                        'fees' => ['standard' => 40000, 'express' => 60000],
                    ],
                    'cross_region' => [
                        'extra_kg_fee' => 12000,
                        'fees' => ['standard' => 50000, 'express' => 75000],
                    ],
                ],
            ])
            ->assertRedirect();

        $shipping = app(ShippingService::class);

        // Cân nặng 2500g <= ngưỡng mới 3000g -> không phụ phí, giá chuẩn mới = 40.000đ
        $quotes = $shipping->quoteAllMethods('Thành phố Hồ Chí Minh', 2500, 1000000);
        $this->assertSame(0, $quotes['standard']['weight_surcharge']);
        $this->assertSame(40000, $quotes['standard']['fee']);
        $this->assertSame(60000, $quotes['express']['fee']);

        // Cân nặng 4000g (vượt 1000g so với 3000g) -> cộng 10.000đ -> 50.000đ
        $heavyQuotes = $shipping->quoteAllMethods('Thành phố Hồ Chí Minh', 4000, 1000000);
        $this->assertSame(10000, $heavyQuotes['standard']['weight_surcharge']);
        $this->assertSame(50000, $heavyQuotes['standard']['fee']);
    }

    public function test_admin_shipping_rate_validation_rejects_negative_fees(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->put(route('admin.settings.store.update'), [
                'store_name' => 'SmartTech Nha Trang',
                'store_phone' => '0901234567',
                'store_province' => 'Tỉnh Khánh Hòa',
                'store_ward' => 'Phường Bắc Nha Trang',
                'store_street_address' => '02 Nguyễn Đình Chiểu',
                'freeship_min_subtotal' => 5000000,
                'freeship_discount_amount' => 30000,
                'zones' => [
                    'same_province' => [
                        'extra_kg_fee' => 5000,
                        'fees' => ['standard' => -1000, 'express' => 25000, 'same_day' => 45000],
                    ],
                ],
            ])
            ->assertSessionHasErrors('zones.same_province.fees.standard');
    }

    public function test_checkout_page_and_shipping_quote_api_render_non_negative_radio_cards(): void
    {
        $user = User::factory()->create();
        $this->createCartForUser($user, 1500, 31490000, 1);

        $this->actingAs($user);

        $pageResponse = $this->get(route('checkout.create'));
        $pageResponse->assertOk();
        $pageResponse->assertSee('data-shipping-card="standard"', false);
        $pageResponse->assertSee('data-shipping-card="express"', false);
        $pageResponse->assertDontSee('VNPAY_TMN_CODE');

        $quoteResponse = $this->postJson(route('checkout.shipping-quote'), [
            'province' => 'Thành phố Hồ Chí Minh',
        ]);

        $quoteResponse->assertOk();
        $quoteResponse->assertJsonPath('quotes.standard.fee', 0);
        $quoteResponse->assertJsonPath('quotes.standard.freeship_discount', 30000);
        $quoteResponse->assertJsonPath('quotes.express.original_fee', 45000);
        $quoteResponse->assertJsonPath('quotes.express.fee', 15000);
    }
}
