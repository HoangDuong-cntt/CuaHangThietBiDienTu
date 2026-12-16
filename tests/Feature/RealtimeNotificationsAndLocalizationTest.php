<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\StudentVerification;
use App\Models\TradeInDevice;
use App\Models\User;
use App\Notifications\AdminOperationalNotification;
use App\Notifications\LowStockAlertNotification;
use App\Services\AdminNotificationService;
use App\Services\TradeInWorkflowService;
use App\Support\RbacMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RealtimeNotificationsAndLocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RbacMatrix::sync();
    }

    public function test_product_live_stock_api_returns_real_time_variant_and_branch_stock(): void
    {
        $branch = Branch::query()->first() ?? Branch::query()->create([
            'code' => 'HCM-01',
            'name' => 'Chi nhánh Quận 1',
            'phone' => '0901000001',
            'province' => 'TP. Hồ Chí Minh',
            'ward' => 'Phường Bến Nghé',
            'street_address' => '123 Lê Lợi',
            'is_default' => true,
            'is_active' => true,
        ]);

        $category = Category::query()->create([
            'name' => 'Điện thoại',
            'slug' => 'dien-thoai-'.uniqid(),
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'iPhone 16 Pro',
            'slug' => 'iphone-16-pro-'.uniqid(),
            'sku_master' => 'IP16P-'.uniqid(),
            'base_price' => 28990000,
            'total_sold' => 17,
            'is_active' => true,
        ]);

        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'IP16P-256-'.uniqid(),
            'color_name' => 'Titan Tự Nhiên',
            'storage' => '256GB',
            'price' => 28990000,
            'stock_quantity' => 6,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        BranchInventory::query()->updateOrCreate(
            ['branch_id' => $branch->id, 'product_variant_id' => $variant->id],
            ['stock_quantity' => 6, 'low_stock_threshold' => 5],
        );

        $this->getJson(route('api.products.live-stock', $product))
            ->assertOk()
            ->assertJsonPath('product_id', $product->id)
            ->assertJsonPath('total_sold', 17)
            ->assertJsonPath("variants.{$variant->id}.stock_quantity", 6)
            ->assertJsonPath("variants.{$variant->id}.is_out_of_stock", false);
    }

    public function test_admin_live_notifications_and_customer_live_notifications_are_strictly_separated(): void
    {
        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $admin->notify(new AdminOperationalNotification(
            category: 'orders',
            event: 'new_cod_order',
            title: 'Có đơn hàng COD mới',
            message: 'Đơn hàng ST999 vừa được tạo.',
            severity: 'high',
            url: route('admin.orders.index'),
        ));

        $admin->notify(new LowStockAlertNotification(
            severity: 'out_of_stock',
            productName: 'MacBook Air M4',
            variantLabel: '16GB / 512GB',
            sku: 'MBA-M4-TEST',
            branchName: 'Chi nhánh Quận 1',
            branchId: 1,
            stockQuantity: 0,
            threshold: 5,
        ));

        // API chuông Admin nhận đủ cả 2 thông báo quản trị
        $this->actingAs($admin)
            ->getJson(route('admin.notifications.live'))
            ->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonCount(2, 'items');

        // API chuông Khách hàng KHÔNG bao giờ bị lọt thông báo Admin
        $this->actingAs($admin)
            ->getJson(route('notifications.live'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0)
            ->assertJsonCount(0, 'items');
    }

    public function test_admin_notifications_live_blocks_staff_without_notification_permissions(): void
    {
        $warrantyRole = Role::query()->where('name', 'warranty_staff')->firstOrFail();
        $warrantyStaff = User::factory()->create([
            'role' => 'staff',
            'role_id' => $warrantyRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($warrantyStaff)
            ->getJson(route('admin.notifications.live'))
            ->assertForbidden();

        $this->actingAs($warrantyStaff)
            ->get(route('admin.notifications.index'))
            ->assertForbidden();
    }

    public function test_app_name_and_mail_sender_use_accented_vietnamese(): void
    {
        $appName = (string) config('app.name');
        $mailFromName = (string) config('mail.from.name');

        $this->assertStringContainsString('Cửa Hàng Thiết Bị Điện Tử', $appName);
        $this->assertStringContainsString('Cửa Hàng Thiết Bị Điện Tử', $mailFromName);
    }

    public function test_trade_in_and_student_verification_dispatch_admin_live_notifications_with_categories(): void
    {
        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $device = TradeInDevice::create([
            'model_name' => 'iPhone 15 Pro Max',
            'max_trade_in_price' => 22000000,
            'bonus_percent' => 10,
            'max_bonus_amount' => 2000000,
            'is_active' => true,
        ]);

        app(TradeInWorkflowService::class)->createRequest([
            'trade_in_device_id' => $device->id,
            'trade_mode' => 'sell_only',
            'condition' => [
                'power' => 'perfect',
                'screen' => 'perfect',
                'body' => 'perfect',
                'accessories' => 'device_only',
                'no_lock' => true,
            ],
            'customer_name' => 'Nguyễn Văn A',
            'customer_phone' => '0901234567',
        ], $customer);

        $verification = StudentVerification::create([
            'user_id' => $customer->id,
            'verification_method' => StudentVerification::METHOD_ID_CARD,
            'status' => StudentVerification::STATUS_PENDING,
            'school_name' => 'Đại học Nha Trang',
            'student_code' => '64130123',
            'card_image_path' => 'student-verifications/sample.jpg',
        ]);

        app(AdminNotificationService::class)->studentVerificationSubmitted($verification);

        $liveResponse = $this->actingAs($admin)->getJson(route('admin.notifications.live'));
        $liveResponse->assertOk();
        $liveResponse->assertJsonPath('unread_count', 2);

        $categories = collect($liveResponse->json('items'))->pluck('category')->all();
        $this->assertContains('trade_in', $categories);
        $this->assertContains('student_verification', $categories);

        // Kiểm tra layout Admin có container Toast real-time
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('admin-realtime-toast-container');

        // Kiểm tra layout Khách hàng có script Toast real-time
        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('customer-realtime-toast-container');
    }
}
