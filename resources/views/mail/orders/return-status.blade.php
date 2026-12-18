<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $headline }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #172033; line-height: 1.6;">
    <h1>{{ $headline }}</h1>
    <p>Xin chào {{ $returnRequest->order?->receiver_name ?? $returnRequest->order?->user?->name ?? 'Quý khách' }},</p>
    <p>{{ $summaryMessage }}</p>

    <p>
        <strong>Mã đơn hàng:</strong> {{ $returnRequest->order?->order_code }}<br>
        <strong>Mã yêu cầu trả hàng:</strong> #{{ $returnRequest->id }}<br>
        <strong>Loại yêu cầu:</strong> {{ $returnRequest->requestTypeLabel() }}<br>
        <strong>Trạng thái hiện tại:</strong> {{ $returnRequest->statusLabel() }}
    </p>

    @if ($returnRequest->items->isNotEmpty())
        <h2>Sản phẩm trong yêu cầu trả hàng</h2>
        <ul>
            @foreach ($returnRequest->items as $returnItem)
                <li>{{ $returnItem->orderItem?->product_name }} × {{ $returnItem->quantity }}</li>
            @endforeach
        </ul>
    @endif

    @if ($returnRequest->admin_note)
        <p><strong>Ghi chú từ cửa hàng:</strong> {{ $returnRequest->admin_note }}</p>
    @endif

    @if ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_REFUNDED)
        <p style="color: #047857;">
            <strong>Số tiền hoàn:</strong> {{ number_format((float) $returnRequest->refund_amount, 0, ',', '.') }} ₫
            @if ((float) $returnRequest->refund_shipping_fee > 0)
                (gồm {{ number_format((float) $returnRequest->refund_shipping_fee, 0, ',', '.') }} ₫ phí giao hàng)
            @endif
            <br>
            <strong>Hình thức hoàn:</strong> {{ $returnRequest->refund_method === 'bank_transfer' ? 'Chuyển khoản' : 'Tiền mặt' }}
            @if ($returnRequest->refund_reference)
                · <strong>Mã giao dịch:</strong> {{ $returnRequest->refund_reference }}
            @endif
        </p>
    @endif

    @if ($returnRequest->order)
        <p>
            <a href="{{ route('orders.show', ['orderCode' => $returnRequest->order->order_code]) }}">
                Xem chi tiết đơn hàng &amp; tiến độ trả hàng
            </a>
        </p>
    @endif

    <p>Nếu cần hỗ trợ thêm, vui lòng liên hệ bộ phận CSKH của cửa hàng.</p>
</body>
</html>
