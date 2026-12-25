<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

class DashboardExcelExporter
{
    private const STYLE_DEFAULT = 0;

    private const STYLE_TITLE = 1;

    private const STYLE_SUBTITLE = 2;

    private const STYLE_META_LABEL = 3;

    private const STYLE_META_VALUE = 4;

    private const STYLE_SECTION = 5;

    private const STYLE_HEADER = 6;

    private const STYLE_HEADER_RIGHT = 7;

    private const STYLE_HEADER_CENTER = 8;

    private const STYLE_TEXT = 9;

    private const STYLE_TEXT_ALT = 10;

    private const STYLE_TEXT_CENTER = 11;

    private const STYLE_TEXT_CENTER_ALT = 12;

    private const STYLE_MONEY = 13;

    private const STYLE_MONEY_ALT = 14;

    private const STYLE_INT = 15;

    private const STYLE_INT_ALT = 16;

    private const STYLE_PERCENT = 17;

    private const STYLE_PERCENT_ALT = 18;

    private const STYLE_PERCENT_POS = 19;

    private const STYLE_PERCENT_NEG = 20;

    private const STYLE_TOTAL_LABEL = 21;

    private const STYLE_TOTAL_MONEY = 22;

    private const STYLE_TOTAL_INT = 23;

    private const STYLE_BADGE_SUCCESS = 24;

    private const STYLE_BADGE_WARNING = 25;

    private const STYLE_BADGE_DANGER = 26;

    private const STYLE_EMPTY = 27;

    private const STYLE_MONO = 28;

    private const STYLE_MONO_ALT = 29;

    /**
     * Xuất báo cáo Dashboard dạng Excel (.xlsx) chuẩn OOXML có style, định dạng số, tự căn cột và công thức SUM.
     *
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $filters
     * @param  list<array<string, mixed>>  $detailedOrders
     */
    public function export(array $report, array $filters, array $detailedOrders): string
    {
        $sheets = [
            $this->buildKpiSheet($report, $filters),
            $this->buildRevenueSheet($report, $filters),
            $this->buildTopProductsSheet($report, $filters),
            $this->buildAgingStockSheet($report, $filters),
            $this->buildOrdersSheet($detailedOrders, $filters),
        ];

        return $this->compileWorkbook($sheets);
    }

