<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\OrderGift;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\ProductGift;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProductBundleAndGiftTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Brand $brand;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config([
            'inventory.atomic_stock_enabled' => false,
            'inventory.atomic_coupon_enabled' => false,
        ]);

        $this->category = Category::query()->create([
            'name' => 'Điện Thoại',
            'slug' => 'smartphones',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $this->brand = Brand::query()->create([
            'name' => 'Apple',
            'slug' => 'apple',
            'is_visible' => true,
        ]);
    }

    public function test_product_detail_page_displays_active_gifts_and_bundles_only(): void
    {
        $phone = $this->createProductWithVariant('iPhone 16 Pro', 30000000, 10);
        $charger = $this->createProductWithVariant('Sạc nhanh 20W', 500000, 10);

        ProductBundle::query()->create([
            'product_id' => $phone['product']->id,
            'bundled_product_id' => $charger['product']->id,
            'discount_type' => ProductBundle::DISCOUNT_PERCENT,
            'discount_value' => 20,
            'max_quantity' => 1,
            'label' => 'Mua kèm giảm 20%',
            'is_active' => true,
        ]);

        ProductGift::query()->create([
            'product_id' => $phone['product']->id,
            'title' => 'Tặng ốp lưng MagSafe chính hãng',
            'badge_text' => 'Quà tặng',
            'is_active' => true,
        ]);

        ProductGift::query()->create([
            'product_id' => null,
            'title' => 'Giảm thêm qua VNPay',
            'payment_method' => 'vnpay',
            'min_order_amount' => 1000000,
            'gift_discount_amount' => 200000,
            'is_active' => true,
        ]);

        ProductGift::query()->create([
            'product_id' => $phone['product']->id,
            'title' => 'Quà đã hết hạn không được hiện',
            'expires_at' => now()->subDay(),
            'is_active' => true,
        ]);

        $response = $this->get(route('products.show', $phone['product']->slug));

        $response->assertOk();
        $response->assertSee('Ưu đãi &amp; Quà tặng kèm', false);
        $response->assertSee('Tặng ốp lưng MagSafe chính hãng');
        $response->assertSee('Giảm thêm qua VNPay');
        $response->assertDontSee('Quà đã hết hạn không được hiện');
        $response->assertSee('Mua kèm giảm thêm');
        $response->assertSee('Sạc nhanh 20W');
        $response->assertSee('Mua kèm giảm 20%');
    }

    public function test_cart_summary_applies_bundle_discount_only_when_main_product_is_present_and_caps_quantity(): void
    {
        $phone = $this->createProductWithVariant('iPhone 16', 20000000, 10);
        $case = $this->createProductWithVariant('Ốp lưng Silicon', 1000000, 10);

        ProductBundle::query()->create([
            'product_id' => $phone['product']->id,
            'bundled_product_id' => $case['product']->id,
            'discount_type' => ProductBundle::DISCOUNT_PERCENT,
            'discount_value' => 20, // 200.000đ per case
            'max_quantity' => 1,
            'is_active' => true,
        ]);

        $user = $this->createUser('bundle@example.test', '0902000001');
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create(['product_variant_id' => $case['variant']->id, 'quantity' => 2]);

        $request = Request::create('/cart');
        $request->setLaravelSession(app('session.store'));
        $request->setUserResolver(static fn (): User => $user);

        $summaryWithoutMain = app(CartService::class)->summary($request);
        $this->assertSame('0.00', $summaryWithoutMain['bundle_discount']);

        // Add 1 phone => max_quantity=1 caps bundle discount to 1 case (200.000đ, not 400.000đ)
        $cart->items()->create(['product_variant_id' => $phone['variant']->id, 'quantity' => 1]);
        $summaryWithMain = app(CartService::class)->summary($request);

        $this->assertSame('200000.00', $summaryWithMain['bundle_discount']);
        $this->assertCount(1, $summaryWithMain['applied_bundles']);
    }

    public function test_checkout_applies_bundle_and_payment_gift_discount_and_snapshots_order_gifts(): void
    {
        $phone = $this->createProductWithVariant('Galaxy S25 Ultra', 30000000, 10);
        $buds = $this->createProductWithVariant('Tai nghe Buds', 2000000, 10);

        ProductBundle::query()->create([
            'product_id' => $phone['product']->id,
            'bundled_product_id' => $buds['product']->id,
            'discount_type' => ProductBundle::DISCOUNT_FIXED_AMOUNT,
            'discount_value' => 300000,
            'max_quantity' => 1,
            'is_active' => true,
        ]);

        ProductGift::query()->create([
            'product_id' => $phone['product']->id,
            'title' => 'Tặng cáp sạc nhanh 45W',
            'description' => 'Giao kèm trong hộp đơn hàng',
            'is_active' => true,
        ]);

        ProductGift::query()->create([
            'product_id' => null,
            'title' => 'Giảm 200k khi thanh toán VNPay',
            'payment_method' => 'vnpay',
            'min_order_amount' => 10000000,
            'gift_discount_amount' => 200000,
            'is_active' => true,
        ]);

        $user = $this->createUser('giftorder@example.test', '0902000002');
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create(['product_variant_id' => $phone['variant']->id, 'quantity' => 1]);
        $cart->items()->create(['product_variant_id' => $buds['variant']->id, 'quantity' => 1]);

        $order = app(OrderService::class)->placeOrder($user, [
            'receiver_name' => $user->name,
            'receiver_phone' => $user->phone,
            'province' => 'Tỉnh Khánh Hòa',
            'district' => 'Nha Trang',
            'ward' => 'Phường Lộc Thọ',
            'street_address' => '123 Lê Lợi',
            'shipping_method' => 'standard',
            'payment_method' => 'vnpay',
        ]);

        $this->assertEquals(32000000.0, (float) $order->subtotal);
        $this->assertEquals(500000.0, (float) $order->discount_amount); // 300k bundle + 200k vnpay promo
        $this->assertSame(2, OrderGift::query()->where('order_id', $order->id)->count());
        $this->assertDatabaseHas('order_gifts', [
            'order_id' => $order->id,
            'title' => 'Tặng cáp sạc nhanh 45W',
            'quantity' => 1,
        ]);
        $this->assertDatabaseHas('order_gifts', [
            'order_id' => $order->id,
            'title' => 'Giảm 200k khi thanh toán VNPay',
            'discount_amount' => 200000,
        ]);
    }

    public function test_payment_method_gift_does_not_apply_to_other_payment_methods(): void
    {
        $phone = $this->createProductWithVariant('Pixel 10 Pro', 25000000, 10);

        ProductGift::query()->create([
            'product_id' => null,
            'title' => 'Ưu đãi chỉ cho MoMo',
            'payment_method' => 'momo',
            'min_order_amount' => 5000000,
            'gift_discount_amount' => 150000,
            'is_active' => true,
        ]);

        $user = $this->createUser('codonly@example.test', '0902000003');
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create(['product_variant_id' => $phone['variant']->id, 'quantity' => 1]);

        $order = app(OrderService::class)->placeOrder($user, [
            'receiver_name' => $user->name,
            'receiver_phone' => $user->phone,
            'province' => 'Tỉnh Khánh Hòa',
            'district' => 'Nha Trang',
            'ward' => 'Phường Lộc Thọ',
            'street_address' => '123 Lê Lợi',
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
        ]);

        $this->assertEquals(0.0, (float) $order->discount_amount);
        $this->assertSame(0, OrderGift::query()->where('order_id', $order->id)->count());
    }

    public function test_admin_can_manage_product_bundles_and_gifts(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $adminRole = Role::query()->where('name', 'admin')->first();
        $admin = User::query()->create([
            'name' => 'Admin Promo',
            'email' => 'admin_promo@example.test',
            'phone' => '0902000099',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'role_id' => $adminRole?->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $phone = $this->createProductWithVariant('iPhone 17 Pro', 32000000, 10);
        $charger = $this->createProductWithVariant('Củ sạc 30W', 600000, 10);

        $this->actingAs($admin)
            ->get(route('admin.product-promotions.index'))
            ->assertOk()
            ->assertSee('Combo mua kèm');

        $this->actingAs($admin)
            ->post(route('admin.product-promotions.bundles.store'), [
                'product_id' => $phone['product']->id,
                'bundled_product_id' => $charger['product']->id,
                'discount_type' => 'percent',
                'discount_value' => 15,
                'max_quantity' => 1,
                'label' => 'Mua kèm giảm 15%',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.product-promotions.index'));

        $bundle = ProductBundle::query()->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.product-promotions.bundles.toggle', $bundle))
            ->assertRedirect(route('admin.product-promotions.index'));
        $this->assertFalse($bundle->fresh()->is_active);

        $this->actingAs($admin)
            ->post(route('admin.product-promotions.gifts.store'), [
                'product_id' => $phone['product']->id,
                'title' => 'Tặng kính cường lực',
                'badge_text' => 'Quà tặng',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.product-promotions.index'));

        $gift = ProductGift::query()->firstOrFail();
        $this->assertDatabaseHas('product_gifts', ['id' => $gift->id, 'title' => 'Tặng kính cường lực']);

        $this->actingAs($admin)
            ->put(route('admin.product-promotions.gifts.update', $gift), [
                'title' => 'Tặng kính cường lực cao cấp',
                'badge_text' => 'Quà tặng',
                'min_order_amount' => 0,
                'gift_discount_amount' => 50000,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.product-promotions.index'));
        $this->assertDatabaseHas('product_gifts', [
            'id' => $gift->id,
            'title' => 'Tặng kính cường lực cao cấp',
            'gift_discount_amount' => 50000,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.product-promotions.bundles.destroy', $bundle))
            ->assertRedirect(route('admin.product-promotions.index'));
        $this->actingAs($admin)
            ->delete(route('admin.product-promotions.gifts.destroy', $gift))
            ->assertRedirect(route('admin.product-promotions.index'));

        $this->assertSame(0, ProductBundle::query()->count());
        $this->assertSame(0, ProductGift::query()->count());
    }

    /**
     * @return array{product: Product, variant: ProductVariant}
     */
    private function createProductWithVariant(string $name, float $price, int $stock): array
    {
        $product = Product::query()->create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name' => $name,
            'slug' => str($name)->slug()->append('-', uniqid())->toString(),
            'sku_master' => 'SKU-'.strtoupper(uniqid()),
            'base_price' => $price,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'VAR-'.strtoupper(uniqid()),
            'color_name' => 'Đen',
            'price' => $price,
            'stock_quantity' => $stock,
            'low_stock_threshold' => 1,
            'is_active' => true,
        ]);

        $defaultBranch = Branch::query()->active()->orderByDesc('is_default')->first();
        if ($defaultBranch !== null) {
            BranchInventory::query()->create([
                'branch_id' => $defaultBranch->id,
                'product_variant_id' => $variant->id,
                'stock_quantity' => $stock,
                'low_stock_threshold' => 1,
            ]);
        }

        return ['product' => $product, 'variant' => $variant];
    }

    private function createUser(string $email, string $phone): User
    {
        return User::query()->create([
            'name' => 'User '.$phone,
            'email' => $email,
            'phone' => $phone,
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }
}
