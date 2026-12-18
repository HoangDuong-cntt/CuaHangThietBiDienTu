<?php

namespace Database\Seeders;

use App\Models\TechArticle;
use App\Models\TechNewsSource;
use App\Services\TechCornerService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class TechNewsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultSources = [
            [
                'name' => 'VnExpress Số Hóa',
                'feed_url' => (string) config('services.tech_news.feeds.0.url', 'https://vnexpress.net/rss/khoa-hoc-cong-nghe.rss'),
                'default_category_label' => 'TIN CÔNG NGHỆ',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Thanh Niên Công Nghệ',
                'feed_url' => (string) config('services.tech_news.feeds.1.url', 'https://thanhnien.vn/rss/cong-nghe.rss'),
                'default_category_label' => 'TIN CÔNG NGHỆ',
                'is_active' => true,
                'sort_order' => 2,
            ],
        ];

        foreach ($defaultSources as $sourceData) {
            $hash = TechNewsSource::computeUrlHash($sourceData['feed_url']);

            TechNewsSource::query()->updateOrCreate(
                ['feed_url_hash' => $hash],
                [
                    'name' => $sourceData['name'],
                    'feed_url' => $sourceData['feed_url'],
                    'default_category_label' => $sourceData['default_category_label'],
                    'is_active' => $sourceData['is_active'],
                    'sort_order' => $sourceData['sort_order'],
                ],
            );
        }

        $articles = app(TechCornerService::class)->defaultArticles();
        foreach ($articles as $index => $article) {
            $publishedAt = now('Asia/Ho_Chi_Minh');
            if (! empty($article['published_at'])) {
                try {
                    $publishedAt = Carbon::createFromFormat('d/m/Y', (string) $article['published_at'], 'Asia/Ho_Chi_Minh')
                        ->startOfDay()
                        ->addHours(9 + $index);
                } catch (\Throwable) {
                    $publishedAt = now('Asia/Ho_Chi_Minh');
                }
            }

            TechArticle::withTrashed()->updateOrCreate(
                ['slug' => (string) $article['slug']],
                [
                    'article_type' => TechArticle::TYPE_SHOP,
                    'source_id' => null,
                    'source_name' => 'Góc công nghệ D&D',
                    'title' => (string) $article['title'],
                    'excerpt' => (string) $article['excerpt'],
                    'content_html' => null,
                    'sections' => $article['sections'] ?? null,
                    'takeaways' => $article['highlights'] ?? null,
                    'recommended_filters' => $article['recommended_filters'] ?? null,
                    'topic' => (string) ($article['topic_key'] ?? 'workspace'),
                    'category_label' => (string) ($article['category_label'] ?? 'GÓC CÔNG NGHỆ'),
                    'tag_label' => (string) ($article['tag_label'] ?? ''),
                    'read_time' => (string) ($article['read_time'] ?? ''),
                    'author_name' => (string) ($article['author'] ?? 'Đội ngũ D&D Studio'),
                    'image_url' => '/'.ltrim((string) ($article['image'] ?? 'images/blog-workspace.jpg'), '/'),
                    'is_pinned' => false,
                    'is_active' => true,
                    'is_manually_edited' => false,
                    'sort_order' => $index + 1,
                    'published_at' => $publishedAt,
                    'deleted_at' => null,
                ],
            );
        }
    }
}