    /**
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function buildKpiSheet(array $report, array $filters): array
    {
        $kpis = $report['kpis'];
        $rows = [];
        $merges = ['A1:D1', 'A2:D2', 'A7:D7'];
        $heights = [1 => 34, 2 => 22, 3 => 20, 4 => 20, 5 => 20, 6 => 10, 7 => 26, 8 => 28];

        $rows[1] = [$this->cell('BÁO CÁO TỔNG KẾT KINH DOANH — D&D STORE', self::STYLE_TITLE)];
        $rows[2] = [$this->cell('Kỳ báo cáo: '.$filters['period_label'], self::STYLE_SUBTITLE)];
        $rows[3] = [
            $this->cell('Chi nhánh:', self::STYLE_META_LABEL),
            $this->cell((string) $filters['branch_name'], self::STYLE_META_VALUE),
            $this->cell('Ngưỡng tồn kho lâu:', self::STYLE_META_LABEL),
            $this->cell((string) ($filters['aging_days'] ?? 60).' ngày', self::STYLE_META_VALUE),
        ];
        $rows[4] = [
            $this->cell('Thời gian xuất:', self::STYLE_META_LABEL),
            $this->cell(now()->format('d/m/Y H:i:s'), self::STYLE_META_VALUE),
            $this->cell('Chế độ kỳ lọc:', self::STYLE_META_LABEL),
            $this->cell((string) ($filters['preset_label'] ?? ''), self::STYLE_META_VALUE),
        ];
        $rows[5] = [
            $this->cell('Đơn vị tiền tệ:', self::STYLE_META_LABEL),
            $this->cell('VNĐ (₫)', self::STYLE_META_VALUE),
            $this->cell('Tổng số sheet:', self::STYLE_META_LABEL),
            $this->cell(5, self::STYLE_INT, 'n'),
        ];
        $rows[6] = [];
        $rows[7] = [$this->cell('TỔNG QUAN CHỈ SỐ KPI CHÍNH', self::STYLE_SECTION)];
        $rows[8] = [
            $this->cell('Chỉ số KPI', self::STYLE_HEADER),
            $this->cell('Kỳ hiện tại', self::STYLE_HEADER_RIGHT),
            $this->cell('Kỳ trước', self::STYLE_HEADER_RIGHT),
            $this->cell('Tăng / Giảm', self::STYLE_HEADER_CENTER),
        ];

        $kpiLines = [
            ['Doanh thu thuần (VNĐ)', (float) $kpis['net_revenue']['value'], (float) $kpis['net_revenue']['previous'], $kpis['net_revenue']['delta'], 'money', false],
            ['Doanh thu gộp (VNĐ)', (float) $kpis['net_revenue']['gross_revenue'], null, null, 'money', false],
            ['Tổng tiền hoàn trả (VNĐ)', (float) $kpis['net_revenue']['refunded_amount'], null, null, 'money', true],
            ['Tổng số đơn hàng', (int) $kpis['orders']['total'], (int) $kpis['orders']['previous'], $kpis['orders']['delta'], 'int', false],
            ['Đơn hoàn thành / Đã giao', (int) $kpis['orders']['completed'], null, null, 'int', false],
            ['Đơn đã hủy', (int) $kpis['orders']['cancelled'], null, null, 'int', true],
            ['Tỷ lệ hủy đơn', ((float) $kpis['orders']['cancel_rate']) / 100, null, null, 'percent', true],
            ['Giá trị đơn trung bình (AOV)', (float) $kpis['aov']['value'], (float) $kpis['aov']['previous'], $kpis['aov']['delta'], 'money', false],
            ['Tổng giảm giá Voucher & Điểm', (float) $kpis['discounts']['total'], (float) $kpis['discounts']['previous'], $kpis['discounts']['delta'], 'money', true],
            ['Yêu cầu đổi / trả hàng', (int) $kpis['returns_warranty']['return_requests'], (int) $kpis['returns_warranty']['previous_returns'], $kpis['returns_warranty']['delta'], 'int', true],
            ['Yêu cầu bảo hành', (int) $kpis['returns_warranty']['warranty_claims'], null, null, 'int', false],
            ['Khách hàng mới đăng ký', (int) $kpis['customers']['new_customers'], (int) $kpis['customers']['previous'], $kpis['customers']['delta'], 'int', false],
        ];

        $rowNum = 9;
        foreach ($kpiLines as $idx => [$label, $current, $previous, $delta, $format, $invertDelta]) {
            $alt = $idx % 2 === 1;
            $heights[$rowNum] = 23;

            $valueStyle = match ($format) {
                'money' => $alt ? self::STYLE_MONEY_ALT : self::STYLE_MONEY,
                'percent' => $alt ? self::STYLE_PERCENT_ALT : self::STYLE_PERCENT,
                default => $alt ? self::STYLE_INT_ALT : self::STYLE_INT,
            };

            $deltaCell = $this->deltaCell($delta, $alt, $invertDelta);
            $prevCell = $previous !== null
                ? $this->cell($previous, $valueStyle, 'n')
                : $this->cell('—', $alt ? self::STYLE_TEXT_CENTER_ALT : self::STYLE_TEXT_CENTER);

            $rows[$rowNum] = [
                $this->cell($label, $alt ? self::STYLE_TEXT_ALT : self::STYLE_TEXT),
                $this->cell($current, $valueStyle, 'n'),
                $prevCell,
                $deltaCell,
            ];
            $rowNum++;
        }

        return [
            'name' => 'Tổng quan KPI',
            'rows' => $rows,
            'cols' => [1 => 38, 2 => 24, 3 => 24, 4 => 18],
            'merges' => $merges,
            'heights' => $heights,
            'freeze_row' => 8,
            'auto_filter' => null,
            'col_count' => 4,
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function buildRevenueSheet(array $report, array $filters): array
    {
        $series = $report['charts']['revenue_series']['rows'] ?? [];
        $rows = [];
        $merges = ['A1:E1', 'A2:E2'];
        $heights = [1 => 34, 2 => 22, 3 => 10, 4 => 28];

        $rows[1] = [$this->cell('DOANH THU THEO THỜI GIAN', self::STYLE_TITLE)];
        $rows[2] = [$this->cell('Kỳ báo cáo: '.$filters['period_label'].'  |  Chi nhánh: '.$filters['branch_name'], self::STYLE_SUBTITLE)];
        $rows[3] = [];
        $rows[4] = [
            $this->cell('Mốc thời gian', self::STYLE_HEADER_CENTER),
            $this->cell('Số đơn', self::STYLE_HEADER_RIGHT),
            $this->cell('Doanh thu gộp (VNĐ)', self::STYLE_HEADER_RIGHT),
            $this->cell('Hoàn trả (VNĐ)', self::STYLE_HEADER_RIGHT),
            $this->cell('Doanh thu thuần (VNĐ)', self::STYLE_HEADER_RIGHT),
        ];

        $startRow = 5;
        $rowNum = $startRow;
        foreach ($series as $idx => $item) {
            $alt = $idx % 2 === 1;
            $heights[$rowNum] = 22;
            $rows[$rowNum] = [
                $this->cell((string) $item['date_key'], $alt ? self::STYLE_TEXT_CENTER_ALT : self::STYLE_TEXT_CENTER),
                $this->cell((int) $item['orders_count'], $alt ? self::STYLE_INT_ALT : self::STYLE_INT, 'n'),
                $this->cell((float) $item['gross_revenue'], $alt ? self::STYLE_MONEY_ALT : self::STYLE_MONEY, 'n'),
                $this->cell((float) $item['refunded_amount'], $alt ? self::STYLE_MONEY_ALT : self::STYLE_MONEY, 'n'),
                $this->cell((float) $item['net_revenue'], $alt ? self::STYLE_MONEY_ALT : self::STYLE_MONEY, 'n'),
            ];
            $rowNum++;
        }

        if ($rowNum === $startRow) {
            $merges[] = "A{$rowNum}:E{$rowNum}";
            $heights[$rowNum] = 26;
            $rows[$rowNum] = [$this->cell('Chưa có dữ liệu doanh thu trong kỳ đã chọn.', self::STYLE_EMPTY)];
            $autoFilter = null;
        } else {
            $lastDataRow = $rowNum - 1;
            $heights[$rowNum] = 26;
            $rows[$rowNum] = [
                $this->cell('TỔNG CỘNG', self::STYLE_TOTAL_LABEL),
                $this->formula("SUM(B{$startRow}:B{$lastDataRow})", self::STYLE_TOTAL_INT),
                $this->formula("SUM(C{$startRow}:C{$lastDataRow})", self::STYLE_TOTAL_MONEY),
                $this->formula("SUM(D{$startRow}:D{$lastDataRow})", self::STYLE_TOTAL_MONEY),
                $this->formula("SUM(E{$startRow}:E{$lastDataRow})", self::STYLE_TOTAL_MONEY),
            ];
            $autoFilter = "A4:E{$lastDataRow}";
        }

        return [
            'name' => 'Doanh thu',
            'rows' => $rows,
            'cols' => [1 => 20, 2 => 14, 3 => 24, 4 => 22, 5 => 24],
            'merges' => $merges,
            'heights' => $heights,
            'freeze_row' => 4,
            'auto_filter' => $autoFilter,
            'col_count' => 5,
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function buildTopProductsSheet(array $report, array $filters): array
    {
        $products = $report['top_products'] ?? [];
        $rows = [];
        $merges = ['A1:F1', 'A2:F2'];
        $heights = [1 => 34, 2 => 22, 3 => 10, 4 => 28];

        $rows[1] = [$this->cell('TOP SẢN PHẨM BÁN CHẠY', self::STYLE_TITLE)];
        $rows[2] = [$this->cell('Kỳ báo cáo: '.$filters['period_label'].'  |  Chi nhánh: '.$filters['branch_name'], self::STYLE_SUBTITLE)];
        $rows[3] = [];
        $rows[4] = [
            $this->cell('Hạng', self::STYLE_HEADER_CENTER),
            $this->cell('SKU', self::STYLE_HEADER_CENTER),
            $this->cell('Tên sản phẩm', self::STYLE_HEADER),
            $this->cell('Số lượng bán', self::STYLE_HEADER_RIGHT),
            $this->cell('Doanh thu (VNĐ)', self::STYLE_HEADER_RIGHT),
            $this->cell('Tồn kho còn lại', self::STYLE_HEADER_RIGHT),
        ];

        $startRow = 5;
        $rowNum = $startRow;
        foreach ($products as $idx => $prod) {
            $alt = $idx % 2 === 1;
            $heights[$rowNum] = 24;
            $stockStyle = (int) $prod['stock_remaining'] <= 5
                ? self::STYLE_BADGE_DANGER
                : ($alt ? self::STYLE_INT_ALT : self::STYLE_INT);

            $rows[$rowNum] = [
                $this->cell($idx + 1, $alt ? self::STYLE_TEXT_CENTER_ALT : self::STYLE_TEXT_CENTER, 'n'),
                $this->cell((string) $prod['sku'], $alt ? self::STYLE_MONO_ALT : self::STYLE_MONO),
                $this->cell((string) $prod['name'], $alt ? self::STYLE_TEXT_ALT : self::STYLE_TEXT),
                $this->cell((int) $prod['qty_sold'], $alt ? self::STYLE_INT_ALT : self::STYLE_INT, 'n'),
                $this->cell((float) $prod['revenue'], $alt ? self::STYLE_MONEY_ALT : self::STYLE_MONEY, 'n'),
                $this->cell((int) $prod['stock_remaining'], $stockStyle, 'n'),
            ];
            $rowNum++;
        }

        if ($rowNum === $startRow) {
            $merges[] = "A{$rowNum}:F{$rowNum}";
            $heights[$rowNum] = 26;
            $rows[$rowNum] = [$this->cell('Chưa có sản phẩm bán ra trong kỳ đã chọn.', self::STYLE_EMPTY)];
            $autoFilter = null;
        } else {
            $lastDataRow = $rowNum - 1;
            $heights[$rowNum] = 26;
            $rows[$rowNum] = [
                $this->cell('', self::STYLE_TOTAL_LABEL),
                $this->cell('', self::STYLE_TOTAL_LABEL),
                $this->cell('TỔNG CỘNG', self::STYLE_TOTAL_LABEL),
                $this->formula("SUM(D{$startRow}:D{$lastDataRow})", self::STYLE_TOTAL_INT),
                $this->formula("SUM(E{$startRow}:E{$lastDataRow})", self::STYLE_TOTAL_MONEY),
                $this->formula("SUM(F{$startRow}:F{$lastDataRow})", self::STYLE_TOTAL_INT),
            ];
            $autoFilter = "A4:F{$lastDataRow}";
        }

        return [
            'name' => 'Top sản phẩm',
            'rows' => $rows,
            'cols' => [1 => 8, 2 => 20, 3 => 44, 4 => 16, 5 => 24, 6 => 18],
            'merges' => $merges,
            'heights' => $heights,
            'freeze_row' => 4,
            'auto_filter' => $autoFilter,
            'col_count' => 6,
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function buildAgingStockSheet(array $report, array $filters): array
    {
        $items = $report['aging_stock'] ?? [];
        $days = (int) ($filters['aging_days'] ?? 60);
        $rows = [];
        $merges = ['A1:G1', 'A2:G2'];
        $heights = [1 => 34, 2 => 22, 3 => 10, 4 => 28];

        $rows[1] = [$this->cell('SẢN PHẨM TỒN KHO LÂU NGÀY', self::STYLE_TITLE)];
        $rows[2] = [$this->cell("Ngưỡng lọc: > {$days} ngày chưa phát sinh bán  |  Chi nhánh: {$filters['branch_name']}", self::STYLE_SUBTITLE)];
        $rows[3] = [];
        $rows[4] = [
            $this->cell('SKU', self::STYLE_HEADER_CENTER),
            $this->cell('Tên sản phẩm', self::STYLE_HEADER),
            $this->cell('Biến thể', self::STYLE_HEADER_CENTER),
            $this->cell('Tồn kho', self::STYLE_HEADER_RIGHT),
            $this->cell('Giá trị tồn ước tính (VNĐ)', self::STYLE_HEADER_RIGHT),
            $this->cell('Lần bán cuối', self::STYLE_HEADER_CENTER),
            $this->cell('Số ngày tồn đọng', self::STYLE_HEADER_CENTER),
        ];

        $startRow = 5;
        $rowNum = $startRow;
        foreach ($items as $idx => $item) {
            $alt = $idx % 2 === 1;
            $heights[$rowNum] = 24;
            $daysIdle = (int) $item['days_idle'];

            $lastSoldCell = $item['never_sold']
                ? $this->cell('Chưa từng bán', self::STYLE_BADGE_DANGER)
                : $this->cell((string) ($item['last_sold_at'] ?? '—'), $alt ? self::STYLE_TEXT_CENTER_ALT : self::STYLE_TEXT_CENTER);

            $idleStyle = $daysIdle >= 90 ? self::STYLE_BADGE_DANGER : self::STYLE_BADGE_WARNING;

            $rows[$rowNum] = [
                $this->cell((string) $item['sku'], $alt ? self::STYLE_MONO_ALT : self::STYLE_MONO),
                $this->cell((string) $item['product_name'], $alt ? self::STYLE_TEXT_ALT : self::STYLE_TEXT),
                $this->cell((string) $item['variant_label'], $alt ? self::STYLE_TEXT_CENTER_ALT : self::STYLE_TEXT_CENTER),
                $this->cell((int) $item['stock_quantity'], $alt ? self::STYLE_INT_ALT : self::STYLE_INT, 'n'),
                $this->cell((float) $item['inventory_value'], $alt ? self::STYLE_MONEY_ALT : self::STYLE_MONEY, 'n'),
                $lastSoldCell,
                $this->cell($daysIdle, $idleStyle, 'n'),
            ];
            $rowNum++;
        }

        if ($rowNum === $startRow) {
            $merges[] = "A{$rowNum}:G{$rowNum}";
            $heights[$rowNum] = 26;
            $rows[$rowNum] = [$this->cell("Không có biến thể nào tồn kho quá {$days} ngày.", self::STYLE_EMPTY)];
            $autoFilter = null;
        } else {
            $lastDataRow = $rowNum - 1;
            $heights[$rowNum] = 26;
            $rows[$rowNum] = [
                $this->cell('', self::STYLE_TOTAL_LABEL),
                $this->cell('TỔNG CỘNG', self::STYLE_TOTAL_LABEL),
                $this->cell('', self::STYLE_TOTAL_LABEL),
                $this->formula("SUM(D{$startRow}:D{$lastDataRow})", self::STYLE_TOTAL_INT),
                $this->formula("SUM(E{$startRow}:E{$lastDataRow})", self::STYLE_TOTAL_MONEY),
                $this->cell('', self::STYLE_TOTAL_LABEL),
                $this->cell('', self::STYLE_TOTAL_LABEL),
            ];
            $autoFilter = "A4:G{$lastDataRow}";
        }

        return [
            'name' => 'Tồn kho lâu ngày',
            'rows' => $rows,
            'cols' => [1 => 20, 2 => 40, 3 => 22, 4 => 14, 5 => 26, 6 => 18, 7 => 18],
            'merges' => $merges,
            'heights' => $heights,
            'freeze_row' => 4,
            'auto_filter' => $autoFilter,
            'col_count' => 7,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $detailedOrders
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function buildOrdersSheet(array $detailedOrders, array $filters): array
    {
        $rows = [];
        $merges = ['A1:K1', 'A2:K2'];
        $heights = [1 => 34, 2 => 22, 3 => 10, 4 => 28];

        $rows[1] = [$this->cell('DANH SÁCH CHI TIẾT ĐƠN HÀNG', self::STYLE_TITLE)];
        $rows[2] = [$this->cell('Kỳ báo cáo: '.$filters['period_label'].'  |  Chi nhánh: '.$filters['branch_name'], self::STYLE_SUBTITLE)];
        $rows[3] = [];
        $rows[4] = [
            $this->cell('Mã đơn', self::STYLE_HEADER_CENTER),
            $this->cell('Khách hàng', self::STYLE_HEADER),
            $this->cell('Ngày đặt', self::STYLE_HEADER_CENTER),
            $this->cell('Chi nhánh', self::STYLE_HEADER),
            $this->cell('Thanh toán', self::STYLE_HEADER_CENTER),
            $this->cell('Trạng thái TT', self::STYLE_HEADER_CENTER),
            $this->cell('Trạng thái đơn', self::STYLE_HEADER_CENTER),
            $this->cell('Tiền hàng (VNĐ)', self::STYLE_HEADER_RIGHT),
            $this->cell('Giảm Voucher (VNĐ)', self::STYLE_HEADER_RIGHT),
            $this->cell('Giảm Điểm (VNĐ)', self::STYLE_HEADER_RIGHT),
            $this->cell('Thực nhận (VNĐ)', self::STYLE_HEADER_RIGHT),
        ];

        $startRow = 5;
        $rowNum = $startRow;
        foreach ($detailedOrders as $idx => $order) {
            $alt = $idx % 2 === 1;
            $heights[$rowNum] = 23;

            $payStatus = (string) $order['payment_status'];
            $payBadge = str_contains($payStatus, 'Đã thanh toán')
                ? self::STYLE_BADGE_SUCCESS
                : self::STYLE_BADGE_WARNING;

            $orderStatus = (string) $order['status'];
            $orderBadge = match (true) {
                str_contains($orderStatus, 'Hoàn thành'), str_contains($orderStatus, 'Đã giao') => self::STYLE_BADGE_SUCCESS,
                str_contains($orderStatus, 'hủy'), str_contains($orderStatus, 'Hoàn trả'), str_contains($orderStatus, 'hoàn tiền') => self::STYLE_BADGE_DANGER,
                default => self::STYLE_BADGE_WARNING,
            };

            $rows[$rowNum] = [
                $this->cell((string) $order['order_code'], $alt ? self::STYLE_MONO_ALT : self::STYLE_MONO),
                $this->cell((string) $order['receiver_name'], $alt ? self::STYLE_TEXT_ALT : self::STYLE_TEXT),
                $this->cell((string) $order['created_at'], $alt ? self::STYLE_TEXT_CENTER_ALT : self::STYLE_TEXT_CENTER),
                $this->cell((string) $order['branch_name'], $alt ? self::STYLE_TEXT_ALT : self::STYLE_TEXT),
                $this->cell((string) $order['payment_method'], $alt ? self::STYLE_TEXT_CENTER_ALT : self::STYLE_TEXT_CENTER),
                $this->cell($payStatus, $payBadge),
                $this->cell($orderStatus, $orderBadge),
                $this->cell((float) $order['subtotal'], $alt ? self::STYLE_MONEY_ALT : self::STYLE_MONEY, 'n'),
                $this->cell((float) $order['discount_amount'], $alt ? self::STYLE_MONEY_ALT : self::STYLE_MONEY, 'n'),
                $this->cell((float) $order['loyalty_discount_amount'], $alt ? self::STYLE_MONEY_ALT : self::STYLE_MONEY, 'n'),
                $this->cell((float) $order['total_amount'], $alt ? self::STYLE_MONEY_ALT : self::STYLE_MONEY, 'n'),
            ];
            $rowNum++;
        }

        if ($rowNum === $startRow) {
            $merges[] = "A{$rowNum}:K{$rowNum}";
            $heights[$rowNum] = 26;
            $rows[$rowNum] = [$this->cell('Chưa có đơn hàng nào trong kỳ đã chọn.', self::STYLE_EMPTY)];
            $autoFilter = null;
        } else {
            $lastDataRow = $rowNum - 1;
            $heights[$rowNum] = 26;
            $rows[$rowNum] = [
                $this->cell('TỔNG CỘNG (gồm cả hủy/hoàn)', self::STYLE_TOTAL_LABEL),
                $this->cell(count($detailedOrders).' đơn hàng', self::STYLE_TOTAL_LABEL),
                $this->cell('', self::STYLE_TOTAL_LABEL),
                $this->cell('', self::STYLE_TOTAL_LABEL),
                $this->cell('', self::STYLE_TOTAL_LABEL),
                $this->cell('', self::STYLE_TOTAL_LABEL),
                $this->cell('', self::STYLE_TOTAL_LABEL),
                $this->formula("SUM(H{$startRow}:H{$lastDataRow})", self::STYLE_TOTAL_MONEY),
                $this->formula("SUM(I{$startRow}:I{$lastDataRow})", self::STYLE_TOTAL_MONEY),
                $this->formula("SUM(J{$startRow}:J{$lastDataRow})", self::STYLE_TOTAL_MONEY),
                $this->formula("SUM(K{$startRow}:K{$lastDataRow})", self::STYLE_TOTAL_MONEY),
            ];
            $autoFilter = "A4:K{$lastDataRow}";
        }

        return [
            'name' => 'Chi tiết đơn hàng',
            'rows' => $rows,
            'cols' => [
                1 => 20, 2 => 26, 3 => 19, 4 => 28, 5 => 18,
                6 => 18, 7 => 18, 8 => 22, 9 => 22, 10 => 20, 11 => 22,
            ],
            'merges' => $merges,
            'heights' => $heights,
            'freeze_row' => 4,
            'auto_filter' => $autoFilter,
            'col_count' => 11,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $sheets
     */
    private function compileWorkbook(array $sheets): string
    {
        $zip = new ZipArchive;
        $path = tempnam(sys_get_temp_dir(), 'dash-xlsx-');
        if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Không thể khởi tạo tệp Excel.');
        }

