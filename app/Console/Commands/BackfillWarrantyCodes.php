<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Models\Order;
use App\Services\DeviceRegistrationService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

#[Signature('app:backfill-warranty-codes {--apply : Ghi các mã bảo hành đã xem trước vào cơ sở dữ liệu}')]
#[Description('Xem trước hoặc cấp mã bảo hành cho các đơn đã giao.')]
class BackfillWarrantyCodes extends Command
{
    public function handle(DeviceRegistrationService $deviceRegistrationService): int
    {
        /** @var array<int, array{order_id: int, order_code: string, delivered_at: CarbonImmutable, devices_to_create: int, codes_to_assign: int}> $plan */
        $plan = [];
        /** @var array<int, string> $issues */
        $issues = [];

        Order::query()
            ->with(['items.variant.product'])
            ->whereIn('status', ['delivered', 'completed'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $orders) use (&$plan, &$issues): void {
                foreach ($orders as $order) {
                    $deliveredAt = $this->deliveryDate($order);
                    if ($deliveredAt === null) {
                        $issues[] = "Đơn {$order->order_code}: thiếu ngày giao đáng tin cậy; bỏ qua để tránh tính sai bảo hành.";

                        continue;
                    }

                    $devicesToCreate = 0;
                    $codesToAssign = 0;
                    $unlinkedDevicesByVariant = Device::query()
                        ->where('order_id', $order->getKey())
                        ->whereNull('order_item_id')
                        ->whereNull('replaces_device_id')
                        ->get(['id', 'product_variant_id', 'warranty_code'])
                        ->groupBy('product_variant_id');

                    foreach ($order->items as $item) {
                        if ($item->warranty_months_snapshot === null && $item->warranty_expires_at === null) {
                            $this->warn(
                                "Đơn {$order->order_code}, dòng {$item->getKey()}: thiếu thời hạn đã chụp lúc bán; khi áp dụng sẽ dùng thời hạn hiện tại của sản phẩm.",
                            );
                        }

                        $devices = Device::query()
                            ->where('order_item_id', $item->getKey())
                            ->whereNull('replaces_device_id')
                            ->get(['id', 'warranty_code']);

                        if ($devices->count() > $item->quantity) {
                            $issues[] = "Đơn {$order->order_code}, dòng {$item->getKey()}: số thiết bị đã đăng ký vượt số lượng mua.";

                            continue;
                        }

                        $unlinkedDevices = $unlinkedDevicesByVariant->get($item->product_variant_id, collect());
                        $attachableDevices = $unlinkedDevices->take(max(0, (int) $item->quantity - $devices->count()));
                        $unlinkedDevicesByVariant->put(
                            $item->product_variant_id,
                            $unlinkedDevices->slice($attachableDevices->count())->values(),
                        );
                        $devicesToCreate += (int) $item->quantity - $devices->count() - $attachableDevices->count();
                        $codesToAssign += $devices->whereNull('warranty_code')->count()
                            + $attachableDevices->whereNull('warranty_code')->count()
                            + (int) $item->quantity - $devices->count() - $attachableDevices->count();
                    }

                    $plan[] = [
                        'order_id' => (int) $order->getKey(),
                        'order_code' => $order->order_code,
                        'delivered_at' => $deliveredAt,
                        'devices_to_create' => $devicesToCreate,
                        'codes_to_assign' => $codesToAssign,
                    ];
                }
            });

        foreach ($plan as $entry) {
            $this->line(sprintf(
                '%s · giao %s · tạo %d thiết bị · cấp %d mã',
                $entry['order_code'],
                $entry['delivered_at']->format('d/m/Y'),
                $entry['devices_to_create'],
                $entry['codes_to_assign'],
            ));
        }

        foreach ($issues as $issue) {
            $this->warn($issue);
        }

        if ($issues !== []) {
            $this->error('Có dữ liệu cần kiểm tra. Không có thay đổi nào được áp dụng.');

            return self::FAILURE;
        }

        if (! $this->option('apply')) {
            $this->info('Chế độ xem trước: chưa ghi dữ liệu. Dùng --apply để cấp mã.');

            return self::SUCCESS;
        }

        foreach ($plan as $entry) {
            $order = Order::query()->with(['items.variant.product'])->findOrFail($entry['order_id']);
            DB::transaction(function () use ($order, $entry, $deviceRegistrationService): void {
                $deviceRegistrationService->registerDeliveredOrderDevices(
                    $order,
                    null,
                    $entry['delivered_at'],
                );
            }, attempts: 3);
        }

        $this->info(sprintf('Đã xử lý %d đơn hàng.', count($plan)));

        return self::SUCCESS;
    }

    private function deliveryDate(Order $order): ?CarbonImmutable
    {
        if ($order->delivered_at !== null) {
            return CarbonImmutable::instance($order->delivered_at);
        }

        $deliveredAt = $order->statusHistories()
            ->where('status', 'delivered')
            ->orderBy('created_at')
            ->value('created_at');

        return $deliveredAt === null ? null : CarbonImmutable::parse($deliveredAt);
    }
}
