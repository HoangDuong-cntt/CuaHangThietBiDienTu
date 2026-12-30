<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Mail\PreorderArrivedMail;
use App\Mail\PreorderConfirmedMail;
use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPreorder;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
use App\Notifications\AdminOperationalNotification;
use App\Notifications\PreorderStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProductPreorderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_register_preorder_and_non_arrived_product_is_blocked_from_cart(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        [$product, $variant, $branch] = $this->createPreorderProduct([
            'preorder_limit' => 2,
            'preorder_perk_text' => 'Tặng ốp lưng MagSafe & giảm 1.000.000đ',
        ]);

        // Trang sản phẩm hiển thị chế độ đặt trước & ẩn mua ngay
        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('ĐẶT TRƯỚC NGAY — GIỮ SUẤT ƯU ĐÃI')
            ->assertSee('Tặng ốp lưng MagSafe');

        // Không cho thêm vào giỏ hàng khi sản phẩm đang ở giai đoạn nhận đặt trước
        $this->postJson(route('cart.add'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors('quantity');

        // Thiếu thông tin bắt buộc bị từ chối
        $this->post(route('preorders.store'), [
            'product_id' => $product->id,
            'fulfillment_preference' => 'delivery',
            'quantity' => 1,
        ])->assertSessionHasErrors(['customer_name', 'customer_phone', 'customer_email', 'shipping_address']);

        // Khách vãng lai đăng ký đặt trước hợp lệ
        $response = $this->post(route('preorders.store'), [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'customer_name' => 'Trần Minh Khách',
            'customer_phone' => '0901234567',
            'customer_email' => 'guest.preorder@example.com',
            'quantity' => 1,
            'fulfillment_preference' => 'delivery',
            'shipping_address' => '123 Trần Phú, Nha Trang, Khánh Hòa',
            'note' => 'Ưu tiên máy màu Titan tự nhiên',
        ]);

        $preorder = ProductPreorder::query()->firstOrFail();
        $response->assertRedirect(route('preorders.claim', ['token' => $preorder->access_token]));

        $this->assertNull($preorder->user_id);
        $this->assertTrue($preorder->isGuest());
        $this->assertSame(ProductPreorder::STATUS_RESERVED, $preorder->status);
        $this->assertStringStartsWith('PRE-', $preorder->preorder_code);

        Mail::assertQueued(PreorderConfirmedMail::class, fn (PreorderConfirmedMail $mail): bool => $mail->hasTo('guest.preorder@example.com'));

        $this->assertTrue(
            $admin->notifications()
                ->where('type', AdminOperationalNotification::class)
                ->where('data->category', 'preorders')
                ->exists()
        );

        // Chặn trùng email/SĐT cho cùng sản phẩm
        $this->post(route('preorders.store'), [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'customer_name' => 'Trần Minh Khách',
            'customer_phone' => '0901234567',
            'customer_email' => 'guest.preorder@example.com',
            'quantity' => 1,
            'fulfillment_preference' => 'store_pickup',
            'preferred_branch_id' => $branch->id,
        ])->assertSessionHasErrors('customer_email');

        // Chặn vượt giới hạn suất đặt trước (limit = 2, đã giữ 1 -> đăng ký 2 bị chặn)
        $this->post(route('preorders.store'), [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'customer_name' => 'Khách Thứ Hai',
            'customer_phone' => '0912345678',
            'customer_email' => 'second.guest@example.com',
            'quantity' => 2,
            'fulfillment_preference' => 'store_pickup',
            'preferred_branch_id' => $branch->id,
        ])->assertSessionHasErrors('quantity');
    }

    public function test_arrival_opens_24h_priority_window_notifies_all_customers_and_blocks_non_preorder_buyers(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $memberCustomer = User::factory()->create(['role' => 'customer', 'email' => 'member@example.com']);
        $otherCustomer = User::factory()->create(['role' => 'customer', 'email' => 'nonpreorder@example.com']);

        [$product, $variant, $branch] = $this->createPreorderProduct([
            'preorder_priority_hours' => 24,
        ]);

        // 1) Khách vãng lai đặt trước
        $this->post(route('preorders.store'), [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'customer_name' => 'Khách Vãng Lai',
            'customer_phone' => '0909888777',
            'customer_email' => 'guest@example.com',
            'quantity' => 1,
            'fulfillment_preference' => 'delivery',
            'shipping_address' => '45 Nguyễn Thị Minh Khai, Nha Trang',
        ])->assertRedirect();

        // 2) Khách đã đăng nhập đặt trước
        $this->actingAs($memberCustomer)
            ->post(route('preorders.store'), [
                'product_id' => $product->id,
                'product_variant_id' => $variant->id,
                'customer_name' => $memberCustomer->name,
                'customer_phone' => '0988111222',
                'customer_email' => $memberCustomer->email,
                'quantity' => 1,
                'fulfillment_preference' => 'store_pickup',
                'preferred_branch_id' => $branch->id,
            ])->assertRedirect();

        $guestPreorder = ProductPreorder::query()->where('customer_email', 'guest@example.com')->firstOrFail();
        $memberPreorder = ProductPreorder::query()->where('customer_email', 'member@example.com')->firstOrFail();

        // 3) Admin xác nhận hàng đã nhập về chính thức (+ nhập kho 10 máy tại chi nhánh) -> Mở ưu tiên 24 giờ
        $this->actingAs($admin)
            ->post(route('admin.preorders.products.arrive', $product), [
                'priority_hours' => 24,
                'restock_branch_id' => $branch->id,
                'restock' => [
                    $variant->id => 10,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $product->refresh();
        $variant->refresh();
        $guestPreorder->refresh();
        $memberPreorder->refresh();

        $this->assertSame('priority_window', $product->preorderPhase());
        $this->assertSame(10, (int) $variant->stock_quantity);
        $this->assertNotNull($product->preorder_arrived_at);
        $this->assertNotNull($product->preorder_public_sale_at);
        $this->assertSame(24, (int) round($product->preorder_arrived_at->diffInHours($product->preorder_public_sale_at)));

        $this->assertSame(ProductPreorder::STATUS_NOTIFIED, $guestPreorder->status);
        $this->assertSame(ProductPreorder::STATUS_NOTIFIED, $memberPreorder->status);

        // Cả khách vãng lai & khách thành viên đều nhận được Email thông báo hàng về
        Mail::assertQueued(PreorderArrivedMail::class, fn (PreorderArrivedMail $mail): bool => $mail->hasTo('guest@example.com'));
        Mail::assertQueued(PreorderArrivedMail::class, fn (PreorderArrivedMail $mail): bool => $mail->hasTo('member@example.com'));

        // Thành viên có tài khoản nhận thêm thông báo chuông trong web
        $this->assertTrue(
            $memberCustomer->notifications()
                ->where('type', PreorderStatusNotification::class)
                ->where('data->status', ProductPreorder::STATUS_NOTIFIED)
                ->exists()
        );

        // 4) Trong 24h ưu tiên: Khách CHƯA đặt trước bị chặn mua
        $this->actingAs($otherCustomer)
            ->postJson(route('cart.add'), [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantity');

        $this->actingAs($otherCustomer)
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Đang mở bán độc quyền cho khách đã đặt trước');

        // 5) Khách vãng lai mở link ưu tiên (hoặc tra cứu mã + SĐT) -> xác nhận mua & thanh toán trực tiếp KHÔNG cần đăng nhập!
        auth()->logout();
        $this->post(route('preorders.unlock'), [
            'preorder_code' => $guestPreorder->preorder_code,
            'customer_phone' => $guestPreorder->customer_phone,
        ])->assertRedirect(route('preorders.claim', ['token' => $guestPreorder->access_token]));

        $this->get(route('preorders.claim', ['token' => $guestPreorder->access_token]))
            ->assertOk()
            ->assertSee('Xác nhận mua & Thanh toán ưu tiên')
            ->assertSee($guestPreorder->preorder_code);

        $this->post(route('preorders.confirm', ['token' => $guestPreorder->access_token]), [
            'product_variant_id' => $variant->id,
            'fulfillment_type' => 'delivery',
            'receiver_name' => 'Khách Vãng Lai',
            'receiver_phone' => '0909888777',
            'province' => 'Khánh Hòa',
            'ward' => 'Phường Lộc Thọ',
            'street_address' => '45 Nguyễn Thị Minh Khai',
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
        ])->assertRedirect(route('preorders.claim', ['token' => $guestPreorder->access_token]));

        $guestPreorder->refresh();
        $variant->refresh();
        $this->assertSame(ProductPreorder::STATUS_CONVERTED, $guestPreorder->status);
        $this->assertNotNull($guestPreorder->converted_order_id);
        $this->assertSame(9, (int) $variant->stock_quantity);

        $createdOrder = Order::query()->findOrFail($guestPreorder->converted_order_id);
        $this->assertSame('Khách Vãng Lai', $createdOrder->receiver_name);
        Mail::assertQueued(OrderConfirmationMail::class, fn (OrderConfirmationMail $mail): bool => $mail->hasTo('guest@example.com'));

        // 6) Thành viên đã đặt trước xem danh sách /my-preorders và được phép thêm vào giỏ trong 24h ưu tiên
        $this->actingAs($memberCustomer)
            ->get(route('preorders.my'))
            ->assertOk()
            ->assertSee($memberPreorder->preorder_code);

        $this->actingAs($memberCustomer)
            ->postJson(route('cart.add'), [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertOk();

        // 7) Sau khi qua 24 giờ (1 ngày): hệ thống tự hết hạn suất chưa mua & khách chưa đặt trước mua bình thường!
        $this->travel(25)->hours();
        $this->artisan('preorders:expire-windows')->assertExitCode(0);

        $memberPreorder->refresh();
        $product->refresh();
        $this->assertSame(ProductPreorder::STATUS_EXPIRED, $memberPreorder->status);
        $this->assertSame('public_open', $product->preorderPhase());

        $this->actingAs($otherCustomer)
            ->postJson(route('cart.add'), [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertOk();
    }

    public function test_admin_can_view_preorder_dashboard_and_open_public_sale_early(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        [$product, $variant, $branch] = $this->createPreorderProduct();

        BranchInventory::query()->create([
            'branch_id' => $branch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 5,
            'low_stock_threshold' => 2,
        ]);
        $variant->syncTotalStockQuantity();

        $this->get(route('preorders.index'))
            ->assertOk()
            ->assertSee($product->name);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Đặt trước sản phẩm mới');

        $this->actingAs($admin)
            ->get(route('admin.preorders.index'))
            ->assertOk()
            ->assertSee($product->name);

        $this->actingAs($admin)
            ->post(route('admin.preorders.products.arrive', $product), [
                'priority_hours' => 24,
            ])
            ->assertRedirect();

        $this->assertSame('priority_window', $product->fresh()->preorderPhase());

        $this->actingAs($admin)
            ->post(route('admin.preorders.products.open-public', $product))
            ->assertRedirect();

        $this->assertSame('public_open', $product->fresh()->preorderPhase());
    }

    public function test_logged_in_customer_preorder_and_claim_forms_autofill_profile_and_saved_address_and_allow_editing(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $customer = User::factory()->create([
            'role' => 'customer',
            'name' => 'Lê Minh Khôi',
            'email' => 'khoi.member@example.com',
            'phone' => '0911222333',
        ]);
        $defaultAddress = UserAddress::query()->create([
            'user_id' => $customer->id,
            'receiver_name' => 'Lê Minh Khôi',
            'receiver_phone' => '0911222333',
            'province' => 'Khánh Hòa',
            'district' => 'Khánh Hòa',
            'ward' => 'Phường Lộc Thọ',
            'street_address' => '88 Trần Phú',
            'is_default' => true,
        ]);

        [$product, $variant, $branch] = $this->createPreorderProduct();

        // 1) Mở trang sản phẩm: form đặt trước tự động điền sẵn hồ sơ & địa chỉ mặc định của khách
        $this->actingAs($customer)
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Lê Minh Khôi')
            ->assertSee('0911222333')
            ->assertSee('khoi.member@example.com')
            ->assertSee($defaultAddress->full_address);

        // 2) Khách gửi phiếu đặt trước bằng thông tin đã điền sẵn
        $this->actingAs($customer)
            ->post(route('preorders.store'), [
                'product_id' => $product->id,
                'product_variant_id' => $variant->id,
                'customer_name' => $defaultAddress->receiver_name,
                'customer_phone' => $defaultAddress->receiver_phone,
                'customer_email' => $customer->email,
                'quantity' => 1,
                'fulfillment_preference' => 'delivery',
                'shipping_address' => $defaultAddress->full_address,
            ])
            ->assertRedirect();

        $preorder = ProductPreorder::query()->where('user_id', $customer->id)->firstOrFail();

        // 3) Admin xác nhận hàng đã về -> mở ưu tiên 24h
        $this->actingAs($admin)
            ->post(route('admin.preorders.products.arrive', $product), [
                'priority_hours' => 24,
                'restock_branch_id' => $branch->id,
                'restock' => [$variant->id => 5],
            ])
            ->assertRedirect();

        // 4) Khi đến ngày mua, mở trang claim: tự động điền sẵn người nhận, SĐT, Tỉnh/TP, Phường/Xã, Địa chỉ cụ thể
        $this->actingAs($customer)
            ->get(route('preorders.claim', ['token' => $preorder->access_token]))
            ->assertOk()
            ->assertViewHas('prefillReceiverName', 'Lê Minh Khôi')
            ->assertViewHas('prefillReceiverPhone', '0911222333')
            ->assertViewHas('prefillProvince', 'Tỉnh Khánh Hòa')
            ->assertViewHas('prefillWard', 'Phường Lộc Thọ')
            ->assertViewHas('prefillStreet', '88 Trần Phú')
            ->assertSee('88 Trần Phú')
            ->assertSee('Phường Lộc Thọ');

        // 5) Khách có thể sửa lại thông tin nhận hàng ngay lúc xác nhận mua
        $this->actingAs($customer)
            ->post(route('preorders.confirm', ['token' => $preorder->access_token]), [
                'product_variant_id' => $variant->id,
                'fulfillment_type' => 'delivery',
                'receiver_name' => 'Lê Minh Khôi (Văn phòng)',
                'receiver_phone' => '0988999000',
                'province' => 'Thành phố Hồ Chí Minh',
                'ward' => 'Phường Bến Nghé',
                'street_address' => '10 Nguyễn Huệ',
                'shipping_method' => 'standard',
                'payment_method' => 'cod',
            ])
            ->assertRedirect(route('preorders.claim', ['token' => $preorder->access_token]));

        $order = Order::query()->findOrFail($preorder->fresh()->converted_order_id);
        $this->assertSame('Lê Minh Khôi (Văn phòng)', $order->receiver_name);
        $this->assertSame('0988999000', $order->receiver_phone);
        $this->assertStringContainsString('10 Nguyễn Huệ, Phường Bến Nghé, Thành phố Hồ Chí Minh', $order->shipping_address);
    }

    /**
     * @param  array<string, mixed>  $productOverrides
     * @return array{0: Product, 1: ProductVariant, 2: Branch}
     */
    private function createPreorderProduct(array $productOverrides = []): array
    {
        $category = Category::query()->create([
            'name' => 'Điện thoại Flagship',
            'slug' => 'dien-thoai-flagship-'.uniqid(),
            'is_visible' => true,
        ]);

        $brand = Brand::query()->create([
            'name' => 'Apple',
            'slug' => 'apple-'.uniqid(),
            'is_visible' => true,
        ]);

        $branch = Branch::query()->create([
            'code' => 'BR-'.strtoupper(substr(uniqid(), -6)),
            'name' => 'Chi nhánh Trung tâm Nha Trang',
            'phone' => '0900111222',
            'province' => 'Khánh Hòa',
            'ward' => 'Phường Lộc Thọ',
            'street_address' => '01 Trần Phú',
            'is_default' => true,
            'is_active' => true,
        ]);

        $product = Product::query()->create(array_merge([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'iPhone 17 Pro Max 256GB',
            'slug' => 'iphone-17-pro-max-'.uniqid(),
            'sku_master' => 'IP17PM-'.strtoupper(substr(uniqid(), -5)),
            'base_price' => 34990000,
            'sale_price' => 33990000,
            'warranty_months' => 12,
            'weight_grams' => 230,
            'total_sold' => 0,
            'is_active' => true,
            'is_preorder_enabled' => true,
            'preorder_release_at' => now()->addDays(5),
            'preorder_priority_hours' => 24,
            'preorder_limit' => 50,
            'preorder_perk_text' => 'Ưu tiên nhận máy đợt đầu + giảm 1.000.000đ',
        ], $productOverrides));

        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'IP17PM-TITAN-256-'.strtoupper(substr(uniqid(), -4)),
            'color_name' => 'Titan Tự Nhiên',
            'color_hex' => '#B8B2A6',
            'ram' => '12GB',
            'storage' => '256GB',
            'price' => 34990000,
            'sale_price' => 33990000,
            'stock_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        return [$product, $variant, $branch];
    }
}
