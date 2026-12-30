<?php

namespace App\Mail;

use App\Models\ProductPreorder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PreorderArrivedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public ProductPreorder $preorder,
    ) {}

    public function envelope(): Envelope
    {
        $this->preorder->loadMissing('product');
        $productName = $this->preorder->product?->name ?? 'sản phẩm đặt trước';

        return new Envelope(
            subject: '['.$this->preorder->preorder_code.'] '.$productName.' đã về hàng — Mở bán ưu tiên 24 giờ cho bạn!',
        );
    }

    public function content(): Content
    {
        $this->preorder->loadMissing(['product', 'variant', 'preferredBranch']);

        return new Content(
            view: 'mail.preorders.arrived',
        );
    }
}
