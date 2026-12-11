<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\LowStockAlertNotification;
use App\Services\BranchInventoryService;
use App\Support\RbacMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryAlertManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RbacMatrix::sync();
    }

    private function createInventoryFixture(): array
    {
        $branchA = Branch::query()->first() ?? Branch::query()->create([
            'code' => 'HCM-Q1',
            'name' => 'Chi nhánh Quận 1',
            'phone' => '0901000001',
            'province' => 'TP. Hồ Chí Minh',
            'ward' => 'Phường Bến Nghé',
            'street_address' => '123 Lê Lợi',
            'is_default' => true,
            'is_active' => true,
        ]);

        $branchB = Branch::query()->create([
            'code' => 'HN-CG',
            'name' => 'Chi nhánh Cầu Giấy',
            'phone' => '0901000002',
            'province' => 'Thành phố Hà Nội',
            'ward' => 'Phường Dịch Vọng',
            'street_address' => '45 Xuân Thủy',
            'is_default' => false,
            'is_active' => true,
        ]);

        $category = Category::query()->create([
            'name' => 'Laptop',
            'slug' => 'laptop-'.uniqid(),
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'MacBook Air M4 13 inch',
            'slug' => 'macbook-air-m4-'.uniqid(),
            'sku_master' => 'MBA-M4-'.uniqid(),
            'base_price' => 27990000,
            'sale_price' => 26490000,
            'is_active' => true,
        ]);

        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'MBA-M4-MID-512',
            'color_name' => 'Midnight',
            'ram' => '16GB',
            'storage' => '512GB',
            'price' => 26490000,
            'stock_quantity' => 20,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        BranchInventory::query()->updateOrCreate(
            ['branch_id' => $branchA->id, 'product_variant_id' => $variant->id],
            ['stock_quantity' => 0, 'low_stock_threshold' => 5],
        );

        BranchInventory::query()->updateOrCreate(
            ['branch_id' => $branchB->id, 'product_variant_id' => $variant->id],
            ['stock_quantity' => 20, 'low_stock_threshold' => 5],
        );

        $variant->syncTotalStockQuantity();

        return [$branchA, $branchB, $product, $variant];
    }

    public function test_branch_scope_detects_out_of_stock_branch_even_when_other_branch_has_stock(): void
    {
        [$branchA, $branchB, $product, $variant] = $this->createInventoryFixture();
        $warehouseRole = Role::query()->where('name', 'warehouse_staff')->firstOrFail();
        $warehouseStaff = User::factory()->create([
            'role' => 'staff',
            'role_id' => $warehouseRole->id,
            'is_active' => true,
        ]);

        // Tạo đơn bán 15 cái trong 30 ngày qua tại Chi nhánh A để kiểm tra tốc độ bán
        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::query()->create([
            'order_code' => 'ST261211VEL01',
            'user_id' => $customer->id,
            'branch_id' => $branchA->id,
            'receiver_name' => 'Khách A',
            'receiver_phone' => '0901234567',
            'shipping_address' => 'TP. HCM',
            'shipping_method' => 'Tiêu chuẩn',
            'subtotal' => 26490000,
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 26490000,
            'status' => 'completed',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_info' => 'Midnight / 16GB / 512GB',
            'quantity' => 15,
            'unit_price' => 26490000,
            'total_price' => 397350000,
            'warranty_months_snapshot' => 12,
        ]);

        $response = $this->actingAs($warehouseStaff)->get(route('admin.inventory.low-stock', ['scope' => 'branch']));
        $response->assertOk()
            ->assertSee('MBA-M4-MID-512')
            ->assertSee($branchA->name)
            ->assertSee('Hết hàng')
            ->assertSee('15 cái / 30 ngày');
    }

    public function test_quick_restock_updates_branch_and_variant_stock_and_logs_movement(): void
    {
        [$branchA, $branchB, $product, $variant] = $this->createInventoryFixture();
        $warehouseRole = Role::query()->where('name', 'warehouse_staff')->firstOrFail();
        $warehouseStaff = User::factory()->create([
            'role' => 'staff',
            'role_id' => $warehouseRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($warehouseStaff)
            ->post(route('admin.inventory.restock'), [
                'branch_id' => $branchA->id,
                'product_variant_id' => $variant->id,
                'quantity_added' => 12,
                'unit_cost' => 23000000,
                'note' => 'Nhập lô NCC Apple #PN-999',
            ])
            ->assertRedirect();

        $branchStock = BranchInventory::query()
            ->where('branch_id', $branchA->id)
            ->where('product_variant_id', $variant->id)
            ->value('stock_quantity');

        $this->assertSame(12, (int) $branchStock);
        $this->assertSame(32, (int) $variant->fresh()->stock_quantity);

        $movement = StockMovement::query()->latest('id')->first();
        $this->assertNotNull($movement);
        $this->assertSame(StockMovement::TYPE_RESTOCK, $movement->type);
        $this->assertSame(0, $movement->quantity_before);
        $this->assertSame(12, $movement->quantity_change);
        $this->assertSame(12, $movement->quantity_after);
        $this->assertSame('Nhập lô NCC Apple #PN-999', $movement->note);
    }

    public function test_threshold_update_and_permission_guard_for_view_only_staff(): void
    {
        [$branchA, $branchB, $product, $variant] = $this->createInventoryFixture();

        $viewerRole = Role::query()->create([
            'name' => 'inventory_viewer',
            'display_name' => 'Xem tồn kho',
        ]);
        $viewerRole->permissions()->sync([
            Permission::query()->where('name', 'view_inventory')->value('id'),
        ]);

        $viewer = User::factory()->create([
            'role' => 'staff',
            'role_id' => $viewerRole->id,
            'is_active' => true,
        ]);

        // Xem & xuất CSV được phép
        $this->actingAs($viewer)->get(route('admin.inventory.low-stock'))->assertOk();
        $exportResponse = $this->actingAs($viewer)->get(route('admin.inventory.low-stock.export'));
        $exportResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $exportResponse->headers->get('content-type'));

        // Nhập kho & sửa ngưỡng bị chặn 403
        $this->actingAs($viewer)->post(route('admin.inventory.restock'), [
            'branch_id' => $branchA->id,
            'product_variant_id' => $variant->id,
            'quantity_added' => 5,
        ])->assertForbidden();

        $this->actingAs($viewer)->patch(route('admin.inventory.threshold'), [
            'branch_id' => $branchA->id,
            'product_variant_id' => $variant->id,
            'low_stock_threshold' => 10,
        ])->assertForbidden();

        // Nhân viên kho cập nhật ngưỡng thành công
        $warehouseRole = Role::query()->where('name', 'warehouse_staff')->firstOrFail();
        $warehouseStaff = User::factory()->create([
            'role' => 'staff',
            'role_id' => $warehouseRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($warehouseStaff)->patch(route('admin.inventory.threshold'), [
            'branch_id' => $branchA->id,
            'product_variant_id' => $variant->id,
            'low_stock_threshold' => 10,
        ])->assertRedirect();

        $newThreshold = BranchInventory::query()
            ->where('branch_id', $branchA->id)
            ->where('product_variant_id', $variant->id)
            ->value('low_stock_threshold');

        $this->assertSame(10, (int) $newThreshold);
    }

    public function test_deducting_stock_across_threshold_sends_admin_only_notification(): void
    {
        [$branchA, $branchB, $product, $variant] = $this->createInventoryFixture();

        // Đặt tồn Chi nhánh B = 6, ngưỡng = 5 -> trừ 2 còn 4 (chạm ngưỡng)
        BranchInventory::query()
            ->where('branch_id', $branchB->id)
            ->where('product_variant_id', $variant->id)
            ->update(['stock_quantity' => 6, 'low_stock_threshold' => 5]);

        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        app(BranchInventoryService::class)->deductStock($branchB, [
            ['product_variant_id' => $variant->id, 'quantity' => 2],
        ]);

        // Admin nhận được thông báo LowStockAlertNotification
        $this->assertSame(
            1,
            $admin->unreadNotifications()->where('type', LowStockAlertNotification::class)->count(),
        );
        // Khách hàng KHÔNG nhận thông báo tồn kho
        $this->assertSame(0, $customer->unreadNotifications()->count());

        // Trang quản trị hiện chuông thông báo Admin có nội dung tiếng Việt
        $adminHtml = $this->actingAs($admin)->get(route('admin.dashboard'))->getContent();
        $this->assertStringContainsString('Thông báo Quản trị', $adminHtml);
        $this->assertStringContainsString('MBA-M4-MID-512', $adminHtml);

        // Đánh dấu đã đọc tất cả thông báo Admin
        $this->actingAs($admin)->post(route('admin.notifications.read-all'))->assertRedirect();
        $this->assertSame(
            0,
            $admin->unreadNotifications()->where('type', LowStockAlertNotification::class)->count(),
        );
    }
}
