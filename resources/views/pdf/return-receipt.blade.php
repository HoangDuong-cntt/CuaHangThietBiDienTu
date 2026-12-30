<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Phiếu xác nhận hoàn hàng #{{ $returnRequest->id }}</title>
    <style>
        body {
            color: #172033;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
        }

        h1 {
            margin-bottom: 4px;
            color: #1747b0;
            font-size: 20px;
        }

        .muted {
            color: #68758d;
        }

        .details {
            width: 100%;
            margin: 18px 0;
        }

        .details td {
            padding: 4px 12px 4px 0;
            vertical-align: top;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        .items th,
        .items td {
            padding: 8px;
            border-bottom: 1px solid #dce2ed;
            text-align: left;
        }

        .items th {
            background: #f8fafc;
        }

        .summary-box {
            margin-top: 18px;
            padding: 12px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
        }

        .split-reason-line {
            margin-bottom: 3px;
            line-height: 1.45;
        }

        .type-pill {
            display: inline-block;
            padding: 1px 6px;
            border: 1px solid #c7d2fe;
            background: #eef2ff;
            color: #3730a3;
            font-size: 11px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    @php
        $hasMultipleUnits = $returnRequest->hasMultipleUnits();
        $splitUnitRows = [];
        if ($hasMultipleUnits) {
            foreach ($returnRequest->items as $returnItem) {
                $productName = $returnItem->orderItem?->product_name ?? 'Sản phẩm';
                $itemQty = (int) $returnItem->quantity;
                foreach ($returnItem->unitBreakdown($returnRequest->status, $returnRequest->request_type) as $unit) {
                    $splitUnitRows[] = [
                        'product_name' => $productName,
                        'item_quantity' => $itemQty,
                        'unit' => $unit,
                    ];
                }
            }
        }
    @endphp

    <h1>PHIẾU XÁC NHẬN HOÀN HÀNG / HOÀN TIỀN</h1>
    <p class="muted">D&amp;D. · Thiết bị công nghệ chính hãng</p>

    <table class="details">
        <tr>
            <td><strong>Mã yêu cầu:</strong></td>
            <td>#{{ $returnRequest->id }}</td>
            <td><strong>Trạng thái:</strong></td>
            <td>{{ $returnRequest->statusLabel() }}</td>
        </tr>
        <tr>
            <td><strong>Mã đơn hàng:</strong></td>
            <td>{{ $returnRequest->order?->order_code }}</td>
            @if ($hasMultipleUnits)
                <td><strong>Tổng số sản phẩm trả:</strong></td>
                <td>{{ $returnRequest->totalUnitsCount() }} sản phẩm</td>
            @else
                <td><strong>Loại yêu cầu:</strong></td>
                <td>{{ $returnRequest->requestTypeLabel() }}</td>
            @endif
        </tr>
        @if ($hasMultipleUnits)
            <tr>
                <td><strong>Loại yêu cầu:</strong></td>
                <td colspan="3">
                    @foreach ($splitUnitRows as $row)
                        @php
                            $u = $row['unit'];
                            $unitCode = $u['warranty_code'] ?: $u['imei_or_serial'];
                            $unitSuffix = $row['item_quantity'] > 1 ? ' (Máy #'.$u['unit_index'].')' : '';
                            $codeSuffix = $unitCode ? ' ['.$unitCode.']' : '';
                        @endphp
                        <div class="split-reason-line">
                            • <strong>{{ $row['product_name'] }}</strong>{{ $unitSuffix }}{{ $codeSuffix }}:
                            <span class="type-pill">{{ $u['request_type_label'] }}</span>
                        </div>
                    @endforeach
                </td>
            </tr>
        @endif
        <tr>
            <td><strong>Khách hàng:</strong></td>
            <td>{{ $returnRequest->order?->user?->name }}</td>
            <td><strong>Ngày gửi yêu cầu:</strong></td>
            <td>{{ $returnRequest->created_at?->format('d/m/Y H:i') }}</td>
        </tr>
        @if ($returnRequest->receivedBranch)
            <tr>
                <td><strong>Chi nhánh tiếp nhận:</strong></td>
                <td>{{ $returnRequest->receivedBranch->name }}</td>
                <td><strong>Thời gian nhận:</strong></td>
                <td>{{ $returnRequest->received_at?->format('d/m/Y H:i') }}</td>
            </tr>
        @endif
        @if ($returnRequest->customer_tracking_code)
            <tr>
                <td><strong>Mã vận đơn gửi trả:</strong></td>
                <td colspan="3">{{ $returnRequest->customer_tracking_code }}</td>
            </tr>
        @endif
    </table>

    <p><strong>Lý do của khách hàng:</strong> {{ $returnRequest->reason }}</p>

    <table class="items">
        @if ($hasMultipleUnits)
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Loại yêu cầu</th>
                    <th>Trạng thái</th>
                    <th>Kết quả kiểm tra</th>
                    <th>Ghi chú kiểm tra</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($splitUnitRows as $row)
                    @php
                        $u = $row['unit'];
                        $unitCode = $u['warranty_code'] ?: $u['imei_or_serial'];
                        $unitMeta = $row['item_quantity'] > 1
                            ? ('Máy #'.$u['unit_index'].($unitCode ? ' · '.$unitCode : ''))
                            : ($unitCode ?: '');
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $row['product_name'] }}</strong>
                            @if ($unitMeta !== '')
                                <br><small>{{ $unitMeta }}</small>
                            @endif
                            @if (! empty($u['note']))
                                <br><small class="muted">Ghi chú khách: {{ $u['note'] }}</small>
                            @endif
                        </td>
                        <td><span class="type-pill">{{ $u['request_type_label'] }}</span></td>
                        <td>{{ $u['status_label'] }}</td>
                        <td>{{ $u['disposition_label'] }}</td>
                        <td>{{ $u['inspection_note'] ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        @else
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Số lượng trả</th>
                    <th>Kết quả kiểm tra</th>
                    <th>Ghi chú kiểm tra</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($returnRequest->items as $returnItem)
                    <tr>
                        <td>
                            {{ $returnItem->orderItem?->product_name }}
                            @if (! empty($returnItem->unit_evidences))
                                @foreach ($returnItem->unit_evidences as $unitIdx => $unit)
                                    <br>
                                    <small>
                                        Máy #{{ $unit['unit_index'] ?? ($unitIdx + 1) }}
                                        @if (! empty($unit['warranty_code']))
                                            ({{ $unit['warranty_code'] }})
                                        @elseif (! empty($unit['imei_or_serial']))
                                            ({{ $unit['imei_or_serial'] }})
                                        @endif
                                        @if (! empty($unit['note']))
                                            : {{ $unit['note'] }}
                                        @endif
                                    </small>
                                @endforeach
                            @endif
                        </td>
                        <td>{{ $returnItem->quantity }}</td>
                        <td>{{ $returnItem->dispositionLabel() }}</td>
                        <td>{{ $returnItem->inspection_note ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        @endif
    </table>

    @if ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_REFUNDED)
        <div class="summary-box">
            <p><strong>Thông tin hoàn tiền đã ghi nhận</strong></p>
            <p>
                Số tiền hoàn: <strong>{{ number_format((float) $returnRequest->refund_amount, 0, ',', '.') }} ₫</strong>
                @if ((float) $returnRequest->refund_shipping_fee > 0)
                    (bao gồm {{ number_format((float) $returnRequest->refund_shipping_fee, 0, ',', '.') }} ₫ phí giao hàng)
                @endif
            </p>
            <p>Phương thức hoàn: {{ $returnRequest->refund_method === 'bank_transfer' ? 'Chuyển khoản' : 'Tiền mặt' }}</p>
            @if ($returnRequest->refund_reference)
                <p>Mã giao dịch đối soát: {{ $returnRequest->refund_reference }}</p>
            @endif
            @if ($returnRequest->hasRefundBankDetails())
                <p>Tài khoản nhận của khách: {{ $returnRequest->refund_bank_name }} - {{ $returnRequest->refund_bank_account_number }} ({{ $returnRequest->refund_bank_account_name }})</p>
            @endif
            @if ((int) $returnRequest->loyalty_points_refunded > 0)
                <p>Điểm loyalty đã hoàn lại: +{{ number_format($returnRequest->loyalty_points_refunded) }} điểm</p>
            @endif
            @if ((int) $returnRequest->loyalty_points_clawed_back > 0)
                <p>Điểm tích lũy đã thu hồi: -{{ number_format($returnRequest->loyalty_points_clawed_back) }} điểm</p>
            @endif
            <p>Thời gian hoàn tiền: {{ $returnRequest->refunded_at?->format('d/m/Y H:i') }}</p>
        </div>
    @endif
</body>
</html>
