<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TechNewsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_api_returns_parsed_live_tech_news_and_strips_unsafe_content(): void
    {
        $rssXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Khoa học công nghệ</title>
    <item>
      <title><![CDATA[Chip AI mới tăng tốc <b>gấp đôi</b> hiệu năng <script>alert(1)</script>]]></title>
      <description><![CDATA[<a href="https://vnexpress.net/bai-viet-1.html"><img src="https://i1-vnexpress.vnecdn.net/test-1.jpg"></a><br>Bản nâng cấp mới tối ưu điện năng cho laptop mỏng nhẹ.]]></description>
      <pubDate>Thu, 10 Dec 2026 12:00:00 +0700</pubDate>
      <link>https://vnexpress.net/bai-viet-1.html</link>
      <enclosure type="image/jpeg" url="https://i1-vnexpress.vnecdn.net/test-1.jpg"/>
    </item>
    <item>
      <title><![CDATA[Link độc hại phải bị bỏ qua]]></title>
      <description><![CDATA[Nội dung có link javascript]]></description>
      <link>javascript:alert(1)</link>
    </item>
    <item>
      <title><![CDATA[Màn hình OLED 240Hz mới cho thiết bị di động]]></title>
      <description><![CDATA[<img src="https://i1-vnexpress.vnecdn.net/test-2.jpg">Độ sáng tối đa nâng lên 3000 nit.]]></description>
      <pubDate>Thu, 10 Dec 2026 11:30:00 +0700</pubDate>
      <link>https://vnexpress.net/bai-viet-2.html</link>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'vnexpress.net/*' => Http::response($rssXml, 200, ['Content-Type' => 'application/xml']),
            '*' => Http::response('', 500),
        ]);

        $response = $this->getJson('/api/tech-news?limit=6');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('source', 'live')
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.title', 'Chip AI mới tăng tốc gấp đôi hiệu năng')
            ->assertJsonPath('items.0.url', 'https://vnexpress.net/bai-viet-1.html')
            ->assertJsonPath('items.0.image', 'https://i1-vnexpress.vnecdn.net/test-1.jpg')
            ->assertJsonPath('items.0.source', 'VnExpress Số Hóa')
            ->assertJsonPath('items.0.is_external', true)
            ->assertJsonPath('items.1.url', 'https://vnexpress.net/bai-viet-2.html')
            ->assertJsonPath('items.1.image', 'https://i1-vnexpress.vnecdn.net/test-2.jpg');

        // Lần gọi thứ 2 phải dùng cache, không gọi lại nguồn ngoài
        $this->getJson('/api/tech-news?limit=6')->assertOk();
        Http::assertSentCount(2);
    }

    public function test_api_falls_back_to_curated_tech_corner_articles_when_feeds_fail(): void
    {
        Http::fake([
            '*' => Http::response('Service Unavailable', 503),
        ]);

        $response = $this->getJson('/api/tech-news?limit=6');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('source', 'fallback')
            ->assertJsonCount(3, 'items')
            ->assertJsonPath('items.0.is_external', false)
            ->assertJsonPath('items.0.source', 'Góc công nghệ D&D');

        // Lần gọi thứ 2 phải dùng cache fallback, không gọi lại RSS ngoài
        $this->getJson('/api/tech-news?limit=6')->assertOk();
        Http::assertSentCount(2);
    }

    public function test_home_page_renders_tech_news_slider_controls_and_ssr_slides(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('id="tech-news-slider"', false);
        $response->assertSee('id="tech-news-track"', false);
        $response->assertSee('id="tech-news-prev"', false);
        $response->assertSee('id="tech-news-next"', false);
        $response->assertSee('id="tech-news-dots"', false);
        $response->assertSee('/api/tech-news?limit=9', false);
    }
}
