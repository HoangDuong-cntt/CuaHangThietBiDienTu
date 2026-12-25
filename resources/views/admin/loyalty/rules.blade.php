@extends('layouts.admin')

@section('title', 'Cấu hình hội viên')

@section('content')
<div class="space-y-6 max-w-6xl">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs text-slate-500">Quản trị &rsaquo; Hội viên tích điểm</p>
            <h1 class="text-2xl font-black text-slate-900 mt-1">Cấu hình chương trình</h1>
            <p class="text-sm text-slate-500 mt-1">Các quy tắc mới áp dụng cho giao dịch phát sinh sau khi lưu.</p>
        </div>
        <nav class="flex flex-wrap gap-2 text-xs font-semibold">
            <a class="px-3 py-2 rounded-lg bg-blue-600 text-white" href="{{ route('admin.loyalty.rules.edit') }}">Cấu hình</a>
            <a class="px-3 py-2 rounded-lg bg-white border border-slate-200 text-slate-700" href="{{ route('admin.loyalty.members.index') }}">Hội viên</a>
            <a class="px-3 py-2 rounded-lg bg-white border border-slate-200 text-slate-700" href="{{ route('admin.loyalty.reports') }}">Báo cáo</a>
        </nav>
    </div>

    @if (session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc list-inside space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ route('admin.loyalty.rules.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        <section class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">Quy tắc điểm</h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ([
                    'vnd_per_point' => ['label' => 'Chi tiêu để nhận 1 điểm (₫)', 'min' => 1],
                    'point_value_vnd' => ['label' => 'Giá trị 1 điểm (₫)', 'min' => 1],
                    'maximum_redemption_percent' => ['label' => 'Tỷ lệ đổi điểm tối đa (%)', 'min' => 0],
                ] as $key => $field)
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5" for="{{ $key }}">{{ $field['label'] }}</label>
                        @if ($key === 'maximum_redemption_percent')
                            <input id="{{ $key }}" name="{{ $key }}" type="number" min="{{ $field['min'] }}" step="1" required
                                   value="{{ old($key, $rules[$key]) }}"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none">
                        @else
                            <input id="{{ $key }}" name="{{ $key }}" type="text" inputmode="numeric" data-vnd-input required
                                   value="{{ \App\Support\MoneyFormat::input(old($key, $rules[$key])) }}"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-mono focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none">
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-slate-500">Tỷ lệ đổi điểm phải từ 0 đến 100%. Điểm tích lũy không hết hạn.</p>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">Hạng hội viên</h2>
                    <p class="text-xs text-slate-500 mt-1">Chi tiêu xét hạng là tiền hàng thực trả trong 12 tháng gần nhất.</p>
                </div>
                <span class="text-[11px] text-slate-500">Cần giữ một hạng có ngưỡng 0 ₫</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[620px] text-left text-xs">
                    <thead class="text-slate-500 border-b border-slate-100">
                        <tr><th class="py-2 pr-3">Tên hạng</th><th class="py-2 pr-3">Ngưỡng chi tiêu 12 tháng (₫)</th><th class="py-2">Hệ số tích điểm</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach (old('tiers', collect($rules['tiers'])->map(fn (array $tier): array => [
                            'name' => $tier['name'],
                            'threshold_vnd' => $tier['threshold_vnd'],
                            'multiplier' => $tier['multiplier_basis_points'] / 10000,
                        ])->all()) as $index => $tier)
                            <tr>
                                <td class="py-2 pr-3"><input name="tiers[{{ $index }}][name]" value="{{ $tier['name'] }}" required maxlength="50" class="w-full rounded-lg border border-slate-200 px-3 py-2"></td>
                                <td class="py-2 pr-3"><input name="tiers[{{ $index }}][threshold_vnd]" type="text" inputmode="numeric" data-vnd-input value="{{ \App\Support\MoneyFormat::input(old("tiers.{$index}.threshold_vnd", $tier['threshold_vnd'])) }}" required class="w-full rounded-lg border border-slate-200 px-3 py-2 font-mono"></td>
                                <td class="py-2"><input name="tiers[{{ $index }}][multiplier]" type="number" min="0.1" max="10" step="0.1" value="{{ $tier['multiplier'] }}" required class="w-32 rounded-lg border border-slate-200 px-3 py-2"><span class="ml-2 text-slate-500">×</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <button type="submit" class="px-5 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-sm">Lưu cấu hình</button>
    </form>
</div>
@endsection
