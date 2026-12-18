<!DOCTYPE html>
@php
    $isEn = app()->getLocale() === 'en';
@endphp
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $isEn ? 'Order Status Update' : $statusLabel.' đơn hàng' }} {{ $order->order_code }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #172033; line-height: 1.6;">
    <h1>{{ $isEn ? 'Order Status Update: '.$statusLabel : $statusLabel.' đơn hàng' }}</h1>
    <p>{{ $isEn ? 'Hello' : 'Xin chào' }} {{ $order->receiver_name }},</p>
    <p>
        @if ($isEn)
            Your order <strong>{{ $order->order_code }}</strong> has been updated to: <strong>{{ $statusLabel }}</strong>.
        @else
            Đơn hàng <strong>{{ $order->order_code }}</strong> của bạn đã được cập nhật: <strong>{{ $statusLabel }}</strong>.
        @endif
    </p>

    @if ($order->status === 'delivered')
        <h2>{{ $isEn ? 'Device Warranty Codes' : 'Mã bảo hành thiết bị' }}</h2>
        @foreach ($order->items as $item)
            @foreach ($item->devices as $device)
                <p>
                    {{ $item->product_name }}:
                    <strong>{{ $device->warranty_code }}</strong>
                    — <a href="{{ route('warranty.form', ['identifier' => $device->warranty_code]) }}">{{ $isEn ? 'Warranty Lookup' : 'Tra cứu bảo hành' }}</a>
                </p>
            @endforeach
        @endforeach
    @endif

    @if ($order->status === 'cancelled')
        <p>{{ $isEn ? 'Cancellation reason' : 'Lý do hủy' }}: {{ $order->cancel_reason }}</p>
    @endif

    <p><strong>{{ $isEn ? 'Total order value' : 'Tổng giá trị đơn hàng' }}: {{ number_format($order->total_amount, 0, ',', '.') }} ₫</strong></p>
    <p>{{ $isEn ? 'Shipping address' : 'Địa chỉ nhận hàng' }}: {{ $order->shipping_address }}</p>
    <p>{{ $isEn ? 'If you need assistance, please contact our store.' : 'Nếu cần hỗ trợ, vui lòng liên hệ cửa hàng.' }}</p>
</body>
</html>
