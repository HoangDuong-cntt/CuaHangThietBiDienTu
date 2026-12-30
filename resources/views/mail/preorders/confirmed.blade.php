<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>Xác nhận giữ suất đặt trước</title>
</head>
<body style="font-family: Arial, sans-serif; color: #172033; line-height: 1.6;">
    <h1 style="color: #1d4ed8;">Xác nhận đăng ký Đặt trước (Pre-order) thành công</h1>
    <p>Xin chào <strong>{{ $preorder->customer_name }}</strong>,</p>
    <p>
        Cảm ơn bạn đã đăng ký giữ suất đặt trước sản phẩm <strong>{{ $preorder->product?->name }}</strong> tại {{ config('app.name') }}.
        Khi sản phẩm được cửa hàng nhập về chính thức, chúng tôi sẽ thông báo ngay để bạn <strong>mua và xác nhận thanh toán ưu tiên trước {{ $preorder->product?->preorderPriorityHours() ?? 24 }} giờ</strong> so với khách chưa đặt trước.
    </p>

    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; margin: 16px 0;">
        <p style="margin: 0 0 6px;"><strong>Mã đặt trước:</strong> {{ $preorder->preorder_code }}</p>
        <p style="margin: 0 0 6px;"><strong>Sản phẩm:</strong> {{ $preorder->product?->name }} ({{ $preorder->variantLabel() }})</p>
        <p style="margin: 0 0 6px;"><strong>Số lượng giữ suất:</strong> {{ $preorder->quantity }}</p>
        <p style="margin: 0 0 6px;"><strong>Hình thức nhận dự kiến:</strong> {{ $preorder->fulfillmentLabel() }}@if($preorder->preferredBranch) · {{ $preorder->preferredBranch->name }}@endif</p>
        @if($preorder->product?->preorder_release_at)
            <p style="margin: 0 0 6px;"><strong>Dự kiến mở bán / hàng về:</strong> {{ $preorder->product->preorder_release_at->format('H:i d/m/Y') }}</p>
        @endif
        @if($preorder->product?->preorder_perk_text)
            <p style="margin: 0; color: #047857;"><strong>Ưu đãi giữ suất:</strong> {{ $preorder->product->preorder_perk_text }}</p>
        @endif
    </div>

    <p>
        <a href="{{ route('preorders.claim', ['token' => $preorder->access_token]) }}"
           style="display: inline-block; background: #2563eb; color: #ffffff; text-decoration: none; font-weight: bold; padding: 10px 18px; border-radius: 8px;">
            Theo dõi trạng thái suất đặt trước
        </a>
    </p>

    <p style="font-size: 13px; color: #64748b;">
        Bạn cũng có thể tra cứu bất cứ lúc nào tại trang Đặt trước bằng mã <strong>{{ $preorder->preorder_code }}</strong> và số điện thoại <strong>{{ $preorder->customer_phone }}</strong>.
    </p>
</body>
</html>
