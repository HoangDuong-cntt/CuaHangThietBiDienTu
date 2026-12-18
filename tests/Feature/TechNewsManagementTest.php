<?php

namespace Tests\Feature;

use App\Console\Commands\SyncTechNews;
use App\Models\Role;
use App\Models\TechArticle;
use App\Models\TechNewsSource;
use App\Models\User;
use App\Services\TechNewsService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\TechNewsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TechNewsManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $marketingStaff;

    private User $salesStaff;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->seed(RolePermissionSeeder::class);

        $adminRole = Role::where('name', 'admin')->first();
        $marketingRole = Role::where('name', 'marketing_staff')->first();
        $salesRole = Role::where('name', 'sales_staff')->first();

        $this->admin = User::create([
            'name' => 'Admin Tech News',
            'email' => 'admin_technews@smarttech.vn',
            'phone' => '0909111001',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'role_id' => $adminRole?->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->marketingStaff = User::create([
            'name' => 'Marketing Staff',
            'email' => 'marketing_technews@smarttech.vn',
            'phone' => '0909111002',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'role_id' => $marketingRole?->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->salesStaff = User::create([
            'name' => 'Sales Staff',
            'email' => 'sales_technews@smarttech.vn',
            'phone' => '0909111003',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'role_id' => $salesRole?->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_rbac_enforces_manage_tech_news_permission(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.marketing.tech-news.index'))
            ->assertOk();

        $this->actingAs($this->marketingStaff)
            ->get(route('admin.marketing.tech-news.index'))
            ->assertOk();

        $this->actingAs($this->salesStaff)
            ->get(route('admin.marketing.tech-news.index'))
            ->assertForbidden();
    }

    public function test_admin_can_crud_sources_sync_rss_and_cron_protects_edited_or_deleted_external_articles(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.marketing.tech-news.sources.store'), [
                'name' => 'VnExpress Số Hóa Test',
                'feed_url' => 'https://vnexpress.net/rss/so-hoa-test.rss',
                'default_category_label' => 'TIN CÔNG NGHỆ',
                'is_active' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.marketing.tech-news.index', ['tab' => 'sources']));

        $source = TechNewsSource::where('name', 'VnExpress Số Hóa Test')->firstOrFail();

        $rssV1 = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Số Hóa</title>
    <item>
      <title>Bài RSS số 1 từ nguồn ngoài</title>
      <description><![CDATA[<img src="https://cdn.example.com/1.jpg">Tóm tắt gốc lần 1]]></description>
      <pubDate>Fri, 18 Dec 2026 09:00:00 +0700</pubDate>
      <link>https://vnexpress.net/bai-rss-1.html</link>
    </item>
    <item>
      <title>Bài RSS số 2 sẽ bị xóa</title>
      <description><![CDATA[Tóm tắt bài 2]]></description>
      <pubDate>Fri, 18 Dec 2026 08:00:00 +0700</pubDate>
      <link>https://vnexpress.net/bai-rss-2.html</link>
    </item>
  </channel>
</rss>
XML;

        $rssV2 = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Số Hóa</title>
    <item>
      <title>Tiêu đề mới trên RSS không được phép ghi đè</title>
      <description><![CDATA[Nội dung RSS mới]]></description>
      <pubDate>Fri, 18 Dec 2026 10:00:00 +0700</pubDate>
      <link>https://vnexpress.net/bai-rss-1.html</link>
    </item>
    <item>
      <title>Bài RSS số 2 sẽ bị xóa</title>
      <description><![CDATA[Tóm tắt bài 2]]></description>
      <pubDate>Fri, 18 Dec 2026 08:00:00 +0700</pubDate>
      <link>https://vnexpress.net/bai-rss-2.html</link>
    </item>
  </channel>
</rss>
XML;

        $rssV3 = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Số Hóa</title>
    <item>
      <title>Tin báo mới nhất tự động kéo về</title>
      <description><![CDATA[Tự động cập nhật khi quá TTL]]></description>
      <pubDate>Fri, 18 Dec 2026 15:00:00 +0700</pubDate>
      <link>https://vnexpress.net/bai-rss-3.html</link>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'vnexpress.net/*' => Http::sequence()
                ->push($rssV1, 200, ['Content-Type' => 'application/xml'])
                ->push($rssV2, 200, ['Content-Type' => 'application/xml'])
                ->push($rssV3, 200, ['Content-Type' => 'application/xml']),
        ]);

        $this->artisan(SyncTechNews::class)->assertSuccessful();

        $source->refresh();
        $this->assertSame('success', $source->last_sync_status);
        $this->assertSame(2, $source->last_sync_count);

        $article1 = TechArticle::where('external_url', 'https://vnexpress.net/bai-rss-1.html')->firstOrFail();
        $article2 = TechArticle::where('external_url', 'https://vnexpress.net/bai-rss-2.html')->firstOrFail();

        // Cache v2 phản hồi bài RSS từ DB ngay trên /api/tech-news
        $this->getJson('/api/tech-news?limit=6')
            ->assertOk()
            ->assertJsonPath('source', 'live')
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.title', 'Bài RSS số 1 từ nguồn ngoài');

        // Admin sửa ghi đè tiêu đề & ghim bài 1 -> is_manually_edited = true
        $this->actingAs($this->admin)
            ->put(route('admin.marketing.tech-news.articles.update', $article1), [
                'article_type' => 'external',
                'source_id' => $source->id,
                'source_name' => 'VnExpress Biên Tập',
                'external_url' => 'https://vnexpress.net/bai-rss-1.html',
                'title' => 'Tiêu đề Admin đã biên tập lại',
                'excerpt' => 'Tóm tắt mới do Admin viết',
                'category_label' => 'ĐỘC QUYỀN',
                'is_pinned' => '1',
                'is_active' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect();

        $article1->refresh();
        $this->assertTrue($article1->is_manually_edited);
        $this->assertTrue($article1->is_pinned);

        // Admin xóa mềm bài 2
        $this->actingAs($this->admin)
            ->delete(route('admin.marketing.tech-news.articles.destroy', $article2))
            ->assertRedirect();

        $this->assertSoftDeleted('tech_articles', ['id' => $article2->id]);

        // Cache phải tự vô hiệu hóa ngay -> /api/tech-news chỉ còn bài 1 đã chỉnh sửa
        $this->getJson('/api/tech-news?limit=9')
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.title', 'Tiêu đề Admin đã biên tập lại')
            ->assertJsonPath('items.0.is_pinned', true);

        // RSS nguồn ngoài trả về nội dung mới cho cả bài 1 và bài 2 -> Cron chạy lại không được ghi đè bài 1 và không kéo lại bài 2
        $this->artisan(SyncTechNews::class)->assertSuccessful();

        $this->assertSame('Tiêu đề Admin đã biên tập lại', $article1->fresh()->title);
        $this->assertSoftDeleted('tech_articles', ['id' => $article2->id]);

        // Khi nguồn đã quá TTL (15 phút), gọi /api/tech-news tự động kéo thêm tin báo mới nhất
        $source->forceFill(['last_synced_at' => now()->subMinutes(20)])->saveQuietly();
        TechNewsService::clearCache();
        Cache::forget('tech_news_auto_sync_cooldown');

        $this->getJson('/api/tech-news?limit=9')
            ->assertOk()
            ->assertJsonPath('source', 'live');

        $this->assertDatabaseHas('tech_articles', [
            'external_url' => 'https://vnexpress.net/bai-rss-3.html',
            'title' => 'Tin báo mới nhất tự động kéo về',
        ]);
    }

    public function test_admin_can_crud_shop_articles_with_image_upload_xss_sanitization_and_client_rendering(): void
    {
        Storage::fake('public');
        $this->seed(TechNewsSeeder::class);

        $this->assertDatabaseHas('tech_news_sources', ['name' => 'VnExpress Số Hóa']);
        $this->assertDatabaseHas('tech_articles', ['slug' => 'minimalist-workspace', 'article_type' => 'shop']);

        $uploadedImage = UploadedFile::fake()->image('setup-ban-lam-viec.jpg', 800, 500);

        $this->actingAs($this->admin)
            ->post(route('admin.marketing.tech-news.articles.store'), [
                'article_type' => 'shop',
                'title' => 'Setup góc học tập gọn nhẹ cho sinh viên',
                'slug' => 'setup-goc-hoc-tap-sinh-vien',
                'topic' => 'workspace',
                'category_label' => 'GÓC LÀM VIỆC',
                'tag_label' => 'Sinh viên',
                'read_time' => '6 phút đọc',
                'author_name' => 'Biên tập viên D&D',
                'excerpt' => 'Gợi ý setup bàn học tối giản chi phí hợp lý.',
                'content_html' => '<h2>Chọn màn hình</h2><p>Ưu tiên tấm nền chống chói.</p><script>alert("xss")</script>',
                'takeaways_text' => "Giữ mặt bàn thoáng\nƯu tiên sạc USB-C",
                'image_file' => $uploadedImage,
                'is_pinned' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.marketing.tech-news.index', ['tab' => 'shop']));

        $shopArticle = TechArticle::where('slug', 'setup-goc-hoc-tap-sinh-vien')->firstOrFail();
        $this->assertStringStartsWith('/storage/tech-articles/', (string) $shopArticle->image_url);
        $this->assertStringNotContainsString('<script>', (string) $shopArticle->content_html);
        Storage::disk('public')->assertExists(substr((string) $shopArticle->image_url, strlen('/storage/')));

        // Xuất hiện ở trang chủ, /tech-corner và trang chi tiết
        $this->get('/')
            ->assertOk()
            ->assertSee('Setup góc học tập gọn nhẹ cho sinh viên');

        $this->get('/tech-corner')
            ->assertOk()
            ->assertSee('Setup góc học tập gọn nhẹ cho sinh viên');

        $this->get('/tech-corner/setup-goc-hoc-tap-sinh-vien')
            ->assertOk()
            ->assertSee('Chọn màn hình')
            ->assertDontSee('alert("xss")', false);

        // Xóa bài viết Shop -> dọn ảnh cũ khỏi disk public và ẩn khỏi /tech-corner
        $storedRelativePath = substr((string) $shopArticle->image_url, strlen('/storage/'));
        $this->actingAs($this->admin)
            ->delete(route('admin.marketing.tech-news.articles.destroy', $shopArticle))
            ->assertRedirect();

        Storage::disk('public')->assertMissing($storedRelativePath);
        $this->get('/tech-corner/setup-goc-hoc-tap-sinh-vien')->assertNotFound();
    }
}
