<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturnRequest;
use App\Models\OrderReturnRequestItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReviewAntiSpamTest extends TestCase
{
    use RefreshDatabase;

    public function test_cooldown_blocks_rapid_consecutive_reviews_and_allows_after_cooldown_elapsed(): void
    {
        $now = Carbon::create(2026, 12, 24, 16, 40, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now);

        try {
            $user = User::factory()->create();
            [$productA, $itemA] = $this->createDeliveredOrderItem($user, 'MacBook Air M4');
            [$productB, $itemB] = $this->createDeliveredOrderItem($user, 'iPad Pro M4');

            // 1. First review succeeds and starts 30s cooldown.
            $this->actingAs($user)
                ->postJson(route('reviews.store'), [
                    'product_id' => $productA->id,
                    'order_item_id' => $itemA->id,
                    'rating' => 5,
                    'comment' => 'Máy mỏng nhẹ, bàn phím gõ rất thích và pin trâu.',
                ])
                ->assertOk()
                ->assertJsonPath('success', true);

            // 2. Second review 5 seconds later must be blocked with remaining cooldown message.
            Carbon::setTestNow($now->copy()->addSeconds(5));

            $this->actingAs($user)
                ->postJson(route('reviews.store'), [
                    'product_id' => $productB->id,
                    'order_item_id' => $itemB->id,
                    'rating' => 5,
                    'comment' => 'Màn hình OLED đẹp xuất sắc, giao hàng đúng hẹn.',
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors('comment');

            $this->assertDatabaseCount('reviews', 1);

            // 3. After 31 seconds total, second review succeeds cleanly.
            Carbon::setTestNow($now->copy()->addSeconds(31));

            $this->actingAs($user)
                ->postJson(route('reviews.store'), [
                    'product_id' => $productB->id,
                    'order_item_id' => $itemB->id,
                    'rating' => 5,
                    'comment' => 'Màn hình OLED đẹp xuất sắc, giao hàng đúng hẹn.',
                ])
                ->assertOk()
                ->assertJsonPath('success', true);

            $this->assertDatabaseCount('reviews', 2);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_duplicate_copy_pasted_comment_within_24_hours_is_routed_to_pending_moderation(): void
    {
        $now = Carbon::create(2026, 12, 24, 16, 40, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now);

        try {
            $user = User::factory()->create();
            [$productA, $itemA] = $this->createDeliveredOrderItem($user, 'Tai nghe Sony WH-1000XM6');
            [$productB, $itemB] = $this->createDeliveredOrderItem($user, 'Loa Marshall Acton III');

            $sharedComment = 'Sản phẩm đóng gói rất kỹ, giao hàng siêu nhanh và nhân viên tư vấn cực kỳ nhiệt tình!';

            // First clean review -> auto-approved.
            $this->actingAs($user)
                ->postJson(route('reviews.store'), [
                    'product_id' => $productA->id,
                    'order_item_id' => $itemA->id,
                    'rating' => 5,
                    'comment' => $sharedComment,
                ])
                ->assertOk()
                ->assertJsonPath('data.status', 'approved');

            // After cooldown, copy-pasting the same comment on another item -> routed to pending.
            Carbon::setTestNow($now->copy()->addMinutes(2));

            $this->actingAs($user)
                ->postJson(route('reviews.store'), [
                    'product_id' => $productB->id,
                    'order_item_id' => $itemB->id,
                    'rating' => 5,
                    'comment' => $sharedComment,
                ])
                ->assertOk()
                ->assertJsonPath('data.status', 'pending');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_repeated_words_all_caps_and_obfuscated_bad_words_are_caught(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        [$p1, $i1] = $this->createDeliveredOrderItem($user1, 'Chuột Logitech MX Master 3S');
        [$p2, $i2] = $this->createDeliveredOrderItem($user2, 'Bàn phím Keychron Q1');
        [$p3, $i3] = $this->createDeliveredOrderItem($user3, 'Màn hình Dell UltraSharp');

        // Repeated word spam -> forced to pending.
        $this->actingAs($user1)
            ->postJson(route('reviews.store'), [
                'product_id' => $p1->id,
                'order_item_id' => $i1->id,
                'rating' => 5,
                'comment' => 'ngon ngon ngon ngon ngon',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        // Excessive ALL-CAPS screaming -> forced to pending.
        $this->actingAs($user2)
            ->postJson(route('reviews.store'), [
                'product_id' => $p2->id,
                'order_item_id' => $i2->id,
                'rating' => 5,
                'comment' => 'MUA NGAY GIA RE NHAT THI TRUONG HOM NAY',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        // Obfuscated bad word ("l.ừ.a đ.ả.o" / "s c a m") -> rejected 422.
        $this->actingAs($user3)
            ->postJson(route('reviews.store'), [
                'product_id' => $p3->id,
                'order_item_id' => $i3->id,
                'rating' => 1,
                'comment' => 'Cửa hàng này l.ừ.a đ.ả.o khách hàng.',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('comment');

        $this->assertDatabaseMissing('reviews', ['order_item_id' => $i3->id]);
    }

    public function test_repeated_bad_word_violations_lock_user_temporarily_for_15_minutes(): void
    {
        $now = Carbon::create(2026, 12, 24, 16, 40, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now);

        try {
            $user = User::factory()->create();
            [$product, $item] = $this->createDeliveredOrderItem($user, 'iPhone 16 Pro');

            // 3 bad-word violations trigger the 15-minute abuse lock.
            for ($attempt = 1; $attempt <= 3; $attempt++) {
                $this->actingAs($user)
                    ->withServerVariables(['REMOTE_ADDR' => "10.20.0.{$attempt}"])
                    ->postJson(route('reviews.store'), [
                        'product_id' => $product->id,
                        'order_item_id' => $item->id,
                        'rating' => 1,
                        'comment' => 'Shop s c a m quá tệ.',
                    ])
                    ->assertStatus(422)
                    ->assertJsonValidationErrors('comment');
            }

            // 4th attempt (even with a clean comment) is blocked while locked.
            Carbon::setTestNow($now->copy()->addMinutes(2));

            $response = $this->actingAs($user)
                ->withServerVariables(['REMOTE_ADDR' => '10.20.0.4'])
                ->postJson(route('reviews.store'), [
                    'product_id' => $product->id,
                    'order_item_id' => $item->id,
                    'rating' => 5,
                    'comment' => 'Bình luận sạch sẽ bình thường sau khi bị khóa.',
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors('comment');

            $this->assertStringContainsString('tạm thời bị hạn chế gửi đánh giá', (string) $response->json('errors.comment.0'));

            // After 16 minutes, lock expires and clean review succeeds.
            Carbon::setTestNow($now->copy()->addMinutes(16));

            $this->actingAs($user)
                ->withServerVariables(['REMOTE_ADDR' => '10.20.0.5'])
                ->postJson(route('reviews.store'), [
                    'product_id' => $product->id,
                    'order_item_id' => $item->id,
                    'rating' => 5,
                    'comment' => 'Máy dùng mượt, pin ổn định sau một tuần trải nghiệm.',
                ])
                ->assertOk()
                ->assertJsonPath('success', true);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_refunded_order_item_cannot_be_reviewed(): void
    {
        $user = User::factory()->create();
        [$product, $item] = $this->createDeliveredOrderItem($user, 'Samsung Galaxy S25 Ultra');

        $returnRequest = OrderReturnRequest::query()->create([
            'order_id' => $item->order_id,
            'user_id' => $user->id,
            'status' => OrderReturnRequest::STATUS_REFUNDED,
            'request_type' => 'defective',
            'reason' => 'Khách yêu cầu hoàn tiền',
        ]);

        OrderReturnRequestItem::query()->create([
            'order_return_request_id' => $returnRequest->id,
            'order_item_id' => $item->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->postJson(route('reviews.store'), [
                'product_id' => $product->id,
                'order_item_id' => $item->id,
                'rating' => 1,
                'comment' => 'Không hài lòng nên đã trả lại.',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('order_item_id');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_rate_limiter_blocks_fourth_review_submission_within_one_minute(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 3; $i++) {
            $this->actingAs($user)
                ->withServerVariables(['REMOTE_ADDR' => '10.30.0.1'])
                ->postJson(route('reviews.store'), [])
                ->assertStatus(422);
        }

        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '10.30.0.1'])
            ->postJson(route('reviews.store'), [])
            ->assertStatus(429)
            ->assertJsonPath('success', false);
    }

    /**
     * @return array{0: Product, 1: OrderItem}
     */
    private function createDeliveredOrderItem(User $user, string $productName): array
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => $productName,
            'is_active' => true,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 20000000,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $order = Order::query()->create([
            'order_code' => 'ORD-REV-'.uniqid(),
            'user_id' => $user->id,
            'receiver_name' => $user->name,
            'receiver_phone' => '0901234567',
            'shipping_address' => '02 Nguyễn Đình Chiểu, Nha Trang',
            'shipping_method' => 'standard',
            'subtotal' => 20000000,
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 20000000,
            'status' => 'completed',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
        ]);

        $orderItem = OrderItem::query()->create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_info' => 'Đen / 16GB / 512GB',
            'quantity' => 1,
            'unit_price' => 20000000,
            'total_price' => 20000000,
        ]);

        return [$product, $orderItem];
    }
}
