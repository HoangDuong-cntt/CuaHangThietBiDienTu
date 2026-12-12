<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AdminOperationalNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RemovedMaintenanceFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_service_booking_and_tracking_routes_are_removed(): void
    {
        $this->get('/service-requests')->assertNotFound();
        $this->get('/service-requests/create')->assertNotFound();
        $this->get('/service-requests/track')->assertNotFound();
        $this->post('/service-requests/track')->assertNotFound();
    }

    public function test_admin_service_management_and_warranty_reminder_routes_are_removed(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get('/admin/service-requests')->assertNotFound();
        $this->get('/admin/service-slots')->assertNotFound();
        $this->get('/admin/maintenance-reminders')->assertNotFound();
        $this->get('/admin/warranty-reminders')->assertNotFound();
    }

    public function test_warranty_lookup_remains_available_but_reminder_features_are_removed(): void
    {
        $this->get(route('warranty.form'))->assertOk();
        $this->get('/warranty-notification-preferences')->assertNotFound();

        $this->assertFalse(Schema::hasTable('maintenance_notification_preferences'));
        $this->assertFalse(Schema::hasTable('maintenance_reminders'));
        $this->assertFalse(Schema::hasTable('maintenance_reminder_policies'));
    }

    public function test_general_customer_notifications_remain_available(): void
    {
        $user = User::factory()->create();
        $user->notify(new class extends Notification
        {
            public function via(object $notifiable): array
            {
                return ['database'];
            }

            public function toArray(object $notifiable): array
            {
                return [
                    'title' => 'TEST cập nhật đơn hàng',
                    'message' => 'TEST thông báo đơn hàng vẫn hoạt động',
                ];
            }
        });

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('TEST cập nhật đơn hàng')
            ->assertSee('TEST thông báo đơn hàng vẫn hoạt động');
    }

    public function test_customer_live_feed_excludes_admin_operational_notifications(): void
    {
        $user = User::factory()->create();
        $user->notify(new class extends Notification
        {
            public function via(object $notifiable): array
            {
                return ['database'];
            }

            public function toArray(object $notifiable): array
            {
                return [
                    'title' => 'TEST cập nhật đơn hàng',
                    'message' => 'TEST thông báo khách hàng',
                ];
            }
        });
        $user->notify(new AdminOperationalNotification(
            category: 'orders',
            event: 'new_cod_order',
            title: 'TEST thông báo quản trị',
            message: 'Không hiển thị trong feed khách hàng',
            severity: 'info',
            url: route('admin.orders.index'),
        ));

        $this->actingAs($user)
            ->getJson(route('notifications.live'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.title', 'TEST cập nhật đơn hàng');
    }
}
