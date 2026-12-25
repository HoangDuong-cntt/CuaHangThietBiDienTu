<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Services\AtomicCouponService;
use App\Services\CouponService;
use App\Services\OrderService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class CouponQuotaSyncAndConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $adminRole = Role::query()->where('name', 'admin')->first();

        $this->admin = User::query()->create([
            'name' => 'Admin Coupon Test',
            'email' => 'admin_coupon_sync@smarttech.vn',
            'phone' => '0909777666',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'role_id' => $adminRole?->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_admin_updating_coupon_invalidates_redis_quota_key(): void
    {
        config(['inventory.atomic_coupon_enabled' => true]);

        $coupon = Coupon::query()->create([
            'code' => 'LIMIT10SYNC',
            'discount_type' => 'fixed_amount',
            'discount_value' => 100000,
            'min_order_amount' => 500000,
            'usage_limit' => 10,
            'usage_limit_per_user' => 1,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $service = app(AtomicCouponService::class);
        $quotaKey = $service->quotaKey($coupon->id);

        $redisConnection = Mockery::mock();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->invalidateLuaScript(), 1, $quotaKey)
            ->andReturn(1);

        Redis::shouldReceive('connection')
            ->once()
            ->with('default')
            ->andReturn($redisConnection);

        $this->actingAs($this->admin)
            ->put(route('admin.coupons.update', $coupon->id), [
                'code' => 'LIMIT10SYNC',
                'discount_type' => 'fixed_amount',
                'discount_value' => 100000,
                'min_order_amount' => 500000,
                'usage_limit' => 1,
                'usage_limit_per_user' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.coupons.index'));

        $this->assertSame(1, (int) $coupon->fresh()->usage_limit);
    }

    public function test_two_customers_applying_last_voucher_only_allows_one_order_to_succeed(): void
    {
        Mail::fake();
        config(['inventory.atomic_coupon_enabled' => false]);

        $branch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $variant = $this->createVariantWithBranchStock($branch, stock: 10);

        $coupon = Coupon::query()->create([
            'code' => 'LASTONE1',
            'discount_type' => 'fixed_amount',
            'discount_value' => 200000,
            'min_order_amount' => 1000000,
            'usage_limit' => 1,
            'usage_limit_per_user' => 1,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $customerA = User::factory()->create();
        $customerB = User::factory()->create();

        // Both customers add product & apply coupon while remaining quota = 1.
        $cartA = Cart::query()->create(['user_id' => $customerA->id]);
        $cartA->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

        $cartB = Cart::query()->create(['user_id' => $customerB->id]);
        $cartB->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

        $this->actingAs($customerA)
            ->post(route('checkout.coupon.apply'), ['coupon_code' => $coupon->code])
            ->assertSessionHas('checkout.coupon_code', $coupon->code);

        $this->actingAs($customerB)
            ->post(route('checkout.coupon.apply'), ['coupon_code' => $coupon->code])
            ->assertSessionHas('checkout.coupon_code', $coupon->code);

        // Customer A places order (passing A's session coupon_code) -> succeeds and consumes the only voucher slot.
        $this->actingAs($customerA)
            ->withSession(['checkout.coupon_code' => $coupon->code])
            ->post(route('checkout.store'), $this->checkoutPayload($branch->id))
            ->assertRedirect();

        $this->assertDatabaseHas('coupons', [
            'id' => $coupon->id,
            'used_count' => 1,
        ]);
        $this->assertSame(1, CouponUsage::query()->where('coupon_id', $coupon->id)->count());

        // Customer B submits checkout (carrying B's separate session coupon_code) -> must be rejected cleanly, no 2nd order created.
        $this->actingAs($customerB)
            ->withSession(['checkout.coupon_code' => $coupon->code])
            ->post(route('checkout.store'), $this->checkoutPayload($branch->id))
            ->assertSessionHasErrors('coupon_code');

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, (int) $coupon->fresh()->used_count);
        $this->assertSame(1, CouponUsage::query()->where('coupon_id', $coupon->id)->count());
    }

    public function test_redis_atomic_coupon_gate_blocks_second_request_and_releases_when_transaction_fails(): void
    {
        Mail::fake();
        config([
            'inventory.atomic_stock_enabled' => false,
            'inventory.atomic_coupon_enabled' => true,
        ]);

        $branch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $variant = $this->createVariantWithBranchStock($branch, stock: 0);

        $coupon = Coupon::query()->create([
            'code' => 'REDISGATE1',
            'discount_type' => 'fixed_amount',
            'discount_value' => 150000,
            'min_order_amount' => 1000000,
            'usage_limit' => 1,
            'usage_limit_per_user' => 1,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $customerA = User::factory()->create();
        $cartA = Cart::query()->create(['user_id' => $customerA->id]);
        $cartA->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

        $customerB = User::factory()->create();
        $cartB = Cart::query()->create(['user_id' => $customerB->id]);
        $cartB->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

        $service = app(AtomicCouponService::class);
        $key = $service->quotaKey($coupon->id);
        $ttl = $service->ttlSeconds();

        // Scenario A: Customer A reserves Redis slot -> DB fails (out of stock) -> Redis slot is released.
        $redisConnection = Mockery::mock();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->reserveLuaScript(), 1, $key, $ttl)
            ->andReturn([-1, 0])
            ->ordered();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->warmupLuaScript(), 1, $key, $ttl, 1)
            ->andReturn(1)
            ->ordered();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->reserveLuaScript(), 1, $key, $ttl)
            ->andReturn([1, 0])
            ->ordered();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->releaseLuaScript(), 1, $key, $ttl)
            ->andReturn(1)
            ->ordered();

        // Scenario B: Customer B hits exhausted Redis key -> blocked before DB transaction.
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->reserveLuaScript(), 1, $key, $ttl)
            ->andReturn([0, 0])
            ->ordered();

        Redis::shouldReceive('connection')
            ->times(3)
            ->with('default')
            ->andReturn($redisConnection);

        $orderService = app(OrderService::class);

        try {
            $orderService->placeOrder($customerA, $this->checkoutPayload($branch->id, $coupon->code));
            $this->fail('Expected ValidationException due to 0 product stock.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cart', $e->errors());
        }

        try {
            $orderService->placeOrder($customerB, $this->checkoutPayload($branch->id, $coupon->code));
            $this->fail('Expected ValidationException when Redis coupon gate reports 0 quota.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }

        $this->assertSame(0, (int) $coupon->fresh()->used_count);
    }

    public function test_cancelling_order_rolls_back_only_that_orders_coupon_usage_and_restores_quota_idempotently(): void
    {
        Mail::fake();
        config(['inventory.atomic_coupon_enabled' => false]);

        $branch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $variant = $this->createVariantWithBranchStock($branch, stock: 10);

        $coupon = Coupon::query()->create([
            'code' => 'ROLLBACK2',
            'discount_type' => 'fixed_amount',
            'discount_value' => 100000,
            'min_order_amount' => 1000000,
            'usage_limit' => 2,
            'usage_limit_per_user' => 2,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $customerA = User::factory()->create();
        $customerB = User::factory()->create();
        $orderService = app(OrderService::class);

        // Customer A uses coupon twice on Order 1 and Order 2.
        $cart1 = Cart::query()->create(['user_id' => $customerA->id]);
        $cart1->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);
        $order1 = $orderService->placeOrder($customerA, $this->checkoutPayload($branch->id, $coupon->code));

        $cart1->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);
        $order2 = $orderService->placeOrder($customerA, $this->checkoutPayload($branch->id, $coupon->code));

        $this->assertSame(2, (int) $coupon->fresh()->used_count);
        $this->assertSame(2, CouponUsage::query()->where('coupon_id', $coupon->id)->count());

        // Admin cancels Order 2 -> only Order 2 usage is removed; Order 1 usage stays intact!
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status.update', $order2->order_code), [
                'status' => 'cancelled',
                'cancel_reason' => 'Khách đổi ý đơn thứ 2',
            ])
            ->assertRedirect(route('admin.orders.show', $order2->order_code));

        $this->assertSame(1, (int) $coupon->fresh()->used_count);
        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id,
            'user_id' => $customerA->id,
            'order_id' => $order1->id,
        ]);
        $this->assertDatabaseMissing('coupon_usages', [
            'order_id' => $order2->id,
        ]);

        // Re-running rollback on the same cancelled order must be idempotent.
        app(CouponService::class)->rollbackCoupon($order2);
        $this->assertSame(1, (int) $coupon->fresh()->used_count);

        // Freed slot allows Customer B to use the coupon now.
        $cartB = Cart::query()->create(['user_id' => $customerB->id]);
        $cartB->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);
        $orderB = $orderService->placeOrder($customerB, $this->checkoutPayload($branch->id, $coupon->code));

        $this->assertSame($coupon->id, $orderB->coupon_id);
        $this->assertSame(2, (int) $coupon->fresh()->used_count);
    }

    private function createVariantWithBranchStock(Branch $branch, int $stock): ProductVariant
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'MacBook Coupon Sync Test',
            'is_active' => true,
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 20000000,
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
            'receiver_name' => 'Nguyen Van Voucher',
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
