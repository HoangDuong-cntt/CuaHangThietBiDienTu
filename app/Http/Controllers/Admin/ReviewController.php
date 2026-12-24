<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * Danh sách đánh giá & bộ lọc cho Quản trị viên.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $rating = $request->query('rating');
        $search = $request->query('search');

        $query = Review::query()
            ->with(['user', 'product', 'orderItem.order'])
            ->latest();

        if (! empty($status) && in_array($status, ['pending', 'approved', 'hidden'], true)) {
            $query->where('status', $status);
        }

        if (! empty($rating) && is_numeric($rating)) {
            $query->whereRaw('FLOOR(rating) = ?', [(int) $rating]);
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%{$search}%")
                    ->orWhere('admin_reply', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('sku_master', 'like', "%{$search}%");
                    });
            });
        }

        $reviews = $query->paginate(15)->withQueryString();

        // Thống kê KPI
        $approvedAvg = Review::query()->where('status', 'approved')->avg('rating');
        $stats = [
            'total' => Review::query()->count(),
            'pending' => Review::query()->where('status', 'pending')->count(),
            'approved' => Review::query()->where('status', 'approved')->count(),
            'hidden' => Review::query()->where('status', 'hidden')->count(),
            'average_rating' => $approvedAvg !== null ? round((float) $approvedAvg, 1) : 0.0,
        ];

        return view('admin.reviews.index', compact('reviews', 'stats', 'status', 'rating', 'search'));
    }

    /**
     * Cập nhật trạng thái đánh giá (Duyệt, Ẩn, Chờ duyệt).
     */
    public function updateStatus(Request $request, Review $review): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,hidden'],
        ], [
            'status.required' => 'Vui lòng chọn trạng thái hợp lệ.',
            'status.in' => 'Trạng thái không hợp lệ.',
        ]);

        $review->update(['status' => $validated['status']]);

        $statusLabels = [
            'approved' => 'Đã duyệt đánh giá công khai.',
            'hidden' => 'Đã ẩn đánh giá.',
            'pending' => 'Đã chuyển đánh giá sang trạng thái chờ duyệt.',
        ];

        return back()->with('status', $statusLabels[$validated['status']] ?? 'Cập nhật trạng thái thành công.');
    }

    /**
     * Duyệt hàng loạt các đánh giá đang chờ kiểm duyệt.
     */
    public function bulkApprove(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:reviews,id'],
        ], [
            'ids.required' => 'Vui lòng chọn ít nhất 1 đánh giá chờ duyệt để phê duyệt.',
            'ids.min' => 'Vui lòng chọn ít nhất 1 đánh giá chờ duyệt để phê duyệt.',
        ]);

        $approvedCount = Review::query()
            ->where('status', 'pending')
            ->whereIn('id', $validated['ids'])
            ->update(['status' => 'approved']);

        if ($approvedCount === 0) {
            return back()->with('status', 'Không có đánh giá chờ duyệt nào cần phê duyệt.');
        }

        return back()->with('status', "Đã duyệt công khai {$approvedCount} đánh giá chờ duyệt.");
    }

    /**
     * Phản hồi đánh giá của khách hàng từ phía Cửa hàng.
     */
    public function reply(Request $request, Review $review): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'max:1000'],
        ], [
            'admin_reply.required' => 'Vui lòng nhập nội dung phản hồi.',
            'admin_reply.max' => 'Nội dung phản hồi không được quá 1000 ký tự.',
        ]);

        $review->update([
            'admin_reply' => $validated['admin_reply'],
        ]);

        return back()->with('status', 'Đã lưu phản hồi cho đánh giá của khách hàng.');
    }

    /**
     * Xóa đánh giá vĩnh viễn.
     */
    public function destroy(Review $review): RedirectResponse
    {
        // Xóa hình ảnh trong storage nếu có
        if (! empty($review->images) && is_array($review->images)) {
            foreach ($review->images as $imageUrl) {
                $relative = str_replace('/storage/', '', $imageUrl);
                if (Storage::disk('public')->exists($relative)) {
                    Storage::disk('public')->delete($relative);
                }
            }
        }

        $review->delete();

        return back()->with('status', 'Đã xóa đánh giá thành công.');
    }
}
