<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardExcelExporter;
use App\Services\DashboardReportService;
use App\Services\InventoryAlertService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardReportService $reportService,
        private readonly InventoryAlertService $inventoryAlertService,
        private readonly DashboardExcelExporter $excelExporter,
    ) {}

    /**
     * Hiển thị Dashboard Báo cáo & Tổng kết Điều hành 5 tầng.
     */
    public function index(Request $request): View
    {
        $filters = $this->reportService->resolveFilters($request);
        $report = $this->reportService->buildReport($filters);

        $canViewInventory = $request->user()?->hasPermission('view_inventory') ?? false;
        $inventorySummary = $canViewInventory ? $this->inventoryAlertService->getCachedSummary() : null;
        $urgentInventoryItems = $canViewInventory ? $this->inventoryAlertService->getUrgentItems(6) : collect();

        return view('admin.dashboard', [
            'title' => 'Dashboard Báo cáo & Tổng kết',
            'report' => $report,
            'presets' => DashboardReportService::PRESETS,
            'stats' => $report['system_summary'],
            'recentStaff' => $report['system_summary']['recent_staff'],
            'inventorySummary' => $inventorySummary,
            'urgentInventoryItems' => $urgentInventoryItems,
        ]);
    }

    /**
     * Xuất báo cáo tổng kết kỳ dạng CSV (UTF-8 BOM, format số dễ đọc tiếng Việt).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->reportService->resolveFilters($request);
        $report = $this->reportService->buildReport($filters);
        $detailedOrders = $this->reportService->getDetailedOrdersForExport($filters);
        $filename = 'business-summary-report-'.$filters['date_from'].'-to-'.$filters['date_to'].'.csv';

        $fmtMoney = static fn (mixed $value): string => number_format((float) $value, 0, ',', '.').' ₫';
        $fmtInt = static fn (mixed $value): string => number_format((int) $value, 0, ',', '.');
        $fmtDelta = static function (mixed $delta): string {
            if ($delta === null || $delta === '') {
                return '—';
            }
            $num = (float) $delta;

            return ($num > 0 ? '+' : '').number_format($num, 1, ',', '.').'%';
        };

        return response()->streamDownload(static function () use ($report, $filters, $detailedOrders, $fmtMoney, $fmtInt, $fmtDelta): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // UTF-8 BOM để Excel hiển thị đúng tiếng Việt
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['BÁO CÁO TỔNG KẾT KINH DOANH — D&D STORE']);
            fputcsv($out, ['Kỳ báo cáo', $filters['period_label']]);
            fputcsv($out, ['Chi nhánh', $filters['branch_name']]);
            fputcsv($out, ['Ngưỡng tồn kho lâu ngày', ($filters['aging_days'] ?? 60).' ngày']);
            fputcsv($out, ['Thời gian xuất', now()->format('d/m/Y H:i:s')]);
            fputcsv($out, []);

            $kpis = $report['kpis'];
            fputcsv($out, ['=== 1. TỔNG QUAN CHỈ SỐ KPI ===']);
            fputcsv($out, ['Chỉ số KPI', 'Kỳ hiện tại', 'Kỳ trước', 'Tăng / Giảm']);
            fputcsv($out, ['Doanh thu thuần', $fmtMoney($kpis['net_revenue']['value']), $fmtMoney($kpis['net_revenue']['previous']), $fmtDelta($kpis['net_revenue']['delta'])]);
            fputcsv($out, ['Doanh thu gộp', $fmtMoney($kpis['net_revenue']['gross_revenue']), '—', '—']);
            fputcsv($out, ['Tổng tiền hoàn trả', $fmtMoney($kpis['net_revenue']['refunded_amount']), '—', '—']);
            fputcsv($out, ['Tổng số đơn hàng', $fmtInt($kpis['orders']['total']), $fmtInt($kpis['orders']['previous']), $fmtDelta($kpis['orders']['delta'])]);
            fputcsv($out, ['Đơn hoàn thành / đã giao', $fmtInt($kpis['orders']['completed']), '—', '—']);
            fputcsv($out, ['Đơn đã hủy', $fmtInt($kpis['orders']['cancelled']), '—', number_format((float) $kpis['orders']['cancel_rate'], 1, ',', '.').'%']);
            fputcsv($out, ['Giá trị đơn trung bình (AOV)', $fmtMoney($kpis['aov']['value']), $fmtMoney($kpis['aov']['previous']), $fmtDelta($kpis['aov']['delta'])]);
            fputcsv($out, ['Tổng giảm giá Voucher & Điểm', $fmtMoney($kpis['discounts']['total']), $fmtMoney($kpis['discounts']['previous']), $fmtDelta($kpis['discounts']['delta'])]);
            fputcsv($out, ['Yêu cầu đổi / trả hàng', $fmtInt($kpis['returns_warranty']['return_requests']), $fmtInt($kpis['returns_warranty']['previous_returns']), $fmtDelta($kpis['returns_warranty']['delta'])]);
            fputcsv($out, ['Yêu cầu bảo hành', $fmtInt($kpis['returns_warranty']['warranty_claims']), '—', '—']);
            fputcsv($out, ['Khách hàng mới', $fmtInt($kpis['customers']['new_customers']), $fmtInt($kpis['customers']['previous']), $fmtDelta($kpis['customers']['delta'])]);
            fputcsv($out, []);

            fputcsv($out, ['=== 2. DOANH THU THEO THỜI GIAN ===']);
            fputcsv($out, ['Mốc thời gian', 'Số đơn', 'Doanh thu gộp', 'Hoàn trả', 'Doanh thu thuần']);
            $revOrders = 0;
            $revGross = 0.0;
            $revRefund = 0.0;
            $revNet = 0.0;
            foreach ($report['charts']['revenue_series']['rows'] as $row) {
                $revOrders += (int) $row['orders_count'];
                $revGross += (float) $row['gross_revenue'];
                $revRefund += (float) $row['refunded_amount'];
                $revNet += (float) $row['net_revenue'];
                fputcsv($out, [
                    $row['date_key'],
                    $fmtInt($row['orders_count']),
                    $fmtMoney($row['gross_revenue']),
                    $fmtMoney($row['refunded_amount']),
                    $fmtMoney($row['net_revenue']),
                ]);
            }
            fputcsv($out, ['TỔNG CỘNG', $fmtInt($revOrders), $fmtMoney($revGross), $fmtMoney($revRefund), $fmtMoney($revNet)]);
            fputcsv($out, []);

            fputcsv($out, ['=== 3. TOP SẢN PHẨM BÁN CHẠY ===']);
            fputcsv($out, ['Hạng', 'SKU', 'Tên sản phẩm', 'Số lượng bán', 'Doanh thu', 'Tồn kho còn lại']);
            $prodQty = 0;
            $prodRev = 0.0;
            $prodStock = 0;
            foreach ($report['top_products'] as $idx => $product) {
                $prodQty += (int) $product['qty_sold'];
                $prodRev += (float) $product['revenue'];
                $prodStock += (int) $product['stock_remaining'];
                fputcsv($out, [
                    '#'.($idx + 1),
                    $product['sku'],
                    $product['name'],
                    $fmtInt($product['qty_sold']),
                    $fmtMoney($product['revenue']),
                    $fmtInt($product['stock_remaining']),
                ]);
            }
            fputcsv($out, ['', '', 'TỔNG CỘNG', $fmtInt($prodQty), $fmtMoney($prodRev), $fmtInt($prodStock)]);
            fputcsv($out, []);

            fputcsv($out, ['=== 4. SẢN PHẨM TỒN KHO LÂU NGÀY (> '.($filters['aging_days'] ?? 60).' NGÀY) ===']);
            fputcsv($out, ['SKU', 'Tên sản phẩm', 'Biến thể', 'Tồn kho', 'Giá trị tồn ước tính', 'Lần bán cuối', 'Số ngày tồn đọng']);
            $agingQty = 0;
            $agingVal = 0.0;
            foreach ($report['aging_stock'] ?? [] as $item) {
                $agingQty += (int) $item['stock_quantity'];
                $agingVal += (float) $item['inventory_value'];
                fputcsv($out, [
                    $item['sku'],
                    $item['product_name'],
                    $item['variant_label'],
                    $fmtInt($item['stock_quantity']),
                    $fmtMoney($item['inventory_value']),
                    $item['never_sold'] ? 'Chưa từng bán' : ($item['last_sold_at'] ?? '—'),
                    $fmtInt($item['days_idle']).' ngày',
                ]);
            }
            fputcsv($out, ['', 'TỔNG CỘNG', '', $fmtInt($agingQty), $fmtMoney($agingVal), '', '']);
            fputcsv($out, []);

            fputcsv($out, ['=== 5. HIỆU SUẤT THEO CHI NHÁNH ===']);
            fputcsv($out, ['Mã CN', 'Tên chi nhánh', 'Số đơn', 'Doanh thu', 'Máy Like New sẵn bán', 'SKU cảnh báo tồn']);
            foreach ($report['branch_performance'] as $branch) {
                fputcsv($out, [
                    $branch['code'],
                    $branch['name'],
                    $fmtInt($branch['orders_count']),
                    $fmtMoney($branch['revenue']),
                    $fmtInt($branch['like_new_available']),
                    $fmtInt($branch['low_stock_skus']),
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['=== 6. DANH SÁCH CHI TIẾT ĐƠN HÀNG TRONG KỲ ===']);
            fputcsv($out, [
                'Mã đơn',
                'Khách hàng',
                'Ngày đặt',
                'Chi nhánh',
                'Phương thức thanh toán',
                'Trạng thái thanh toán',
                'Trạng thái đơn',
                'Tiền hàng',
                'Giảm giá Voucher',
                'Giảm giá Điểm',
                'Doanh thu thực nhận',
            ]);
            $orderSub = 0.0;
            $orderDisc = 0.0;
            $orderLoyalty = 0.0;
            $orderTotal = 0.0;
            foreach ($detailedOrders as $orderRow) {
                $orderSub += (float) $orderRow['subtotal'];
                $orderDisc += (float) $orderRow['discount_amount'];
                $orderLoyalty += (float) $orderRow['loyalty_discount_amount'];
                $orderTotal += (float) $orderRow['total_amount'];
                fputcsv($out, [
                    $orderRow['order_code'],
                    $orderRow['receiver_name'],
                    $orderRow['created_at'],
                    $orderRow['branch_name'],
                    $orderRow['payment_method'],
                    $orderRow['payment_status'],
                    $orderRow['status'],
                    $fmtMoney($orderRow['subtotal']),
                    $fmtMoney($orderRow['discount_amount']),
                    $fmtMoney($orderRow['loyalty_discount_amount']),
                    $fmtMoney($orderRow['total_amount']),
                ]);
            }
            fputcsv($out, ['TỔNG CỘNG', $fmtInt(count($detailedOrders)).' đơn', '', '', '', '', '', $fmtMoney($orderSub), $fmtMoney($orderDisc), $fmtMoney($orderLoyalty), $fmtMoney($orderTotal)]);

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Xuất báo cáo tổng kết kỳ dạng Excel (.xlsx) có style, format số và công thức SUM.
     */
    public function exportExcel(Request $request): Response
    {
        $filters = $this->reportService->resolveFilters($request);
        $report = $this->reportService->buildReport($filters);
        $detailedOrders = $this->reportService->getDetailedOrdersForExport($filters);
        $contents = $this->excelExporter->export($report, $filters, $detailedOrders);

        $filename = 'business-summary-report-'.$filters['date_from'].'-to-'.$filters['date_to'].'.xlsx';

        return response($contents, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Xuất báo cáo tổng kết kỳ dạng PDF quản trị.
     */
    public function exportPdf(Request $request): Response
    {
        $filters = $this->reportService->resolveFilters($request);
        $report = $this->reportService->buildReport($filters);
        $filename = 'business-summary-report-'.$filters['date_from'].'-to-'.$filters['date_to'].'.pdf';

        return Pdf::loadView('admin.reports.dashboard-report-pdf', [
            'report' => $report,
            'filters' => $filters,
            'generatedAt' => now(),
            'generatedBy' => $request->user()?->name ?? 'Admin',
        ])
            ->setPaper('a4')
            ->download($filename);
    }
}
