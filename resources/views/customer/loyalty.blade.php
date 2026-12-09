@extends('layouts.client', ['title' => 'Hội viên - D&D.'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="page-heading">
        <div>
            <p class="eyebrow">CHƯƠNG TRÌNH KHÁCH HÀNG THÂN THIẾT</p>
            <h1>Hội viên của tôi</h1>
        </div>
        <a class="text-link" href="{{ route('shop.index') }}">Tiếp tục mua sắm &rarr;</a>
    </div>

    <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="rounded-3xl bg-slate-900 text-white p-6 shadow-sm">
            <p class="text-xs uppercase tracking-wider text-slate-300">Hạng hiện tại</p>
            <h2 class="text-2xl font-black mt-2">{{ $currentTier['name'] }}</h2>
            <p class="text-sm text-slate-300 mt-2">Chi tiêu 12 tháng: {{ number_format($spendVnd, 0, ',', '.') }} ₫</p>
            <p class="text-xs text-slate-400 mt-1">Hệ số tích điểm ×{{ number_format($currentTier['multiplier_basis_points'] / 10000, 1) }}</p>
        </div>
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
            <p class="text-xs uppercase tracking-wider text-slate-500">Điểm khả dụng</p>
            <p class="text-3xl font-black text-blue-700 mt-2">{{ number_format($membership->available_points, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-2">{{ number_format($membership->available_points * $loyaltyRules['point_value_vnd'], 0, ',', '.') }} ₫ giá trị đổi điểm</p>
        </div>
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
            <p class="text-xs uppercase tracking-wider text-slate-500">Điểm đang chờ</p>
            <p class="text-3xl font-black text-amber-600 mt-2">{{ number_format($membership->pending_points, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-2">Khả dụng sau {{ $loyaltyRules['pending_days'] }} ngày kể từ khi đơn hoàn thành</p>
        </div>
    </section>

    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Tiến độ lên hạng</h2>
                @if ($nextTier)
                    <p class="text-sm text-slate-600 mt-1">Mua thêm <strong class="text-blue-700">{{ number_format($spendToNextTier, 0, ',', '.') }} ₫</strong> để đạt hạng {{ $nextTier['name'] }}.</p>
                @else
                    <p class="text-sm text-emerald-700 mt-1">Bạn đang ở hạng cao nhất.</p>
                @endif
            </div>
            <div class="rounded-2xl bg-amber-50 border border-amber-100 px-4 py-3 text-right">
                <p class="text-[10px] uppercase font-bold tracking-wider text-amber-700">Điểm sắp hết hạn · 30 ngày</p>
                <p class="text-lg font-black text-amber-800">{{ number_format($pointsExpiringSoon, 0, ',', '.') }} điểm</p>
            </div>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-5">
            @foreach (collect($loyaltyRules['tiers'])->sortBy('threshold_vnd') as $tier)
                <div class="rounded-2xl border {{ $tier['name'] === $currentTier['name'] ? 'border-blue-300 bg-blue-50' : 'border-slate-100 bg-slate-50' }} p-3">
                    <p class="text-xs font-bold text-slate-800">{{ $tier['name'] }}</p>
                    <p class="text-[11px] text-slate-500 mt-1">{{ number_format($tier['threshold_vnd'], 0, ',', '.') }} ₫</p>
                    <p class="text-[11px] text-blue-700 mt-1">×{{ number_format($tier['multiplier_basis_points'] / 10000, 1) }} điểm</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Lịch sử điểm</h2>
                <p class="text-xs text-slate-500 mt-1">Mọi giao dịch được lưu trong sổ điểm hội viên.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs min-w-[640px]">
                <thead class="text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="py-3 pr-3 font-semibold">Thời gian</th>
                        <th class="py-3 pr-3 font-semibold">Giao dịch</th>
                        <th class="py-3 pr-3 font-semibold">Đơn hàng / lý do</th>
                        <th class="py-3 pr-3 font-semibold">Trạng thái</th>
                        <th class="py-3 text-right font-semibold">Điểm</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transactions as $transaction)
                        @php
                            $labels = [
                                'earn_pending' => 'Tích điểm',
                                'activate_pending' => 'Chuyển khỏi điểm chờ',
                                'earn' => 'Điểm khả dụng',
                                'redeem' => 'Đổi điểm',
                                'expire' => 'Điểm hết hạn',
                                'refund' => 'Hoàn điểm',
                                'adjustment' => 'Điều chỉnh',
                            ];
                        @endphp
                        <tr>
                            <td class="py-3 pr-3 text-slate-600 whitespace-nowrap">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                            <td class="py-3 pr-3 font-semibold text-slate-800">{{ $labels[$transaction->type] ?? $transaction->type }}</td>
                            <td class="py-3 pr-3 text-slate-600">{{ $transaction->order?->order_code ?? $transaction->reason ?? '—' }}</td>
                            <td class="py-3 pr-3 text-slate-600">
                                {{ $transaction->bucket === 'pending' ? 'Chờ' : 'Đã ghi nhận' }}
                                @if ($transaction->expires_at)
                                    <span class="block text-[10px] text-slate-400">Hết hạn {{ $transaction->expires_at->format('d/m/Y') }}</span>
                                @endif
                            </td>
                            <td class="py-3 text-right font-bold {{ $transaction->points >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                {{ $transaction->points > 0 ? '+' : '' }}{{ number_format($transaction->points, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-500">Chưa có giao dịch điểm nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $transactions->links() }}</div>
    </section>
</div>
@endsection
