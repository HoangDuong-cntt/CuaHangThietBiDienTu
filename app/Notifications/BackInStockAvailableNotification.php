<?php

namespace App\Notifications;

use App\Models\BackInStockSubscription;
use App\Services\BackInStockService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BackInStockAvailableNotification extends Notification
{
    use Queueable;

    public function __construct(public BackInStockSubscription $subscription) {}

    /**
     * Chỉ lưu kênh database vì email đã được gửi riêng qua BackInStockNotificationMail.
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
        $this->subscription->loadMissing(['product', 'variant']);
        $product = $this->subscription->product;
        $variant = $this->subscription->variant;

        $productName = $product?->name ?? 'Sản phẩm bạn theo dõi';
        $variantLabel = $variant !== null
            ? app(BackInStockService::class)->formatVariantLabel($variant)
            : '';
        $price = $variant !== null
            ? number_format((float) ($variant->sale_price ?? $variant->price), 0, ',', '.').' ₫'
            : '';

        $detailSuffix = $variantLabel !== '' ? " ({$variantLabel})" : '';
        $priceSuffix = $price !== '' ? " với giá {$price}" : '';

        return [
            'type' => 'back_in_stock',
            'subscription_id' => $this->subscription->id,
            'product_id' => $this->subscription->product_id,
            'product_variant_id' => $this->subscription->product_variant_id,
            'title' => "Đã có hàng lại: {$productName}",
            'message' => "{$productName}{$detailSuffix} vừa nhập kho trở lại{$priceSuffix}. Đặt mua ngay kẻo lỡ!",
            'url' => $product !== null
                ? route('products.show', array_filter([
                    'slug' => $product->slug,
                    'variant' => $variant?->id,
                ]))
                : route('shop.index'),
        ];
    }
}
