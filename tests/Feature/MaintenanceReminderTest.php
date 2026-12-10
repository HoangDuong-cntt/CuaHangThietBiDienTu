<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Device;
use App\Models\DeviceServiceHistory;
use App\Models\MaintenanceReminder;
use App\Models\MaintenanceReminderPolicy;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\MaintenanceReminderNotification;
use App\Services\MaintenanceReminderDispatcher;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MaintenanceReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_cleaning_and_warranty_reminders_are_sent_once(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00', 'Asia/Ho_Chi_Minh'));
        Notification::fake();

        [$category, $device, $user] = $this->createTrackedDevice([
            'warranty_started_at' => '2025-12-10',
            'warranty_months_snapshot' => 12,
            'warranty_expires_at' => '2026-12-15',
        ]);
        DeviceServiceHistory::query()->create([
            'device_id' => $device->id,
            'service_type' => 'cleaning',
            'description' => 'TEST lần vệ sinh gần nhất',
            'serviced_at' => '2026-06-10',
        ]);

        MaintenanceReminderPolicy::query()->create([
            'category_id' => $category->id,
            'reminder_type' => 'cleaning',
            'interval_months' => 6,
            'lead_days' => 2,
            'is_enabled' => true,
        ]);
        MaintenanceReminderPolicy::query()->create([
            'category_id' => $category->id,
            'reminder_type' => 'warranty_expiry',
            'lead_days' => 7,
            'is_enabled' => true,
        ]);

        $dispatcher = app(MaintenanceReminderDispatcher::class);
        $firstRun = $dispatcher->dispatchDueReminders();
        $secondRun = $dispatcher->dispatchDueReminders();

        $this->assertSame(['evaluated' => 2, 'sent' => 2, 'skipped' => 0], $firstRun);
        $this->assertSame(['evaluated' => 2, 'sent' => 0, 'skipped' => 2], $secondRun);
        $this->assertDatabaseCount('maintenance_reminders', 2);
        $this->assertSame(2, MaintenanceReminder::query()->where('status', 'sent')->count());
        Notification::assertSentToTimes($user, MaintenanceReminderNotification::class, 2);
    }

    public function test_opted_out_customers_do_not_receive_or_create_reminders(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00', 'Asia/Ho_Chi_Minh'));
        Notification::fake();

        [$category, $device, $user] = $this->createTrackedDevice([
            'warranty_expires_at' => '2026-12-15',
        ]);
        $user->maintenanceNotificationPreference()->create([
            'reminders_enabled' => false,
            'email_enabled' => true,
            'in_app_enabled' => true,
            'sms_enabled' => false,
        ]);
        MaintenanceReminderPolicy::query()->create([
            'category_id' => $category->id,
            'reminder_type' => 'warranty_expiry',
            'lead_days' => 7,
            'is_enabled' => true,
        ]);

        $summary = app(MaintenanceReminderDispatcher::class)->dispatchDueReminders();

        $this->assertSame(['evaluated' => 1, 'sent' => 0, 'skipped' => 1], $summary);
        $this->assertDatabaseCount('maintenance_reminders', 0);
        Notification::assertNothingSent();
    }

    public function test_warranty_reminder_waits_until_the_configured_lead_window(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00', 'Asia/Ho_Chi_Minh'));
        Notification::fake();

        [$category] = $this->createTrackedDevice([
            'warranty_expires_at' => '2026-12-18',
        ]);
        MaintenanceReminderPolicy::query()->create([
            'category_id' => $category->id,
            'reminder_type' => 'warranty_expiry',
            'lead_days' => 7,
            'is_enabled' => true,
        ]);

        $summary = app(MaintenanceReminderDispatcher::class)->dispatchDueReminders();

        $this->assertSame(['evaluated' => 1, 'sent' => 0, 'skipped' => 1], $summary);
        $this->assertDatabaseCount('maintenance_reminders', 0);
        Notification::assertNothingSent();
    }

    public function test_admin_can_configure_category_reminder_cycles(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create(['name' => 'TEST Thiết bị di động']);

        $this->actingAs($admin)
            ->put(route('admin.maintenance-reminders.update', $category), [
                'policies' => [
                    'cleaning' => ['enabled' => '1', 'interval_months' => '6', 'lead_days' => '7'],
                    'battery_performance' => ['enabled' => '0', 'interval_months' => '', 'lead_days' => '14'],
                    'warranty_expiry' => ['enabled' => '1', 'lead_days' => '30'],
                ],
            ])
            ->assertRedirect(route('admin.maintenance-reminders.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('maintenance_reminder_policies', [
            'category_id' => $category->id,
            'reminder_type' => 'cleaning',
            'interval_months' => 6,
            'lead_days' => 7,
            'is_enabled' => true,
        ]);
        $this->assertDatabaseHas('maintenance_reminder_policies', [
            'category_id' => $category->id,
            'reminder_type' => 'battery_performance',
            'interval_months' => null,
            'is_enabled' => false,
        ]);
    }

    public function test_admin_must_enter_a_cycle_before_enabling_periodic_reminders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create(['name' => 'TEST Máy tính bảng']);

        $this->actingAs($admin)
            ->from(route('admin.maintenance-reminders.index'))
            ->put(route('admin.maintenance-reminders.update', $category), [
                'policies' => [
                    'cleaning' => ['enabled' => '1', 'interval_months' => '', 'lead_days' => '7'],
                    'battery_performance' => ['enabled' => '0', 'interval_months' => '', 'lead_days' => '14'],
                    'warranty_expiry' => ['enabled' => '0', 'lead_days' => '30'],
                ],
            ])
            ->assertRedirect(route('admin.maintenance-reminders.index'))
            ->assertSessionHasErrors('policies.cleaning.interval_months');

        $this->assertDatabaseCount('maintenance_reminder_policies', 0);
    }

    public function test_customer_can_disable_reminders_and_manage_account_notifications(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('maintenance-notification-preferences.edit'))
            ->assertOk()
            ->assertSee('SMS')
            ->assertSee('Hãy thêm số điện thoại')
            ->assertSee('chỉ được ghi log nội bộ');

        $this->put(route('maintenance-notification-preferences.update'), [
            'reminders_enabled' => '0',
            'email_enabled' => '0',
            'in_app_enabled' => '1',
            'sms_enabled' => '0',
        ])
            ->assertRedirect(route('maintenance-notification-preferences.edit'));

        $this->assertDatabaseHas('maintenance_notification_preferences', [
            'user_id' => $user->id,
            'reminders_enabled' => false,
            'email_enabled' => false,
            'in_app_enabled' => true,
            'sms_enabled' => false,
        ]);

        $user->notify(new MaintenanceReminderNotification('cleaning', 'TEST Laptop', '10/12/2026'));
        $notification = $user->notifications()->sole();

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('TEST Laptop')
            ->assertSee('Đánh dấu đã đọc');

        $this->patch(route('notifications.read', $notification->id))
            ->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_customer_cannot_enable_sms_without_a_phone_number(): void
    {
        $user = User::factory()->create(['phone' => null]);

        $this->actingAs($user)
            ->from(route('maintenance-notification-preferences.edit'))
            ->put(route('maintenance-notification-preferences.update'), [
                'reminders_enabled' => '1',
                'email_enabled' => '1',
                'in_app_enabled' => '1',
                'sms_enabled' => '1',
            ])
            ->assertRedirect(route('maintenance-notification-preferences.edit'))
            ->assertSessionHasErrors('sms_enabled');

        $this->assertDatabaseCount('maintenance_notification_preferences', 0);
    }

    public function test_sms_gateway_logs_only_a_masked_recipient_and_never_sends_externally(): void
    {
        Log::shouldReceive('info')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $message === 'SMS gateway is not configured; message logged only.'
                && $context['recipient_suffix'] === '4567'
                && str_contains($context['message'], 'TEST Laptop')
                && str_contains($context['message'], '10/12/2026'));

        $user = User::factory()->create([
            'name' => 'TEST Customer',
            'phone' => '090-123-4567',
        ]);
        $user->maintenanceNotificationPreference()->create([
            'reminders_enabled' => true,
            'email_enabled' => false,
            'in_app_enabled' => false,
            'sms_enabled' => true,
        ]);

        $user->notify(new MaintenanceReminderNotification('cleaning', 'TEST Laptop', '10/12/2026'));
    }

    /**
     * @param  array<string, mixed>  $deviceAttributes
     * @return array{Category, Device, User}
     */
    private function createTrackedDevice(array $deviceAttributes = []): array
    {
        $category = Category::factory()->create(['name' => 'TEST Laptop']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'TEST Laptop 14',
        ]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $user = User::factory()->create([
            'name' => 'TEST Customer',
            'phone' => '0901234567',
        ]);
        $startedAt = $deviceAttributes['warranty_started_at'] ?? '2025-12-10';

        $device = Device::factory()->create(array_merge([
            'product_variant_id' => $variant->id,
            'user_id' => $user->id,
            'customer_phone' => $user->phone,
            'warranty_started_at' => $startedAt,
            'warranty_months_snapshot' => 12,
            'warranty_expires_at' => '2026-12-10',
        ], $deviceAttributes));

        return [$category, $device, $user];
    }
}
