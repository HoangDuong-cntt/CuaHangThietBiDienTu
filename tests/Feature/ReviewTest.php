<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected Product $product;

    protected ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->customer = User::create([
            'name' => 'Nguyễn Văn Test',
            'email' => 'customer_review@smarttech.vn',
            'phone' => '0901112233',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $category = Category::create([
            'name' => 'Laptop Test',
            'slug' => 'laptop-test',
            'is_visible' => true,
        ]);

        $brand = Brand::create([
            'name' => 'Dell Test',
            'slug' => 'dell-test',
            'is_visible' => true,
        ]);

        $this->product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Dell XPS 13 Test',
            'slug' => 'dell-xps-13-test',
            'sku_master' => 'DELL-XPS-TEST',
            'base_price' => 25000000,
            'sale_price' => 23000000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $this->product->id,
            'sku' => 'DELL-XPS-TEST-SILVER',
            'color_name' => 'Silver',
            'price' => 23000000,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);
    }

    public function test_guest_cannot_submit_review(): void
    {
        $response = $this->post(route('reviews.store'), [
            'product_id' => $this->product->id,
            'order_item_id' => 1,
            'rating' => 5,
            'comment' => 'Máy rất tốt!',
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_user_cannot_review_incomplete_order(): void
    {
        $order = Order::create([
            'order_code' => 'ORD-PENDING-01',
            'user_id' => $this->customer->id,
            'receiver_name' => $this->customer->name,
            'receiver_phone' => $this->customer->phone,
            'shipping_address' => '123 Đường Test, TP.HCM',
            'subtotal' => 23000000,
            'total_amount' => 23000000,
            'status' => 'pending', // Chưa hoàn tất
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'quantity' => 1,
            'unit_price' => 23000000,
            'total_price' => 23000000,
        ]);

        $response = $this->actingAs($this->customer)->post(route('reviews.store'), [
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'comment' => 'Máy rất mượt!',
        ]);

        $response->assertSessionHasErrors('order_item_id');
        $this->assertDatabaseMissing('reviews', ['order_item_id' => $orderItem->id]);
    }

    public function test_user_cannot_review_order_belonging_to_another_user(): void
    {
        $otherUser = User::create([
            'name' => 'Người Dùng Khác',
            'email' => 'other_user@smarttech.vn',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $order = Order::create([
            'order_code' => 'ORD-OTHER-01',
            'user_id' => $otherUser->id,
            'receiver_name' => $otherUser->name,
            'receiver_phone' => '0909999888',
            'shipping_address' => '456 Đường Khác, Hà Nội',
            'subtotal' => 23000000,
            'total_amount' => 23000000,
            'status' => 'completed',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'quantity' => 1,
            'unit_price' => 23000000,
            'total_price' => 23000000,
        ]);

        $response = $this->actingAs($this->customer)->post(route('reviews.store'), [
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'comment' => 'Không được phép review đơn của người khác',
        ]);

        $response->assertSessionHasErrors('order_item_id');
        $this->assertDatabaseMissing('reviews', ['order_item_id' => $orderItem->id]);
    }

    public function test_user_can_submit_review_for_completed_order(): void
    {
        $order = Order::create([
            'order_code' => 'ORD-COMPLETED-01',
            'user_id' => $this->customer->id,
            'receiver_name' => $this->customer->name,
            'receiver_phone' => $this->customer->phone,
            'shipping_address' => '123 Đường Test, TP.HCM',
            'subtotal' => 23000000,
            'total_amount' => 23000000,
            'status' => 'completed',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'quantity' => 1,
            'unit_price' => 23000000,
            'total_price' => 23000000,
        ]);

        $response = $this->actingAs($this->customer)->post(route('reviews.store'), [
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'comment' => 'Sản phẩm tuyệt vời, pin rất trâu và chạy mượt mà!',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('reviews', [
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'status' => 'approved',
        ]);
    }

    public function test_user_can_submit_review_with_images(): void
    {
        Storage::fake('public');

        $order = Order::create([
            'order_code' => 'ORD-PHOTO-01',
            'user_id' => $this->customer->id,
            'receiver_name' => $this->customer->name,
            'receiver_phone' => $this->customer->phone,
            'shipping_address' => '123 Đường Test, TP.HCM',
            'subtotal' => 23000000,
            'total_amount' => 23000000,
            'status' => 'delivered',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'quantity' => 1,
            'unit_price' => 23000000,
            'total_price' => 23000000,
        ]);

        $file1 = $this->fakePngImage('photo1.png');
        $file2 = $this->fakePngImage('photo2.png');

        $response = $this->actingAs($this->customer)->post(route('reviews.store'), [
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 4,
            'comment' => 'Máy đẹp nguyên seal, kèm ảnh unbox!',
            'images' => [$file1, $file2],
        ]);

        $response->assertSessionHas('success');

        $review = Review::where('order_item_id', $orderItem->id)->first();
        $this->assertNotNull($review);
        $this->assertCount(2, $review->images);
    }

    public function test_user_cannot_review_same_order_item_twice(): void
    {
        $order = Order::create([
            'order_code' => 'ORD-DUP-01',
            'user_id' => $this->customer->id,
            'receiver_name' => $this->customer->name,
            'receiver_phone' => $this->customer->phone,
            'shipping_address' => '123 Đường Test, TP.HCM',
            'subtotal' => 23000000,
            'total_amount' => 23000000,
            'status' => 'completed',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'quantity' => 1,
            'unit_price' => 23000000,
            'total_price' => 23000000,
        ]);

        // Tạo review lần 1
        Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'comment' => 'Lần 1',
            'status' => 'approved',
        ]);

        // Gửi review lần 2
        $response = $this->actingAs($this->customer)->post(route('reviews.store'), [
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 4,
            'comment' => 'Lần 2 cố tình gửi lại',
        ]);

        $response->assertSessionHasErrors('order_item_id');
        $this->assertEquals(1, Review::where('order_item_id', $orderItem->id)->count());
    }

    public function test_bad_words_filter_blocks_inappropriate_comment(): void
    {
        $order = Order::create([
            'order_code' => 'ORD-BAD-01',
            'user_id' => $this->customer->id,
            'receiver_name' => $this->customer->name,
            'receiver_phone' => $this->customer->phone,
            'shipping_address' => '123 Đường Test, TP.HCM',
            'subtotal' => 23000000,
            'total_amount' => 23000000,
            'status' => 'completed',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'quantity' => 1,
            'unit_price' => 23000000,
            'total_price' => 23000000,
        ]);

        $response = $this->actingAs($this->customer)->post(route('reviews.store'), [
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 1,
            'comment' => 'Bọn lừa đảo gian lận bán hàng dỏm!',
        ]);

        $response->assertSessionHasErrors('comment');
        $this->assertDatabaseMissing('reviews', ['order_item_id' => $orderItem->id]);
    }

    public function test_product_rating_statistics_calculated_correctly(): void
    {
        // Tạo 3 đánh giá approved với sao khác nhau: 5, 5, 4 => TB = (5+5+4)/3 = 4.666 => 4.7
        Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'order_item_id' => 101,
            'rating' => 5,
            'status' => 'approved',
        ]);

        Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'order_item_id' => 102,
            'rating' => 5,
            'status' => 'approved',
        ]);

        Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'order_item_id' => 103,
            'rating' => 4,
            'status' => 'approved',
        ]);

        // Review pending không được tính vào rating hiển thị
        Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'order_item_id' => 104,
            'rating' => 1,
            'status' => 'pending',
        ]);

        $stats = $this->product->getRatingDistribution();

        $this->assertEquals(3, $stats['total']);
        $this->assertEquals(4.7, $stats['average']);
        $this->assertEquals(2, $stats['counts'][5]);
        $this->assertEquals(1, $stats['counts'][4]);
        $this->assertEquals(0, $stats['counts'][3]);
        $this->assertEquals(67, $stats['percentages'][5]); // 2/3 = 66.6% => 67%
        $this->assertEquals(33, $stats['percentages'][4]); // 1/3 = 33.3% => 33%
    }

    public function test_review_rating_must_be_between_1_and_5(): void
    {
        $order = Order::create([
            'order_code' => 'ORD-RATING-01',
            'user_id' => $this->customer->id,
            'receiver_name' => $this->customer->name,
            'receiver_phone' => $this->customer->phone,
            'shipping_address' => '123 Đường Test',
            'subtotal' => 23000000,
            'total_amount' => 23000000,
            'status' => 'completed',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'quantity' => 1,
            'unit_price' => 23000000,
            'total_price' => 23000000,
        ]);

        // Rating = 0
        $responseZero = $this->actingAs($this->customer)->post(route('reviews.store'), [
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 0,
        ]);
        $responseZero->assertSessionHasErrors('rating');

        // Rating = 6
        $responseSix = $this->actingAs($this->customer)->post(route('reviews.store'), [
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 6,
        ]);
        $responseSix->assertSessionHasErrors('rating');
    }

    public function test_review_comment_cannot_exceed_1000_characters(): void
    {
        $order = Order::create([
            'order_code' => 'ORD-CHAR-01',
            'user_id' => $this->customer->id,
            'receiver_name' => $this->customer->name,
            'receiver_phone' => $this->customer->phone,
            'shipping_address' => '123 Đường Test',
            'subtotal' => 23000000,
            'total_amount' => 23000000,
            'status' => 'completed',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'quantity' => 1,
            'unit_price' => 23000000,
            'total_price' => 23000000,
        ]);

        $response = $this->actingAs($this->customer)->post(route('reviews.store'), [
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'comment' => str_repeat('A', 1001),
        ]);

        $response->assertSessionHasErrors('comment');
    }

    public function test_review_images_cannot_exceed_5_files(): void
    {
        Storage::fake('public');

        $order = Order::create([
            'order_code' => 'ORD-IMG-LIMIT-01',
            'user_id' => $this->customer->id,
            'receiver_name' => $this->customer->name,
            'receiver_phone' => $this->customer->phone,
            'shipping_address' => '123 Đường Test',
            'subtotal' => 23000000,
            'total_amount' => 23000000,
            'status' => 'completed',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'quantity' => 1,
            'unit_price' => 23000000,
            'total_price' => 23000000,
        ]);

        $sixImages = [
            $this->fakePngImage('1.png'),
            $this->fakePngImage('2.png'),
            $this->fakePngImage('3.png'),
            $this->fakePngImage('4.png'),
            $this->fakePngImage('5.png'),
            $this->fakePngImage('6.png'),
        ];

        $response = $this->actingAs($this->customer)->post(route('reviews.store'), [
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'images' => $sixImages,
        ]);

        $response->assertSessionHasErrors('images');
    }

    public function test_review_rejects_non_image_files(): void
    {
        Storage::fake('public');

        $order = Order::create([
            'order_code' => 'ORD-MIME-01',
            'user_id' => $this->customer->id,
            'receiver_name' => $this->customer->name,
            'receiver_phone' => $this->customer->phone,
            'shipping_address' => '123 Đường Test',
            'subtotal' => 23000000,
            'total_amount' => 23000000,
            'status' => 'completed',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'quantity' => 1,
            'unit_price' => 23000000,
            'total_price' => 23000000,
        ]);

        $fakePdf = UploadedFile::fake()->create('contract.pdf', 100, 'application/pdf');

        $response = $this->actingAs($this->customer)->post(route('reviews.store'), [
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'images' => [$fakePdf],
        ]);

        $response->assertSessionHasErrors('images.0');
    }

    public function test_unreviewed_product_distribution_does_not_throw_division_by_zero(): void
    {
        $distribution = $this->product->getRatingDistribution();

        $this->assertEquals(0, $distribution['total']);
        $this->assertEquals(0.0, $distribution['average']);
        $this->assertEquals(0, $distribution['percentages'][5]);
        $this->assertEquals(0, $distribution['counts'][5]);
    }

    public function test_completed_order_detail_page_offers_both_inline_modal_and_product_page_review_options(): void
    {
        $order = Order::create([
            'order_code' => 'ORD-BOTH-REVIEW-01',
            'user_id' => $this->customer->id,
            'receiver_name' => $this->customer->name,
            'receiver_phone' => $this->customer->phone,
            'shipping_address' => '123 Đường Test, TP.HCM',
            'subtotal' => 23000000,
            'total_amount' => 23000000,
            'status' => 'completed',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'quantity' => 1,
            'unit_price' => 23000000,
            'total_price' => 23000000,
        ]);

        $response = $this->actingAs($this->customer)->get(route('orders.show', $order->order_code));

        $response->assertOk()
            ->assertSee('data-open-order-review', false)
            ->assertSee('Đánh giá ngay')
            ->assertSee('id="orderReviewModal"', false)
            ->assertSee(route('products.show', $this->product->slug).'#review-form-card', false)
            ->assertSee('Viết tại trang sản phẩm');

        // Đánh giá gửi từ trang đơn hàng (Modal) lưu thành công
        $this->actingAs($this->customer)
            ->from(route('orders.show', $order->order_code))
            ->post(route('reviews.store'), [
                'product_id' => $this->product->id,
                'order_item_id' => $orderItem->id,
                'rating' => 5,
                'comment' => 'Đánh giá nhanh trực tiếp từ trang chi tiết đơn hàng!',
            ])
            ->assertRedirect(route('orders.show', $order->order_code))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', [
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 5,
        ]);
    }

    private function fakePngImage(string $filename): UploadedFile
    {
        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($filename, $pngBinary);
    }
}
