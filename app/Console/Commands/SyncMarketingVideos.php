<?php

namespace App\Console\Commands;

use App\Services\MarketingVideoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SyncMarketingVideos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'marketing:sync-videos {--limit=8 : Số video tối đa kéo mỗi chu kỳ}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tự động đồng bộ Video Shorts & Review mới nhất từ kênh YouTube đã cấu hình.';

    public function handle(MarketingVideoService $videoService): int
    {
        if (! Schema::hasTable('marketing_videos')) {
            $this->warn('Bảng marketing_videos chưa tồn tại, bỏ qua đồng bộ video.');

            return self::SUCCESS;
        }

        $channelId = trim((string) config('services.youtube_shorts.default_channel_id', ''));

        if ($channelId === '') {
            $this->info('Chưa cấu hình YOUTUBE_SHORTS_CHANNEL_ID, bỏ qua đồng bộ tự động.');

            return self::SUCCESS;
        }

        $limit = max(1, min(15, (int) $this->option('limit')));

        try {
            $result = $videoService->syncFromChannelFeed($channelId, $limit);
        } catch (\Throwable $e) {
            Log::warning('[marketing:sync-videos] Đồng bộ YouTube feed không thành công.', [
                'channel_id' => $channelId,
                'message' => $e->getMessage(),
            ]);
            $this->warn($e->getMessage());

            return self::SUCCESS;
        }

        $created = (int) ($result['created'] ?? $result['imported'] ?? 0);
        $updated = (int) ($result['updated'] ?? 0);

        if ($created > 0 || $updated > 0) {
            Log::info('[marketing:sync-videos] Đồng bộ video YouTube thành công.', [
                'channel_id' => $channelId,
                'created' => $created,
                'updated' => $updated,
            ]);
        }

        $this->info("Đã đồng bộ YouTube Shorts: thêm mới {$created}, cập nhật {$updated}.");

        return self::SUCCESS;
    }
}
