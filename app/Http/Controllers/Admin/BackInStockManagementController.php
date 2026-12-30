<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BackInStockSubscription;
use App\Models\ProductVariant;
use App\Services\BackInStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BackInStockManagementController extends Controller
{
    public function __construct(
        private readonly BackInStockService $backInStockService,
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        if (! in_array($status, ['all', ...BackInStockSubscription::ALL_STATUSES], true)) {
            $status = 'all';
        }

        $search = trim((string) $request->query('q', ''));

        $pendingCount = BackInStockSubscription::query()
            ->pending()
            ->count();

        $waitingOutOfStockVariantsCount = BackInStockSubscription::query()
            ->join('product_variants', 'product_variants.id', '=', 'back_in_stock_subscriptions.product_variant_id')
            ->where('back_in_stock_subscriptions.status', BackInStockSubscription::STATUS_PENDING)
            ->where('product_variants.stock_quantity', '<=', 0)
            ->distinct('back_in_stock_subscriptions.product_variant_id')
            ->count('back_in_stock_subscriptions.product_variant_id');

        $notifiedCount = BackInStockSubscription::query()
            ->where('status', BackInStockSubscription::STATUS_NOTIFIED)
            ->count();

        $readyToNotifyCount = BackInStockSubscription::query()
            ->join('product_variants', 'product_variants.id', '=', 'back_in_stock_subscriptions.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('back_in_stock_subscriptions.status', BackInStockSubscription::STATUS_PENDING)
            ->where('product_variants.stock_quantity', '>', 0)
            ->where('product_variants.is_active', true)
            ->where('products.is_active', true)
            ->count();

        $topPendingRows = BackInStockSubscription::query()
            ->select([
                'product_variant_id',
                DB::raw('COUNT(*) as pending_count'),
                DB::raw('MAX(created_at) as latest_subscribed_at'),
            ])
            ->where('status', BackInStockSubscription::STATUS_PENDING)
            ->groupBy('product_variant_id')
            ->orderByDesc('pending_count')
            ->limit(10)
            ->get();

        $topVariantMap = ProductVariant::query()
            ->with('product')
            ->whereIn('id', $topPendingRows->pluck('product_variant_id'))
            ->get()
            ->keyBy('id');

        $topVariants = $topPendingRows
            ->map(function ($row) use ($topVariantMap): ?array {
                $variant = $topVariantMap->get((int) $row->product_variant_id);
                if ($variant === null || $variant->product === null) {
                    return null;
                }

                return [
                    'variant' => $variant,
                    'product' => $variant->product,
                    'variant_label' => $this->backInStockService->formatVariantLabel($variant),
                    'pending_count' => (int) $row->pending_count,
                    'latest_subscribed_at' => $row->latest_subscribed_at,
                ];
            })
            ->filter()
            ->values();

        $subscriptionsQuery = BackInStockSubscription::query()
            ->with(['product', 'variant', 'user', 'branch'])
            ->latest('id');

        if ($status !== 'all') {
            $subscriptionsQuery->where('status', $status);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $subscriptionsQuery->where(function ($q) use ($like): void {
                $q->where('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhereHas('product', static fn ($pq) => $pq->where('name', 'like', $like))
                    ->orWhereHas('variant', static fn ($vq) => $vq->where('sku', 'like', $like));
            });
        }

        $subscriptions = $subscriptionsQuery->paginate(20)->withQueryString();

        return view('admin.inventory.back-in-stock', [
            'stats' => [
                'pending' => $pendingCount,
                'waiting_variants' => $waitingOutOfStockVariantsCount,
                'notified' => $notifiedCount,
                'ready_to_notify' => $readyToNotifyCount,
            ],
            'topVariants' => $topVariants,
            'subscriptions' => $subscriptions,
            'filters' => [
                'status' => $status,
                'q' => $search,
            ],
            'backInStockService' => $this->backInStockService,
        ]);
    }

    public function notifyVariant(ProductVariant $variant): RedirectResponse
    {
        $variant->loadMissing('product');

        if ((int) $variant->stock_quantity <= 0) {
            return back()->with('error', 'Biến thể này hiện vẫn đang hết hàng (tồn kho = 0), chưa thể gửi thông báo có hàng.');
        }

        if ($variant->product === null || ! $variant->product->is_active || ! $variant->is_active) {
            return back()->with('error', 'Sản phẩm hoặc biến thể này hiện đang tạm ẩn, không thể gửi thông báo.');
        }

        $sent = $this->backInStockService->notifyForVariant($variant);

        if ($sent === 0) {
            return back()->with('status', 'Không có lượt đăng ký đang chờ nào cần gửi cho biến thể này.');
        }

        return back()->with('success', "Đã xếp hàng gửi thông báo có hàng lại cho {$sent} khách hàng đang chờ ({$variant->sku}).");
    }

    public function cancel(BackInStockSubscription $subscription): RedirectResponse
    {
        $cancelled = $this->backInStockService->cancelByAdmin($subscription);

        if (! $cancelled) {
            return back()->with('error', 'Chỉ có thể hủy các lượt đăng ký đang ở trạng thái chờ có hàng.');
        }

        return back()->with('success', 'Đã hủy lượt đăng ký nhận thông báo có hàng.');
    }
}
