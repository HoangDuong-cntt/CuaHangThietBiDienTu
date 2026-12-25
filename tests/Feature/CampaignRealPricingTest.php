<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignProduct;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Services\CampaignPricingService;
use App\Services\CartService;
use App\Services\HomepageMarketingService;
use App\Services\OrderService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class CampaignRealPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_without_static_sale_price_gets_real_hot_sale_price_across_home_detail_cart_and_checkout(): void
    {
        [$product, $variant] = $this->createProductWithVariant(basePrice: 20000000, salePrice: null);

        $campaign = MarketingCampaign::create([
            'name' => 'Flash Sale Cuối Tuần',
            'slug' => 'flash-sale-cuoi-tuan',
            'badge_text' => 'FLASH SALE',
            'theme_color' => 'rose',
            'default_discount_type' => MarketingCampaign::DISCOUNT_PERCENT,
            'default_discount_value' => 20,
            'starts_at' => now()->subHour(),
            'expires_at' => now()->addHours(5),
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $campaignItem = MarketingCampaignProduct::create([
            'campaign_id' => $campaign->id,
            'product_id' => $product->id,
            'promo_badge' => 'GIẢM 20%',
            'stock_limit' => 5,
            'sold_count' => 0,
            'sort_order' => 1,
        ]);

        // 1. Trang chủ formatCampaignProduct hiển thị giá 16.000.000 đ (giảm 20% từ giá hiện tại 20.000.000 đ)
        $formatted = app(HomepageMarketingService::class)->formatCampaignProduct($campaignItem->fresh(['product.images', 'product.variants', 'product.brand', 'product.category', 'campaign']));
        $this->assertTrue($formatted['is_on_sale']);
        $this->assertTrue($formatted['has_campaign_deal']);
        $this->assertSame(20, $formatted['discount_percent']);
        $this->assertSame('16.000.000 đ', $formatted['price_formatted']);
        $this->assertSame('20.000.000 đ', $formatted['base_price_formatted']);

        // 1b. Trang Cửa hàng (/shop) hiển thị đồng nhất giá Hot Sale 16.000.000 đ & badge HOT SALE -20%
        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSee('HOT SALE -20%')
            ->assertSee('16.000.000 đ');

        // 2. Trang chi tiết sản phẩm hiển thị banner Hot Sale & giá 16.000.000₫
        $detailResponse = $this->get(route('products.show', $product->slug));
        $detailResponse->assertOk();
        $detailResponse->assertSee('Flash Sale Cuối Tuần');
        $detailResponse->assertSee('16.000.000₫');

        // 3. Giỏ hàng tính đúng unit_price = 16.000.000
        $user = User::factory()->create(['is_active' => true]);
        $cart = Cart::create(['user_id' => $user->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $cartRequest = Request::create('/cart', 'GET');
        $cartRequest->setLaravelSession($this->app['session.store']);
        $cartRequest->setUserResolver(static fn () => $user);
        $cartSummary = app(CartService::class)->summary($cartRequest);
        $this->assertSame('16000000.00', $cartSummary['subtotal']);

        // 4. Đặt hàng tính đúng giá 16.000.000 và trừ 1 suất Hot Sale
        $order = app(OrderService::class)->placeOrder($user, [
            'receiver_name' => 'Khách Hot Sale',
            'receiver_phone' => '0901234567',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Bến Nghé',
            'street_address' => '123 Lê Lợi',
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
            'fulfillment_type' => 'delivery',
        ]);

        $this->assertSame('16000000.00', (string) $order->subtotal);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'marketing_campaign_product_id' => $campaignItem->id,
            'campaign_quantity' => 1,
            'unit_price' => '16000000.00',
            'total_price' => '16000000.00',
        ]);
        $this->assertSame(1, (int) $campaignItem->fresh()->sold_count);
    }

    public function test_hot_sale_discounts_directly_on_current_price_and_preserves_variant_delta_for_fixed_price(): void
    {
        // Sản phẩm đang có giá niêm yết 20tr, giá bán hiện tại 18tr
        [$product, $variant128] = $this->createProductWithVariant(basePrice: 20000000, salePrice: 18000000);
        $variant256 = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-256-'.uniqid(),
            'color_name' => 'Đen',
            'storage' => '256GB',
            'price' => 23000000,
            'sale_price' => 21000000, // giá bán hiện tại 21tr
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $campaign = MarketingCampaign::create([
            'name' => 'Giờ Vàng Giá Sốc',
            'slug' => 'gio-vang-gia-soc',
            'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
            'theme_color' => 'rose',
            'starts_at' => now()->subHour(),
            'expires_at' => now()->addHour(),
            'is_active' => true,
            'sort_order' => 1,
        ]);

        // 1. Giảm 10% trực tiếp trên giá hiện tại 18tr -> 16.2tr (gạch ngang 18tr, không phải 20tr)
        $campaignItem = MarketingCampaignProduct::create([
            'campaign_id' => $campaign->id,
            'product_id' => $product->id,
            'discount_type' => MarketingCampaign::DISCOUNT_PERCENT,
            'discount_value' => 10,
            'stock_limit' => 10,
            'sold_count' => 0,
            'sort_order' => 1,
        ]);

        $pricingService = app(CampaignPricingService::class);
        $productDeal = $pricingService->resolveForProduct($product, $campaignItem, false);
        $this->assertTrue($productDeal['has_campaign_deal']);
        $this->assertSame(18000000.0, $productDeal['original_price']);
        $this->assertSame(16200000.0, $productDeal['final_price']);
        $this->assertSame(10, $productDeal['discount_percent']);

        // Giảm 5% trên giá hiện tại 18tr -> 17.1tr (vẫn giảm thực sự từ giá hiện tại, khác quy tắc cũ)
        $campaignItem->update([
            'discount_type' => MarketingCampaign::DISCOUNT_PERCENT,
            'discount_value' => 5,
        ]);
        $dealSmall = $pricingService->resolveForVariant($variant128, $campaignItem->fresh('campaign'), false);
        $this->assertTrue($dealSmall['has_campaign_deal']);
        $this->assertSame(18000000.0, $dealSmall['original_price']);
        $this->assertSame(17100000.0, $dealSmall['final_price']);
        $this->assertSame(5, $dealSmall['discount_percent']);

        // 2. Quy tắc 3A (Giá cố định): đặt 16tr trên giá hiện tại sản phẩm 18tr -> delta = 2tr
        $campaignItem->update([
            'discount_type' => MarketingCampaign::DISCOUNT_FIXED_PRICE,
            'discount_value' => 16000000,
        ]);
        $freshItem = $campaignItem->fresh('campaign');
        $deal128 = $pricingService->resolveForVariant($variant128, $freshItem, false);
        $deal256 = $pricingService->resolveForVariant($variant256, $freshItem, false);

        // Bản 128GB: 18tr - 2tr = 16tr
        $this->assertSame(16000000.0, $deal128['final_price']);
        $this->assertSame(18000000.0, $deal128['original_price']);
        // Bản 256GB (Quy tắc 3A giữ chênh lệch): 21tr - 2tr = 19tr
        $this->assertSame(19000000.0, $deal256['final_price']);
        $this->assertSame(21000000.0, $deal256['original_price']);

        // Trang chi tiết sản phẩm hiển thị giá Hot Sale 16.000.000₫ và gạch ngang giá hiện tại 18.000.000₫
        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('16.000.000₫')
            ->assertSee('18.000.000₫');
    }

    public function test_admin_sync_products_requires_real_discount_for_hot_sale_campaigns(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        [$product] = $this->createProductWithVariant(basePrice: 20000000, salePrice: 18000000);

        $campaign = MarketingCampaign::create([
            'name' => 'Hot Sale Chưa Giảm',
            'slug' => 'hot-sale-chua-giam',
            'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
            'theme_color' => 'rose',
            'starts_at' => now()->subHour(),
            'expires_at' => now()->addHour(),
            'is_active' => true,
            'sort_order' => 1,
        ]);

        // 1. Không có giảm mặc định chiến dịch & không có giảm riêng sản phẩm -> bị chặn (422 / session error)
        $this->actingAs($admin)
            ->from(route('admin.marketing.campaigns.index'))
            ->put(route('admin.marketing.campaigns.products.sync', $campaign), [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'promo_badge' => 'HOT DEAL',
                        'stock_limit' => 10,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.marketing.campaigns.index'))
            ->assertSessionHasErrors('items');

        // 2. Giá cố định >= giá hiện tại (18tr) -> bị chặn
        $this->actingAs($admin)
            ->from(route('admin.marketing.campaigns.index'))
            ->put(route('admin.marketing.campaigns.products.sync', $campaign), [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'discount_type' => MarketingCampaign::DISCOUNT_FIXED_PRICE,
                        'discount_value' => 18500000,
                        'stock_limit' => 10,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.marketing.campaigns.index'))
            ->assertSessionHasErrors('items');

        // 3. Có mức giảm hợp lệ (giảm 10% trên giá hiện tại 18tr) -> lưu thành công
        $this->actingAs($admin)
            ->put(route('admin.marketing.campaigns.products.sync', $campaign), [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'discount_type' => MarketingCampaign::DISCOUNT_PERCENT,
                        'discount_value' => 10,
                        'stock_limit' => 10,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.marketing.campaigns.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('marketing_campaign_products', [
            'campaign_id' => $campaign->id,
            'product_id' => $product->id,
            'discount_type' => MarketingCampaign::DISCOUNT_PERCENT,
        ]);
    }

    public function test_rule_2a_mixed_pricing_when_quantity_exceeds_remaining_hot_sale_slots_and_reverts_when_sold_out(): void
    {
        [$product, $variant] = $this->createProductWithVariant(basePrice: 20000000, salePrice: null);

        $campaign = MarketingCampaign::create([
            'name' => 'Deal Giới Hạn Suất',
            'slug' => 'deal-gioi-han-suat',
            'theme_color' => 'amber',
            'starts_at' => now()->subHour(),
            'expires_at' => now()->addHour(),
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $campaignItem = MarketingCampaignProduct::create([
            'campaign_id' => $campaign->id,
            'product_id' => $product->id,
            'discount_type' => MarketingCampaign::DISCOUNT_FIXED_AMOUNT,
            'discount_value' => 4000000, // Còn 16tr
            'stock_limit' => 1,
            'sold_count' => 0,
            'sort_order' => 1,
        ]);

        $user = User::factory()->create(['is_active' => true]);
        $cart = Cart::create(['user_id' => $user->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 3, // Chỉ còn 1 suất Hot Sale -> 1*16tr + 2*20tr = 56tr
        ]);

        $order = app(OrderService::class)->placeOrder($user, [
            'receiver_name' => 'Khách Mua 3 Máy',
            'receiver_phone' => '0901234567',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Bến Nghé',
            'street_address' => '123 Lê Lợi',
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
            'fulfillment_type' => 'delivery',
        ]);

        $this->assertSame('56000000.00', (string) $order->subtotal);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'campaign_quantity' => 1,
            'total_price' => '56000000.00',
        ]);
        $this->assertSame(1, (int) $campaignItem->fresh()->sold_count);

        // Sau khi hết suất -> sản phẩm tự quay về giá thường 20tr
        $afterSoldOut = app(CampaignPricingService::class)->resolveForVariant($variant, null, true);
        $this->assertFalse($afterSoldOut['has_campaign_deal']);
        $this->assertSame(20000000.0, $afterSoldOut['final_price']);
    }

    public function test_cart_blocks_adding_or_updating_beyond_remaining_hot_sale_slots_with_validation_message(): void
    {
        [$product, $variant128] = $this->createProductWithVariant(basePrice: 20000000, salePrice: null);
        $variant256 = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'VAR-256-'.uniqid(),
            'color_name' => 'Đen',
            'storage' => '256GB',
            'price' => 23000000,
            'stock_quantity' => 20,
            'is_active' => true,
        ]);

        $campaign = MarketingCampaign::create([
            'name' => 'Deal Giới Hạn 1 Suất',
            'slug' => 'deal-gioi-han-1-suat',
            'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
            'theme_color' => 'rose',
            'starts_at' => now()->subHour(),
            'expires_at' => now()->addHour(),
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $campaignItem = MarketingCampaignProduct::create([
            'campaign_id' => $campaign->id,
            'product_id' => $product->id,
            'discount_type' => MarketingCampaign::DISCOUNT_FIXED_AMOUNT,
            'discount_value' => 3000000,
            'stock_limit' => 1,
            'sold_count' => 0,
            'sort_order' => 1,
        ]);

        // 1. Khách vãng lai thêm cái thứ 1 -> thành công, cái thứ 2 -> báo lỗi 422
        $this->postJson(route('cart.add'), ['variant_id' => $variant128->id, 'quantity' => 1])
            ->assertOk()
            ->assertJsonPath('cart_count', 1);

        $this->postJson(route('cart.add'), ['variant_id' => $variant128->id, 'quantity' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantity');

        // 2. Khách đã đăng nhập thêm 1 cái -> OK; bấm thêm cái 2 / tăng lên 2 / thêm biến thể khác cùng SP -> 422
        $this->flushSession();
        $user = User::factory()->create(['is_active' => true]);
        $this->actingAs($user)
            ->postJson(route('cart.add'), ['variant_id' => $variant128->id, 'quantity' => 1])
            ->assertOk()
            ->assertJsonPath('cart_count', 1);

        $this->actingAs($user)
            ->postJson(route('cart.add'), ['variant_id' => $variant128->id, 'quantity' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantity');

        $this->actingAs($user)
            ->postJson(route('cart.add'), ['variant_id' => $variant256->id, 'quantity' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantity');

        $this->actingAs($user)
            ->patchJson(route('cart.items.update', $variant128->id), ['quantity' => 3])
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantity');

        $this->assertDatabaseHas('cart_items', [
            'product_variant_id' => $variant128->id,
            'quantity' => 1,
        ]);

        // 3. Khi suất Hot Sale đã bán hết (sold_count = stock_limit), sản phẩm quay về giá thường và mua được số lượng nhiều
        $campaignItem->update(['sold_count' => 1]);
        $this->actingAs($user)
            ->patchJson(route('cart.items.update', $variant128->id), ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('cart_count', 3);
    }

    /**
     * @return array{0: Product, 1: ProductVariant}
     */
    private function createProductWithVariant(float $basePrice, ?float $salePrice): array
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();

        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'SmartTech Phone '.uniqid(),
            'slug' => 'smarttech-phone-'.uniqid(),
            'sku_master' => 'ST-'.uniqid(),
            'base_price' => $basePrice,
            'sale_price' => $salePrice,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'VAR-'.uniqid(),
            'color_name' => 'Titan',
            'storage' => '128GB',
            'price' => $basePrice,
            'sale_price' => $salePrice,
            'stock_quantity' => 20,
            'is_active' => true,
        ]);

        foreach (Branch::query()->active()->get() as $branch) {
            BranchInventory::query()->updateOrCreate(
                [
                    'branch_id' => $branch->id,
                    'product_variant_id' => $variant->id,
                ],
                [
                    'stock_quantity' => 20,
                ]
            );
        }

        return [$product, $variant];
    }
}
