<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Services\AtomicStockService;
use App\Services\OrderService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class ProductStockSyncAndConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $adminRole = Role::query()->where('name', 'admin')->first();

        $this->admin = User::query()->create([
            'name' => 'Admin Stock Test',
            'email' => 'admin_stock_sync_test@smarttech.vn',
            'phone' => '0909888777',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'role_id' => $adminRole?->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_admin_product_update_reconciles_multi_branch_inventory_and_invalidates_all_branch_redis_keys(): void
    {
        config(['inventory.atomic_stock_enabled' => true]);

        $mainBranch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $subBranch = Branch::query()->create([
            'code' => 'CN-SUB-SYNC',
            'name' => 'Chi nhánh Phụ Sync Test',
            'phone' => '02583888111',
            'province' => 'Tỉnh Khánh Hòa',
            'district' => 'Cam Ranh',
            'ward' => 'Phường Cam Lộc',
            'street_address' => '100 Hùng Vương',
            'is_active' => true,
            'is_default' => false,
            'sort_order' => 2,
        ]);

        [$product, $variant] = $this->createProductWithSplitStock($mainBranch, 5, $subBranch, 4);

        $service = app(AtomicStockService::class);
        $expectedKeys = [
            $service->stockKey($variant->id, null),
            $service->stockKey($variant->id, $mainBranch->id),
            $service->stockKey($variant->id, $subBranch->id),
        ];

        $redisConnection = Mockery::mock();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->withArgs(function (string $script, int $numKeys, string ...$keys) use ($service, $expectedKeys): bool {
                if ($script !== $service->invalidateLuaScript() || $numKeys !== count($expectedKeys)) {
                    return false;
                }

                foreach ($expectedKeys as $expectedKey) {
                    if (! in_array($expectedKey, $keys, true)) {
                        return false;
                    }
                }

                return true;
            })
            ->andReturn(count($expectedKeys));

        Redis::shouldReceive('connection')
            ->once()
            ->with('default')
            ->andReturn($redisConnection);

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), $this->updatePayload($product, $variant, 1))
            ->assertRedirect(route('admin.products.edit', $product));

        $variant->refresh();

        $this->assertSame(1, (int) $variant->stock_quantity);
        $this->assertDatabaseHas('branch_inventories', [
            'branch_id' => $mainBranch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 1,
        ]);
        $this->assertDatabaseHas('branch_inventories', [
            'branch_id' => $subBranch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 0,
        ]);
    }

    public function test_two_customers_competing_for_last_stock_after_admin_edit_only_allows_one_order_and_final_stock_is_zero(): void
    {
        Mail::fake();
        config(['inventory.atomic_stock_enabled' => false]);

        $mainBranch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $subBranch = Branch::query()->create([
            'code' => 'CN-SUB-COMPETE',
            'name' => 'Chi nhánh Phụ Tranh Mua',
            'phone' => '02583888222',
            'province' => 'Tỉnh Khánh Hòa',
            'district' => 'Ninh Hòa',
            'ward' => 'Phường Ninh Hiệp',
            'street_address' => '200 Trần Quý Cáp',
            'is_active' => true,
            'is_default' => false,
            'sort_order' => 2,
        ]);

        [$product, $variant] = $this->createProductWithSplitStock($mainBranch, 5, $subBranch, 4);

        // Admin edits product stock from 9 down to 1.
        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), $this->updatePayload($product, $variant, 1))
            ->assertRedirect(route('admin.products.edit', $product));

        $customerA = User::factory()->create();
        $customerB = User::factory()->create();

        // Both customers add qty = 1 to their carts while stock = 1.
        $cartA = Cart::query()->create(['user_id' => $customerA->id]);
        $cartA->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $cartB = Cart::query()->create(['user_id' => $customerB->id]);
        $cartB->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $orderService = app(OrderService::class);

        // Customer A checks out first -> succeeds.
        $orderA = $orderService->placeOrder($customerA, $this->checkoutPayload($mainBranch->id));
        $this->assertNotNull($orderA->id);

        $variant->refresh();
        $this->assertSame(0, (int) $variant->stock_quantity);
        $this->assertSame(0, (int) BranchInventory::query()->where('product_variant_id', $variant->id)->sum('stock_quantity'));

        // Customer B checks out second -> must fail cleanly, final stock remains 0 (never reverts to 8).
        try {
            $orderService->placeOrder($customerB, $this->checkoutPayload($mainBranch->id));
            $this->fail('Expected ValidationException when second customer orders out-of-stock variant.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }

        $variant->refresh();
        $this->assertSame(0, (int) $variant->stock_quantity);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(0, (int) BranchInventory::query()->where('product_variant_id', $variant->id)->sum('stock_quantity'));
    }

    public function test_store_pickup_reserves_atomic_stock_from_pickup_branch(): void
    {
        Mail::fake();
        config(['inventory.atomic_stock_enabled' => true]);

        $mainBranch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $pickupBranch = Branch::query()->create([
            'code' => 'CN-PICKUP-SYNC',
            'name' => 'Chi nhánh Nhận Tại Cửa Hàng',
            'phone' => '02583888333',
            'province' => 'Tỉnh Khánh Hòa',
            'district' => 'Nha Trang',
            'ward' => 'Phường Vĩnh Hải',
            'street_address' => '55 Điện Biên Phủ',
            'is_active' => true,
            'is_default' => false,
            'sort_order' => 2,
        ]);

        [$product, $variant] = $this->createProductWithSplitStock($mainBranch, 5, $pickupBranch, 3);

        $customer = User::factory()->create();
        $cart = Cart::query()->create(['user_id' => $customer->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $service = app(AtomicStockService::class);
        $pickupBranchKey = $service->stockKey($variant->id, $pickupBranch->id);
        $ttl = (int) config('inventory.ttl_seconds', 3600);

        $redisConnection = Mockery::mock();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->reserveLuaScript(), 1, $pickupBranchKey, $ttl, 1)
            ->andReturn([1, 0, 0]);

        Redis::shouldReceive('connection')
            ->once()
            ->with('default')
            ->andReturn($redisConnection);

        $order = app(OrderService::class)->placeOrder($customer, [
            'receiver_name' => 'Nguyen Van Pickup',
            'receiver_phone' => '0901234568',
            'fulfillment_type' => 'store_pickup',
            'pickup_branch_id' => $pickupBranch->id,
            'payment_method' => 'cod',
        ]);

        $this->assertSame($pickupBranch->id, $order->branch_id);
        $this->assertDatabaseHas('branch_inventories', [
            'branch_id' => $pickupBranch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 2,
        ]);
        $this->assertDatabaseHas('branch_inventories', [
            'branch_id' => $mainBranch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 5,
        ]);
    }

    /**
     * @return array{0: Product, 1: ProductVariant}
     */
    private function createProductWithSplitStock(Branch $mainBranch, int $mainStock, Branch $subBranch, int $subStock): array
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Laptop Sync Stock Test',
            'sku_master' => 'LAPTOP-SYNC-'.uniqid(),
            'base_price' => 20000000,
            'sale_price' => 18000000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'LAPTOP-SYNC-VAR-'.uniqid(),
            'color_name' => 'Đen',
            'color_hex' => '#111111',
            'price' => 20000000,
            'sale_price' => 18000000,
            'stock_quantity' => $mainStock + $subStock,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);

        BranchInventory::query()->create([
            'branch_id' => $mainBranch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => $mainStock,
            'low_stock_threshold' => 2,
        ]);

        BranchInventory::query()->create([
            'branch_id' => $subBranch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => $subStock,
            'low_stock_threshold' => 2,
        ]);

        return [$product, $variant];
    }

    /**
     * @return array<string, mixed>
     */
    private function updatePayload(Product $product, ProductVariant $variant, int $stockQuantity): array
    {
        return [
            'name' => $product->name,
            'slug' => $product->slug,
            'sku_master' => $product->sku_master,
            'category_id' => $product->category_id,
            'brand_id' => $product->brand_id,
            'base_price' => 20000000,
            'sale_price' => 18000000,
            'warranty_months' => 12,
            'total_sold' => 0,
            'is_active' => '1',
            'variants' => [
                [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'color_name' => $variant->color_name,
                    'color_hex' => $variant->color_hex,
                    'ram' => '16GB',
                    'storage' => '512GB',
                    'price' => 20000000,
                    'sale_price' => 18000000,
                    'stock_quantity' => $stockQuantity,
                    'low_stock_threshold' => 2,
                    'is_active' => '1',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutPayload(int $branchId): array
    {
        return [
            'receiver_name' => 'Nguyen Van Test',
            'receiver_phone' => '0901234567',
            'province' => 'Tỉnh Khánh Hòa',
            'district' => 'Nha Trang',
            'ward' => 'Phường Bắc Nha Trang',
            'street_address' => '02 Nguyễn Đình Chiểu',
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
            'branch_id' => $branchId,
        ];
    }
}
