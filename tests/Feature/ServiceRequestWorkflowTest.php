<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Device;
use App\Models\DeviceServiceHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ServiceAppointmentSlot;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ServiceRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_must_sign_in_to_book_but_can_track_a_ticket_with_phone(): void
    {
        $this->get(route('service-requests.create'))
            ->assertRedirect(route('login'));

        $owner = User::factory()->create(['phone' => '0901234567']);
        $this->actingAs($owner)
            ->get(route('service-requests.create'))
            ->assertOk()
            ->assertSee('Đặt lịch dịch vụ');

        $this->actingAs($owner)
            ->post(route('service-requests.store'), $this->bookingData())
            ->assertRedirect();

        $serviceRequest = ServiceRequest::query()->sole();

        $this->post(route('service-requests.track'), [
            'ticket_code' => $serviceRequest->ticket_code,
            'customer_phone' => '090 123 4567',
        ])
            ->assertOk()
            ->assertSee($serviceRequest->ticket_code)
            ->assertSee('Chờ tiếp nhận')
            ->assertDontSee('0901234567')
            ->assertDontSee($serviceRequest->device_name)
            ->assertDontSee($serviceRequest->description);
    }

    public function test_ticket_tracking_is_rate_limited_per_code_and_phone(): void
    {
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post(route('service-requests.track'), [
                'ticket_code' => 'TEST-NO-TICKET-01',
                'customer_phone' => '0901234567',
            ])->assertOk();
        }

        $this->post(route('service-requests.track'), [
            'ticket_code' => 'TEST-NO-TICKET-01',
            'customer_phone' => '0901234567',
        ])->assertStatus(429);
    }

    public function test_booking_locks_slot_capacity_and_records_initial_history(): void
    {
        $slot = $this->createSlot(['capacity' => 1]);
        $firstCustomer = User::factory()->create(['phone' => '0901111111']);
        $secondCustomer = User::factory()->create(['phone' => '0902222222']);

        $this->actingAs($firstCustomer)
            ->post(route('service-requests.store'), $this->bookingData($slot))
            ->assertRedirect();

        $this->actingAs($secondCustomer)
            ->from(route('service-requests.create'))
            ->post(route('service-requests.store'), $this->bookingData($slot))
            ->assertRedirect(route('service-requests.create'))
            ->assertSessionHasErrors('service_appointment_slot_id');

        $serviceRequest = ServiceRequest::query()->sole();
        $this->assertSame('pending_intake', $serviceRequest->status);
        $this->assertSame($firstCustomer->id, $serviceRequest->user_id);
        $this->assertDatabaseHas('service_request_histories', [
            'service_request_id' => $serviceRequest->id,
            'actor_id' => $firstCustomer->id,
            'from_status' => null,
            'to_status' => 'pending_intake',
        ]);

        $this->actingAs($firstCustomer)
            ->get(route('service-requests.show', $serviceRequest->ticket_code))
            ->assertOk()
            ->assertSee($serviceRequest->ticket_code);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.service-requests.index'))
            ->assertOk()
            ->assertSee($serviceRequest->ticket_code);
        $this->get(route('admin.service-requests.show', $serviceRequest))
            ->assertOk()
            ->assertSee('Cập nhật trạng thái');
        $this->get(route('admin.service-slots.index'))
            ->assertOk()
            ->assertSee('Quản lý khung giờ');
    }

    public function test_home_visit_requires_the_branch_province(): void
    {
        $slot = $this->createSlot([
            'method' => 'home_visit',
            'branch_id' => $this->createBranch(['province' => 'Tỉnh Khánh Hòa'])->id,
        ]);
        $customer = User::factory()->create(['phone' => '0901234567']);

        $this->actingAs($customer)
            ->from(route('service-requests.create'))
            ->post(route('service-requests.store'), $this->bookingData($slot, [
                'service_address' => 'TEST 01 Nguyễn Trãi',
                'service_province' => 'Thành phố Hồ Chí Minh',
            ]))
            ->assertRedirect(route('service-requests.create'))
            ->assertSessionHasErrors('service_province');

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_quote_must_be_approved_by_the_owner_before_repair_starts(): void
    {
        $customer = User::factory()->create(['phone' => '0901234567']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($customer)
            ->post(route('service-requests.store'), $this->bookingData())
            ->assertRedirect();
        $serviceRequest = ServiceRequest::query()->sole();

        $this->actingAs($admin)
            ->patch(route('admin.service-requests.status.update', $serviceRequest), ['status' => 'accepted'])
            ->assertRedirect();
        $this->patch(route('admin.service-requests.status.update', $serviceRequest), ['status' => 'inspecting'])
            ->assertRedirect();
        $this->post(route('admin.service-requests.quote', $serviceRequest), [
            'labor_amount' => 250000,
            'parts_amount' => 850000,
            'parts_required' => '1',
            'parts_description' => 'TEST pin thay thế',
            'quote_note' => 'TEST báo giá',
        ])->assertRedirect();

        $serviceRequest->refresh();
        $this->assertSame('awaiting_customer_approval', $serviceRequest->status);
        $this->actingAs($customer)
            ->get(route('service-requests.show', $serviceRequest->ticket_code))
            ->assertOk()
            ->assertSee('Báo giá cần xác nhận')
            ->assertSee('1.100.000 ₫');
        $this->actingAs($admin);
        $this->patch(route('admin.service-requests.status.update', $serviceRequest), ['status' => 'repairing'])
            ->assertSessionHasErrors('status');
        $this->assertSame('awaiting_customer_approval', $serviceRequest->fresh()->status);
        $this->post(route('service-requests.track'), [
            'ticket_code' => $serviceRequest->ticket_code,
            'customer_phone' => '0901234567',
        ])
            ->assertOk()
            ->assertDontSee('850,000')
            ->assertDontSee('TEST pin thay thế')
            ->assertDontSee('TEST báo giá')
            ->assertDontSee('0901234567');

        $otherCustomer = User::factory()->create();
        $this->actingAs($otherCustomer)
            ->post(route('service-requests.quote-response', $serviceRequest->ticket_code), [
                'decision' => 'approve',
            ])
            ->assertNotFound();

        $this->actingAs($customer)
            ->post(route('service-requests.quote-response', $serviceRequest->ticket_code), [
                'decision' => 'approve',
                'note' => 'TEST đồng ý',
            ])
            ->assertRedirect(route('service-requests.show', $serviceRequest->ticket_code));

        $this->assertSame('waiting_parts', $serviceRequest->fresh()->status);
        $this->assertNotNull($serviceRequest->fresh()->customer_approved_at);
        $this->post(route('service-requests.track'), [
            'ticket_code' => $serviceRequest->ticket_code,
            'customer_phone' => '0901234567',
        ])->assertOk()->assertDontSee('TEST đồng ý');
        $this->actingAs($customer)
            ->get(route('service-requests.show', $serviceRequest->ticket_code))
            ->assertOk()
            ->assertSee('TEST đồng ý');
    }

    public function test_completing_a_linked_device_service_adds_to_warranty_history(): void
    {
        $customer = User::factory()->create(['phone' => '0901234567']);
        $admin = User::factory()->create(['role' => 'admin']);
        $device = $this->createDevice($customer);
        $slot = $this->createSlot();

        $this->actingAs($customer)
            ->post(route('service-requests.store'), $this->bookingData($slot, ['device_id' => $device->id]))
            ->assertRedirect();
        $serviceRequest = ServiceRequest::query()->sole();

        $this->actingAs($admin);
        foreach (['accepted', 'inspecting', 'repairing', 'repaired', 'ready_for_handover', 'completed'] as $status) {
            $this->patch(route('admin.service-requests.status.update', $serviceRequest), [
                'status' => $status,
                'internal_note' => $status === 'completed' ? 'TEST ghi chú nội bộ' : null,
                'customer_note' => $status === 'completed' ? 'TEST đã thay pin' : null,
                'parts_replaced' => $status === 'repaired' ? 'TEST pin mới' : null,
            ])->assertRedirect();
        }

        $this->assertSame('completed', $serviceRequest->fresh()->status);
        $this->assertDatabaseHas('device_service_histories', [
            'service_request_id' => $serviceRequest->id,
            'device_id' => $device->id,
            'service_type' => 'repair',
            'description' => 'TEST đã thay pin',
            'parts_replaced' => 'TEST pin mới',
        ]);
        $this->assertDatabaseMissing('device_service_histories', [
            'service_request_id' => $serviceRequest->id,
            'description' => 'TEST ghi chú nội bộ',
        ]);
    }

    public function test_admin_cannot_reduce_slot_capacity_below_existing_bookings(): void
    {
        $slot = $this->createSlot(['capacity' => 2]);
        foreach (['0901111111', '0902222222'] as $phone) {
            $customer = User::factory()->create(['phone' => $phone]);
            $this->actingAs($customer)
                ->post(route('service-requests.store'), $this->bookingData($slot, ['customer_phone' => $phone]))
                ->assertRedirect();
        }

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->from(route('admin.service-slots.index'))
            ->put(route('admin.service-slots.update', $slot), [
                'branch_id' => $slot->branch_id,
                'method' => $slot->method,
                'starts_at' => $slot->starts_at->format('Y-m-d\TH:i'),
                'ends_at' => $slot->ends_at->format('Y-m-d\TH:i'),
                'capacity' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.service-slots.index'))
            ->assertSessionHasErrors('capacity');

        $this->assertSame(2, $slot->fresh()->capacity);
    }

    public function test_booking_rejects_more_than_five_photos(): void
    {
        $customer = User::factory()->create(['phone' => '0901234567']);
        $photos = [];
        for ($index = 1; $index <= 6; $index++) {
            $photos[] = UploadedFile::fake()->image('TEST-photo-'.$index.'.png');
        }

        $this->actingAs($customer)
            ->from(route('service-requests.create'))
            ->post(route('service-requests.store'), $this->bookingData(null, ['photos' => $photos]))
            ->assertRedirect(route('service-requests.create'))
            ->assertSessionHasErrors('photos');

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_invalid_zero_device_id_is_rejected_without_a_manual_device_name(): void
    {
        $customer = User::factory()->create(['phone' => '0901234567']);
        $data = $this->bookingData(null, ['device_id' => '0']);
        unset($data['manual_device_name']);

        $this->actingAs($customer)
            ->from(route('service-requests.create'))
            ->post(route('service-requests.store'), $data)
            ->assertRedirect(route('service-requests.create'))
            ->assertSessionHasErrors('device_id');

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_uploaded_photo_is_removed_when_request_transaction_rolls_back(): void
    {
        Storage::fake('local');
        Event::listen('eloquent.creating: '.ServiceRequestAttachment::class, static function (): never {
            throw new RuntimeException('TEST attachment insert failure');
        });
        $customer = User::factory()->create(['phone' => '0901234567']);

        try {
            $this->withoutExceptionHandling()
                ->actingAs($customer)
                ->post(route('service-requests.store'), $this->bookingData(null, [
                    'photos' => [UploadedFile::fake()->image('TEST-rollback.png')],
                ]));
            $this->fail('The simulated attachment failure should abort the request.');
        } catch (RuntimeException $exception) {
            $this->assertSame('TEST attachment insert failure', $exception->getMessage());
        }

        $this->assertDatabaseCount('service_requests', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_stage_two_migration_can_roll_back_without_losing_existing_device_history(): void
    {
        $customer = User::factory()->create(['phone' => '0901234567']);
        $device = $this->createDevice($customer);
        $history = DeviceServiceHistory::query()->create([
            'device_id' => $device->id,
            'service_type' => 'cleaning',
            'description' => 'TEST lịch sử trước Giai đoạn 2',
            'serviced_at' => today()->subDay(),
        ]);
        $migration = require database_path('migrations/2026_12_10_143021_create_service_request_workflow_tables.php');

        $migration->down();

        $this->assertFalse(Schema::hasTable('service_requests'));
        $this->assertFalse(Schema::hasColumn('device_service_histories', 'service_request_id'));
        $this->assertDatabaseHas('device_service_histories', [
            'id' => $history->id,
            'description' => 'TEST lịch sử trước Giai đoạn 2',
        ]);

        $migration->up();

        $this->assertTrue(Schema::hasTable('service_requests'));
        $this->assertTrue(Schema::hasColumn('device_service_histories', 'service_request_id'));
        $this->assertDatabaseHas('device_service_histories', [
            'id' => $history->id,
            'description' => 'TEST lịch sử trước Giai đoạn 2',
        ]);
    }

    public function test_attachment_is_private_and_only_owner_or_authorized_staff_can_download_it(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['phone' => '0901234567']);

        $this->actingAs($customer)
            ->post(route('service-requests.store'), $this->bookingData(null, [
                'photos' => [UploadedFile::fake()->image('TEST-photo.png')],
            ]))
            ->assertRedirect();

        $serviceRequest = ServiceRequest::query()->with('attachments')->sole();
        $attachment = $serviceRequest->attachments->sole();
        Storage::disk('local')->assertExists($attachment->path);

        $otherCustomer = User::factory()->create();
        $this->actingAs($otherCustomer)
            ->get(route('service-request-attachments.show', $attachment))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('service-request-attachments.show', $attachment))
            ->assertOk();
    }

    private function bookingData(?ServiceAppointmentSlot $slot = null, array $overrides = []): array
    {
        $slot ??= $this->createSlot();

        return [
            'service_appointment_slot_id' => $slot->id,
            'service_type' => 'repair',
            'manual_device_name' => 'TEST Laptop',
            'serial_number' => 'TEST-SERIAL-0001',
            'imei' => '',
            'customer_phone' => '0901234567',
            'description' => 'TEST không khởi động được',
            'service_address' => '',
            'service_province' => '',
            ...$overrides,
        ];
    }

    private function createBranch(array $attributes = []): Branch
    {
        return Branch::query()->create([
            'code' => 'TEST-BR-'.fake()->unique()->numerify('####'),
            'name' => 'TEST Chi nhánh',
            'phone' => '0901234567',
            'province' => 'Tỉnh Khánh Hòa',
            'ward' => 'Phường Nha Trang',
            'street_address' => 'TEST 01 Nguyễn Trãi',
            'is_default' => false,
            'is_active' => true,
            ...$attributes,
        ]);
    }

    private function createSlot(array $attributes = []): ServiceAppointmentSlot
    {
        $branchId = $attributes['branch_id'] ?? $this->createBranch()->id;
        $startsAt = now()->addDays(3)->startOfHour();

        return ServiceAppointmentSlot::query()->create([
            'branch_id' => $branchId,
            'method' => 'branch_dropoff',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'capacity' => 2,
            'is_active' => true,
            ...$attributes,
        ]);
    }

    private function createDevice(User $owner): Device
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'TEST Laptop warranty',
            'warranty_months' => 12,
            'tracks_devices' => true,
        ]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        return Device::factory()->create([
            'product_variant_id' => $variant->id,
            'user_id' => $owner->id,
            'customer_phone' => $owner->phone,
            'warranty_started_at' => today()->subMonth(),
            'warranty_months_snapshot' => 12,
            'warranty_expires_at' => today()->addMonths(11),
        ]);
    }
}
