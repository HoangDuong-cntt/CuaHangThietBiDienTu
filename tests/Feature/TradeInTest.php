<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\TradeInDevice;
use App\Models\TradeInRequest;
use App\Models\User;
use App\Services\TradeInPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TradeInTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    private User $warehouseUser;

    private User $customerUser;

    private Product $targetProduct;

    private TradeInDevice $tradeInDevice;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $manageTradeIn = Permission::firstOrCreate(
            ['name' => 'manage_trade_in'],
            [
                'group_name' => 'Tiếp thị',
                'description' => 'Quản lý bảng giá và duyệt phiếu thu cũ đổi mới',
            ]
        );

        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin']);
        $adminRole->permissions()->syncWithoutDetaching([$manageTradeIn->id]);

        $warehouseRole = Role::firstOrCreate(['name' => 'warehouse_staff'], ['display_name' => 'Kho']);

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'email' => 'admin-tradein@smarttech.local',
            'is_active' => true,
        ]);

        $this->warehouseUser = User::factory()->create([
            'role' => 'staff',
            'role_id' => $warehouseRole->id,
            'email' => 'warehouse-tradein@smarttech.local',
            'is_active' => true,
        ]);

        $this->customerUser = User::factory()->create([
            'role' => 'customer',
            'email' => 'customer-tradein@smarttech.local',
            'phone' => '0912345678',
            'is_active' => true,
        ]);

        $category = Category::create([
            'name' => 'Điện thoại',
            'slug' => 'dien-thoai',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $this->targetProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'iPhone 16 Pro Max 256GB',
            'slug' => 'iphone-16-pro-max-256gb',
            'sku_master' => 'IP16PM-256',
            'base_price' => 34990000,
            'sale_price' => 32000000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $this->tradeInDevice = TradeInDevice::create([
            'category_id' => $category->id,
            'model_name' => 'iPhone 15 Pro Max',
            'storage_variant' => '256GB',
            'max_trade_in_price' => 20000000,
            'bonus_percent' => 10,
            'max_bonus_amount' => 1500000,
            'accept_non_working' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->branch = Branch::create([
            'code' => 'HCM-Q1',
            'name' => 'D&D Quận 1',
            'phone' => '02812345678',
            'province' => 'TP. Hồ Chí Minh',
            'ward' => 'Phường Bến Nghé',
            'street_address' => '123 Lê Lợi',
            'is_default' => true,
            'is_active' => true,
        ]);
    }

    public function test_pricing_service_calculates_grades_rounding_bonus_and_rejects_ineligible_devices(): void
    {
        $service = app(TradeInPricingService::class);

        // Grade 1 upgrade: 20M * 1.0 = 20M; bonus 10% = 2M capped at 1.5M => total 21.5M; pay diff 32M - 21.5M = 10.5M
        $quote = $service->evaluate($this->tradeInDevice, [
            'power' => 'perfect',
            'screen' => 'perfect',
            'body' => 'perfect',
            'accessories' => 'device_only',
            'no_lock' => true,
        ], TradeInRequest::MODE_UPGRADE, 32000000.0);

        $this->assertTrue($quote['eligible']);
        $this->assertSame('grade_1', $quote['condition_grade']);
        $this->assertSame(20000000.0, $quote['estimated_device_price']);
        $this->assertSame(1500000.0, $quote['estimated_bonus']);
        $this->assertSame(21500000.0, $quote['estimated_total']);
        $this->assertSame(10500000.0, $quote['estimated_pay_diff']);

        // Sell only => no bonus
        $sellOnly = $service->evaluate($this->tradeInDevice, [
            'power' => 'perfect',
            'screen' => 'light_scratch', // -8%
            'body' => 'light_wear',      // -5% => 0.87 * 20M = 17.4M
            'accessories' => 'device_only',
            'no_lock' => true,
        ], TradeInRequest::MODE_SELL_ONLY, 32000000.0);

        $this->assertTrue($sellOnly['eligible']);
        $this->assertSame('grade_2', $sellOnly['condition_grade']);
        $this->assertSame(17400000.0, $sellOnly['estimated_device_price']);
        $this->assertSame(0.0, $sellOnly['estimated_bonus']);

        // Locked device rejected
        $locked = $service->evaluate($this->tradeInDevice, [
            'power' => 'perfect',
            'screen' => 'perfect',
            'body' => 'perfect',
            'accessories' => 'device_only',
            'no_lock' => false,
        ]);
        $this->assertFalse($locked['eligible']);

        // Non-working rejected when device does not accept it
        $nonWorking = $service->evaluate($this->tradeInDevice, [
            'power' => 'non_working',
            'screen' => 'perfect',
            'body' => 'perfect',
            'accessories' => 'device_only',
            'no_lock' => true,
        ]);
        $this->assertFalse($nonWorking['eligible']);

        // Laptop profile deducts 5% when charger is missing (device_only) vs 0% with charger
        $laptopCat = Category::create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'is_visible' => true,
            'sort_order' => 2,
        ]);
        $laptopDevice = TradeInDevice::create([
            'category_id' => $laptopCat->id,
            'model_name' => 'MacBook Air M3',
            'storage_variant' => '16GB/256GB',
            'max_trade_in_price' => 20000000,
            'bonus_percent' => 10,
            'max_bonus_amount' => 2000000,
            'accept_non_working' => false,
            'is_active' => true,
        ]);

        $laptopWithCharger = $service->evaluate($laptopDevice, [
            'power' => 'perfect',
            'screen' => 'perfect',
            'body' => 'perfect',
            'accessories' => 'with_charger',
            'no_lock' => true,
        ], TradeInRequest::MODE_SELL_ONLY);
        $this->assertSame('laptop', $laptopWithCharger['profile']);
        $this->assertSame(20000000.0, $laptopWithCharger['estimated_device_price']);

        $laptopNoCharger = $service->evaluate($laptopDevice, [
            'power' => 'perfect',
            'screen' => 'perfect',
            'body' => 'perfect',
            'accessories' => 'device_only',
            'no_lock' => true,
        ], TradeInRequest::MODE_SELL_ONLY);
        $this->assertSame(19000000.0, $laptopNoCharger['estimated_device_price']);
    }

    public function test_guest_can_estimate_submit_and_lookup_trade_in_request(): void
    {
        $this->get(route('trade-in.index', ['target_product' => $this->targetProduct->id]))
            ->assertOk()
            ->assertSee('Thu Cũ Đổi Mới', false)
            ->assertSee('iPhone 15 Pro Max', false);

        $this->postJson(route('trade-in.estimate'), [
            'trade_in_device_id' => $this->tradeInDevice->id,
            'trade_mode' => 'upgrade',
            'target_product_id' => $this->targetProduct->id,
            'condition' => [
                'power' => 'perfect',
                'screen' => 'perfect',
                'body' => 'perfect',
                'accessories' => 'device_only',
                'no_lock' => true,
            ],
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('quote.estimated_total', 21500000);

        $this->getJson(route('trade-in.products.search', ['q' => 'IP16PM']))
            ->assertOk()
            ->assertJsonPath('products.0.id', $this->targetProduct->id);

        $response = $this->post(route('trade-in.store'), [
            'trade_in_device_id' => $this->tradeInDevice->id,
            'trade_mode' => 'upgrade',
            'target_product_id' => $this->targetProduct->id,
            'condition' => [
                'power' => 'perfect',
                'screen' => 'perfect',
                'body' => 'perfect',
                'accessories' => 'device_only',
                'no_lock' => '1',
            ],
            'customer_name' => 'Khách Vãng Lai',
            'customer_phone' => '0987654321',
            'branch_id' => $this->branch->id,
            'appointment_date' => now()->addDay()->toDateString(),
            'appointment_slot' => '09:00 - 12:00',
        ]);

        $created = TradeInRequest::query()->firstOrFail();
        $this->assertNull($created->user_id);
        $this->assertSame('21500000.00', (string) $created->estimated_total);

        $response->assertRedirect(route('trade-in.index', [
            'lookup_code' => $created->request_code,
            'lookup_phone' => '0987654321',
        ]));

        // Guest lookup works
        $this->get(route('trade-in.index', [
            'lookup_code' => $created->request_code,
            'lookup_phone' => '0987654321',
        ]))
            ->assertOk()
            ->assertSee($created->request_code, false);
    }

    public function test_admin_rbac_device_crud_appraisal_and_both_settlement_modes(): void
    {
        // Staff without manage_trade_in cannot access
        $this->actingAs($this->warehouseUser)
            ->get(route('admin.trade-in.requests.index'))
            ->assertForbidden();

        // Admin can add & toggle trade-in device
        $this->actingAs($this->adminUser)
            ->post(route('admin.trade-in.devices.store'), [
                'model_name' => 'Samsung Galaxy S24 Ultra',
                'storage_variant' => '256GB',
                'max_trade_in_price' => 19000000,
                'bonus_percent' => 10,
                'max_bonus_amount' => 2500000,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.trade-in.devices.index'));

        $this->assertDatabaseHas('trade_in_devices', [
            'model_name' => 'Samsung Galaxy S24 Ultra',
            'storage_variant' => '256GB',
        ]);

        // Logged-in customer submits request #1 (voucher settlement)
        $this->actingAs($this->customerUser)
            ->post(route('trade-in.store'), [
                'trade_in_device_id' => $this->tradeInDevice->id,
                'trade_mode' => 'upgrade',
                'target_product_id' => $this->targetProduct->id,
                'condition' => [
                    'power' => 'perfect',
                    'screen' => 'perfect',
                    'body' => 'perfect',
                    'accessories' => 'device_only',
                    'no_lock' => '1',
                ],
                'customer_name' => $this->customerUser->name,
                'customer_phone' => $this->customerUser->phone,
                'branch_id' => $this->branch->id,
            ])
            ->assertRedirect(route('customer.trade-in.index'));

        $req1 = TradeInRequest::query()->where('user_id', $this->customerUser->id)->firstOrFail();

        // Admin inspects & quotes final price
        $this->actingAs($this->adminUser)
            ->put(route('admin.trade-in.requests.update', $req1), [
                'status' => TradeInRequest::STATUS_INSPECTED,
                'final_device_price' => 19000000,
                'final_bonus' => 1500000,
                'settlement_method' => TradeInRequest::SETTLEMENT_VOUCHER,
                'inspection_note' => 'Pin 89%, viền đẹp.',
            ])
            ->assertRedirect(route('admin.trade-in.requests.show', $req1));

        // Customer accepts quote -> transitions to quote_accepted and hides accept/reject buttons
        $this->actingAs($this->customerUser)
            ->post(route('customer.trade-in.respond', $req1), ['action' => 'accept_quote'])
            ->assertRedirect(route('customer.trade-in.index'));

        $this->assertSame(TradeInRequest::STATUS_QUOTE_ACCEPTED, $req1->fresh()->status);
        $this->actingAs($this->customerUser)
            ->get(route('customer.trade-in.index'))
            ->assertOk()
            ->assertSee('Khách đã đồng ý giá', false)
            ->assertDontSee('Đồng ý giá chốt', false);

        // Admin syncs catalog into trade-in price list and uses inline quick price update
        $this->actingAs($this->adminUser)
            ->post(route('admin.trade-in.devices.sync-catalog'), [
                'trade_in_percent' => 70,
                'bonus_percent' => 10,
                'max_bonus_amount' => 2500000,
            ])
            ->assertRedirect(route('admin.trade-in.devices.index'));

        $syncedDevice = TradeInDevice::query()->where('model_name', $this->targetProduct->name)->firstOrFail();
        $this->assertSame('22400000.00', (string) $syncedDevice->max_trade_in_price);

        $this->actingAs($this->adminUser)
            ->patchJson(route('admin.trade-in.devices.quick-price', $syncedDevice), [
                'max_trade_in_price' => 23000000,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('max_trade_in_price', 23000000);

        // Admin completes with voucher -> issues single-use coupon & notifies customer
        $this->actingAs($this->adminUser)
            ->put(route('admin.trade-in.requests.update', $req1), [
                'status' => TradeInRequest::STATUS_COMPLETED,
                'final_device_price' => 19000000,
                'final_bonus' => 1500000,
                'settlement_method' => TradeInRequest::SETTLEMENT_VOUCHER,
            ])
            ->assertRedirect(route('admin.trade-in.requests.show', $req1));

        $req1->refresh()->load('issuedCoupon');
        $this->assertNotNull($req1->issuedCoupon);
        $this->assertSame(1, $req1->issuedCoupon->usage_limit);
        $this->assertSame('20500000.00', (string) $req1->issuedCoupon->discount_value);
        $this->assertSame(20500000.0, $req1->issuedCoupon->calculateDiscount(32000000.0));
        $this->assertSame(15000000.0, $req1->issuedCoupon->calculateDiscount(15000000.0));
        $this->assertGreaterThanOrEqual(2, $this->customerUser->notifications()->count());

        // Completed request cannot be edited or cancelled again
        $this->actingAs($this->adminUser)
            ->put(route('admin.trade-in.requests.update', $req1), [
                'status' => TradeInRequest::STATUS_CANCELLED,
            ])
            ->assertRedirect(route('admin.trade-in.requests.show', $req1))
            ->assertSessionHas('error');
        $this->assertSame(TradeInRequest::STATUS_COMPLETED, $req1->fresh()->status);

        // Updating a TradeInDevice without passing sort_order preserves its existing sort_order
        $this->tradeInDevice->update(['sort_order' => 7]);
        $this->actingAs($this->adminUser)
            ->put(route('admin.trade-in.devices.update', $this->tradeInDevice), [
                'model_name' => 'iPhone 15 Pro Max',
                'storage_variant' => '256GB',
                'max_trade_in_price' => 20500000,
                'bonus_percent' => 10,
                'max_bonus_amount' => 1500000,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.trade-in.devices.index'));
        $this->assertSame(7, $this->tradeInDevice->fresh()->sort_order);

        // Customer sees voucher code in account page AND header notification bell with unread count
        $this->actingAs($this->customerUser)
            ->get(route('customer.trade-in.index'))
            ->assertOk()
            ->assertSee($req1->issuedCoupon->code, false)
            ->assertSee('id="notif-menu-btn"', false)
            ->assertSee('id="header-notif-badge"', false)
            ->assertSee('Hoàn tất thu cũ đổi mới', false);

        // AJAX mark single notification read and mark all read
        $firstNotif = $this->customerUser->unreadNotifications()->firstOrFail();
        $this->actingAs($this->customerUser)
            ->patchJson(route('notifications.read', $firstNotif->id))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($this->customerUser)
            ->patchJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('unread_count', 0);

        // Request #2 completed with store_credit -> no coupon issued
        $this->actingAs($this->customerUser)
            ->post(route('trade-in.store'), [
                'custom_device_name' => 'MacBook Air M1 256GB',
                'trade_mode' => 'sell_only',
                'condition' => [
                    'power' => 'perfect',
                    'screen' => 'perfect',
                    'body' => 'light_wear',
                    'accessories' => 'device_only',
                    'no_lock' => '1',
                ],
                'customer_name' => $this->customerUser->name,
                'customer_phone' => $this->customerUser->phone,
            ])
            ->assertRedirect(route('customer.trade-in.index'));

        $req2 = TradeInRequest::query()->where('id', '!=', $req1->id)->firstOrFail();

        $this->actingAs($this->adminUser)
            ->put(route('admin.trade-in.requests.update', $req2), [
                'status' => TradeInRequest::STATUS_INSPECTED,
                'final_device_price' => 9500000,
                'final_bonus' => 0,
                'settlement_method' => TradeInRequest::SETTLEMENT_STORE_CREDIT,
                'branch_id' => '',
                'appointment_date' => '',
            ])
            ->assertRedirect(route('admin.trade-in.requests.show', $req2));

        $this->actingAs($this->adminUser)
            ->put(route('admin.trade-in.requests.update', $req2), [
                'status' => TradeInRequest::STATUS_COMPLETED,
                'final_device_price' => 9500000,
                'final_bonus' => 0,
                'settlement_method' => TradeInRequest::SETTLEMENT_STORE_CREDIT,
                'branch_id' => '',
                'appointment_date' => '',
            ])
            ->assertRedirect(route('admin.trade-in.requests.show', $req2));

        $req2->refresh();
        $this->assertSame(TradeInRequest::STATUS_COMPLETED, $req2->status);
        $this->assertNull($req2->branch_id);
        $this->assertNull($req2->issued_coupon_id);
        $this->assertSame('9500000.00', (string) $req2->final_total);
    }
}
