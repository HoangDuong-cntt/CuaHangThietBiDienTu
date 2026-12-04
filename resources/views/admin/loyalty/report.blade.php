@extends('layouts.admin')

@section('title', 'Báo cáo điểm hội viên')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs text-slate-500">Quản trị &rsaquo; Hội viên tích điểm</p>
            <h1 class="text-2xl font-black text-slate-900 mt-1">Báo cáo điểm</h1>
        </div>
        <nav class="flex flex-wrap gap-2 text-xs font-semibold">
            <a class="px-3 py-2 rounded-lg bg-white border border-slate-200 text-slate-700" href="{{ route('admin.loyalty.rules.edit') }}">Cấu hình</a>
            <a class="px-3 py-2 rounded-lg bg-white border border-slate-200 text-slate-700" href="{{ route('admin.loyalty.members.index') }}">Hội viên</a>
            <a class="px-3 py-2 rounded-lg bg-blue-600 text-white" href="{{ route('admin.loyalty.reports') }}">Báo cáo</a>
        </nav>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs uppercase tracking-wider text-slate-500">Hội viên</p>
            <p class="text-3xl font-black text-slate-900 mt-2">{{ number_format($memberCount, 0, ',', '.') }}</p>
        </article>
        <article class="rounded-2xl border border-blue-200 bg-blue-50 p-5 shadow-xs">
            <p class="text-xs uppercase tracking-wider text-blue-700">Điểm đã phát</p>
            <p class="text-3xl font-black text-blue-800 mt-2">{{ number_format($issuedPoints, 0, ',', '.') }}</p>
            <p class="text-[11px] text-blue-700 mt-1">Gồm điểm đơn hàng và cộng thủ công</p>
        </article>
        <article class="rounded-2xl border border-violet-200 bg-violet-50 p-5 shadow-xs">
            <p class="text-xs uppercase tracking-wider text-violet-700">Điểm đã dùng</p>
            <p class="text-3xl font-black text-violet-800 mt-2">{{ number_format($usedPoints, 0, ',', '.') }}</p>
        </article>
        <article class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-xs">
            <p class="text-xs uppercase tracking-wider text-emerald-700">Điểm còn tồn</p>
            <p class="text-3xl font-black text-emerald-800 mt-2">{{ number_format($outstandingPoints, 0, ',', '.') }}</p>
            <p class="text-[11px] text-emerald-700 mt-1">Điểm khả dụng và điểm đang chờ</p>
        </article>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <h2 class="text-sm font-bold text-slate-900">Đối chiếu sổ điểm</h2>
        <p class="text-xs text-slate-600 mt-2">Điểm hết hạn đã ghi nhận: <strong class="text-rose-700">{{ number_format($expiredPoints, 0, ',', '.') }}</strong></p>
        <p class="text-[11px] text-slate-500 mt-2">Số tồn lấy từ số dư hội viên; mọi thay đổi điểm được ghi thành giao dịch và có phân bổ nguồn điểm khi sử dụng.</p>
    </section>
</div>
@endsection
