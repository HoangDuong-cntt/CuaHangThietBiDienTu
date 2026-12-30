<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductQuestion;
use App\Services\AdminNotificationService;
use App\Services\ReviewBadWordsFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductQuestionController extends Controller
{
    /**
     * Khách hàng (đã đăng nhập hoặc khách vãng lai) gửi câu hỏi trên trang sản phẩm.
     * Nội dung sạch được hiển thị công khai ngay; từ ngữ phản cảm bị chặn.
     */
    public function store(
        Request $request,
        Product $product,
        ReviewBadWordsFilter $badWordsFilter,
        AdminNotificationService $adminNotificationService,
    ): RedirectResponse|JsonResponse {
        abort_unless($product->is_active, 404);

        $isAuthenticated = $request->user() !== null;

        $rules = [
            'category' => ['required', 'string', Rule::in(ProductQuestion::categoryKeys())],
            'question' => ['required', 'string', 'min:10', 'max:1000'],
        ];

        $messages = [
            'category.required' => 'Vui lòng chọn chủ đề câu hỏi.',
            'category.in' => 'Chủ đề câu hỏi không hợp lệ.',
            'question.required' => 'Vui lòng nhập nội dung câu hỏi.',
            'question.min' => 'Câu hỏi cần có ít nhất 10 ký tự.',
            'question.max' => 'Câu hỏi không được vượt quá 1000 ký tự.',
            'guest_name.required' => 'Vui lòng nhập họ tên của bạn.',
            'guest_name.max' => 'Họ tên không được vượt quá 100 ký tự.',
            'guest_phone.required' => 'Vui lòng nhập số điện thoại để CSKH liên hệ khi cần.',
            'guest_phone.regex' => 'Số điện thoại không hợp lệ (ví dụ: 0912345678 hoặc +84912345678).',
            'guest_phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
        ];

        if (! $isAuthenticated) {
            $rules['guest_name'] = ['required', 'string', 'max:100'];
            $rules['guest_phone'] = [
                'required',
                'string',
                'max:20',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    $normalized = preg_replace('/[\s.\-]+/', '', trim((string) $value)) ?? '';
                    if (preg_match('/^(0\d{9}|\+84\d{9})$/', $normalized) !== 1) {
                        $fail('Số điện thoại không hợp lệ (cần 10 chữ số bắt đầu bằng 0 hoặc +84 kèm 9 chữ số).');
                    }
                },
            ];
        }

        $validated = $request->validate($rules, $messages);

        $questionText = trim((string) $validated['question']);
        if ($badWordsFilter->containsBadWords($questionText)) {
            $badWords = $badWordsFilter->findBadWords($questionText);

            throw ValidationException::withMessages([
                'question' => 'Câu hỏi chứa từ ngữ không phù hợp ('.implode(', ', $badWords).'). Vui lòng điều chỉnh lại nội dung.',
            ]);
        }

        $guestName = null;
        $guestPhone = null;

        if (! $isAuthenticated) {
            $guestName = trim((string) $validated['guest_name']);
            if ($badWordsFilter->containsBadWords($guestName)) {
                throw ValidationException::withMessages([
                    'guest_name' => 'Họ tên chứa từ ngữ không phù hợp. Vui lòng nhập lại.',
                ]);
            }

            $guestPhone = preg_replace('/[\s.\-]+/', '', trim((string) $validated['guest_phone'])) ?? '';
        }

        // Chặn bấm đúp / gửi trùng câu hỏi giống hệt trong 2 phút gần nhất trên cùng sản phẩm
        $duplicateQuery = ProductQuestion::query()
            ->where('product_id', $product->id)
            ->where('question', $questionText)
            ->where('created_at', '>=', now()->subMinutes(2));

        if ($isAuthenticated) {
            $duplicateQuery->where('user_id', $request->user()->getKey());
        } else {
            $duplicateQuery->whereNull('user_id')->where('guest_phone', $guestPhone);
        }

        if ($duplicateQuery->exists()) {
            throw ValidationException::withMessages([
                'question' => 'Bạn vừa gửi câu hỏi này rồi, vui lòng đợi ít phút trước khi gửi lại.',
            ]);
        }

        $question = ProductQuestion::query()->create([
            'product_id' => $product->id,
            'user_id' => $isAuthenticated ? $request->user()->getKey() : null,
            'guest_name' => $guestName,
            'guest_phone' => $guestPhone,
            'category' => (string) $validated['category'],
            'question' => $questionText,
            'status' => ProductQuestion::STATUS_PUBLISHED,
        ]);

        $adminNotificationService->productQuestionCreated($question);

        $message = 'Cảm ơn bạn đã đặt câu hỏi! Câu hỏi của bạn đã được hiển thị và CSKH sẽ phản hồi sớm nhất.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'id' => $question->id,
                    'category' => $question->category,
                    'category_label' => $question->categoryLabel(),
                    'question' => $question->question,
                    'asker_name' => $question->askerDisplayName(),
                    'status' => $question->status,
                    'created_at' => $question->created_at?->toIso8601String(),
                ],
            ], 201);
        }

        return redirect()
            ->to(route('products.show', $product->slug).'#questions-section')
            ->with('question_success', $message);
    }
}
