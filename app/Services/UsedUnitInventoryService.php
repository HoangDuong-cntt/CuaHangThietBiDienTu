<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\TradeInRequest;
use App\Models\UsedDeviceUnit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UsedUnitInventoryService
{
    /**
     * Khóa cứng các chiếc máy Like New theo IMEI trong transaction (chống Race Condition 2 người mua cùng 1 IMEI).
     *
     * @param  list<int>  $unitIds
     */
    public function lockUnitsForOrder(Order $order, array $unitIds, ?Carbon $lockedUntil = null): void
    {
        $sortedIds = array_values(array_unique(array_map('intval', $unitIds)));
        sort($sortedIds);

        if ($sortedIds === []) {
            return;
        }

        $expiry = $lockedUntil ?? now()->addMinutes((int) config('store.inventory_reservation.minutes.online', 15));

        foreach ($sortedIds as $unitId) {
            $unit = UsedDeviceUnit::query()
                ->with('product')
                ->lockForUpdate()
                ->find($unitId);

            if ($unit === null) {
                throw ValidationException::withMessages([
                    'cart' => "Chiếc máy Like New #{$unitId} không còn tồn tại trong hệ thống.",
                ]);
            }

            // Nếu máy đang bị khóa bởi đơn khác đã quá hạn, tự động nhả trước khi đánh giá lại
            if ($unit->status === UsedDeviceUnit::STATUS_LOCKED && $unit->locked_until !== null && $unit->locked_until->isPast()) {
                $unit->forceFill([
                    'status' => UsedDeviceUnit::STATUS_AVAILABLE,
                    'locked_by_order_id' => null,
                    'locked_until' => null,
                ])->save();
            }

            if ($unit->status !== UsedDeviceUnit::STATUS_AVAILABLE || ! $unit->is_published) {
                $name = $unit->product?->name ?? "IMEI {$unit->maskedImei()}";

                throw ValidationException::withMessages([
                    'cart' => "Rất tiếc! Chiếc {$name} (IMEI {$unit->maskedImei()}) vừa được khách hàng khác đặt giữ hoặc không còn mở bán.",
                ]);
            }

            $unit->forceFill([
                'status' => UsedDeviceUnit::STATUS_LOCKED,
                'locked_by_order_id' => $order->id,
                'locked_until' => $expiry,
            ])->save();
        }
    }

    /**
     * Chốt bán các chiếc IMEI của đơn hàng (locked -> sold) khi thanh toán/xác nhận hoàn tất.
     */
    public function commitOrderUnits(Order $order): void
    {
        $unitIds = $order->items()
            ->whereNotNull('used_device_unit_id')
            ->pluck('used_device_unit_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($unitIds === []) {
            return;
        }

        $units = UsedDeviceUnit::query()
            ->whereIn('id', $unitIds)
            ->lockForUpdate()
            ->get();

        foreach ($units as $unit) {
            if ((int) $unit->locked_by_order_id !== (int) $order->id) {
                throw ValidationException::withMessages([
                    'items' => "Máy Like New [{$unit->imei}] hiện không còn thuộc quyền giữ máy của đơn hàng {$order->order_code}.",
                ]);
            }

            $unit->forceFill([
                'status' => UsedDeviceUnit::STATUS_SOLD,
                'locked_until' => null,
                'sold_at' => $unit->sold_at ?? now(),
            ])->save();
        }
    }

    /**
     * Hoàn kho (re-stock) các chiếc IMEI của đơn hàng (locked/sold -> available) khi hủy đơn hoặc hết hạn giữ máy.
     */
    public function releaseOrderUnits(Order $order): void
    {
        $unitIds = $order->items()
            ->whereNotNull('used_device_unit_id')
            ->pluck('used_device_unit_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($unitIds === []) {
            return;
        }

        UsedDeviceUnit::query()
            ->whereIn('id', $unitIds)
            ->lockForUpdate()
            ->get()
            ->each(function (UsedDeviceUnit $unit) use ($order): void {
                if ($unit->locked_by_order_id !== null && (int) $unit->locked_by_order_id !== (int) $order->id) {
                    return;
                }

                if (in_array($unit->status, [UsedDeviceUnit::STATUS_LOCKED, UsedDeviceUnit::STATUS_SOLD], true)) {
                    $unit->forceFill([
                        'status' => UsedDeviceUnit::STATUS_AVAILABLE,
                        'locked_by_order_id' => null,
                        'locked_until' => null,
                        'sold_at' => null,
                    ])->save();
                }
            });
    }

    /**
     * Quét và nhả các chiếc IMEI bị khóa quá hạn (chạy mỗi phút qua Scheduler).
     */
    public function releaseExpiredUnitLocks(): int
    {
        return DB::transaction(function (): int {
            $expired = UsedDeviceUnit::query()
                ->where('status', UsedDeviceUnit::STATUS_LOCKED)
                ->whereNotNull('locked_until')
                ->where('locked_until', '<=', now())
                ->lockForUpdate()
                ->get();

            foreach ($expired as $unit) {
                $unit->forceFill([
                    'status' => UsedDeviceUnit::STATUS_AVAILABLE,
                    'locked_by_order_id' => null,
                    'locked_until' => null,
                ])->save();
            }

            return $expired->count();
        }, attempts: 3);
    }

    /**
     * Chuyển nhanh 1 phiếu Thu cũ đổi mới đã hoàn tất vào kho máy Like New ở trạng thái chờ QC.
     *
     * @param  array<string, mixed>  $data
     */
    public function importFromTradeIn(TradeInRequest $tradeInRequest, User $actor, array $data): UsedDeviceUnit
    {
        $variant = ProductVariant::query()
            ->with('product')
            ->findOrFail((int) $data['product_variant_id']);

        $branchId = (int) ($data['branch_id'] ?? $tradeInRequest->branch_id ?? Branch::query()->active()->orderByDesc('is_default')->value('id'));

        $grade = match ($tradeInRequest->condition_grade) {
            'grade_1' => '99%',
            'grade_2' => '98%',
            default => '95%',
        };

        $costPrice = (float) ($tradeInRequest->final_device_price ?? $tradeInRequest->estimated_device_price ?? 0);
        $sellingPrice = isset($data['selling_price']) && (float) $data['selling_price'] > 0
            ? (float) $data['selling_price']
            : max(1000000.0, round($costPrice * 1.18, -4));

        $unit = UsedDeviceUnit::query()->create([
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'branch_id' => $branchId,
            'trade_in_request_id' => $tradeInRequest->id,
            'imei' => DeviceRegistrationService::normalizeImei((string) $data['imei']),
            'serial_number' => DeviceRegistrationService::normalizeSerial($data['serial_number'] ?? null),
            'cosmetic_grade' => (string) ($data['cosmetic_grade'] ?? $grade),
            'battery_health_percent' => (int) ($data['battery_health_percent'] ?? 92),
            'charge_cycles' => isset($data['charge_cycles']) && $data['charge_cycles'] !== '' ? (int) $data['charge_cycles'] : null,
            'origin_market' => (string) ($data['origin_market'] ?? 'VN/A'),
            'appearance_notes' => $data['appearance_notes'] ?? $tradeInRequest->inspection_note,
            'accessories_included' => $data['accessories_included'] ?? 'Cáp sạc nhanh, que chọc SIM',
            'cost_price' => $costPrice > 0 ? $costPrice : null,
            'selling_price' => $sellingPrice,
            'compare_at_price' => (float) ($variant->price ?: $variant->product->base_price),
            'warranty_months' => (int) ($data['warranty_months'] ?? 6),
            'status' => UsedDeviceUnit::STATUS_QC_PENDING,
            'is_published' => false,
            'created_by' => $actor->id,
        ]);

        if (is_array($tradeInRequest->photos)) {
            foreach (array_values($tradeInRequest->photos) as $idx => $photoUrl) {
                if (! is_string($photoUrl) || trim($photoUrl) === '') {
                    continue;
                }

                $unit->images()->create([
                    'image_url' => trim($photoUrl),
                    'caption' => $idx === 0 ? 'Ảnh thực tế từ phiếu Thu cũ' : 'Ảnh chi tiết #'.($idx + 1),
                    'sort_order' => $idx,
                    'is_primary' => $idx === 0,
                ]);
            }
        }

        return $unit;
    }
}
