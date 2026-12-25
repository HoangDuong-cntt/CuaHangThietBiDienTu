<?php

namespace App\Console\Commands;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Notifications\OrderStatusUpdatedNotification;
use App\Services\OrderInventoryReservationService;
use App\Services\UsedUnitInventoryService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

#[Signature('orders:expire-unpaid')]
#[Description('Release stock reservations for overdue unpaid orders.')]
class ExpireUnpaidOrders extends Command
{
    public function handle(
        OrderInventoryReservationService $reservationService,
        UsedUnitInventoryService $usedUnitInventoryService,
    ): int {
        $now = now();
        $onlineCutoff = $now->copy()->subMinutes((int) config('store.inventory_reservation.minutes.online'));
        $codCutoff = $now->copy()->subMinutes((int) config('store.inventory_reservation.minutes.cod'));
        $expiredCount = 0;

        Order::query()
            ->where('status', 'pending')
            ->whereIn('payment_status', ['unpaid', 'failed', 'installment_approved'])
            ->where(function ($query) use ($now, $onlineCutoff, $codCutoff): void {
                $query->where('inventory_reservation_expires_at', '<=', $now)
                    ->orWhere(function ($query) use ($onlineCutoff, $codCutoff): void {
                        $query->whereNull('inventory_reservation_expires_at')
                            ->where(function ($query) use ($onlineCutoff, $codCutoff): void {
                                $query->where(function ($query) use ($codCutoff): void {
                                    $query->where('payment_method', 'cod')
                                        ->where('created_at', '<=', $codCutoff);
                                })->orWhere(function ($query) use ($onlineCutoff): void {
                                    $query->where('payment_method', '!=', 'cod')
                                        ->where('created_at', '<=', $onlineCutoff);
                                });
                            });
                    });
            })
            ->chunkById(100, function ($orders) use ($reservationService, &$expiredCount): void {
                foreach ($orders as $order) {
                    if (! $reservationService->expireIfOverdue($order)) {
                        continue;
                    }

                    $expiredOrder = Order::query()->with('user')->find($order->id);
                    if (! $expiredOrder) {
                        continue;
                    }

                    if ($expiredOrder->user !== null) {
                        $expiredOrder->user->notify(new OrderStatusUpdatedNotification($expiredOrder));
                        if ($expiredOrder->user->email !== null) {
                            Mail::to($expiredOrder->user->email)->queue(new OrderStatusUpdatedMail($expiredOrder));
                        }
                    }
                    $expiredCount++;
                }
            });

        $releasedUnits = $usedUnitInventoryService->releaseExpiredUnitLocks();
        $this->info("Expired {$expiredCount} order(s). Released {$releasedUnits} stale IMEI lock(s).");

        return self::SUCCESS;
    }
}
