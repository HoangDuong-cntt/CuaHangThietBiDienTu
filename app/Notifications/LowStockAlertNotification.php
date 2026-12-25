<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class LowStockAlertNotification extends Notification
{
    public function __construct(
        public readonly string $severity,
        public readonly string $productName,
        public readonly string $variantLabel,
        public readonly string $sku,
        public readonly string $branchName,
        public readonly int $branchId,
        public readonly int $stockQuantity,
        public readonly int $threshold,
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
        $isOutOfStock = $this->stockQuantity <= 0;
        $title = $isOutOfStock
            ? 'Cảnh báo hết hàng tại '.$this->branchName
            : 'Cảnh báo sắp hết hàng tại '.$this->branchName;

        $displayName = trim($this->productName.($this->variantLabel !== '' ? ' · '.$this->variantLabel : ''));
        $message = $isOutOfStock
            ? "{$displayName} (SKU: {$this->sku}) đã hết hàng (0/{$this->threshold}) tại {$this->branchName}."
            : "{$displayName} (SKU: {$this->sku}) chỉ còn {$this->stockQuantity} sản phẩm (ngưỡng {$this->threshold}) tại {$this->branchName}.";

        return [
            'audience' => 'admin',
            'category' => 'inventory_alert',
            'severity' => $this->severity,
            'title' => $title,
            'message' => $message,
            'sku' => $this->sku,
            'branch_id' => $this->branchId,
            'branch_name' => $this->branchName,
            'stock_quantity' => $this->stockQuantity,
            'threshold' => $this->threshold,
            'url' => route('admin.inventory.low-stock', [
                'scope' => 'branch',
                'branch_id' => $this->branchId,
                'q' => $this->sku,
            ]),
        ];
    }
}
