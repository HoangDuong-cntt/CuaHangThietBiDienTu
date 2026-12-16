<?php

namespace App\Console\Commands;

use App\Models\Banner;
use App\Models\MarketingCampaign;
use App\Services\BannerService;
use App\Services\HomepageMarketingService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

#[Signature('marketing:sync-schedules')]
#[Description('Đồng bộ trạng thái bật/tắt tự động của các chiến dịch khuyến mãi (Hot Sale, Back to School) theo lịch hẹn.')]
class SyncMarketingSchedules extends Command
{
    public function handle(
        HomepageMarketingService $homepageMarketingService,
        BannerService $bannerService,
    ): int {
        if (! Schema::hasTable('marketing_campaigns')) {
            $this->warn('Bảng marketing_campaigns chưa tồn tại, bỏ qua đồng bộ lịch.');

            return self::SUCCESS;
        }

        $now = now();
        $changed = false;
        $changedCampaigns = [];

        $campaigns = MarketingCampaign::query()
            ->orderBy('id')
            ->get();

        foreach ($campaigns as $campaign) {
            $expectedActive = $campaign->shouldBeActiveAt($now);

            if ((bool) $campaign->is_active === $expectedActive) {
                continue;
            }

            MarketingCampaign::query()
                ->whereKey($campaign->id)
                ->update([
                    'is_active' => $expectedActive,
                    'updated_at' => $now,
                ]);

            $changed = true;
            $changedCampaigns[] = [
                'id' => (int) $campaign->id,
                'name' => $campaign->name,
                'slug' => $campaign->slug,
                'campaign_type' => $campaign->resolvedCampaignType(),
                'schedule_mode' => $campaign->resolvedScheduleMode(),
                'schedule_status' => $campaign->scheduleStatus($now),
                'is_active' => $expectedActive,
            ];
        }

        // Đồng bộ nhất quán banner có liên kết trực tiếp tới /uu-dai-hssv nếu có chiến dịch Back to School
        // (Không ghi đè banners.is_active của banner đặt lịch thủ công để giữ nguyên bộ lọc scheduled/expired của Admin Banner;
        // BannerService đã kiểm tra starts_at/expires_at và trạng thái Back to School động, chỉ cần dọn cache khi có thay đổi.)
        $bannerBoundaryReached = false;
        if (Schema::hasTable('banners')) {
            $windowStart = $now->copy()->subMinute();
            $bannerBoundaryReached = Banner::query()
                ->where('is_active', true)
                ->where(function ($query) use ($windowStart, $now): void {
                    $query->whereBetween('starts_at', [$windowStart, $now])
                        ->orWhereBetween('expires_at', [$windowStart, $now]);
                })
                ->exists();
        }

        if ($changed || $bannerBoundaryReached) {
            $homepageMarketingService->clearCache();
            $bannerService->clearCache();

            if ($changed) {
                Log::info('[marketing:sync-schedules] Đã tự động cập nhật trạng thái chiến dịch khuyến mãi.', [
                    'synced_at' => $now->toIso8601String(),
                    'timezone' => config('app.timezone'),
                    'changed_count' => count($changedCampaigns),
                    'campaigns' => $changedCampaigns,
                ]);
            }
        }

        if ($changed) {
            $summary = collect($changedCampaigns)
                ->map(static fn (array $item): string => sprintf(
                    '%s (%s -> %s)',
                    $item['name'],
                    $item['is_active'] ? 'TẮT -> BẬT' : 'BẬT -> TẮT',
                    $item['schedule_status']
                ))
                ->implode('; ');

            $this->info('Đã đồng bộ '.count($changedCampaigns).' chiến dịch: '.$summary);
        } elseif ($bannerBoundaryReached) {
            $this->info('Đã làm mới cache banner chạm mốc giờ bật/tắt.');
        } else {
            $this->info('Không có chiến dịch nào cần thay đổi trạng thái tại '.$now->format('d/m/Y H:i:s').'.');
        }

        return self::SUCCESS;
    }
}
