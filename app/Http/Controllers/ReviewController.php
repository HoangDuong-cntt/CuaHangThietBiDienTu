<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Models\Review;
use App\Services\ReviewAntiSpamService;
use App\Services\ReviewBadWordsFilter;
use App\Services\ReviewModerationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    /**
     * Khách hàng gửi đánh giá sản phẩm (Verified Purchase + Phòng chống Spam 6 lớp).
     */
    public function store(
        Request $request,
        ReviewBadWordsFilter $badWordsFilter,
        ReviewModerationService $moderationService,
        ReviewAntiSpamService $antiSpamService,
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

        $userId = (int) $request->user()->getKey();
        $orderItemId = (int) $validated['order_item_id'];

        // 0. Kiểm tra tài khoản có đang bị khóa tạm do vi phạm liên tiếp hoặc chưa hết thời gian chờ (Cooldown)
        $antiSpamService->assertNotLockedForAbuse($userId);
        $antiSpamService->assertCooldownElapsed($userId);

        // Khóa đơn vị theo order_item_id để chặn tuyệt đối bấm đúp / gửi song song từ 2 tab
        $lock = Cache::lock("review:submit:order_item:{$orderItemId}", 10);

        if (! $lock->get()) {
            throw ValidationException::withMessages([
                'order_item_id' => 'Yêu cầu đánh giá của bạn đang được xử lý, vui lòng không bấm lặp lại.',
            ]);
        }

        $storedRelativePaths = [];

        try {
            /** @var OrderItem $orderItem */
            $orderItem = OrderItem::query()
                ->with(['order', 'variant'])
                ->findOrFail($orderItemId);

            // 1. Kiểm tra đơn hàng thuộc quyền sở hữu của user đang đăng nhập
            if ((int) $orderItem->order->user_id !== $userId) {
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

            // 3. Kiểm tra dòng hàng đã được trả hàng / hoàn tiền chưa
            if ($antiSpamService->hasRefundedReturn($orderItem)) {
                throw ValidationException::withMessages([
                    'order_item_id' => 'Sản phẩm trong đơn hàng này đã được trả hàng / hoàn tiền nên không thể đánh giá.',
                ]);
            }

            // 4. Kiểm tra sản phẩm có đúng với order_item không
            if ((int) $orderItem->variant->product_id !== (int) $validated['product_id']) {
                throw ValidationException::withMessages([
                    'product_id' => 'Sản phẩm đánh giá không khớp với sản phẩm trong đơn hàng.',
                ]);
            }

            // 5. Kiểm tra dòng đơn hàng này đã từng được đánh giá chưa (Ràng buộc 1 review / 1 order_item)
            if (Review::query()->where('order_item_id', $orderItem->id)->exists()) {
                throw ValidationException::withMessages([
                    'order_item_id' => 'Bạn đã gửi đánh giá cho sản phẩm này trong đơn hàng rồi.',
                ]);
            }

            // 6. Kiểm tra từ ngữ phản cảm / lách từ cấm & cộng điểm phạt nếu vi phạm
            $comment = (string) ($validated['comment'] ?? '');
            if ($badWordsFilter->containsBadWords($comment)) {
                $badWords = $badWordsFilter->findBadWords($comment);
                $lockedNow = $antiSpamService->recordViolationAndMaybeLock($userId);

                $message = 'Đánh giá chứa từ ngữ không phù hợp ('.implode(', ', $badWords).'). Vui lòng điều chỉnh lại nhận xét.';
                if ($lockedNow) {
                    $lockMinutes = max(1, (int) config('store.review_antispam.violation_lock_minutes', 15));
                    $message .= " Tài khoản tạm thời bị hạn chế gửi đánh giá trong {$lockMinutes} phút do vi phạm liên tục.";
                }

                throw ValidationException::withMessages([
                    'comment' => $message,
                ]);
            }

            // 7. Phát hiện sao chép nội dung trùng lặp trong 24 giờ gần nhất
            $isDuplicateContent = $antiSpamService->isDuplicateContent($userId, $comment);

            // 8. Chỉ lưu ảnh tải lên SAU KHI toàn bộ kiểm tra bảo mật & nghiệp vụ đã vượt qua
            $storedImages = [];
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    $path = $file->store('reviews', 'public');
                    $storedRelativePaths[] = $path;
                    $storedImages[] = '/storage/'.$path;
                }
            }

            // 9. Xác định trạng thái kiểm duyệt tự động và tạo bản ghi trong transaction có khóa hàng
            $rating = (float) $validated['rating'];
            $status = $moderationService->determineInitialStatus(
                $rating,
                $comment,
                $storedImages,
                $isDuplicateContent,
            );

            try {
                $review = DB::transaction(static function () use ($orderItem, $userId, $validated, $rating, $comment, $storedImages, $status): Review {
                    OrderItem::query()->whereKey($orderItem->id)->lockForUpdate()->first();

                    if (Review::query()->where('order_item_id', $orderItem->id)->exists()) {
                        throw ValidationException::withMessages([
                            'order_item_id' => 'Bạn đã gửi đánh giá cho sản phẩm này trong đơn hàng rồi.',
                        ]);
                    }

                    return Review::query()->create([
                        'user_id' => $userId,
                        'product_id' => $validated['product_id'],
                        'order_item_id' => $orderItem->id,
                        'rating' => $rating,
                        'comment' => $comment,
                        'images' => $storedImages,
                        'status' => $status,
                    ]);
                });
            } catch (UniqueConstraintViolationException) {
                $this->cleanupStoredImages($storedRelativePaths);

                throw ValidationException::withMessages([
                    'order_item_id' => 'Bạn đã gửi đánh giá cho sản phẩm này trong đơn hàng rồi.',
                ]);
            } catch (\Throwable $e) {
                $this->cleanupStoredImages($storedRelativePaths);

                throw $e;
            }

            // 10. Kích hoạt Cooldown giữa 2 lần đánh giá thành công
            $antiSpamService->markSubmitted($userId);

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
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  list<string>  $relativePaths
     */
    private function cleanupStoredImages(array $relativePaths): void
    {
        foreach ($relativePaths as $relativePath) {
            Storage::disk('public')->delete($relativePath);
        }
    }
}
