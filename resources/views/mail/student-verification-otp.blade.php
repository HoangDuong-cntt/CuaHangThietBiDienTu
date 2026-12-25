<!DOCTYPE html>
@php
    $isEn = app()->getLocale() === 'en';
@endphp
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $isEn ? 'D&D Student Verification Code' : 'Mã xác minh D&D Student' }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f8fafc; margin: 0; padding: 24px; color: #0f172a;">
    <div style="max-width: 560px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;">
        <div style="background: linear-gradient(135deg, #0f172a 0%, #2563eb 100%); padding: 24px; color: #ffffff;">
            <p style="margin: 0; font-size: 12px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #bfdbfe;">
                {{ $isEn ? 'D&D Student · Student Perks' : 'D&D Student · Đặc Quyền HSSV' }}
            </p>
            <h1 style="margin: 8px 0 0; font-size: 20px; font-weight: 800;">
                {{ $isEn ? 'School Email Verification Code' : 'Mã xác minh email trường học' }}
            </h1>
        </div>
        <div style="padding: 24px;">
            <p style="margin: 0 0 12px; font-size: 14px; line-height: 1.6;">
                {{ $isEn ? 'Hello' : 'Xin chào' }} <strong>{{ $studentName }}</strong>,
            </p>
            <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #334155;">
                @if ($isEn)
                    You requested Student verification for <strong>{{ $schoolName }}</strong> at <strong>D&amp;D Store</strong>. Please enter the 6-digit OTP below to unlock Student Vouchers:
                @else
                    Bạn vừa yêu cầu xác minh tư cách Học sinh - Sinh viên cho trường <strong>{{ $schoolName }}</strong> tại <strong>D&amp;D Store</strong>. Vui lòng nhập mã OTP 6 số dưới đây để mở khóa Kho Voucher HSSV:
                @endif
            </p>
            <div style="text-align: center; margin: 24px 0; padding: 18px; background-color: #eff6ff; border: 1px dashed #60a5fa; border-radius: 12px;">
                <span style="font-size: 32px; font-weight: 900; letter-spacing: 0.25em; color: #1d4ed8;">{{ $otpCode }}</span>
            </div>
            <p style="margin: 0 0 8px; font-size: 13px; color: #475569;">
                @if ($isEn)
                    This code expires in <strong>{{ $expiresMinutes }} minutes</strong>. Do not share it with anyone.
                @else
                    Mã có hiệu lực trong <strong>{{ $expiresMinutes }} phút</strong>. Không chia sẻ mã này cho người khác.
                @endif
            </p>
            <p style="margin: 16px 0 0; font-size: 12px; color: #94a3b8;">
                {{ $isEn ? 'If you did not request this code, please ignore this email.' : 'Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này.' }}
            </p>
        </div>
    </div>
</body>
</html>
