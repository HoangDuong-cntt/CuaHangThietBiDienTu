<?php

namespace App\Notifications;

use App\Models\ProductPreorder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PreorderStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ProductPreorder $preorder,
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
        $this->preorder->loadMissing('product');

        return [
            'type' => 'preorder',
            'preorder_id' => $this->preorder->id,
            'preorder_code' => $this->preorder->preorder_code,
            'product_id' => $this->preorder->product_id,
            'status' => $this->preorder->status,
            'title' => $this->title,
            'message' => $this->message,
            'url' => route('preorders.claim', ['token' => $this->preorder->access_token]),
        ];
    }
}
