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
use App\Models\User;
use App\Services\CampaignPricingService;
use App\Services\CartService;
use App\Services\HomepageMarketingService;
use App\Services\OrderService;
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

        // 1. Trang chủ formatCampaignProduct hiển thị giá 16.000.000 đ (giảm 20% từ 20.000.000 đ)
        $formatted = app(HomepageMarketingService::class)->formatCampaignProduct($campaignItem->fresh(['product.images', 'product.variants', 'product.brand', 'product.category', 'campaign']));
        $this->assertTrue($formatted['is_on_sale']);
        $this->assertTrue($formatted['has_campaign_deal']);
        $this->assertSame(20, $formatted['discount_percent']);
        $this->assertSame('16.000.000 đ', $formatted['price_formatted']);
        $this->assertSame('20.000.000 đ', $formatted['base_price_formatted']);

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

    public function test_rule_1a_and_3a_never_exceeds_regular_price_and_preserves_variant_price_delta_for_fixed_price(): void
    {
        [$product, $variant128] = $this->createProductWithVariant(basePrice: 20000000, salePrice: 18000000);
        $variant256 = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-256-'.uniqid(),
            'color_name' => 'Đen',
            'storage' => '256GB',
            'price' => 23000000,
            'sale_price' => null,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $campaign = MarketingCampaign::create([
            'name' => 'Giờ Vàng Giá Sốc',
            'slug' => 'gio-vang-gia-soc',
            'theme_color' => 'rose',
            'starts_at' => now()->subHour(),
            'expires_at' => now()->addHour(),
            'is_active' => true,
            'sort_order' => 1,
        ]);

        // Đặt giá cố định 17tr trên sản phẩm gốc 20tr -> mức giảm delta = 3tr
        $campaignItem = MarketingCampaignProduct::create([
            'campaign_id' => $campaign->id,
            'product_id' => $product->id,
            'discount_type' => MarketingCampaign::DISCOUNT_FIXED_PRICE,
            'discount_value' => 17000000,
            'stock_limit' => 10,
            'sold_count' => 0,
            'sort_order' => 1,
        ]);

        $pricingService = app(CampaignPricingService::class);
        $deal128 = $pricingService->resolveForVariant($variant128, $campaignItem, false);
        $deal256 = $pricingService->resolveForVariant($variant256, $campaignItem, false);

        // Bản 128GB: 20tr - 3tr = 17tr (< sale_price 18tr)
        $this->assertSame(17000000.0, $deal128['final_price']);
        // Bản 256GB (Quy tắc 3A): 23tr - 3tr = 20tr
        $this->assertSame(20000000.0, $deal256['final_price']);

        // Quy tắc 1A: Nếu đặt giảm 5% trên giá gốc 20tr (= 19tr > sale_price 18tr) -> không được đắt hơn 18tr
        $campaignItem->update([
            'discount_type' => MarketingCampaign::DISCOUNT_PERCENT,
            'discount_value' => 5,
        ]);
        $dealSmall = $pricingService->resolveForVariant($variant128, $campaignItem->fresh('campaign'), false);
        $this->assertSame(18000000.0, $dealSmall['final_price']);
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
