<?php

namespace App\Notifications;

use App\Models\Product;
use App\Models\UsedDeviceUnit;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LikeNewStockAvailableNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Product $product,
        public UsedDeviceUnit $unit,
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
        $grade = $this->unit->cosmetic_grade ?? 'Like New';
        $battery = $this->unit->battery_health_percent !== null
            ? "Pin {$this->unit->battery_health_percent}%"
            : 'Đã kiểm định QC';
        $price = number_format((float) $this->unit->selling_price, 0, ',', '.').' đ';

        return [
            'type' => 'like_new_stock_alert',
            'product_id' => $this->product->id,
            'used_device_unit_id' => $this->unit->id,
            'title' => "Đã có máy Like New: {$this->product->name}",
            'message' => "Chiếc {$this->product->name} ({$grade} · {$battery}) vừa mở bán với giá {$price}. Đặt giữ máy ngay trước khi hết!",
            'url' => route('like-new.show', ['slug' => $this->product->slug]),
        ];
    }
}
