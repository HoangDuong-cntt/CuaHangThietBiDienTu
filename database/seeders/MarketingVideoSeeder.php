<?php

namespace Database\Seeders;

use App\Models\MarketingVideo;
use App\Services\MarketingVideoService;
use Illuminate\Database\Seeder;
use Throwable;

class MarketingVideoSeeder extends Seeder
{
    private const PLACEHOLDER_IDS = [
        'aqz-KE-bpKQ',
        'M7lc1UVf-VE',
        'dQw4w9WgXcQ',
        'ysz5S6PUM-U',
        'jNQXAC9IVRw',
        'LXb3EKWsInQ',
    ];

    public function run(): void
    {
        // Dọn sạch các mã video test giữ chỗ cũ để tránh lệch tiêu đề/ảnh với video phát ra.
        MarketingVideo::query()
            ->where('source_type', MarketingVideo::SOURCE_MANUAL)
            ->whereIn('youtube_id', self::PLACEHOLDER_IDS)
            ->delete();

        $videoService = app(MarketingVideoService::class);
        $channelId = trim((string) config('services.youtube_shorts.default_channel_id', ''));

        if ($channelId !== '') {
            try {
                $videoService->syncFromChannelFeed($channelId, 8);
            } catch (Throwable) {
                // Bỏ qua nếu môi trường hiện tại không kết nối được internet/RSS.
            }
        }

        $videoService->clearCache();
    }
}
