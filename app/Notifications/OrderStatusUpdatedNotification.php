<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\OrderStatusFlow;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Order $order,
        public ?string $customTitle = null,
        public ?string $customMessage = null,
    ) {}

    /**
     * Lưu trực tiếp vào bảng notifications để hiện ngay trên chuông khách hàng.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $code = $this->order->order_code;
        $status = $this->order->status;
        $label = OrderStatusFlow::label($status, $this->order);

        return [
            'type' => 'order',
            'order_id' => $this->order->id,
            'order_code' => $code,
            'status' => $status,
            'title' => $this->customTitle ?? "Đơn hàng {$code}: {$label}",
            'message' => $this->customMessage ?? OrderStatusFlow::defaultLogMessage($this->order, $status),
            'url' => route('orders.show', ['orderCode' => $code]),
        ];
    }
}
