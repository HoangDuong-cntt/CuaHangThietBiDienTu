<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignProduct;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class HotSaleRealtimeSoldCountTest extends TestCase
{
    use RefreshDatabase;

    private function createHotSaleFixture(int $stockLimit = 10, int $initialSold = 4, int $variantStock = 20): array
    {
        $category = Category::query()->create([
            'name' => 'Điện thoại',
            'slug' => 'dien-thoai-'.uniqid(),
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'iPhone 16 Pro Max',
            'slug' => 'iphone-16-pro-max-'.uniqid(),
            'sku_master' => 'SKU-MASTER-'.uniqid(),
            'base_price' => 32000000,
            'sale_price' => 29990000,
            'total_sold' => 0,
            'is_active' => true,
        ]);

        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'IP16PM-'.uniqid(),
            'color' => 'Titan Sa Mạc',
            'storage' => '256GB',
            'price' => 29990000,
            'stock_quantity' => $variantStock,
            'is_active' => true,
        ]);

        if ($defaultBranch = Branch::query()->first()) {
            BranchInventory::query()->updateOrCreate(
                [
                    'branch_id' => $defaultBranch->id,
                    'product_variant_id' => $variant->id,
                ],
                ['stock_quantity' => $variantStock],
            );
        }

        $campaign = MarketingCampaign::query()->create([
            'name' => 'Hot Sale Cuối Tuần',
            'slug' => 'hot-sale-cuoi-tuan-'.uniqid(),
            'badge_text' => 'HOT SALE CUỐI TUẦN',
            'theme_color' => 'rose',
            'starts_at' => now()->subHour(),
            'expires_at' => now()->addHours(12),
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $campaignProduct = MarketingCampaignProduct::query()->create([
            'campaign_id' => $campaign->id,
            'product_id' => $product->id,
            'promo_badge' => 'GIÁ SỐC',
            'stock_limit' => $stockLimit,
            'sold_count' => $initialSold,
            'sort_order' => 1,
        ]);

        return [$product, $variant, $campaign, $campaignProduct];
    }

    private function placeOrderForUser(User $user, ProductVariant $variant, int $quantity): Order
    {
        $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);
        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
        ]);

        return app(OrderService::class)->placeOrder($user, [
            'receiver_name' => 'Nguyễn Văn A',
            'receiver_phone' => '0901234567',
            'province' => 'TP. Hồ Chí Minh',
            'district' => 'Quận 1',
            'ward' => 'Phường Bến Nghé',
            'street_address' => '123 Lê Lợi',
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
        ]);
    }

    public function test_placing_order_updates_hot_sale_sold_count_and_live_stats_api(): void
    {
        [$product, $variant, $campaign, $campaignProduct] = $this->createHotSaleFixture(stockLimit: 10, initialSold: 4);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $order = $this->placeOrderForUser($customer, $variant, 2);

        $campaignProduct->refresh();
        $product->refresh();

        $this->assertSame(6, (int) $campaignProduct->sold_count);
        $this->assertSame(2, (int) $product->total_sold);
        $this->assertSame($campaignProduct->id, (int) $order->items->first()->marketing_campaign_product_id);
        $this->assertSame(2, (int) $order->items->first()->campaign_quantity);

        $response = $this->getJson(route('api.campaigns.live-stats'));
        $response->assertOk()
            ->assertJsonPath("campaigns.{$campaign->id}.{$product->id}.sold_count", 6)
            ->assertJsonPath("campaigns.{$campaign->id}.{$product->id}.stock_limit", 10)
            ->assertJsonPath("campaigns.{$campaign->id}.{$product->id}.remaining_slots", 4)
            ->assertJsonPath("campaigns.{$campaign->id}.{$product->id}.sold_percentage", 60)
            ->assertJsonPath("campaigns.{$campaign->id}.{$product->id}.is_sold_out", false);
    }

    public function test_buying_more_than_remaining_slots_caps_sold_count_and_cancelling_restores_exact_slots(): void
    {
        Mail::fake();

        [$product, $variant, $campaign, $campaignProduct] = $this->createHotSaleFixture(stockLimit: 10, initialSold: 8);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        // Khách mua 3 nhưng chỉ còn 2 suất Hot Sale -> tiêu thụ đúng 2 suất (đạt 10/10)
        $order = $this->placeOrderForUser($customer, $variant, 3);

        $campaignProduct->refresh();
        $product->refresh();

        $this->assertSame(10, (int) $campaignProduct->sold_count);
        $this->assertSame(3, (int) $product->total_sold);
        $this->assertSame(2, (int) $order->items->first()->campaign_quantity);

        $this->getJson(route('api.campaigns.live-stats'))
            ->assertOk()
            ->assertJsonPath("campaigns.{$campaign->id}.{$product->id}.is_sold_out", true);

        // Khách hủy đơn -> hoàn đúng 2 suất (về lại 8/10) và hoàn 3 total_sold (về 0)
        $this->actingAs($customer)
            ->post(route('orders.cancel', $order->order_code), [
                'cancel_reason' => 'Đổi ý không mua nữa',
            ])
            ->assertRedirect();

        $campaignProduct->refresh();
        $product->refresh();

        $this->assertSame(8, (int) $campaignProduct->sold_count);
        $this->assertSame(0, (int) $product->total_sold);
    }

    public function test_admin_cancelling_order_restores_hot_sale_sold_count(): void
    {
        Mail::fake();

        [$product, $variant, $campaign, $campaignProduct] = $this->createHotSaleFixture(stockLimit: 10, initialSold: 5);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $adminRole = Role::query()->where('name', 'admin')->first();
        $admin = User::factory()->create([
            'role' => 'admin',
            'role_id' => $adminRole?->id,
            'is_active' => true,
        ]);

        $order = $this->placeOrderForUser($customer, $variant, 2);
        $this->assertSame(7, (int) $campaignProduct->fresh()->sold_count);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status.update', $order->order_code), [
                'status' => 'cancelled',
                'cancel_reason' => 'Khách yêu cầu hủy qua tổng đài',
                'version' => (int) $order->version,
            ])
            ->assertRedirect();

        $this->assertSame(5, (int) $campaignProduct->fresh()->sold_count);
        $this->assertSame(0, (int) $product->fresh()->total_sold);
    }
}
