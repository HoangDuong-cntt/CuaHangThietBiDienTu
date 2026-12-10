<?php

namespace Database\Seeders;

use App\Models\MarketingVideo;
use App\Models\Product;
use App\Services\MarketingVideoService;
use Illuminate\Database\Seeder;

class MarketingVideoSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::query()
            ->where('is_active', true)
            ->orderByDesc('total_sold')
            ->orderBy('id')
            ->limit(6)
            ->get()
            ->values();

        $samples = [
            [
                'title' => 'Đánh giá nhanh Laptop AI 2026: Pin dùng cả ngày có thật không?',
                'video_url' => 'https://www.youtube.com/shorts/aqz-KE-bpKQ',
                'youtube_id' => 'aqz-KE-bpKQ',
                'thumbnail_url' => '/images/banners/hero-laptop-ai.jpg',
                'channel_name' => 'D&D Review',
                'badge_text' => 'SHORTS',
                'duration_label' => '0:58',
                'is_short' => true,
                'sort_order' => 1,
            ],
            [
                'title' => 'Trên tay Flagship Camera 2026: Quay đêm 4K chống rung cực gắt',
                'video_url' => 'https://www.youtube.com/shorts/M7lc1UVf-VE',
                'youtube_id' => 'M7lc1UVf-VE',
                'thumbnail_url' => '/images/banners/hero-flagship-phone.jpg',
                'channel_name' => 'D&D Studio',
                'badge_text' => 'MỞ HỘP',
                'duration_label' => '0:54',
                'is_short' => true,
                'sort_order' => 2,
            ],
            [
                'title' => 'Test thực tế Laptop Gaming RTX: Chiến game AAA 144Hz max setting',
                'video_url' => 'https://www.youtube.com/shorts/dQw4w9WgXcQ',
                'youtube_id' => 'dQw4w9WgXcQ',
                'thumbnail_url' => '/images/banners/hero-gaming-rtx.jpg',
                'channel_name' => 'D&D Gaming Lab',
                'badge_text' => 'TEST GAME',
                'duration_label' => '1:00',
                'is_short' => true,
                'sort_order' => 3,
            ],
            [
                'title' => 'Top 3 laptop mỏng nhẹ dưới 1.2kg cho sinh viên & dân văn phòng',
                'video_url' => 'https://www.youtube.com/shorts/ysz5S6PUM-U',
                'youtube_id' => 'ysz5S6PUM-U',
                'thumbnail_url' => '/images/banners/side-edu-deal.jpg',
                'channel_name' => 'D&D Review',
                'badge_text' => 'GỢI Ý MUA',
                'duration_label' => '0:49',
                'is_short' => true,
                'sort_order' => 4,
            ],
            [
                'title' => 'Tai nghe chống ồn Hi-Res: Đeo cả ngày có êm tai không?',
                'video_url' => 'https://www.youtube.com/shorts/jNQXAC9IVRw',
                'youtube_id' => 'jNQXAC9IVRw',
                'thumbnail_url' => '/images/catalog/audio-headphones.jpg',
                'channel_name' => 'D&D Audio',
                'badge_text' => 'TRÊN TAY',
                'duration_label' => '0:52',
                'is_short' => true,
                'sort_order' => 5,
            ],
            [
                'title' => 'Góc làm việc tối giản 2026: Combo bàn phím cơ & màn hình 4K',
                'video_url' => 'https://www.youtube.com/shorts/LXb3EKWsInQ',
                'youtube_id' => 'LXb3EKWsInQ',
                'thumbnail_url' => '/images/banners/popup-weekend-sale.jpg',
                'channel_name' => 'D&D Setup',
                'badge_text' => 'SETUP',
                'duration_label' => '0:56',
                'is_short' => true,
                'sort_order' => 6,
            ],
        ];

        foreach ($samples as $index => $row) {
            $attachedProduct = $products->get($index);

            MarketingVideo::query()->updateOrCreate(
                ['youtube_id' => $row['youtube_id']],
                [
                    'title' => $row['title'],
                    'video_url' => $row['video_url'],
                    'thumbnail_url' => $row['thumbnail_url'],
                    'channel_name' => $row['channel_name'],
                    'badge_text' => $row['badge_text'],
                    'duration_label' => $row['duration_label'],
                    'product_id' => $attachedProduct?->id,
                    'is_short' => $row['is_short'],
                    'source_type' => MarketingVideo::SOURCE_MANUAL,
                    'sort_order' => $row['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        app(MarketingVideoService::class)->clearCache();
    }
}
