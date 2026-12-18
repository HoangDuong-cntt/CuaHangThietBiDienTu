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
#[Description('Đồng bộ trạng thái bật/tắt tự động và tịnh tiến lịch hàng năm cho các chiến dịch khuyến mãi (Hot Sale, Back to School).')]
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
            $rolledOver = false;
            if ($campaign->resolvedScheduleMode() === MarketingCampaign::MODE_AUTO && $campaign->isRecurring()) {
                $rolledOver = $campaign->rolloverToNextWindow($now);
            }

            $expectedActive = $campaign->shouldBeActiveAt($now);
            $activeChanged = (bool) $campaign->is_active !== $expectedActive;

            if (! $rolledOver && ! $activeChanged) {
                continue;
            }

            $updatePayload = [
                'is_active' => $expectedActive,
                'updated_at' => $now,
            ];

            if ($rolledOver) {
                $updatePayload['starts_at'] = $campaign->starts_at;
                $updatePayload['expires_at'] = $campaign->expires_at;
            }

            MarketingCampaign::query()
                ->whereKey($campaign->id)
                ->update($updatePayload);

            $changed = true;
            $changedCampaigns[] = [
                'id' => (int) $campaign->id,
                'name' => $campaign->name,
                'slug' => $campaign->slug,
                'campaign_type' => $campaign->resolvedCampaignType(),
                'schedule_mode' => $campaign->resolvedScheduleMode(),
                'recurrence_type' => $campaign->resolvedRecurrenceType(),
                'schedule_status' => $campaign->scheduleStatus($now),
                'is_active' => $expectedActive,
                'rolled_over' => $rolledOver,
                'starts_at' => $campaign->starts_at?->toIso8601String(),
                'expires_at' => $campaign->expires_at?->toIso8601String(),
            ];
        }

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
                ->map(static function (array $item): string {
                    $detail = $item['is_active'] ? 'BẬT' : 'TẮT';
                    if (! empty($item['rolled_over'])) {
                        $detail .= ($item['recurrence_type'] ?? null) === MarketingCampaign::RECURRENCE_MONTHLY
                            ? ' + dời chu kỳ tháng mới'
                            : ' + dời chu kỳ năm mới';
                    }

                    return sprintf('%s (%s · %s)', $item['name'], $detail, $item['schedule_status']);
                })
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
