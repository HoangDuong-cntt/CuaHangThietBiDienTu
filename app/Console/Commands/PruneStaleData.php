<?php

namespace App\Console\Commands;

use App\Models\AiChatLog;
use App\Models\Cart;
use App\Models\RecentlyViewed;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PruneStaleData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'system:prune-stale-data {--dry-run : Chỉ thống kê số bản ghi đủ điều kiện xóa, không thực thi xóa}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dọn dẹp định kỳ dữ liệu rác (log chat AI, lịch sử vừa xem, giỏ hàng vãng lai và thông báo cũ).';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $now = now();

        $chatCutoff = $now->copy()->subDays(90);
        $viewedCutoff = $now->copy()->subDays(60);
        $guestCartCutoff = $now->copy()->subDays(30);
        $notificationCutoff = $now->copy()->subDays(90);

        $stats = [
            'ai_chat_logs' => 0,
            'recently_viewed' => 0,
            'guest_carts' => 0,
            'read_notifications' => 0,
        ];

        if (Schema::hasTable('ai_chat_logs')) {
            $query = AiChatLog::query()->where('created_at', '<', $chatCutoff);
            $stats['ai_chat_logs'] = $dryRun ? $query->count() : $query->delete();
        }

        if (Schema::hasTable('recently_viewed')) {
            $query = RecentlyViewed::query()->where('viewed_at', '<', $viewedCutoff);
            $stats['recently_viewed'] = $dryRun ? $query->count() : $query->delete();
        }

        if (Schema::hasTable('carts')) {
            $query = Cart::query()
                ->whereNull('user_id')
                ->where('updated_at', '<', $guestCartCutoff);
            $stats['guest_carts'] = $dryRun ? $query->count() : $query->delete();
        }

        if (Schema::hasTable('notifications')) {
            $query = DB::table('notifications')
                ->whereNotNull('read_at')
                ->where('read_at', '<', $notificationCutoff);
            $stats['read_notifications'] = $dryRun ? $query->count() : $query->delete();
        }

        $total = array_sum($stats);
        $modeLabel = $dryRun ? '[DRY-RUN] Dự kiến xóa' : 'Đã dọn dẹp';

        $this->table(
            ['Bảng dữ liệu', 'Điều kiện quá hạn', $modeLabel],
            [
                ['ai_chat_logs', '> 90 ngày', (string) $stats['ai_chat_logs']],
                ['recently_viewed', '> 60 ngày', (string) $stats['recently_viewed']],
                ['carts (khách vãng lai)', '> 30 ngày', (string) $stats['guest_carts']],
                ['notifications (đã đọc)', '> 90 ngày', (string) $stats['read_notifications']],
            ]
        );

        if (! $dryRun && $total > 0) {
            Log::info('[system:prune-stale-data] Đã hoàn tất dọn dẹp dữ liệu định kỳ.', $stats);
        }

        return self::SUCCESS;
    }
}
