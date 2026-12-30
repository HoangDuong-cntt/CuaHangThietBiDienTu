<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BackInStockSubscription;
use App\Services\BackInStockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BackInStockController extends Controller
{
    public function __construct(
        private readonly BackInStockService $backInStockService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $subscriptions = BackInStockSubscription::query()
            ->with(['product.images', 'variant', 'branch'])
            ->where('user_id', $user->id)
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [BackInStockSubscription::STATUS_PENDING])
            ->latest('id')
            ->paginate(15);

        return view('customer.stock-alerts.index', [
            'subscriptions' => $subscriptions,
            'backInStockService' => $this->backInStockService,
        ]);
    }

    public function destroy(Request $request, BackInStockSubscription $subscription): RedirectResponse|JsonResponse
    {
        if ((int) $subscription->user_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền hủy đăng ký nhận thông báo này.');
        }

        $cancelled = $this->backInStockService->cancelForUser($subscription, $request->user());
        $message = $cancelled
            ? 'Đã hủy theo dõi thông báo có hàng cho sản phẩm này.'
            : 'Đăng ký này không còn ở trạng thái đang chờ.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => $cancelled,
                'message' => $message,
            ], $cancelled ? 200 : 422);
        }

        return back()->with($cancelled ? 'success' : 'error', $message);
    }
}
