<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\LowStockAlertNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryAlertService
{
    public const SUMMARY_CACHE_KEY = 'inventory.alerts.summary.v1';

    public const DEAD_STOCK_DAYS = 60;

    public const TARGET_COVER_DAYS = 14;

    public function __construct(
        private readonly AtomicStockService $atomicStockService,
    ) {}

    /**
     * Xóa cache thống kê cảnh báo tồn kho.
     */
    public function clearCache(): void
    {
        Cache::forget(self::SUMMARY_CACHE_KEY);
    }

    /**
     * Tổng hợp nhanh số lượng cảnh báo toàn chuỗi (dùng cho Badge Sidebar & Dashboard).
     *
     * @return array{out_of_stock: int, critical: int, low: int, dead_stock: int, total_actionable: int}
     */
    public function getCachedSummary(): array
    {
        return Cache::remember(self::SUMMARY_CACHE_KEY, 60, fn (): array => $this->computeSummary('branch', null));
    }

    /**
     * Tính thống kê cảnh báo theo chế độ (branch/global) và bộ lọc chi nhánh.
     *
     * @return array{out_of_stock: int, critical: int, low: int, dead_stock: int, total_actionable: int}
     */
    public function computeSummary(string $scope = 'branch', ?int $branchId = null): array
    {
        $rows = $this->collectAlertRows([
            'scope' => $scope,
            'branch_id' => $branchId,
            'include_dead_stock' => true,
        ]);

        $outOfStock = $rows->where('severity', 'out_of_stock')->count();
        $critical = $rows->where('severity', 'critical')->count();
        $low = $rows->where('severity', 'low')->count();
        $deadStock = $rows->where('severity', 'dead_stock')->count();

        return [
            'out_of_stock' => $outOfStock,
            'critical' => $critical,
            'low' => $low,
            'dead_stock' => $deadStock,
            'total_actionable' => $outOfStock + $critical + $low,
        ];
    }

    /**
     * Trả về danh sách phân trang các dòng cảnh báo tồn kho đã làm giàu dữ liệu dự báo.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginateAlerts(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $rows = $this->collectAlertRows($filters);
        $page = max(1, (int) ($filters['page'] ?? request()->integer('page', 1)));
        $items = $rows->forPage($page, $perPage)->values();

        return new LengthAwarePaginator(
            $items,
            $rows->count(),
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ],
        );
    }

    /**
     * Lấy top N mặt hàng cần nhập gấp nhất cho Widget Dashboard.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getUrgentItems(int $limit = 5): Collection
    {
        return $this->collectAlertRows([
            'scope' => 'branch',
            'include_dead_stock' => false,
        ])->take($limit)->values();
    }

    /**
     * Nhập hàng nhanh cho biến thể tại chi nhánh cụ thể và lưu lịch sử biến động kho.
     */
    public function restock(
        Branch $branch,
        ProductVariant $variant,
        int $quantityAdded,
        ?float $unitCost,
        ?string $note,
        User $actor,
    ): StockMovement {
        $movement = DB::transaction(function () use ($branch, $variant, $quantityAdded, $unitCost, $note, $actor): StockMovement {
            $inventory = BranchInventory::query()
                ->where('branch_id', $branch->id)
                ->where('product_variant_id', $variant->id)
                ->lockForUpdate()
                ->first();

            if ($inventory === null) {
                $inventory = BranchInventory::query()->create([
                    'branch_id' => $branch->id,
                    'product_variant_id' => $variant->id,
                    'stock_quantity' => 0,
                    'low_stock_threshold' => max(0, (int) ($variant->low_stock_threshold ?? 5)),
                ]);
            }

            $before = (int) $inventory->stock_quantity;
            $after = $before + $quantityAdded;

            $inventory->forceFill(['stock_quantity' => $after])->save();

            $lockedVariant = ProductVariant::query()->lockForUpdate()->findOrFail($variant->id);
            $lockedVariant->syncTotalStockQuantity();

            return StockMovement::query()->create([
                'branch_id' => $branch->id,
                'product_variant_id' => $variant->id,
                'user_id' => $actor->id,
                'type' => StockMovement::TYPE_RESTOCK,
                'quantity_before' => $before,
                'quantity_change' => $quantityAdded,
                'quantity_after' => $after,
                'unit_cost' => $unitCost,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : 'Nhập hàng bổ sung nhanh',
                'created_at' => now(),
            ]);
        });

        $this->atomicStockService->invalidateBranchVariants((int) $branch->id, [(int) $variant->id]);
        $this->atomicStockService->invalidateVariants([(int) $variant->id]);
        $this->clearCache();

        return $movement;
    }

    /**
     * Cập nhật ngưỡng cảnh báo tồn kho (theo chi nhánh hoặc biến thể) và ghi lịch sử.
     */
    public function updateThreshold(
        ?Branch $branch,
        ProductVariant $variant,
        int $threshold,
        User $actor,
    ): void {
        DB::transaction(function () use ($branch, $variant, $threshold, $actor): void {
            if ($branch !== null) {
                $inventory = BranchInventory::query()
                    ->where('branch_id', $branch->id)
                    ->where('product_variant_id', $variant->id)
                    ->lockForUpdate()
                    ->first();

                if ($inventory === null) {
                    $inventory = BranchInventory::query()->create([
                        'branch_id' => $branch->id,
                        'product_variant_id' => $variant->id,
                        'stock_quantity' => 0,
                        'low_stock_threshold' => $threshold,
                    ]);
                    $before = 0;
                } else {
                    $before = (int) $inventory->low_stock_threshold;
                    $inventory->forceFill(['low_stock_threshold' => $threshold])->save();
                }

                $currentStock = (int) $inventory->stock_quantity;
            } else {
                $lockedVariant = ProductVariant::query()->lockForUpdate()->findOrFail($variant->id);
                $before = (int) $lockedVariant->low_stock_threshold;
                $lockedVariant->forceFill(['low_stock_threshold' => $threshold])->save();
                $currentStock = (int) $lockedVariant->stock_quantity;
            }

            if (Schema::hasTable('stock_movements')) {
                StockMovement::query()->create([
                    'branch_id' => $branch?->id,
                    'product_variant_id' => $variant->id,
                    'user_id' => $actor->id,
                    'type' => StockMovement::TYPE_THRESHOLD,
                    'quantity_before' => $currentStock,
                    'quantity_change' => 0,
                    'quantity_after' => $currentStock,
                    'note' => "Cập nhật ngưỡng cảnh báo từ {$before} thành {$threshold}",
                    'created_at' => now(),
                ]);
            }
        });

        $this->clearCache();
    }

    /**
     * Xuất phiếu đề xuất nhập hàng định dạng CSV UTF-8 BOM (mở thẳng bằng Excel không lỗi font).
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(array $filters): StreamedResponse
    {
        $rows = $this->collectAlertRows($filters);
        $filename = 'de-xuat-nhap-hang-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM để Excel hiển thị đúng tiếng Việt
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Mức độ',
                'Chi nhánh',
                'Sản phẩm',
                'Biến thể',
                'SKU',
                'Tồn hiện tại',
                'Ngưỡng cảnh báo',
                'Đã bán 30 ngày',
                'Dự báo còn (ngày)',
                'SL đề xuất nhập',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['severity_label'],
                    $row['branch_name'],
                    $row['product_name'],
                    $row['variant_label'],
                    $row['sku'],
                    $row['stock_quantity'],
                    $row['threshold'],
                    $row['sold_30d'],
                    $row['days_of_supply'] !== null ? $row['days_of_supply'] : 'Chưa có dữ liệu',
                    $row['suggested_reorder_qty'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Gửi thông báo nội bộ cho Admin & Nhân viên có quyền view_inventory khi tồn kho chạm ngưỡng hoặc chạm 0.
     */
    public function notifyThresholdCrossed(
        Branch $branch,
        ProductVariant $variant,
        int $beforeQty,
        int $afterQty,
        int $threshold,
    ): void {
        $this->clearCache();

        $crossedThreshold = $beforeQty > $threshold && $afterQty <= $threshold;
        $hitZero = $beforeQty > 0 && $afterQty <= 0;

        if (! $crossedThreshold && ! $hitZero) {
            return;
        }

        if (! Schema::hasTable('notifications')) {
            return;
        }

        $variant->loadMissing('product');

        $recipients = User::query()
            ->where('is_active', true)
            ->whereIn('role', ['admin', 'staff'])
            ->with('roleModel.permissions')
            ->get()
            ->filter(static fn (User $user): bool => $user->hasPermission('view_inventory'));

        if ($recipients->isEmpty()) {
            return;
        }

        $severity = $afterQty <= 0 ? 'out_of_stock' : ($afterQty <= max(1, (int) ceil($threshold * 0.4)) ? 'critical' : 'low');
        $variantLabel = $this->formatVariantLabel($variant);

        Notification::send($recipients, new LowStockAlertNotification(
            severity: $severity,
            productName: $variant->product?->name ?? 'Sản phẩm #'.$variant->product_id,
            variantLabel: $variantLabel,
            sku: (string) $variant->sku,
            branchName: $branch->name,
            branchId: (int) $branch->id,
            stockQuantity: max(0, $afterQty),
            threshold: $threshold,
        ));
    }

    /**
     * Thu thập và chấm điểm toàn bộ dòng cảnh báo theo bộ lọc.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function collectAlertRows(array $filters): Collection
    {
        $scope = ($filters['scope'] ?? 'branch') === 'global' ? 'global' : 'branch';
        $branchId = isset($filters['branch_id']) && $filters['branch_id'] !== '' ? (int) $filters['branch_id'] : null;
        $categoryId = isset($filters['category_id']) && $filters['category_id'] !== '' ? (int) $filters['category_id'] : null;
        $brandId = isset($filters['brand_id']) && $filters['brand_id'] !== '' ? (int) $filters['brand_id'] : null;
        $severityFilter = trim((string) ($filters['severity'] ?? ''));
        $keyword = trim((string) ($filters['q'] ?? ''));
        $includeDeadStock = (bool) ($filters['include_dead_stock'] ?? ($severityFilter === 'dead_stock'));

        $salesMap = $this->salesLast30DaysMap($scope === 'branch');
        $deadStockCutoff = now()->subDays(self::DEAD_STOCK_DAYS);

        $rows = collect();

        if ($scope === 'branch' && Schema::hasTable('branch_inventories')) {
            $query = BranchInventory::query()
                ->with(['branch', 'variant.product.category', 'variant.product.brand'])
                ->whereHas('branch', static fn ($q) => $q->where('is_active', true))
                ->whereHas('variant', static function ($q) use ($categoryId, $brandId, $keyword): void {
                    $q->where('is_active', true)
                        ->whereHas('product', static function ($pq) use ($categoryId, $brandId): void {
                            $pq->where('is_active', true);
                            if ($categoryId !== null) {
                                $pq->where('category_id', $categoryId);
                            }
                            if ($brandId !== null) {
                                $pq->where('brand_id', $brandId);
                            }
                        });

                    if ($keyword !== '') {
                        $q->where(static function ($sq) use ($keyword): void {
                            $sq->where('sku', 'like', "%{$keyword}%")
                                ->orWhereHas('product', static fn ($pq) => $pq->where('name', 'like', "%{$keyword}%"));
                        });
                    }
                });

            if ($branchId !== null) {
                $query->where('branch_id', $branchId);
            }

            foreach ($query->get() as $inv) {
                $variant = $inv->variant;
                $branch = $inv->branch;

                if ($variant === null || $branch === null || $variant->product === null) {
                    continue;
                }

                $sold30d = (int) ($salesMap[$branch->id.':'.$variant->id] ?? 0);
                $row = $this->evaluateRow(
                    scope: 'branch',
                    branchId: (int) $branch->id,
                    branchName: $branch->name,
                    variant: $variant,
                    stockQty: (int) $inv->stock_quantity,
                    threshold: (int) $inv->low_stock_threshold,
                    sold30d: $sold30d,
                    deadStockCutoff: $deadStockCutoff,
                    includeDeadStock: $includeDeadStock,
                );

                if ($row !== null) {
                    $rows->push($row);
                }
            }
        } else {
            $query = ProductVariant::query()
                ->with(['product.category', 'product.brand'])
                ->where('is_active', true)
                ->whereHas('product', static function ($pq) use ($categoryId, $brandId): void {
                    $pq->where('is_active', true);
                    if ($categoryId !== null) {
                        $pq->where('category_id', $categoryId);
                    }
                    if ($brandId !== null) {
                        $pq->where('brand_id', $brandId);
                    }
                });

            if ($keyword !== '') {
                $query->where(static function ($sq) use ($keyword): void {
                    $sq->where('sku', 'like', "%{$keyword}%")
                        ->orWhereHas('product', static fn ($pq) => $pq->where('name', 'like', "%{$keyword}%"));
                });
            }

            foreach ($query->get() as $variant) {
                if ($variant->product === null) {
                    continue;
                }

                $sold30d = (int) ($salesMap[(string) $variant->id] ?? 0);
                $row = $this->evaluateRow(
                    scope: 'global',
                    branchId: null,
                    branchName: 'Toàn hệ thống',
                    variant: $variant,
                    stockQty: (int) $variant->stock_quantity,
                    threshold: (int) $variant->low_stock_threshold,
                    sold30d: $sold30d,
                    deadStockCutoff: $deadStockCutoff,
                    includeDeadStock: $includeDeadStock,
                );

                if ($row !== null) {
                    $rows->push($row);
                }
            }
        }

        if ($severityFilter !== '') {
            $rows = $rows->where('severity', $severityFilter);
        } elseif (! $includeDeadStock) {
            $rows = $rows->where('severity', '!=', 'dead_stock');
        }

        return $rows->sortBy([
            ['severity_rank', 'asc'],
            ['days_of_supply_sort', 'asc'],
            ['stock_quantity', 'asc'],
            ['sold_30d', 'desc'],
        ])->values();
    }

    /**
     * Đánh giá mức độ cảnh báo, dự báo ngày hết hàng & số lượng đề xuất nhập cho 1 dòng.
     *
     * @return array<string, mixed>|null
     */
    private function evaluateRow(
        string $scope,
        ?int $branchId,
        string $branchName,
        ProductVariant $variant,
        int $stockQty,
        int $threshold,
        int $sold30d,
        Carbon $deadStockCutoff,
        bool $includeDeadStock,
    ): ?array {
        $dailyVelocity = $sold30d > 0 ? round($sold30d / 30, 2) : 0.0;
        $daysOfSupply = $dailyVelocity > 0 ? (int) floor($stockQty / $dailyVelocity) : null;

        $isOutOfStock = $stockQty <= 0;
        $criticalCap = max(1, (int) ceil($threshold * 0.4));
        $isBelowThreshold = $stockQty <= $threshold;
        $isCritical = ! $isOutOfStock && ($stockQty <= $criticalCap || ($isBelowThreshold && $daysOfSupply !== null && $daysOfSupply <= 3));

        $severity = null;
        $severityRank = 99;
        $severityLabel = '';

        if ($isOutOfStock) {
            $severity = 'out_of_stock';
            $severityRank = 1;
            $severityLabel = 'Hết hàng';
        } elseif ($isCritical && $isBelowThreshold) {
            $severity = 'critical';
            $severityRank = 2;
            $severityLabel = 'Nguy cấp';
        } elseif ($isBelowThreshold) {
            $severity = 'low';
            $severityRank = 3;
            $severityLabel = 'Sắp hết';
        } elseif (
            $includeDeadStock
            && $stockQty > $threshold
            && $sold30d === 0
            && ($variant->last_sold_at === null || $variant->last_sold_at->lt($deadStockCutoff))
        ) {
            $severity = 'dead_stock';
            $severityRank = 4;
            $severityLabel = 'Tồn chậm (>60 ngày)';
        }

        if ($severity === null) {
            return null;
        }

        $targetFromVelocity = (int) ceil($dailyVelocity * self::TARGET_COVER_DAYS);
        $targetStock = max($threshold * 2, $targetFromVelocity, 5);
        $suggestedReorderQty = $severity === 'dead_stock' ? 0 : max(0, $targetStock - $stockQty);

        $stockPercent = $threshold > 0
            ? min(100, (int) round(($stockQty / $threshold) * 100))
            : ($stockQty > 0 ? 100 : 0);

        return [
            'scope' => $scope,
            'branch_id' => $branchId,
            'branch_name' => $branchName,
            'variant_id' => (int) $variant->id,
            'product_id' => (int) $variant->product_id,
            'product_name' => (string) $variant->product->name,
            'category_name' => (string) ($variant->product->category?->name ?? 'Chưa phân loại'),
            'brand_name' => (string) ($variant->product->brand?->name ?? ''),
            'variant_label' => $this->formatVariantLabel($variant),
            'sku' => (string) $variant->sku,
            'price' => (float) $variant->current_price,
            'stock_quantity' => $stockQty,
            'threshold' => $threshold,
            'stock_percent' => $stockPercent,
            'sold_30d' => $sold30d,
            'daily_velocity' => $dailyVelocity,
            'days_of_supply' => $daysOfSupply,
            'days_of_supply_sort' => $daysOfSupply ?? 999999,
            'suggested_reorder_qty' => $suggestedReorderQty,
            'last_sold_at' => $variant->last_sold_at,
            'severity' => $severity,
            'severity_rank' => $severityRank,
            'severity_label' => $severityLabel,
        ];
    }

    /**
     * Map số lượng đã bán trong 30 ngày gần nhất (loại trừ đơn đã hủy).
     *
     * @return array<string, int>
     */
    private function salesLast30DaysMap(bool $byBranch): array
    {
        $since = now()->subDays(30);

        $query = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', 'cancelled')
            ->where('orders.created_at', '>=', $since);

        if ($byBranch) {
            $rows = $query
                ->selectRaw('orders.branch_id, order_items.product_variant_id, SUM(order_items.quantity) as total_qty')
                ->whereNotNull('orders.branch_id')
                ->groupBy('orders.branch_id', 'order_items.product_variant_id')
                ->get();

            $map = [];
            foreach ($rows as $row) {
                $map[$row->branch_id.':'.$row->product_variant_id] = (int) $row->total_qty;
            }

            return $map;
        }

        $rows = $query
            ->selectRaw('order_items.product_variant_id, SUM(order_items.quantity) as total_qty')
            ->groupBy('order_items.product_variant_id')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row->product_variant_id] = (int) $row->total_qty;
        }

        return $map;
    }

    private function formatVariantLabel(ProductVariant $variant): string
    {
        return collect([$variant->color_name, $variant->ram, $variant->storage])
            ->filter(static fn ($v): bool => is_string($v) && trim($v) !== '')
            ->implode(' / ');
    }
}
