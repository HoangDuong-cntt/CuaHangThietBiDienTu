<?php

namespace Tests\Feature;

use App\Mail\BackInStockNotificationMail;
use App\Models\BackInStockSubscription;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\StockAlertSubscription;
use App\Models\User;
use App\Notifications\BackInStockAvailableNotification;
use App\Support\RbacMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BackInStockNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createProductWithVariant(array $productOverrides = [], array $variantOverrides = []): array
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();

        $product = Product::factory()->create(array_merge([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'is_active' => true,
        ], $productOverrides));

        $variant = ProductVariant::factory()->create(array_merge([
            'product_id' => $product->id,
            'color_name' => 'Titan Tự Nhiên',
            'ram' => '8GB',
            'storage' => '256GB',
            'price' => 29990000,
            'sale_price' => 27990000,
            'stock_quantity' => 0,
            'is_active' => true,
        ], $variantOverrides));

        return [$product, $variant];
    }

    public function test_guest_can_subscribe_for_out_of_stock_variant_via_ajax_and_form(): void
    {
        [$product, $variant] = $this->createProductWithVariant([], ['stock_quantity' => 0]);

        // 1. AJAX JSON subscribe
        $ajaxResponse = $this->postJson(route('back-in-stock.subscribe'), [
            'product_variant_id' => $variant->id,
            'email' => '  Guest.Buyer@Example.COM ',
            'customer_name' => 'Nguyễn Văn Khách',
            'phone' => '0901234567',
        ]);

        $ajaxResponse
            ->assertCreated()
            ->assertJson([
                'success' => true,
                'already_subscribed' => false,
                'data' => [
                    'product_id' => $product->id,
                    'product_variant_id' => $variant->id,
                    'email' => 'guest.buyer@example.com',
                    'status' => BackInStockSubscription::STATUS_PENDING,
                ],
            ]);

        $subscription = BackInStockSubscription::query()->firstOrFail();
        $this->assertNull($subscription->user_id);
        $this->assertSame('guest.buyer@example.com', $subscription->email);
        $this->assertSame('Nguyễn Văn Khách', $subscription->customer_name);
        $this->assertSame('0901234567', $subscription->phone);
        $this->assertSame(64, strlen($subscription->unsubscribe_token));

        // 2. Standard HTML form submit with a second email
        $formResponse = $this->from(route('products.show', $product->slug))
            ->post(route('back-in-stock.subscribe'), [
                'product_variant_id' => $variant->id,
                'email' => 'form.guest@example.com',
            ]);

        $formResponse
            ->assertRedirect(route('products.show', $product->slug))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('back_in_stock_subscriptions', [
            'product_variant_id' => $variant->id,
            'email' => 'form.guest@example.com',
            'status' => BackInStockSubscription::STATUS_PENDING,
        ]);
    }

    public function test_authenticated_user_subscription_attaches_user_and_delivers_email_and_database_notification_on_restock(): void
    {
        Mail::fake();

        [$product, $variant] = $this->createProductWithVariant([], ['stock_quantity' => 0]);
        $user = User::factory()->create([
            'name' => 'Trần Minh Quân',
            'email' => 'quan.customer@example.com',
            'phone' => '0988777666',
        ]);

        // Subscribe without repeating email/name -> defaults from authenticated user
        $this->actingAs($user)
            ->postJson(route('back-in-stock.subscribe'), [
                'product_variant_id' => $variant->id,
            ])
            ->assertCreated()
            ->assertJson([
                'success' => true,
                'already_subscribed' => false,
                'data' => [
                    'email' => 'quan.customer@example.com',
                    'status' => BackInStockSubscription::STATUS_PENDING,
                ],
            ]);

        $subscription = BackInStockSubscription::query()->firstOrFail();
        $this->assertSame($user->id, $subscription->user_id);
        $this->assertSame('Trần Minh Quân', $subscription->customer_name);

        // Restock variant from 0 -> 5 (even below LOW_STOCK_THRESHOLD=10) triggers Observer immediately
        $variant->update(['stock_quantity' => 5]);

        $subscription->refresh();
        $this->assertSame(BackInStockSubscription::STATUS_NOTIFIED, $subscription->status);
        $this->assertNotNull($subscription->notified_at);

        Mail::assertQueued(BackInStockNotificationMail::class, 1);
        Mail::assertQueued(BackInStockNotificationMail::class, function (BackInStockNotificationMail $mail) use ($subscription): bool {
            return $mail->hasTo('quan.customer@example.com')
                && $mail->subscription->is($subscription);
        });

        // Database notification stored for user & exposed via /notifications/live
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'notifiable_type' => User::class,
            'type' => BackInStockAvailableNotification::class,
        ]);

        $this->actingAs($user)
            ->getJson(route('notifications.live'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('items.0.category', 'back_in_stock');
    }

    public function test_subscription_is_rejected_when_variant_is_in_stock_or_product_is_inactive(): void
    {
        [, $inStockVariant] = $this->createProductWithVariant([], ['stock_quantity' => 3]);

        $this->postJson(route('back-in-stock.subscribe'), [
            'product_variant_id' => $inStockVariant->id,
            'email' => 'buyer@example.com',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['product_variant_id']);

        [, $inactiveProductVariant] = $this->createProductWithVariant(['is_active' => false], ['stock_quantity' => 0]);

        $this->postJson(route('back-in-stock.subscribe'), [
            'product_variant_id' => $inactiveProductVariant->id,
            'email' => 'buyer@example.com',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['product_variant_id']);

        $this->assertDatabaseCount('back_in_stock_subscriptions', 0);
    }

    public function test_duplicate_pending_subscription_is_prevented_but_resubscribe_is_allowed_after_notified_or_cancelled(): void
    {
        [, $variant] = $this->createProductWithVariant([], ['stock_quantity' => 0]);

        // First subscribe
        $this->postJson(route('back-in-stock.subscribe'), [
            'product_variant_id' => $variant->id,
            'email' => 'repeat@example.com',
        ])
            ->assertCreated()
            ->assertJson(['already_subscribed' => false]);

        // Duplicate while pending -> no second row created
        $this->postJson(route('back-in-stock.subscribe'), [
            'product_variant_id' => $variant->id,
            'email' => 'REPEAT@example.com',
            'phone' => '0911222333',
        ])
            ->assertOk()
            ->assertJson(['already_subscribed' => true]);

        $this->assertDatabaseCount('back_in_stock_subscriptions', 1);
        $first = BackInStockSubscription::query()->firstOrFail();
        $this->assertSame('0911222333', $first->phone);

        // Mark first as notified -> user can subscribe again when out of stock
        $first->update([
            'status' => BackInStockSubscription::STATUS_NOTIFIED,
            'notified_at' => now(),
        ]);

        $this->postJson(route('back-in-stock.subscribe'), [
            'product_variant_id' => $variant->id,
            'email' => 'repeat@example.com',
        ])
            ->assertCreated()
            ->assertJson(['already_subscribed' => false]);

        $this->assertDatabaseCount('back_in_stock_subscriptions', 2);

        // Mark second as cancelled -> user can subscribe again
        $second = BackInStockSubscription::query()->latest('id')->firstOrFail();
        $second->update([
            'status' => BackInStockSubscription::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        $this->postJson(route('back-in-stock.subscribe'), [
            'product_variant_id' => $variant->id,
            'email' => 'repeat@example.com',
        ])
            ->assertCreated()
            ->assertJson(['already_subscribed' => false]);

        $this->assertDatabaseCount('back_in_stock_subscriptions', 3);
    }

    public function test_scheduled_command_notifies_restocked_variants_and_is_idempotent(): void
    {
        Mail::fake();
        Notification::fake();

        [, $variant] = $this->createProductWithVariant([], ['stock_quantity' => 0]);
        $user = User::factory()->create(['email' => 'member@example.com']);

        $this->actingAs($user)
            ->postJson(route('back-in-stock.subscribe'), [
                'product_variant_id' => $variant->id,
                'email' => 'member@example.com',
            ])
            ->assertCreated();

        $this->postJson(route('back-in-stock.subscribe'), [
            'product_variant_id' => $variant->id,
            'email' => 'guest@example.com',
        ])
            ->assertCreated();

        // Simulate raw SQL stock increase bypassing Eloquent Observer
        DB::table('product_variants')
            ->where('id', $variant->id)
            ->update(['stock_quantity' => 12]);

        Mail::assertNothingQueued();

        // First command run sends exactly 2 emails and 1 database notification
        $this->artisan('inventory:notify-back-in-stock')
            ->assertSuccessful();

        Mail::assertQueued(BackInStockNotificationMail::class, 2);
        Notification::assertSentTo($user, BackInStockAvailableNotification::class);
        $this->assertSame(
            2,
            BackInStockSubscription::query()->where('status', BackInStockSubscription::STATUS_NOTIFIED)->count(),
        );

        // Second command run must be idempotent (still 2 total, no duplicates)
        $this->artisan('inventory:notify-back-in-stock')
            ->assertSuccessful();

        Mail::assertQueued(BackInStockNotificationMail::class, 2);
    }

    public function test_unsubscribe_by_token_and_customer_account_management_with_ownership_protection(): void
    {
        [$product, $variant] = $this->createProductWithVariant([], ['stock_quantity' => 0]);
        $owner = User::factory()->create(['email' => 'owner@example.com']);
        $otherUser = User::factory()->create(['email' => 'other@example.com']);

        // Guest unsubscribe by token
        $this->postJson(route('back-in-stock.subscribe'), [
            'product_variant_id' => $variant->id,
            'email' => 'token.guest@example.com',
        ])->assertCreated();

        $guestSub = BackInStockSubscription::query()->where('email', 'token.guest@example.com')->firstOrFail();

        $this->get(route('back-in-stock.unsubscribe', $guestSub->unsubscribe_token))
            ->assertOk()
            ->assertSee('Đã hủy nhận thông báo có hàng');

        $guestSub->refresh();
        $this->assertSame(BackInStockSubscription::STATUS_CANCELLED, $guestSub->status);
        $this->assertNotNull($guestSub->cancelled_at);

        // Customer account listing & cancellation
        $this->actingAs($owner)
            ->postJson(route('back-in-stock.subscribe'), [
                'product_variant_id' => $variant->id,
            ])
            ->assertCreated();

        $ownerSub = BackInStockSubscription::query()->where('user_id', $owner->id)->firstOrFail();

        $this->actingAs($owner)
            ->get(route('my-stock-alerts.index'))
            ->assertOk()
            ->assertSee($product->name);

        // Other user cannot cancel owner's subscription
        $this->actingAs($otherUser)
            ->delete(route('my-stock-alerts.destroy', $ownerSub))
            ->assertForbidden();

        $this->assertSame(BackInStockSubscription::STATUS_PENDING, $ownerSub->fresh()->status);

        // Owner cancels successfully
        $this->actingAs($owner)
            ->delete(route('my-stock-alerts.destroy', $ownerSub))
            ->assertRedirect()
            ->assertSessionHas('success');

        $ownerSub->refresh();
        $this->assertSame(BackInStockSubscription::STATUS_CANCELLED, $ownerSub->status);
        $this->assertNotNull($ownerSub->cancelled_at);
    }

    public function test_admin_rbac_and_management_actions_for_back_in_stock_subscriptions(): void
    {
        Mail::fake();
        RbacMatrix::sync();

        [$product, $variant] = $this->createProductWithVariant([], ['stock_quantity' => 0]);

        $warehouseRole = Role::query()->where('name', 'warehouse_staff')->firstOrFail();
        $salesRole = Role::query()->where('name', 'sales_staff')->firstOrFail();

        $warehouseUser = User::factory()->create([
            'role' => 'staff',
            'role_id' => $warehouseRole->id,
            'is_active' => true,
        ]);
        $salesUser = User::factory()->create([
            'role' => 'staff',
            'role_id' => $salesRole->id,
            'is_active' => true,
        ]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $sub1 = BackInStockSubscription::query()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'email' => 'wait1@example.com',
            'status' => BackInStockSubscription::STATUS_PENDING,
            'unsubscribe_token' => str_repeat('a', 64),
        ]);
        $sub2 = BackInStockSubscription::query()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'email' => 'wait2@example.com',
            'status' => BackInStockSubscription::STATUS_PENDING,
            'unsubscribe_token' => str_repeat('b', 64),
        ]);

        // Unauthorized users are blocked
        $this->actingAs($customer)
            ->get(route('admin.inventory.back-in-stock.index'))
            ->assertRedirect(route('home'));

        $this->actingAs($salesUser)
            ->get(route('admin.inventory.back-in-stock.index'))
            ->assertForbidden();

        $this->actingAs($salesUser)
            ->patch(route('admin.inventory.back-in-stock.cancel', $sub1))
            ->assertForbidden();

        // Warehouse staff with view_inventory can view, cancel, and manually trigger notify
        $this->actingAs($warehouseUser)
            ->get(route('admin.inventory.back-in-stock.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('wait1@example.com');

        // Cannot notify while stock is still 0
        $this->actingAs($warehouseUser)
            ->post(route('admin.inventory.back-in-stock.notify', $variant))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Cancel sub1
        $this->actingAs($warehouseUser)
            ->patch(route('admin.inventory.back-in-stock.cancel', $sub1))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(BackInStockSubscription::STATUS_CANCELLED, $sub1->fresh()->status);

        // Increase stock via raw DB update, then admin clicks "Gửi thông báo ngay"
        DB::table('product_variants')->where('id', $variant->id)->update(['stock_quantity' => 4]);

        $this->actingAs($warehouseUser)
            ->post(route('admin.inventory.back-in-stock.notify', $variant))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(BackInStockSubscription::STATUS_NOTIFIED, $sub2->fresh()->status);
        Mail::assertQueued(BackInStockNotificationMail::class, 1);
    }

    public function test_product_detail_page_displays_back_in_stock_button_for_out_of_stock_variant_and_preserves_like_new_alerts(): void
    {
        [$product, $outVariant] = $this->createProductWithVariant([], [
            'color_name' => 'Đen',
            'stock_quantity' => 0,
        ]);
        $inStockVariant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'color_name' => 'Trắng',
            'stock_quantity' => 8,
            'is_active' => true,
        ]);

        // Visiting with ?variant=<outVariant.id> shows out-of-stock state & subscribe button
        $this->get(route('products.show', ['slug' => $product->slug, 'variant' => $outVariant->id]))
            ->assertOk()
            ->assertSee('Đăng ký nhận thông báo khi có hàng')
            ->assertSee('Tạm hết hàng');

        // Visiting with ?variant=<inStockVariant.id> shows in-stock count
        $this->get(route('products.show', ['slug' => $product->slug, 'variant' => $inStockVariant->id]))
            ->assertOk()
            ->assertSee('Còn hàng (8 máy sẵn tại kho)');

        // Like New StockAlertSubscription table remains completely independent
        StockAlertSubscription::query()->create([
            'product_id' => $product->id,
            'email' => 'likenew@example.com',
            'preferred_grade' => '99%',
        ]);
        $this->assertDatabaseCount('stock_alert_subscriptions', 1);
        $this->assertDatabaseCount('back_in_stock_subscriptions', 0);
    }
}
