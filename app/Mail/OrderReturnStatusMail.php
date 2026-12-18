<?php

namespace App\Mail;

use App\Models\OrderReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderReturnStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public OrderReturnRequest $returnRequest,
        public string $headline,
        public string $summaryMessage,
    ) {}

    public function envelope(): Envelope
    {
        $this->returnRequest->loadMissing('order');
        $orderCode = $this->returnRequest->order?->order_code ?? ('#'.$this->returnRequest->order_id);

        return new Envelope(
            subject: '['.$orderCode.'] '.$this->headline,
        );
    }

    public function content(): Content
    {
        $this->returnRequest->loadMissing(['order.user', 'receivedBranch', 'items.orderItem']);

        return new Content(
            view: 'mail.orders.return-status',
        );
    }
}
