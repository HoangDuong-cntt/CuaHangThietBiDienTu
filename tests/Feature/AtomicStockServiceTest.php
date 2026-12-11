<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\AtomicStockService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class AtomicStockServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_lua_reserve_sorts_multi_sku_keys_and_returns_reservation_when_redis_approves(): void
    {
        config(['inventory.atomic_stock_enabled' => true]);

        $branch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $firstVariant = $this->createVariantWithBranchStock($branch, stock: 5);
        $secondVariant = $this->createVariantWithBranchStock($branch, stock: 8);

        $service = app(AtomicStockService::class);
        $expectedKeyOne = $service->stockKey($firstVariant->id, $branch->id);
        $expectedKeyTwo = $service->stockKey($secondVariant->id, $branch->id);
        $ttl = (int) config('inventory.ttl_seconds', 3600);

        $redisConnection = Mockery::mock();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with(
                $service->reserveLuaScript(),
                2,
                $expectedKeyOne,
                $expectedKeyTwo,
                $ttl,
                1,
                2,
            )
            ->andReturn([1, 0, 0]);

        Redis::shouldReceive('connection')
            ->once()
            ->with('default')
            ->andReturn($redisConnection);

        $reservation = $service->reserve([
            ['variant' => $secondVariant, 'quantity' => 2],
            ['variant' => $firstVariant, 'quantity' => 1],
        ], $branch);

        $this->assertTrue($reservation['reserved']);
        $this->assertSame($branch->id, $reservation['branch_id']);
        $this->assertCount(2, $reservation['items']);
        $this->assertSame($firstVariant->id, $reservation['items'][0]['variant_id']);
        $this->assertSame($secondVariant->id, $reservation['items'][1]['variant_id']);
    }

    public function test_lua_reserve_warms_up_cold_cache_using_nx_from_database_and_retries(): void
    {
        config(['inventory.atomic_stock_enabled' => true]);

        $branch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $variant = $this->createVariantWithBranchStock($branch, stock: 4);

        $service = app(AtomicStockService::class);
        $stockKey = $service->stockKey($variant->id, $branch->id);
        $ttl = (int) config('inventory.ttl_seconds', 3600);

        $redisConnection = Mockery::mock();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->reserveLuaScript(), 1, $stockKey, $ttl, 2)
            ->andReturn([-1, 1, 0])
            ->ordered();

        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->warmupLuaScript(), 1, $stockKey, $ttl, 4)
            ->andReturn(1)
            ->ordered();

        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->reserveLuaScript(), 1, $stockKey, $ttl, 2)
            ->andReturn([1, 0, 0])
            ->ordered();

        Redis::shouldReceive('connection')
            ->once()
            ->with('default')
            ->andReturn($redisConnection);

        $reservation = $service->reserve([
            ['variant' => $variant, 'quantity' => 2],
        ], $branch);

        $this->assertTrue($reservation['reserved']);
        $this->assertSame(2, $reservation['items'][0]['quantity']);
    }

    public function test_order_service_rejects_oversell_in_redis_lua_before_creating_order(): void
    {
        config(['inventory.atomic_stock_enabled' => true]);

        $branch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $variant = $this->createVariantWithBranchStock($branch, stock: 1);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $service = app(AtomicStockService::class);
        $stockKey = $service->stockKey($variant->id, $branch->id);
        $ttl = (int) config('inventory.ttl_seconds', 3600);

        $redisConnection = Mockery::mock();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->reserveLuaScript(), 1, $stockKey, $ttl, 1)
            ->andReturn([0, 1, 0]);

        Redis::shouldReceive('connection')
            ->once()
            ->with('default')
            ->andReturn($redisConnection);

        $orderService = app(OrderService::class);

        try {
            $orderService->placeOrder($user, $this->checkoutPayload($branch->id));
            $this->fail('Expected ValidationException when Redis Lua rejects insufficient stock.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('branch_id', $e->errors());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('branch_inventories', [
            'branch_id' => $branch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 1,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
    }

    public function test_order_service_releases_redis_reservation_when_coupon_fails_inside_db_transaction(): void
    {
        config(['inventory.atomic_stock_enabled' => true]);

        $branch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $variant = $this->createVariantWithBranchStock($branch, stock: 5);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        Coupon::query()->create([
            'code' => 'EXPIRED50',
            'discount_type' => 'fixed_amount',
            'discount_value' => 50000,
            'min_order_amount' => 100000,
            'usage_limit' => 5,
            'usage_limit_per_user' => 1,
            'used_count' => 0,
            'starts_at' => now()->subDays(5),
            'expires_at' => now()->subDay(),
            'is_active' => true,
        ]);

        $service = app(AtomicStockService::class);
        $stockKey = $service->stockKey($variant->id, $branch->id);
        $ttl = (int) config('inventory.ttl_seconds', 3600);

        $redisConnection = Mockery::mock();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->reserveLuaScript(), 1, $stockKey, $ttl, 2)
            ->andReturn([1, 0, 0])
            ->ordered();

        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->releaseLuaScript(), 1, $stockKey, $ttl, 2)
            ->andReturn(1)
            ->ordered();

        Redis::shouldReceive('connection')
            ->twice()
            ->with('default')
            ->andReturn($redisConnection);

        $orderService = app(OrderService::class);

        try {
            $orderService->placeOrder($user, $this->checkoutPayload($branch->id, 'EXPIRED50'));
            $this->fail('Expected ValidationException due to expired coupon.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('branch_inventories', [
            'branch_id' => $branch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 5,
        ]);
    }

    public function test_order_service_invalidates_stale_redis_key_when_db_stock_is_lower_than_cache(): void
    {
        config(['inventory.atomic_stock_enabled' => true]);

        $branch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $variant = $this->createVariantWithBranchStock($branch, stock: 1);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $service = app(AtomicStockService::class);
        $stockKey = $service->stockKey($variant->id, $branch->id);
        $ttl = (int) config('inventory.ttl_seconds', 3600);

        $redisConnection = Mockery::mock();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->reserveLuaScript(), 1, $stockKey, $ttl, 2)
            ->andReturn([1, 0, 0])
            ->ordered();

        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->invalidateLuaScript(), 1, $stockKey)
            ->andReturn(1)
            ->ordered();

        Redis::shouldReceive('connection')
            ->twice()
            ->with('default')
            ->andReturn($redisConnection);

        $orderService = app(OrderService::class);

        try {
            $orderService->placeOrder($user, $this->checkoutPayload($branch->id));
            $this->fail('Expected ValidationException when DB stock cannot satisfy quantity.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cart', $e->errors());
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_service_gracefully_falls_back_to_database_row_lock_when_redis_is_unreachable(): void
    {
        config(['inventory.atomic_stock_enabled' => true]);

        $branch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $variant = $this->createVariantWithBranchStock($branch, stock: 3);
        $user = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        Redis::shouldReceive('connection')
            ->once()
            ->with('default')
            ->andThrow(new \RuntimeException('Redis server unavailable'));

        $order = app(OrderService::class)->placeOrder($user, $this->checkoutPayload($branch->id));

        $this->assertSame($branch->id, $order->branch_id);
        $this->assertDatabaseHas('branch_inventories', [
            'branch_id' => $branch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 1,
        ]);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock_quantity' => 1,
        ]);
    }

    public function test_admin_order_cancel_and_branch_inventory_update_sync_redis_keys(): void
    {
        config(['inventory.atomic_stock_enabled' => true]);
        Mail::fake();

        $branch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $variant = $this->createVariantWithBranchStock($branch, stock: 5);
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'branch_id' => $branch->id,
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ]);
        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'quantity' => 2,
            'unit_price' => 12000000,
            'total_price' => 24000000,
        ]);

        $service = app(AtomicStockService::class);
        $branchKey = $service->stockKey($variant->id, $branch->id);
        $variantKey = $service->stockKey($variant->id, null);
        $ttl = (int) config('inventory.ttl_seconds', 3600);

        $redisConnection = Mockery::mock();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->releaseLuaScript(), 2, $branchKey, $variantKey, $ttl, 2, 2)
            ->andReturn(1)
            ->ordered();

        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->invalidateLuaScript(), 2, $branchKey, $variantKey)
            ->andReturn(2)
            ->ordered();

        Redis::shouldReceive('connection')
            ->twice()
            ->with('default')
            ->andReturn($redisConnection);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status.update', $order->order_code), [
                'status' => 'cancelled',
                'cancel_reason' => 'Khách yêu cầu hủy',
            ])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $this->actingAs($admin)
            ->put(route('admin.branches.inventory.update', $branch), [
                'stocks' => [
                    $variant->id => 12,
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('branch_inventories', [
            'branch_id' => $branch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 12,
        ]);
    }

    private function createVariantWithBranchStock(Branch $branch, int $stock): ProductVariant
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'MacBook Pro Flash Sale',
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 12000000,
            'stock_quantity' => $stock,
            'is_active' => true,
        ]);

        BranchInventory::query()->create([
            'branch_id' => $branch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => $stock,
            'low_stock_threshold' => 2,
        ]);

        return $variant;
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutPayload(int $branchId, ?string $couponCode = null): array
    {
        return array_filter([
            'receiver_name' => 'Nguyen Van A',
            'receiver_phone' => '0901234567',
            'province' => 'Tỉnh Khánh Hòa',
            'district' => 'Nha Trang',
            'ward' => 'Phường Bắc Nha Trang',
            'street_address' => '02 Nguyễn Đình Chiểu',
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
            'branch_id' => $branchId,
            'coupon_code' => $couponCode,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
