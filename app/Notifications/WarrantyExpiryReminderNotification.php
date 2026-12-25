<?php

namespace App\Notifications;

use App\Models\Device;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WarrantyExpiryReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Device $device,
        public int $daysRemaining,
    ) {}

    /**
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
        $productName = $this->device->variant?->product?->name ?? 'Thiết bị D&D';
        $expiresDate = $this->device->warranty_expires_at?->format('d/m/Y') ?? 'sắp tới';

        return [
            'type' => 'warranty_expiry_reminder',
            'device_id' => $this->device->id,
            'warranty_code' => $this->device->warranty_code,
            'days_remaining' => $this->daysRemaining,
            'title' => "Bảo hành {$productName} còn {$this->daysRemaining} ngày",
            'message' => "Thiết bị {$productName} (mã BH: {$this->device->warranty_code}) sẽ hết hạn bảo hành vào ngày {$expiresDate}. Mang máy qua D&D để kiểm tra miễn phí nếu cần.",
            'url' => route('warranty.form'),
        ];
    }
}
