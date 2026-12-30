<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>Sản phẩm đặt trước đã về hàng!</title>
</head>
<body style="font-family: Arial, sans-serif; color: #172033; line-height: 1.6;">
    <h1 style="color: #047857;">Sản phẩm bạn đặt trước đã nhập về chính thức!</h1>
    <p>Xin chào <strong>{{ $preorder->customer_name }}</strong>,</p>
    <p>
        Tin vui! <strong>{{ $preorder->product?->name }}</strong> đã chính thức về kho tại {{ config('app.name') }}.
        Với suất đặt trước <strong>{{ $preorder->preorder_code }}</strong>, bạn được <strong>quyền ưu tiên mua và xác nhận thanh toán trước {{ $preorder->product?->preorderPriorityHours() ?? 24 }} giờ</strong> so với khách chưa đặt trước.
    </p>

    <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 10px; padding: 14px 16px; margin: 16px 0;">
        <p style="margin: 0 0 6px;"><strong>Mã suất ưu tiên:</strong> {{ $preorder->preorder_code }}</p>
        <p style="margin: 0 0 6px;"><strong>Sản phẩm:</strong> {{ $preorder->product?->name }} ({{ $preorder->variantLabel() }}) × {{ $preorder->quantity }}</p>
        @if($preorder->priority_expires_at)
            <p style="margin: 0 0 6px; color: #b45309;"><strong>Hạn xác nhận ưu tiên:</strong> Trước {{ $preorder->priority_expires_at->format('H:i d/m/Y') }} (sau mốc này sản phẩm sẽ mở bán đại trà)</p>
        @endif
        @if($preorder->product?->preorder_perk_text)
            <p style="margin: 0; color: #047857;"><strong>Ưu đãi đặt trước:</strong> {{ $preorder->product->preorder_perk_text }}</p>
        @endif
    </div>

    <p>
        <a href="{{ route('preorders.claim', ['token' => $preorder->access_token]) }}"
           style="display: inline-block; background: #059669; color: #ffffff; text-decoration: none; font-weight: bold; padding: 12px 20px; border-radius: 8px;">
            Xác nhận mua &amp; Thanh toán ưu tiên ngay
        </a>
    </p>

    <p style="font-size: 13px; color: #64748b;">
        Lưu ý: Đây là liên kết ưu tiên riêng cho suất đặt trước của bạn. Vui lòng không chia sẻ liên kết này cho người khác.
    </p>
</body>
</html>
