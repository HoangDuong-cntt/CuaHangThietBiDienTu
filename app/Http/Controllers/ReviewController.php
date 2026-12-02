<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Models\Review;
use App\Services\ReviewBadWordsFilter;
use App\Services\ReviewModerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    /**
     * Khách hàng gửi đánh giá sản phẩm (Verified Purchase).
     */
    public function store(
        Request $request,
        ReviewBadWordsFilter $badWordsFilter,
        ReviewModerationService $moderationService
    ): RedirectResponse|JsonResponse {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'order_item_id' => ['required', 'integer', 'exists:order_items,id'],
            'rating' => ['required', 'numeric', 'between:1,5', Rule::in([1, 1.5, 2, 2.5, 3, 3.5, 4, 4.5, 5])],
            'comment' => ['nullable', 'string', 'max:1000'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'rating.required' => 'Vui lòng chọn số sao đánh giá.',
            'rating.numeric' => 'Số sao đánh giá không hợp lệ.',
            'rating.between' => 'Số sao đánh giá phải từ 1 đến 5.',
            'rating.in' => 'Số sao đánh giá phải theo bước 0.5 từ 1 đến 5.',
            'comment.max' => 'Nội dung đánh giá không được vượt quá 1000 ký tự.',
            'images.max' => 'Bạn chỉ được tải lên tối đa 5 hình ảnh.',
            'images.*.image' => 'Tệp đính kèm phải là hình ảnh hợp lệ.',
            'images.*.mimes' => 'Hình ảnh phải có định dạng: jpeg, png, jpg, webp.',
            'images.*.max' => 'Dung lượng mỗi hình ảnh không được vượt quá 2MB.',
        ]);

        /** @var OrderItem $orderItem */
        $orderItem = OrderItem::query()
            ->with(['order', 'variant'])
            ->findOrFail($validated['order_item_id']);

        // 1. Kiểm tra đơn hàng thuộc quyền sở hữu của user đang đăng nhập
        if ((int) $orderItem->order->user_id !== (int) $request->user()->getKey()) {
            throw ValidationException::withMessages([
                'order_item_id' => 'Bạn không có quyền đánh giá đơn hàng này.',
            ]);
        }

        // 2. Kiểm tra trạng thái đơn hàng: Bắt buộc phải là 'completed' hoặc 'delivered'
        if (! in_array($orderItem->order->status, ['completed', 'delivered'], true)) {
            throw ValidationException::withMessages([
                'order_item_id' => 'Chỉ có thể đánh giá sản phẩm khi đơn hàng đã được giao hoặc hoàn tất thành công.',
            ]);
        }

        // 3. Kiểm tra sản phẩm có đúng với order_item không
        if ((int) $orderItem->variant->product_id !== (int) $validated['product_id']) {
            throw ValidationException::withMessages([
                'product_id' => 'Sản phẩm đánh giá không khớp với sản phẩm trong đơn hàng.',
            ]);
        }

        // 4. Kiểm tra dòng đơn hàng này đã từng được đánh giá chưa (Ràng buộc 1 review / 1 order_item)
        if (Review::query()->where('order_item_id', $orderItem->id)->exists()) {
            throw ValidationException::withMessages([
                'order_item_id' => 'Bạn đã gửi đánh giá cho sản phẩm này trong đơn hàng rồi.',
            ]);
        }

        // 5. Kiểm tra từ ngữ phản cảm / vi phạm tiêu chuẩn cộng đồng
        $comment = $validated['comment'] ?? '';
        if ($badWordsFilter->containsBadWords($comment)) {
            $badWords = $badWordsFilter->findBadWords($comment);
            throw ValidationException::withMessages([
                'comment' => 'Đánh giá chứa từ ngữ không phù hợp ('.implode(', ', $badWords).'). Vui lòng điều chỉnh lại nhận xét.',
            ]);
        }

        // 6. Xử lý lưu ảnh tải lên
        $storedImages = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $path = $file->store('reviews', 'public');
                $storedImages[] = '/storage/'.$path;
            }
        }

        // 7. Xác định trạng thái kiểm duyệt tự động và tạo bản ghi đánh giá
        $rating = (float) $validated['rating'];
        $status = $moderationService->determineInitialStatus($rating, $comment, $storedImages);

        $review = Review::query()->create([
            'user_id' => $request->user()->getKey(),
            'product_id' => $validated['product_id'],
            'order_item_id' => $orderItem->id,
            'rating' => $rating,
            'comment' => $comment,
            'images' => $storedImages,
            'status' => $status,
        ]);

        $message = $status === 'approved'
            ? 'Cảm ơn bạn đã đánh giá! Đánh giá của bạn đã được đăng công khai.'
            : 'Cảm ơn bạn đã đánh giá! Đánh giá của bạn sẽ được hiển thị sau khi Quản trị viên kiểm duyệt.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $review,
            ]);
        }

        return back()->with('success', $message);
    }
}
