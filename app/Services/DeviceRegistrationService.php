<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Order;
use App\Models\UsedDeviceUnit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DeviceRegistrationService
{
    private const WARRANTY_CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Ensure every ordered unit has one warranty code without duplicating existing units.
     */
    public function registerDeliveredOrderDevices(
        Order $order,
        ?User $actor,
        CarbonImmutable $deliveredAt,
    ): void {
        $items = $order->items()
            ->with(['variant.product', 'usedUnit'])
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($items as $item) {
            $usedUnit = $item->usedUnit;
            $warrantyMonths = (int) ($item->warranty_months_snapshot ?? ($usedUnit?->warranty_months ?? $item->variant->product->warranty_months));
            $warrantyExpiresAt = $item->warranty_expires_at
                ?? $deliveredAt->addMonths($warrantyMonths)->toDateString();
            if ($item->warranty_months_snapshot === null || $item->warranty_expires_at === null) {
                $item->forceFill([
                    'warranty_months_snapshot' => $warrantyMonths,
                    'warranty_expires_at' => CarbonImmutable::parse($warrantyExpiresAt)->toDateString(),
                ])->save();
            }

            if ($usedUnit !== null && $usedUnit->status !== UsedDeviceUnit::STATUS_SOLD) {
                $usedUnit->forceFill([
                    'status' => UsedDeviceUnit::STATUS_SOLD,
                    'locked_until' => null,
                    'sold_at' => $usedUnit->sold_at ?? $deliveredAt,
                ])->save();
            }

            $devices = Device::query()
                ->where('order_item_id', $item->getKey())
                ->whereNull('replaces_device_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $unlinkedDevices = Device::query()
                ->where('order_id', $order->getKey())
                ->where('product_variant_id', $item->product_variant_id)
                ->whereNull('order_item_id')
                ->whereNull('replaces_device_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($unlinkedDevices->take(max(0, (int) $item->quantity - $devices->count())) as $unlinkedDevice) {
                $unlinkedDevice->forceFill(['order_item_id' => $item->getKey()])->save();
                $devices->push($unlinkedDevice);
            }

            if ($devices->count() > $item->quantity) {
                throw ValidationException::withMessages([
                    'status' => "Dòng sản phẩm {$item->product_name} có nhiều thiết bị hơn số lượng trong đơn.",
                ]);
            }

            foreach ($devices as $device) {
                if ($device->warranty_code === null) {
                    $device->forceFill(['warranty_code' => $this->generateWarrantyCode()])->save();
                }
            }

            $missingUnits = (int) $item->quantity - $devices->count();
            for ($unit = 0; $unit < $missingUnits; $unit++) {
                $imeiValue = ($unit === 0)
                    ? self::normalizeImei($item->imei_snapshot ?? $usedUnit?->imei)
                    : null;
                $serialValue = ($unit === 0)
                    ? self::normalizeSerial($usedUnit?->serial_number)
                    : null;

                if ($imeiValue !== null && Device::query()->where('imei', $imeiValue)->exists()) {
                    $imeiValue = null;
                }
                if ($serialValue !== null && Device::query()->where('serial_number', $serialValue)->exists()) {
                    $serialValue = null;
                }

                Device::query()->create([
                    'product_variant_id' => $item->product_variant_id,
                    'order_id' => $order->getKey(),
                    'order_item_id' => $item->getKey(),
                    'user_id' => $order->user_id,
                    'registered_by' => $actor?->getKey(),
                    'customer_phone' => self::normalizePhone($order->receiver_phone),
                    'serial_number' => $serialValue,
                    'imei' => $imeiValue,
                    'warranty_code' => $this->generateWarrantyCode(),
                    'status' => 'active',
                    'warranty_started_at' => $deliveredAt->toDateString(),
                    'warranty_months_snapshot' => $warrantyMonths,
                    'warranty_expires_at' => CarbonImmutable::parse($warrantyExpiresAt)->toDateString(),
                ]);
            }
        }
    }

    public function generateWarrantyCode(): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $characters = '';
            for ($index = 0; $index < 8; $index++) {
                $characters .= self::WARRANTY_CODE_ALPHABET[random_int(0, strlen(self::WARRANTY_CODE_ALPHABET) - 1)];
            }

            $code = 'BH-'.substr($characters, 0, 4).'-'.substr($characters, 4, 4);
            if (! Device::query()->where('warranty_code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Không tạo được mã bảo hành duy nhất sau nhiều lần thử.');
    }

    public static function normalizeWarrantyCode(?string $warrantyCode): ?string
    {
        $compactCode = mb_strtoupper(preg_replace('/[\s-]+/', '', trim((string) $warrantyCode)) ?? '');
        if (! str_starts_with($compactCode, 'BH') || strlen($compactCode) !== 10) {
            return null;
        }

        $suffix = substr($compactCode, 2);
        if (strspn($suffix, self::WARRANTY_CODE_ALPHABET) !== 8) {
            return null;
        }

        return 'BH-'.substr($suffix, 0, 4).'-'.substr($suffix, 4, 4);
    }

    public static function normalizeSerial(?string $serialNumber): ?string
    {
        $serialNumber = trim((string) $serialNumber);

        return $serialNumber === '' ? null : mb_strtoupper($serialNumber);
    }

    public static function normalizeImei(?string $imei): ?string
    {
        $imei = preg_replace('/\s+/', '', trim((string) $imei)) ?? '';

        return $imei === '' ? null : $imei;
    }

    public static function normalizePhone(?string $phone): string
    {
        return preg_replace('/\D+/', '', (string) $phone) ?? '';
    }
}
