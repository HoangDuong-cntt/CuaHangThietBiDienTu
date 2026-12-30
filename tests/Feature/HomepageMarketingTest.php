<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\HomepageSection;
use App\Models\MarketingCampaign;
use App\Models\MarketingShortcut;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\BannerSeeder;
use Database\Seeders\BrandSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CouponSeeder;
use Database\Seeders\HomepageMarketingSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomepageMarketingTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $salesStaffUser;

    protected User $warehouseStaffUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $salesRole = Role::where('name', 'sales_staff')->firstOrFail();
        $warehouseRole = Role::where('name', 'warehouse_staff')->firstOrFail();

        $this->adminUser = User::create([
            'name' => 'Admin Marketing',
            'email' => 'admin_marketing@smarttech.vn',
            'phone' => '0902220001',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->salesStaffUser = User::create([
            'name' => 'Sales Marketing',
            'email' => 'sales_marketing@smarttech.vn',
            'phone' => '0902220002',
            'password' => Hash::make('Password123!'),
            'role' => 'staff',
            'role_id' => $salesRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->warehouseStaffUser = User::create([
            'name' => 'Warehouse Restricted',
            'email' => 'warehouse_marketing@smarttech.vn',
            'phone' => '0902220003',
            'password' => Hash::make('Password123!'),
            'role' => 'staff',
            'role_id' => $warehouseRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_rbac_protects_marketing_campaign_and_homepage_routes(): void
    {
        $this->actingAs($this->warehouseStaffUser)
            ->get(route('admin.marketing.campaigns.index'))
            ->assertStatus(403);

        $this->actingAs($this->warehouseStaffUser)
            ->get(route('admin.marketing.homepage.index'))
            ->assertStatus(403);

        $this->actingAs($this->salesStaffUser)
            ->get(route('admin.marketing.campaigns.index'))
            ->assertStatus(403);

        $this->actingAs($this->adminUser)
            ->get(route('admin.marketing.campaigns.index'))
            ->assertOk();

        $this->actingAs($this->adminUser)
            ->get(route('admin.marketing.homepage.index'))
            ->assertOk();
    }

    public function test_admin_can_create_banner_with_mobile_image_coupon_and_cleanup_on_delete(): void
    {
        Storage::fake('public');

        $category = Category::create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $coupon = Coupon::create([
            'code' => 'MKTTEST100',
            'discount_type' => 'fixed_amount',
            'discount_value' => 100000,
            'min_order_amount' => 1000000,
            'is_active' => true,
        ]);

        $desktopFile = $this->fakeImageUpload('desktop.png');
        $mobileFile = $this->fakeImageUpload('mobile.png');

        $response = $this->actingAs($this->adminUser)->post(route('admin.banners.store'), [
            'placement' => Banner::PLACEMENT_CATEGORY_BANNER,
            'category_id' => $category->id,
            'coupon_id' => $coupon->id,
            'title' => 'Banner Ngành Hàng Laptop AI',
            'alt_text' => 'Banner Laptop AI SEO',
            'badge_text' => 'CHUYÊN TRANG',
            'subtitle' => 'Giảm thêm 100K với mã MKTTEST100',
            'image' => $desktopFile,
            'image_mobile' => $mobileFile,
            'link_url' => '/shop?category=laptop',
            'open_in_new_tab' => '1',
            'theme_preset' => 'ocean',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.banners.index', ['placement' => Banner::PLACEMENT_CATEGORY_BANNER]));

        $banner = Banner::where('title', 'Banner Ngành Hàng Laptop AI')->firstOrFail();
        $this->assertSame($category->id, $banner->category_id);
        $this->assertSame($coupon->id, $banner->coupon_id);
        $this->assertTrue($banner->open_in_new_tab);
        $this->assertStringStartsWith('/storage/banners/', (string) $banner->image_url);
        $this->assertStringStartsWith('/storage/banners/', (string) $banner->mobile_image_url);

        $desktopPath = substr((string) $banner->image_url, strlen('/storage/'));
        $mobilePath = substr((string) $banner->mobile_image_url, strlen('/storage/'));

        Storage::disk('public')->assertExists($desktopPath);
        Storage::disk('public')->assertExists($mobilePath);

        // Xóa banner -> dọn cả 2 file desktop & mobile
        $this->actingAs($this->adminUser)
            ->delete(route('admin.banners.destroy', $banner))
            ->assertRedirect(route('admin.banners.index', ['placement' => Banner::PLACEMENT_CATEGORY_BANNER]));

        Storage::disk('public')->assertMissing($desktopPath);
        Storage::disk('public')->assertMissing($mobilePath);
    }

    public function test_admin_can_filter_schedule_duplicate_and_bulk_action_banners(): void
    {
        Storage::fake('public');
        $storedPath = $this->fakeImageUpload('orig.png')->store('banners', 'public');

        $liveBanner = Banner::factory()->create([
            'title' => 'Live Banner Item',
            'image_url' => '/storage/'.$storedPath,
            'is_active' => true,
        ]);

        $scheduledBanner = Banner::factory()->scheduled()->create([
            'title' => 'Scheduled Future Banner',
        ]);

        $expiredBanner = Banner::factory()->expired()->create([
            'title' => 'Expired Past Banner',
        ]);

        // Filter schedule=live
        $this->actingAs($this->adminUser)
            ->get(route('admin.banners.index', ['schedule' => 'live']))
            ->assertOk()
            ->assertSee('Live Banner Item')
            ->assertDontSee('Scheduled Future Banner')
            ->assertDontSee('Expired Past Banner');

        // Filter schedule=scheduled
        $this->actingAs($this->adminUser)
            ->get(route('admin.banners.index', ['schedule' => 'scheduled']))
            ->assertOk()
            ->assertSee('Scheduled Future Banner')
            ->assertDontSee('Live Banner Item');

        // Duplicate banner
        $this->actingAs($this->adminUser)
            ->post(route('admin.banners.duplicate', $liveBanner))
            ->assertRedirect(route('admin.banners.index', ['placement' => $liveBanner->placement]));

        $duplicate = Banner::where('title', '[Bản sao] Live Banner Item')->firstOrFail();
        $this->assertFalse($duplicate->is_active);
        $this->assertNotSame($liveBanner->image_url, $duplicate->image_url);
        Storage::disk('public')->assertExists(substr((string) $duplicate->image_url, strlen('/storage/')));

        // Bulk deactivate
        $this->actingAs($this->adminUser)
            ->post(route('admin.banners.bulk-action'), [
                'action' => 'deactivate',
                'ids' => [$liveBanner->id, $scheduledBanner->id],
            ])
            ->assertRedirect();

        $this->assertFalse($liveBanner->fresh()->is_active);
        $this->assertFalse($scheduledBanner->fresh()->is_active);

        // Bulk delete
        $this->actingAs($this->adminUser)
            ->post(route('admin.banners.bulk-action'), [
                'action' => 'delete',
                'ids' => [$expiredBanner->id, $duplicate->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('banners', ['id' => $expiredBanner->id]);
        $this->assertDatabaseMissing('banners', ['id' => $duplicate->id]);
    }

    public function test_banner_click_and_impression_tracking_updates_metrics_and_redirects_safely(): void
    {
        $banner = Banner::factory()->create([
            'title' => 'Tracked Promo Banner',
            'link_url' => '/shop?category=laptop',
            'impressions_count' => 0,
            'clicks_count' => 0,
        ]);

        // Impression API
        $this->postJson(route('api.banners.impressions'), [
            'banner_ids' => [$banner->id],
        ])->assertOk()->assertJson([
            'success' => true,
            'recorded' => 1,
        ]);

        $this->assertSame(1, $banner->fresh()->impressions_count);

        // Click redirect
        $this->get(route('banners.go', $banner))
            ->assertRedirect('/shop?category=laptop');

        $this->assertSame(1, $banner->fresh()->clicks_count);
    }

    public function test_storefront_renders_all_eight_placements_and_shop_category_banner(): void
    {
        $laptopCategory = Category::create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        Banner::factory()->topBar()->create(['title' => 'Top Bar Freeship 2026']);
        Banner::factory()->create(['placement' => Banner::PLACEMENT_HERO_MAIN, 'title' => 'Hero Main Test 2026']);
        Banner::factory()->heroSide()->create(['title' => 'Hero Side Edu 2026']);
        Banner::factory()->midStrip()->create(['title' => 'Mid Strip VNPay 2026']);
        Banner::factory()->categoryBanner($laptopCategory->id)->create(['title' => 'Chuyên Trang Laptop AI 2026']);
        Banner::factory()->brandSpotlight()->create(['title' => 'Apple Flagship Store 2026']);
        Banner::factory()->popup()->create(['title' => 'Popup Cuối Tuần 2026']);
        Banner::factory()->floatingCorner()->create(['title' => 'Floating Deal 2026']);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('Top Bar Freeship 2026');
        $homeResponse->assertSee('Hero Main Test 2026');
        $homeResponse->assertSee('Hero Side Edu 2026');
        $homeResponse->assertSee('Mid Strip VNPay 2026');
        $homeResponse->assertSee('Chuyên Trang Laptop AI 2026');
        $homeResponse->assertSee('Apple Flagship Store 2026');
        $homeResponse->assertSee('Popup Cuối Tuần 2026');
        $homeResponse->assertSee('Floating Deal 2026');

        // Shop page filtered by laptop displays category_banner
        $shopResponse = $this->get(route('shop.index', ['category' => 'laptop']));
        $shopResponse->assertOk();
        $shopResponse->assertSee('Chuyên Trang Laptop AI 2026');
    }

    public function test_admin_can_manage_hot_sale_campaign_and_homepage_sections_and_shortcuts(): void
    {
        $this->seed(HomepageMarketingSeeder::class);

        $category = Category::create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'MacBook Air M4 Flash Deal',
            'slug' => 'macbook-air-m4-flash-deal',
            'sku_master' => 'MBA-M4-FLASH',
            'base_price' => 28000000,
            'sale_price' => 24500000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        // 1. Tạo chiến dịch Flash Sale
        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.campaigns.store'), [
                'name' => 'SIÊU SALE ĐÊM NAY',
                'badge_text' => 'FLASH SALE',
                'subtitle' => 'Giảm sốc giới hạn',
                'theme_color' => 'rose',
                'default_discount_type' => MarketingCampaign::DISCOUNT_PERCENT,
                'default_discount_value' => 10,
                'link_url' => '/shop',
                'expires_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.marketing.campaigns.index'));

        $campaign = MarketingCampaign::where('name', 'SIÊU SALE ĐÊM NAY')->firstOrFail();

        // 2. Gắn sản phẩm vào chiến dịch
        $this->actingAs($this->adminUser)
            ->put(route('admin.marketing.campaigns.products.sync', $campaign), [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'promo_badge' => 'GIÁ SỐC',
                        'stock_limit' => 30,
                        'sold_count' => 12,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.marketing.campaigns.index'));

        // 3. Tạo shortcut mới
        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.homepage.shortcuts.store'), [
                'title' => 'Săn Deal Sinh Viên',
                'icon_class' => 'fa-solid fa-graduation-cap',
                'badge_text' => 'NEW',
                'badge_color' => 'emerald',
                'link_url' => '/shop',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.marketing.homepage.index'));

        $this->assertDatabaseHas('marketing_shortcuts', ['title' => 'Săn Deal Sinh Viên']);

        // Trang chủ hiển thị cả chiến dịch Hot Sale & Shortcut mới
        $home = $this->get(route('home'));
        $home->assertOk();
        $home->assertSee('SIÊU SALE ĐÊM NAY');
        $home->assertSee('MacBook Air M4 Flash Deal');
        $home->assertSee('Đã bán 12/30 suất');
        $home->assertSee('Săn Deal Sinh Viên');

        // 4. Ẩn section newsletter từ Admin -> không còn render trên trang chủ
        $newsletterSection = HomepageSection::where('key', 'newsletter')->firstOrFail();
        $this->actingAs($this->adminUser)
            ->put(route('admin.marketing.homepage.sections.update', $newsletterSection), [
                'title' => $newsletterSection->title,
                'subtitle' => $newsletterSection->subtitle,
                'is_visible' => '0',
            ])
            ->assertRedirect(route('admin.marketing.homepage.index'));

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Đăng ký nhận tin');
    }

    public function test_shop_sort_sale_returns_200_and_orders_deepest_discount_first(): void
    {
        $category = Category::create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Laptop Khong Giam Gia',
            'slug' => 'laptop-khong-giam-gia',
            'sku_master' => 'NO-SALE-01',
            'base_price' => 20000000,
            'sale_price' => null,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Laptop Giam 10 Phan Tram',
            'slug' => 'laptop-giam-10',
            'sku_master' => 'SALE-10-01',
            'base_price' => 20000000,
            'sale_price' => 18000000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Laptop Giam 40 Phan Tram',
            'slug' => 'laptop-giam-40',
            'sku_master' => 'SALE-40-01',
            'base_price' => 20000000,
            'sale_price' => 12000000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $response = $this->get(route('shop.index', ['sort' => 'sale']));
        $response->assertOk();
        $response->assertSeeInOrder([
            'Laptop Giam 40 Phan Tram',
            'Laptop Giam 10 Phan Tram',
            'Laptop Khong Giam Gia',
        ]);
    }

    public function test_admin_can_update_and_remove_mobile_image_and_reset_metrics(): void
    {
        Storage::fake('public');

        $desktopPath = $this->fakeImageUpload('desktop.png')->store('banners', 'public');
        $oldMobilePath = $this->fakeImageUpload('mobile-old.png')->store('banners', 'public');

        $banner = Banner::factory()->create([
            'title' => 'Banner Mobile Update Test',
            'image_url' => '/storage/'.$desktopPath,
            'mobile_image_url' => '/storage/'.$oldMobilePath,
            'impressions_count' => 120,
            'clicks_count' => 15,
        ]);

        // 1. Thay ảnh mobile mới -> dọn file mobile cũ
        $newMobileFile = $this->fakeImageUpload('mobile-new.png');
        $this->actingAs($this->adminUser)
            ->put(route('admin.banners.update', $banner), [
                'placement' => Banner::PLACEMENT_HERO_MAIN,
                'title' => 'Banner Mobile Update Test',
                'image_mobile' => $newMobileFile,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.banners.index', ['placement' => Banner::PLACEMENT_HERO_MAIN]));

        Storage::disk('public')->assertMissing($oldMobilePath);
        $newMobilePath = substr((string) $banner->fresh()->mobile_image_url, strlen('/storage/'));
        Storage::disk('public')->assertExists($newMobilePath);

        // 2. Gỡ ảnh mobile bằng cờ remove_mobile_image -> null và xóa file
        $this->actingAs($this->adminUser)
            ->put(route('admin.banners.update', $banner), [
                'placement' => Banner::PLACEMENT_HERO_MAIN,
                'title' => 'Banner Mobile Update Test',
                'remove_mobile_image' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.banners.index', ['placement' => Banner::PLACEMENT_HERO_MAIN]));

        $this->assertNull($banner->fresh()->mobile_image_url);
        Storage::disk('public')->assertMissing($newMobilePath);

        // 3. Reset metrics về 0
        $this->actingAs($this->adminUser)
            ->post(route('admin.banners.reset-metrics', $banner))
            ->assertRedirect(route('admin.banners.index', ['placement' => Banner::PLACEMENT_HERO_MAIN]));

        $banner->refresh();
        $this->assertSame(0, $banner->impressions_count);
        $this->assertSame(0, $banner->clicks_count);
    }

    public function test_tracking_ignores_bots_dedupes_impressions_skips_inactive_clicks_and_supports_category_fallback(): void
    {
        $category = Category::create([
            'name' => 'Điện thoại',
            'slug' => 'dien-thoai',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $categoryBanner = Banner::factory()->categoryBanner($category->id)->create([
            'title' => 'Category Fallback Banner',
            'link_url' => null,
            'impressions_count' => 0,
            'clicks_count' => 0,
        ]);

        $inactiveBanner = Banner::factory()->inactive()->create([
            'title' => 'Inactive Click Banner',
            'link_url' => '/shop',
            'clicks_count' => 0,
        ]);

        $globalPopup = Banner::factory()->popup()->create([
            'title' => 'Popup Toàn Website',
            'popup_scope' => 'all',
        ]);

        // 1. Bot bị bỏ qua
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])
            ->postJson(route('api.banners.impressions'), ['banner_ids' => [$categoryBanner->id]])
            ->assertOk()
            ->assertJson(['recorded' => 0]);

        $this->assertSame(0, $categoryBanner->fresh()->impressions_count);

        // 2. Người dùng thật được ghi nhận 1 lần và dedupe trong 60s
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0'])
            ->postJson(route('api.banners.impressions'), ['banner_ids' => [$categoryBanner->id]])
            ->assertOk()
            ->assertJson(['recorded' => 1]);

        $this->withHeaders(['User-Agent' => 'Mozilla/5.0'])
            ->postJson(route('api.banners.impressions'), ['banner_ids' => [$categoryBanner->id]])
            ->assertOk()
            ->assertJson(['recorded' => 0]);

        $this->assertSame(1, $categoryBanner->fresh()->impressions_count);

        // 3. Category banner không có link_url vẫn redirect về /shop?category=dien-thoai
        $this->get(route('banners.go', $categoryBanner))
            ->assertRedirect('/shop?category=dien-thoai');
        $this->assertSame(1, $categoryBanner->fresh()->clicks_count);

        // 4. Banner đang tắt không cộng click
        $this->get(route('banners.go', $inactiveBanner))
            ->assertRedirect('/shop');
        $this->assertSame(0, $inactiveBanner->fresh()->clicks_count);

        // 5. Popup scope = 'all' hiển thị cả trên /shop
        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSee($globalPopup->title);
    }

    public function test_campaign_and_homepage_marketing_validation_rejects_invalid_inputs(): void
    {
        $this->seed(HomepageMarketingSeeder::class);

        // Campaign validation: thiếu name, expires_at < starts_at, theme_color sai, link_url XSS
        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.campaigns.store'), [
                'name' => '',
                'theme_color' => 'neon-invalid',
                'link_url' => 'javascript:alert(1)',
                'starts_at' => '2026-12-20 10:00:00',
                'expires_at' => '2026-12-19 10:00:00',
            ])
            ->assertSessionHasErrors(['name', 'theme_color', 'link_url', 'expires_at']);

        // Shortcut validation: link_url XSS + badge_color sai
        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.homepage.shortcuts.store'), [
                'title' => 'Shortcut XSS',
                'badge_color' => 'invalid-color',
                'link_url' => 'javascript:alert(2)',
            ])
            ->assertSessionHasErrors(['badge_color', 'link_url']);

        // Section validation: thiếu title
        $section = HomepageSection::firstOrFail();
        $this->actingAs($this->adminUser)
            ->put(route('admin.marketing.homepage.sections.update', $section), [
                'title' => '',
            ])
            ->assertSessionHasErrors(['title']);
    }

    public function test_scheduled_expired_and_empty_campaigns_do_not_render_and_reordering_updates_homepage_order(): void
    {
        $this->seed(HomepageMarketingSeeder::class);

        $category = Category::create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Laptop Deal Test',
            'slug' => 'laptop-deal-test',
            'sku_master' => 'LAP-DEAL-01',
            'base_price' => 25000000,
            'sale_price' => 21000000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $scheduledCampaign = MarketingCampaign::create([
            'name' => 'CHIẾN DỊCH TƯƠNG LAI',
            'slug' => 'chien-dich-tuong-lai',
            'theme_color' => 'rose',
            'starts_at' => now()->addDay(),
            'expires_at' => now()->addDays(3),
            'is_active' => true,
        ]);
        $scheduledCampaign->campaignProducts()->create(['product_id' => $product->id, 'sort_order' => 1]);

        $expiredCampaign = MarketingCampaign::create([
            'name' => 'CHIẾN DỊCH ĐÃ HẾT HẠN',
            'slug' => 'chien-dich-da-het-han',
            'theme_color' => 'blue',
            'starts_at' => now()->subDays(5),
            'expires_at' => now()->subHour(),
            'is_active' => true,
        ]);
        $expiredCampaign->campaignProducts()->create(['product_id' => $product->id, 'sort_order' => 1]);

        $emptyCampaign = MarketingCampaign::create([
            'name' => 'CHIẾN DỊCH CHƯA CÓ SP',
            'slug' => 'chien-dich-chua-co-sp',
            'theme_color' => 'amber',
            'is_active' => true,
        ]);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertDontSee('CHIẾN DỊCH TƯƠNG LAI');
        $homeResponse->assertDontSee('CHIẾN DỊCH ĐÃ HẾT HẠN');
        $homeResponse->assertDontSee('CHIẾN DỊCH CHƯA CÓ SP');

        // Reorder sections: đưa tech_corner lên trước featured_tabs
        $featured = HomepageSection::where('key', 'featured_tabs')->firstOrFail();
        $techCorner = HomepageSection::where('key', 'tech_corner')->firstOrFail();
        $otherIds = HomepageSection::whereNotIn('id', [$featured->id, $techCorner->id])
            ->orderBy('sort_order')
            ->pluck('id')
            ->all();

        $this->actingAs($this->adminUser)
            ->postJson(route('admin.marketing.homepage.sections.reorder'), [
                'order' => array_merge([$techCorner->id, $featured->id], $otherIds),
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Một chút cảm hứng công nghệ.', 'Được yêu thích. Đáng để sở hữu.']);

        // Reorder shortcuts
        $shortcuts = MarketingShortcut::orderBy('sort_order')->get();
        $reversedIds = $shortcuts->reverse()->pluck('id')->values()->all();
        $this->actingAs($this->adminUser)
            ->postJson(route('admin.marketing.homepage.shortcuts.reorder'), [
                'order' => $reversedIds,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame(1, MarketingShortcut::findOrFail($reversedIds[0])->sort_order);
    }

    public function test_seeded_retail_marketing_data_renders_cleanly_on_storefront_and_admin(): void
    {
        $this->seed([
            CategorySeeder::class,
            BrandSeeder::class,
            ProductSeeder::class,
            CouponSeeder::class,
            BannerSeeder::class,
            HomepageMarketingSeeder::class,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Siêu Hội Laptop AI 2026')
            ->assertSee('HOT SALE CUỐI TUẦN')
            ->assertSee('Apple Authorized Store')
            ->assertSee('Săn Deal Cuối Tuần');

        $this->actingAs($this->adminUser)
            ->get(route('admin.banners.index'))
            ->assertOk()
            ->assertSee('Siêu Hội Laptop AI 2026');

        $this->actingAs($this->adminUser)
            ->get(route('admin.marketing.campaigns.index'))
            ->assertOk()
            ->assertSee('HOT SALE CUỐI TUẦN');

        $this->actingAs($this->adminUser)
            ->get(route('admin.marketing.homepage.index'))
            ->assertOk()
            ->assertSee('Hot Sale Cuối Tuần');
    }

    public function test_banner_request_rejects_protocol_relative_and_data_urls(): void
    {
        $this->actingAs($this->adminUser)
            ->post(route('admin.banners.store'), [
                'placement' => Banner::PLACEMENT_HERO_MAIN,
                'title' => 'Unsafe Protocol Relative Banner',
                'image_url' => '//evil.com/banner.jpg',
                'link_url' => 'data:text/html,<script>alert(1)</script>',
            ])
            ->assertSessionHasErrors(['image_url', 'link_url']);
    }

    public function test_admin_banners_index_shows_expiring_soon_badge_within_48_hours(): void
    {
        Banner::factory()->create([
            'title' => 'Banner Sap Het Han 12h',
            'is_active' => true,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addHours(12),
        ]);

        Banner::factory()->create([
            'title' => 'Banner Con Han Dai 10 Ngay',
            'is_active' => true,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(10),
        ]);

        $this->actingAs($this->adminUser)
            ->get(route('admin.banners.index', ['search' => 'Banner Sap Het Han 12h']))
            ->assertOk()
            ->assertSee('Sắp hết hạn');

        $this->actingAs($this->adminUser)
            ->get(route('admin.banners.index', ['search' => 'Banner Con Han Dai 10 Ngay']))
            ->assertOk()
            ->assertDontSee('Sắp hết hạn');
    }

    public function test_hot_sale_renders_carousel_when_exceeding_four_products_and_normalizes_sold_count(): void
    {
        $category = Category::create([
            'name' => 'Gaming Gear',
            'slug' => 'gaming-gear',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $campaign = MarketingCampaign::create([
            'name' => 'HOT SALE 5 MON',
            'slug' => 'hot-sale-5-mon',
            'badge_text' => 'FLASH',
            'theme_color' => 'red',
            'default_discount_type' => MarketingCampaign::DISCOUNT_PERCENT,
            'default_discount_value' => 15,
            'is_active' => true,
            'starts_at' => now()->subHour(),
            'expires_at' => now()->addDay(),
            'sort_order' => 1,
        ]);

        $itemsPayload = [];
        for ($i = 1; $i <= 5; $i++) {
            $product = Product::create([
                'category_id' => $category->id,
                'name' => 'San Pham Carousel '.$i,
                'slug' => 'san-pham-carousel-'.$i,
                'sku_master' => 'CAROUSEL-SKU-'.$i,
                'base_price' => 10000000,
                'sale_price' => 8000000,
                'warranty_months' => 12,
                'is_active' => true,
            ]);

            $itemsPayload[] = [
                'product_id' => $product->id,
                'promo_badge' => '-20%',
                'stock_limit' => 10,
                'sold_count' => $i === 1 ? 25 : $i,
            ];
        }

        $this->actingAs($this->adminUser)
            ->put(route('admin.marketing.campaigns.products.sync', $campaign), [
                'items' => $itemsPayload,
            ])
            ->assertRedirect(route('admin.marketing.campaigns.index'));

        $this->assertDatabaseHas('marketing_campaign_products', [
            'campaign_id' => $campaign->id,
            'product_id' => $itemsPayload[0]['product_id'],
            'stock_limit' => 10,
            'sold_count' => 10,
        ]);

        $homeResponse = $this->get(route('home'))->assertOk();
        $homeResponse->assertSee('hot-sale-slider-'.$campaign->id);
        $homeResponse->assertSee('prevHotSale('.$campaign->id.')');
        $homeResponse->assertSee('nextHotSale('.$campaign->id.')');
        $homeResponse->assertSee('Cháy suất ưu đãi (10/10)');
    }

    public function test_homepage_uses_single_semantic_h1_and_precision_tech_studio_ai_showcase(): void
    {
        $this->seed([
            BannerSeeder::class,
            HomepageMarketingSeeder::class,
        ]);

        $response = $this->get(route('home'))->assertOk();
        $html = $response->getContent();

        $this->assertSame(1, substr_count((string) $html, '<h1'));
        $response->assertSee('Tìm thiết bị phù hợp');
        $response->assertDontSee('#7C3AED');
    }

    private function fakeImageUpload(string $filename): UploadedFile
    {
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=', true);

        return UploadedFile::fake()->createWithContent($filename, (string) $pngBytes);
    }
}
