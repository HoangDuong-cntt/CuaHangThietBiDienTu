<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderOptimisticLockingTest extends TestCase
{
    use RefreshDatabase;

    public function test_concurrent_blade_edit_prevents_lost_update_and_reloads_latest_data(): void
    {
        $adminOne = User::factory()->create(['role' => 'admin']);
        $adminTwo = User::factory()->create(['role' => 'admin']);
        [$order, $item] = $this->createOrderWithItem(unitPrice: '120.00', quantity: 1);

        $this->assertSame(1, $order->version);

        // Cả 2 người cùng mở trang sửa đơn ở version = 1
        $this->actingAs($adminOne)
            ->get(route('admin.orders.edit', $order->order_code))
            ->assertOk()
            ->assertSee('<input type="hidden" name="version" value="1">', false);

        $this->actingAs($adminTwo)
            ->get(route('admin.orders.edit', $order->order_code))
            ->assertOk()
            ->assertSee('<input type="hidden" name="version" value="1">', false);

        // Người 1 sửa giá từ 120 -> 90 và bấm lưu trước (gửi kèm version = 1)
        $firstResponse = $this->actingAs($adminOne)
            ->put(route('admin.orders.update', $order->order_code), $this->payload($order, $item, [
                'version' => 1,
                'unit_price' => 90,
                'quantity' => 1,
            ]));

        $firstResponse->assertRedirect(route('admin.orders.edit', $order->order_code));
        $firstResponse->assertSessionHas('status');

        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'unit_price' => '90.00',
            'quantity' => 1,
            'total_price' => '90.00',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'subtotal' => '90.00',
            'total_amount' => '90.00',
            'version' => 2,
        ]);

        // Người 2 bấm lưu sau 1 giây với version = 1 cũ, đổi số lượng thành 5 nhưng gửi lại giá 120 cũ
        $secondResponse = $this->actingAs($adminTwo)
            ->put(route('admin.orders.update', $order->order_code), $this->payload($order, $item, [
                'version' => 1,
                'unit_price' => 120,
                'quantity' => 5,
            ]));

        $secondResponse->assertRedirect(route('admin.orders.edit', $order->order_code));
        $secondResponse->assertSessionHas(
            'conflict_error',
            'Đơn hàng vừa được người khác cập nhật trước bạn. Dữ liệu mới nhất đã được tải lại, vui lòng kiểm tra trước khi lưu.',
        );
        $this->assertFalse(session()->hasOldInput('version'));
        $this->assertFalse(session()->hasOldInput('items'));

        // Mở lại trang edit phải nạp dữ liệu mới nhất (giá 90, số lượng 1, version 2) và hiện cảnh báo xung đột
        $this->actingAs($adminTwo)
            ->get(route('admin.orders.edit', $order->order_code))
            ->assertOk()
            ->assertSee('Đơn hàng vừa được người khác cập nhật trước bạn. Dữ liệu mới nhất đã được tải lại, vui lòng kiểm tra trước khi lưu.')
            ->assertSee('<input type="hidden" name="version" value="2">', false)
            ->assertSee('value="90.00"', false)
            ->assertSee('value="1"', false);

        // Kiểm tra DB sau cùng: giữ nguyên giá 90, số lượng 1, version 2
        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'unit_price' => '90.00',
            'quantity' => 1,
            'total_price' => '90.00',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'subtotal' => '90.00',
            'total_amount' => '90.00',
            'version' => 2,
        ]);
    }

    public function test_concurrent_json_edit_returns_409_conflict_with_latest_order_data(): void
    {
        $adminOne = User::factory()->create(['role' => 'admin']);
        $adminTwo = User::factory()->create(['role' => 'admin']);
        [$order, $item] = $this->createOrderWithItem(unitPrice: '120.00', quantity: 1);

        // Request 1 với version = 1, đổi giá thành 90
        $this->actingAs($adminOne)
            ->putJson(route('admin.orders.update', $order->order_code), $this->payload($order, $item, [
                'version' => 1,
                'unit_price' => 90,
                'quantity' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('order.version', 2)
            ->assertJsonPath('order.total_amount', '90.00')
            ->assertJsonPath('order.items.0.unit_price', '90.00');

        // Request 2 gửi version = 1 cũ, đổi số lượng thành 5 và giá 120 cũ -> 409 Conflict
        $this->actingAs($adminTwo)
            ->putJson(route('admin.orders.update', $order->order_code), $this->payload($order, $item, [
                'version' => 1,
                'unit_price' => 120,
                'quantity' => 5,
            ]))
            ->assertStatus(409)
            ->assertJsonPath(
                'message',
                'Đơn hàng vừa được người khác cập nhật trước bạn. Dữ liệu mới nhất đã được tải lại, vui lòng kiểm tra trước khi lưu.',
            )
            ->assertJsonPath('order.version', 2)
            ->assertJsonPath('order.total_amount', '90.00')
            ->assertJsonPath('order.items.0.unit_price', '90.00')
            ->assertJsonPath('order.items.0.quantity', 1);

        // Kiểm tra DB cuối cùng
        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'unit_price' => '90.00',
            'quantity' => 1,
            'total_price' => '90.00',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'subtotal' => '90.00',
            'total_amount' => '90.00',
            'version' => 2,
        ]);
    }

    public function test_backend_recalculates_totals_and_protects_version_from_mass_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$order, $item] = $this->createOrderWithItem(unitPrice: '120.00', quantity: 1);

        $this->assertNotContains('version', $order->getFillable());
        $order->fill(['version' => 999]);
        $this->assertSame(1, $order->version);

        $payload = $this->payload($order, $item, [
            'version' => 1,
            'unit_price' => 90,
            'quantity' => 3,
            'discount_amount' => 20,
            'shipping_fee' => 15,
        ]);
        $payload['subtotal'] = 1;
        $payload['total_amount'] = 1;
        $payload['items'][0]['total_price'] = 1;

        $this->actingAs($admin)
            ->putJson(route('admin.orders.update', $order->order_code), $payload)
            ->assertOk()
            ->assertJsonPath('order.version', 2)
            ->assertJsonPath('order.subtotal', '270.00')
            ->assertJsonPath('order.total_amount', '265.00')
            ->assertJsonPath('order.items.0.total_price', '270.00');
    }

    public function test_update_validates_version_rule_and_returns_404_when_order_missing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$order, $item] = $this->createOrderWithItem(unitPrice: '120.00', quantity: 1);

        $missingVersionPayload = $this->payload($order, $item, ['version' => 1]);
        unset($missingVersionPayload['version']);

        $this->actingAs($admin)
            ->putJson(route('admin.orders.update', $order->order_code), $missingVersionPayload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['version']);

        $this->actingAs($admin)
            ->putJson(route('admin.orders.update', $order->order_code), $this->payload($order, $item, ['version' => 0]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['version']);

        $this->actingAs($admin)
            ->putJson(route('admin.orders.update', 'NON-EXISTENT-CODE'), $this->payload($order, $item, ['version' => 1]))
            ->assertNotFound();
    }

    public function test_status_change_increments_version_and_blocks_stale_concurrent_edit(): void
    {
        Mail::fake();

        $adminOne = User::factory()->create(['role' => 'admin']);
        $adminTwo = User::factory()->create(['role' => 'admin']);
        [$order, $item] = $this->createOrderWithItem(unitPrice: '120.00', quantity: 1);

        $this->actingAs($adminOne)
            ->patch(route('admin.orders.status.update', $order->order_code), [
                'status' => 'confirmed',
            ])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $this->assertSame(2, $order->fresh()->version);

        $this->actingAs($adminTwo)
            ->putJson(route('admin.orders.update', $order->order_code), $this->payload($order, $item, [
                'version' => 1,
                'unit_price' => 150,
                'quantity' => 2,
            ]))
            ->assertStatus(409)
            ->assertJsonPath('order.version', 2);

        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'unit_price' => '120.00',
            'quantity' => 1,
        ]);
    }

    public function test_non_staff_customer_and_unauthorized_staff_cannot_access_order_edit_or_update(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $unauthorizedStaff = User::factory()->create(['role' => 'staff']);
        [$order, $item] = $this->createOrderWithItem(unitPrice: '120.00', quantity: 1);

        $this->actingAs($customer)
            ->get(route('admin.orders.edit', $order->order_code))
            ->assertRedirect('/');

        $this->actingAs($customer)
            ->put(route('admin.orders.update', $order->order_code), $this->payload($order, $item, ['version' => 1]))
            ->assertRedirect('/');

        $this->actingAs($unauthorizedStaff)
            ->get(route('admin.orders.edit', $order->order_code))
            ->assertForbidden();

        $this->actingAs($unauthorizedStaff)
            ->putJson(route('admin.orders.update', $order->order_code), $this->payload($order, $item, ['version' => 1]))
            ->assertForbidden();
    }

    /**
     * @return array{0: Order, 1: OrderItem}
     */
    private function createOrderWithItem(string $unitPrice, int $quantity): array
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Tai nghe chống ồn Studio',
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => $unitPrice,
            'stock_quantity' => 20,
        ]);

        $lineTotal = number_format((float) $unitPrice * $quantity, 2, '.', '');

        $order = Order::factory()->create([
            'receiver_name' => 'Nguyen Van A',
            'receiver_phone' => '0901234567',
            'shipping_address' => '123 Le Loi, Nha Trang',
            'subtotal' => $lineTotal,
            'discount_amount' => '0.00',
            'shipping_fee' => '0.00',
            'total_amount' => $lineTotal,
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ]);

        $item = $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_info' => 'Đen',
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_price' => $lineTotal,
        ]);

        return [$order->fresh(), $item];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Order $order, OrderItem $item, array $overrides = []): array
    {
        return [
            'version' => $overrides['version'] ?? $order->version,
            'receiver_name' => $overrides['receiver_name'] ?? $order->receiver_name,
            'receiver_phone' => $overrides['receiver_phone'] ?? $order->receiver_phone,
            'shipping_address' => $overrides['shipping_address'] ?? $order->shipping_address,
            'note' => $overrides['note'] ?? $order->note,
            'discount_amount' => $overrides['discount_amount'] ?? $order->discount_amount,
            'shipping_fee' => $overrides['shipping_fee'] ?? $order->shipping_fee,
            'items' => [
                [
                    'id' => $item->id,
                    'unit_price' => $overrides['unit_price'] ?? $item->unit_price,
                    'quantity' => $overrides['quantity'] ?? $item->quantity,
                ],
            ],
        ];
    }
}
