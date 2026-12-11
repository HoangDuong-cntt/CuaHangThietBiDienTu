<?php

namespace Tests\Feature;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Device;
use App\Models\DeviceServiceHistory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ServiceAppointmentSlot;
use App\Models\User;
use App\Services\DeviceRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DeviceWarrantyTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_serial_lookup_only_shows_warranty_status(): void
    {
        $device = $this->createDevice();
        DeviceServiceHistory::query()->create([
            'device_id' => $device->id,
            'service_type' => 'repair',
            'description' => 'TEST private repair detail',
            'serviced_at' => today()->subDay(),
        ]);

        $this->post(route('warranty.lookup'), [
            'identifier' => $device->serial_number,
        ])
            ->assertOk()
            ->assertSee('Còn bảo hành')
            ->assertSee($device->warranty_expires_at->format('d/m/Y'))
            ->assertDontSee('TEST private repair detail')
            ->assertDontSee($device->customer_phone)
            ->assertSee($device->variant->product->name);
    }

    public function test_guest_must_sign_in_to_search_by_phone(): void
    {
        $device = $this->createDevice();

        $this->post(route('warranty.lookup'), [
            'identifier' => $device->customer_phone,
        ])
            ->assertRedirect(route('login'));
    }

    public function test_warranty_lookup_is_limited_per_identifier(): void
    {
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->from(route('warranty.form'))
                ->post(route('warranty.lookup'), [
                    'identifier' => 'TEST-NOT-FOUND-0001',
                ])
                ->assertRedirect(route('warranty.form'));
        }

        $this->post(route('warranty.lookup'), [
            'identifier' => 'test-not-found-0001',
        ])->assertStatus(429);
    }

    public function test_signed_in_owner_can_search_by_phone_and_view_service_history(): void
    {
        $owner = User::factory()->create(['phone' => '0901234567']);
        $device = $this->createDevice([
            'user_id' => $owner->id,
            'customer_phone' => $owner->phone,
        ]);
        DeviceServiceHistory::query()->create([
            'device_id' => $device->id,
            'service_type' => 'parts_replacement',
            'description' => 'TEST thay pin',
            'parts_replaced' => 'TEST pin',
            'serviced_at' => today()->subDay(),
        ]);

        $this->actingAs($owner)
            ->post(route('warranty.lookup'), [
                'identifier' => $owner->phone,
            ])
            ->assertOk()
            ->assertSee('TEST thay pin')
            ->assertSee('TEST pin')
            ->assertSee($device->serial_number);
    }

    public function test_signed_in_customer_cannot_search_using_another_phone_number(): void
    {
        $owner = User::factory()->create(['phone' => '0901111111']);
        $otherDevice = $this->createDevice([
            'user_id' => User::factory()->create(['phone' => '0902222222'])->id,
            'customer_phone' => '0902222222',
        ]);

        $this->actingAs($owner)
            ->from(route('warranty.form'))
            ->post(route('warranty.lookup'), [
                'identifier' => $otherDevice->customer_phone,
            ])
            ->assertRedirect(route('warranty.form'))
            ->assertSessionHasErrors('lookup');
    }

    public function test_delivery_creates_a_unique_code_for_every_unit_and_completion_does_not_duplicate_them(): void
    {
        Mail::fake();
        $product = $this->createTrackedProduct();
        $product->update(['tracks_devices' => false]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $order = Order::factory()->create([
            'status' => 'shipping',
            'receiver_phone' => '0901234567',
        ]);
        $item = $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'unit_price' => 12000000,
            'total_price' => 24000000,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $deliveredAt = now();

        $this->actingAs($admin)
            ->patch(route('admin.orders.status.update', $order->order_code), [
                'status' => 'delivered',
            ])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $devices = Device::query()->orderBy('id')->get();
        $this->assertCount(2, $devices);
        $device = $devices->first();
        $this->assertNotSame($devices->first()->warranty_code, $devices->last()->warranty_code);
        foreach ($devices as $registeredDevice) {
            $this->assertMatchesRegularExpression('/^BH-[A-HJKMNP-Z2-9]{4}-[A-HJKMNP-Z2-9]{4}$/', $registeredDevice->warranty_code);
            $this->assertDoesNotMatchRegularExpression('/[01OIL]/', $registeredDevice->warranty_code);
            $this->assertNull($registeredDevice->serial_number);
            $this->assertNull($registeredDevice->imei);
        }
        $this->assertSame($order->user_id, $device->user_id);
        $this->assertSame('0901234567', $device->customer_phone);
        $this->assertSame($deliveredAt->toDateString(), $device->warranty_started_at->toDateString());
        $this->assertSame(24, $device->warranty_months_snapshot);
        $this->assertSame(
            $deliveredAt->copy()->addMonths(24)->toDateString(),
            $device->warranty_expires_at->toDateString(),
        );
        $this->assertSame($device->warranty_expires_at->toDateString(), $item->fresh()->warranty_expires_at->toDateString());

        $codes = $devices->pluck('warranty_code')->all();
        Mail::assertQueued(
            OrderStatusUpdatedMail::class,
            fn (OrderStatusUpdatedMail $mail): bool => $mail->order->is($order)
                && $mail->order->status === 'delivered',
        );
        $deliveryEmail = (new OrderStatusUpdatedMail($order->fresh()))->render();
        $this->assertStringContainsString($device->warranty_code, $deliveryEmail);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'completed'])
            ->assertRedirect(route('admin.orders.show', $order->order_code));
        $this->assertSame($codes, Device::query()->orderBy('id')->pluck('warranty_code')->all());
    }

    public function test_warranty_code_accepts_lowercase_and_missing_separators(): void
    {
        $device = $this->createDevice(['warranty_code' => 'BH-ABCD-EFGH']);

        $this->post(route('warranty.lookup'), ['identifier' => 'bhabcdefgh'])
            ->assertOk()
            ->assertSee($device->variant->product->name)
            ->assertSee($device->warranty_expires_at->format('d/m/Y'))
            ->assertDontSee($device->customer_phone);

        $this->assertNull(DeviceRegistrationService::normalizeWarrantyCode('BH-AB1D-EFGH'));
    }

    public function test_delivery_uses_the_warranty_term_snapshotted_when_the_order_was_placed(): void
    {
        $product = $this->createTrackedProduct();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $order = Order::factory()->create(['status' => 'shipping']);
        $item = $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 12000000,
            'total_price' => 12000000,
            'warranty_months_snapshot' => 18,
        ]);
        $product->update(['warranty_months' => 3]);
        $deliveredAt = now();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'delivered'])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $device = Device::query()->sole();
        $this->assertSame(18, $device->warranty_months_snapshot);
        $this->assertSame($deliveredAt->copy()->addMonths(18)->toDateString(), $device->warranty_expires_at->toDateString());
    }

    public function test_delivery_attaches_existing_order_device_and_preserves_its_identifier(): void
    {
        $product = $this->createTrackedProduct();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $order = Order::factory()->create(['status' => 'shipping']);
        $item = $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 12000000,
            'total_price' => 12000000,
        ]);
        $existingDevice = Device::factory()->create([
            'product_variant_id' => $variant->id,
            'order_id' => $order->id,
            'order_item_id' => null,
            'user_id' => $order->user_id,
            'customer_phone' => $order->receiver_phone,
            'serial_number' => 'TEST-EXISTING-SERIAL',
            'warranty_code' => null,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status.update', $order->order_code), ['status' => 'delivered'])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $this->assertDatabaseCount('devices', 1);
        $this->assertSame($item->id, $existingDevice->fresh()->order_item_id);
        $this->assertSame('TEST-EXISTING-SERIAL', $existingDevice->fresh()->serial_number);
        $this->assertNotNull($existingDevice->fresh()->warranty_code);
    }

    public function test_admin_can_add_a_previously_sold_device_without_serial_or_imei(): void
    {
        $product = $this->createTrackedProduct();
        $product->update(['tracks_devices' => false]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.devices.index'))
            ->assertOk()
            ->assertSee('Đăng ký thiết bị đã bán trước đây');

        $this->actingAs($admin)
            ->post(route('admin.devices.store'), [
                'product_variant_id' => $variant->id,
                'customer_phone' => '0901234567',
                'warranty_started_at' => '2025-01-15',
                'warranty_months_snapshot' => 18,
            ])
            ->assertRedirect(route('admin.devices.index'));

        $device = Device::query()->sole();

        $this->assertNull($device->order_id);
        $this->assertNotNull($device->warranty_code);
        $this->assertNull($device->serial_number);
        $this->assertNull($device->imei);
        $this->assertSame('0901234567', $device->customer_phone);
        $this->assertSame('2025-01-15', $device->warranty_started_at->toDateString());
        $this->assertSame(18, $device->warranty_months_snapshot);
        $this->assertSame('2026-07-15', $device->warranty_expires_at->toDateString());
    }

    public function test_admin_return_action_locks_a_device_code_explicitly(): void
    {
        $device = $this->createDevice();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.devices.return', $device), ['lock_reason' => 'TEST khách trả hàng'])
            ->assertRedirect(route('admin.devices.index'));

        $this->assertSame('returned', $device->fresh()->status);
        $this->assertSame('TEST khách trả hàng', $device->fresh()->lock_reason);
        $this->assertNotNull($device->fresh()->locked_at);
        $this->assertSame($admin->id, $device->fresh()->locked_by);
    }

    public function test_admin_replacement_locks_old_code_and_preserves_expiry_on_new_device(): void
    {
        $device = $this->createDevice();
        $replacementVariant = ProductVariant::factory()->create(['product_id' => $device->variant->product_id]);
        $admin = User::factory()->create(['role' => 'admin']);
        $expiresAt = $device->warranty_expires_at->toDateString();

        $this->actingAs($admin)
            ->post(route('admin.devices.replace', $device), [
                'product_variant_id' => $replacementVariant->id,
                'lock_reason' => 'TEST đổi máy 1-1',
                'serial_number' => '',
                'imei' => '',
            ])
            ->assertRedirect(route('admin.devices.index'))
            ->assertSessionHas('status', 'Đã khóa mã cũ và cấp mã mới. Hạn bảo hành được giữ nguyên.');

        $replacement = Device::query()->where('replaces_device_id', $device->id)->sole();
        $this->assertSame('replaced', $device->fresh()->status);
        $this->assertSame('active', $replacement->status);
        $this->assertNotSame($device->warranty_code, $replacement->warranty_code);
        $this->assertSame($expiresAt, $replacement->warranty_expires_at->toDateString());
    }

    public function test_customer_can_view_my_devices_with_service_booking_link(): void
    {
        $owner = User::factory()->create();
        $device = $this->createDevice(['user_id' => $owner->id]);
        $branch = Branch::query()->create([
            'code' => 'TEST-BR-'.fake()->unique()->numerify('####'),
            'name' => 'TEST Chi nhánh',
            'phone' => '0901234567',
            'province' => 'Tỉnh Khánh Hòa',
            'ward' => 'Phường Nha Trang',
            'street_address' => 'TEST 01 Nguyễn Trãi',
            'is_default' => false,
            'is_active' => true,
        ]);
        $startsAt = now()->addDays(3)->startOfHour();
        ServiceAppointmentSlot::query()->create([
            'branch_id' => $branch->id,
            'method' => 'branch_dropoff',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'capacity' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('devices.index'))
            ->assertOk()
            ->assertSee('Thiết bị của tôi')
            ->assertSee($device->warranty_code)
            ->assertSee(route('service-requests.create', ['device_id' => $device->id]));

        $this->actingAs($owner)
            ->get(route('service-requests.create', ['device_id' => $device->id]))
            ->assertOk()
            ->assertViewHas('selectedDeviceId', fn ($selectedDeviceId): bool => (int) $selectedDeviceId === (int) $device->id)
            ->assertSee('value="'.$device->id.'" selected', false);
    }

    public function test_backfill_defaults_to_preview_and_apply_is_idempotent(): void
    {
        $product = $this->createTrackedProduct();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $order = Order::factory()->create([
            'status' => 'delivered',
            'delivered_at' => '2025-02-01 10:00:00',
        ]);
        $item = $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'unit_price' => 12000000,
            'total_price' => 24000000,
            'warranty_months_snapshot' => 24,
        ]);
        $existingDevice = Device::factory()->create([
            'product_variant_id' => $variant->id,
            'order_id' => $order->id,
            'order_item_id' => null,
            'user_id' => $order->user_id,
            'customer_phone' => $order->receiver_phone,
            'warranty_code' => null,
        ]);

        $this->assertSame(0, Artisan::call('app:backfill-warranty-codes'));
        $previewOutput = Artisan::output();
        $this->assertStringContainsString('chưa ghi dữ liệu', $previewOutput);
        $this->assertStringContainsString('tạo 1 thiết bị · cấp 2 mã', $previewOutput);
        $this->assertDatabaseCount('devices', 1);
        $this->assertNull($existingDevice->fresh()->warranty_code);

        $this->assertSame(0, Artisan::call('app:backfill-warranty-codes', ['--apply' => true]));
        $codes = Device::query()->orderBy('id')->pluck('warranty_code')->all();
        $this->assertCount(2, $codes);
        $this->assertSame($item->id, $existingDevice->fresh()->order_item_id);
        $this->assertNotNull($existingDevice->fresh()->warranty_code);
        $this->assertSame(0, Artisan::call('app:backfill-warranty-codes', ['--apply' => true]));
        $this->assertSame($codes, Device::query()->orderBy('id')->pluck('warranty_code')->all());
    }

    public function test_backfill_skips_orders_without_reliable_delivery_date(): void
    {
        $product = $this->createTrackedProduct();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $order = Order::factory()->create(['status' => 'completed']);
        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 12000000,
            'total_price' => 12000000,
        ]);

        $this->assertSame(1, Artisan::call('app:backfill-warranty-codes', ['--apply' => true]));
        $this->assertStringContainsString('thiếu ngày giao đáng tin cậy', Artisan::output());
        $this->assertDatabaseCount('devices', 0);
    }

    public function test_admin_can_record_a_test_service_history_for_a_device(): void
    {
        $device = $this->createDevice();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.devices.histories.store', $device), [
                'service_type' => 'cleaning',
                'description' => 'TEST vệ sinh quạt tản nhiệt',
                'parts_replaced' => '',
                'serviced_at' => today()->subDay()->toDateString(),
            ])
            ->assertRedirect(route('admin.devices.index'));

        $this->assertDatabaseHas('device_service_histories', [
            'device_id' => $device->id,
            'service_type' => 'cleaning',
            'description' => 'TEST vệ sinh quạt tản nhiệt',
            'created_by' => $admin->id,
        ]);
    }

    private function createDevice(array $attributes = []): Device
    {
        $product = $this->createTrackedProduct();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $owner = User::factory()->create(['phone' => '0901234567']);

        return Device::factory()->create([
            'product_variant_id' => $variant->id,
            'user_id' => $owner->id,
            'customer_phone' => $owner->phone,
            ...$attributes,
        ]);
    }

    private function createTrackedProduct(): Product
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();

        return Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'TEST Phone',
            'warranty_months' => 24,
            'tracks_devices' => true,
        ]);
    }
}
