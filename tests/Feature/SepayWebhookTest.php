<?php

namespace Tests\Feature;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SepayWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_bank_transfer_details_and_qr_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $origin = StoreSetting::originAddress();

        $this->actingAs($admin)
            ->get(route('admin.settings.store.edit'))
            ->assertOk()
            ->assertSee('Tài khoản nhận chuyển khoản QR');

        $this->actingAs($admin)
            ->put(route('admin.settings.store.update'), [
                'store_name' => $origin['name'],
                'store_phone' => $origin['phone'],
                'store_province' => $origin['province'],
                'store_ward' => $origin['ward'],
                'store_street_address' => $origin['street_address'],
                'freeship_min_subtotal' => 5000000,
                'freeship_discount_amount' => 30000,
                'bank_transfer_bank_name' => 'Ngân hàng thử nghiệm',
                'bank_transfer_account_number' => '0123456789',
                'bank_transfer_account_name' => 'NGUYEN VAN A',
                'bank_transfer_qr' => UploadedFile::fake()->image('bank-qr.png'),
            ])
            ->assertRedirect();

        $qrPath = StoreSetting::getValue('bank_transfer_qr_image_path');

        $this->assertSame('Ngân hàng thử nghiệm', StoreSetting::getValue('bank_transfer_bank_name'));
        $this->assertSame('0123456789', StoreSetting::getValue('bank_transfer_account_number'));
        $this->assertSame('NGUYEN VAN A', StoreSetting::getValue('bank_transfer_account_name'));
        $this->assertIsString($qrPath);
        Storage::disk('public')->assertExists($qrPath);
    }

    public function test_checkout_places_bank_transfer_order_and_shows_qr_and_unique_payment_reference(): void
    {
        Storage::fake('public');
        Mail::fake();
        $this->configureBankTransfer();

        $user = User::factory()->create();
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 12000000,
            'stock_quantity' => 5,
        ]);
        $branch = Branch::query()->where('is_default', true)->firstOrFail();
        BranchInventory::query()->create([
            'branch_id' => $branch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 5,
        ]);
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('value="bank_transfer"', false)
            ->assertSee('Chuyển khoản ngân hàng bằng QR');

        $response = $this->actingAs($user)->post(route('checkout.store'), [
            'receiver_name' => 'Nguyen Van A',
            'receiver_phone' => '0900000000',
            'province' => 'TP HCM',
            'district' => 'Quan 1',
            'ward' => 'Ben Nghe',
            'street_address' => '1 Nguyen Hue',
            'shipping_method' => 'standard',
            'payment_method' => 'bank_transfer',
        ]);
        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('orders.show', ['orderCode' => $order->order_code]));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_method' => 'bank_transfer',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);

        config([
            'app.url' => 'https://unreachable.example',
            'filesystems.disks.public.url' => 'https://unreachable.example/storage',
        ]);

        $this->actingAs($user)
            ->get(route('orders.show', $order->order_code, false))
            ->assertOk()
            ->assertSee('Ngân hàng thử nghiệm')
            ->assertSee('0123456789')
            ->assertSee(number_format($order->total_amount, 0, ',', '.'))
            ->assertSee($order->order_code)
            ->assertSee('src="'.asset('storage/bank-transfer/bank-qr.png').'"', false)
            ->assertSee('payment-status')
            ->assertDontSee('https://unreachable.example/storage/');
    }

    public function test_signed_sepay_webhook_confirms_a_matching_transfer_once(): void
    {
        Mail::fake();
        $this->configureBankTransfer();
        $order = Order::factory()->create([
            'payment_method' => 'bank_transfer',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);
        $payload = $this->successPayload($order);

        $this->sendWebhook($payload)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'order_id' => $order->id,
            'transaction_ref' => 'SEPAY-'.$payload['id'],
            'gateway' => 'sepay',
            'amount' => $order->total_amount,
            'status' => 'success',
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status' => 'confirmed',
            'description' => 'Đơn hàng được tự động xác nhận sau khi nhận chuyển khoản qua SePay.',
            'changed_by' => null,
        ]);

        $this->sendWebhook($payload)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(1, PaymentTransaction::query()->where('gateway', 'sepay')->count());
        Mail::assertQueued(OrderStatusUpdatedMail::class, 1);
    }

    public function test_late_sepay_transfer_waits_for_a_manual_refund_instead_of_reconfirming_the_order(): void
    {
        Mail::fake();
        $this->configureBankTransfer();
        $variant = ProductVariant::factory()->create(['stock_quantity' => 3]);
        $order = Order::factory()->create([
            'payment_method' => 'bank_transfer',
            'payment_status' => 'unpaid',
            'status' => 'pending',
            'inventory_reservation_status' => 'reserved',
            'inventory_reservation_expires_at' => now()->subMinute(),
        ]);
        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'quantity' => 2,
            'unit_price' => 12000000,
            'total_price' => 24000000,
        ]);
        $payload = $this->successPayload($order);

        $this->sendWebhook($payload)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Payment received after order cancellation; refund is pending.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled',
            'payment_status' => 'refund_pending',
            'inventory_reservation_status' => 'released',
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'order_id' => $order->id,
            'transaction_ref' => 'SEPAY-'.$payload['id'],
            'status' => 'success',
        ]);
        $this->assertSame(5, $variant->fresh()->stock_quantity);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order->order_code))
            ->assertOk()
            ->assertSee('SePay không tự hoàn tiền');

        $this->actingAs($admin)
            ->post(route('admin.orders.refund', $order->order_code), [
                'refund_reason' => 'Đã chuyển khoản hoàn lại qua ngân hàng',
            ])
            ->assertRedirect(route('admin.orders.show', $order->order_code));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'refunded',
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'order_id' => $order->id,
            'status' => 'refunded',
            'refund_reason' => 'Đã chuyển khoản hoàn lại qua ngân hàng',
        ]);
    }

    public function test_sepay_webhook_rejects_bad_signatures_and_incorrect_transfer_amounts(): void
    {
        Mail::fake();
        $this->configureBankTransfer();
        $order = Order::factory()->create([
            'payment_method' => 'bank_transfer',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);
        $payload = $this->successPayload($order);

        $this->sendWebhook($payload, 'sha256='.str_repeat('0', 64))
            ->assertUnauthorized()
            ->assertJsonPath('success', false);

        $payload['accountNumber'] = '9999999999';
        $payload['id']++;

        $this->sendWebhook($payload)
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $payload['accountNumber'] = '0123456789';
        $payload['id']++;
        $payload['transferAmount']--;

        $this->sendWebhook($payload)
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $payload['id']++;
        $payload['transferAmount']++;
        $payload['content'] = 'Thanh toan ST000000ABCDEFGH';

        $this->sendWebhook($payload)
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);
        $this->assertDatabaseCount('payment_transactions', 0);
        Mail::assertNothingQueued();
    }

    private function configureBankTransfer(): void
    {
        config(['services.sepay.webhook_secret' => 'test-sepay-webhook-secret']);
        StoreSetting::setMany([
            'bank_transfer_bank_name' => 'Ngân hàng thử nghiệm',
            'bank_transfer_account_number' => '0123456789',
            'bank_transfer_account_name' => 'NGUYEN VAN A',
            'bank_transfer_qr_image_path' => 'bank-transfer/bank-qr.png',
        ]);
        Storage::disk('public')->put('bank-transfer/bank-qr.png', 'test-qr-image');
    }

    /**
     * @return array<string, int|string>
     */
    private function successPayload(Order $order): array
    {
        return [
            'id' => 123456,
            'gateway' => 'Vietcombank',
            'accountNumber' => '0123456789',
            'transferType' => 'in',
            'transferAmount' => (int) $order->total_amount,
            'content' => 'Thanh toan '.$order->order_code,
            'referenceCode' => 'FT123456789',
        ];
    }

    private function sendWebhook(array $payload, ?string $signatureOverride = null): TestResponse
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $signature = $signatureOverride ?? 'sha256='.hash_hmac(
            'sha256',
            $timestamp.'.'.$body,
            'test-sepay-webhook-secret',
        );

        return $this->call('POST', route('payments.sepay.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SEPAY_TIMESTAMP' => $timestamp,
            'HTTP_X_SEPAY_SIGNATURE' => $signature,
        ], $body);
    }
}
