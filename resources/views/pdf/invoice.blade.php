<!DOCTYPE html>
@php
    $isEn = app()->getLocale() === 'en';
@endphp
<html lang="{{ app()->getLocale() }}">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>{{ $isEn ? 'Invoice' : 'Hóa đơn' }} {{ $order->order_code }}</title>
    <style>
        body {
            color: #172033;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
        }

        h1 {
            margin-bottom: 4px;
            color: #1747b0;
            font-size: 24px;
        }

        .muted {
            color: #68758d;
        }

        .details {
            margin: 24px 0;
        }

        .details td {
            padding: 5px 16px 5px 0;
            vertical-align: top;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
        }

        .items th,
        .items td {
            padding: 10px 8px;
            border-bottom: 1px solid #dce2ed;
            text-align: left;
        }

        .items th:last-child,
        .items td:last-child {
            text-align: right;
        }

        .totals {
            width: 45%;
            margin: 16px 0 0 auto;
        }

        .totals td {
            padding: 6px;
            text-align: right;
        }

        .grand-total {
            color: #1747b0;
            font-size: 15px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <h1>{{ $isEn ? 'SALES INVOICE' : 'HÓA ĐƠN BÁN HÀNG' }}</h1>
    <p class="muted">{{ $isEn ? 'D&D. · Authentic Tech Devices' : 'D&D. · Thiết bị công nghệ chính hãng' }}</p>

    <table class="details">
        <tr><td><strong>{{ $isEn ? 'Order Code' : 'Mã đơn hàng' }}</strong></td><td>{{ $order->order_code }}</td></tr>
        <tr><td><strong>{{ $isEn ? 'Order Date' : 'Ngày lập' }}</strong></td><td>{{ $order->created_at->format('d/m/Y H:i') }}</td></tr>
        <tr><td><strong>{{ $isEn ? 'Customer' : 'Khách hàng' }}</strong></td><td>{{ $order->receiver_name }}</td></tr>
        <tr><td><strong>{{ $isEn ? 'Phone' : 'Số điện thoại' }}</strong></td><td>{{ $order->receiver_phone }}</td></tr>
        <tr><td><strong>{{ $isEn ? 'Shipping Address' : 'Địa chỉ nhận' }}</strong></td><td>{{ $order->shipping_address }}</td></tr>
        <tr><td><strong>{{ $isEn ? 'Shipping Method' : 'Đơn vị vận chuyển' }}</strong></td><td>{{ $order->shipping_method }}</td></tr>
        <tr><td><strong>{{ $isEn ? 'Payment Method' : 'Phương thức' }}</strong></td><td>{{ $order->paymentMethodLabel() }}</td></tr>
        @if ($order->invoice_requested)
            <tr><td colspan="2" style="padding-top: 12px;"><strong>{{ $isEn ? 'VAT INVOICE INFORMATION' : 'THÔNG TIN XUẤT HÓA ĐƠN GTGT (VAT)' }}</strong></td></tr>
            <tr><td><strong>{{ $isEn ? 'Company Name' : 'Tên công ty' }}</strong></td><td>{{ $order->invoice_company_name }}</td></tr>
            <tr><td><strong>{{ $isEn ? 'Tax Code' : 'Mã số thuế' }}</strong></td><td>{{ $order->invoice_tax_code }}</td></tr>
            <tr><td><strong>{{ $isEn ? 'Company Address' : 'Địa chỉ xuất HĐ' }}</strong></td><td>{{ $order->invoice_address }}</td></tr>
            <tr><td><strong>{{ $isEn ? 'E-Invoice Email' : 'Email nhận HĐĐT' }}</strong></td><td>{{ $order->invoice_email }}</td></tr>
        @endif
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>{{ $isEn ? 'Product' : 'Sản phẩm' }}</th>
                <th>{{ $isEn ? 'Qty' : 'Số lượng' }}</th>
                <th>{{ $isEn ? 'Unit Price' : 'Đơn giá' }}</th>
                <th>{{ $isEn ? 'Total' : 'Thành tiền' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>
                        {{ $item->product_name }} {{ $item->variant_info ? ' - '.$item->variant_info : '' }}
                        @foreach ($item->devices as $device)
                            @if ($device->warranty_code)
                                <br><span class="muted">{{ $isEn ? 'Warranty code' : 'Mã bảo hành' }}: {{ $device->warranty_code }}</span>
                                <br><span class="muted">{{ $isEn ? 'Lookup' : 'Tra cứu' }}: {{ route('warranty.form', ['identifier' => $device->warranty_code]) }}</span>
                            @endif
                        @endforeach
                    </td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ number_format($item->unit_price, 0, ',', '.') }} ₫</td>
                    <td>{{ number_format($item->total_price, 0, ',', '.') }} ₫</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($order->gifts && $order->gifts->isNotEmpty())
        <div style="margin-top: 16px;">
            <p style="margin: 0 0 6px;"><strong>{{ $isEn ? 'INCLUDED GIFTS & PROMOTIONS' : 'QUÀ TẶNG & ƯU ĐÃI KÈM ĐƠN' }}</strong></p>
            @foreach ($order->gifts as $gift)
                <p style="margin: 2px 0;" class="muted">
                    • {{ $gift->title }}@if($gift->quantity > 1) ×{{ $gift->quantity }}@endif
                    @if ((float) $gift->discount_amount > 0)
                        (-{{ number_format($gift->discount_amount, 0, ',', '.') }} ₫)
                    @endif
                </p>
            @endforeach
        </div>
    @endif

    <table class="totals">
        <tr><td>{{ $isEn ? 'Subtotal' : 'Tạm tính' }}</td><td>{{ number_format($order->subtotal, 0, ',', '.') }} ₫</td></tr>
        <tr><td>{{ $isEn ? 'Discount' : 'Giảm giá' }}</td><td>-{{ number_format($order->discount_amount, 0, ',', '.') }} ₫</td></tr>
        @if ((float) $order->loyalty_discount_amount > 0)
            <tr><td>{{ $isEn ? 'Loyalty Points Discount' : 'Đổi điểm hội viên' }}</td><td>-{{ number_format($order->loyalty_discount_amount, 0, ',', '.') }} ₫</td></tr>
        @endif
        <tr><td>{{ $isEn ? 'Shipping Fee' : 'Phí vận chuyển' }}</td><td>{{ number_format($order->shipping_fee, 0, ',', '.') }} ₫</td></tr>
        <tr class="grand-total"><td>{{ $isEn ? 'Grand Total' : 'Tổng thanh toán' }}</td><td>{{ number_format($order->total_amount, 0, ',', '.') }} ₫</td></tr>
    </table>
</body>
</html>
