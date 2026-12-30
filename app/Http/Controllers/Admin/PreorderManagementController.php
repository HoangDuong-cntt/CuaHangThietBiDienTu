<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductPreorder;
use App\Services\PreorderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PreorderManagementController extends Controller
{
    public function __construct(
        private readonly PreorderService $preorderService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = trim((string) $request->query('status', ''));
        $productFilter = $request->filled('product_id') ? (int) $request->query('product_id') : null;
        $search = trim((string) $request->query('q', ''));

        $preorderProducts = Product::query()
            ->where('is_preorder_enabled', true)
            ->with([
                'brand',
                'variants' => fn ($q) => $q->where('is_active', true)->orderBy('id'),
            ])
            ->withCount([
                'preorders as reserved_count' => fn ($q) => $q->where('status', ProductPreorder::STATUS_RESERVED),
                'preorders as notified_count' => fn ($q) => $q->where('status', ProductPreorder::STATUS_NOTIFIED),
                'preorders as converted_count' => fn ($q) => $q->where('status', ProductPreorder::STATUS_CONVERTED),
            ])
            ->withSum(
                ['preorders as reserved_units_sum' => fn ($q) => $q->whereIn('status', ProductPreorder::ACTIVE_SLOT_STATUSES)],
                'quantity',
            )
            ->orderByRaw('CASE WHEN preorder_arrived_at IS NULL THEN 0 WHEN preorder_public_sale_at > ? THEN 1 ELSE 2 END', [now()])
            ->orderByDesc('id')
            ->get();

        $preorders = ProductPreorder::query()
            ->with(['product', 'variant', 'user', 'preferredBranch', 'convertedOrder'])
            ->when($statusFilter !== '', static fn ($q) => $q->where('status', $statusFilter))
            ->when($productFilter !== null, static fn ($q) => $q->where('product_id', $productFilter))
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('preorder_code', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%")
                        ->orWhere('customer_email', 'like', "%{$search}%")
                        ->orWhereHas('product', static fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $statusCounts = [
            'all' => ProductPreorder::query()->count(),
            'reserved' => ProductPreorder::query()->where('status', ProductPreorder::STATUS_RESERVED)->count(),
            'notified' => ProductPreorder::query()->where('status', ProductPreorder::STATUS_NOTIFIED)->count(),
            'converted' => ProductPreorder::query()->where('status', ProductPreorder::STATUS_CONVERTED)->count(),
            'expired' => ProductPreorder::query()->where('status', ProductPreorder::STATUS_EXPIRED)->count(),
            'cancelled' => ProductPreorder::query()->where('status', ProductPreorder::STATUS_CANCELLED)->count(),
        ];

        $branches = Branch::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return view('admin.preorders.index', [
            'preorderProducts' => $preorderProducts,
            'preorders' => $preorders,
            'statusCounts' => $statusCounts,
            'statusFilter' => $statusFilter,
            'productFilter' => $productFilter,
            'search' => $search,
            'branches' => $branches,
        ]);
    }

    /**
     * Xác nhận sản phẩm đã nhập về chính thức -> nhập kho nhanh (nếu có) + mở bán ưu tiên 24h + gửi thông báo toàn bộ khách đặt trước.
     */
    public function markArrived(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'priority_hours' => ['nullable', 'integer', 'min:1', 'max:168'],
            'restock_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'restock' => ['nullable', 'array'],
            'restock.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $restocks = [];
        foreach (($validated['restock'] ?? []) as $variantId => $qty) {
            if ((int) $qty > 0) {
                $restocks[(int) $variantId] = (int) $qty;
            }
        }

        $result = $this->preorderService->markProductArrivedAndNotify(
            product: $product,
            priorityHours: isset($validated['priority_hours']) ? (int) $validated['priority_hours'] : null,
            restockBranchId: isset($validated['restock_branch_id']) ? (int) $validated['restock_branch_id'] : null,
            variantRestocks: $restocks,
            actor: $request->user(),
        );

        return back()->with(
            'success',
            sprintf(
                'Đã xác nhận [%s] nhập về chính thức (tồn kho: %d) và gửi thông báo mở bán ưu tiên %d giờ tới %d khách hàng đặt trước. Mở bán đại trà lúc %s.',
                $product->name,
                $result['total_stock'],
                $result['priority_hours'],
                $result['notified_count'],
                $result['public_sale_at']->format('H:i d/m/Y'),
            ),
        );
    }

    /**
     * Mở bán đại trà ngay lập tức (kết thúc sớm cửa sổ ưu tiên 24h).
     */
    public function openPublicSale(Product $product): RedirectResponse
    {
        $expiredCount = $this->preorderService->openPublicSaleNow($product);

        return back()->with(
            'success',
            "Đã mở bán đại trà ngay cho [{$product->name}]. {$expiredCount} suất ưu tiên chưa xác nhận đã chuyển sang hết hạn.",
        );
    }

    /**
     * Gửi lại email + thông báo hàng về cho một suất đặt trước cụ thể.
     */
    public function resendNotification(ProductPreorder $preorder): RedirectResponse
    {
        if (! in_array($preorder->status, [ProductPreorder::STATUS_NOTIFIED, ProductPreorder::STATUS_RESERVED], true)) {
            return back()->with('error', 'Chỉ có thể gửi thông báo mua ưu tiên cho phiếu đang chờ hoặc đã báo hàng về.');
        }

        $preorder->loadMissing('product');
        if ($preorder->product?->preorder_arrived_at === null) {
            return back()->with('error', 'Sản phẩm chưa được xác nhận nhập về chính thức.');
        }

        if ($preorder->status === ProductPreorder::STATUS_RESERVED) {
            $preorder->forceFill([
                'status' => ProductPreorder::STATUS_NOTIFIED,
                'notified_at' => now(),
                'priority_expires_at' => $preorder->product->preorder_public_sale_at ?? now()->addHours($preorder->product->preorderPriorityHours()),
            ])->save();
        }

        $this->preorderService->dispatchArrivalNotification($preorder);

        return back()->with('success', "Đã gửi thông báo mở bán ưu tiên tới {$preorder->customer_email} (mã {$preorder->preorder_code}).");
    }

    public function cancel(Request $request, ProductPreorder $preorder): RedirectResponse
    {
        $validated = $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->preorderService->cancelPreorder(
            $preorder,
            $validated['cancel_reason'] ?? 'Quản trị viên hủy suất đặt trước.',
        );

        return back()->with('success', "Đã hủy suất đặt trước {$preorder->preorder_code}.");
    }

    public function updateNote(Request $request, ProductPreorder $preorder): RedirectResponse
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $preorder->forceFill([
            'admin_note' => filled($validated['admin_note'] ?? null) ? trim((string) $validated['admin_note']) : null,
        ])->save();

        return back()->with('success', "Đã lưu ghi chú cho suất {$preorder->preorder_code}.");
    }
}
