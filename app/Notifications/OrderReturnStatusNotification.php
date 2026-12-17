<?php

namespace App\Notifications;

use App\Models\OrderReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderReturnStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public OrderReturnRequest $returnRequest,
        public string $title,
        public string $message,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $order = $this->returnRequest->order;

        return [
            'type' => 'order_return',
            'return_request_id' => $this->returnRequest->id,
            'order_id' => $order->id,
            'order_code' => $order->order_code,
            'status' => $this->returnRequest->status,
            'title' => $this->title,
            'message' => $this->message,
            'url' => route('orders.show', ['orderCode' => $order->order_code]),
        ];
    }
}
