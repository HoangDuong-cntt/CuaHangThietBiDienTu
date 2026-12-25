<?php

namespace Tests\Feature\Review;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewHalfStarAndModerationTest extends TestCase
{
    use RefreshDatabase;

    private function createEligibleOrderItem(User $user, ?Product $product = null): array
    {
        if (! $product) {
            $category = Category::create([
                'name' => 'Laptop',
                'slug' => 'laptop-'.uniqid(),
                'is_visible' => true,
            ]);

            $brand = Brand::create([
                'name' => 'Apple',
                'slug' => 'apple-'.uniqid(),
                'is_visible' => true,
            ]);

            $product = Product::create([
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'name' => 'MacBook Pro Test',
                'slug' => 'macbook-pro-'.uniqid(),
                'sku_master' => 'MBP-'.uniqid(),
                'base_price' => 30000000,
                'sale_price' => 28000000,
                'is_active' => true,
            ]);
        }

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.uniqid(),
            'color_name' => 'Space Black',
            'price' => 30000000,
            'sale_price' => 28000000,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_code' => 'ORD-'.uniqid(),
            'user_id' => $user->id,
            'receiver_name' => $user->name,
            'receiver_phone' => '0901234567',
            'shipping_address' => '123 Le Loi, Q1, TP.HCM',
            'shipping_method' => 'standard',
            'subtotal' => 28000000,
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 28000000,
            'status' => 'completed',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_info' => 'Space Black',
            'quantity' => 1,
            'unit_price' => 28000000,
            'total_price' => 28000000,
        ]);

        return [$product, $orderItem];
    }

    public function test_customer_can_submit_half_star_rating_and_clean_review_is_auto_approved(): void
    {
        $user = User::factory()->create();
        [$product, $orderItem] = $this->createEligibleOrderItem($user);

        $this->actingAs($user);

        $response = $this->post(route('reviews.store'), [
            'product_id' => $product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 3.5,
            'comment' => 'Máy chạy ổn định, pin khá tốt so với tầm giá.',
        ]);

        $response->assertSessionHasNoErrors();

        $review = Review::where('order_item_id', $orderItem->id)->firstOrFail();
        $this->assertSame(3.5, $review->rating);
        $this->assertSame('approved', $review->status);
        $this->assertSame(3.5, $product->fresh()->average_rating);

        $dist = $product->fresh()->getRatingDistribution();
        $this->assertSame(1, $dist['total']);
        $this->assertSame(1, $dist['counts'][3]);
    }

    public function test_invalid_decimal_rating_step_is_rejected(): void
    {
        $user = User::factory()->create();
        [$product, $orderItem] = $this->createEligibleOrderItem($user);

        $this->actingAs($user);

        $this->post(route('reviews.store'), [
            'product_id' => $product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 3.7,
            'comment' => 'Nội dung bình thường.',
        ])->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_low_rating_image_or_spam_link_review_is_queued_as_pending(): void
    {
        Storage::fake('public');

        $user1 = User::factory()->create();
        [$product, $itemLow] = $this->createEligibleOrderItem($user1);

        $this->actingAs($user1)->post(route('reviews.store'), [
            'product_id' => $product->id,
            'order_item_id' => $itemLow->id,
            'rating' => 2.5,
            'comment' => 'Máy hơi nóng khi chơi game lâu.',
        ])->assertSessionHasNoErrors();

        $this->assertSame('pending', Review::where('order_item_id', $itemLow->id)->value('status'));

        $user2 = User::factory()->create();
        [, $itemLink] = $this->createEligibleOrderItem($user2, $product);

        $this->actingAs($user2)->post(route('reviews.store'), [
            'product_id' => $product->id,
            'order_item_id' => $itemLink->id,
            'rating' => 5,
            'comment' => 'Mua giá rẻ tại https://spam-shop.vn nhé mọi người',
        ])->assertSessionHasNoErrors();

        $this->assertSame('pending', Review::where('order_item_id', $itemLink->id)->value('status'));

        $user3 = User::factory()->create();
        [, $itemImage] = $this->createEligibleOrderItem($user3, $product);

        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $this->actingAs($user3)->post(route('reviews.store'), [
            'product_id' => $product->id,
            'order_item_id' => $itemImage->id,
            'rating' => 4.5,
            'comment' => 'Hàng đẹp, đóng gói cẩn thận.',
            'images' => [UploadedFile::fake()->createWithContent('review.png', $pngBinary)],
        ])->assertSessionHasNoErrors();

        $this->assertSame('pending', Review::where('order_item_id', $itemImage->id)->value('status'));
    }

    public function test_bad_words_in_review_are_rejected(): void
    {
        $user = User::factory()->create();
        [$product, $orderItem] = $this->createEligibleOrderItem($user);

        $this->actingAs($user)->post(route('reviews.store'), [
            'product_id' => $product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 1.5,
            'comment' => 'Shop lừa đảo khách hàng!',
        ])->assertSessionHasErrors('comment');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_admin_can_bulk_approve_pending_reviews(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $customer1 = User::factory()->create();
        $customer2 = User::factory()->create();
        [$product, $item1] = $this->createEligibleOrderItem($customer1);
        [, $item2] = $this->createEligibleOrderItem($customer2, $product);

        $review1 = Review::create([
            'user_id' => $customer1->id,
            'product_id' => $product->id,
            'order_item_id' => $item1->id,
            'rating' => 2.5,
            'comment' => 'Cần kiểm tra',
            'status' => 'pending',
        ]);

        $review2 = Review::create([
            'user_id' => $customer2->id,
            'product_id' => $product->id,
            'order_item_id' => $item2->id,
            'rating' => 4.5,
            'comment' => 'Có ảnh chờ duyệt',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.reviews.bulk-approve'), [
                'ids' => [$review1->id, $review2->id],
            ])
            ->assertRedirect();

        $this->assertSame(0, Review::pending()->count());
        $this->assertSame(2, Review::approved()->count());
    }
}
