<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOperationalNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_orders_notify_only_staff_with_order_management_permission(): void
    {
        $staffRole = Role::query()->create([
            'name' => 'notification_order_manager',
            'display_name' => 'Order manager',
        ]);
        $permission = Permission::query()->firstOrCreate(
            ['name' => 'manage_orders'],
            [
                'group_name' => 'Orders',
                'description' => 'Manage orders',
            ],
        );
        $staffRole->permissions()->attach($permission);

        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create([
            'role' => 'staff',
            'role_id' => $staffRole->getKey(),
        ]);
        $customer = User::factory()->create(['role' => 'customer']);

        $order = Order::factory()->create(['payment_method' => 'cod']);

        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(1, $staff->notifications()->count());
        $this->assertSame(0, $customer->notifications()->count());

        $notification = $admin->notifications()->firstOrFail();
        $this->assertSame('orders', $notification->data['category']);
        $this->assertSame('new_cod_order', $notification->data['event']);
        $this->assertSame(route('admin.orders.show', $order->order_code), $notification->data['url']);
    }

    public function test_payment_failure_and_pending_review_create_actionable_notifications(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::factory()->create(['payment_method' => 'vnpay']);

        $order->update(['payment_status' => 'failed']);

        $failureNotification = $admin->notifications()
            ->where('data->category', 'payments')
            ->firstOrFail();
        $this->assertSame('payment_failed', $failureNotification->data['event']);
        $this->assertSame('high', $failureNotification->data['severity']);

        $order->update(['payment_status' => 'refund_pending']);
        $refundNotification = $admin->notifications()
            ->where('data->event', 'payment_refund_pending')
            ->firstOrFail();
        $this->assertSame('urgent', $refundNotification->data['severity']);
        $this->actingAs($admin)
            ->get(route('admin.notifications.index', ['category' => 'payments']))
            ->assertOk()
            ->assertSee('Khẩn cấp');

        $notificationCount = $admin->notifications()->count();
        $order->update(['note' => 'Customer requested an update']);
        $this->assertSame($notificationCount, $admin->notifications()->count());

        $reviewer = User::factory()->create();
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->getKey()]);
        $reviewOrder = Order::factory()->create([
            'user_id' => $reviewer->getKey(),
            'status' => 'completed',
        ]);
        $orderItem = OrderItem::query()->create([
            'order_id' => $reviewOrder->getKey(),
            'product_variant_id' => $variant->getKey(),
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 100000,
            'total_price' => 100000,
        ]);

        Review::query()->create([
            'user_id' => $reviewer->getKey(),
            'product_id' => $product->getKey(),
            'order_item_id' => $orderItem->getKey(),
            'rating' => 4,
            'comment' => 'Sản phẩm tốt',
            'status' => 'pending',
        ]);

        $reviewNotification = $admin->notifications()
            ->where('data->category', 'reviews')
            ->firstOrFail();
        $this->assertSame('review_pending', $reviewNotification->data['event']);
        $this->assertSame(route('admin.reviews.index'), $reviewNotification->data['url']);
    }

    public function test_admin_can_filter_notifications_and_mark_them_read(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Order::factory()->create();

        $notification = $admin->notifications()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.notifications.index', ['category' => 'orders', 'unread' => 1]))
            ->assertOk()
            ->assertSee('Có đơn hàng COD mới');

        $this->actingAs($admin)
            ->patch(route('admin.notifications.read', $notification->id))
            ->assertRedirect(route('admin.notifications.index'));

        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($admin)
            ->patch(route('admin.notifications.read-all'))
            ->assertRedirect(route('admin.notifications.index'));
    }

    public function test_admin_live_notification_feed_returns_visible_items_and_pending_order_badge(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Order::factory()->create(['status' => 'pending']);

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.live'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('items.0.title', 'Có đơn hàng COD mới')
            ->assertJsonPath('items.0.is_unread', true)
            ->assertJsonPath('badges.pending_orders_count', 1);
    }

    public function test_header_includes_orders_near_inventory_reservation_expiry(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Order::factory()->create([
            'inventory_reservation_status' => 'reserved',
            'inventory_reservation_expires_at' => now()->addMinutes(10),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('Sắp hết thời gian giữ hàng (15 phút)')
            ->assertSee('Đơn '.Order::query()->firstOrFail()->order_code);
    }
}
