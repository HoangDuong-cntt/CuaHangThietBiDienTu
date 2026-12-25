<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\AdminNotificationService;

class OrderObserver
{
    public function __construct(
        private readonly AdminNotificationService $adminNotificationService,
    ) {}

    public function created(Order $order): void
    {
        $this->adminNotificationService->orderCreated($order);
    }

    public function updated(Order $order): void
    {
        if ($order->wasChanged('payment_status')) {
            $this->adminNotificationService->paymentStatusChanged($order);
        }
    }
}
