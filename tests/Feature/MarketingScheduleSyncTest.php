<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\MarketingCampaign;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\BannerService;
use App\Services\HomepageMarketingService;
use Database\Seeders\CouponSeeder;
use Database\Seeders\HomepageMarketingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class MarketingScheduleSyncTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $adminRole = Role::where('name', 'admin')->firstOrFail();

        $this->adminUser = User::create([
            'name' => 'Admin Schedule',
            'email' => 'admin_schedule@smarttech.vn',
            'phone' => '0905556677',
            'password' => Hash::make('Strong#Pass2026!'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_marketing_campaign_model_evaluates_all_schedule_modes_and_statuses_accurately(): void
    {
        $now = Carbon::parse('2026-12-20 12:00:00', 'Asia/Ho_Chi_Minh');

        $upcoming = new MarketingCampaign([
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'starts_at' => $now->copy()->addHour(),
            'expires_at' => $now->copy()->addDays(2),
        ]);
        $this->assertFalse($upcoming->shouldBeActiveAt($now));
        $this->assertSame(MarketingCampaign::STATUS_UPCOMING, $upcoming->scheduleStatus($now));

        $running = new MarketingCampaign([
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'starts_at' => $now->copy()->subHour(),
            'expires_at' => $now->copy()->addHour(),
        ]);
        $this->assertTrue($running->shouldBeActiveAt($now));
        $this->assertSame(MarketingCampaign::STATUS_RUNNING, $running->scheduleStatus($now));

        $ended = new MarketingCampaign([
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'starts_at' => $now->copy()->subDays(3),
            'expires_at' => $now->copy()->subMinute(),
        ]);
        $this->assertFalse($ended->shouldBeActiveAt($now));
        $this->assertSame(MarketingCampaign::STATUS_ENDED, $ended->scheduleStatus($now));

        $forcedOn = new MarketingCampaign([
            'schedule_mode' => MarketingCampaign::MODE_FORCE_ON,
            'starts_at' => $now->copy()->addDays(5),
            'expires_at' => $now->copy()->addDays(6),
        ]);
        $this->assertTrue($forcedOn->shouldBeActiveAt($now));
        $this->assertSame(MarketingCampaign::STATUS_FORCED_ON, $forcedOn->scheduleStatus($now));

        $forcedOff = new MarketingCampaign([
            'schedule_mode' => MarketingCampaign::MODE_FORCE_OFF,
            'starts_at' => $now->copy()->subHour(),
            'expires_at' => $now->copy()->addHour(),
        ]);
        $this->assertFalse($forcedOff->shouldBeActiveAt($now));
        $this->assertSame(MarketingCampaign::STATUS_FORCED_OFF, $forcedOff->scheduleStatus($now));
    }

    public function test_cron_command_syncs_campaigns_clears_cache_only_when_changed_and_logs(): void
    {
        $shouldActivate = MarketingCampaign::create([
            'name' => 'HOT SALE ĐẾN GIỜ BẬT',
            'slug' => 'hot-sale-den-gio-bat',
            'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
            'theme_color' => 'rose',
            'starts_at' => now()->subMinutes(5),
            'expires_at' => now()->addHours(5),
            'is_active' => false,
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
        ]);

        $shouldDeactivate = MarketingCampaign::create([
            'name' => 'HOT SALE HẾT HẠN',
            'slug' => 'hot-sale-het-han',
            'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
            'theme_color' => 'rose',
            'starts_at' => now()->subDays(2),
            'expires_at' => now()->subMinutes(2),
            'is_active' => true,
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
        ]);

        $forcedOn = MarketingCampaign::create([
            'name' => 'BACK TO SCHOOL FORCE ON',
            'slug' => 'back-to-school-force-on',
            'campaign_type' => MarketingCampaign::TYPE_BACK_TO_SCHOOL,
            'theme_color' => 'blue',
            'starts_at' => now()->addDays(5),
            'expires_at' => now()->addDays(10),
            'is_active' => false,
            'schedule_mode' => MarketingCampaign::MODE_FORCE_ON,
        ]);

        // Đặt sentinel cache để kiểm tra Cron có clear cache khi có thay đổi hay không
        Cache::put(HomepageMarketingService::CAMPAIGNS_CACHE_KEY, ['sentinel'], 300);
        Cache::put(HomepageMarketingService::BACK_TO_SCHOOL_CACHE_KEY, ['sentinel'], 300);
        Cache::put(BannerService::CACHE_KEY, ['sentinel'], 300);

        Log::shouldReceive('info')
            ->once()
            ->withArgs(static function (string $message, array $context): bool {
                return str_contains($message, 'marketing:sync-schedules')
                    && ($context['changed_count'] ?? 0) === 3;
            });

        $this->artisan('marketing:sync-schedules')->assertExitCode(0);

        $this->assertTrue($shouldActivate->fresh()->is_active);
        $this->assertFalse($shouldDeactivate->fresh()->is_active);
        $this->assertTrue($forcedOn->fresh()->is_active);

        $this->assertNull(Cache::get(HomepageMarketingService::CAMPAIGNS_CACHE_KEY));
        $this->assertNull(Cache::get(HomepageMarketingService::BACK_TO_SCHOOL_CACHE_KEY));
        $this->assertNull(Cache::get(BannerService::CACHE_KEY));

        // Lần chạy thứ 2 không có thay đổi nào -> KHÔNG xóa cache vô ích
        Cache::put(HomepageMarketingService::CAMPAIGNS_CACHE_KEY, ['keep-me'], 300);
        Cache::put(BannerService::CACHE_KEY, ['keep-me'], 300);

        $this->artisan('marketing:sync-schedules')->assertExitCode(0);

        $this->assertSame(['keep-me'], Cache::get(HomepageMarketingService::CAMPAIGNS_CACHE_KEY));
        $this->assertSame(['keep-me'], Cache::get(BannerService::CACHE_KEY));
    }

    public function test_seeder_creates_both_hot_sale_and_back_to_school_and_storefront_respects_schedule_modes(): void
    {
        $this->seed(HomepageMarketingSeeder::class);
        $this->seed(CouponSeeder::class);

        $this->assertDatabaseHas('marketing_campaigns', [
            'slug' => 'weekend-hot-sale',
            'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'is_annual_recurring' => false,
        ]);

        $this->assertDatabaseHas('marketing_campaigns', [
            'slug' => 'back-to-school',
            'campaign_type' => MarketingCampaign::TYPE_BACK_TO_SCHOOL,
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'is_annual_recurring' => true,
            'link_url' => '/student-deals',
        ]);

        $category = Category::create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'MacBook Pro M4 Hot Sale Test',
            'slug' => 'macbook-pro-m4-hot-sale-test',
            'sku_master' => 'MBP-M4-HS-01',
            'base_price' => 40000000,
            'sale_price' => 35990000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $hotSale = MarketingCampaign::where('slug', 'weekend-hot-sale')->firstOrFail();
        $hotSale->campaignProducts()->create(['product_id' => $product->id, 'sort_order' => 1]);

        $backToSchool = MarketingCampaign::where('slug', 'back-to-school')->firstOrFail();
        $backToSchool->update([
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(15),
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'is_active' => true,
        ]);

        Banner::factory()->topBar()->create([
            'title' => 'Topbar Back To School Tân Sinh Viên Test',
            'link_url' => '/student-deals',
            'is_active' => true,
        ]);

        Banner::factory()->heroSide()->create([
            'title' => 'Ưu Đãi Học Sinh Sinh Viên Quanh Năm',
            'link_url' => '/student-deals',
            'is_active' => true,
        ]);

        // 1. Khi Back to School đang chạy: trang chủ hiện Hot Sale + shortcut HSSV + cả 2 banner; /student-deals hiện sự kiện Back to School & countdown
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('HOT SALE CUỐI TUẦN')
            ->assertSee('MacBook Pro M4 Hot Sale Test')
            ->assertSee('href="/student-deals"', false)
            ->assertSee('Topbar Back To School Tân Sinh Viên Test')
            ->assertSee('Ưu Đãi Học Sinh Sinh Viên Quanh Năm');

        $this->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('bts-event', false)
            ->assertSee('bts-vouchers', false)
            ->assertSee('Sự kiện Back to School kết thúc sau:')
            ->assertSee('data-edu-countdown-end="'.$backToSchool->expires_at->toIso8601String().'"', false)
            ->assertSee('Kho Voucher HSSV Quanh Năm');

        // 2. Admin chuyển Back to School sang force_off -> trang /student-deals VẪN MỞ phần HSSV quanh năm, chỉ ẩn khối & banner thời vụ Back to School; shortcut HSSV vẫn hiện trên trang chủ
        $this->actingAs($this->adminUser)
            ->patch(route('admin.marketing.campaigns.schedule-mode', $backToSchool), [
                'schedule_mode' => MarketingCampaign::MODE_FORCE_OFF,
            ])
            ->assertRedirect(route('admin.marketing.campaigns.index'));

        $this->assertFalse($backToSchool->fresh()->is_active);
        $this->assertSame(MarketingCampaign::MODE_FORCE_OFF, $backToSchool->fresh()->schedule_mode);

        $this->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('Đặc Quyền Học Sinh – Sinh Viên D&amp;D Edu', false)
            ->assertSee('edu-verify', false)
            ->assertSee('Kho Voucher HSSV Quanh Năm')
            ->assertSee('block-laptop', false)
            ->assertDontSee('id="bts-event"', false)
            ->assertDontSee('id="bts-vouchers"', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="/student-deals"', false)
            ->assertSee('Ưu Đãi Học Sinh Sinh Viên Quanh Năm')
            ->assertDontSee('Topbar Back To School Tân Sinh Viên Test');

        // 3. Đặt Back to School sắp diễn ra (upcoming trong <= 60 ngày) -> hiển thị khối thông báo gọn + vẫn mở phần HSSV quanh năm
        $futureStart = now()->addDays(10)->startOfHour();
        $backToSchool->refresh();
        $backToSchool->update([
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'starts_at' => $futureStart,
            'expires_at' => $futureStart->copy()->addDays(60),
            'is_active' => false,
        ]);

        $this->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('id="bts-upcoming-notice"', false)
            ->assertSee('Mùa Back to School dành cho Tân sinh viên sẽ mở từ 01/08 đến 31/10')
            ->assertSee('data-edu-countdown-end="'.$futureStart->toIso8601String().'"', false)
            ->assertSee('Kho Voucher HSSV Quanh Năm')
            ->assertDontSee('id="bts-vouchers"', false);

        // 4. Ép tắt Hot Sale -> biến mất khỏi trang chủ; Ép bật lại dù lịch đã hết hạn -> xuất hiện lại ngay
        $hotSale->update([
            'starts_at' => now()->subDays(5),
            'expires_at' => now()->subDay(),
            'schedule_mode' => MarketingCampaign::MODE_FORCE_OFF,
            'is_active' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('hot-sale-campaign-'.$hotSale->id, false);

        $this->actingAs($this->adminUser)
            ->patch(route('admin.marketing.campaigns.schedule-mode', $hotSale), [
                'schedule_mode' => MarketingCampaign::MODE_FORCE_ON,
            ])
            ->assertRedirect(route('admin.marketing.campaigns.index'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('hot-sale-campaign-'.$hotSale->id, false)
            ->assertSee('MacBook Pro M4 Hot Sale Test');
    }

    public function test_admin_can_trigger_manual_schedule_sync_and_view_schedule_ui(): void
    {
        $this->seed(HomepageMarketingSeeder::class);

        $this->actingAs($this->adminUser)
            ->get(route('admin.marketing.campaigns.index'))
            ->assertOk()
            ->assertSee('HOT SALE CUỐI TUẦN')
            ->assertSee('Back To School — Độc Quyền Tân Sinh Viên')
            ->assertSee('Lặp lại hàng năm')
            ->assertSee('Đồng bộ lịch ngay')
            ->assertSee('Tự động')
            ->assertSee('Ép bật')
            ->assertSee('Ép tắt');

        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.campaigns.sync-schedules'))
            ->assertRedirect(route('admin.marketing.campaigns.index'))
            ->assertSessionHas('success');
    }

    public function test_console_schedule_registers_all_cron_jobs_every_minute_without_overlapping(): void
    {
        $events = collect(app(Schedule::class)->events());

        $marketingSync = $events->first(
            static fn (ScheduledEvent $event): bool => str_contains((string) $event->command, 'marketing:sync-schedules')
        );
        $expireOrders = $events->first(
            static fn (ScheduledEvent $event): bool => str_contains((string) $event->command, 'orders:expire-unpaid')
        );
        $loyaltyActivation = $events->first(
            static fn (ScheduledEvent $event): bool => str_contains((string) $event->command, 'loyalty:activate-points')
        );
        $techNewsSync = $events->first(
            static fn (ScheduledEvent $event): bool => str_contains((string) $event->command, 'tech-news:sync')
        );

        $this->assertNotNull($marketingSync, 'marketing:sync-schedules phải được đăng ký trong routes/console.php');
        $this->assertSame('* * * * *', $marketingSync->expression);
        $this->assertTrue($marketingSync->withoutOverlapping);
        $this->assertSame(5, $marketingSync->expiresAt);
        $this->assertTrue($marketingSync->runInBackground);

        $this->assertNotNull($expireOrders, 'orders:expire-unpaid phải được đăng ký trong routes/console.php');
        $this->assertSame('* * * * *', $expireOrders->expression);
        $this->assertTrue($expireOrders->withoutOverlapping);
        $this->assertSame(5, $expireOrders->expiresAt);
        $this->assertTrue($expireOrders->runInBackground);

        $this->assertNotNull($loyaltyActivation, 'loyalty:activate-points phải được đăng ký trong routes/console.php');
        $this->assertSame('* * * * *', $loyaltyActivation->expression);
        $this->assertTrue($loyaltyActivation->withoutOverlapping);
        $this->assertSame(5, $loyaltyActivation->expiresAt);
        $this->assertTrue($loyaltyActivation->runInBackground);

        $this->assertNotNull($techNewsSync, 'tech-news:sync phải được đăng ký trong routes/console.php');
        $this->assertSame('*/10 * * * *', $techNewsSync->expression);
        $this->assertTrue($techNewsSync->withoutOverlapping);
        $this->assertSame(10, $techNewsSync->expiresAt);
        $this->assertTrue($techNewsSync->runInBackground);
    }

    public function test_cron_time_travel_lifecycle_auto_activates_and_deactivates_hot_sale_and_back_to_school(): void
    {
        $this->seed(HomepageMarketingSeeder::class);

        $category = Category::create([
            'name' => 'Điện thoại',
            'slug' => 'dien-thoai',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'iPhone 17 Pro Cron Test',
            'slug' => 'iphone-17-pro-cron-test',
            'sku_master' => 'IP17-CRON-01',
            'base_price' => 35000000,
            'sale_price' => 31990000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $startsAt = Carbon::parse('2026-12-25 09:00:00', 'Asia/Ho_Chi_Minh');
        $expiresAt = Carbon::parse('2026-12-25 21:00:00', 'Asia/Ho_Chi_Minh');

        $hotSale = MarketingCampaign::where('slug', 'weekend-hot-sale')->firstOrFail();
        $hotSale->update([
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'is_active' => true,
        ]);
        $hotSale->campaignProducts()->create(['product_id' => $product->id, 'sort_order' => 1]);

        $backToSchool = MarketingCampaign::where('slug', 'back-to-school')->firstOrFail();
        $backToSchool->update([
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'is_annual_recurring' => false,
            'is_active' => true,
        ]);

        // Mốc 1: Trước giờ mở (08:59) -> Cron tự chuyển cả 2 sang tắt (upcoming); /student-deals vẫn mở phần HSSV quanh năm + thông báo sắp diễn ra
        $this->travelTo(Carbon::parse('2026-12-25 08:59:00', 'Asia/Ho_Chi_Minh'));
        $this->artisan('marketing:sync-schedules')->assertExitCode(0);

        $this->assertFalse($hotSale->fresh()->is_active);
        $this->assertFalse($backToSchool->fresh()->is_active);
        $this->assertSame(MarketingCampaign::STATUS_UPCOMING, $hotSale->fresh()->scheduleStatus());
        $this->assertSame(MarketingCampaign::STATUS_UPCOMING, $backToSchool->fresh()->scheduleStatus());

        $this->get(route('home'))->assertOk()->assertDontSee('hot-sale-campaign-'.$hotSale->id, false);
        $this->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('id="bts-upcoming-notice"', false)
            ->assertSee('edu-verify', false)
            ->assertDontSee('id="bts-event"', false);

        // Mốc 2: Đúng giờ mở (09:00) -> Cron tự chuyển cả 2 sang bật (running) & xóa cache
        $this->travelTo(Carbon::parse('2026-12-25 09:00:00', 'Asia/Ho_Chi_Minh'));
        $this->artisan('marketing:sync-schedules')->assertExitCode(0);

        $this->assertTrue($hotSale->fresh()->is_active);
        $this->assertTrue($backToSchool->fresh()->is_active);
        $this->assertSame(MarketingCampaign::STATUS_RUNNING, $hotSale->fresh()->scheduleStatus());
        $this->assertSame(MarketingCampaign::STATUS_RUNNING, $backToSchool->fresh()->scheduleStatus());

        $this->get(route('home'))->assertOk()->assertSee('hot-sale-campaign-'.$hotSale->id, false);
        $this->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('id="bts-event"', false)
            ->assertSee('Sự kiện Back to School kết thúc sau:');

        // Mốc 3: Sau giờ kết thúc (21:01) -> Cron tự chuyển cả 2 sang tắt (ended) & xóa cache; /student-deals ẩn Back to School, giữ HSSV quanh năm
        $this->travelTo(Carbon::parse('2026-12-25 21:01:00', 'Asia/Ho_Chi_Minh'));
        $this->artisan('marketing:sync-schedules')->assertExitCode(0);

        $this->assertFalse($hotSale->fresh()->is_active);
        $this->assertFalse($backToSchool->fresh()->is_active);
        $this->assertSame(MarketingCampaign::STATUS_ENDED, $hotSale->fresh()->scheduleStatus());
        $this->assertSame(MarketingCampaign::STATUS_ENDED, $backToSchool->fresh()->scheduleStatus());

        $this->get(route('home'))->assertOk()->assertDontSee('hot-sale-campaign-'.$hotSale->id, false);
        $this->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('Đặc Quyền Học Sinh – Sinh Viên D&amp;D Edu', false)
            ->assertDontSee('id="bts-event"', false)
            ->assertDontSee('id="bts-upcoming-notice"', false);

        $this->travelBack();
    }

    public function test_cron_annual_recurring_rolls_over_back_to_school_to_next_year_and_auto_activates_in_august(): void
    {
        $tz = 'Asia/Ho_Chi_Minh';

        // 1. Giả lập đang ở giữa mùa Back to School 2026 (15/09/2026)
        $this->travelTo(Carbon::parse('2026-09-15 10:00:00', $tz));
        $this->seed(HomepageMarketingSeeder::class);

        $bts = MarketingCampaign::where('slug', 'back-to-school')->firstOrFail();
        $this->assertTrue($bts->is_annual_recurring);
        $this->assertTrue($bts->is_active);
        $this->assertSame('2026-08-01 00:00:00', $bts->starts_at->timezone($tz)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-31 23:59:59', $bts->expires_at->timezone($tz)->format('Y-m-d H:i:s'));

        // 2. Sang ngày 01/11/2026 00:01 -> Cron tắt chiến dịch VÀ tự động dời sang chu kỳ 01/08/2027 - 31/10/2027
        $this->travelTo(Carbon::parse('2026-11-01 00:01:00', $tz));
        $this->artisan('marketing:sync-schedules')->assertExitCode(0);

        $bts->refresh();
        $this->assertFalse($bts->is_active);
        $this->assertSame('2027-08-01 00:00:00', $bts->starts_at->timezone($tz)->format('Y-m-d H:i:s'));
        $this->assertSame('2027-10-31 23:59:59', $bts->expires_at->timezone($tz)->format('Y-m-d H:i:s'));
        $this->assertSame(MarketingCampaign::STATUS_UPCOMING, $bts->scheduleStatus());

        // 3. Tới ngày 15/08/2027 -> Cron tự động kích hoạt lại cho mùa tựu trường 2027
        $this->travelTo(Carbon::parse('2027-08-15 09:00:00', $tz));
        $this->artisan('marketing:sync-schedules')->assertExitCode(0);

        $bts->refresh();
        $this->assertTrue($bts->is_active);
        $this->assertSame(MarketingCampaign::STATUS_RUNNING, $bts->scheduleStatus());

        $this->travelBack();
    }

    public function test_cron_respects_force_on_and_force_off_overrides_across_time_boundaries(): void
    {
        $startsAt = Carbon::parse('2026-12-26 10:00:00', 'Asia/Ho_Chi_Minh');
        $expiresAt = Carbon::parse('2026-12-26 12:00:00', 'Asia/Ho_Chi_Minh');

        $forceOnCampaign = MarketingCampaign::create([
            'name' => 'HOT SALE FORCE ON TEST',
            'slug' => 'hot-sale-force-on-test',
            'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
            'theme_color' => 'rose',
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'schedule_mode' => MarketingCampaign::MODE_FORCE_ON,
            'is_active' => false,
        ]);

        $forceOffCampaign = MarketingCampaign::create([
            'name' => 'BACK TO SCHOOL FORCE OFF TEST',
            'slug' => 'back-to-school-force-off-test',
            'campaign_type' => MarketingCampaign::TYPE_BACK_TO_SCHOOL,
            'theme_color' => 'blue',
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'schedule_mode' => MarketingCampaign::MODE_FORCE_OFF,
            'is_active' => true,
        ]);

        // Trong khung giờ chạy (11:00): force_on vẫn bật, force_off vẫn bị ép tắt
        $this->travelTo(Carbon::parse('2026-12-26 11:00:00', 'Asia/Ho_Chi_Minh'));
        $this->artisan('marketing:sync-schedules')->assertExitCode(0);

        $this->assertTrue($forceOnCampaign->fresh()->is_active);
        $this->assertFalse($forceOffCampaign->fresh()->is_active);

        // Sau giờ hết hạn (15:00): force_on vẫn giữ bật (không bị Cron tắt)
        $this->travelTo(Carbon::parse('2026-12-26 15:00:00', 'Asia/Ho_Chi_Minh'));
        $this->artisan('marketing:sync-schedules')->assertExitCode(0);

        $this->assertTrue($forceOnCampaign->fresh()->is_active);
        $this->assertFalse($forceOffCampaign->fresh()->is_active);

        $this->travelBack();
    }

    public function test_cron_refreshes_banner_cache_on_boundary_without_mutating_banner_active_flag(): void
    {
        $now = Carbon::parse('2026-12-27 14:00:00', 'Asia/Ho_Chi_Minh');
        $this->travelTo($now);

        $boundaryBanner = Banner::factory()->create([
            'title' => 'Banner Cham Moc 14h',
            'is_active' => true,
            'starts_at' => $now->copy()->subSeconds(30),
            'expires_at' => $now->copy()->addHours(2),
        ]);

        Cache::put(BannerService::CACHE_KEY, ['stale-banner-cache'], 300);

        $this->artisan('marketing:sync-schedules')->assertExitCode(0);

        $this->assertNull(Cache::get(BannerService::CACHE_KEY));
        $this->assertTrue($boundaryBanner->fresh()->is_active);

        $this->travelBack();
    }

    public function test_admin_can_customize_and_toggle_annual_recurring_for_any_campaign(): void
    {
        $tz = 'Asia/Ho_Chi_Minh';
        $this->travelTo(Carbon::parse('2026-11-10 10:00:00', $tz));

        $this->seed(HomepageMarketingSeeder::class);

        // 1. Giao diện Admin hiển thị nút bật/tắt nhanh "Lặp năm" và khung tùy chỉnh chu kỳ lặp mỗi năm
        $this->actingAs($this->adminUser)
            ->get(route('admin.marketing.campaigns.index'))
            ->assertOk()
            ->assertSee('Lặp năm: Bật')
            ->assertSee('Lặp năm: Tắt')
            ->assertSee('Tùy chỉnh chu kỳ lặp mỗi năm');

        // 2. Bật lặp hàng năm nhưng bỏ trống starts_at/expires_at -> validation từ chối
        $this->actingAs($this->adminUser)
            ->from(route('admin.marketing.campaigns.index'))
            ->post(route('admin.marketing.campaigns.store'), [
                'name' => 'SALE THIEU NGAY',
                'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
                'theme_color' => 'rose',
                'schedule_mode' => MarketingCampaign::MODE_AUTO,
                'is_annual_recurring' => '1',
                'sort_order' => 5,
            ])
            ->assertRedirect(route('admin.marketing.campaigns.index'))
            ->assertSessionHasErrors(['starts_at', 'expires_at']);

        // 3. Admin tạo mới 1 chiến dịch Hot Sale bất kỳ (Black Friday) có lịch lặp hàng năm tùy chỉnh
        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.campaigns.store'), [
                'name' => 'BLACK FRIDAY HÀNG NĂM',
                'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
                'theme_color' => 'slate',
                'schedule_mode' => MarketingCampaign::MODE_AUTO,
                'starts_at' => '2026-11-20T00:00',
                'expires_at' => '2026-11-30T23:59',
                'is_annual_recurring' => '1',
                'sort_order' => 3,
            ])
            ->assertRedirect(route('admin.marketing.campaigns.index'))
            ->assertSessionHas('success');

        $blackFriday = MarketingCampaign::where('name', 'BLACK FRIDAY HÀNG NĂM')->firstOrFail();
        $this->assertTrue($blackFriday->is_annual_recurring);
        $this->assertFalse($blackFriday->is_active);

        // 4. Khi qua 01/12/2026, Cron tự động dời Black Friday sang 20/11/2027 - 30/11/2027 (không phụ thuộc cứng Back to School)
        $this->travelTo(Carbon::parse('2026-12-01 00:05:00', $tz));
        $this->artisan('marketing:sync-schedules')->assertExitCode(0);

        $blackFriday->refresh();
        $this->assertFalse($blackFriday->is_active);
        $this->assertSame('2027-11-20 00:00', $blackFriday->starts_at->timezone($tz)->format('Y-m-d H:i'));
        $this->assertSame('2027-11-30 23:59', $blackFriday->expires_at->timezone($tz)->format('Y-m-d H:i'));

        // 5. Admin bấm nút bật/tắt nhanh "Lặp năm" ngay trên thẻ chiến dịch
        $this->actingAs($this->adminUser)
            ->patch(route('admin.marketing.campaigns.toggle-annual', $blackFriday))
            ->assertRedirect(route('admin.marketing.campaigns.index'))
            ->assertSessionHas('success');

        $this->assertFalse($blackFriday->fresh()->is_annual_recurring);

        $this->actingAs($this->adminUser)
            ->patch(route('admin.marketing.campaigns.toggle-annual', $blackFriday))
            ->assertRedirect(route('admin.marketing.campaigns.index'))
            ->assertSessionHas('success');

        $this->assertTrue($blackFriday->fresh()->is_annual_recurring);

        // 6. Chiến dịch chưa có starts_at/expires_at -> nút bật "Lặp năm" trả thông báo lỗi rõ ràng
        $noDateCampaign = MarketingCampaign::create([
            'name' => 'FLASH SALE CHƯA CÓ LỊCH',
            'slug' => 'flash-sale-chua-co-lich',
            'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
            'theme_color' => 'amber',
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'is_active' => true,
            'is_annual_recurring' => false,
        ]);

        $this->actingAs($this->adminUser)
            ->patch(route('admin.marketing.campaigns.toggle-annual', $noDateCampaign))
            ->assertRedirect(route('admin.marketing.campaigns.index'))
            ->assertSessionHas('error');

        $this->assertFalse($noDateCampaign->fresh()->is_annual_recurring);

        $this->travelBack();
    }

    public function test_admin_and_cron_support_monthly_recurrence_with_selected_months_and_day_clamping(): void
    {
        $tz = 'Asia/Ho_Chi_Minh';
        $this->travelTo(Carbon::parse('2026-01-26 10:00:00', $tz));

        // 1. Validation chặn khi chọn lặp theo tháng nhưng bỏ trống tháng hoặc ngày
        $this->actingAs($this->adminUser)
            ->from(route('admin.marketing.campaigns.index'))
            ->post(route('admin.marketing.campaigns.store'), [
                'name' => 'SALE LUONG VE LOI',
                'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
                'theme_color' => 'amber',
                'schedule_mode' => MarketingCampaign::MODE_AUTO,
                'recurrence_type' => MarketingCampaign::RECURRENCE_MONTHLY,
                'sort_order' => 4,
            ])
            ->assertRedirect(route('admin.marketing.campaigns.index'))
            ->assertSessionHasErrors(['starts_at', 'expires_at', 'recurrence_months']);

        // 2. Admin tạo chiến dịch lặp hàng tháng CHỈ vào các tháng [1, 3, 6, 9, 12] (ngày 25 -> 28)
        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.campaigns.store'), [
                'name' => 'SALE LƯƠNG VỀ THEO QUÝ',
                'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
                'theme_color' => 'amber',
                'schedule_mode' => MarketingCampaign::MODE_AUTO,
                'recurrence_type' => MarketingCampaign::RECURRENCE_MONTHLY,
                'recurrence_months' => [1, 3, 6, 9, 12],
                'starts_at' => '2026-01-25T00:00',
                'expires_at' => '2026-01-28T23:59',
                'sort_order' => 4,
            ])
            ->assertRedirect(route('admin.marketing.campaigns.index'))
            ->assertSessionHas('success');

        $monthly = MarketingCampaign::where('name', 'SALE LƯƠNG VỀ THEO QUÝ')->firstOrFail();
        $this->assertSame(MarketingCampaign::RECURRENCE_MONTHLY, $monthly->resolvedRecurrenceType());
        $this->assertSame([1, 3, 6, 9, 12], $monthly->resolvedRecurrenceMonths());
        $this->assertFalse($monthly->is_annual_recurring);
        $this->assertTrue($monthly->is_active);

        // Giao diện Admin hiển thị đúng badge & nút lặp tháng
        $this->actingAs($this->adminUser)
            ->get(route('admin.marketing.campaigns.index'))
            ->assertOk()
            ->assertSee('Lặp theo tháng (Ngày 25 – 28 • T1, T3, T6, T9, T12)')
            ->assertSee('Lặp tháng: Bật')
            ->assertSee('Chọn các tháng tự động lặp lại');

        // 3. Qua ngày 29/01/2026 -> Cron tự bỏ qua Tháng 2 (không được chọn) và dời thẳng sang 25/03/2026 - 28/03/2026
        $this->travelTo(Carbon::parse('2026-01-29 00:05:00', $tz));
        $this->artisan('marketing:sync-schedules')->assertExitCode(0);

        $monthly->refresh();
        $this->assertFalse($monthly->is_active);
        $this->assertSame('2026-03-25 00:00', $monthly->starts_at->timezone($tz)->format('Y-m-d H:i'));
        $this->assertSame('2026-03-28 23:59', $monthly->expires_at->timezone($tz)->format('Y-m-d H:i'));

        // 4. Tới 26/03/2026 -> Cron tự kích hoạt lại chiến dịch
        $this->travelTo(Carbon::parse('2026-03-26 09:00:00', $tz));
        $this->artisan('marketing:sync-schedules')->assertExitCode(0);
        $this->assertTrue($monthly->fresh()->is_active);

        // 5. Kiểm tra kẹp ngày cuối tháng (Ngày 31/01 -> sang Tháng 2 tự thành 28/02 chứ không tràn sang Tháng 3)
        $endOfMonth = MarketingCampaign::create([
            'name' => 'SALE CUỐI THÁNG 31',
            'slug' => 'sale-cuoi-thang-31',
            'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
            'theme_color' => 'rose',
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'recurrence_type' => MarketingCampaign::RECURRENCE_MONTHLY,
            'recurrence_months' => [1, 2],
            'starts_at' => Carbon::parse('2026-01-31 00:00:00', $tz),
            'expires_at' => Carbon::parse('2026-01-31 23:59:59', $tz),
            'is_active' => true,
        ]);

        $this->travelTo(Carbon::parse('2026-02-01 00:05:00', $tz));
        $this->artisan('marketing:sync-schedules')->assertExitCode(0);

        $endOfMonth->refresh();
        $this->assertFalse($endOfMonth->is_active);
        $this->assertSame('2026-02-28 00:00', $endOfMonth->starts_at->timezone($tz)->format('Y-m-d H:i'));
        $this->assertSame('2026-02-28 23:59', $endOfMonth->expires_at->timezone($tz)->format('Y-m-d H:i'));

        // 6. Nút tắt nhanh trên thẻ tắt chế độ lặp tháng sạch sẽ
        $this->actingAs($this->adminUser)
            ->patch(route('admin.marketing.campaigns.toggle-annual', $monthly))
            ->assertRedirect(route('admin.marketing.campaigns.index'))
            ->assertSessionHas('success');

        $this->assertSame(MarketingCampaign::RECURRENCE_NONE, $monthly->fresh()->resolvedRecurrenceType());

        $this->travelBack();
    }
}
