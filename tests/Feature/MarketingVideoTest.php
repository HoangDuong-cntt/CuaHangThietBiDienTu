<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\MarketingVideo;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\HomepageMarketingService;
use App\Services\MarketingVideoService;
use Database\Seeders\BannerSeeder;
use Database\Seeders\BrandSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\HomepageMarketingSeeder;
use Database\Seeders\MarketingVideoSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketingVideoTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $warehouseUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $warehouseRole = Role::where('name', 'warehouse_staff')->firstOrFail();

        $this->adminUser = User::create([
            'name' => 'Admin Video Manager',
            'email' => 'admin-video@smarttech.local',
            'phone' => '0903330001',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->warehouseUser = User::create([
            'name' => 'Warehouse User',
            'email' => 'warehouse-video@smarttech.local',
            'phone' => '0903330002',
            'password' => Hash::make('Password123!'),
            'role' => 'staff',
            'role_id' => $warehouseRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_youtube_id_extraction_supports_shorts_watch_youtu_be_embed_and_rejects_invalid_urls(): void
    {
        $service = app(MarketingVideoService::class);

        $this->assertSame('aqz-KE-bpKQ', $service->extractYoutubeId('https://www.youtube.com/shorts/aqz-KE-bpKQ?feature=share'));
        $this->assertSame('M7lc1UVf-VE', $service->extractYoutubeId('https://www.youtube.com/watch?v=M7lc1UVf-VE&t=12s'));
        $this->assertSame('dQw4w9WgXcQ', $service->extractYoutubeId('https://youtu.be/dQw4w9WgXcQ?si=xyz'));
        $this->assertSame('jNQXAC9IVRw', $service->extractYoutubeId('https://www.youtube-nocookie.com/embed/jNQXAC9IVRw'));
        $this->assertSame('LXb3EKWsInQ', $service->extractYoutubeId('LXb3EKWsInQ'));

        $this->assertNull($service->extractYoutubeId('https://evil.com/shorts/aqz-KE-bpKQ'));
        $this->assertNull($service->extractYoutubeId('javascript:alert(1)'));
        $this->assertNull($service->extractYoutubeId('https://www.youtube.com/watch?v=too_short'));
    }

    public function test_non_marketing_staff_cannot_access_admin_videos_and_admin_can_crud_reorder_toggle(): void
    {
        $this->actingAs($this->warehouseUser)
            ->get(route('admin.marketing.videos.index'))
            ->assertForbidden();

        $category = Category::create([
            'name' => 'Điện thoại',
            'slug' => 'dien-thoai',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'iPhone 16 Pro Max 256GB',
            'slug' => 'iphone-16-pro-max-256gb',
            'sku_master' => 'IP16PM-256',
            'base_price' => 34990000,
            'sale_price' => 31990000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        // Create video
        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.videos.store'), [
                'title' => 'Review iPhone 16 Pro Max Short',
                'video_url' => 'https://www.youtube.com/shorts/aqz-KE-bpKQ',
                'channel_name' => 'D&D Studio',
                'badge_text' => 'SHORTS',
                'duration_label' => '0:59',
                'product_id' => $product->id,
                'is_short' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.marketing.videos.index'));

        $video = MarketingVideo::where('youtube_id', 'aqz-KE-bpKQ')->firstOrFail();
        $this->assertSame('https://i.ytimg.com/vi/aqz-KE-bpKQ/hqdefault.jpg', $video->resolvedThumbnailUrl());
        $this->assertSame($product->id, $video->product_id);

        // Invalid link rejected
        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.videos.store'), [
                'title' => 'Link gia mao',
                'video_url' => 'https://vimeo.com/123456',
            ])
            ->assertSessionHasErrors('video_url');

        // Second video + Reorder
        $video2 = MarketingVideo::create([
            'title' => 'Video Thu Hai',
            'video_url' => 'https://youtu.be/M7lc1UVf-VE',
            'youtube_id' => 'M7lc1UVf-VE',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($this->adminUser)
            ->postJson(route('admin.marketing.videos.reorder'), [
                'order' => [$video2->id, $video->id],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame(1, $video2->fresh()->sort_order);
        $this->assertSame(2, $video->fresh()->sort_order);

        // Video payload must be embedded safely inside the double-quoted x-data attribute,
        // use shared admin confirmation modal, and use searchable AJAX product picker
        $this->actingAs($this->adminUser)
            ->get(route('admin.marketing.videos.index'))
            ->assertOk()
            ->assertSee('videosMap: JSON.parse(', false)
            ->assertDontSee('videosMap: {"', false)
            ->assertSee('id="admin-confirm-modal"', false)
            ->assertSee('data-confirm="', false)
            ->assertDontSee('onsubmit="return confirm(', false)
            ->assertSee('productSearchUrl:', false)
            ->assertSee('<input type="hidden" name="product_id"', false)
            ->assertDontSee('<select name="product_id"', false);

        // Quick product search endpoint returns matching product by name or SKU
        $this->actingAs($this->adminUser)
            ->getJson(route('admin.marketing.campaigns.products.search', ['q' => 'IP16PM-256']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('products.0.id', $product->id)
            ->assertJsonPath('products.0.sku', 'IP16PM-256');

        // Toggle & Delete
        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.videos.toggle-status', $video2))
            ->assertRedirect();
        $this->assertFalse($video2->fresh()->is_active);

        $this->actingAs($this->adminUser)
            ->delete(route('admin.marketing.videos.destroy', $video2))
            ->assertRedirect();
        $this->assertDatabaseMissing('marketing_videos', ['id' => $video2->id]);
    }

    public function test_youtube_rss_sync_imports_entries_and_skips_duplicates(): void
    {
        $atomXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/" xmlns="http://www.w3.org/2005/Atom">
  <title>D&amp;D Tech Channel</title>
  <entry>
    <yt:videoId>M7lc1UVf-VE</yt:videoId>
    <title>Mở hộp Laptop AI 2026 #shorts</title>
    <link rel="alternate" href="https://www.youtube.com/shorts/M7lc1UVf-VE"/>
    <author><name>D&amp;D Tech Channel</name></author>
    <media:group>
      <media:thumbnail url="https://i.ytimg.com/vi/M7lc1UVf-VE/hqdefault.jpg" width="480" height="360"/>
    </media:group>
  </entry>
  <entry>
    <yt:videoId>dQw4w9WgXcQ</yt:videoId>
    <title>Đánh giá chi tiết Flagship 2026</title>
    <link rel="alternate" href="https://www.youtube.com/watch?v=dQw4w9WgXcQ"/>
    <author><name>D&amp;D Tech Channel</name></author>
    <media:group>
      <media:thumbnail url="https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg" width="480" height="360"/>
    </media:group>
  </entry>
</feed>
XML;

        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($atomXml, 200, ['Content-Type' => 'application/atom+xml']),
        ]);

        // First sync
        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.videos.sync-rss'), [
                'channel_input' => 'https://www.youtube.com/channel/UC_x5XG1OV2P6uZZ5FSM9Ttw',
                'limit' => 8,
            ])
            ->assertRedirect(route('admin.marketing.videos.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('marketing_videos', [
            'youtube_id' => 'M7lc1UVf-VE',
            'source_type' => MarketingVideo::SOURCE_YOUTUBE_RSS,
            'is_short' => 1,
        ]);
        $this->assertDatabaseHas('marketing_videos', [
            'youtube_id' => 'dQw4w9WgXcQ',
            'source_type' => MarketingVideo::SOURCE_YOUTUBE_RSS,
            'is_short' => 0,
        ]);

        // Second sync using @handle URL resolves channelId cleanly and skips already-imported IDs
        Http::fake([
            'https://www.youtube.com/@vatvostudio' => Http::response('<link rel="canonical" href="https://www.youtube.com/channel/UC_x5XG1OV2P6uZZ5FSM9Ttw">', 200),
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($atomXml, 200, ['Content-Type' => 'application/atom+xml']),
        ]);

        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.videos.sync-rss'), [
                'channel_input' => 'https://www.youtube.com/@vatvostudio',
                'limit' => 8,
            ])
            ->assertRedirect(route('admin.marketing.videos.index'))
            ->assertSessionMissing('error')
            ->assertSessionHas('success');

        $this->assertSame(2, MarketingVideo::query()->count());
    }

    public function test_youtube_rss_sync_resolves_handle_to_own_channel_instead_of_featured_channels(): void
    {
        $ownChannelId = 'UCEeXA5Tu7n9X5_zkOgGsyww';
        $featuredChannelId = 'UCyqxvGyF5LO67HI6vdE5bfQ';

        $channelPageHtml = <<<HTML
<html><head>
<script>var ytInitialData = {"items":[{"channelId":"{$featuredChannelId}"}]};</script>
<link rel="canonical" href="https://www.youtube.com/channel/{$ownChannelId}">
</head><body></body></html>
HTML;

        $atomXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns="http://www.w3.org/2005/Atom">
  <title>Vật Vờ Studio</title>
  <entry>
    <yt:videoId>M7lc1UVf-VE</yt:videoId>
    <title>Đánh giá điện thoại mới</title>
    <link rel="alternate" href="https://www.youtube.com/watch?v=M7lc1UVf-VE"/>
    <author><name>Vật Vờ Studio</name></author>
  </entry>
</feed>
XML;

        Http::fake([
            'https://www.youtube.com/@realvatvostudio' => Http::response($channelPageHtml, 200),
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($atomXml, 200, ['Content-Type' => 'application/atom+xml']),
        ]);

        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.videos.sync-rss'), [
                'channel_input' => 'https://www.youtube.com/@realvatvostudio',
                'limit' => 8,
            ])
            ->assertRedirect(route('admin.marketing.videos.index'))
            ->assertSessionHas('success');

        Http::assertSent(fn ($request): bool => str_contains($request->url(), "channel_id={$ownChannelId}"));
        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), "channel_id={$featuredChannelId}"));
    }

    public function test_admin_can_inspect_youtube_oembed_metadata(): void
    {
        Http::fake([
            'https://www.youtube.com/oembed*' => Http::response([
                'title' => 'Đánh giá iPhone 16 Pro Max sau 1 tháng dùng thực tế',
                'author_name' => 'Vật Vờ Studio',
                'thumbnail_url' => 'https://i.ytimg.com/vi/u1j-L46Ud_M/hqdefault.jpg',
            ], 200),
        ]);

        $this->actingAs($this->adminUser)
            ->postJson(route('admin.marketing.videos.inspect'), [
                'video_url' => 'https://www.youtube.com/shorts/u1j-L46Ud_M',
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'youtube_id' => 'u1j-L46Ud_M',
                    'title' => 'Đánh giá iPhone 16 Pro Max sau 1 tháng dùng thực tế',
                    'channel_name' => 'Vật Vờ Studio',
                    'thumbnail_url' => 'https://i.ytimg.com/vi/u1j-L46Ud_M/hqdefault.jpg',
                    'is_short' => true,
                ],
            ]);
    }

    public function test_storefront_renders_video_shorts_section_tracks_views_and_sets_youtube_csp(): void
    {
        $this->seed([
            CategorySeeder::class,
            BrandSeeder::class,
            ProductSeeder::class,
            BannerSeeder::class,
            HomepageMarketingSeeder::class,
            MarketingVideoSeeder::class,
        ]);

        // Placeholder fake videos are never seeded
        $this->assertSame(0, MarketingVideo::query()->count());

        $product = Product::query()->firstOrFail();

        $this->actingAs($this->adminUser)
            ->post(route('admin.marketing.videos.store'), [
                'title' => 'Chọn mua bàn phím cơ và tai nghe gaming cực chuẩn',
                'video_url' => 'https://www.youtube.com/shorts/u1j-L46Ud_M',
                'channel_name' => 'D&D Studio',
                'badge_text' => 'SHORTS',
                'duration_label' => '0:55',
                'product_id' => $product->id,
                'is_short' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.marketing.videos.index'));

        $response = $this->get(route('home'))->assertOk();
        $response->assertSee('video-shorts-section');
        $response->assertSee('Review Công Nghệ &amp; YouTube Shorts', false);
        $response->assertSee('Chọn mua bàn phím cơ và tai nghe gaming cực chuẩn');
        $response->assertSee('https://i.ytimg.com/vi/u1j-L46Ud_M/hqdefault.jpg');
        $response->assertSee('Mở trên YouTube');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('frame-src', $csp);
        $this->assertStringContainsString('https://www.youtube-nocookie.com', $csp);

        // Tracking view increments count once per session and ignores bots
        $video = MarketingVideo::query()->firstOrFail();
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])
            ->postJson(route('marketing.videos.view', $video))
            ->assertOk()
            ->assertJson(['counted' => false]);

        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/120'])
            ->postJson(route('marketing.videos.view', $video))
            ->assertOk()
            ->assertJson(['counted' => true]);

        $this->assertSame(1, $video->fresh()->views_count);

        // Hiding video_shorts section hides it on homepage
        $videoSection = HomepageSection::where('key', 'video_shorts')->firstOrFail();
        $this->actingAs($this->adminUser)
            ->put(route('admin.marketing.homepage.sections.update', $videoSection), [
                'title' => $videoSection->title,
                'subtitle' => $videoSection->subtitle,
                'is_visible' => '0',
            ])
            ->assertRedirect(route('admin.marketing.homepage.index'));

        app(HomepageMarketingService::class)->clearCache();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('video-shorts-section');
    }
}
