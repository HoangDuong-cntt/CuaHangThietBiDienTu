<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchTransfer;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Device;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\TradeInRequest;
use App\Models\UsedDeviceQcReport;
use App\Models\UsedDeviceUnit;
use App\Models\User;
use App\Models\WarrantyPackage;
use App\Support\RbacMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LikeNewImeiCommerceTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;

    private Branch $branchB;

    private Product $phone;

    private ProductVariant $variant;

    private WarrantyPackage $vipPackage;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        RbacMatrix::sync();

        $this->branchA = Branch::query()->create([
            'code' => 'NT-MAIN',
            'name' => 'D&D Nha Trang',
            'phone' => '18006018',
            'province' => 'Tỉnh Khánh Hòa',
            'ward' => 'Phường Lộc Thọ',
            'street_address' => '02 Nguyễn Đình Chiểu',
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->branchB = Branch::query()->create([
            'code' => 'HCM-Q1',
            'name' => 'D&D Quận 1',
            'phone' => '18006019',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Bến Nghé',
            'street_address' => '128 Nguyễn Huệ',
            'is_default' => false,
            'is_active' => true,
        ]);

        $category = Category::query()->create([
            'name' => 'Điện thoại',
            'slug' => 'dien-thoai',
            'is_visible' => true,
        ]);

        $brand = Brand::query()->create([
            'name' => 'Apple',
            'slug' => 'apple',
            'is_visible' => true,
        ]);

        $this->phone = Product::query()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'iPhone 16 Pro Max',
            'slug' => 'iphone-16-pro-max',
            'sku_master' => 'IP16PM-MASTER',
            'base_price' => 34990000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $this->variant = ProductVariant::query()->create([
            'product_id' => $this->phone->id,
            'sku' => 'IP16PM-256-TI',
            'color_name' => 'Titan Tự Nhiên',
            'ram' => '8GB',
            'storage' => '256GB',
            'price' => 34990000,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        $this->vipPackage = WarrantyPackage::query()->create([
            'code' => 'VIP-12M',
            'name' => 'D&D VIP +6 tháng',
            'description' => '1 đổi 1 thêm 6 tháng',
            'extra_months' => 6,
            'price' => 790000,
            'applies_to' => 'like_new',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $this->admin = User::factory()->create([
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_intake_qc_publish_like_new_unit_and_import_from_completed_trade_in(): void
    {
        Storage::fake('public');

        // 1. Admin nhập máy mới theo IMEI kèm ảnh chụp thật
        $this->actingAs($this->admin)
            ->post(route('admin.used-devices.store'), [
                'product_variant_id' => $this->variant->id,
                'branch_id' => $this->branchA->id,
                'imei' => '358912098765432',
                'serial_number' => 'F2LZN981Q6X',
                'cosmetic_grade' => '99%',
                'battery_health_percent' => 97,
                'charge_cycles' => 45,
                'origin_market' => 'VN/A',
                'cost_price' => 23000000,
                'selling_price' => 27990000,
                'warranty_months' => 6,
                'status' => UsedDeviceUnit::STATUS_QC_PENDING,
                'photos' => [UploadedFile::fake()->image('real-front.jpg')],
            ])
            ->assertRedirect(route('admin.used-devices.index'));

        $unit = UsedDeviceUnit::query()->where('imei', '358912098765432')->firstOrFail();
        $this->assertSame(UsedDeviceUnit::STATUS_QC_PENDING, $unit->status);
        $this->assertFalse($unit->is_published);
        $this->assertSame(1, $unit->images()->count());

        // 2. Admin chấm phiếu QC 8/8 -> tự động mở bán lên web
        $checklist = array_fill_keys(array_keys(UsedDeviceQcReport::CHECKLIST_LABELS), '1');
        $this->actingAs($this->admin)
            ->post(route('admin.used-devices.qc.store', $unit), [
                'checklist' => $checklist,
                'overall_result' => UsedDeviceQcReport::RESULT_PASSED,
                'summary_note' => 'Zin nguyên bản, pin 97%',
                'auto_publish' => '1',
            ])
            ->assertRedirect(route('admin.used-devices.index'));

        $unit->refresh();
        $this->assertSame(UsedDeviceUnit::STATUS_AVAILABLE, $unit->status);
        $this->assertTrue($unit->is_published);
        $this->assertSame(8, $unit->latestQcReport->passedCount());

        // Kiểm tra render thực tế trang Admin Kho máy Like New khi đã có phiếu QC
        $this->actingAs($this->admin)
            ->get(route('admin.used-devices.index'))
            ->assertOk()
            ->assertSee('358912098765432')
            ->assertSee('Đạt chuẩn 100%');

        // 3. Nhập 1-click từ phiếu Thu cũ đổi mới đã Hoàn tất
        $tradeIn = TradeInRequest::query()->create([
            'request_code' => 'TI-261212-001',
            'custom_device_name' => 'iPhone 16 Pro Max 256GB',
            'device_serial_imei' => '358912098799999',
            'customer_name' => 'Trần Văn B',
            'customer_phone' => '0912345678',
            'branch_id' => $this->branchB->id,
            'condition_answers' => ['screen' => 'good', 'body' => 'good'],
            'estimated_device_price' => 22000000,
            'estimated_bonus' => 1000000,
            'estimated_total' => 23000000,
            'final_device_price' => 22500000,
            'final_bonus' => 1000000,
            'final_total' => 23500000,
            'status' => TradeInRequest::STATUS_COMPLETED,
            'photos' => ['/storage/trade-in/sample.jpg'],
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.trade-in.requests.import-like-new', $tradeIn), [
                'product_variant_id' => $this->variant->id,
                'branch_id' => $this->branchB->id,
                'imei' => '358912098799999',
                'battery_health_percent' => 93,
                'selling_price' => 26990000,
                'origin_market' => 'VN/A',
            ])
            ->assertRedirect(route('admin.used-devices.index'));

        $imported = UsedDeviceUnit::query()->where('imei', '358912098799999')->firstOrFail();
        $this->assertSame($tradeIn->id, $imported->trade_in_request_id);
        $this->assertSame(UsedDeviceUnit::STATUS_QC_PENDING, $imported->status);
        $this->assertSame(1, $imported->images()->count());
    }

    public function test_storefront_filters_like_new_units_and_handles_out_of_stock_without_404(): void
    {
        $unitA = UsedDeviceUnit::query()->create([
            'product_id' => $this->phone->id,
            'product_variant_id' => $this->variant->id,
            'branch_id' => $this->branchA->id,
            'imei' => '351111111111111',
            'cosmetic_grade' => '99%',
            'battery_health_percent' => 98,
            'origin_market' => 'VN/A',
            'selling_price' => 28500000,
            'warranty_months' => 6,
            'status' => UsedDeviceUnit::STATUS_AVAILABLE,
            'is_published' => true,
        ]);

        $unitB = UsedDeviceUnit::query()->create([
            'product_id' => $this->phone->id,
            'product_variant_id' => $this->variant->id,
            'branch_id' => $this->branchB->id,
            'imei' => '352222222222222',
            'cosmetic_grade' => '95%',
            'battery_health_percent' => 84,
            'origin_market' => 'LL/A',
            'selling_price' => 24500000,
            'warranty_months' => 6,
            'status' => UsedDeviceUnit::STATUS_AVAILABLE,
            'is_published' => true,
        ]);

        // Bộ lọc đặc thù: grade 99% + pin >= 95 + VN/A + branchA
        $this->get(route('like-new.index', [
            'grade' => '99%',
            'min_battery' => 95,
            'origin' => 'VN/A',
            'branch_id' => $this->branchA->id,
        ]))
            ->assertOk()
            ->assertSee($unitA->maskedImei())
            ->assertDontSee($unitB->maskedImei());

        // PDP hiển thị cả 2 chiếc IMEI
        $this->get(route('like-new.show', $this->phone->slug))
            ->assertOk()
            ->assertSee($unitA->maskedImei())
            ->assertSee($unitB->maskedImei());

        // Khi model hết hàng Like New -> KHÔNG 404, trả HTTP 200 kèm form đăng ký nhận tin
        UsedDeviceUnit::query()->update(['status' => UsedDeviceUnit::STATUS_SOLD]);

        $this->get(route('like-new.show', $this->phone->slug))
            ->assertOk()
            ->assertSee('Đăng ký nhận tin khi máy về kho');

        $this->post(route('like-new.stock-alert', $this->phone), [
            'email' => 'customer@example.com',
            'phone' => '0988777666',
            'preferred_grade' => '99%',
            'min_battery_health' => 95,
        ])->assertRedirect(route('like-new.show', $this->phone->slug));

        $this->assertDatabaseHas('stock_alert_subscriptions', [
            'product_id' => $this->phone->id,
            'email' => 'customer@example.com',
            'preferred_grade' => '99%',
        ]);
    }

    public function test_imei_lock_prevents_race_condition_auto_restocks_on_cancel_and_activates_warranty_on_delivery(): void
    {
        $unit = UsedDeviceUnit::query()->create([
            'product_id' => $this->phone->id,
            'product_variant_id' => $this->variant->id,
            'branch_id' => $this->branchA->id,
            'imei' => '358888888888888',
            'cosmetic_grade' => '99%',
            'battery_health_percent' => 99,
            'origin_market' => 'VN/A',
            'selling_price' => 27000000,
            'warranty_months' => 6,
            'status' => UsedDeviceUnit::STATUS_AVAILABLE,
            'is_published' => true,
        ]);

        $buyer1 = User::factory()->create(['role' => 'customer']);
        $buyer2 = User::factory()->create(['role' => 'customer']);

        // Buyer 1 thêm máy IMEI + gói bảo hành mở rộng VIP (+6 tháng, 790k) và Đặt giữ tại cửa hàng (Trả góp 0%)
        $this->actingAs($buyer1)
            ->post(route('cart.add'), [
                'variant_id' => $this->variant->id,
                'used_device_unit_id' => $unit->id,
                'warranty_package_id' => $this->vipPackage->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($buyer1)
            ->post(route('checkout.store'), [
                'fulfillment_type' => 'store_pickup',
                'pickup_branch_id' => $this->branchA->id,
                'receiver_name' => 'Khách Mua 1',
                'receiver_phone' => '0901112223',
                'payment_method' => 'installment_0',
            ])
            ->assertRedirect();

        $order = Order::query()->with('items')->latest('id')->firstOrFail();
        $unit->refresh();

        // Máy đã bị khóa IMEI 15 phút, tổng tiền = 27.000.000 + 790.000, phí ship = 0, tồn kho máy mới KHÔNG bị trừ!
        $this->assertSame(UsedDeviceUnit::STATUS_LOCKED, $unit->status);
        $this->assertSame($order->id, $unit->locked_by_order_id);
        $this->assertNotNull($unit->locked_until);
        $this->assertSame('store_pickup', $order->fulfillment_type);
        $this->assertSame($this->branchA->id, $order->pickup_branch_id);
        $this->assertEquals(0.0, (float) $order->shipping_fee);
        $this->assertEquals(27790000.0, (float) $order->total_amount);
        $this->assertSame(5, $this->variant->fresh()->stock_quantity);
        $this->assertSame('358888888888888', $order->items->first()->imei_snapshot);
        $this->assertSame(12, $order->items->first()->warranty_months_snapshot); // 6 tháng mặc định + 6 tháng gói VIP

        // Race Condition: Buyer 2 cố gắng thêm đúng chiếc IMEI đang bị khóa -> bị chặn!
        $this->actingAs($buyer2)
            ->post(route('cart.add'), [
                'variant_id' => $this->variant->id,
                'used_device_unit_id' => $unit->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('used_device_unit_id');

        // Hủy đơn -> Tự động nhả khóa & hoàn kho IMEI về available, không đụng vào tồn kho máy mới!
        $this->actingAs($buyer1)
            ->post(route('orders.cancel', $order->order_code), [
                'cancel_reason' => 'Khách đổi ý',
            ])
            ->assertRedirect();
        $unit->refresh();
        $this->assertSame(UsedDeviceUnit::STATUS_AVAILABLE, $unit->status);
        $this->assertNull($unit->locked_by_order_id);
        $this->assertSame(5, $this->variant->fresh()->stock_quantity);

        // Buyer 2 đặt mua thành công chiếc máy vừa hoàn kho, sau đó giao hàng -> tự kích hoạt bảo hành điện tử theo IMEI!
        $this->actingAs($buyer2)
            ->post(route('cart.add'), [
                'variant_id' => $this->variant->id,
                'used_device_unit_id' => $unit->id,
                'warranty_package_id' => $this->vipPackage->id,
                'quantity' => 1,
            ]);

        $this->actingAs($buyer2)
            ->post(route('checkout.store'), [
                'fulfillment_type' => 'store_pickup',
                'pickup_branch_id' => $this->branchA->id,
                'receiver_name' => 'Khách Mua 2',
                'receiver_phone' => '0909998887',
                'payment_method' => 'cod',
            ]);

        $order2 = Order::query()->where('user_id', $buyer2->id)->latest('id')->firstOrFail();

        foreach (['confirmed', 'ready_for_pickup', 'completed'] as $nextStatus) {
            $this->actingAs($this->admin)
                ->patch(route('admin.orders.status.update', $order2->order_code), [
                    'status' => $nextStatus,
                ])
                ->assertRedirect();
        }

        // Khách hàng nhận được thông báo trên chuông cho mỗi lần cập nhật trạng thái đơn hàng
        $this->assertSame(3, $buyer2->notifications()->count());
        $this->actingAs($buyer2)
            ->getJson(route('notifications.live'))
            ->assertOk()
            ->assertJsonPath('unread_count', 3)
            ->assertJsonFragment(['title' => "Đơn hàng {$order2->order_code}: Đã nhận máy & Hoàn tất"]);

        $unit->refresh();
        $this->assertSame(UsedDeviceUnit::STATUS_SOLD, $unit->status);
        $this->assertNotNull($unit->sold_at);

        // Bảo hành điện tử đã tự động kích hoạt với đúng số IMEI và thời hạn 12 tháng!
        $device = Device::query()->where('order_id', $order2->id)->firstOrFail();
        $this->assertSame('358888888888888', $device->imei);
        $this->assertSame('active', $device->status);
        $this->assertSame(12, $device->warranty_months_snapshot);

        // Tra cứu bảo hành công khai theo IMEI trả đúng thiết bị!
        $this->get(route('warranty.form', ['identifier' => '358888888888888']))
            ->assertOk()
            ->assertSee('358888888888888');
    }

    public function test_branch_transfer_locks_unit_and_admin_arrival_updates_branch_and_restores_availability(): void
    {
        $unit = UsedDeviceUnit::query()->create([
            'product_id' => $this->phone->id,
            'product_variant_id' => $this->variant->id,
            'branch_id' => $this->branchA->id,
            'imei' => '357777777777777',
            'cosmetic_grade' => '98%',
            'battery_health_percent' => 94,
            'origin_market' => 'VN/A',
            'selling_price' => 25900000,
            'warranty_months' => 6,
            'status' => UsedDeviceUnit::STATUS_AVAILABLE,
            'is_published' => true,
        ]);

        // Khách yêu cầu điều chuyển từ Nha Trang -> Quận 1
        $this->post(route('like-new.transfer-request', $unit), [
            'to_branch_id' => $this->branchB->id,
            'customer_name' => 'Lê Minh C',
            'customer_phone' => '0918887766',
            'note' => 'Nhận máy vào thứ 7',
        ])->assertRedirect(route('like-new.show', $this->phone->slug));

        $unit->refresh();
        $transfer = BranchTransfer::query()->where('used_device_unit_id', $unit->id)->firstOrFail();
        $this->assertSame(UsedDeviceUnit::STATUS_IN_TRANSFER, $unit->status);
        $this->assertSame($this->branchA->id, $transfer->from_branch_id);
        $this->assertSame($this->branchB->id, $transfer->to_branch_id);

        // Kiểm tra render thực tế trang Admin Điều chuyển chi nhánh
        $this->actingAs($this->admin)
            ->get(route('admin.branch-transfers.index'))
            ->assertOk()
            ->assertSee($transfer->transfer_code);

        // Admin xác nhận máy đã về chi nhánh đích -> tự cập nhật branch_id mới & mở bán lại
        $this->actingAs($this->admin)
            ->patch(route('admin.branch-transfers.status.update', $transfer), [
                'status' => BranchTransfer::STATUS_ARRIVED,
            ])
            ->assertRedirect(route('admin.branch-transfers.index'));

        $unit->refresh();
        $this->assertSame($this->branchB->id, $unit->branch_id);
        $this->assertSame(UsedDeviceUnit::STATUS_AVAILABLE, $unit->status);
    }
}
