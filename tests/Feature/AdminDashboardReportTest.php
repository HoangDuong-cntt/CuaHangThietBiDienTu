<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_access_admin_dashboard_or_exports(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertRedirect();
        $this->actingAs($customer)->get(route('admin.dashboard.export-csv'))->assertRedirect();
        $this->actingAs($customer)->get(route('admin.dashboard.export-pdf'))->assertRedirect();
    }

    public function test_admin_dashboard_calculates_net_revenue_filters_by_branch_and_renders_tabs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $branchA = Branch::query()->create([
            'name' => 'Chi nhánh Hà Nội',
            'code' => 'HN-01',
            'phone' => '0900000001',
            'province' => 'Hà Nội',
            'ward' => 'Phường Hàng Bài',
            'street_address' => '10 Tràng Tiền',
            'is_default' => true,
            'is_active' => true,
        ]);

        $branchB = Branch::query()->create([
            'name' => 'Chi nhánh TP. HCM',
            'code' => 'HCM-01',
            'phone' => '0900000002',
            'province' => 'TP. Hồ Chí Minh',
            'ward' => 'Phường Bến Nghé',
            'street_address' => '128 Nguyễn Huệ',
            'is_default' => false,
            'is_active' => true,
        ]);

        $completedOrderA = Order::query()->create([
            'order_code' => 'ORD-DASH-001',
            'user_id' => $customer->id,
            'branch_id' => $branchA->id,
            'receiver_name' => 'Khách A',
            'receiver_phone' => '0911111111',
            'shipping_address' => 'Hà Nội',
            'subtotal' => 20500000,
            'discount_amount' => 500000,
            'loyalty_discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 20000000,
            'status' => 'completed',
            'payment_method' => 'vnpay',
            'payment_status' => 'paid',
            'fulfillment_type' => 'delivery',
        ]);

        Order::query()->create([
            'order_code' => 'ORD-DASH-002',
            'user_id' => $customer->id,
            'branch_id' => $branchB->id,
            'receiver_name' => 'Khách B',
            'receiver_phone' => '0922222222',
            'shipping_address' => 'TP. HCM',
            'subtotal' => 10000000,
            'discount_amount' => 0,
            'loyalty_discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 10000000,
            'status' => 'completed',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'fulfillment_type' => 'pickup',
            'pickup_branch_id' => $branchB->id,
        ]);

        Order::query()->create([
            'order_code' => 'ORD-DASH-003',
            'user_id' => $customer->id,
            'branch_id' => $branchA->id,
            'receiver_name' => 'Khách C',
            'receiver_phone' => '0933333333',
            'shipping_address' => 'Hà Nội',
            'subtotal' => 5000000,
            'discount_amount' => 0,
            'loyalty_discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 5000000,
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'fulfillment_type' => 'delivery',
        ]);

        OrderReturnRequest::query()->create([
            'order_id' => $completedOrderA->id,
            'user_id' => $customer->id,
            'status' => OrderReturnRequest::STATUS_REFUNDED,
            'request_type' => 'defective',
            'reason' => 'Lỗi màn hình',
            'refund_amount' => 2000000,
            'refunded_at' => now(),
        ]);

        // Tất cả chi nhánh: Gross = 30,000,000, Refund = 2,000,000 -> Net = 28,000,000, Pending COD = 5,000,000
        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['preset' => 'all']));
        $response->assertOk()
            ->assertSee('Dashboard Báo cáo &amp; Tổng kết', false)
            ->assertSee('28.000.000 đ')
            ->assertSee('5.000.000 đ')
            ->assertSee('ORD-DASH-001')
            ->assertSee('Tổng quan Kinh doanh')
            ->assertSee('Sản phẩm, Kho &amp; Chi nhánh', false)
            ->assertSee('Like New, Hậu mãi &amp; Marketing', false);

        // Đơn chưa gắn chi nhánh (Online) phải hiện trong bảng hiệu suất chi nhánh
        Order::query()->create([
            'order_code' => 'ORD-ONLINE-004',
            'user_id' => $customer->id,
            'branch_id' => null,
            'receiver_name' => 'Khách Online',
            'receiver_phone' => '0944444444',
            'shipping_address' => 'Đà Nẵng',
            'subtotal' => 7000000,
            'discount_amount' => 0,
            'loyalty_discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 7000000,
            'status' => 'completed',
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'fulfillment_type' => 'delivery',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['preset' => 'all']))
            ->assertOk()
            ->assertSee('Kênh Online / Kho trung tâm')
            ->assertSee('35.000.000 đ');

        // Lọc riêng Chi nhánh A: Gross = 20,000,000, Refund = 2,000,000 -> Net = 18,000,000
        $branchResponse = $this->actingAs($admin)->get(route('admin.dashboard', [
            'preset' => '30d',
            'branch_id' => $branchA->id,
        ]));
        $branchResponse->assertOk()
            ->assertSee('18.000.000 đ');
    }

    public function test_admin_can_export_dashboard_report_as_csv_and_pdf(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        Order::query()->create([
            'order_code' => 'ORD-CSV-EXPORT-01',
            'user_id' => $customer->id,
            'receiver_name' => 'Khách Xuất CSV',
            'receiver_phone' => '0955555555',
            'shipping_address' => 'Hà Nội',
            'subtotal' => 15500000,
            'discount_amount' => 500000,
            'loyalty_discount_amount' => 100000,
            'shipping_fee' => 0,
            'total_amount' => 14900000,
            'status' => 'completed',
            'payment_method' => 'vnpay',
            'payment_status' => 'paid',
            'fulfillment_type' => 'delivery',
        ]);

        $csvResponse = $this->actingAs($admin)->get(route('admin.dashboard.export-csv', ['preset' => '7d']));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString('BÁO CÁO TỔNG KẾT KINH DOANH', $csvContent);
        $this->assertStringContainsString('6. DANH SÁCH CHI TIẾT ĐƠN HÀNG TRONG KỲ', $csvContent);
        $this->assertStringContainsString('ORD-CSV-EXPORT-01', $csvContent);
        $this->assertStringContainsString('Khách Xuất CSV', $csvContent);

        $pdfResponse = $this->actingAs($admin)->get(route('admin.dashboard.export-pdf', ['preset' => '7d']));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }
}
