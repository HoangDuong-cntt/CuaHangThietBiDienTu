<?php

namespace App\Console\Commands;

use App\Services\TechNewsService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tech-news:sync {--source= : ID nguồn RSS cụ thể cần đồng bộ}')]
#[Description('Đồng bộ bài viết từ các nguồn RSS/API ngoài cho Góc công nghệ và trang chủ.')]
class SyncTechNews extends Command
{
    public function handle(TechNewsService $techNewsService): int
    {
        $sourceOption = $this->option('source');
        $sourceId = ($sourceOption !== null && ctype_digit((string) $sourceOption))
            ? (int) $sourceOption
            : null;

        $summary = $techNewsService->syncFromSources($sourceId);

        $this->info(sprintf(
            'Đã kiểm tra %d nguồn RSS: +%d bài mới, ~%d bài cập nhật, %d bài bỏ qua (đã sửa tay/đã xóa), %d nguồn lỗi.',
            $summary['sources_checked'],
            $summary['created'],
            $summary['updated'],
            $summary['skipped'],
            $summary['failed'],
        ));

        foreach ($summary['errors'] as $error) {
            $this->warn($error);
        }

        return self::SUCCESS;
    }
}
