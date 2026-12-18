<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use App\Services\BannerService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBannerTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $marketingStaffUser;

    protected User $warehouseStaffUser;

    protected User $customerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $marketingRole = Role::where('name', 'marketing_staff')->firstOrFail();
        $warehouseRole = Role::where('name', 'warehouse_staff')->firstOrFail();

        $this->adminUser = User::create([
            'name' => 'Admin Banner',
            'email' => 'admin_banner@smarttech.vn',
            'phone' => '0901110001',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->marketingStaffUser = User::create([
            'name' => 'Marketing Banner',
            'email' => 'marketing_banner@smarttech.vn',
            'phone' => '0901110002',
            'password' => Hash::make('Password123!'),
            'role' => 'staff',
            'role_id' => $marketingRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->warehouseStaffUser = User::create([
            'name' => 'Warehouse No Banner',
            'email' => 'warehouse_banner@smarttech.vn',
            'phone' => '0901110003',
            'password' => Hash::make('Password123!'),
            'role' => 'staff',
            'role_id' => $warehouseRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->customerUser = User::create([
            'name' => 'Customer User',
            'email' => 'customer_banner@smarttech.vn',
            'phone' => '0901110004',
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
            'role_id' => null,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_rbac_protects_admin_banner_routes(): void
    {
        $this->get(route('admin.banners.index'))->assertRedirect(route('login'));

        $this->actingAs($this->customerUser)
            ->get(route('admin.banners.index'))
            ->assertRedirect('/');

        $this->actingAs($this->warehouseStaffUser)
            ->get(route('admin.banners.index'))
            ->assertStatus(403);

        $this->actingAs($this->marketingStaffUser)
            ->get(route('admin.banners.index'))
            ->assertOk()
            ->assertSee('Quản lý Banner &amp; Tiếp thị Trang chủ', false);

        $this->actingAs($this->adminUser)
            ->get(route('admin.banners.index'))
            ->assertOk();
    }

    public function test_admin_can_filter_banners_by_search_and_status(): void
    {
        Banner::factory()->create([
            'title' => 'Siêu Hội Laptop Gaming 2026',
            'badge_text' => 'GAMING WEEK',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Banner::factory()->inactive()->create([
            'title' => 'Khuyến Mãi Tai Nghe Cũ',
            'badge_text' => 'ENDED',
            'sort_order' => 2,
        ]);

        $activeResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.banners.index', ['status' => 'active', 'search' => 'Laptop']));

        $activeResponse->assertOk();
        $activeResponse->assertSee('Siêu Hội Laptop Gaming 2026');
        $activeResponse->assertDontSee('Khuyến Mãi Tai Nghe Cũ');

        $inactiveResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.banners.index', ['status' => 'inactive']));

        $inactiveResponse->assertOk();
        $inactiveResponse->assertSee('Khuyến Mãi Tai Nghe Cũ');
        $inactiveResponse->assertDontSee('Siêu Hội Laptop Gaming 2026');
    }

    public function test_admin_can_create_banner_with_uploaded_image(): void
    {
        Storage::fake('public');

        $file = $this->fakeImageUpload('campaign.png');

        $response = $this->actingAs($this->adminUser)->post(route('admin.banners.store'), [
            'title' => 'Tuần Lễ MacBook Pro M5',
            'badge_text' => 'ƯU ĐÃI ĐỘC QUYỀN',
            'subtitle' => 'Giảm ngay 2.000.000đ và tặng túi chống sốc chính hãng.',
            'image' => $file,
            'link_url' => '/shop?category=laptop',
            'sort_order' => 1,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.banners.index', ['placement' => Banner::PLACEMENT_HERO_MAIN]));
        $response->assertSessionHas('success');

        $banner = Banner::where('title', 'Tuần Lễ MacBook Pro M5')->firstOrFail();
        $this->assertSame('ƯU ĐÃI ĐỘC QUYỀN', $banner->badge_text);
        $this->assertSame('/shop?category=laptop', $banner->link_url);
        $this->assertTrue($banner->is_active);
        $this->assertStringStartsWith('/storage/banners/', $banner->image_url);

        $relativePath = substr($banner->image_url, strlen('/storage/'));
        Storage::disk('public')->assertExists($relativePath);
    }

    public function test_admin_banner_validation_rejects_invalid_inputs_and_unsafe_urls(): void
    {
        Storage::fake('public');

        // Thiếu tiêu đề & ảnh
        $this->actingAs($this->adminUser)
            ->post(route('admin.banners.store'), [
                'title' => '',
                'image_url' => '',
            ])
            ->assertSessionHasErrors(['title', 'image']);

        // Upload file không phải ảnh
        $pdf = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->actingAs($this->adminUser)
            ->post(route('admin.banners.store'), [
                'title' => 'Banner Lỗi Định Dạng',
                'image' => $pdf,
            ])
            ->assertSessionHasErrors(['image']);

        // Chặn URL nguy hiểm (XSS javascript:)
        $this->actingAs($this->adminUser)
            ->post(route('admin.banners.store'), [
                'title' => 'Banner XSS Test',
                'image_url' => 'javascript:alert(1)',
                'link_url' => 'javascript:alert(2)',
            ])
            ->assertSessionHasErrors(['image_url', 'link_url']);
    }

    public function test_admin_can_update_banner_and_cleanup_old_uploaded_image(): void
    {
        Storage::fake('public');

        $oldFile = $this->fakeImageUpload('old-banner.png');
        $oldPath = $oldFile->store('banners', 'public');

        $banner = Banner::factory()->create([
            'title' => 'Banner Ban Đầu',
            'image_url' => '/storage/'.$oldPath,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Storage::disk('public')->assertExists($oldPath);

        $newFile = $this->fakeImageUpload('new-banner.png');

        $response = $this->actingAs($this->adminUser)->put(route('admin.banners.update', $banner), [
            'title' => 'Banner Đã Cập Nhật',
            'badge_text' => 'MỚI CẬP NHẬT',
            'subtitle' => 'Nội dung mô tả chiến dịch mới.',
            'image' => $newFile,
            'link_url' => '/shop?category=smartphones',
            'sort_order' => 2,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.banners.index', ['placement' => Banner::PLACEMENT_HERO_MAIN]));
        $response->assertSessionHas('success');

        $banner->refresh();
        $this->assertSame('Banner Đã Cập Nhật', $banner->title);
        $this->assertSame('MỚI CẬP NHẬT', $banner->badge_text);
        $this->assertSame(2, $banner->sort_order);
        $this->assertNotSame('/storage/'.$oldPath, $banner->image_url);

        Storage::disk('public')->assertMissing($oldPath);
        $newPath = substr($banner->image_url, strlen('/storage/'));
        Storage::disk('public')->assertExists($newPath);
    }

    public function test_admin_can_toggle_status_and_reorder_and_delete_banner(): void
    {
        Storage::fake('public');

        $storedFile = $this->fakeImageUpload('delete-me.png')->store('banners', 'public');

        $banner1 = Banner::factory()->create([
            'title' => 'Banner Một',
            'image_url' => '/storage/'.$storedFile,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $banner2 = Banner::factory()->create([
            'title' => 'Banner Hai',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        // Pre-warm cache
        app(BannerService::class)->getActiveBanners();
        $this->assertTrue(Cache::has(BannerService::CACHE_KEY));

        // 1. Reorder: đưa banner2 lên trước banner1
        $reorderResponse = $this->actingAs($this->adminUser)
            ->postJson(route('admin.banners.reorder'), [
                'order' => [$banner2->id, $banner1->id],
            ]);

        $reorderResponse->assertOk()->assertJson([
            'success' => true,
        ]);

        $this->assertSame(1, $banner2->fresh()->sort_order);
        $this->assertSame(2, $banner1->fresh()->sort_order);
        $this->assertFalse(Cache::has(BannerService::CACHE_KEY));

        // 2. Toggle status
        $this->actingAs($this->adminUser)
            ->post(route('admin.banners.toggle-status', $banner2))
            ->assertRedirect(route('admin.banners.index', ['placement' => Banner::PLACEMENT_HERO_MAIN]));

        $this->assertFalse($banner2->fresh()->is_active);

        // 3. Delete banner1 -> xóa bản ghi + file local
        $this->actingAs($this->adminUser)
            ->delete(route('admin.banners.destroy', $banner1))
            ->assertRedirect(route('admin.banners.index', ['placement' => Banner::PLACEMENT_HERO_MAIN]));

        $this->assertDatabaseMissing('banners', ['id' => $banner1->id]);
        Storage::disk('public')->assertMissing($storedFile);
    }

    public function test_homepage_renders_all_three_retail_placements_and_respects_schedule_and_overlay(): void
    {
        Banner::factory()->create([
            'placement' => Banner::PLACEMENT_HERO_MAIN,
            'title' => 'Chiến Dịch Số Hai',
            'tab_label' => 'Tab Số Hai',
            'badge_text' => 'DEAL #2',
            'subtitle' => 'Mô tả chiến dịch số 2',
            'link_url' => '/shop?category=accessories',
            'cta_text' => 'Săn phụ kiện',
            'sort_order' => 2,
            'show_overlay' => true,
            'is_active' => true,
        ]);

        Banner::factory()->create([
            'placement' => Banner::PLACEMENT_HERO_MAIN,
            'title' => 'Chiến Dịch Số Một',
            'tab_label' => 'Tab Số Một',
            'badge_text' => 'DEAL #1',
            'subtitle' => 'Mô tả chiến dịch số 1',
            'link_url' => '/shop?category=laptop',
            'cta_text' => 'Mua Laptop ngay',
            'sort_order' => 1,
            'show_overlay' => true,
            'is_active' => true,
        ]);

        // Banner tắt overlay (ảnh thiết kế sẵn) -> không render tiêu đề/nút đè lên ảnh
        Banner::factory()->create([
            'placement' => Banner::PLACEMENT_HERO_MAIN,
            'title' => 'Banner Ảnh Thiết Kế Sẵn Không Overlay',
            'tab_label' => 'Tab Ảnh Sẵn',
            'subtitle' => 'Mô tả ẩn vì tắt overlay',
            'link_url' => '/shop?category=smartphones',
            'sort_order' => 3,
            'show_overlay' => false,
            'is_active' => true,
        ]);

        // Banner cột phải Hero Side
        Banner::factory()->heroSide()->create([
            'title' => 'Ưu Đãi Sinh Viên Cột Phải',
            'badge_text' => 'EDU DEAL',
            'sort_order' => 1,
        ]);

        // Banner dải giữa trang Mid Strip
        Banner::factory()->midStrip()->create([
            'title' => 'Thanh Toán VNPay Giảm 500K',
            'badge_text' => 'VNPAY PROMO',
            'sort_order' => 1,
        ]);

        // Banner đã ẩn + banner ngoài lịch chạy không được xuất hiện
        Banner::factory()->inactive()->create([
            'placement' => Banner::PLACEMENT_HERO_MAIN,
            'title' => 'Chiến Dịch Đang Ẩn',
            'sort_order' => 0,
        ]);

        Banner::factory()->create([
            'placement' => Banner::PLACEMENT_HERO_MAIN,
            'title' => 'Chiến Dịch Chưa Tới Lịch',
            'starts_at' => now()->addDay(),
            'is_active' => true,
        ]);

        Banner::factory()->create([
            'placement' => Banner::PLACEMENT_MID_STRIP,
            'title' => 'Chiến Dịch Đã Hết Hạn',
            'expires_at' => now()->subHour(),
            'is_active' => true,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSeeInOrder(['Chiến Dịch Số Một', 'Chiến Dịch Số Hai']);
        $response->assertSee('Tab Số Một');
        $response->assertSee('Tab Số Hai');
        $response->assertSee('Tab Ảnh Sẵn');
        $response->assertSee('Mua Laptop ngay');
        $response->assertSee('Ưu Đãi Sinh Viên Cột Phải');
        $response->assertSee('Đặc quyền &amp; Chuyên trang Ưu đãi', false);
        $response->assertSee('Thanh Toán VNPay Giảm 500K');

        // Tắt overlay -> không render subtitle đè lên ảnh
        $response->assertDontSee('Mô tả ẩn vì tắt overlay');

        // Ẩn và ngoài lịch chạy
        $response->assertDontSee('Chiến Dịch Đang Ẩn');
        $response->assertDontSee('Chiến Dịch Chưa Tới Lịch');
        $response->assertDontSee('Chiến Dịch Đã Hết Hạn');
    }

    public function test_admin_can_filter_by_placement_and_validate_schedule_window(): void
    {
        Banner::factory()->create([
            'placement' => Banner::PLACEMENT_HERO_MAIN,
            'title' => 'Banner Slider Chính Test',
        ]);

        Banner::factory()->heroSide()->create([
            'title' => 'Banner Cột Phải Test',
        ]);

        $sideResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.banners.index', ['placement' => Banner::PLACEMENT_HERO_SIDE]));

        $sideResponse->assertOk();
        $sideResponse->assertSee('Banner Cột Phải Test');
        $sideResponse->assertDontSee('Banner Slider Chính Test');

        // Validate expires_at < starts_at bị từ chối
        $this->actingAs($this->adminUser)
            ->post(route('admin.banners.store'), [
                'placement' => Banner::PLACEMENT_HERO_MAIN,
                'title' => 'Banner Sai Lịch',
                'image_url' => '/images/hero-macbook-2026.jpg',
                'starts_at' => '2026-12-20 10:00:00',
                'expires_at' => '2026-12-19 10:00:00',
            ])
            ->assertSessionHasErrors(['expires_at']);
    }

    public function test_banner_service_caches_plain_arrays_and_recovers_from_invalid_cache_entry(): void
    {
        $banner = Banner::factory()->create([
            'title' => 'Banner Cache Test',
            'badge_text' => 'CACHED',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        // Giả lập entry lỗi (như __PHP_Incomplete_Class hoặc kiểu không phải array) đang nằm sẵn trong cache
        Cache::put(BannerService::CACHE_KEY, new \stdClass, now()->addMinutes(10));

        $service = app(BannerService::class);
        $banners = $service->getActiveBanners();

        $this->assertCount(1, $banners);
        $this->assertSame($banner->title, $banners->first()->title);
        $this->assertIsArray(Cache::get(BannerService::CACHE_KEY));
    }

    public function test_admin_can_create_and_storefront_renders_contextual_sticky_side_banners(): void
    {
        $laptopCategory = Category::create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        // 1. Admin tạo banner dọc lề trái chung cho toàn site
        $this->actingAs($this->adminUser)
            ->post(route('admin.banners.store'), [
                'placement' => Banner::PLACEMENT_SIDE_LEFT,
                'title' => 'Side Left Global Promo',
                'badge_text' => 'HOT DEAL',
                'image_url' => '/images/banners/side-laptop-ai.jpg',
                'link_url' => '/shop?category=laptop',
                'cta_text' => 'Săn ngay',
                'popup_scope' => 'all',
                'is_active' => '1',
                'show_overlay' => '1',
            ])
            ->assertRedirect();

        // 2. Admin tạo banner dọc lề phải chỉ dành cho ngành hàng Laptop
        $this->actingAs($this->adminUser)
            ->post(route('admin.banners.store'), [
                'placement' => Banner::PLACEMENT_SIDE_RIGHT,
                'category_id' => $laptopCategory->id,
                'title' => 'Side Right Laptop Exclusive',
                'badge_text' => 'LAPTOP ZONE',
                'image_url' => '/images/banners/side-trade-in.jpg',
                'link_url' => '/trade-in',
                'cta_text' => 'Định giá ngay',
                'popup_scope' => 'all',
                'is_active' => '1',
                'show_overlay' => '1',
            ])
            ->assertRedirect();

        // 3. Admin tạo banner lề phải chỉ hiển thị ở Trang chủ
        $this->actingAs($this->adminUser)
            ->post(route('admin.banners.store'), [
                'placement' => Banner::PLACEMENT_SIDE_RIGHT,
                'title' => 'Side Right Home Only',
                'badge_text' => 'HOME',
                'image_url' => '/images/banners/side-student-audio.jpg',
                'link_url' => '/student-deals',
                'popup_scope' => 'home',
                'is_active' => '1',
                'show_overlay' => '1',
            ])
            ->assertRedirect();

        // Kiểm tra lọc theo placement trên Admin
        $this->actingAs($this->adminUser)
            ->get(route('admin.banners.index', ['placement' => Banner::PLACEMENT_SIDE_LEFT]))
            ->assertOk()
            ->assertSee('Side Left Global Promo')
            ->assertDontSee('Side Right Laptop Exclusive');

        // Trên Trang chủ: hiện banner toàn site + banner Home Only, KHÔNG hiện banner riêng ngành Laptop
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('sticky-side-rail-left', false)
            ->assertSee('sticky-side-rail-right', false)
            ->assertSee('Side Left Global Promo')
            ->assertSee('Side Right Home Only')
            ->assertDontSee('Side Right Laptop Exclusive');

        // Trên trang /shop?category=laptop: hiện banner riêng ngành Laptop + banner toàn site, KHÔNG hiện banner Home Only
        $this->get(route('shop.index', ['category' => 'laptop']))
            ->assertOk()
            ->assertSee('Side Left Global Promo')
            ->assertSee('Side Right Laptop Exclusive')
            ->assertDontSee('Side Right Home Only');

        // Click tracking hoạt động bình thường cho banner 2 bên
        $leftBanner = Banner::where('title', 'Side Left Global Promo')->firstOrFail();
        $this->get(route('banners.go', $leftBanner))
            ->assertRedirect('/shop?category=laptop');
        $this->assertSame(1, $leftBanner->fresh()->clicks_count);
    }

    private function fakeImageUpload(string $filename): UploadedFile
    {
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=', true);

        return UploadedFile::fake()->createWithContent($filename, (string) $pngBytes);
    }
}
