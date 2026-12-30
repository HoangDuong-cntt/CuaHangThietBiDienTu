<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Đã có hàng lại: {{ $product?->name ?? 'Sản phẩm' }}</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f8fafc; font-family: Arial, Helvetica, sans-serif; color: #0f172a; line-height: 1.6;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;">
        <div style="background-color: #0f172a; padding: 20px 28px; color: #ffffff;">
            <p style="margin: 0; font-size: 12px; letter-spacing: 0.1em; text-transform: uppercase; color: #93c5fd; font-weight: bold;">
                {{ config('app.name') }}
            </p>
            <h1 style="margin: 6px 0 0; font-size: 20px; line-height: 1.3; color: #ffffff;">
                Tin vui! Sản phẩm bạn chờ đã có hàng lại
            </h1>
        </div>

        <div style="padding: 28px;">
            <p style="margin-top: 0;">
                Xin chào <strong>{{ $subscription->customer_name ?: 'Quý khách' }}</strong>,
            </p>
            <p>
                Phiên bản sản phẩm bạn đã đăng ký nhận thông báo tại <strong>{{ config('app.name') }}</strong> hiện đã nhập kho trở lại và sẵn sàng để đặt mua:
            </p>

            <div style="margin: 20px 0; padding: 18px 20px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
                <p style="margin: 0 0 6px; font-size: 16px; font-weight: bold; color: #0f172a;">
                    {{ $product?->name ?? 'Sản phẩm' }}
                </p>
                @if($variantLabel !== '')
                    <p style="margin: 0 0 6px; font-size: 13px; color: #475569;">
                        Phiên bản: <strong>{{ $variantLabel }}</strong>
                    </p>
                @endif
                @if($variant?->sku)
                    <p style="margin: 0 0 8px; font-size: 12px; color: #64748b;">
                        Mã SKU: {{ $variant->sku }}
                    </p>
                @endif
                <p style="margin: 0; font-size: 18px; font-weight: bold; color: #2563eb;">
                    Giá hiện tại: {{ number_format($currentPrice, 0, ',', '.') }} ₫
                </p>
            </div>

            <div style="margin: 24px 0; text-align: center;">
                <a href="{{ $productUrl }}"
                   style="display: inline-block; padding: 13px 28px; background-color: #2563eb; color: #ffffff; text-decoration: none; border-radius: 9999px; font-weight: bold; font-size: 14px;">
                    Xem &amp; Mua ngay
                </a>
            </div>

            <p style="font-size: 13px; color: #475569; margin-bottom: 18px;">
                <em>Lưu ý: Số lượng hàng nhập về có hạn và có thể thay đổi nhanh chóng theo lượt đặt mua thực tế.</em>
            </p>

            <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 20px 0;">

            <p style="font-size: 12px; color: #64748b; margin-bottom: 0;">
                Bạn nhận được email này vì đã đăng ký theo dõi tình trạng hàng tại {{ config('app.name') }}.
                Nếu không còn nhu cầu, bạn có thể
                <a href="{{ $unsubscribeUrl }}" style="color: #2563eb; text-decoration: underline;">hủy đăng ký nhận thông báo tại đây</a>.
            </p>
        </div>
    </div>
</body>
</html>
