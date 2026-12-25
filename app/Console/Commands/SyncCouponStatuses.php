<?php

namespace App\Console\Commands;

use App\Models\Coupon;
use App\Services\AtomicCouponService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SyncCouponStatuses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'coupons:sync-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tự động tạm tắt các mã giảm giá đã hết hạn hoặc hết lượt sử dụng và xóa cache Redis.';

    public function handle(AtomicCouponService $atomicCouponService): int
    {
        if (! Schema::hasTable('coupons')) {
            $this->warn('Bảng coupons chưa tồn tại, bỏ qua đồng bộ.');

            return self::SUCCESS;
        }

        $now = now();
        $deactivatedIds = [];

        Coupon::query()
            ->where('is_active', true)
            ->where(function ($query) use ($now): void {
                $query->where(function ($expired) use ($now): void {
                    $expired->whereNotNull('expires_at')
                        ->where('expires_at', '<', $now);
                })->orWhere(function ($exhausted): void {
                    $exhausted->whereNotNull('usage_limit')
                        ->whereColumn('used_count', '>=', 'usage_limit');
                });
            })
            ->chunkById(100, function ($coupons) use (&$deactivatedIds, $atomicCouponService): void {
                foreach ($coupons as $coupon) {
                    $coupon->forceFill(['is_active' => false])->save();
                    $atomicCouponService->invalidate((int) $coupon->id);
                    $deactivatedIds[] = (int) $coupon->id;
                }
            });

        $count = count($deactivatedIds);

        if ($count > 0) {
            Log::info("[coupons:sync-status] Đã tự động tạm tắt {$count} voucher hết hạn/hết lượt.", [
                'coupon_ids' => $deactivatedIds,
            ]);
            $this->info("Đã tự động tạm tắt {$count} voucher hết hạn hoặc hết lượt sử dụng.");
        } else {
            $this->info('Không có voucher nào cần tạm tắt.');
        }

        return self::SUCCESS;
    }
}
