<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductQuestion;
use App\Notifications\ProductQuestionAnsweredNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductQuestionController extends Controller
{
    /**
     * Danh sách câu hỏi Q&A & bộ lọc cho Nhân viên / CSKH / Admin.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $category = $request->query('category');
        $answered = $request->query('answered');
        $pinned = $request->query('pinned');
        $search = trim((string) $request->query('search', ''));

        $query = ProductQuestion::query()
            ->with(['product:id,name,slug,sku_master', 'user:id,name,email,phone', 'answeredBy:id,name'])
            ->orderByDesc('is_pinned')
            ->latest('id');

        if (! empty($status) && in_array($status, ProductQuestion::statusKeys(), true)) {
            $query->where('status', $status);
        }

        if (! empty($category) && in_array($category, ProductQuestion::categoryKeys(), true)) {
            $query->where('category', $category);
        }

        if ($answered === 'no') {
            $query->unanswered();
        } elseif ($answered === 'yes') {
            $query->answered();
        }

        if ($pinned === '1') {
            $query->pinned();
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('question', 'like', "%{$search}%")
                    ->orWhere('answer', 'like', "%{$search}%")
                    ->orWhere('guest_name', 'like', "%{$search}%")
                    ->orWhere('guest_phone', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('product', function ($pq) use ($search): void {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('sku_master', 'like', "%{$search}%");
                    });
            });
        }

        $questions = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => ProductQuestion::query()->count(),
            'unanswered' => ProductQuestion::query()->unanswered()->count(),
            'published' => ProductQuestion::query()->published()->count(),
            'pinned' => ProductQuestion::query()->pinned()->count(),
            'hidden' => ProductQuestion::query()->hidden()->count(),
        ];

        return view('admin.questions.index', compact(
            'questions',
            'stats',
            'status',
            'category',
            'answered',
            'pinned',
            'search',
        ));
    }

    /**
     * Nhân viên / CSKH trả lời câu hỏi, tùy chọn xuất bản và ghim lên đầu.
     */
    public function answer(Request $request, ProductQuestion $question): RedirectResponse
    {
        $validated = $request->validate([
            'answer' => ['required', 'string', 'max:2000'],
            'publish' => ['nullable', 'boolean'],
            'is_pinned' => ['nullable', 'boolean'],
        ], [
            'answer.required' => 'Vui lòng nhập nội dung trả lời.',
            'answer.max' => 'Nội dung trả lời không được vượt quá 2000 ký tự.',
        ]);

        $wasAnswered = $question->isAnswered();

        $payload = [
            'answer' => trim((string) $validated['answer']),
            'answered_by' => $request->user()?->getKey(),
            'answered_at' => now(),
        ];

        if ($request->has('is_pinned')) {
            $payload['is_pinned'] = $request->boolean('is_pinned');
        }

        if ($request->boolean('publish')) {
            $payload['status'] = ProductQuestion::STATUS_PUBLISHED;
        }

        $question->update($payload);

        if (! $wasAnswered && $question->user_id !== null) {
            $question->loadMissing(['product:id,name,slug', 'user']);
            $question->user?->notify(new ProductQuestionAnsweredNotification($question));
        }

        return back()->with('status', 'Đã lưu câu trả lời CSKH thành công.');
    }

    /**
     * Bật/tắt ghim câu hỏi lên đầu khu vực Hỏi & đáp trên trang sản phẩm.
     */
    public function togglePin(ProductQuestion $question): RedirectResponse
    {
        $newState = ! $question->is_pinned;
        $question->update(['is_pinned' => $newState]);

        $message = $newState
            ? 'Đã ghim câu hỏi lên đầu trang sản phẩm.'
            : 'Đã bỏ ghim câu hỏi.';

        return back()->with('status', $message);
    }

    /**
     * Cập nhật trạng thái hiển thị (Hiển thị / Ẩn / Chờ duyệt).
     */
    public function updateStatus(Request $request, ProductQuestion $question): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(ProductQuestion::statusKeys())],
        ], [
            'status.required' => 'Vui lòng chọn trạng thái hợp lệ.',
            'status.in' => 'Trạng thái không hợp lệ.',
        ]);

        $question->update(['status' => (string) $validated['status']]);

        $statusLabels = [
            ProductQuestion::STATUS_PUBLISHED => 'Đã hiển thị câu hỏi công khai.',
            ProductQuestion::STATUS_HIDDEN => 'Đã ẩn câu hỏi khỏi trang sản phẩm.',
            ProductQuestion::STATUS_PENDING => 'Đã chuyển câu hỏi sang chờ duyệt.',
        ];

        return back()->with('status', $statusLabels[$validated['status']] ?? 'Cập nhật trạng thái thành công.');
    }

    /**
     * Xóa vĩnh viễn câu hỏi.
     */
    public function destroy(ProductQuestion $question): RedirectResponse
    {
        $question->delete();

        return back()->with('status', 'Đã xóa câu hỏi thành công.');
    }
}
