<?php

namespace App\Notifications;

use App\Models\ProductQuestion;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class ProductQuestionAnsweredNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ProductQuestion $question,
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
        $product = $this->question->product;
        $productName = $product?->name ?? 'sản phẩm';
        $url = $product?->slug
            ? route('products.show', $product->slug).'#questions-section'
            : route('home');

        return [
            'type' => 'product_question_answered',
            'question_id' => $this->question->id,
            'product_id' => $this->question->product_id,
            'title' => 'CSKH đã trả lời câu hỏi của bạn',
            'message' => sprintf(
                'Câu hỏi về %s đã được giải đáp: "%s"',
                $productName,
                Str::limit((string) $this->question->answer, 110),
            ),
            'url' => $url,
        ];
    }
}
