<?php

namespace Tests\Feature;

use App\Models\AiChatLog;
use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Device;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RecentlyViewed;
use App\Models\Role;
use App\Models\StockAlertSubscription;
use App\Models\StudentVerification;
use App\Models\UsedDeviceUnit;
use App\Models\User;
use App\Notifications\AdminOperationalNotification;
use App\Notifications\LikeNewStockAvailableNotification;
use App\Notifications\StudentVerificationStatusNotification;
use App\Notifications\WarrantyExpiryReminderNotification;
use App\Services\AtomicCouponService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class ScheduledTasksExpansionTest extends TestCase
{
    use RefreshDatabase;

    public function test_coupons_sync_status_deactivates_expired_and_exhausted_coupons_and_invalidates_redis(): void
    {
        config(['inventory.atomic_coupon_enabled' => true]);

        $expiredCoupon = Coupon::query()->create([
            'code' => 'CRONEXP1',
            'discount_type' => 'fixed_amount',
            'discount_value' => 100000,
            'min_order_amount' => 500000,
            'usage_limit' => 10,
            'usage_limit_per_user' => 1,
            'used_count' => 1,
            'expires_at' => now()->subHour(),
            'is_active' => true,
        ]);

        $exhaustedCoupon = Coupon::query()->create([
            'code' => 'CRONMAX1',
            'discount_type' => 'fixed_amount',
            'discount_value' => 100000,
            'min_order_amount' => 500000,
            'usage_limit' => 2,
            'usage_limit_per_user' => 1,
            'used_count' => 2,
            'expires_at' => now()->addDays(10),
            'is_active' => true,
        ]);

        $healthyCoupon = Coupon::query()->create([
            'code' => 'CRONOK1',
            'discount_type' => 'fixed_amount',
            'discount_value' => 100000,
            'min_order_amount' => 500000,
            'usage_limit' => 10,
            'usage_limit_per_user' => 1,
            'used_count' => 1,
            'expires_at' => now()->addDays(10),
            'is_active' => true,
        ]);

        $service = app(AtomicCouponService::class);
        $redisConnection = Mockery::mock();
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->invalidateLuaScript(), 1, $service->quotaKey($expiredCoupon->id))
            ->andReturn(1);
        $redisConnection->shouldReceive('eval')
            ->once()
            ->with($service->invalidateLuaScript(), 1, $service->quotaKey($exhaustedCoupon->id))
            ->andReturn(1);

        Redis::shouldReceive('connection')
            ->twice()
            ->with('default')
            ->andReturn($redisConnection);

        $this->artisan('coupons:sync-status')->assertSuccessful();

        $this->assertFalse((bool) $expiredCoupon->fresh()->is_active);
        $this->assertFalse((bool) $exhaustedCoupon->fresh()->is_active);
        $this->assertTrue((bool) $healthyCoupon->fresh()->is_active);
    }

    public function test_marketing_sync_videos_pulls_youtube_atom_feed_and_is_idempotent(): void
    {
        config(['services.youtube_shorts.default_channel_id' => 'UC1234567890abcdefghijkl']);

        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns="http://www.w3.org/2005/Atom">
  <title>D&amp;D Tech Channel</title>
  <entry>
    <yt:videoId>dQw4w9WgXcQ</yt:videoId>
    <title>Đánh giá nhanh MacBook Air M4 2026</title>
    <link rel="alternate" href="https://www.youtube.com/shorts/dQw4w9WgXcQ"/>
    <published>2026-12-20T10:00:00+00:00</published>
  </entry>
</feed>
XML;

        Http::fake([
            'www.youtube.com/feeds/videos.xml*' => Http::response($xml, 200, ['Content-Type' => 'application/xml']),
        ]);

        $this->artisan('marketing:sync-videos', ['--limit' => 5])->assertSuccessful();
        $this->assertDatabaseHas('marketing_videos', [
            'youtube_id' => 'dQw4w9WgXcQ',
            'title' => 'Đánh giá nhanh MacBook Air M4 2026',
        ]);

        // Re-running should not duplicate the video.
        $this->artisan('marketing:sync-videos', ['--limit' => 5])->assertSuccessful();
        $this->assertDatabaseCount('marketing_videos', 1);
    }

    public function test_likenew_notify_stock_alerts_notifies_matching_subscribers_once(): void
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'iPhone 16 Pro Max',
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 30000000,
        ]);
        $branch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();

        $userMatched = User::factory()->create();
        $userTooHighBattery = User::factory()->create();

        $subMatched = StockAlertSubscription::query()->create([
            'product_id' => $product->id,
            'user_id' => $userMatched->id,
            'email' => $userMatched->email,
            'preferred_grade' => '99%',
            'min_battery_health' => 90,
        ]);

        $subUnmatched = StockAlertSubscription::query()->create([
            'product_id' => $product->id,
            'user_id' => $userTooHighBattery->id,
            'email' => $userTooHighBattery->email,
            'preferred_grade' => '99%',
            'min_battery_health' => 98,
        ]);

        UsedDeviceUnit::query()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'branch_id' => $branch->id,
            'imei' => '358912098799001',
            'cosmetic_grade' => '99%',
            'battery_health_percent' => 94,
            'charge_cycles' => 65,
            'origin_market' => 'VN/A',
            'cost_price' => 22000000,
            'selling_price' => 25500000,
            'warranty_months' => 6,
            'status' => UsedDeviceUnit::STATUS_AVAILABLE,
            'is_published' => true,
        ]);

        $this->artisan('likenew:notify-stock-alerts')->assertSuccessful();

        $this->assertNotNull($subMatched->fresh()->notified_at);
        $this->assertNull($subUnmatched->fresh()->notified_at);
        $this->assertSame(1, $userMatched->notifications()->where('type', LikeNewStockAvailableNotification::class)->count());
        $this->assertSame(0, $userTooHighBattery->notifications()->count());

        // Second run must stay idempotent and not notify again.
        $this->artisan('likenew:notify-stock-alerts')->assertSuccessful();
        $this->assertSame(1, $userMatched->notifications()->where('type', LikeNewStockAvailableNotification::class)->count());
    }

    public function test_students_maintain_verifications_clears_expired_otps_prunes_stale_pending_and_reminds_expiring_students(): void
    {
        $studentExpiring = User::factory()->create();
        $studentAbandoned = User::factory()->create();

        $expiringRecord = StudentVerification::query()->create([
            'user_id' => $studentExpiring->id,
            'verification_method' => StudentVerification::METHOD_EDU_EMAIL,
            'student_type' => StudentVerification::TYPE_REGULAR,
            'status' => StudentVerification::STATUS_APPROVED,
            'school_name' => 'Đại học Nha Trang',
            'edu_email' => 'sv@ntu.edu.vn',
            'otp_code_hash' => Hash::make('123456'),
            'otp_expires_at' => now()->subDays(2),
            'verified_at' => now()->subMonths(11),
            'expires_at' => now()->addDays(5),
        ]);

        $abandonedRecord = StudentVerification::query()->create([
            'user_id' => $studentAbandoned->id,
            'verification_method' => StudentVerification::METHOD_EDU_EMAIL,
            'student_type' => StudentVerification::TYPE_REGULAR,
            'status' => StudentVerification::STATUS_PENDING,
            'school_name' => 'Đại học Nha Trang',
            'edu_email' => 'abandoned@ntu.edu.vn',
            'otp_code_hash' => Hash::make('654321'),
            'otp_expires_at' => now()->subDays(10),
        ]);
        DB::table('student_verifications')
            ->where('id', $abandonedRecord->id)
            ->update(['created_at' => now()->subDays(10)]);

        $this->artisan('students:maintain-verifications')->assertSuccessful();

        $this->assertNull($expiringRecord->fresh()->otp_code_hash);
        $this->assertDatabaseMissing('student_verifications', ['id' => $abandonedRecord->id]);
        $this->assertSame(
            1,
            $studentExpiring->notifications()->where('type', StudentVerificationStatusNotification::class)->count()
        );

        // Second run does not duplicate the reminder.
        $this->artisan('students:maintain-verifications')->assertSuccessful();
        $this->assertSame(
            1,
            $studentExpiring->notifications()->where('type', StudentVerificationStatusNotification::class)->count()
        );
    }

    public function test_warranty_send_expiry_reminders_notifies_customer_and_sends_daily_inventory_digest(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $warehouseRole = Role::query()->where('name', 'warehouse_staff')->firstOrFail();

        $warehouseStaff = User::query()->create([
            'name' => 'Nhân viên Kho Digest',
            'email' => 'kho_digest_test@smarttech.vn',
            'phone' => '0908111222',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'role_id' => $warehouseRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $customer = User::factory()->create();
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'MacBook Air M4',
            'is_active' => true,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $branch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        BranchInventory::query()->create([
            'branch_id' => $branch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 0,
            'low_stock_threshold' => 5,
        ]);

        Device::query()->create([
            'product_variant_id' => $variant->id,
            'user_id' => $customer->id,
            'customer_phone' => '0901234567',
            'serial_number' => 'SN-CRON-001',
            'warranty_code' => 'BH-CRON-001',
            'status' => 'active',
            'warranty_started_at' => now()->subMonths(12)->addDays(7)->toDateString(),
            'warranty_months_snapshot' => 12,
            'warranty_expires_at' => now()->addDays(7)->toDateString(),
        ]);

        $this->artisan('warranty:send-expiry-reminders')->assertSuccessful();

        $this->assertSame(
            1,
            $customer->notifications()->where('type', WarrantyExpiryReminderNotification::class)->count()
        );
        $this->assertSame(
            1,
            $warehouseStaff->notifications()->where('type', AdminOperationalNotification::class)->count()
        );

        // Idempotent on second run same day.
        $this->artisan('warranty:send-expiry-reminders')->assertSuccessful();
        $this->assertSame(
            1,
            $customer->notifications()->where('type', WarrantyExpiryReminderNotification::class)->count()
        );
        $this->assertSame(
            1,
            $warehouseStaff->notifications()->where('type', AdminOperationalNotification::class)->count()
        );
    }

    public function test_system_prune_stale_data_respects_dry_run_and_prunes_only_old_records(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);

        $oldChat = AiChatLog::query()->create([
            'session_id' => 'old-sess',
            'user_id' => $user->id,
            'product_id' => $product->id,
            'user_message' => 'Old question',
            'ai_response' => 'Old answer',
        ]);
        DB::table('ai_chat_logs')->where('id', $oldChat->id)->update(['created_at' => now()->subDays(100)]);

        $recentChat = AiChatLog::query()->create([
            'session_id' => 'new-sess',
            'user_id' => $user->id,
            'product_id' => $product->id,
            'user_message' => 'New question',
            'ai_response' => 'New answer',
        ]);

        $oldView = RecentlyViewed::query()->create([
            'session_id' => 'old-view',
            'product_id' => $product->id,
            'viewed_at' => now()->subDays(70),
        ]);
        $recentView = RecentlyViewed::query()->create([
            'session_id' => 'new-view',
            'product_id' => $product->id,
            'viewed_at' => now()->subDays(5),
        ]);

        $oldGuestCart = Cart::query()->create(['user_id' => null, 'session_id' => 'guest-old']);
        DB::table('carts')->where('id', $oldGuestCart->id)->update(['updated_at' => now()->subDays(45)]);

        $userCart = Cart::query()->create(['user_id' => $user->id, 'session_id' => null]);
        DB::table('carts')->where('id', $userCart->id)->update(['updated_at' => now()->subDays(45)]);

        $oldNotifId = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $oldNotifId,
            'type' => 'App\\Notifications\\TestOld',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode(['title' => 'Old']),
            'read_at' => now()->subDays(100),
            'created_at' => now()->subDays(100),
            'updated_at' => now()->subDays(100),
        ]);

        // Dry run keeps everything intact.
        $this->artisan('system:prune-stale-data', ['--dry-run' => true])->assertSuccessful();
        $this->assertDatabaseHas('ai_chat_logs', ['id' => $oldChat->id]);
        $this->assertDatabaseHas('recently_viewed', ['id' => $oldView->id]);
        $this->assertDatabaseHas('carts', ['id' => $oldGuestCart->id]);
        $this->assertDatabaseHas('notifications', ['id' => $oldNotifId]);

        // Real run deletes stale rows and preserves recent/user rows.
        $this->artisan('system:prune-stale-data')->assertSuccessful();
        $this->assertDatabaseMissing('ai_chat_logs', ['id' => $oldChat->id]);
        $this->assertDatabaseHas('ai_chat_logs', ['id' => $recentChat->id]);
        $this->assertDatabaseMissing('recently_viewed', ['id' => $oldView->id]);
        $this->assertDatabaseHas('recently_viewed', ['id' => $recentView->id]);
        $this->assertDatabaseMissing('carts', ['id' => $oldGuestCart->id]);
        $this->assertDatabaseHas('carts', ['id' => $userCart->id]);
        $this->assertDatabaseMissing('notifications', ['id' => $oldNotifId]);
    }
}
