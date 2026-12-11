<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\InventoryAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryAlertController extends Controller
{
    public function __construct(
        private readonly InventoryAlertService $inventoryAlertService,
    ) {}

    /**
     * Màn hình trung tâm Cảnh báo tồn kho & Điều phối nhập hàng đa chi nhánh.
     */
    public function index(Request $request): View
    {
        $scope = $request->query('scope') === 'global' ? 'global' : 'branch';
        $branchId = $request->filled('branch_id') ? $request->integer('branch_id') : null;

        $filters = [
            'scope' => $scope,
            'branch_id' => $branchId,
            'severity' => trim((string) $request->query('severity', '')),
            'category_id' => $request->filled('category_id') ? $request->integer('category_id') : null,
            'brand_id' => $request->filled('brand_id') ? $request->integer('brand_id') : null,
            'q' => trim((string) $request->query('q', '')),
            'include_dead_stock' => $request->query('severity') === 'dead_stock',
        ];

        $summary = $this->inventoryAlertService->computeSummary($scope, $branchId);
        $alerts = $this->inventoryAlertService->paginateAlerts($filters, 20);

        $branches = Branch::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_default']);

        $categories = Category::query()->orderBy('name')->get(['id', 'name']);
        $brands = Brand::query()->orderBy('name')->get(['id', 'name']);

        $recentMovements = Schema::hasTable('stock_movements')
            ? StockMovement::query()
                ->with(['branch', 'variant.product', 'user'])
                ->latest('created_at')
                ->limit(12)
                ->get()
            : collect();

        $canMutateInventory = $request->user()?->hasAnyPermission(['manage_branches', 'manage_products']) ?? false;

        return view('admin.inventory.low-stock', [
            'title' => 'Cảnh báo tồn kho & Nhập hàng',
            'summary' => $summary,
            'alerts' => $alerts,
            'filters' => $filters,
            'branches' => $branches,
            'categories' => $categories,
            'brands' => $brands,
            'recentMovements' => $recentMovements,
            'canMutateInventory' => $canMutateInventory,
        ]);
    }

    /**
     * Nhập hàng nhanh cho biến thể tại chi nhánh và ghi lịch sử biến động kho.
     */
    public function restock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity_added' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'branch_id.required' => 'Vui lòng chọn chi nhánh nhập hàng.',
            'quantity_added.required' => 'Vui lòng nhập số lượng nhập thêm.',
            'quantity_added.min' => 'Số lượng nhập thêm phải lớn hơn hoặc bằng 1.',
        ]);

        $branch = Branch::query()->findOrFail((int) $validated['branch_id']);
        $variant = ProductVariant::query()->with('product')->findOrFail((int) $validated['product_variant_id']);

        $movement = $this->inventoryAlertService->restock(
            branch: $branch,
            variant: $variant,
            quantityAdded: (int) $validated['quantity_added'],
            unitCost: isset($validated['unit_cost']) && $validated['unit_cost'] !== '' ? (float) $validated['unit_cost'] : null,
            note: $validated['note'] ?? null,
            actor: $request->user(),
        );

        $productName = $variant->product?->name ?? $variant->sku;

        return back()->with(
            'success',
            "Đã nhập thêm +{$movement->quantity_change} sản phẩm [{$productName} - {$variant->sku}] vào {$branch->name} (tồn mới: {$movement->quantity_after}).",
        );
    }

    /**
     * Cập nhật ngưỡng cảnh báo tồn kho cho chi nhánh hoặc biến thể.
     */
    public function updateThreshold(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [
            'low_stock_threshold.required' => 'Vui lòng nhập ngưỡng cảnh báo tồn kho.',
            'low_stock_threshold.min' => 'Ngưỡng cảnh báo không được âm.',
        ]);

        $branch = ! empty($validated['branch_id'])
            ? Branch::query()->findOrFail((int) $validated['branch_id'])
            : null;
        $variant = ProductVariant::query()->with('product')->findOrFail((int) $validated['product_variant_id']);

        $this->inventoryAlertService->updateThreshold(
            branch: $branch,
            variant: $variant,
            threshold: (int) $validated['low_stock_threshold'],
            actor: $request->user(),
        );

        $targetLabel = $branch ? "tại {$branch->name}" : 'trên toàn hệ thống';

        return back()->with(
            'success',
            "Đã cập nhật ngưỡng cảnh báo cho SKU {$variant->sku} {$targetLabel} thành {$validated['low_stock_threshold']}.",
        );
    }

    /**
     * Xuất phiếu đề xuất nhập hàng định dạng CSV (mở bằng Excel).
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = [
            'scope' => $request->query('scope') === 'global' ? 'global' : 'branch',
            'branch_id' => $request->filled('branch_id') ? $request->integer('branch_id') : null,
            'severity' => trim((string) $request->query('severity', '')),
            'category_id' => $request->filled('category_id') ? $request->integer('category_id') : null,
            'brand_id' => $request->filled('brand_id') ? $request->integer('brand_id') : null,
            'q' => trim((string) $request->query('q', '')),
            'include_dead_stock' => $request->query('severity') === 'dead_stock',
        ];

        return $this->inventoryAlertService->exportCsv($filters);
    }
}
