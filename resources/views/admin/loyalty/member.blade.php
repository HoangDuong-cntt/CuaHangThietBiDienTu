@extends('layouts.admin')

@section('title', 'Chi tiết hội viên')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs text-slate-500">Quản trị &rsaquo; <a class="hover:text-blue-600" href="{{ route('admin.loyalty.members.index') }}">Hội viên</a> &rsaquo; {{ $member->name }}</p>
            <h1 class="text-2xl font-black text-slate-900 mt-1">{{ $member->name }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ $member->email }}</p>
        </div>
        <a class="text-sm font-semibold text-blue-600 hover:text-blue-800" href="{{ route('admin.loyalty.members.index') }}">&larr; Danh sách hội viên</a>
    </div>

    @if (session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc list-inside space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs uppercase tracking-wider text-slate-500">Điểm khả dụng</p>
            <p class="text-3xl font-black text-blue-700 mt-2">{{ number_format($membership->available_points, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs uppercase tracking-wider text-slate-500">Điểm đang chờ</p>
            <p class="text-3xl font-black text-amber-600 mt-2">{{ number_format($membership->pending_points, 0, ',', '.') }}</p>
        </div>
    </section>

    @if (auth()->user()->isAdmin())
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">Điều chỉnh điểm thủ công</h2>
            <p class="text-xs text-slate-500 mt-1">Mỗi lần điều chỉnh được ghi vào sổ cùng tài khoản admin và lý do.</p>
            <form action="{{ route('admin.loyalty.members.adjust', $member) }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3 mt-4">
                @csrf
                <select name="direction" required class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                    <option value="add" @selected(old('direction') === 'add')>Cộng điểm</option>
                    <option value="subtract" @selected(old('direction') === 'subtract')>Trừ điểm</option>
                </select>
                <input name="points" type="number" min="1" max="1000000000" step="1" value="{{ old('points') }}" required placeholder="Số điểm" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                <input name="reason" value="{{ old('reason') }}" required minlength="3" maxlength="255" placeholder="Lý do điều chỉnh" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm md:col-span-2">
                <button type="submit" class="md:col-span-4 justify-self-start rounded-xl bg-slate-900 hover:bg-blue-700 px-5 py-2.5 text-sm font-bold text-white">Ghi điều chỉnh</button>
            </form>
        </section>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900">Lịch sử giao dịch</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-xs">
                <thead class="bg-slate-50 text-slate-500">
                    <tr><th class="px-5 py-3">Thời gian</th><th class="px-5 py-3">Loại</th><th class="px-5 py-3">Đơn hàng / lý do</th><th class="px-5 py-3">Người thực hiện</th><th class="px-5 py-3">Hết hạn</th><th class="px-5 py-3 text-right">Điểm</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transactions as $transaction)
                        @php
                            $labels = [
                                'earn_pending' => 'Tích điểm chờ',
                                'activate_pending' => 'Rời điểm chờ',
                                'earn' => 'Điểm khả dụng',
                                'redeem' => 'Đổi điểm',
                                'expire' => 'Hết hạn',
                                'refund' => 'Hoàn điểm',
                                'adjustment' => 'Điều chỉnh',
                            ];
                        @endphp
                        <tr>
                            <td class="px-5 py-3 whitespace-nowrap text-slate-600">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-800">{{ $labels[$transaction->type] ?? $transaction->type }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $transaction->order?->order_code ?? $transaction->reason ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $transaction->createdBy?->name ?? 'Hệ thống' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $transaction->expires_at?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-5 py-3 text-right font-bold {{ $transaction->points >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $transaction->points > 0 ? '+' : '' }}{{ number_format($transaction->points, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Chưa có giao dịch điểm.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">{{ $transactions->links() }}</div>
    </section>
</div>
@endsection
