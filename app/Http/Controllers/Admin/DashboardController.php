<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardReportService;
use App\Services\InventoryAlertService;
use App\Services\ProductSpreadsheetService;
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
        private readonly ProductSpreadsheetService $spreadsheetService,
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
     * Xuất báo cáo tổng kết kỳ dạng CSV (UTF-8 BOM, mở chuẩn Excel tiếng Việt).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->reportService->resolveFilters($request);
        $report = $this->reportService->buildReport($filters);
        $detailedOrders = $this->reportService->getDetailedOrdersForExport($filters);
        $filename = 'business-summary-report-'.$filters['date_from'].'-to-'.$filters['date_to'].'.csv';

        return response()->streamDownload(static function () use ($report, $filters, $detailedOrders): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // UTF-8 BOM để Excel hiển thị đúng tiếng Việt
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['BÁO CÁO TỔNG KẾT KINH DOANH - D&D STORE']);
            fputcsv($out, ['Kỳ báo cáo', $filters['period_label']]);
            fputcsv($out, ['Chi nhánh', $filters['branch_name']]);
            fputcsv($out, ['Xuất lúc', now()->format('d/m/Y H:i:s')]);
            fputcsv($out, []);

            $kpis = $report['kpis'];
            fputcsv($out, ['1. TỔNG QUAN CHỈ SỐ KPI']);
            fputcsv($out, ['Chỉ số', 'Kỳ hiện tại', 'Kỳ trước', 'Tăng/Giảm (%)']);
            fputcsv($out, ['Doanh thu thuần (VNĐ)', $kpis['net_revenue']['value'], $kpis['net_revenue']['previous'], $kpis['net_revenue']['delta'] ?? '0']);
            fputcsv($out, ['Doanh thu gộp (VNĐ)', $kpis['net_revenue']['gross_revenue'], '', '']);
            fputcsv($out, ['Tổng tiền hoàn trả (VNĐ)', $kpis['net_revenue']['refunded_amount'], '', '']);
            fputcsv($out, ['Tổng số đơn hàng', $kpis['orders']['total'], $kpis['orders']['previous'], $kpis['orders']['delta'] ?? '0']);
            fputcsv($out, ['Đơn hoàn thành / đã giao', $kpis['orders']['completed'], '', '']);
            fputcsv($out, ['Đơn đã hủy', $kpis['orders']['cancelled'], '', $kpis['orders']['cancel_rate'].'%']);
            fputcsv($out, ['Giá trị đơn trung bình AOV (VNĐ)', $kpis['aov']['value'], $kpis['aov']['previous'], $kpis['aov']['delta'] ?? '0']);
            fputcsv($out, ['Tổng giảm giá Voucher & Điểm (VNĐ)', $kpis['discounts']['total'], $kpis['discounts']['previous'], $kpis['discounts']['delta'] ?? '0']);
            fputcsv($out, ['Yêu cầu đổi/trả hàng', $kpis['returns_warranty']['return_requests'], $kpis['returns_warranty']['previous_returns'], $kpis['returns_warranty']['delta'] ?? '0']);
            fputcsv($out, ['Yêu cầu bảo hành', $kpis['returns_warranty']['warranty_claims'], '', '']);
            fputcsv($out, ['Khách hàng mới', $kpis['customers']['new_customers'], $kpis['customers']['previous'], $kpis['customers']['delta'] ?? '0']);
            fputcsv($out, []);

            fputcsv($out, ['2. DOANH THU THEO THỜI GIAN']);
            fputcsv($out, ['Thời gian', 'Số đơn', 'Doanh thu gộp (VNĐ)', 'Hoàn trả (VNĐ)', 'Doanh thu thuần (VNĐ)']);
            foreach ($report['charts']['revenue_series']['rows'] as $row) {
                fputcsv($out, [
                    $row['date_key'],
                    $row['orders_count'],
                    $row['gross_revenue'],
                    $row['refunded_amount'],
                    $row['net_revenue'],
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['3. TOP SẢN PHẨM BÁN CHẠY']);
            fputcsv($out, ['SKU', 'Tên sản phẩm', 'Số lượng bán', 'Doanh thu (VNĐ)', 'Tồn kho còn lại']);
            foreach ($report['top_products'] as $product) {
                fputcsv($out, [
                    $product['sku'],
                    $product['name'],
                    $product['qty_sold'],
                    $product['revenue'],
                    $product['stock_remaining'],
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['4. HIỆU SUẤT THEO CHI NHÁNH']);
            fputcsv($out, ['Mã CN', 'Tên chi nhánh', 'Số đơn', 'Doanh thu (VNĐ)', 'Máy Like New sẵn bán', 'SKU cảnh báo tồn']);
            foreach ($report['branch_performance'] as $branch) {
                fputcsv($out, [
                    $branch['code'],
                    $branch['name'],
                    $branch['orders_count'],
                    $branch['revenue'],
                    $branch['like_new_available'],
                    $branch['low_stock_skus'],
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['5. DANH SÁCH CHI TIẾT ĐƠN HÀNG TRONG KỲ']);
            fputcsv($out, [
                'Mã đơn',
                'Khách hàng',
                'Ngày đặt',
                'Chi nhánh',
                'Phương thức thanh toán',
                'Trạng thái thanh toán',
                'Trạng thái đơn',
                'Tiền hàng (VNĐ)',
                'Giảm giá Voucher (VNĐ)',
                'Giảm giá Điểm (VNĐ)',
                'Doanh thu thực nhận (VNĐ)',
            ]);
            foreach ($detailedOrders as $orderRow) {
                fputcsv($out, [
                    $orderRow['order_code'],
                    $orderRow['receiver_name'],
                    $orderRow['created_at'],
                    $orderRow['branch_name'],
                    $orderRow['payment_method'],
                    $orderRow['payment_status'],
                    $orderRow['status'],
                    $orderRow['subtotal'],
                    $orderRow['discount_amount'],
                    $orderRow['loyalty_discount_amount'],
                    $orderRow['total_amount'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Xuất báo cáo tổng kết kỳ dạng Excel (.xlsx) chuẩn nhiều sheet.
     */
    public function exportExcel(Request $request): Response
    {
        $filters = $this->reportService->resolveFilters($request);
        $report = $this->reportService->buildReport($filters);
        $detailedOrders = $this->reportService->getDetailedOrdersForExport($filters);
        $kpis = $report['kpis'];

        $kpiRows = [
            ['BÁO CÁO TỔNG KẾT KINH DOANH - D&D STORE', '', '', ''],
            ['Kỳ báo cáo', $filters['period_label'], '', ''],
            ['Chi nhánh', $filters['branch_name'], '', ''],
            ['Ngưỡng tồn kho lâu ngày', $filters['aging_days'].' ngày', '', ''],
            ['Xuất lúc', now()->format('d/m/Y H:i:s'), '', ''],
            ['', '', '', ''],
            ['Chỉ số KPI', 'Kỳ hiện tại', 'Kỳ trước', 'Tăng/Giảm (%)'],
            ['Doanh thu thuần (VNĐ)', $kpis['net_revenue']['value'], $kpis['net_revenue']['previous'], $kpis['net_revenue']['delta'] ?? '0'],
            ['Doanh thu gộp (VNĐ)', $kpis['net_revenue']['gross_revenue'], '', ''],
            ['Tổng tiền hoàn trả (VNĐ)', $kpis['net_revenue']['refunded_amount'], '', ''],
            ['Tổng số đơn hàng', $kpis['orders']['total'], $kpis['orders']['previous'], $kpis['orders']['delta'] ?? '0'],
            ['Đơn hoàn thành / đã giao', $kpis['orders']['completed'], '', ''],
            ['Đơn đã hủy', $kpis['orders']['cancelled'], '', $kpis['orders']['cancel_rate'].'%'],
            ['Giá trị đơn trung bình AOV (VNĐ)', $kpis['aov']['value'], $kpis['aov']['previous'], $kpis['aov']['delta'] ?? '0'],
            ['Tổng giảm giá Voucher & Điểm (VNĐ)', $kpis['discounts']['total'], $kpis['discounts']['previous'], $kpis['discounts']['delta'] ?? '0'],
            ['Yêu cầu đổi/trả hàng', $kpis['returns_warranty']['return_requests'], $kpis['returns_warranty']['previous_returns'], $kpis['returns_warranty']['delta'] ?? '0'],
            ['Yêu cầu bảo hành', $kpis['returns_warranty']['warranty_claims'], '', ''],
            ['Khách hàng mới', $kpis['customers']['new_customers'], $kpis['customers']['previous'], $kpis['customers']['delta'] ?? '0'],
        ];

        $revenueRows = [['Thời gian', 'Số đơn', 'Doanh thu gộp (VNĐ)', 'Hoàn trả (VNĐ)', 'Doanh thu thuần (VNĐ)']];
        foreach ($report['charts']['revenue_series']['rows'] as $row) {
            $revenueRows[] = [
                $row['date_key'],
                $row['orders_count'],
                $row['gross_revenue'],
                $row['refunded_amount'],
                $row['net_revenue'],
            ];
        }

        $topProductRows = [['SKU', 'Tên sản phẩm', 'Số lượng bán', 'Doanh thu (VNĐ)', 'Tồn kho còn lại']];
        foreach ($report['top_products'] as $product) {
            $topProductRows[] = [
                $product['sku'],
                $product['name'],
                $product['qty_sold'],
                $product['revenue'],
                $product['stock_remaining'],
            ];
        }

        $agingRows = [['SKU', 'Tên sản phẩm', 'Biến thể', 'Tồn kho', 'Giá trị tồn ước tính (VNĐ)', 'Lần bán cuối', 'Số ngày tồn đọng']];
        foreach ($report['aging_stock'] as $item) {
            $agingRows[] = [
                $item['sku'],
                $item['product_name'],
                $item['variant_label'],
                $item['stock_quantity'],
                $item['inventory_value'],
                $item['never_sold'] ? 'Chưa từng bán' : ($item['last_sold_at'] ?? ''),
                $item['days_idle'],
            ];
        }

        $orderRows = [[
            'Mã đơn',
            'Khách hàng',
            'Ngày đặt',
            'Chi nhánh',
            'Phương thức thanh toán',
            'Trạng thái thanh toán',
            'Trạng thái đơn',
            'Tiền hàng (VNĐ)',
            'Giảm giá Voucher (VNĐ)',
            'Giảm giá Điểm (VNĐ)',
            'Doanh thu thực nhận (VNĐ)',
        ]];
        foreach ($detailedOrders as $orderRow) {
            $orderRows[] = [
                $orderRow['order_code'],
                $orderRow['receiver_name'],
                $orderRow['created_at'],
                $orderRow['branch_name'],
                $orderRow['payment_method'],
                $orderRow['payment_status'],
                $orderRow['status'],
                $orderRow['subtotal'],
                $orderRow['discount_amount'],
                $orderRow['loyalty_discount_amount'],
                $orderRow['total_amount'],
            ];
        }

        $contents = $this->spreadsheetService->exportWorkbook([
            'Tong quan KPI' => $kpiRows,
            'Doanh thu' => $revenueRows,
            'Top san pham' => $topProductRows,
            'Ton kho lau ngay' => $agingRows,
            'Chi tiet don hang' => $orderRows,
        ]);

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
