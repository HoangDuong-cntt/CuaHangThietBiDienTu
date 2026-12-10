<?php

namespace App\Notifications;

use App\Models\TradeInRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TradeInStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public TradeInRequest $tradeInRequest,
        public string $headline,
        public string $body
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
        return [
            'type' => 'trade_in',
            'request_id' => $this->tradeInRequest->id,
            'request_code' => $this->tradeInRequest->request_code,
            'status' => $this->tradeInRequest->status,
            'title' => $this->headline,
            'message' => $this->body,
            'coupon_code' => $this->tradeInRequest->issuedCoupon?->code,
            'url' => route('customer.trade-in.index'),
        ];
    }
}
