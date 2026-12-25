<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignProduct;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\UsedDeviceUnit;
use App\Models\User;
use App\Services\AtomicStockService;
use App\Services\LoyaltyLedgerService;
use App\Services\OrderInventoryReservationService;
use App\Services\OrderService;
use App\Services\PaymentSettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class ConcurrencyEdgeCasesTest extends TestCase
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

    public function test_two_users_buying_last_two_items_without_branch_only_one_succeeds(): void
    {
        Branch::query()->update(['is_active' => false]);
        $variant = $this->createProductVariant(price: 10000000, stock: 2, seedDefaultBranch: false);
        $userA = $this->createUser('a@example.test', '0901000001');
        $userB = $this->createUser('b@example.test', '0901000002');

        $this->addToCart($userA, $variant, 2);
        $this->addToCart($userB, $variant, 2);

        $orderService = app(OrderService::class);
        $orderA = $orderService->placeOrder($userA, $this->checkoutPayload($userA));

        $this->assertSame('pending', $orderA->status);
        $this->assertSame(0, $variant->fresh()->stock_quantity);

        try {
            $orderService->placeOrder($userB, $this->checkoutPayload($userB));
            $this->fail('Người thứ 2 không được phép mua vượt tồn kho.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('chỉ còn 0', (string) ($e->errors()['cart'][0] ?? ''));
        }

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(0, $variant->fresh()->stock_quantity);
    }

    public function test_two_users_buying_last_two_items_at_branch_only_one_succeeds(): void
    {
        $branch = $this->createBranch('CN-TEST-1');
        $variant = $this->createProductVariant(price: 10000000, stock: 2, seedDefaultBranch: false);
        BranchInventory::query()->create([
            'branch_id' => $branch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 2,
            'low_stock_threshold' => 1,
        ]);

        $userA = $this->createUser('ba@example.test', '0901000011');
        $userB = $this->createUser('bb@example.test', '0901000012');

        $this->addToCart($userA, $variant, 2);
        $this->addToCart($userB, $variant, 2);

        $orderService = app(OrderService::class);
        $payload = ['branch_id' => $branch->id];
        $orderService->placeOrder($userA, $this->checkoutPayload($userA, $payload));

        $this->assertSame(0, BranchInventory::query()->where('branch_id', $branch->id)->where('product_variant_id', $variant->id)->value('stock_quantity'));
        $this->assertSame(0, $variant->fresh()->stock_quantity);

        try {
            $orderService->placeOrder($userB, $this->checkoutPayload($userB, $payload));
            $this->fail('Người thứ 2 không được mua vượt tồn kho chi nhánh.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cart', $e->errors());
        }

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(0, $variant->fresh()->stock_quantity);
    }

    public function test_multiple_cart_lines_sharing_same_variant_cannot_oversell(): void
    {
        Branch::query()->update(['is_active' => false]);
        $variant = $this->createProductVariant(price: 5000000, stock: 2, seedDefaultBranch: false);
        $user = $this->createUser('dup@example.test', '0901000021');
        $cart = Cart::query()->create(['user_id' => $user->id]);

        // Two separate rows for the same variant totaling 3 > stock 2
        $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 2]);
        $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

        try {
            app(OrderService::class)->placeOrder($user, $this->checkoutPayload($user));
            $this->fail('Giỏ hàng có tổng số lượng > tồn kho phải bị chặn.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('chỉ còn 2', (string) ($e->errors()['cart'][0] ?? ''));
        }

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(2, $variant->fresh()->stock_quantity);
    }

    public function test_hot_sale_with_two_remaining_slots_gives_sale_to_first_and_regular_price_to_second(): void
    {
        $variant = $this->createProductVariant(price: 12000000, stock: 10);
        $campaign = MarketingCampaign::query()->create([
            'name' => 'Hot Sale Test',
            'slug' => 'hot-sale-test-'.uniqid(),
            'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
            'default_discount_type' => MarketingCampaign::DISCOUNT_FIXED_AMOUNT,
            'default_discount_value' => 2000000,
            'is_active' => true,
            'schedule_mode' => 'auto',
            'starts_at' => now()->subHour(),
            'expires_at' => now()->addHour(),
        ]);

        $campaignProduct = MarketingCampaignProduct::query()->create([
            'campaign_id' => $campaign->id,
            'product_id' => $variant->product_id,
            'stock_limit' => 2,
            'sold_count' => 0,
            'sort_order' => 1,
        ]);

        $userA = $this->createUser('sa@example.test', '0901000031');
        $userB = $this->createUser('sb@example.test', '0901000032');

        $this->addToCart($userA, $variant, 2);
        $this->addToCart($userB, $variant, 2);

        $orderService = app(OrderService::class);
        $orderA = $orderService->placeOrder($userA, $this->checkoutPayload($userA));
        $orderB = $orderService->placeOrder($userB, $this->checkoutPayload($userB));

        $this->assertSame(2, $campaignProduct->fresh()->sold_count);
        $this->assertEquals(20000000.0, (float) $orderA->subtotal);
        $this->assertEquals(24000000.0, (float) $orderB->subtotal);
    }

    public function test_coupon_with_single_global_usage_allows_only_one_user(): void
    {
        $variant = $this->createProductVariant(price: 2000000, stock: 10);
        $coupon = Coupon::query()->create([
            'code' => 'ONLYONE',
            'discount_type' => 'fixed_amount',
            'discount_value' => 200000,
            'min_order_amount' => 500000,
            'usage_limit' => 1,
            'usage_limit_per_user' => 1,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $userA = $this->createUser('ca@example.test', '0901000041');
        $userB = $this->createUser('cb@example.test', '0901000042');

        $this->addToCart($userA, $variant, 1);
        $this->addToCart($userB, $variant, 1);

        $orderService = app(OrderService::class);
        $orderService->placeOrder($userA, $this->checkoutPayload($userA, ['coupon_code' => 'ONLYONE']));

        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(1, CouponUsage::query()->where('coupon_id', $coupon->id)->count());

        try {
            $orderService->placeOrder($userB, $this->checkoutPayload($userB, ['coupon_code' => 'ONLYONE']));
            $this->fail('Voucher hết lượt toàn hệ thống phải bị từ chối.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }

        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(1, CouponUsage::query()->where('coupon_id', $coupon->id)->count());
    }

    public function test_coupon_per_user_limit_blocks_second_order_by_same_user(): void
    {
        $variant = $this->createProductVariant(price: 2000000, stock: 10);
        $coupon = Coupon::query()->create([
            'code' => 'PERUSER1',
            'discount_type' => 'fixed_amount',
            'discount_value' => 100000,
            'min_order_amount' => 500000,
            'usage_limit' => 10,
            'usage_limit_per_user' => 1,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $user = $this->createUser('pu@example.test', '0901000051');
        $orderService = app(OrderService::class);

        $this->addToCart($user, $variant, 1);
        $orderService->placeOrder($user, $this->checkoutPayload($user, ['coupon_code' => 'PERUSER1']));

        $this->addToCart($user, $variant, 1);

        try {
            $orderService->placeOrder($user, $this->checkoutPayload($user, ['coupon_code' => 'PERUSER1']));
            $this->fail('Cùng 1 người dùng không được vượt usage_limit_per_user.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('hết số lần cho phép', (string) ($e->errors()['coupon_code'][0] ?? ''));
        }

        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_releasing_order_twice_only_rolls_back_coupon_and_stock_once(): void
    {
        $variant = $this->createProductVariant(price: 2000000, stock: 5);
        $coupon = Coupon::query()->create([
            'code' => 'IDEMPOTENT1',
            'discount_type' => 'fixed_amount',
            'discount_value' => 100000,
            'min_order_amount' => 500000,
            'usage_limit' => 5,
            'usage_limit_per_user' => 1,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $user = $this->createUser('rel@example.test', '0901000061');
        $this->addToCart($user, $variant, 2);

        $order = app(OrderService::class)->placeOrder($user, $this->checkoutPayload($user, ['coupon_code' => 'IDEMPOTENT1']));

        $reservationService = app(OrderInventoryReservationService::class);
        $this->assertTrue($reservationService->release($order));
        $this->assertFalse($reservationService->release($order));

        $this->assertSame(5, $variant->fresh()->stock_quantity);
        $this->assertSame(0, $coupon->fresh()->used_count);
        $this->assertSame(0, CouponUsage::query()->where('coupon_id', $coupon->id)->count());
    }

    public function test_expire_if_overdue_calls_redis_restore_after_commit(): void
    {
        $variant = $this->createProductVariant(price: 5000000, stock: 3);
        $user = $this->createUser('exp@example.test', '0901000071');
        $this->addToCart($user, $variant, 2);

        $order = app(OrderService::class)->placeOrder($user, $this->checkoutPayload($user, ['payment_method' => 'vnpay']));
        $order->forceFill(['inventory_reservation_expires_at' => now()->subMinutes(5)])->save();

        $atomicStockMock = Mockery::mock(AtomicStockService::class);
        $atomicStockMock->shouldReceive('restoreOrderStock')
            ->once()
            ->withArgs(fn (Order $restoredOrder): bool => (int) $restoredOrder->id === (int) $order->id);
        $this->app->instance(AtomicStockService::class, $atomicStockMock);

        $expired = app(OrderInventoryReservationService::class)->expireIfOverdue($order);

        $this->assertTrue($expired);
        $this->assertSame(3, $variant->fresh()->stock_quantity);
        $this->assertSame('released', $order->fresh()->inventory_reservation_status);
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_two_users_buying_same_used_imei_unit_only_one_locks_it(): void
    {
        $branch = $this->createBranch('CN-LIKENEW');
        $variant = $this->createProductVariant(price: 20000000, stock: 0);
        $unit = UsedDeviceUnit::query()->create([
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'branch_id' => $branch->id,
            'imei' => '356789012345678',
            'cosmetic_grade' => '99%',
            'battery_health_percent' => 96,
            'origin_market' => 'VN/A',
            'selling_price' => 15000000,
            'warranty_months' => 6,
            'status' => UsedDeviceUnit::STATUS_AVAILABLE,
            'is_published' => true,
        ]);

        $userA = $this->createUser('ua@example.test', '0901000081');
        $userB = $this->createUser('ub@example.test', '0901000082');

        Cart::query()->create(['user_id' => $userA->id])->items()->create([
            'product_variant_id' => $variant->id,
            'used_device_unit_id' => $unit->id,
            'quantity' => 1,
        ]);
        Cart::query()->create(['user_id' => $userB->id])->items()->create([
            'product_variant_id' => $variant->id,
            'used_device_unit_id' => $unit->id,
            'quantity' => 1,
        ]);

        $orderService = app(OrderService::class);
        $orderA = $orderService->placeOrder($userA, $this->checkoutPayload($userA));

        $this->assertSame(UsedDeviceUnit::STATUS_LOCKED, $unit->fresh()->status);
        $this->assertSame($orderA->id, $unit->fresh()->locked_by_order_id);

        try {
            $orderService->placeOrder($userB, $this->checkoutPayload($userB));
            $this->fail('Máy Like New đã bị giữ không thể được đặt bởi người khác.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('vừa được khách hàng khác giữ', (string) ($e->errors()['cart'][0] ?? ''));
        }
    }

    public function test_double_submit_checkout_by_same_user_creates_only_one_order(): void
    {
        $variant = $this->createProductVariant(price: 3000000, stock: 10);
        $user = $this->createUser('dbl@example.test', '0901000091');
        $this->addToCart($user, $variant, 1);

        $orderService = app(OrderService::class);
        $orderService->placeOrder($user, $this->checkoutPayload($user));

        try {
            $orderService->placeOrder($user, $this->checkoutPayload($user));
            $this->fail('Lần submit thứ 2 phải bị từ chối vì giỏ hàng đã được xóa.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Giỏ hàng đang trống', (string) ($e->errors()['cart'][0] ?? ''));
        }

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(9, $variant->fresh()->stock_quantity);
    }

    public function test_late_payment_after_reservation_expiry_marks_refund_pending(): void
    {
        $variant = $this->createProductVariant(price: 4000000, stock: 2);
        $user = $this->createUser('late@example.test', '0901000101');
        $this->addToCart($user, $variant, 2);

        $order = app(OrderService::class)->placeOrder($user, $this->checkoutPayload($user, ['payment_method' => 'vnpay']));
        $transaction = $order->paymentTransactions()->firstOrFail();

        $order->forceFill(['inventory_reservation_expires_at' => now()->subMinutes(10)])->save();

        $settled = app(PaymentSettlementService::class)->markPaid($transaction->id, ['code' => '00'], 'Thanh toán trễ');

        $this->assertNotNull($settled);
        $this->assertSame('cancelled', $settled->fresh()->status);
        $this->assertSame('refund_pending', $settled->fresh()->payment_status);
        $this->assertSame('released', $settled->fresh()->inventory_reservation_status);
        $this->assertSame(2, $variant->fresh()->stock_quantity);
    }

    public function test_duplicate_payment_webhook_is_idempotent_and_flags_second_transaction(): void
    {
        $variant = $this->createProductVariant(price: 4000000, stock: 2);
        $user = $this->createUser('wh@example.test', '0901000111');
        $this->addToCart($user, $variant, 1);

        $order = app(OrderService::class)->placeOrder($user, $this->checkoutPayload($user, ['payment_method' => 'vnpay']));
        $tx1 = $order->paymentTransactions()->firstOrFail();
        $settlement = app(PaymentSettlementService::class);

        $settlement->markPaid($tx1->id, ['vnp_ResponseCode' => '00'], 'Thanh toán lần 1');
        $settlement->markPaid($tx1->id, ['vnp_ResponseCode' => '00'], 'Webhook bắn lại');

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(1, $order->statusHistories()->where('status', 'confirmed')->count());

        $tx2 = $order->paymentTransactions()->create([
            'transaction_ref' => 'PAYDUP00000000000001',
            'gateway' => 'vnpay',
            'amount' => $order->total_amount,
            'status' => 'pending',
        ]);

        $settlement->markPaid($tx2->id, ['vnp_ResponseCode' => '00'], 'Thanh toán trùng');

        $this->assertTrue((bool) ($tx2->fresh()->gateway_response['duplicate_payment'] ?? false));
    }

    public function test_loyalty_refund_on_order_release_is_idempotent(): void
    {
        $variant = $this->createProductVariant(price: 1000000, stock: 5);
        $user = $this->createUser('ly@example.test', '0901000121');

        $ledger = app(LoyaltyLedgerService::class);
        $ledger->awardAvailable($user, 500, 'seed:test:ly', null, 'Thưởng test');

        $this->addToCart($user, $variant, 1);
        $order = app(OrderService::class)->placeOrder($user, $this->checkoutPayload($user, ['points_to_use' => 100]));

        $this->assertSame(400, $user->loyaltyMembership()->value('available_points'));

        $reservationService = app(OrderInventoryReservationService::class);
        $reservationService->release($order);
        $reservationService->release($order);

        $this->assertSame(500, $user->loyaltyMembership()->value('available_points'));
    }

    private function createProductVariant(float $price, int $stock, bool $seedDefaultBranch = true): ProductVariant
    {
        $product = Product::query()->create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name' => 'Sản phẩm test '.uniqid(),
            'slug' => 'san-pham-test-'.uniqid(),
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

        if ($seedDefaultBranch && $stock > 0) {
            $defaultBranch = Branch::query()->active()->orderByDesc('is_default')->first();
            if ($defaultBranch !== null) {
                BranchInventory::query()->create([
                    'branch_id' => $defaultBranch->id,
                    'product_variant_id' => $variant->id,
                    'stock_quantity' => $stock,
                    'low_stock_threshold' => 1,
                ]);
            }
        }

        return $variant;
    }

    private function createBranch(string $code): Branch
    {
        return Branch::query()->create([
            'code' => $code,
            'name' => 'Chi nhánh '.$code,
            'phone' => '02583888999',
            'province' => 'Tỉnh Khánh Hòa',
            'district' => 'Nha Trang',
            'ward' => 'Phường Lộc Thọ',
            'street_address' => '10 Trần Phú',
            'is_active' => true,
            'is_default' => false,
            'sort_order' => 1,
        ]);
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

    private function addToCart(User $user, ProductVariant $variant, int $qty): void
    {
        $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => $qty,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function checkoutPayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'receiver_name' => $user->name,
            'receiver_phone' => $user->phone,
            'province' => 'Tỉnh Khánh Hòa',
            'district' => 'Nha Trang',
            'ward' => 'Phường Lộc Thọ',
            'street_address' => '123 Lê Lợi',
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
        ], $overrides);
    }
}