        $overrides = '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $workbookSheets = '';
        $relationships = '';

        foreach ($sheets as $index => $sheet) {
            $id = $index + 1;
            $safeName = $this->safeSheetName((string) $sheet['name']);
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$id.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookSheets .= '<sheet name="'.$this->xml($safeName).'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
            $relationships .= '<Relationship Id="rId'.$id.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$id.'.xml"/>';
        }
        $relationships .= '<Relationship Id="rId'.(count($sheets) + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $zip->addFromString(
            '[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .$overrides
            .'</Types>',
        );

        $zip->addFromString(
            '_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>',
        );

        $zip->addFromString(
            'xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$workbookSheets.'</sheets>'
            .'<calcPr calcId="191029" fullCalcOnLoad="1"/>'
            .'</workbook>',
        );

        $zip->addFromString(
            'xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$relationships
            .'</Relationships>',
        );

        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());

        foreach ($sheets as $index => $sheet) {
            $id = $index + 1;
            $zip->addFromString('xl/worksheets/sheet'.$id.'.xml', $this->buildSheetXml($sheet));
        }

        $zip->close();
        $contents = file_get_contents($path);
        @unlink($path);
        if ($contents === false) {
            throw new RuntimeException('Không thể hoàn tất tệp Excel.');
        }

