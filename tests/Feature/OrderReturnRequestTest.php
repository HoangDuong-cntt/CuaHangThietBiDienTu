<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Device;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturnRequest;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\OrderReturnStatusNotification;
use App\Services\LoyaltyLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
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
}
