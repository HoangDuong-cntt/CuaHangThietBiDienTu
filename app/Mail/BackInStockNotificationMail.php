<?php

namespace App\Mail;

use App\Models\BackInStockSubscription;
use App\Services\BackInStockService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BackInStockNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public BackInStockSubscription $subscription) {}

    public function envelope(): Envelope
    {
        $this->subscription->loadMissing(['product', 'variant']);
        $productName = $this->subscription->product?->name ?? 'Sản phẩm bạn quan tâm';

        return new Envelope(
            subject: 'Đã có hàng lại: '.$productName.' - '.config('app.name'),
        );
    }

    public function content(): Content
    {
        $this->subscription->loadMissing(['product', 'variant']);
        $product = $this->subscription->product;
        $variant = $this->subscription->variant;

        $variantLabel = $variant !== null
            ? app(BackInStockService::class)->formatVariantLabel($variant)
            : '';

        $currentPrice = $variant !== null
            ? (float) ($variant->sale_price ?? $variant->price)
            : (float) ($product?->sale_price ?? $product?->base_price ?? 0);

        $productUrl = $product !== null
            ? route('products.show', array_filter([
                'slug' => $product->slug,
                'variant' => $variant?->id,
            ]))
            : route('shop.index');

        $unsubscribeUrl = route('back-in-stock.unsubscribe', [
            'token' => $this->subscription->unsubscribe_token,
        ]);

        return new Content(
            view: 'mail.back-in-stock',
            with: [
                'subscription' => $this->subscription,
                'product' => $product,
                'variant' => $variant,
                'variantLabel' => $variantLabel,
                'currentPrice' => $currentPrice,
                'productUrl' => $productUrl,
                'unsubscribeUrl' => $unsubscribeUrl,
            ],
        );
    }
}
