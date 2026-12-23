<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Device;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\WarrantyRequestReviewedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WarrantyClaimTest extends TestCase
{
    use RefreshDatabase;

    private function createDeviceForUser(User $user, bool $expired = false): Device
    {
        $category = Category::query()->create([
            'name' => 'Điện thoại',
            'slug' => 'dien-thoai-'.uniqid(),
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'iPhone 16 Pro',
            'slug' => 'iphone-16-pro-'.uniqid(),
            'sku_master' => 'SKU-'.uniqid(),
            'base_price' => 28990000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'IP16P-'.uniqid(),
            'price' => 28990000,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        return Device::query()->create([
            'product_variant_id' => $variant->id,
            'user_id' => $user->id,
            'customer_phone' => '0901234567',
            'warranty_code' => 'BH'.strtoupper(substr(uniqid(), -8)),
            'status' => 'active',
            'warranty_started_at' => $expired ? now()->subMonths(14)->toDateString() : now()->subDays(5)->toDateString(),
            'warranty_months_snapshot' => 12,
            'warranty_expires_at' => $expired ? now()->subMonths(2)->toDateString() : now()->addMonths(11)->toDateString(),
        ]);
    }

    public function test_customer_can_submit_warranty_claim_and_admin_can_approve_with_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create(['phone' => '0901234567']);
        $admin = User::factory()->create(['role' => 'admin']);
        $device = $this->createDeviceForUser($user);
        $branch = Branch::query()->create([
            'name' => 'Chi nhánh Quận 1',
            'code' => 'Q1-'.uniqid(),
            'phone' => '0281234567',
            'province' => 'TP. Hồ Chí Minh',
            'ward' => 'Phường Bến Nghé',
            'street_address' => '123 Lê Lợi',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('warranty-claims.store'), [
                'device_id' => $device->id,
                'issue_category' => 'power_no_boot',
                'service_method' => 'branch_dropoff',
                'branch_id' => $branch->id,
                'customer_phone' => '0901234567',
                'description' => 'Loa ngoài bị rè khi mở âm lượng lớn.',
            ])
            ->assertRedirect();

        $claim = ServiceRequest::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertSame('warranty', $claim->service_type);
        $this->assertSame('power_no_boot', $claim->issue_category);
        $this->assertSame('pending', $claim->warranty_approval_status);
        $this->assertSame('pending_intake', $claim->status);
        $this->assertSame($device->id, $claim->device_id);

        $this->actingAs($admin)
            ->post(route('admin.warranty-claims.approve', $claim))
            ->assertRedirect(route('admin.warranty-claims.show', $claim));

        $claim->refresh();
        $this->assertSame('approved', $claim->warranty_approval_status);
        $this->assertSame('accepted', $claim->status);
        $this->assertSame($admin->id, $claim->reviewed_by);
        $this->assertNotNull($claim->reviewed_at);

        Notification::assertSentTo(
            $user,
            WarrantyRequestReviewedNotification::class,
            function (WarrantyRequestReviewedNotification $notification) use ($user, $claim): bool {
                $payload = $notification->toArray($user);

                return $payload['ticket_code'] === $claim->ticket_code
                    && $payload['approval_status'] === 'approved';
            }
        );
    }

    public function test_admin_can_reject_warranty_claim_with_reason_and_notify_customer(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $device = $this->createDeviceForUser($user);

        $claim = ServiceRequest::query()->create([
            'ticket_code' => 'BH-TEST001',
            'user_id' => $user->id,
            'device_id' => $device->id,
            'service_type' => 'warranty',
            'issue_category' => 'screen_display',
            'service_method' => 'ship_in',
            'status' => 'pending_intake',
            'warranty_approval_status' => 'pending',
            'device_name' => 'iPhone 16 Pro',
            'customer_phone' => '0901234567',
            'description' => 'Màn hình bị sọc.',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.warranty-claims.reject', $claim), [
                'rejection_reason' => '',
            ])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($admin)
            ->post(route('admin.warranty-claims.reject', $claim), [
                'rejection_reason' => 'Lỗi vật lý do rơi vỡ / vào nước',
            ])
            ->assertRedirect(route('admin.warranty-claims.show', $claim));

        $claim->refresh();
        $this->assertSame('rejected', $claim->warranty_approval_status);
        $this->assertSame('cancelled', $claim->status);
        $this->assertSame('Lỗi vật lý do rơi vỡ / vào nước', $claim->rejection_reason);

        Notification::assertSentTo(
            $user,
            WarrantyRequestReviewedNotification::class,
            function (WarrantyRequestReviewedNotification $notification) use ($user): bool {
                $payload = $notification->toArray($user);

                return $payload['approval_status'] === 'rejected'
                    && str_contains($payload['message'], 'Lỗi vật lý do rơi vỡ / vào nước');
            }
        );
    }

    public function test_customer_cannot_submit_warranty_claim_for_expired_device(): void
    {
        $user = User::factory()->create();
        $expiredDevice = $this->createDeviceForUser($user, expired: true);

        $this->actingAs($user)
            ->post(route('warranty-claims.store'), [
                'device_id' => $expiredDevice->id,
                'issue_category' => 'battery_charging',
                'service_method' => 'ship_in',
                'customer_phone' => '0901234567',
                'description' => 'Pin chai.',
            ])
            ->assertSessionHasErrors('device_id');

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_customer_cannot_submit_duplicate_open_warranty_claim_for_same_device(): void
    {
        $user = User::factory()->create();
        $device = $this->createDeviceForUser($user);

        ServiceRequest::query()->create([
            'ticket_code' => 'BH-OPEN001',
            'user_id' => $user->id,
            'device_id' => $device->id,
            'service_type' => 'warranty',
            'issue_category' => 'screen_display',
            'service_method' => 'ship_in',
            'status' => 'pending_intake',
            'warranty_approval_status' => 'pending',
            'device_name' => 'iPhone 16 Pro',
            'customer_phone' => '0901234567',
            'description' => 'Màn hình bị sọc.',
        ]);

        $this->actingAs($user)
            ->post(route('warranty-claims.store'), [
                'device_id' => $device->id,
                'issue_category' => 'battery_charging',
                'service_method' => 'ship_in',
                'customer_phone' => '0901234567',
                'description' => 'Pin chai.',
            ])
            ->assertSessionHasErrors('device_id');

        $this->assertDatabaseCount('service_requests', 1);
    }

    public function test_admin_can_assign_imei_when_approving_warranty_claim_and_prevents_duplicates(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $firstDevice = $this->createDeviceForUser($user);
        $secondDevice = $this->createDeviceForUser($user);

        $firstDevice->forceFill(['imei' => '358912098700111'])->save();

        $claim = ServiceRequest::query()->create([
            'ticket_code' => 'BH-IMEI001',
            'user_id' => $user->id,
            'device_id' => $secondDevice->id,
            'service_type' => 'warranty',
            'issue_category' => 'screen_display',
            'service_method' => 'ship_in',
            'status' => 'pending_intake',
            'warranty_approval_status' => 'pending',
            'device_name' => 'iPhone 16 Pro',
            'imei' => '358912098700222',
            'customer_phone' => '0901234567',
            'description' => 'Lỗi cảm ứng.',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.warranty-claims.approve', $claim), [
                'imei' => '358912098700111',
            ])
            ->assertSessionHasErrors('imei');

        $this->actingAs($admin)
            ->post(route('admin.warranty-claims.approve', $claim), [
                'imei' => '358912098700222',
            ])
            ->assertRedirect(route('admin.warranty-claims.show', $claim));

        $this->assertSame('358912098700222', $secondDevice->fresh()->imei);
        $this->assertSame('approved', $claim->fresh()->warranty_approval_status);
    }
}