        return $contents;
    }

    /**
     * @param  array<string, mixed>  $sheet
     */
    private function buildSheetXml(array $sheet): string
    {
        $freezeRow = (int) ($sheet['freeze_row'] ?? 0);
        $sheetViews = $freezeRow > 0
            ? '<sheetViews><sheetView workbookViewId="0"><pane ySplit="'.$freezeRow.'" topLeftCell="A'.($freezeRow + 1).'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            : '<sheetViews><sheetView workbookViewId="0"/></sheetViews>';

        $colsXml = '<cols>';
        foreach ($sheet['cols'] as $colIndex => $width) {
            $colsXml .= '<col min="'.$colIndex.'" max="'.$colIndex.'" width="'.$width.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $heights = $sheet['heights'] ?? [];
        $rowsXml = '';
        foreach ($sheet['rows'] as $rowNum => $rowCells) {
            $heightAttr = isset($heights[$rowNum]) ? ' ht="'.$heights[$rowNum].'" customHeight="1"' : '';
            $cellsXml = '';
            foreach ($rowCells as $colOffset => $cell) {
                $ref = $this->columnName($colOffset + 1).$rowNum;
                $style = (int) ($cell['s'] ?? self::STYLE_DEFAULT);
                if (isset($cell['f'])) {
                    $cellsXml .= '<c r="'.$ref.'" s="'.$style.'"><f>'.$this->xml((string) $cell['f']).'</f></c>';
                } elseif (($cell['t'] ?? 's') === 'n') {
                    $cellsXml .= '<c r="'.$ref.'" s="'.$style.'" t="n"><v>'.$cell['v'].'</v></c>';
                } else {
                    $cellsXml .= '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$this->xml((string) $cell['v']).'</t></is></c>';
                }
            }
            $rowsXml .= '<row r="'.$rowNum.'"'.$heightAttr.'>'.$cellsXml.'</row>';
        }

        $autoFilter = ! empty($sheet['auto_filter'])
            ? '<autoFilter ref="'.$sheet['auto_filter'].'"/>'
            : '';

        $mergesXml = '';
        if (! empty($sheet['merges'])) {
            $mergesXml = '<mergeCells count="'.count($sheet['merges']).'">';
            foreach ($sheet['merges'] as $range) {
                $mergesXml .= '<mergeCell ref="'.$range.'"/>';
            }
            $mergesXml .= '</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .$sheetViews
            .'<sheetFormatPr defaultRowHeight="20"/>'
            .$colsXml
            .'<sheetData>'.$rowsXml.'</sheetData>'
            .$autoFilter
            .$mergesXml
            .'<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            // Custom number formats
            .'<numFmts count="4">'
            .'<numFmt numFmtId="164" formatCode="#,##0"/>'
            .'<numFmt numFmtId="165" formatCode="#,##0&quot; ₫&quot;"/>'
            .'<numFmt numFmtId="166" formatCode="0.0%"/>'
            .'<numFmt numFmtId="167" formatCode="+0.0%;-0.0%;0.0%"/>'
            .'</numFmts>'
            // Fonts
            .'<fonts count="10">'
            .'<font><sz val="10"/><color rgb="FF1E293B"/><name val="Calibri"/></font>' // 0: default
            .'<font><b/><sz val="15"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' // 1: title white bold
            .'<font><i/><sz val="10"/><color rgb="FF475569"/><name val="Calibri"/></font>' // 2: subtitle italic
            .'<font><b/><sz val="10"/><color rgb="FF334155"/><name val="Calibri"/></font>' // 3: meta label / section
            .'<font><b/><sz val="10.5"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' // 4: table header white bold
            .'<font><b/><sz val="10.5"/><color rgb="FF0F172A"/><name val="Calibri"/></font>' // 5: total bold dark
            .'<font><b/><sz val="10"/><color rgb="FF047857"/><name val="Calibri"/></font>' // 6: success emerald
            .'<font><b/><sz val="10"/><color rgb="FFB45309"/><name val="Calibri"/></font>' // 7: warning amber
            .'<font><b/><sz val="10"/><color rgb="FFBE123C"/><name val="Calibri"/></font>' // 8: danger rose
            .'<font><sz val="9.5"/><color rgb="FF475569"/><name val="Consolas"/></font>' // 9: mono SKU/code
            .'</fonts>'
            // Fills (0 and 1 are reserved by Excel)
            .'<fills count="12">'
            .'<fill><patternFill patternType="none"/></fill>' // 0
            .'<fill><patternFill patternType="gray125"/></fill>' // 1
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/></patternFill></fill>' // 2: navy title
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>' // 3: slate-100 subtitle
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>' // 4: slate-200 section/total
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/></patternFill></fill>' // 5: indigo-900 header
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/></patternFill></fill>' // 6: white
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>' // 7: zebra slate-50
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/></patternFill></fill>' // 8: badge success
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFFBEB"/></patternFill></fill>' // 9: badge warning
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFF1F2"/></patternFill></fill>' // 10: badge danger
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/></patternFill></fill>' // 11: blue-100 section
            .'</fills>'
            // Borders
            .'<borders count="4">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>' // 0: none
            .'<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>' // 1: thin slate
            .'<border><left style="thin"><color rgb="FF1E3A8A"/></left><right style="thin"><color rgb="FF1E3A8A"/></right><top style="medium"><color rgb="FF1E3A8A"/></top><bottom style="medium"><color rgb="FF1E3A8A"/></bottom><diagonal/></border>' // 2: header
            .'<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="medium"><color rgb="FF1E3A8A"/></top><bottom style="double"><color rgb="FF1E3A8A"/></bottom><diagonal/></border>' // 3: total
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            // Cell formats (indices match STYLE_* constants)
            .'<cellXfs count="30">'
            // 0: DEFAULT
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: TITLE
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            // 2: SUBTITLE
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            // 3: META_LABEL
            .'<xf numFmtId="0" fontId="3" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            // 4: META_VALUE
            .'<xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 5: SECTION
            .'<xf numFmtId="0" fontId="5" fillId="11" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            // 6: HEADER
            .'<xf numFmtId="0" fontId="4" fillId="5" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 7: HEADER_RIGHT
            .'<xf numFmtId="0" fontId="4" fillId="5" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1"/></xf>'
            // 8: HEADER_CENTER
            .'<xf numFmtId="0" fontId="4" fillId="5" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 9: TEXT
            .'<xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 10: TEXT_ALT
            .'<xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 11: TEXT_CENTER
            .'<xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 12: TEXT_CENTER_ALT
            .'<xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 13: MONEY
            .'<xf numFmtId="165" fontId="0" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 14: MONEY_ALT
            .'<xf numFmtId="165" fontId="0" fillId="7" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 15: INT
            .'<xf numFmtId="164" fontId="0" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 16: INT_ALT
            .'<xf numFmtId="164" fontId="0" fillId="7" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 17: PERCENT
            .'<xf numFmtId="166" fontId="0" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 18: PERCENT_ALT
            .'<xf numFmtId="166" fontId="0" fillId="7" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 19: PERCENT_POS
            .'<xf numFmtId="167" fontId="6" fillId="8" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 20: PERCENT_NEG
            .'<xf numFmtId="167" fontId="8" fillId="10" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 21: TOTAL_LABEL
            .'<xf numFmtId="0" fontId="5" fillId="4" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 22: TOTAL_MONEY
            .'<xf numFmtId="165" fontId="5" fillId="4" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 23: TOTAL_INT
            .'<xf numFmtId="164" fontId="5" fillId="4" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 24: BADGE_SUCCESS
            .'<xf numFmtId="164" fontId="6" fillId="8" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 25: BADGE_WARNING
            .'<xf numFmtId="164" fontId="7" fillId="9" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 26: BADGE_DANGER
            .'<xf numFmtId="164" fontId="8" fillId="10" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 27: EMPTY
            .'<xf numFmtId="0" fontId="2" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 28: MONO
            .'<xf numFmtId="0" fontId="9" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 29: MONO_ALT
            .'<xf numFmtId="0" fontId="9" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    /**
     * @return array{v: int|float|string, s: int, t: string}
     */
    private function cell(int|float|string $value, int $style, string $type = 's'): array
    {
        return ['v' => $value, 's' => $style, 't' => $type];
    }

    /**
     * @return array{f: string, s: int}
     */
    private function formula(string $formula, int $style): array
    {
        return ['f' => $formula, 's' => $style];
    }

    /**
     * @return array{v: int|float|string, s: int, t: string}
     */
    private function deltaCell(mixed $delta, bool $alt, bool $invertColor): array
    {
        if ($delta === null || $delta === '') {
            return $this->cell('—', $alt ? self::STYLE_TEXT_CENTER_ALT : self::STYLE_TEXT_CENTER);
        }

        $numeric = ((float) $delta) / 100;
        $isGood = $invertColor ? $numeric <= 0 : $numeric >= 0;

        return $this->cell($numeric, $isGood ? self::STYLE_PERCENT_POS : self::STYLE_PERCENT_NEG, 'n');
    }

    private function safeSheetName(string $name): string
    {
        $cleaned = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/u', '-', $name);

        return mb_substr(trim($cleaned !== null && $cleaned !== '' ? $cleaned : 'Sheet'), 0, 31);
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function columnName(int $index): string
    {
        $name = '';
        while ($index > 0) {
            $index--;
            $name = chr(65 + ($index % 26)).$name;
            $index = intdiv($index, 26);
        }

        return $name;
    }
}
