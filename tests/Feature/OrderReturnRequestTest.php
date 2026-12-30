<?php

namespace Tests\Feature;

use App\Mail\OrderReturnStatusMail;
use App\Models\Branch;
use App\Models\Device;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturnRequest;
use App\Models\OrderReturnRequestItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\OrderReturnStatusNotification;
use App\Services\LoyaltyLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderReturnRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_change_of_mind_request_is_rejected_after_seven_days(): void
    {
        $user = User::factory()->create();
        [$order, $orderItem] = $this->createDeliveredOrder($user, deliveredAt: now()->subDays(8));

        $this->actingAs($user)
            ->post(route('orders.returns.store', $order->order_code), $this->returnPayload($orderItem))
            ->assertSessionHasErrors('request_type');

        $this->assertDatabaseCount('order_return_requests', 0);
    }

    public function test_defective_product_request_can_be_submitted_after_seven_days(): void
    {
        $user = User::factory()->create();
        [$order, $orderItem] = $this->createDeliveredOrder($user, deliveredAt: now()->subDays(8));
        $payload = $this->returnPayload($orderItem);
        $payload['request_type'] = OrderReturnRequest::TYPE_DEFECTIVE;

        $this->actingAs($user)
            ->post(route('orders.returns.store', $order->order_code), $payload)
            ->assertRedirect(route('orders.show', $order->order_code));

        $this->assertDatabaseHas('order_return_requests', [
            'order_id' => $order->id,
            'request_type' => OrderReturnRequest::TYPE_DEFECTIVE,
            'status' => OrderReturnRequest::STATUS_REQUESTED,
        ]);
        $this->assertDatabaseHas('order_return_request_histories', [
            'order_return_request_id' => $this->returnRequestIdForOrder($order),
            'actor_id' => $user->id,
            'event' => 'submitted',
            'to_status' => OrderReturnRequest::STATUS_REQUESTED,
        ]);
        $this->assertSame(1, $user->notifications()->where('type', OrderReturnStatusNotification::class)->count());
    }

    public function test_change_of_mind_refund_uses_net_paid_amount_and_restores_points(): void
    {
        $user = User::factory()->create();
        [$order, $orderItem] = $this->createDeliveredOrder($user, [
            'discount_amount' => 100,
            'loyalty_discount_amount' => 100,
            'total_amount' => 900,
        ]);
        $loyaltyLedger = app(LoyaltyLedgerService::class);
        $loyaltyLedger->awardPending($user, 100, 'test:earned-points', availableAt: now());
        $loyaltyLedger->activateDuePoints();
        $loyaltyLedger->redeem($user, 10, 'order:'.$order->id.':redeem', $order);
        $membership = $user->loyaltyMembership()->firstOrFail();
        $returnRequest = $this->createReturnRequest($order, $orderItem);
        $admin = User::factory()->create(['role' => 'admin']);
        $branchId = $this->receiveReturnRequest($admin, $returnRequest);
        $this->inspectReturnRequest($admin, $returnRequest, 'restock');

        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $returnRequest->id), [
                'refund_amount' => 799.99,
                'refund_method' => 'bank_transfer',
                'refund_reference' => 'BANK-RETURN-1',
            ])
            ->assertSessionHasErrors('refund_amount');

        $this->assertDatabaseHas('order_return_requests', [
            'id' => $returnRequest->id,
            'status' => OrderReturnRequest::STATUS_RECEIVED,
        ]);

        $this->post(route('admin.order-returns.refund', $returnRequest->id), [
            'refund_amount' => 800.01,
            'refund_method' => 'bank_transfer',
            'refund_reference' => 'BANK-RETURN-1',
        ])->assertSessionHasErrors('refund_amount');

        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $returnRequest->id), [
                'refund_amount' => 800,
                'refund_method' => 'bank_transfer',
                'refund_reference' => 'BANK-RETURN-1',
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        $this->assertDatabaseHas('order_return_requests', [
            'id' => $returnRequest->id,
            'refund_amount' => 800,
            'refund_shipping_fee' => 0,
            'loyalty_points_refunded' => 10,
        ]);
        $this->assertDatabaseHas('branch_inventories', [
            'branch_id' => $branchId,
            'product_variant_id' => $orderItem->product_variant_id,
            'stock_quantity' => 1,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $branchId,
            'product_variant_id' => $orderItem->product_variant_id,
            'type' => 'restock',
            'quantity_change' => 1,
        ]);
        $inspectedItem = $returnRequest->items()->firstOrFail();
        $this->assertSame('restock', $inspectedItem->inspection_disposition);
        Storage::disk('local')->assertExists($inspectedItem->inspection_photos[0]);
        $this->actingAs($admin)
            ->get(route('admin.order-returns.photos', [$returnRequest->id, $inspectedItem->id, 0]))
            ->assertOk();
        $this->assertSame(100, (int) $membership->fresh()->available_points);
        $this->assertSame('partially_refunded', $order->fresh()->payment_status);
        $this->assertSame(4, $user->notifications()->where('type', OrderReturnStatusNotification::class)->count());
        $this->assertDatabaseHas('order_return_request_histories', [
            'order_return_request_id' => $returnRequest->id,
            'event' => 'inspected',
            'from_status' => OrderReturnRequest::STATUS_RECEIVED,
            'to_status' => OrderReturnRequest::STATUS_RECEIVED,
        ]);

        $this->post(route('admin.order-returns.refund', $returnRequest->id), [
            'refund_amount' => 800,
            'refund_method' => 'bank_transfer',
            'refund_reference' => 'BANK-RETURN-1',
        ])->assertSessionHasErrors('refund_amount');
        $this->assertSame(1, $returnRequest->histories()->where('event', 'refunded')->count());
        $this->assertSame(4, $user->notifications()->where('type', OrderReturnStatusNotification::class)->count());
    }

    public function test_full_store_fault_return_refunds_shipping_fee(): void
    {
        $user = User::factory()->create();
        [$order, $orderItem] = $this->createDeliveredOrder($user, [
            'discount_amount' => 100,
            'loyalty_discount_amount' => 100,
            'total_amount' => 900,
        ]);
        $returnRequest = $this->createReturnRequest($order, $orderItem, OrderReturnRequest::TYPE_WRONG_ITEM);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->receiveReturnRequest($admin, $returnRequest);
        $this->inspectReturnRequest($admin, $returnRequest, 'restock');

        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $returnRequest->id), [
                'refund_amount' => 900,
                'refund_method' => 'bank_transfer',
                'refund_reference' => 'BANK-RETURN-2',
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        $this->assertDatabaseHas('order_return_requests', [
            'id' => $returnRequest->id,
            'refund_amount' => 900,
            'refund_shipping_fee' => 100,
        ]);
        $this->assertSame('refunded', $order->fresh()->payment_status);
    }

    public function test_paid_online_order_cannot_be_refunded_in_cash(): void
    {
        $user = User::factory()->create();
        [$order, $orderItem] = $this->createDeliveredOrder($user, ['payment_method' => 'vnpay']);
        $returnRequest = $this->createReturnRequest($order, $orderItem);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->receiveReturnRequest($admin, $returnRequest);
        $this->inspectReturnRequest($admin, $returnRequest, 'restock');

        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $returnRequest->id), [
                'refund_amount' => 1000,
                'refund_method' => 'cash',
            ])
            ->assertSessionHasErrors('refund_method');

        $this->assertDatabaseHas('order_return_requests', [
            'id' => $returnRequest->id,
            'status' => OrderReturnRequest::STATUS_RECEIVED,
        ]);
    }

    public function test_receiving_partial_quantity_requires_the_exact_returned_imeis(): void
    {
        $user = User::factory()->create();
        [$order, $orderItem] = $this->createDeliveredOrder($user, [
            'subtotal' => 2000,
            'shipping_fee' => 100,
            'total_amount' => 2100,
        ]);
        $orderItem->forceFill([
            'quantity' => 2,
            'total_price' => 2000,
        ])->save();
        $firstDevice = Device::factory()->create([
            'product_variant_id' => $orderItem->product_variant_id,
            'order_id' => $order->id,
            'order_item_id' => $orderItem->id,
            'user_id' => $user->id,
            'status' => 'active',
        ]);
        $secondDevice = Device::factory()->create([
            'product_variant_id' => $orderItem->product_variant_id,
            'order_id' => $order->id,
            'order_item_id' => $orderItem->id,
            'user_id' => $user->id,
            'status' => 'active',
        ]);
        $returnRequest = $this->createReturnRequest($order, $orderItem);
        $returnItem = $returnRequest->items()->firstOrFail();
        $admin = User::factory()->create(['role' => 'admin']);
        $branch = Branch::query()->create([
            'code' => 'RTN-IMEI',
            'name' => 'Chi nhánh nhận IMEI',
            'phone' => '0900000000',
            'province' => 'Khánh Hòa',
            'ward' => 'Nha Trang',
            'street_address' => '02 Đường Test',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.order-returns.status', $returnRequest->id), ['status' => 'approved'])
            ->assertRedirect(route('admin.order-returns.index'));
        $this->get(route('admin.order-returns.index'))
            ->assertOk()
            ->assertSee($firstDevice->serial_number)
            ->assertSee($secondDevice->serial_number);
        $this->patch(route('admin.order-returns.status', $returnRequest->id), [
            'status' => 'received',
            'received_branch_id' => $branch->id,
            'admin_note' => 'Đã nhận một máy.',
        ])->assertSessionHasErrors('items');

        $this->patch(route('admin.order-returns.status', $returnRequest->id), [
            'status' => 'received',
            'received_branch_id' => $branch->id,
            'admin_note' => 'Đã nhận một máy.',
            'items' => [$returnItem->id => ['device_ids' => [$secondDevice->id]]],
        ])->assertRedirect(route('admin.order-returns.index'));

        $this->assertDatabaseHas('devices', ['id' => $firstDevice->id, 'status' => 'active']);
        $this->assertDatabaseHas('devices', ['id' => $secondDevice->id, 'status' => 'returned']);
    }

    public function test_customer_cannot_use_staff_return_management_routes(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.order-returns.index'))
            ->assertRedirect(route('home'));
    }

    public function test_customer_can_submit_multiple_partial_returns_for_remaining_quantities(): void
    {
        $user = User::factory()->create();
        [$order, $firstItem] = $this->createDeliveredOrder($user, [
            'subtotal' => 2000,
            'shipping_fee' => 100,
            'total_amount' => 2100,
        ]);
        $secondVariant = ProductVariant::factory()->create();
        $secondItem = OrderItem::query()->create([
            'order_id' => $order->id,
            'product_variant_id' => $secondVariant->id,
            'product_name' => 'Tai nghe thử nghiệm',
            'quantity' => 1,
            'unit_price' => 1000,
            'total_price' => 1000,
        ]);

        $this->actingAs($user)
            ->post(route('orders.returns.store', $order->order_code), $this->returnPayload($firstItem))
            ->assertRedirect(route('orders.show', $order->order_code));

        $firstReturn = $order->returnRequests()->firstOrFail();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->receiveReturnRequest($admin, $firstReturn);
        $this->inspectReturnRequest($admin, $firstReturn, 'restock');

        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $firstReturn->id), [
                'refund_amount' => 1000,
                'refund_method' => 'bank_transfer',
                'refund_reference' => 'PARTIAL-1',
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        $this->assertSame('partially_refunded', $order->fresh()->payment_status);

        $this->actingAs($user)
            ->post(route('orders.returns.store', $order->order_code), $this->returnPayload($firstItem))
            ->assertSessionHasErrors('items');

        $this->actingAs($user)
            ->get(route('orders.show', $order->order_code))
            ->assertOk()
            ->assertSee('Còn có thể trả 1 / Đã mua 1');

        $this->actingAs($user)
            ->post(route('orders.returns.store', $order->order_code), $this->returnPayload($secondItem))
            ->assertRedirect(route('orders.show', $order->order_code));

        $secondReturn = $order->returnRequests()->latest('id')->firstOrFail();
        $this->receiveReturnRequest($admin, $secondReturn);
        $this->inspectReturnRequest($admin, $secondReturn, 'restock');

        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $secondReturn->id), [
                'refund_amount' => 1000,
                'refund_method' => 'bank_transfer',
                'refund_reference' => 'PARTIAL-2',
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        $this->assertSame('partially_refunded', $order->fresh()->payment_status);
        $this->assertDatabaseHas('payment_transactions', [
            'order_id' => $order->id,
            'gateway' => 'bank_transfer',
            'status' => 'refunded',
            'amount' => '1000.00',
        ]);
    }

    public function test_customer_can_upload_evidence_cancel_requested_and_submit_tracking_when_approved(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        [$order, $orderItem] = $this->createDeliveredOrder($user);

        $payload = $this->returnPayload($orderItem);
        $payload['request_type'] = OrderReturnRequest::TYPE_DEFECTIVE;
        $payload['evidence_photos'] = [UploadedFile::fake()->create('defect.jpg', 100, 'image/jpeg')];

        $this->actingAs($user)
            ->post(route('orders.returns.store', $order->order_code), $payload)
            ->assertRedirect(route('orders.show', $order->order_code));

        $returnRequest = $order->returnRequests()->firstOrFail();
        $this->assertCount(1, $returnRequest->evidence_photos);
        Storage::disk('local')->assertExists($returnRequest->evidence_photos[0]);

        $this->actingAs($user)
            ->get(route('orders.returns.evidence-photo', [$order->order_code, $returnRequest->id, 0]))
            ->assertOk();
        $this->actingAs($otherUser)
            ->get(route('orders.returns.evidence-photo', [$order->order_code, $returnRequest->id, 0]))
            ->assertNotFound();

        $this->actingAs($user)
            ->patch(route('orders.returns.cancel', [$order->order_code, $returnRequest->id]))
            ->assertRedirect(route('orders.show', $order->order_code));

        $this->assertSame(OrderReturnRequest::STATUS_CANCELLED, $returnRequest->fresh()->status);

        $this->actingAs($user)
            ->post(route('orders.returns.store', $order->order_code), $payload)
            ->assertRedirect(route('orders.show', $order->order_code));

        $secondRequest = $order->returnRequests()->latest('id')->firstOrFail();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->patch(route('admin.order-returns.status', $secondRequest->id), ['status' => 'approved'])
            ->assertRedirect(route('admin.order-returns.index'));

        $this->actingAs($user)
            ->patch(route('orders.returns.cancel', [$order->order_code, $secondRequest->id]))
            ->assertSessionHasErrors('return_request');

        $this->actingAs($user)
            ->patch(route('orders.returns.tracking', [$order->order_code, $secondRequest->id]), [
                'customer_tracking_code' => 'GHN-RET-9988',
            ])
            ->assertRedirect(route('orders.show', $order->order_code));

        $this->assertSame('GHN-RET-9988', $secondRequest->fresh()->customer_tracking_code);

        $this->actingAs($admin)
            ->get(route('admin.order-returns.evidence-photo', [$secondRequest->id, 0]))
            ->assertOk();
    }

    public function test_refund_claws_back_earned_points_and_admin_filters_and_prefills_refund_amount(): void
    {
        $user = User::factory()->create();
        [$order, $orderItem] = $this->createDeliveredOrder($user);
        $loyaltyLedger = app(LoyaltyLedgerService::class);
        $loyaltyLedger->awardAvailable($user, 50, 'order:'.$order->id.':earn', $order, 'Tích điểm đơn test');

        $returnRequest = $this->createReturnRequest($order, $orderItem, OrderReturnRequest::TYPE_DEFECTIVE);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->receiveReturnRequest($admin, $returnRequest);
        $this->inspectReturnRequest($admin, $returnRequest, 'restock');

        $this->actingAs($admin)
            ->get(route('admin.order-returns.index', [
                'status' => 'inspected_ready',
                'request_type' => OrderReturnRequest::TYPE_DEFECTIVE,
                'q' => $order->order_code,
            ]))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('value="1.100"', false);

        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $returnRequest->id), [
                'refund_amount' => '1.100',
                'refund_method' => 'bank_transfer',
                'refund_reference' => 'CLAWBACK-1',
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        $this->assertSame(50, (int) $returnRequest->fresh()->loyalty_points_clawed_back);
        $this->assertSame(0, (int) $user->loyaltyMembership()->value('available_points'));
        $this->assertDatabaseHas('loyalty_point_transactions', [
            'order_id' => $order->id,
            'type' => 'return_clawback',
            'points' => -50,
        ]);
    }

    public function test_submitting_and_cancelling_return_request_notifies_admins_and_updates_live_badge(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        [$order, $orderItem] = $this->createDeliveredOrder($customer);
        $admin->notifications()->delete();

        $this->actingAs($customer)
            ->post(route('orders.returns.store', $order->order_code), $this->returnPayload($orderItem))
            ->assertRedirect(route('orders.show', $order->order_code));

        $returnRequest = $order->returnRequests()->firstOrFail();

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.live'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('badges.pending_returns_count', 1)
            ->assertJsonPath('items.0.category', 'order_returns')
            ->assertJsonPath('items.0.title', 'Có yêu cầu hoàn hàng / hoàn tiền mới');

        $this->actingAs($admin)
            ->get(route('admin.notifications.index', ['category' => 'order_returns']))
            ->assertOk()
            ->assertSee('Hoàn hàng / Hoàn tiền')
            ->assertSee('Có yêu cầu hoàn hàng / hoàn tiền mới');

        $this->actingAs($admin)
            ->get(route('admin.order-returns.index'))
            ->assertOk()
            ->assertSee('Trả hàng / Hoàn tiền');

        $this->actingAs($customer)
            ->patch(route('orders.returns.cancel', [$order->order_code, $returnRequest->id]))
            ->assertRedirect(route('orders.show', $order->order_code));

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.live'))
            ->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonPath('badges.pending_returns_count', 0)
            ->assertJsonFragment(['title' => 'Khách đã hủy yêu cầu trả hàng']);
    }

    public function test_return_bank_details_vietqr_queued_email_my_returns_page_and_pdf_receipt(): void
    {
        Mail::fake();

        $customer = User::factory()->create(['email' => 'customer-return@example.com']);
        $admin = User::factory()->create(['role' => 'admin']);
        [$order, $orderItem] = $this->createDeliveredOrder($customer);

        $payload = $this->returnPayload($orderItem);
        $payload['refund_bank_name'] = 'Vietcombank';
        $payload['refund_bank_account_number'] = '0123456789';
        $payload['refund_bank_account_name'] = 'NGUYEN VAN A';

        $this->actingAs($customer)
            ->post(route('orders.returns.store', $order->order_code), $payload)
            ->assertRedirect(route('orders.show', $order->order_code));

        Mail::assertQueued(OrderReturnStatusMail::class);

        $returnRequest = $order->returnRequests()->firstOrFail();
        $this->assertTrue($returnRequest->hasRefundBankDetails());
        $this->assertStringContainsString('https://img.vietqr.io/image/VCB-0123456789-compact2.png', (string) $returnRequest->vietQrUrl(1100));

        $this->actingAs($customer)
            ->get(route('orders.returns.index'))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Vietcombank')
            ->assertSee('0123456789');

        $this->receiveReturnRequest($admin, $returnRequest);
        $this->inspectReturnRequest($admin, $returnRequest, 'restock');

        $this->actingAs($admin)
            ->get(route('admin.order-returns.index', ['q' => $order->order_code]))
            ->assertOk()
            ->assertSee('img.vietqr.io/image/VCB-0123456789-compact2.png', false)
            ->assertSee('NGUYEN VAN A');

        $this->actingAs($customer)
            ->get(route('orders.returns.receipt', [$order->order_code, $returnRequest->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('admin.order-returns.receipt', $returnRequest->id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_video_evidence_condition_checklist_cash_preference_and_scanned_imei_anti_switch(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        [$onlineOrder, $onlineItem] = $this->createDeliveredOrder($customer, ['payment_method' => 'vnpay']);
        [$codOrder, $codItem] = $this->createDeliveredOrder($customer, ['payment_method' => 'cod']);

        $device = Device::factory()->create([
            'product_variant_id' => $codItem->product_variant_id,
            'order_id' => $codOrder->id,
            'order_item_id' => $codItem->id,
            'user_id' => $customer->id,
            'imei' => '358912098700999',
            'status' => 'active',
        ]);

        // Trang /my-returns hiển thị các đơn đủ điều kiện để khách chọn tạo yêu cầu trực tiếp
        $this->actingAs($customer)
            ->get(route('orders.returns.index'))
            ->assertOk()
            ->assertSee($codOrder->order_code)
            ->assertSee('Tạo yêu cầu hoàn hàng / hoàn tiền mới');

        // Đổi ý khi bật checklist phải xác nhận nguyên hộp / đăng xuất tài khoản
        $changePayload = $this->returnPayload($onlineItem);
        $changePayload['condition_check_required'] = '1';
        $this->actingAs($customer)
            ->post(route('orders.returns.store', $onlineOrder->order_code), $changePayload)
            ->assertSessionHasErrors('condition_confirmed');

        // Đơn thanh toán online không được chọn nhận hoàn tiền mặt
        $changePayload['condition_confirmed'] = '1';
        $changePayload['preferred_refund_method'] = 'cash';
        $this->actingAs($customer)
            ->post(route('orders.returns.store', $onlineOrder->order_code), $changePayload)
            ->assertSessionHasErrors('preferred_refund_method');

        // Đơn COD được chọn nhận tiền mặt + upload video minh chứng MP4
        $codPayload = $this->returnPayload($codItem);
        $codPayload['request_type'] = OrderReturnRequest::TYPE_DEFECTIVE;
        $codPayload['preferred_refund_method'] = 'cash';
        $codPayload['evidence_photos'] = [
            UploadedFile::fake()->create('defect-video.mp4', 500, 'video/mp4'),
        ];

        $this->actingAs($customer)
            ->post(route('orders.returns.store', $codOrder->order_code), $codPayload)
            ->assertRedirect(route('orders.show', $codOrder->order_code));

        $returnRequest = $codOrder->returnRequests()->firstOrFail();
        $returnItem = $returnRequest->items()->firstOrFail();
        $this->assertSame('cash', $returnRequest->preferred_refund_method);
        $this->assertTrue(OrderReturnRequest::isVideoEvidencePath($returnRequest->evidence_photos[0]));

        $branch = Branch::query()->create([
            'code' => 'RTN-SW',
            'name' => 'Chi nhánh đối soát IMEI',
            'phone' => '0900000000',
            'province' => 'Khánh Hòa',
            'ward' => 'Nha Trang',
            'street_address' => '03 Đường Test',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.order-returns.status', $returnRequest->id), ['status' => 'approved'])
            ->assertRedirect(route('admin.order-returns.index'));

        // Quét sai IMEI khi tiếp nhận bị chặn (chống tráo máy)
        $this->actingAs($admin)
            ->patch(route('admin.order-returns.status', $returnRequest->id), [
                'status' => 'received',
                'received_branch_id' => $branch->id,
                'admin_note' => 'Kiểm tra IMEI',
                'items' => [
                    $returnItem->id => [
                        'device_ids' => [$device->id],
                        'scanned_imei' => '358912098700000',
                    ],
                ],
            ])
            ->assertSessionHasErrors('items');

        // Quét đúng IMEI thành công và chuyển sang tab Đã nhận / Chờ kiểm tra
        $this->actingAs($admin)
            ->patch(route('admin.order-returns.status', $returnRequest->id), [
                'status' => 'received',
                'received_branch_id' => $branch->id,
                'admin_note' => 'Đúng IMEI đã bán',
                'items' => [
                    $returnItem->id => [
                        'device_ids' => [$device->id],
                        'scanned_imei' => '358912098700999',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        $this->actingAs($admin)
            ->get(route('admin.order-returns.index', ['status' => 'received_pending_inspect']))
            ->assertOk()
            ->assertSee($codOrder->order_code)
            ->assertSee('Video 1')
            ->assertSee('Tiền mặt tại chi nhánh (COD)');
    }

    public function test_returning_five_identical_units_separates_evidences_and_imeis_per_unit(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        [$order, $orderItem] = $this->createDeliveredOrder($customer, [
            'subtotal' => 5000,
            'shipping_fee' => 100,
            'total_amount' => 5100,
        ]);
        $orderItem->forceFill([
            'quantity' => 5,
            'total_price' => 5000,
        ])->save();

        $devices = collect(range(1, 5))->map(static fn (int $idx): Device => Device::factory()->create([
            'product_variant_id' => $orderItem->product_variant_id,
            'order_id' => $order->id,
            'order_item_id' => $orderItem->id,
            'user_id' => $customer->id,
            'warranty_code' => 'BH-TEST-50'.$idx,
            'imei' => '35891209870050'.$idx,
            'status' => 'active',
        ]));

        // Trang chi tiết đơn hàng & /my-returns hiển thị chọn mã bảo hành và nút Đánh giá ngay chữ trắng
        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_code))
            ->assertOk()
            ->assertSee('Chọn mã bảo hành của máy')
            ->assertSee('BH-TEST-501')
            ->assertSee('<span class="!text-white">Đánh giá ngay</span>', false);

        $this->actingAs($customer)
            ->get(route('orders.returns.index'))
            ->assertOk()
            ->assertSee('Chọn mã bảo hành của máy')
            ->assertSee('BH-TEST-501');

        // Chặn nếu chọn trùng cùng 1 IMEI cho 2 máy khác nhau
        $duplicatePayload = [
            'request_type' => OrderReturnRequest::TYPE_DEFECTIVE,
            'reason' => 'Trả 5 máy lỗi khác nhau.',
            'items' => [[
                'selected' => '1',
                'order_item_id' => $orderItem->id,
                'quantity' => 2,
                'units' => [
                    ['device_id' => $devices[0]->id, 'note' => 'Máy 1 lỗi màn'],
                    ['device_id' => $devices[0]->id, 'note' => 'Máy 2 trùng IMEI'],
                ],
            ]],
        ];
        $this->actingAs($customer)
            ->post(route('orders.returns.store', $order->order_code), $duplicatePayload)
            ->assertSessionHasErrors('items');

        $unitsPayload = [];
        foreach ($devices as $idx => $dev) {
            $unitsPayload[] = [
                'device_id' => $dev->id,
                'note' => 'Lỗi riêng máy #'.($idx + 1),
                'photos' => [UploadedFile::fake()->create('unit-'.($idx + 1).'.jpg', 80, 'image/jpeg')],
            ];
        }

        $this->actingAs($customer)
            ->post(route('orders.returns.store', $order->order_code), [
                'request_type' => OrderReturnRequest::TYPE_DEFECTIVE,
                'reason' => '5 máy cùng model gặp lỗi từng chiếc riêng biệt.',
                'items' => [[
                    'selected' => '1',
                    'order_item_id' => $orderItem->id,
                    'quantity' => 5,
                    'units' => $unitsPayload,
                ]],
            ])
            ->assertRedirect(route('orders.show', $order->order_code));

        $returnRequest = $order->returnRequests()->firstOrFail();
        $returnItem = $returnRequest->items()->firstOrFail();

        $this->assertCount(5, $returnItem->unit_evidences);
        $this->assertSame('BH-TEST-501', $returnItem->unit_evidences[0]['warranty_code']);
        $this->assertSame('358912098700501', $returnItem->unit_evidences[0]['imei_or_serial']);
        $this->assertSame('Lỗi riêng máy #5', $returnItem->unit_evidences[4]['note']);
        Storage::disk('local')->assertExists($returnItem->unit_evidences[0]['photos'][0]);
        Storage::disk('local')->assertExists($returnItem->unit_evidences[4]['photos'][0]);

        $this->actingAs($customer)
            ->get(route('orders.returns.unit-evidence', [$order->order_code, $returnRequest->id, $returnItem->id, 4, 0]))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.order-returns.unit-evidence', [$returnRequest->id, $returnItem->id, 2, 0]))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.order-returns.index', ['q' => $order->order_code]))
            ->assertOk()
            ->assertSee('Máy #1')
            ->assertSee('Máy #5')
            ->assertSee('BH-TEST-501')
            ->assertSee('358912098700501')
            ->assertSee('Lỗi riêng máy #5');
    }

    /**
     * @param  array<string, mixed>  $orderAttributes
     * @return array{0: Order, 1: OrderItem}
     */
    private function createDeliveredOrder(User $user, array $orderAttributes = [], ?Carbon $deliveredAt = null): array
    {
        $order = Order::factory()->create(array_merge([
            'user_id' => $user->id,
            'subtotal' => 1000,
            'discount_amount' => 0,
            'loyalty_discount_amount' => 0,
            'shipping_fee' => 100,
            'total_amount' => 1100,
            'status' => 'delivered',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'delivered_at' => $deliveredAt ?? now(),
        ], $orderAttributes));
        $variant = ProductVariant::factory()->create();
        $orderItem = OrderItem::query()->create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Điện thoại thử nghiệm',
            'quantity' => 1,
            'unit_price' => 1000,
            'total_price' => 1000,
        ]);

        return [$order, $orderItem];
    }

    public function test_returning_specific_item_automatically_refunds_that_items_loyalty_points(): void
    {
        $user = User::factory()->create();
        [$order, $returnedItem] = $this->createDeliveredOrder($user, [
            'subtotal' => 300000,
            'discount_amount' => 0,
            'loyalty_discount_amount' => 30000,
            'shipping_fee' => 0,
            'total_amount' => 270000,
        ]);
        $returnedItem->update([
            'unit_price' => 100000,
            'total_price' => 100000,
            'loyalty_points_used' => 200,
        ]);
        $keptVariant = ProductVariant::factory()->create();
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_variant_id' => $keptVariant->id,
            'product_name' => 'Kept Item',
            'variant_info' => 'Black',
            'quantity' => 1,
            'unit_price' => 200000,
            'total_price' => 200000,
            'loyalty_points_used' => 100,
        ]);

        $loyaltyLedger = app(LoyaltyLedgerService::class);
        $loyaltyLedger->awardPending($user, 500, 'test:per-item-return', availableAt: now());
        $loyaltyLedger->activateDuePoints();
        $loyaltyLedger->redeem($user, 300, 'order:'.$order->id.':redeem', $order);
        $membership = $user->loyaltyMembership()->firstOrFail();

        $returnRequest = $this->createReturnRequest($order, $returnedItem);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->receiveReturnRequest($admin, $returnRequest);
        $this->inspectReturnRequest($admin, $returnRequest, 'restock');

        // Item gross = 100,000; order net merchandise paid = 270,000 / 300,000 => 90,000 refund.
        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $returnRequest->id), [
                'refund_amount' => 90000,
                'refund_method' => 'bank_transfer',
                'refund_reference' => 'BANK-ITEM-RETURN',
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        $this->assertDatabaseHas('order_return_requests', [
            'id' => $returnRequest->id,
            'loyalty_points_refunded' => 200,
        ]);
        // Started with 500, redeemed 300 (200 left), refunded 200 for returned item => 400 available.
        $this->assertSame(400, (int) $membership->fresh()->available_points);
    }

    public function test_admin_receiving_preselects_and_prioritizes_customer_declared_devices(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        [$order, $orderItem] = $this->createDeliveredOrder($customer, [
            'subtotal' => 4000,
            'shipping_fee' => 0,
            'total_amount' => 4000,
        ]);
        $orderItem->forceFill([
            'quantity' => 4,
            'total_price' => 4000,
        ])->save();

        $devices = collect(range(1, 4))->map(static fn (int $idx): Device => Device::factory()->create([
            'product_variant_id' => $orderItem->product_variant_id,
            'order_id' => $order->id,
            'order_item_id' => $orderItem->id,
            'user_id' => $customer->id,
            'serial_number' => null,
            'imei' => null,
            'warranty_code' => 'BH-AUTO-'.$idx,
            'status' => 'active',
        ]));

        $this->actingAs($customer)
            ->post(route('orders.returns.store', $order->order_code), [
                'request_type' => OrderReturnRequest::TYPE_DEFECTIVE,
                'reason' => 'Trả đúng 2 máy có mã bảo hành số 2 và 3.',
                'items' => [[
                    'selected' => '1',
                    'order_item_id' => $orderItem->id,
                    'quantity' => 2,
                    'units' => [
                        ['device_id' => $devices[1]->id, 'note' => 'Máy số 2 lỗi'],
                        ['device_id' => $devices[2]->id, 'note' => 'Máy số 3 lỗi'],
                    ],
                ]],
            ])
            ->assertRedirect(route('orders.show', $order->order_code));

        $returnRequest = $order->returnRequests()->firstOrFail();
        $returnItem = $returnRequest->items()->firstOrFail();

        $branch = Branch::query()->create([
            'code' => 'RTN-PRESEL',
            'name' => 'Chi nhánh đối soát tự động',
            'phone' => '0900000000',
            'province' => 'Khánh Hòa',
            'ward' => 'Nha Trang',
            'street_address' => '04 Đường Test',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.order-returns.status', $returnRequest->id), ['status' => 'approved'])
            ->assertRedirect(route('admin.order-returns.index'));

        $this->actingAs($admin)
            ->get(route('admin.order-returns.index'))
            ->assertOk()
            ->assertSee('Khách chọn trả')
            ->assertSee('Không khớp phiếu')
            ->assertSee('2/2')
            ->assertSee('value="'.$devices[1]->id.'"', false);

        // Chặn cứng nếu Admin chọn 2 mã khác với 2 mã bảo hành khách đã khai báo trả.
        $this->actingAs($admin)
            ->patch(route('admin.order-returns.status', $returnRequest->id), [
                'status' => 'received',
                'received_branch_id' => $branch->id,
                'admin_note' => 'Thử chọn sai 2 mã khác trong đơn.',
                'items' => [
                    $returnItem->id => [
                        'device_ids' => [$devices[0]->id, $devices[3]->id],
                    ],
                ],
            ])
            ->assertSessionHasErrors('items');

        $this->assertSame(OrderReturnRequest::STATUS_APPROVED, $returnRequest->fresh()->status);
        $this->assertDatabaseHas('devices', ['id' => $devices[0]->id, 'status' => 'active']);
        $this->assertDatabaseHas('devices', ['id' => $devices[3]->id, 'status' => 'active']);

        // Khi tiếp nhận đúng 2 mã khách khai báo (hoặc fallback không truyền device_ids cho máy chưa gán IMEI), hệ thống mới cho phép khóa.
        $this->actingAs($admin)
            ->patch(route('admin.order-returns.status', $returnRequest->id), [
                'status' => 'received',
                'received_branch_id' => $branch->id,
                'admin_note' => 'Tiếp nhận theo mã bảo hành khách khai báo.',
                'items' => [
                    $returnItem->id => [
                        'device_ids' => [$devices[1]->id, $devices[2]->id],
                    ],
                ],
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        $this->assertDatabaseHas('devices', ['id' => $devices[0]->id, 'status' => 'active']);
        $this->assertDatabaseHas('devices', ['id' => $devices[1]->id, 'status' => 'returned']);
        $this->assertDatabaseHas('devices', ['id' => $devices[2]->id, 'status' => 'returned']);
        $this->assertDatabaseHas('devices', ['id' => $devices[3]->id, 'status' => 'active']);
    }

    public function test_cod_cash_refund_displays_vnd_amount_and_does_not_require_bank_reference(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        [$order, $orderItem] = $this->createDeliveredOrder($customer, [
            'payment_method' => 'cod',
            'subtotal' => 77590100,
            'shipping_fee' => 0,
            'total_amount' => 77590100,
        ]);
        $orderItem->forceFill([
            'unit_price' => 77590100,
            'total_price' => 77590100,
        ])->save();

        $payload = $this->returnPayload($orderItem);
        $payload['request_type'] = OrderReturnRequest::TYPE_DEFECTIVE;
        $payload['preferred_refund_method'] = 'cash';

        $this->actingAs($customer)
            ->post(route('orders.returns.store', $order->order_code), $payload)
            ->assertRedirect(route('orders.show', $order->order_code));

        $returnRequest = $order->returnRequests()->firstOrFail();
        $this->receiveReturnRequest($admin, $returnRequest);
        $this->inspectReturnRequest($admin, $returnRequest, 'restock');

        $response = $this->actingAs($admin)
            ->get(route('admin.order-returns.index', ['q' => $order->order_code]))
            ->assertOk()
            ->assertSee('value="77.590.100"', false)
            ->assertSee('data-vnd-input', false);

        // Input mã giao dịch chuyển khoản không có thuộc tính required khi mặc định hoàn tiền mặt COD
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/name="refund_reference"(?:(?!>).)*?:required="refundMethod === \'bank_transfer\'"/s', $html);
        $this->assertDoesNotMatchRegularExpression('/name="refund_reference"[^>]*\srequired(?=[\s>])/s', $html);

        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $returnRequest->id), [
                'refund_amount' => '77.590.100',
                'refund_method' => 'cash',
                'admin_note' => 'Đã giao tiền mặt cho khách tại quầy.',
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        $this->assertDatabaseHas('order_return_requests', [
            'id' => $returnRequest->id,
            'status' => OrderReturnRequest::STATUS_REFUNDED,
            'refund_method' => 'cash',
            'refund_reference' => null,
            'refund_amount' => '77590100.00',
        ]);
    }

    public function test_bank_transfer_refund_can_attach_and_view_payment_confirmation_photo(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        [$order, $orderItem] = $this->createDeliveredOrder($customer, [
            'payment_method' => 'vnpay',
            'subtotal' => 2500000,
            'shipping_fee' => 0,
            'total_amount' => 2500000,
        ]);
        $orderItem->forceFill([
            'unit_price' => 2500000,
            'total_price' => 2500000,
        ])->save();

        $returnRequest = $this->createReturnRequest($order, $orderItem, OrderReturnRequest::TYPE_DEFECTIVE);
        $this->receiveReturnRequest($admin, $returnRequest);
        $this->inspectReturnRequest($admin, $returnRequest, 'restock');

        $this->actingAs($admin)
            ->get(route('admin.order-returns.index', ['q' => $order->order_code]))
            ->assertOk()
            ->assertSee('Thêm ảnh xác nhận đơn thanh toán')
            ->assertSee('name="refund_proof_photo"', false);

        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $returnRequest->id), [
                'refund_amount' => '2.500.000',
                'refund_method' => 'bank_transfer',
                'refund_reference' => 'VCB-PROOF-01',
                'refund_proof_photo' => UploadedFile::fake()->image('bank-proof.jpg', 300, 300),
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        $returnRequest->refresh();
        $this->assertNotNull($returnRequest->refund_proof_photo);
        Storage::disk('local')->assertExists($returnRequest->refund_proof_photo);

        $this->actingAs($admin)
            ->get(route('admin.order-returns.index', ['q' => $order->order_code]))
            ->assertOk()
            ->assertSee('Xem ảnh xác nhận thanh toán');

        $this->actingAs($admin)
            ->get(route('admin.order-returns.refund-proof', $returnRequest->id))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_code))
            ->assertOk()
            ->assertSee('Xem ảnh xác nhận thanh toán');

        $this->actingAs($customer)
            ->get(route('orders.returns.index'))
            ->assertOk()
            ->assertSee('Xem ảnh xác nhận thanh toán');

        $this->actingAs($customer)
            ->get(route('orders.returns.refund-proof', [$order->order_code, $returnRequest->id]))
            ->assertOk();

        $this->actingAs($otherCustomer)
            ->get(route('orders.returns.refund-proof', [$order->order_code, $returnRequest->id]))
            ->assertNotFound();
    }

    public function test_multi_unit_return_supports_per_unit_reasons_statuses_inspection_and_strict_refund_method_lock(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        [$order, $orderItem] = $this->createDeliveredOrder($customer, [
            'payment_method' => 'cod',
            'subtotal' => 30000000,
            'shipping_fee' => 0,
            'total_amount' => 30000000,
        ]);
        $orderItem->forceFill([
            'quantity' => 3,
            'unit_price' => 10000000,
            'total_price' => 30000000,
        ])->save();

        $devices = collect(range(1, 3))->map(static fn (int $idx): Device => Device::factory()->create([
            'product_variant_id' => $orderItem->product_variant_id,
            'order_id' => $order->id,
            'order_item_id' => $orderItem->id,
            'user_id' => $customer->id,
            'serial_number' => null,
            'imei' => null,
            'warranty_code' => 'BH-MULTI-'.$idx,
            'status' => 'active',
        ]));

        // Khách trả 3 máy cùng dòng với 3 lý do riêng biệt (Lỗi NSX, Giao sai, Đổi ý) và chọn nhận tiền mặt COD
        $this->actingAs($customer)
            ->post(route('orders.returns.store', $order->order_code), [
                'request_type' => OrderReturnRequest::TYPE_DEFECTIVE,
                'reason' => 'Trả 3 máy với tình trạng riêng từng chiếc.',
                'condition_check_required' => '1',
                'condition_confirmed' => '1',
                'preferred_refund_method' => 'cash',
                'items' => [[
                    'selected' => '1',
                    'order_item_id' => $orderItem->id,
                    'quantity' => 3,
                    'units' => [
                        ['device_id' => $devices[0]->id, 'request_type' => OrderReturnRequest::TYPE_DEFECTIVE, 'note' => 'Máy 1 lỗi nguồn'],
                        ['device_id' => $devices[1]->id, 'request_type' => OrderReturnRequest::TYPE_WRONG_ITEM, 'note' => 'Máy 2 giao sai màu'],
                        ['device_id' => $devices[2]->id, 'request_type' => OrderReturnRequest::TYPE_CHANGE_OF_MIND, 'note' => 'Máy 3 đổi ý'],
                    ],
                ]],
            ])
            ->assertRedirect(route('orders.show', $order->order_code));

        $returnRequest = $order->returnRequests()->firstOrFail();
        $returnItem = $returnRequest->items()->firstOrFail();

        $this->assertSame(OrderReturnRequestItem::STATUS_REQUESTED, $returnItem->status);
        $this->assertSame(OrderReturnRequest::TYPE_DEFECTIVE, $returnItem->unit_evidences[0]['request_type']);
        $this->assertSame(OrderReturnRequest::TYPE_WRONG_ITEM, $returnItem->unit_evidences[1]['request_type']);
        $this->assertSame(OrderReturnRequest::TYPE_CHANGE_OF_MIND, $returnItem->unit_evidences[2]['request_type']);

        $branch = Branch::query()->create([
            'code' => 'RTN-MULTI',
            'name' => 'Chi nhánh kiểm tra đa máy',
            'phone' => '0900000000',
            'province' => 'Khánh Hòa',
            'ward' => 'Nha Trang',
            'street_address' => '05 Đường Test',
            'is_active' => true,
        ]);

        // Duyệt & tiếp nhận 3 máy
        $this->actingAs($admin)
            ->patch(route('admin.order-returns.status', $returnRequest->id), ['status' => 'approved'])
            ->assertRedirect(route('admin.order-returns.index'));
        $this->assertSame(OrderReturnRequestItem::STATUS_APPROVED, $returnItem->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.order-returns.status', $returnRequest->id), [
                'status' => 'received',
                'received_branch_id' => $branch->id,
                'admin_note' => 'Đã nhận đủ 3 máy.',
                'items' => [
                    $returnItem->id => [
                        'device_ids' => $devices->pluck('id')->all(),
                    ],
                ],
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        // Giao diện kiểm tra tách riêng thành Máy #1, Máy #2, Máy #3
        $this->actingAs($admin)
            ->get(route('admin.order-returns.index', ['q' => $order->order_code]))
            ->assertOk()
            ->assertSee('Tách kiểm tra riêng cho 3 máy')
            ->assertSee('Trạng thái thẩm định Máy #1')
            ->assertSee('Trạng thái thẩm định Máy #2')
            ->assertSee('Trạng thái thẩm định Máy #3');

        // Admin kiểm tra từng máy: Máy #1 đạt (nhập kho), Máy #2 đạt (giữ sửa chữa), Máy #3 từ chối hoàn
        $this->actingAs($admin)
            ->post(route('admin.order-returns.inspect', $returnRequest->id), [
                'items' => [
                    $returnItem->id => [
                        'units' => [
                            [
                                'unit_status' => OrderReturnRequestItem::UNIT_STATUS_APPROVED,
                                'disposition' => 'restock',
                                'inspection_note' => 'Máy 1 đạt nhập kho',
                                'photos' => [UploadedFile::fake()->image('u1.jpg', 100, 100)],
                            ],
                            [
                                'unit_status' => OrderReturnRequestItem::UNIT_STATUS_APPROVED,
                                'disposition' => 'service',
                                'inspection_note' => 'Máy 2 giữ sửa chữa',
                                'photos' => [UploadedFile::fake()->image('u2.jpg', 100, 100)],
                            ],
                            [
                                'unit_status' => OrderReturnRequestItem::UNIT_STATUS_REJECTED,
                                'disposition' => 'return_to_customer',
                                'inspection_note' => 'Máy 3 bị cấn móp nặng, từ chối hoàn',
                                'photos' => [UploadedFile::fake()->image('u3.jpg', 100, 100)],
                            ],
                        ],
                    ],
                ],
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        $returnItem->refresh();
        $this->assertSame(OrderReturnRequestItem::STATUS_PARTIALLY_APPROVED, $returnItem->status);
        $this->assertSame(2, $returnItem->approvedRefundQuantity());
        $this->assertSame(1, $returnItem->rejectedQuantity());
        // Chỉ nhập lại kho chi nhánh đúng 1 máy (Máy #1) thay vì cả 3 máy
        $this->assertDatabaseHas('branch_inventories', [
            'branch_id' => $branch->id,
            'product_variant_id' => $orderItem->product_variant_id,
            'stock_quantity' => 1,
        ]);
        // Máy #3 bị từ chối hoàn được mở lại bảo hành (active), Máy #1 & #2 vẫn returned
        $this->assertDatabaseHas('devices', ['id' => $devices[0]->id, 'status' => 'returned']);
        $this->assertDatabaseHas('devices', ['id' => $devices[1]->id, 'status' => 'returned']);
        $this->assertDatabaseHas('devices', ['id' => $devices[2]->id, 'status' => 'active']);

        // Xem ảnh QC riêng từng máy
        $this->actingAs($admin)
            ->get(route('admin.order-returns.unit-inspection-photo', [$returnRequest->id, $returnItem->id, 2, 0]))
            ->assertOk();

        // Giao diện hoàn tiền khóa đúng phương thức COD khách chọn và tự tính tiền hoàn cho 2/3 máy (20.000.000 ₫)
        $this->actingAs($admin)
            ->get(route('admin.order-returns.index', ['q' => $order->order_code]))
            ->assertOk()
            ->assertSee('Khóa theo lựa chọn của khách')
            ->assertSee('value="20.000.000"', false)
            ->assertSee('Đủ ĐK hoàn: 2/3 máy');

        // Ràng buộc cứng: Khách đã chọn tiền mặt COD -> Admin cố chuyển sang chuyển khoản bị chặn
        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $returnRequest->id), [
                'refund_amount' => '20.000.000',
                'refund_method' => 'bank_transfer',
                'refund_reference' => 'TRY-WRONG-METHOD',
            ])
            ->assertSessionHasErrors('refund_method');

        // Xác nhận hoàn tiền mặt COD đúng 20.000.000 ₫ (2/3 máy) thành công
        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $returnRequest->id), [
                'refund_amount' => '20.000.000',
                'refund_method' => 'cash',
                'admin_note' => 'Hoàn tiền mặt 2 máy đạt QC, trả lại máy #3 cho khách.',
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        $this->assertSame(OrderReturnRequest::STATUS_REFUNDED, $returnRequest->fresh()->status);
        $this->assertSame(OrderReturnRequestItem::STATUS_PARTIALLY_REFUNDED, $returnItem->fresh()->status);

        // Kiểm tra thêm trường hợp ngược lại: Đơn COD nhưng khách chọn nhận chuyển khoản -> Admin cố chọn tiền mặt bị chặn
        [$order2, $orderItem2] = $this->createDeliveredOrder($customer, [
            'payment_method' => 'cod',
            'subtotal' => 5000000,
            'shipping_fee' => 0,
            'total_amount' => 5000000,
        ]);
        $orderItem2->forceFill(['unit_price' => 5000000, 'total_price' => 5000000])->save();

        $this->actingAs($customer)
            ->post(route('orders.returns.store', $order2->order_code), [
                'request_type' => OrderReturnRequest::TYPE_DEFECTIVE,
                'reason' => 'Khách chọn nhận chuyển khoản cho đơn COD.',
                'preferred_refund_method' => 'bank_transfer',
                'refund_bank_name' => 'Vietcombank',
                'refund_bank_account_number' => '0123456789',
                'refund_bank_account_name' => 'NGUYEN VAN A',
                'items' => [[
                    'selected' => '1',
                    'order_item_id' => $orderItem2->id,
                    'quantity' => 1,
                ]],
            ])
            ->assertRedirect(route('orders.show', $order2->order_code));

        $returnRequest2 = $order2->returnRequests()->firstOrFail();
        $this->receiveReturnRequest($admin, $returnRequest2);
        $this->inspectReturnRequest($admin, $returnRequest2, 'restock');

        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $returnRequest2->id), [
                'refund_amount' => '5.000.000',
                'refund_method' => 'cash',
            ])
            ->assertSessionHasErrors('refund_method');
    }

    /** @return array<string, mixed> */
    private function returnPayload(OrderItem $orderItem): array
    {
        return [
            'request_type' => OrderReturnRequest::TYPE_CHANGE_OF_MIND,
            'reason' => 'Sản phẩm không còn phù hợp nhu cầu.',
            'items' => [[
                'selected' => '1',
                'order_item_id' => $orderItem->id,
                'quantity' => 1,
            ]],
        ];
    }

    private function createReturnRequest(
        Order $order,
        OrderItem $orderItem,
        string $requestType = OrderReturnRequest::TYPE_CHANGE_OF_MIND,
    ): OrderReturnRequest {
        $returnRequest = $order->returnRequests()->create([
            'user_id' => $order->user_id,
            'status' => OrderReturnRequest::STATUS_REQUESTED,
            'request_type' => $requestType,
            'reason' => 'Sản phẩm cần được hoàn trả.',
        ]);
        $returnRequest->items()->create([
            'order_item_id' => $orderItem->id,
            'quantity' => 1,
        ]);

        return $returnRequest;
    }

    private function returnRequestIdForOrder(Order $order): int
    {
        return (int) $order->returnRequests()->value('id');
    }

    private function receiveReturnRequest(User $admin, OrderReturnRequest $returnRequest): int
    {
        $branch = Branch::query()->create([
            'code' => 'RTN-'.$returnRequest->id,
            'name' => 'Chi nhánh nhận trả',
            'phone' => '0900000000',
            'province' => 'Khánh Hòa',
            'ward' => 'Nha Trang',
            'street_address' => '01 Đường Test',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.order-returns.status', $returnRequest->id), ['status' => 'approved'])
            ->assertRedirect(route('admin.order-returns.index'));
        $this->patch(route('admin.order-returns.status', $returnRequest->id), [
            'status' => 'received',
            'admin_note' => 'Đã kiểm tra sản phẩm trả.',
            'received_branch_id' => $branch->id,
        ])->assertRedirect(route('admin.order-returns.index'));

        return (int) $branch->id;
    }

    private function inspectReturnRequest(User $admin, OrderReturnRequest $returnRequest, string $disposition): void
    {
        $returnItem = $returnRequest->items()->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.order-returns.inspect', $returnRequest->id), [
                'items' => [
                    $returnItem->id => [
                        'disposition' => $disposition,
                        'inspection_note' => 'Đã kiểm tra tình trạng sản phẩm.',
                        'photos' => [UploadedFile::fake()->create('inspection.jpg', 100, 'image/jpeg')],
                    ],
                ],
            ])
            ->assertRedirect(route('admin.order-returns.index'));
    }

    public function test_return_refund_deducts_already_spent_earned_points_from_refund_amount(): void
    {
        $user = User::factory()->create();
        [$order, $orderItem] = $this->createDeliveredOrder($user, [
            'subtotal' => 5000000,
            'discount_amount' => 0,
            'loyalty_discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 5000000,
        ]);
        $orderItem->update([
            'unit_price' => 5000000,
            'total_price' => 5000000,
        ]);

        $loyaltyLedger = app(LoyaltyLedgerService::class);
        $loyaltyLedger->awardPending($user, 500, 'order:'.$order->id.':earn', $order, availableAt: now());
        $loyaltyLedger->activateDuePoints();
        // Customer spends all 500 earned points before returning the order.
        $loyaltyLedger->redeem($user, 500, 'order:other:redeem');

        $returnRequest = $this->createReturnRequest($order, $orderItem);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->receiveReturnRequest($admin, $returnRequest);
        $this->inspectReturnRequest($admin, $returnRequest, 'restock');

        // 500 spent points * 100 VND = 50,000 VND deducted from 5,000,000 VND => 4,950,000 VND.
        $this->actingAs($admin)
            ->post(route('admin.order-returns.refund', $returnRequest->id), [
                'refund_amount' => 4950000,
                'refund_method' => 'bank_transfer',
                'refund_reference' => 'BANK-CLAWBACK-DEDUCT',
            ])
            ->assertRedirect(route('admin.order-returns.index'));

        $this->assertDatabaseHas('order_return_requests', [
            'id' => $returnRequest->id,
            'status' => OrderReturnRequest::STATUS_REFUNDED,
            'refund_amount' => '4950000.00',
            'loyalty_points_clawed_back' => 0,
        ]);
    }

    public function test_my_returns_page_splits_into_create_and_list_tabs_with_progress_timelines(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        [$order, $orderItem] = $this->createDeliveredOrder($customer, [
            'order_code' => 'ORD-TRACK-001',
            'payment_method' => 'cod',
            'subtotal' => 6000000,
            'shipping_fee' => 0,
            'total_amount' => 6000000,
        ]);
        $orderItem->forceFill(['unit_price' => 6000000, 'total_price' => 6000000])->save();
        $order->statusHistories()->create([
            'status' => 'delivered',
            'changed_by' => $admin->id,
            'description' => 'Đơn hàng gốc đã giao tới khách hàng thành công.',
        ]);

        // Tạo đơn thứ 2 chưa hoàn trả để mục "Tạo đơn trả hàng" vẫn có đơn hợp lệ
        [$eligibleOrder] = $this->createDeliveredOrder($customer, [
            'order_code' => 'ORD-ELIGIBLE-002',
            'payment_method' => 'cod',
            'subtotal' => 3000000,
            'shipping_fee' => 0,
            'total_amount' => 3000000,
        ]);

        // Tạo thêm đơn thứ 3 đã hủy phiếu hoàn để kiểm tra bộ lọc 'closed'
        [$closedOrder, $closedOrderItem] = $this->createDeliveredOrder($customer, [
            'order_code' => 'ORD-CLOSED-003',
            'payment_method' => 'cod',
            'subtotal' => 2000000,
            'shipping_fee' => 0,
            'total_amount' => 2000000,
        ]);
        $closedReturn = $this->createReturnRequest($closedOrder, $closedOrderItem);
        $this->actingAs($customer)
            ->patch(route('orders.returns.cancel', [$closedOrder->order_code, $closedReturn->id]))
            ->assertRedirect(route('orders.show', $closedOrder->order_code));

        // Gửi yêu cầu hoàn hàng cho đơn đầu tiên và đẩy qua bước duyệt -> nhận hàng
        $this->actingAs($customer)
            ->post(route('orders.returns.store', $order->order_code), $this->returnPayload($orderItem))
            ->assertRedirect(route('orders.show', $order->order_code));

        $returnRequest = $order->returnRequests()->firstOrFail();

        // Kiểm tra progressSteps ở trạng thái 'requested'
        $requestedSteps = $returnRequest->fresh()->progressSteps();
        $this->assertSame('current', $requestedSteps[0]['state']);
        $this->assertSame('pending', $requestedSteps[1]['state']);

        // Duyệt & tiếp nhận hàng tại chi nhánh
        $this->receiveReturnRequest($admin, $returnRequest);
        $returnRequest->refresh()->load('items');
        $receivedSteps = $returnRequest->progressSteps();
        $this->assertSame('done', $receivedSteps[0]['state']);
        $this->assertSame('done', $receivedSteps[1]['state']);
        $this->assertSame('current', $receivedSteps[2]['state']);
        $this->assertSame('pending', $receivedSteps[3]['state']);

        // Kiểm tra QC xong -> bước 4 ('Đã kiểm tra QC') chuyển sang current
        $this->inspectReturnRequest($admin, $returnRequest, 'restock');
        $returnRequest->refresh()->load('items');
        $inspectedSteps = $returnRequest->progressSteps();
        $this->assertSame('done', $inspectedSteps[2]['state']);
        $this->assertSame('current', $inspectedSteps[3]['state']);
        $this->assertSame('pending', $inspectedSteps[4]['state']);

        // Kiểm tra giao diện mặc định mở tab 'list' khi khách đã có phiếu hoàn
        $this->actingAs($customer)
            ->get(route('orders.returns.index'))
            ->assertOk()
            ->assertViewHas('activeTab', 'list')
            ->assertSee('Tạo đơn trả hàng')
            ->assertSee('Chi tiết các đơn đã tạo phiếu hoàn')
            ->assertSee('Tiến độ xử lý phiếu hoàn hàng')
            ->assertSee('Gửi yêu cầu')
            ->assertSee('Đã duyệt & Chờ gửi hàng')
            ->assertSee('Đã nhận tại chi nhánh')
            ->assertSee('Đã kiểm tra QC')
            ->assertSee('Đã hoàn tiền')
            ->assertSee('Khách gửi yêu cầu')
            ->assertSee('Đã duyệt yêu cầu')
            ->assertSee('Đã nhận hàng')
            ->assertSee('Xem tiến độ đơn hàng gốc')
            ->assertSee('Đơn hàng gốc đã giao tới khách hàng thành công.')
            ->assertSee($eligibleOrder->order_code);

        // Chuyển rõ sang tab 'create'
        $this->actingAs($customer)
            ->get(route('orders.returns.index', ['tab' => 'create']))
            ->assertOk()
            ->assertViewHas('activeTab', 'create')
            ->assertSee('Tạo yêu cầu hoàn hàng / hoàn tiền mới');

        // Lọc các phiếu đã đóng (Từ chối / Đã hủy)
        $this->actingAs($customer)
            ->get(route('orders.returns.index', ['tab' => 'list', 'status' => 'closed']))
            ->assertOk()
            ->assertViewHas('activeTab', 'list')
            ->assertSee($closedOrder->order_code)
            ->assertSee('Khách đã hủy yêu cầu')
            ->assertDontSee('Đã kiểm tra tình trạng sản phẩm.');

        // Kiểm tra progressSteps của phiếu đã hủy
        $cancelledSteps = $closedReturn->fresh()->progressSteps();
        $this->assertCount(2, $cancelledSteps);
        $this->assertSame('done', $cancelledSteps[0]['state']);
        $this->assertSame('stopped', $cancelledSteps[1]['state']);
    }

    public function test_return_receipt_pdf_splits_request_types_when_returning_two_or_more_units(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        [$order, $orderItem] = $this->createDeliveredOrder($customer, [
            'order_code' => 'ORD-PDF-SPLIT',
            'subtotal' => 20000000,
            'shipping_fee' => 0,
            'total_amount' => 20000000,
        ]);
        $orderItem->forceFill([
            'product_name' => 'iPhone 16 Pro 256GB',
            'quantity' => 2,
            'unit_price' => 10000000,
            'total_price' => 20000000,
        ])->save();

        $this->actingAs($customer)
            ->post(route('orders.returns.store', $order->order_code), [
                'request_type' => OrderReturnRequest::TYPE_DEFECTIVE,
                'reason' => 'Trả 2 máy với 2 lý do khác nhau.',
                'condition_check_required' => '1',
                'condition_confirmed' => '1',
                'items' => [[
                    'selected' => '1',
                    'order_item_id' => $orderItem->id,
                    'quantity' => 2,
                    'units' => [
                        [
                            'request_type' => OrderReturnRequest::TYPE_WRONG_ITEM,
                            'imei_or_serial' => 'IMEI-UNIT-001',
                            'note' => 'Giao nhầm màu',
                        ],
                        [
                            'request_type' => OrderReturnRequest::TYPE_CHANGE_OF_MIND,
                            'imei_or_serial' => 'IMEI-UNIT-002',
                            'note' => 'Không còn nhu cầu',
                        ],
                    ],
                ]],
            ])
            ->assertRedirect(route('orders.show', $order->order_code));

        $returnRequest = $order->returnRequests()
            ->with(['order.user', 'receivedBranch', 'items.orderItem'])
            ->firstOrFail();

        $renderedHtml = view('pdf.return-receipt', ['returnRequest' => $returnRequest])->render();
        $this->assertStringContainsString('Tổng số sản phẩm trả:', $renderedHtml);
        $this->assertStringContainsString('2 sản phẩm', $renderedHtml);
        $this->assertStringContainsString('Máy #1', $renderedHtml);
        $this->assertStringContainsString('IMEI-UNIT-001', $renderedHtml);
        $this->assertStringContainsString('Giao sai sản phẩm', $renderedHtml);
        $this->assertStringContainsString('Máy #2', $renderedHtml);
        $this->assertStringContainsString('IMEI-UNIT-002', $renderedHtml);
        $this->assertStringContainsString('Đổi ý', $renderedHtml);

        // Xác nhận cả route tải PDF của khách hàng lẫn Admin đều trả về PDF hợp lệ
        $this->actingAs($customer)
            ->get(route('orders.returns.receipt', [$order->order_code, $returnRequest->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('admin.order-returns.receipt', $returnRequest->id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
