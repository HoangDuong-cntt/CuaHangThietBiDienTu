<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\UsedDeviceUnit;
use App\Models\User;
use App\Support\RbacMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderStatusWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private ProductVariant $variant;

    private User $admin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        RbacMatrix::sync();
        Mail::fake();

        $this->branch = Branch::query()->create([
            'code' => 'NT-MAIN',
            'name' => 'D&D Nha Trang Center',
            'phone' => '18006018',
            'province' => 'Tỉnh Khánh Hòa',
            'ward' => 'Phường Lộc Thọ',
            'street_address' => '02 Nguyễn Đình Chiểu',
            'is_default' => true,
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

        $product = Product::query()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'iPhone 16 Pro',
            'slug' => 'iphone-16-pro',
            'sku_master' => 'IP16P-MASTER',
            'base_price' => 28990000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $this->variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'IP16P-256-BK',
            'color_name' => 'Titan Đen',
            'ram' => '8GB',
            'storage' => '256GB',
            'price' => 28990000,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $adminRole->update(['display_name' => 'CEO / Admin']);

        $this->admin = User::factory()->create([
            'name' => 'Lê Hoàng Nam',
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $this->customer = User::factory()->create([
            'name' => 'Nguyễn Khách Hàng',
            'role' => 'customer',
            'is_active' => true,
        ]);
    }

    public function test_delivery_order_follows_full_vietnamese_workflow_with_meaningful_logs(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'branch_id' => $this->branch->id,
            'fulfillment_type' => 'delivery',
            'pickup_branch_id' => null,
            'shipping_method' => 'Giao hàng tiêu chuẩn',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);

        $order->items()->create([
            'product_variant_id' => $this->variant->id,
            'product_name' => 'iPhone 16 Pro',
            'quantity' => 1,
            'unit_price' => 28990000,
            'total_price' => 28990000,
            'warranty_months_snapshot' => 12,
        ]);

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'status' => 'pending',
            'description' => 'Đơn hàng đã được tạo thành công và đang chờ cửa hàng xác nhận.',
        ]);

        // Không được nhảy cóc sang ready_for_pickup trên đơn giao tận nơi
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status.update', $order->order_code), [
                'status' => 'ready_for_pickup',
            ])
            ->assertSessionHasErrors('status');

        // Đi đúng luồng: confirmed -> shipping (kèm mã vận đơn) -> delivered -> completed
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status.update', $order->order_code), [
                'status' => 'confirmed',
            ])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status.update', $order->order_code), [
                'status' => 'shipping',
                'tracking_code' => 'GHN-998877',
            ])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status.update', $order->order_code), [
                'status' => 'delivered',
            ])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status.update', $order->order_code), [
                'status' => 'completed',
            ])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertSame('Hoàn tất đơn hàng', $order->statusLabel());

        // Trang chi tiết đơn hàng khách hàng hiển thị 100% nhãn tiếng Việt & log ngữ cảnh, không có raw English enum
        $this->actingAs($this->customer)
            ->get(route('orders.show', $order->order_code))
            ->assertOk()
            ->assertSee('Chờ xác nhận')
            ->assertSee('Đã xác nhận &amp; Đang chuẩn bị hàng', false)
            ->assertSee('Đang giao hàng')
            ->assertSee('GHN-998877')
            ->assertSee('Đã giao hàng')
            ->assertSee('Hoàn tất đơn hàng')
            ->assertDontSee('Trạng thái đơn hàng được cập nhật.');
    }

    public function test_store_pickup_order_blocks_shipping_and_delivered_and_follows_pickup_workflow(): void
    {
        $unit = UsedDeviceUnit::query()->create([
            'product_id' => $this->variant->product_id,
            'product_variant_id' => $this->variant->id,
            'branch_id' => $this->branch->id,
            'imei' => '359988776655443',
            'cosmetic_grade' => '99%',
            'battery_health_percent' => 98,
            'origin_market' => 'VN/A',
            'selling_price' => 24500000,
            'warranty_months' => 6,
            'status' => UsedDeviceUnit::STATUS_LOCKED,
            'is_published' => true,
        ]);

        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'branch_id' => $this->branch->id,
            'fulfillment_type' => 'store_pickup',
            'pickup_branch_id' => $this->branch->id,
            'shipping_method' => 'Nhận tại cửa hàng',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);

        $unit->update(['locked_by_order_id' => $order->id, 'locked_until' => now()->addMinutes(15)]);

        $order->items()->create([
            'product_variant_id' => $this->variant->id,
            'used_device_unit_id' => $unit->id,
            'imei_snapshot' => $unit->imei,
            'product_name' => 'iPhone 16 Pro',
            'quantity' => 1,
            'unit_price' => 24500000,
            'total_price' => 24500000,
            'warranty_months_snapshot' => 6,
        ]);

        // Bắt buộc từ chối nếu cố chuyển đơn store_pickup sang shipping hoặc delivered
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'shipping'])
            ->assertSessionHasErrors('status');

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'delivered'])
            ->assertSessionHasErrors('status');

        // Đi đúng luồng: pending -> confirmed -> ready_for_pickup -> completed
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'confirmed'])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        // Ngay cả sau khi confirmed vẫn chặn shipping & delivered
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'shipping'])
            ->assertSessionHasErrors('status');

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'ready_for_pickup'])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'completed'])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $order->refresh();
        $unit->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(UsedDeviceUnit::STATUS_SOLD, $unit->status);
        $this->assertSame('Đã nhận máy & Hoàn tất', $order->statusLabel());

        // Dropdown/UI của đơn store_pickup không hiển thị "Đang giao hàng" hay "Đã giao hàng"
        $this->actingAs($this->customer)
            ->get(route('orders.show', $order->order_code))
            ->assertOk()
            ->assertSee('Đã đặt giữ máy')
            ->assertSee('Đã xác nhận giữ máy')
            ->assertSee('Sẵn sàng nhận tại cửa hàng')
            ->assertSee('Đã nhận máy &amp; Hoàn tất', false)
            ->assertSee('***********5443')
            ->assertDontSee('Đang giao hàng')
            ->assertDontSee('Đã giao hàng');
    }

    public function test_customer_order_and_tracking_pages_hide_admin_identity_while_admin_page_displays_audit_actor(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'branch_id' => $this->branch->id,
            'receiver_phone' => '0912345678',
            'fulfillment_type' => 'delivery',
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ]);

        // Bản ghi hệ thống tự động (changed_by = null) + bản ghi cũ generic để test tương thích ngược
        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'status' => 'pending',
            'description' => 'Đơn hàng được tạo.',
            'changed_by' => null,
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status.update', $order->order_code), [
                'status' => 'confirmed',
            ])
            ->assertRedirect();

        // 1. Trang Admin PHẢI hiển thị tên + vai trò Admin và "Hệ thống (Tự động)"
        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order->order_code))
            ->assertOk()
            ->assertSee('Lê Hoàng Nam (CEO / Admin)')
            ->assertSee('Hệ thống (Tự động)')
            ->assertSee('Đã xác nhận &amp; Đang chuẩn bị hàng', false);

        // 2. Trang Chi tiết đơn của Khách hàng TUYỆT ĐỐI KHÔNG hiển thị tên hoặc chức danh nhân viên nội bộ
        $this->actingAs($this->customer)
            ->get(route('orders.show', $order->order_code))
            ->assertOk()
            ->assertSee('Đã xác nhận &amp; Đang chuẩn bị hàng', false)
            ->assertDontSee('Lê Hoàng Nam')
            ->assertDontSee('CEO / Admin')
            ->assertDontSee('Hệ thống (Tự động)');

        // 3. Trang Tra cứu công khai (/orders/track) cũng TUYỆT ĐỐI KHÔNG hiển thị tên/chức danh nhân viên & không có raw English
        $this->post(route('orders.track'), [
            'order_code' => $order->order_code,
            'receiver_phone' => '0912345678',
        ])
            ->assertOk()
            ->assertSee('Đã xác nhận &amp; Đang chuẩn bị hàng', false)
            ->assertDontSee('Lê Hoàng Nam')
            ->assertDontSee('CEO / Admin')
            ->assertDontSee('>Confirmed<', false)
            ->assertDontSee('>Pending<', false);
    }

    public function test_expiring_store_pickup_order_releases_imei_lock_back_to_available(): void
    {
        $unit = UsedDeviceUnit::query()->create([
            'product_id' => $this->variant->product_id,
            'product_variant_id' => $this->variant->id,
            'branch_id' => $this->branch->id,
            'imei' => '351234567890123',
            'cosmetic_grade' => '98%',
            'battery_health_percent' => 94,
            'origin_market' => 'VN/A',
            'selling_price' => 22900000,
            'warranty_months' => 6,
            'status' => UsedDeviceUnit::STATUS_LOCKED,
            'is_published' => true,
        ]);

        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'branch_id' => $this->branch->id,
            'fulfillment_type' => 'store_pickup',
            'pickup_branch_id' => $this->branch->id,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'status' => 'pending',
            'inventory_reservation_status' => 'reserved',
            'inventory_reservation_expires_at' => now()->subMinutes(5),
        ]);

        $unit->update(['locked_by_order_id' => $order->id, 'locked_until' => now()->subMinutes(5)]);

        $order->items()->create([
            'product_variant_id' => $this->variant->id,
            'used_device_unit_id' => $unit->id,
            'imei_snapshot' => $unit->imei,
            'product_name' => 'iPhone 16 Pro',
            'quantity' => 1,
            'unit_price' => 22900000,
            'total_price' => 22900000,
        ]);

        $this->artisan('orders:expire-unpaid')->assertExitCode(0);

        $order->refresh();
        $unit->refresh();
        $this->assertSame('expired', $order->status);
        $this->assertSame('Hết hạn giữ máy', $order->statusLabel());
        $this->assertSame(UsedDeviceUnit::STATUS_AVAILABLE, $unit->status);
        $this->assertNull($unit->locked_by_order_id);
    }
}
