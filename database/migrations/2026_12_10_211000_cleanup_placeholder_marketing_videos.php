<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PLACEHOLDER_IDS = [
        'aqz-KE-bpKQ',
        'M7lc1UVf-VE',
        'dQw4w9WgXcQ',
        'ysz5S6PUM-U',
        'jNQXAC9IVRw',
        'LXb3EKWsInQ',
    ];

    public function up(): void
    {
        if (Schema::hasTable('marketing_videos')) {
            DB::table('marketing_videos')
                ->where('source_type', 'manual')
                ->whereIn('youtube_id', self::PLACEHOLDER_IDS)
                ->delete();

            Cache::forget('home.marketing_videos.v1');
        }
    }

    public function down(): void
    {
        // Không khôi phục lại dữ liệu test giữ chỗ không khớp nội dung.
    }
};
