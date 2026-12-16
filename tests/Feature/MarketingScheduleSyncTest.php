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
use Database\Seeders\HomepageMarketingSeeder;
use Database\Seeders\RolePermissionSeeder;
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

        $this->assertDatabaseHas('marketing_campaigns', [
            'slug' => 'hot-sale-cuoi-tuan',
            'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
        ]);

        $this->assertDatabaseHas('marketing_campaigns', [
            'slug' => 'back-to-school',
            'campaign_type' => MarketingCampaign::TYPE_BACK_TO_SCHOOL,
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'link_url' => '/uu-dai-hssv',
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

        $hotSale = MarketingCampaign::where('slug', 'hot-sale-cuoi-tuan')->firstOrFail();
        $hotSale->campaignProducts()->create(['product_id' => $product->id, 'sort_order' => 1]);

        $backToSchool = MarketingCampaign::where('slug', 'back-to-school')->firstOrFail();

        Banner::factory()->topBar()->create([
            'title' => 'Topbar HSSV Back To School Test',
            'link_url' => '/uu-dai-hssv',
            'is_active' => true,
        ]);

        // 1. Khi đang chạy: trang chủ hiện Hot Sale + shortcut HSSV + topbar HSSV; /uu-dai-hssv hiện countdown
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('HOT SALE CUỐI TUẦN')
            ->assertSee('MacBook Pro M4 Hot Sale Test')
            ->assertSee('href="/uu-dai-hssv"', false)
            ->assertSee('Topbar HSSV Back To School Test');

        $this->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('Ưu đãi kết thúc sau:')
            ->assertSee('data-edu-countdown-end="'.$backToSchool->expires_at->toIso8601String().'"', false)
            ->assertSee('Nhóm Hàng Ưu Đãi Back To School');

        // 2. Admin chuyển Back to School sang force_off -> trang /uu-dai-hssv báo tạm đóng, shortcut & banner HSSV ẩn trên trang chủ
        $this->actingAs($this->adminUser)
            ->patch(route('admin.marketing.campaigns.schedule-mode', $backToSchool), [
                'schedule_mode' => MarketingCampaign::MODE_FORCE_OFF,
            ])
            ->assertRedirect(route('admin.marketing.campaigns.index'));

        $this->assertFalse($backToSchool->fresh()->is_active);
        $this->assertSame(MarketingCampaign::MODE_FORCE_OFF, $backToSchool->fresh()->schedule_mode);

        $this->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('Đang tắt thủ công')
            ->assertDontSee('Nhóm Hàng Ưu Đãi Back To School');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Topbar HSSV Back To School Test');

        // 3. Đặt Back to School sắp diễn ra (upcoming) -> hiển thị countdown đếm tới giờ mở bán
        $futureStart = now()->addDays(2)->startOfHour();
        $backToSchool->refresh();
        $backToSchool->update([
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'starts_at' => $futureStart,
            'expires_at' => $futureStart->copy()->addDays(14),
            'is_active' => false,
        ]);

        $this->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('Sắp diễn ra')
            ->assertSee('Mở bán sau:')
            ->assertSee('data-edu-countdown-end="'.$futureStart->toIso8601String().'"', false);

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
            ->assertSee('Back To School 2026')
            ->assertSee('Đồng bộ lịch ngay')
            ->assertSee('Tự động')
            ->assertSee('Ép bật')
            ->assertSee('Ép tắt');

        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.campaigns.sync-schedules'))
            ->assertRedirect(route('admin.marketing.campaigns.index'))
            ->assertSessionHas('success');
    }
}
