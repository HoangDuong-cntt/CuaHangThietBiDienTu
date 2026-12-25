<!DOCTYPE html>
@php
    $isEn = app()->getLocale() === 'en';
@endphp
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $isEn ? 'Order Confirmation' : 'Xác nhận đơn hàng' }} {{ $order->order_code }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #172033; line-height: 1.6;">
    <h1>{{ $isEn ? 'Your Order Has Been Received' : 'Đơn hàng đã được tiếp nhận' }}</h1>
    <p>{{ $isEn ? 'Hello' : 'Xin chào' }} {{ $order->receiver_name }},</p>
    <p>
        @if ($isEn)
            D&D. has received your order <strong>{{ $order->order_code }}</strong>.
        @else
            D&D. đã nhận đơn hàng <strong>{{ $order->order_code }}</strong>.
        @endif
    </p>
    <table style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th style="padding: 8px; border-bottom: 1px solid #ddd; text-align: left;">{{ $isEn ? 'Product' : 'Sản phẩm' }}</th>
                <th style="padding: 8px; border-bottom: 1px solid #ddd;">{{ $isEn ? 'Quantity' : 'Số lượng' }}</th>
                <th style="padding: 8px; border-bottom: 1px solid #ddd; text-align: right;">{{ $isEn ? 'Total' : 'Thành tiền' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td style="padding: 8px; border-bottom: 1px solid #eee;">{{ $item->product_name }} {{ $item->variant_info ? ' - '.$item->variant_info : '' }}</td>
                    <td style="padding: 8px; border-bottom: 1px solid #eee; text-align: center;">{{ $item->quantity }}</td>
                    <td style="padding: 8px; border-bottom: 1px solid #eee; text-align: right;">{{ number_format($item->total_price, 0, ',', '.') }} ₫</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p><strong>{{ $isEn ? 'Total payment' : 'Tổng thanh toán' }}: {{ number_format($order->total_amount, 0, ',', '.') }} ₫</strong></p>
    <p>{{ $isEn ? 'Shipping address' : 'Địa chỉ nhận hàng' }}: {{ $order->shipping_address }}</p>
    <p>{{ $isEn ? 'Your PDF invoice is attached to this email.' : 'Hóa đơn PDF được đính kèm trong email này.' }}</p>
    <p>{{ $isEn ? 'Thank you for shopping at D&D.' : 'Cảm ơn bạn đã mua sắm tại D&D.' }}</p>
</body>
</html>
