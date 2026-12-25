<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Coupon;
use App\Models\LoyaltyPointTransaction;
use App\Models\MarketingCampaign;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturnRequest;
use App\Models\Permission;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\StockMovement;
use App\Models\StudentVerification;
use App\Models\TradeInRequest;
use App\Models\UsedDeviceUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardReportService
{
    /**
     * @var array<string, string>
     */
    public const PRESETS = [
        'today' => 'Hôm nay',
        '7d' => '7 ngày',
        '30d' => '30 ngày',
        'month' => 'Tháng này',
        'quarter' => 'Quý này',
        'year' => 'Năm nay',
        'all' => 'Toàn bộ',
        'custom' => 'Tùy chọn',
    ];

    /**
     * @var array<string, array{label: string, color: string, badge: string}>
     */
    private const ORDER_STATUS_META = [
        'pending' => ['label' => 'Chờ xác nhận', 'color' => '#f59e0b', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
        'confirmed' => ['label' => 'Đã xác nhận', 'color' => '#3b82f6', 'badge' => 'bg-blue-50 text-blue-700 border-blue-200'],
        'processing' => ['label' => 'Đang xử lý', 'color' => '#6366f1', 'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
        'shipping' => ['label' => 'Đang giao hàng', 'color' => '#0ea5e9', 'badge' => 'bg-sky-50 text-sky-700 border-sky-200'],
        'delivered' => ['label' => 'Đã giao hàng', 'color' => '#14b8a6', 'badge' => 'bg-teal-50 text-teal-700 border-teal-200'],
        'completed' => ['label' => 'Hoàn thành', 'color' => '#10b981', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'cancelled' => ['label' => 'Đã hủy', 'color' => '#ef4444', 'badge' => 'bg-rose-50 text-rose-700 border-rose-200'],
        'returned' => ['label' => 'Hoàn trả', 'color' => '#f97316', 'badge' => 'bg-orange-50 text-orange-700 border-orange-200'],
        'refunded' => ['label' => 'Đã hoàn tiền', 'color' => '#ec4899', 'badge' => 'bg-pink-50 text-pink-700 border-pink-200'],
    ];

    /**
     * @var array<string, string>
     */
    private const PAYMENT_METHOD_LABELS = [
        'cod' => 'COD (Thu hộ)',
        'vnpay' => 'VNPay',
        'momo' => 'Ví MoMo',
        'paypal' => 'PayPal',
        'sepay' => 'VietQR (SePay)',
        'vietqr' => 'VietQR',
        'bank_transfer' => 'Chuyển khoản',
    ];

    /**
     * @var list<string>
     */
    private const EXCLUDED_REVENUE_STATUSES = ['cancelled', 'returned', 'refunded'];

    /**
     * @var list<string>
     */
    private const COMPLETED_ORDER_STATUSES = ['delivered', 'completed'];

    /**
     * @var list<string>
     */
    private const IN_PROGRESS_ORDER_STATUSES = ['pending', 'confirmed', 'processing', 'shipping'];

    /**
     * Chuẩn hóa bộ lọc thời gian và chi nhánh từ request.
     *
     * @return array{
     *     preset: string,
     *     preset_label: string,
     *     from: Carbon,
     *     to: Carbon,
     *     prev_from: Carbon,
     *     prev_to: Carbon,
     *     date_from: string,
     *     date_to: string,
     *     branch_id: ?int,
     *     branch_name: string,
     *     period_label: string
     * }
     */
    public function resolveFilters(Request $request): array
    {
        $now = now();
        $preset = (string) $request->query('preset', 'quarter');
        if (! array_key_exists($preset, self::PRESETS)) {
            $preset = 'quarter';
        }

        $rawFrom = trim((string) $request->query('date_from', ''));
        $rawTo = trim((string) $request->query('date_to', ''));

        if ($preset === 'custom' && $rawFrom !== '' && $rawTo !== '') {
            try {
                $from = Carbon::parse($rawFrom)->startOfDay();
                $to = Carbon::parse($rawTo)->endOfDay();
                if ($from->greaterThan($to)) {
                    [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
                }
            } catch (\Throwable) {
                $preset = 'quarter';
                $from = $now->copy()->firstOfQuarter()->startOfDay();
                $to = $now->copy()->endOfDay();
            }
        } elseif ($preset === 'all') {
            $earliestOrderAt = Order::query()->min('created_at');
            $from = $earliestOrderAt
                ? Carbon::parse((string) $earliestOrderAt)->startOfDay()
                : $now->copy()->startOfYear();
            $to = $now->copy()->endOfDay();
        } else {
            [$from, $to] = match ($preset) {
                'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
                '7d' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
                '30d' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
                'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
                'year' => [$now->copy()->startOfYear(), $now->copy()->endOfDay()],
                default => [$now->copy()->firstOfQuarter()->startOfDay(), $now->copy()->endOfDay()],
            };
        }

        $spanSeconds = max(86399, (int) $from->diffInSeconds($to));
        $prevTo = $from->copy()->subSecond();
        $prevFrom = $prevTo->copy()->subSeconds($spanSeconds);

        $branchId = $request->filled('branch_id') ? (int) $request->query('branch_id') : null;
        $branch = $branchId ? Branch::query()->find($branchId) : null;
        if (! $branch) {
            $branchId = null;
        }

        $agingDays = (int) $request->query('aging_days', 60);
        if (! in_array($agingDays, [30, 60, 90], true)) {
            $agingDays = 60;
        }

        return [
            'preset' => $preset,
            'preset_label' => self::PRESETS[$preset],
            'from' => $from,
            'to' => $to,
            'prev_from' => $prevFrom,
            'prev_to' => $prevTo,
            'date_from' => $from->toDateString(),
            'date_to' => $to->toDateString(),
            'branch_id' => $branchId,
            'branch_name' => $branch?->name ?? 'Tất cả chi nhánh',
            'aging_days' => $agingDays,
            'period_label' => $preset === 'all'
                ? 'Toàn bộ lịch sử (từ '.$from->format('d/m/Y').')'
                : $from->format('d/m/Y').' – '.$to->format('d/m/Y'),
        ];
    }

    /**
     * Tổng hợp toàn bộ dữ liệu báo cáo cho 5 tầng Dashboard.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildReport(array $filters): array
    {
        /** @var Carbon $from */
        $from = $filters['from'];
        /** @var Carbon $to */
        $to = $filters['to'];
        /** @var Carbon $prevFrom */
        $prevFrom = $filters['prev_from'];
        /** @var Carbon $prevTo */
        $prevTo = $filters['prev_to'];
        /** @var ?int $branchId */
        $branchId = $filters['branch_id'];
        $isAllTime = $filters['preset'] === 'all';

        $currentOrders = $this->fetchOrdersInRange($from, $to, $branchId);
        $previousOrders = $isAllTime ? collect() : $this->fetchOrdersInRange($prevFrom, $prevTo, $branchId);

        $currentMetrics = $this->summarizeOrders($currentOrders, $from, $to, $branchId);
        $previousMetrics = $isAllTime
            ? $this->emptyOrderSummary()
            : $this->summarizeOrders($previousOrders, $prevFrom, $prevTo, $branchId);

        $newCustomers = User::query()
            ->where('role', 'customer')
            ->whereBetween('created_at', [$from, $to])
            ->count();
        $prevNewCustomers = $isAllTime
            ? 0
            : User::query()
                ->where('role', 'customer')
                ->whereBetween('created_at', [$prevFrom, $prevTo])
                ->count();

        $repeatRate = $this->calculateRepeatCustomerRate($currentOrders);
        $verifiedStudents = StudentVerification::query()->currentlyActive()->count();
        $verifiedFreshmen = StudentVerification::query()
            ->currentlyActive()
            ->where('student_type', StudentVerification::TYPE_FRESHMAN)
            ->count();

        $warrantyClaimsInPeriod = ServiceRequest::query()
            ->where('service_type', 'warranty')
            ->whereBetween('created_at', [$from, $to])
            ->when($branchId !== null, static fn (Builder $q): Builder => $q->where('branch_id', $branchId))
            ->count();

        $kpis = [
            'net_revenue' => [
                'value' => $currentMetrics['net_revenue'],
                'previous' => $previousMetrics['net_revenue'],
                'delta' => $isAllTime ? null : $this->percentDelta($currentMetrics['net_revenue'], $previousMetrics['net_revenue']),
                'gross_revenue' => $currentMetrics['gross_revenue'],
                'refunded_amount' => $currentMetrics['refunded_amount'],
                'pending_cod_revenue' => $currentMetrics['pending_cod_revenue'],
                'pending_cod_count' => $currentMetrics['pending_cod_count'],
            ],
            'orders' => [
                'total' => $currentMetrics['total_orders'],
                'previous' => $previousMetrics['total_orders'],
                'delta' => $isAllTime ? null : $this->percentDelta($currentMetrics['total_orders'], $previousMetrics['total_orders']),
                'completed' => $currentMetrics['completed_orders'],
                'in_progress' => $currentMetrics['in_progress_orders'],
                'cancelled' => $currentMetrics['cancelled_orders'],
                'cancelled_value' => $currentMetrics['cancelled_value'],
                'completion_rate' => $currentMetrics['total_orders'] > 0
                    ? round(($currentMetrics['completed_orders'] / $currentMetrics['total_orders']) * 100, 1)
                    : 0.0,
                'cancel_rate' => $currentMetrics['total_orders'] > 0
                    ? round(($currentMetrics['cancelled_orders'] / $currentMetrics['total_orders']) * 100, 1)
                    : 0.0,
            ],
            'aov' => [
                'value' => $currentMetrics['aov'],
                'previous' => $previousMetrics['aov'],
                'delta' => $isAllTime ? null : $this->percentDelta($currentMetrics['aov'], $previousMetrics['aov']),
                'revenue_orders' => $currentMetrics['revenue_orders_count'],
            ],
            'discounts' => [
                'total' => $currentMetrics['total_discount'],
                'previous' => $previousMetrics['total_discount'],
                'delta' => $isAllTime ? null : $this->percentDelta($currentMetrics['total_discount'], $previousMetrics['total_discount']),
                'coupon_discount' => $currentMetrics['coupon_discount'],
                'loyalty_discount' => $currentMetrics['loyalty_discount'],
                'ratio_of_gross' => $currentMetrics['gross_revenue'] > 0
                    ? round(($currentMetrics['total_discount'] / $currentMetrics['gross_revenue']) * 100, 1)
                    : 0.0,
            ],
            'returns_warranty' => [
                'return_requests' => $currentMetrics['return_requests_count'],
                'previous_returns' => $previousMetrics['return_requests_count'],
                'delta' => $isAllTime ? null : $this->percentDelta($currentMetrics['return_requests_count'], $previousMetrics['return_requests_count']),
                'refunded_amount' => $currentMetrics['refunded_amount'],
                'warranty_claims' => $warrantyClaimsInPeriod,
            ],
            'customers' => [
                'new_customers' => $newCustomers,
                'previous' => $prevNewCustomers,
                'delta' => $isAllTime ? null : $this->percentDelta($newCustomers, $prevNewCustomers),
                'repeat_rate' => $repeatRate,
                'verified_students' => $verifiedStudents,
                'verified_freshmen' => $verifiedFreshmen,
            ],
        ];

        return [
            'filters' => $filters,
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name', 'code', 'is_active']),
            'kpis' => $kpis,
            'action_center' => $this->buildActionCenter($branchId),
            'recent_orders' => $this->buildRecentOrders($from, $to, $branchId),
            'charts' => [
                'revenue_series' => $this->buildRevenueSeries($currentOrders, $from, $to, $branchId),
                'order_statuses' => $this->buildOrderStatusChart($currentOrders),
                'payment_methods' => $this->buildPaymentMethodChart($currentOrders),
                'fulfillment_types' => $this->buildFulfillmentSummary($currentOrders),
                'category_revenues' => $this->buildCategoryRevenues($from, $to, $branchId),
            ],
            'top_products' => $this->buildTopProducts($from, $to, $branchId, $currentMetrics['gross_revenue']),
            'aging_stock' => $this->getAgingStockProducts((int) ($filters['aging_days'] ?? 60), 10, $branchId),
            'branch_performance' => $this->buildBranchPerformance($from, $to),
            'stock_movements_summary' => $this->buildStockMovementsSummary($from, $to, $branchId),
            'like_new_summary' => $this->buildLikeNewSummary($from, $to, $branchId),
            'trade_in_summary' => $this->buildTradeInSummary($from, $to, $branchId),
            'marketing_summary' => $this->buildMarketingSummary($from, $to, $verifiedStudents, $verifiedFreshmen),
            'system_summary' => $this->buildSystemSummary(),
        ];
    }

    /**
     * Lấy danh sách sản phẩm/biến thể tồn kho lâu ngày chưa phát sinh bán hàng.
     *
     * @return list<array{
     *     variant_id: int,
     *     product_id: int,
     *     sku: string,
     *     product_name: string,
     *     variant_label: string,
     *     stock_quantity: int,
     *     unit_price: float,
     *     inventory_value: float,
     *     last_sold_at: ?string,
     *     days_idle: int,
     *     never_sold: bool
     * }>
     */
    public function getAgingStockProducts(int $daysThreshold = 60, int $limit = 10, ?int $branchId = null): array
    {
        $cutoff = now()->subDays(max(1, $daysThreshold));

        $query = ProductVariant::query()
            ->with(['product:id,name,slug,is_active'])
            ->where('is_active', true)
            ->whereHas('product', static fn (Builder $q): Builder => $q->where('is_active', true))
            ->where(static function (Builder $sub) use ($cutoff): void {
                $sub->where(static function (Builder $q) use ($cutoff): void {
                    $q->whereNotNull('last_sold_at')->where('last_sold_at', '<=', $cutoff);
                })->orWhere(static function (Builder $q) use ($cutoff): void {
                    $q->whereNull('last_sold_at')->where('created_at', '<=', $cutoff);
                });
            });

        if ($branchId !== null) {
            $query->whereHas('branchInventories', static function (Builder $q) use ($branchId): void {
                $q->where('branch_id', $branchId)->where('stock_quantity', '>', 0);
            })->withSum(
                ['branchInventories as scoped_stock_quantity' => static fn (Builder $q): Builder => $q->where('branch_id', $branchId)],
                'stock_quantity',
            );
        } else {
            $query->where('stock_quantity', '>', 0);
        }

        $variants = $query
            ->orderByRaw('COALESCE(last_sold_at, created_at) ASC')
            ->orderByDesc('stock_quantity')
            ->limit($limit)
            ->get();

        return $variants->map(static function (ProductVariant $variant) use ($branchId): array {
            $stockQty = $branchId !== null
                ? (int) ($variant->scoped_stock_quantity ?? 0)
                : (int) $variant->stock_quantity;
            $unitPrice = (float) $variant->current_price;
            $refDate = $variant->last_sold_at ?? $variant->created_at ?? now();
            $variantLabel = collect([$variant->color_name, $variant->ram, $variant->storage])
                ->filter(static fn (mixed $v): bool => is_string($v) && trim($v) !== '')
                ->implode(' / ');

            return [
                'variant_id' => (int) $variant->id,
                'product_id' => (int) $variant->product_id,
                'sku' => (string) $variant->sku,
                'product_name' => (string) ($variant->product?->name ?? 'Sản phẩm #'.$variant->product_id),
                'variant_label' => $variantLabel !== '' ? $variantLabel : 'Mặc định',
                'stock_quantity' => $stockQty,
                'unit_price' => $unitPrice,
                'inventory_value' => round($stockQty * $unitPrice, 2),
                'last_sold_at' => $variant->last_sold_at?->format('d/m/Y'),
                'days_idle' => (int) max(0, $refDate->diffInDays(now())),
                'never_sold' => $variant->last_sold_at === null,
            ];
        })->values()->all();
    }

    /**
     * Lấy danh sách chi tiết toàn bộ đơn hàng trong kỳ phục vụ xuất báo cáo Excel (CSV).
     *
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function getDetailedOrdersForExport(array $filters): array
    {
        /** @var Carbon $from */
        $from = $filters['from'];
        /** @var Carbon $to */
        $to = $filters['to'];
        /** @var ?int $branchId */
        $branchId = $filters['branch_id'];

        return Order::query()
            ->with(['branch:id,name', 'pickupBranch:id,name'])
            ->select([
                'id',
                'order_code',
                'branch_id',
                'pickup_branch_id',
                'receiver_name',
                'subtotal',
                'discount_amount',
                'loyalty_discount_amount',
                'shipping_fee',
                'total_amount',
                'status',
                'payment_method',
                'payment_status',
                'created_at',
            ])
            ->whereBetween('created_at', [$from, $to])
            ->when($branchId !== null, function (Builder $query) use ($branchId): void {
                $query->where(static function (Builder $sub) use ($branchId): void {
                    $sub->where('branch_id', $branchId)->orWhere('pickup_branch_id', $branchId);
                });
            })
            ->latest('created_at')
            ->get()
            ->map(static function (Order $order): array {
                $statusKey = (string) $order->status;
                $statusLabel = self::ORDER_STATUS_META[$statusKey]['label'] ?? ucfirst($statusKey);
                $methodKey = strtolower((string) ($order->payment_method ?: 'cod'));
                $methodLabel = self::PAYMENT_METHOD_LABELS[$methodKey] ?? strtoupper($methodKey);
                $branchName = $order->branch?->name
                    ?? $order->pickupBranch?->name
                    ?? 'Kênh Online / Kho trung tâm';

                return [
                    'order_code' => $order->order_code,
                    'receiver_name' => $order->receiver_name,
                    'created_at' => $order->created_at?->format('d/m/Y H:i') ?? '',
                    'branch_name' => $branchName,
                    'payment_method' => $methodLabel,
                    'payment_status' => (string) $order->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán',
                    'status' => $statusLabel,
                    'subtotal' => round((float) $order->subtotal, 2),
                    'discount_amount' => round((float) $order->discount_amount, 2),
                    'loyalty_discount_amount' => round((float) $order->loyalty_discount_amount, 2),
                    'total_amount' => round((float) $order->total_amount, 2),
                ];
            })
            ->all();
    }

    /**
     * @return Collection<int, Order>
     */
    private function fetchOrdersInRange(Carbon $from, Carbon $to, ?int $branchId): Collection
    {
        return Order::query()
            ->select([
                'id',
                'user_id',
                'branch_id',
                'pickup_branch_id',
                'total_amount',
                'discount_amount',
                'loyalty_discount_amount',
                'status',
                'payment_status',
                'payment_method',
                'fulfillment_type',
                'created_at',
            ])
            ->whereBetween('created_at', [$from, $to])
            ->when($branchId !== null, function (Builder $query) use ($branchId): void {
                $query->whereRaw('COALESCE(branch_id, pickup_branch_id) = ?', [$branchId]);
            })
            ->get();
    }

    /**
     * @return array<string, float|int>
     */
    private function emptyOrderSummary(): array
    {
        return [
            'total_orders' => 0,
            'completed_orders' => 0,
            'in_progress_orders' => 0,
            'cancelled_orders' => 0,
            'cancelled_value' => 0.0,
            'revenue_orders_count' => 0,
            'gross_revenue' => 0.0,
            'refunded_amount' => 0.0,
            'net_revenue' => 0.0,
            'pending_cod_revenue' => 0.0,
            'pending_cod_count' => 0,
            'aov' => 0.0,
            'coupon_discount' => 0.0,
            'loyalty_discount' => 0.0,
            'total_discount' => 0.0,
            'return_requests_count' => 0,
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array<string, float|int>
     */
    private function summarizeOrders(Collection $orders, Carbon $from, Carbon $to, ?int $branchId): array
    {
        $totalOrders = $orders->count();
        $completedOrders = 0;
        $inProgressOrders = 0;
        $cancelledOrders = 0;
        $cancelledValue = 0.0;
        $revenueOrdersCount = 0;
        $grossRevenue = 0.0;
        $pendingCodRevenue = 0.0;
        $pendingCodCount = 0;
        $couponDiscount = 0.0;
        $loyaltyDiscount = 0.0;

        foreach ($orders as $order) {
            $status = (string) $order->status;
            $amount = (float) $order->total_amount;

            if (in_array($status, self::COMPLETED_ORDER_STATUSES, true)) {
                $completedOrders++;
            } elseif (in_array($status, self::IN_PROGRESS_ORDER_STATUSES, true)) {
                $inProgressOrders++;
            } elseif ($status === 'cancelled') {
                $cancelledOrders++;
                $cancelledValue += $amount;
            }

            if ($this->isRevenueRecognizedOrder($order)) {
                $revenueOrdersCount++;
                $grossRevenue += $amount;
                $couponDiscount += (float) $order->discount_amount;
                $loyaltyDiscount += (float) $order->loyalty_discount_amount;
            } elseif (
                in_array($status, self::IN_PROGRESS_ORDER_STATUSES, true)
                && (string) $order->payment_status !== 'paid'
            ) {
                $pendingCodRevenue += $amount;
                $pendingCodCount++;
            }
        }

        $returnRequestsCount = OrderReturnRequest::query()
            ->whereBetween('created_at', [$from, $to])
            ->when($branchId !== null, function (Builder $query) use ($branchId): void {
                $query->whereHas('order', static function (Builder $q) use ($branchId): void {
                    $q->where('branch_id', $branchId)->orWhere('pickup_branch_id', $branchId);
                });
            })
            ->count();

        $refundedAmount = (float) OrderReturnRequest::query()
            ->where('status', OrderReturnRequest::STATUS_REFUNDED)
            ->whereBetween(DB::raw('COALESCE(refunded_at, updated_at)'), [$from, $to])
            ->when($branchId !== null, function (Builder $query) use ($branchId): void {
                $query->whereHas('order', static function (Builder $q) use ($branchId): void {
                    $q->where('branch_id', $branchId)->orWhere('pickup_branch_id', $branchId);
                });
            })
            ->sum('refund_amount');

        $netRevenue = max(0.0, $grossRevenue - $refundedAmount);
        $aov = $revenueOrdersCount > 0 ? round($grossRevenue / $revenueOrdersCount, 0) : 0.0;

        return [
            'total_orders' => $totalOrders,
            'completed_orders' => $completedOrders,
            'in_progress_orders' => $inProgressOrders,
            'cancelled_orders' => $cancelledOrders,
            'cancelled_value' => round($cancelledValue, 2),
            'revenue_orders_count' => $revenueOrdersCount,
            'gross_revenue' => round($grossRevenue, 2),
            'refunded_amount' => round($refundedAmount, 2),
            'net_revenue' => round($netRevenue, 2),
            'pending_cod_revenue' => round($pendingCodRevenue, 2),
            'pending_cod_count' => $pendingCodCount,
            'aov' => $aov,
            'coupon_discount' => round($couponDiscount, 2),
            'loyalty_discount' => round($loyaltyDiscount, 2),
            'total_discount' => round($couponDiscount + $loyaltyDiscount, 2),
            'return_requests_count' => $returnRequestsCount,
        ];
    }

    private function isRevenueRecognizedOrder(Order $order): bool
    {
        $status = (string) $order->status;
        if (in_array($status, self::EXCLUDED_REVENUE_STATUSES, true)) {
            return false;
        }

        return (string) $order->payment_status === 'paid'
            || in_array($status, self::COMPLETED_ORDER_STATUSES, true);
    }

    /**
     * @param  Collection<int, Order>  $orders
     */
    private function calculateRepeatCustomerRate(Collection $orders): float
    {
        $userIds = $orders->pluck('user_id')->filter()->unique()->values();
        if ($userIds->isEmpty()) {
            return 0.0;
        }

        $repeatBuyers = Order::query()
            ->select('user_id')
            ->whereIn('user_id', $userIds)
            ->whereNotIn('status', ['cancelled'])
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) >= 2')
            ->get()
            ->count();

        return round(($repeatBuyers / $userIds->count()) * 100, 1);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildRecentOrders(Carbon $from, Carbon $to, ?int $branchId): array
    {
        return Order::query()
            ->select([
                'id',
                'order_code',
                'receiver_name',
                'receiver_phone',
                'total_amount',
                'status',
                'payment_method',
                'payment_status',
                'fulfillment_type',
                'created_at',
            ])
            ->whereBetween('created_at', [$from, $to])
            ->when($branchId !== null, function (Builder $query) use ($branchId): void {
                $query->where(static function (Builder $sub) use ($branchId): void {
                    $sub->where('branch_id', $branchId)->orWhere('pickup_branch_id', $branchId);
                });
            })
            ->latest('created_at')
            ->limit(8)
            ->get()
            ->map(static function (Order $order): array {
                $statusKey = (string) $order->status;
                $meta = self::ORDER_STATUS_META[$statusKey] ?? [
                    'label' => ucfirst($statusKey),
                    'color' => '#64748b',
                    'badge' => 'bg-slate-100 text-slate-700 border-slate-200',
                ];
                $methodKey = strtolower((string) ($order->payment_method ?: 'cod'));

                return [
                    'order_code' => $order->order_code,
                    'receiver_name' => $order->receiver_name,
                    'receiver_phone' => $order->receiver_phone,
                    'total_amount' => round((float) $order->total_amount, 2),
                    'status' => $statusKey,
                    'status_label' => $meta['label'],
                    'status_badge' => $meta['badge'],
                    'payment_method_label' => self::PAYMENT_METHOD_LABELS[$methodKey] ?? strtoupper($methodKey),
                    'payment_status' => (string) $order->payment_status,
                    'fulfillment_type' => (string) ($order->fulfillment_type ?? 'delivery'),
                    'created_at_formatted' => $order->created_at?->format('d/m/Y H:i') ?? '—',
                ];
            })
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildActionCenter(?int $branchId): array
    {
        $pendingOrders = Order::query()
            ->where('status', 'pending')
            ->when($branchId !== null, function (Builder $q) use ($branchId): void {
                $q->where(static function (Builder $sub) use ($branchId): void {
                    $sub->where('branch_id', $branchId)->orWhere('pickup_branch_id', $branchId);
                });
            })
            ->count();

        $pendingReturns = OrderReturnRequest::query()
            ->whereIn('status', [
                OrderReturnRequest::STATUS_REQUESTED,
                OrderReturnRequest::STATUS_APPROVED,
                OrderReturnRequest::STATUS_RECEIVED,
            ])
            ->when($branchId !== null, function (Builder $q) use ($branchId): void {
                $q->whereHas('order', static function (Builder $sub) use ($branchId): void {
                    $sub->where('branch_id', $branchId)->orWhere('pickup_branch_id', $branchId);
                });
            })
            ->count();

        $pendingWarranty = ServiceRequest::query()
            ->where('service_type', 'warranty')
            ->where('warranty_approval_status', 'pending')
            ->when($branchId !== null, static fn (Builder $q): Builder => $q->where('branch_id', $branchId))
            ->count();

        $pendingTradeIn = TradeInRequest::query()
            ->whereIn('status', [
                TradeInRequest::STATUS_PENDING,
                TradeInRequest::STATUS_SCHEDULED,
                TradeInRequest::STATUS_INSPECTED,
            ])
            ->when($branchId !== null, static fn (Builder $q): Builder => $q->where('branch_id', $branchId))
            ->count();

        $pendingStudents = StudentVerification::query()
            ->where('status', StudentVerification::STATUS_PENDING)
            ->count();

        $pendingReviews = Review::query()
            ->where('status', 'pending')
            ->count();

        return [
            [
                'key' => 'pending_orders',
                'label' => 'Đơn chờ xác nhận',
                'count' => $pendingOrders,
                'route' => route('admin.orders.index', ['status' => 'pending']),
                'permission' => 'manage_orders',
                'tone' => 'amber',
                'icon' => 'fa-solid fa-clock',
            ],
            [
                'key' => 'pending_returns',
                'label' => 'Đổi/Trả cần xử lý',
                'count' => $pendingReturns,
                'route' => route('admin.order-returns.index'),
                'permission' => 'manage_orders',
                'tone' => 'rose',
                'icon' => 'fa-solid fa-rotate-left',
            ],
            [
                'key' => 'pending_warranty',
                'label' => 'Bảo hành chờ duyệt',
                'count' => $pendingWarranty,
                'route' => route('admin.warranty-claims.index'),
                'permission' => 'manage_warranty_devices',
                'tone' => 'indigo',
                'icon' => 'fa-solid fa-shield-halved',
            ],
            [
                'key' => 'pending_trade_in',
                'label' => 'Thu cũ cần thẩm định',
                'count' => $pendingTradeIn,
                'route' => route('admin.trade-in.requests.index'),
                'permission' => 'manage_trade_in',
                'tone' => 'orange',
                'icon' => 'fa-solid fa-arrows-rotate',
            ],
            [
                'key' => 'pending_students',
                'label' => 'Thẻ HSSV chờ duyệt',
                'count' => $pendingStudents,
                'route' => route('admin.student-verifications.index'),
                'permission' => 'manage_coupons',
                'tone' => 'blue',
                'icon' => 'fa-solid fa-graduation-cap',
            ],
            [
                'key' => 'pending_reviews',
                'label' => 'Đánh giá chờ duyệt',
                'count' => $pendingReviews,
                'route' => route('admin.reviews.index'),
                'permission' => 'manage_reviews',
                'tone' => 'emerald',
                'icon' => 'fa-solid fa-star-half-stroke',
            ],
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array{labels: list<string>, gross_revenue: list<float>, net_revenue: list<float>, orders_count: list<int>, rows: list<array<string, mixed>>}
     */
    private function buildRevenueSeries(Collection $orders, Carbon $from, Carbon $to, ?int $branchId): array
    {
        $daysSpan = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
        $groupByMonth = $daysSpan > 62;

        $buckets = [];
        if ($groupByMonth) {
            $cursor = $from->copy()->startOfMonth();
            while ($cursor->lessThanOrEqualTo($to)) {
                $key = $cursor->format('Y-m');
                $buckets[$key] = [
                    'key' => $key,
                    'label' => 'Thg '.$cursor->format('m/Y'),
                    'gross_revenue' => 0.0,
                    'refunded' => 0.0,
                    'orders_count' => 0,
                ];
                $cursor->addMonth();
            }
        } else {
            $cursor = $from->copy()->startOfDay();
            while ($cursor->lessThanOrEqualTo($to)) {
                $key = $cursor->format('Y-m-d');
                $buckets[$key] = [
                    'key' => $key,
                    'label' => $cursor->format('d/m'),
                    'gross_revenue' => 0.0,
                    'refunded' => 0.0,
                    'orders_count' => 0,
                ];
                $cursor->addDay();
            }
        }

        foreach ($orders as $order) {
            if (! $order->created_at) {
                continue;
            }
            $key = $groupByMonth ? $order->created_at->format('Y-m') : $order->created_at->format('Y-m-d');
            if (! isset($buckets[$key])) {
                continue;
            }

            $buckets[$key]['orders_count']++;
            if ($this->isRevenueRecognizedOrder($order)) {
                $buckets[$key]['gross_revenue'] += (float) $order->total_amount;
            }
        }

        $refunds = OrderReturnRequest::query()
            ->select(['refund_amount', 'refunded_at', 'updated_at'])
            ->where('status', OrderReturnRequest::STATUS_REFUNDED)
            ->whereBetween(DB::raw('COALESCE(refunded_at, updated_at)'), [$from, $to])
            ->when($branchId !== null, function (Builder $query) use ($branchId): void {
                $query->whereHas('order', static function (Builder $q) use ($branchId): void {
                    $q->where('branch_id', $branchId)->orWhere('pickup_branch_id', $branchId);
                });
            })
            ->get();

        foreach ($refunds as $refund) {
            $ts = $refund->refunded_at ?? $refund->updated_at;
            if (! $ts) {
                continue;
            }
            $key = $groupByMonth ? $ts->format('Y-m') : $ts->format('Y-m-d');
            if (isset($buckets[$key])) {
                $buckets[$key]['refunded'] += (float) $refund->refund_amount;
            }
        }

        $labels = [];
        $gross = [];
        $net = [];
        $counts = [];
        $rows = [];

        foreach ($buckets as $bucket) {
            $grossVal = round($bucket['gross_revenue'], 2);
            $netVal = round($bucket['gross_revenue'] - $bucket['refunded'], 2);
            $labels[] = $bucket['label'];
            $gross[] = $grossVal;
            $net[] = $netVal;
            $counts[] = $bucket['orders_count'];
            $rows[] = [
                'date_key' => $bucket['key'],
                'label' => $bucket['label'],
                'orders_count' => $bucket['orders_count'],
                'gross_revenue' => $grossVal,
                'refunded_amount' => round($bucket['refunded'], 2),
                'net_revenue' => $netVal,
            ];
        }

        return [
            'labels' => $labels,
            'gross_revenue' => $gross,
            'net_revenue' => $net,
            'orders_count' => $counts,
            'rows' => $rows,
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array{labels: list<string>, counts: list<int>, colors: list<string>, items: list<array{label: string, count: int, percent: float, color: string}>}
     */
    private function buildOrderStatusChart(Collection $orders): array
    {
        $total = $orders->count();
        $grouped = $orders->groupBy('status');
        $labels = [];
        $counts = [];
        $colors = [];
        $items = [];

        foreach (self::ORDER_STATUS_META as $statusKey => $meta) {
            $count = $grouped->get($statusKey)?->count() ?? 0;
            if ($count > 0) {
                $labels[] = $meta['label'];
                $counts[] = $count;
                $colors[] = $meta['color'];
                $items[] = [
                    'label' => $meta['label'],
                    'count' => $count,
                    'percent' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
                    'color' => $meta['color'],
                ];
            }
        }

        foreach ($grouped as $statusKey => $statusOrders) {
            if (! array_key_exists((string) $statusKey, self::ORDER_STATUS_META)) {
                $count = $statusOrders->count();
                $labels[] = ucfirst((string) $statusKey);
                $counts[] = $count;
                $colors[] = '#94a3b8';
                $items[] = [
                    'label' => ucfirst((string) $statusKey),
                    'count' => $count,
                    'percent' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
                    'color' => '#94a3b8',
                ];
            }
        }

        return [
            'labels' => $labels,
            'counts' => $counts,
            'colors' => $colors,
            'items' => $items,
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array{labels: list<string>, revenues: list<float>, counts: list<int>, items: list<array<string, mixed>>}
     */
    private function buildPaymentMethodChart(Collection $orders): array
    {
        $validOrders = $orders->filter(fn (Order $order): bool => $this->isRevenueRecognizedOrder($order));
        $grouped = $validOrders->groupBy(static fn (Order $order): string => strtolower((string) ($order->payment_method ?: 'cod')));

        $items = [];
        foreach ($grouped as $method => $methodOrders) {
            $items[] = [
                'method' => $method,
                'label' => self::PAYMENT_METHOD_LABELS[$method] ?? strtoupper($method),
                'count' => $methodOrders->count(),
                'revenue' => round((float) $methodOrders->sum('total_amount'), 2),
            ];
        }

        usort($items, static fn (array $a, array $b): int => $b['revenue'] <=> $a['revenue']);

        return [
            'labels' => array_column($items, 'label'),
            'revenues' => array_column($items, 'revenue'),
            'counts' => array_column($items, 'count'),
            'items' => $items,
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array{delivery_count: int, delivery_revenue: float, pickup_count: int, pickup_revenue: float}
     */
    private function buildFulfillmentSummary(Collection $orders): array
    {
        $validOrders = $orders->filter(fn (Order $order): bool => $this->isRevenueRecognizedOrder($order));
        $delivery = $validOrders->filter(static fn (Order $o): bool => ($o->fulfillment_type ?? 'delivery') !== 'pickup');
        $pickup = $validOrders->filter(static fn (Order $o): bool => ($o->fulfillment_type ?? 'delivery') === 'pickup');

        return [
            'delivery_count' => $delivery->count(),
            'delivery_revenue' => round((float) $delivery->sum('total_amount'), 2),
            'pickup_count' => $pickup->count(),
            'pickup_revenue' => round((float) $pickup->sum('total_amount'), 2),
        ];
    }

    /**
     * @return array{labels: list<string>, revenues: list<float>, quantities: list<int>}
     */
    private function buildCategoryRevenues(Carbon $from, Carbon $to, ?int $branchId): array
    {
        $rows = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('product_variants', 'order_items.product_variant_id', '=', 'product_variants.id')
            ->join('products', 'product_variants.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->whereNotIn('orders.status', self::EXCLUDED_REVENUE_STATUSES)
            ->where(function (Builder $q): void {
                $q->where('orders.payment_status', 'paid')
                    ->orWhereIn('orders.status', self::COMPLETED_ORDER_STATUSES);
            })
            ->when($branchId !== null, function (Builder $q) use ($branchId): void {
                $q->where(static function (Builder $sub) use ($branchId): void {
                    $sub->where('orders.branch_id', $branchId)->orWhere('orders.pickup_branch_id', $branchId);
                });
            })
            ->groupBy('categories.id', 'categories.name')
            ->select([
                'categories.name as category_name',
                DB::raw('SUM(order_items.total_price) as total_revenue'),
                DB::raw('SUM(order_items.quantity) as total_qty'),
            ])
            ->orderByDesc('total_revenue')
            ->limit(8)
            ->get();

        return [
            'labels' => $rows->pluck('category_name')->map(static fn ($v): string => (string) $v)->all(),
            'revenues' => $rows->pluck('total_revenue')->map(static fn ($v): float => round((float) $v, 2))->all(),
            'quantities' => $rows->pluck('total_qty')->map(static fn ($v): int => (int) $v)->all(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildTopProducts(Carbon $from, Carbon $to, ?int $branchId, float $grossRevenue): array
    {
        $rows = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('product_variants', 'order_items.product_variant_id', '=', 'product_variants.id')
            ->join('products', 'product_variants.product_id', '=', 'products.id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->whereNotIn('orders.status', self::EXCLUDED_REVENUE_STATUSES)
            ->where(function (Builder $q): void {
                $q->where('orders.payment_status', 'paid')
                    ->orWhereIn('orders.status', self::COMPLETED_ORDER_STATUSES);
            })
            ->when($branchId !== null, function (Builder $q) use ($branchId): void {
                $q->where(static function (Builder $sub) use ($branchId): void {
                    $sub->where('orders.branch_id', $branchId)->orWhere('orders.pickup_branch_id', $branchId);
                });
            })
            ->groupBy('products.id', 'products.name', 'products.sku_master')
            ->select([
                'products.id as product_id',
                'products.name as product_name',
                'products.sku_master as sku',
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.total_price) as total_revenue'),
            ])
            ->orderByDesc('total_revenue')
            ->limit(6)
            ->get();

        $productIds = $rows->pluck('product_id')->all();
        $stockByProduct = empty($productIds)
            ? collect()
            : ($branchId !== null
                ? DB::table('branch_inventories')
                    ->join('product_variants', 'branch_inventories.product_variant_id', '=', 'product_variants.id')
                    ->where('branch_inventories.branch_id', $branchId)
                    ->where('product_variants.is_active', true)
                    ->whereIn('product_variants.product_id', $productIds)
                    ->groupBy('product_variants.product_id')
                    ->select(['product_variants.product_id', DB::raw('SUM(branch_inventories.stock_quantity) as stock_total')])
                    ->pluck('stock_total', 'product_id')
                : DB::table('product_variants')
                    ->where('is_active', true)
                    ->whereIn('product_id', $productIds)
                    ->groupBy('product_id')
                    ->select(['product_id', DB::raw('SUM(stock_quantity) as stock_total')])
                    ->pluck('stock_total', 'product_id'));

        $imagesByProduct = empty($productIds)
            ? collect()
            : DB::table('product_images')
                ->whereIn('product_id', $productIds)
                ->orderByRaw("CASE WHEN angle_type = 'main' THEN 0 ELSE 1 END ASC")
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['product_id', 'image_url'])
                ->groupBy('product_id')
                ->map(static fn (Collection $imgs): string => (string) ($imgs->first()?->image_url ?? '/images/placeholder.svg'));

        $maxRevenue = max(1.0, (float) ($rows->max('total_revenue') ?? 1.0));

        return $rows->map(static function ($row) use ($stockByProduct, $imagesByProduct, $grossRevenue, $maxRevenue): array {
            $rev = round((float) $row->total_revenue, 2);

            return [
                'product_id' => (int) $row->product_id,
                'name' => (string) $row->product_name,
                'sku' => (string) $row->sku,
                'image_url' => (string) ($imagesByProduct[(int) $row->product_id] ?? '/images/placeholder.svg'),
                'qty_sold' => (int) $row->total_qty,
                'revenue' => $rev,
                'revenue_share' => $grossRevenue > 0 ? round(($rev / $grossRevenue) * 100, 1) : 0.0,
                'bar_percent' => round(($rev / $maxRevenue) * 100, 1),
                'stock_remaining' => (int) ($stockByProduct[(int) $row->product_id] ?? 0),
            ];
        })->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildBranchPerformance(Carbon $from, Carbon $to): array
    {
        $branches = Branch::query()->orderBy('name')->get(['id', 'name', 'code', 'is_active']);

        $orders = Order::query()
            ->select(['branch_id', 'pickup_branch_id', 'total_amount', 'status', 'payment_status'])
            ->whereBetween('created_at', [$from, $to])
            ->get();

        $likeNewCounts = UsedDeviceUnit::query()
            ->where('status', UsedDeviceUnit::STATUS_AVAILABLE)
            ->groupBy('branch_id')
            ->select(['branch_id', DB::raw('COUNT(*) as total')])
            ->pluck('total', 'branch_id');

        $lowStockCounts = BranchInventory::query()
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->groupBy('branch_id')
            ->select(['branch_id', DB::raw('COUNT(*) as total')])
            ->pluck('total', 'branch_id');

        $result = [];
        foreach ($branches as $branch) {
            $branchOrders = $orders->filter(static fn (Order $o): bool => (int) ($o->branch_id ?? $o->pickup_branch_id) === (int) $branch->id);
            $validBranchOrders = $branchOrders->filter(fn (Order $o): bool => $this->isRevenueRecognizedOrder($o));

            $result[] = [
                'id' => $branch->id,
                'name' => $branch->name,
                'code' => $branch->code,
                'is_active' => (bool) $branch->is_active,
                'is_online_channel' => false,
                'orders_count' => $branchOrders->count(),
                'revenue' => round((float) $validBranchOrders->sum('total_amount'), 2),
                'like_new_available' => (int) ($likeNewCounts[$branch->id] ?? 0),
                'low_stock_skus' => (int) ($lowStockCounts[$branch->id] ?? 0),
            ];
        }

        // Gộp đơn Online chưa gắn chi nhánh để tổng khớp 100% doanh thu toàn hệ thống
        $unassignedOrders = $orders->filter(static fn (Order $o): bool => $o->branch_id === null && $o->pickup_branch_id === null);
        if ($unassignedOrders->isNotEmpty()) {
            $validUnassigned = $unassignedOrders->filter(fn (Order $o): bool => $this->isRevenueRecognizedOrder($o));
            $result[] = [
                'id' => 0,
                'name' => 'Kênh Online / Kho trung tâm',
                'code' => 'ONLINE',
                'is_active' => true,
                'is_online_channel' => true,
                'orders_count' => $unassignedOrders->count(),
                'revenue' => round((float) $validUnassigned->sum('total_amount'), 2),
                'like_new_available' => 0,
                'low_stock_skus' => 0,
            ];
        }

        usort($result, static fn (array $a, array $b): int => $b['revenue'] <=> $a['revenue']);

        $totalRev = max(1.0, (float) array_sum(array_column($result, 'revenue')));
        foreach ($result as &$row) {
            $row['revenue_share'] = $row['revenue'] > 0 ? round(($row['revenue'] / $totalRev) * 100, 1) : 0.0;
        }
        unset($row);

        return $result;
    }

    /**
     * @return array{inbound_qty: int, outbound_qty: int, movements_count: int}
     */
    private function buildStockMovementsSummary(Carbon $from, Carbon $to, ?int $branchId): array
    {
        $movements = StockMovement::query()
            ->whereBetween('created_at', [$from, $to])
            ->when($branchId !== null, static fn (Builder $q): Builder => $q->where('branch_id', $branchId))
            ->get(['quantity_change']);

        $inbound = 0;
        $outbound = 0;
        foreach ($movements as $m) {
            $delta = (int) $m->quantity_change;
            if ($delta > 0) {
                $inbound += $delta;
            } elseif ($delta < 0) {
                $outbound += abs($delta);
            }
        }

        return [
            'inbound_qty' => $inbound,
            'outbound_qty' => $outbound,
            'movements_count' => $movements->count(),
        ];
    }

    /**
     * @return array<string, float|int>
     */
    private function buildLikeNewSummary(Carbon $from, Carbon $to, ?int $branchId): array
    {
        $baseQuery = UsedDeviceUnit::query()
            ->when($branchId !== null, static fn (Builder $q): Builder => $q->where('branch_id', $branchId));

        $availableCount = (clone $baseQuery)->where('status', UsedDeviceUnit::STATUS_AVAILABLE)->count();
        $qcPendingCount = (clone $baseQuery)->where('status', UsedDeviceUnit::STATUS_QC_PENDING)->count();
        $soldUnits = (clone $baseQuery)
            ->where('status', UsedDeviceUnit::STATUS_SOLD)
            ->whereBetween(DB::raw('COALESCE(sold_at, updated_at)'), [$from, $to])
            ->get(['selling_price', 'cost_price']);

        $soldRevenue = (float) $soldUnits->sum('selling_price');
        $soldCost = (float) $soldUnits->sum('cost_price');
        $grossProfit = max(0.0, $soldRevenue - $soldCost);

        return [
            'available_count' => $availableCount,
            'qc_pending_count' => $qcPendingCount,
            'sold_in_period' => $soldUnits->count(),
            'sold_revenue' => round($soldRevenue, 2),
            'estimated_gross_profit' => round($grossProfit, 2),
            'gross_margin_percent' => $soldRevenue > 0 ? round(($grossProfit / $soldRevenue) * 100, 1) : 0.0,
        ];
    }

    /**
     * @return array<string, float|int>
     */
    private function buildTradeInSummary(Carbon $from, Carbon $to, ?int $branchId): array
    {
        $requests = TradeInRequest::query()
            ->whereBetween('created_at', [$from, $to])
            ->when($branchId !== null, static fn (Builder $q): Builder => $q->where('branch_id', $branchId))
            ->get(['status', 'final_total', 'estimated_total']);

        $total = $requests->count();
        $completed = $requests->where('status', TradeInRequest::STATUS_COMPLETED);
        $completedValue = $completed->sum(static fn (TradeInRequest $r): float => (float) ($r->final_total ?? $r->estimated_total ?? 0));

        return [
            'total_in_period' => $total,
            'completed_count' => $completed->count(),
            'conversion_rate' => $total > 0 ? round(($completed->count() / $total) * 100, 1) : 0.0,
            'pending_count' => $requests->whereIn('status', [
                TradeInRequest::STATUS_PENDING,
                TradeInRequest::STATUS_SCHEDULED,
                TradeInRequest::STATUS_INSPECTED,
            ])->count(),
            'completed_value' => round((float) $completedValue, 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildMarketingSummary(Carbon $from, Carbon $to, int $verifiedStudents, int $verifiedFreshmen): array
    {
        $topCoupons = Coupon::query()
            ->orderByDesc('used_count')
            ->limit(5)
            ->get(['code', 'discount_type', 'discount_value', 'used_count', 'usage_limit', 'is_active', 'is_student_only']);

        $activeCampaigns = MarketingCampaign::query()
            ->withCount('campaignProducts')
            ->orderBy('sort_order')
            ->limit(5)
            ->get();

        $loyaltyTx = LoyaltyPointTransaction::query()
            ->whereBetween('created_at', [$from, $to])
            ->get(['points']);

        $loyaltyEarned = (int) $loyaltyTx->filter(static fn ($t): bool => (int) $t->points > 0)->sum('points');
        $loyaltyRedeemed = (int) abs((int) $loyaltyTx->filter(static fn ($t): bool => (int) $t->points < 0)->sum('points'));

        $avgRating = round((float) (Review::query()->where('status', 'approved')->avg('rating') ?? 0), 2);
        $totalApprovedReviews = Review::query()->where('status', 'approved')->count();

        return [
            'top_coupons' => $topCoupons,
            'active_campaigns' => $activeCampaigns,
            'loyalty_earned' => $loyaltyEarned,
            'loyalty_redeemed' => $loyaltyRedeemed,
            'avg_rating' => $avgRating,
            'total_approved_reviews' => $totalApprovedReviews,
            'verified_students' => $verifiedStudents,
            'verified_freshmen' => $verifiedFreshmen,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSystemSummary(): array
    {
        return [
            'total_customers' => User::query()->where('role', 'customer')->count(),
            'total_staff' => User::query()->where('role', 'staff')->count(),
            'total_roles' => Role::query()->count(),
            'total_permissions' => Permission::query()->count(),
            'active_coupons' => Coupon::query()->where('is_active', true)->count(),
            'total_reviews' => Review::query()->count(),
            'recent_staff' => User::query()
                ->whereIn('role', ['admin', 'staff'])
                ->with('roleModel')
                ->latest()
                ->take(5)
                ->get(),
        ];
    }

    private function percentDelta(float|int $current, float|int $previous): ?float
    {
        if ((float) $previous === 0.0) {
            return (float) $current > 0.0 ? 100.0 : null;
        }

        return round((((float) $current - (float) $previous) / (float) $previous) * 100, 1);
    }
}
