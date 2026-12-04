@extends('layouts.admin')

@section('title', 'Hội viên')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs text-slate-500">Quản trị &rsaquo; Hội viên tích điểm</p>
            <h1 class="text-2xl font-black text-slate-900 mt-1">Danh sách hội viên</h1>
        </div>
        <nav class="flex flex-wrap gap-2 text-xs font-semibold">
            <a class="px-3 py-2 rounded-lg bg-white border border-slate-200 text-slate-700" href="{{ route('admin.loyalty.rules.edit') }}">Cấu hình</a>
            <a class="px-3 py-2 rounded-lg bg-blue-600 text-white" href="{{ route('admin.loyalty.members.index') }}">Hội viên</a>
            <a class="px-3 py-2 rounded-lg bg-white border border-slate-200 text-slate-700" href="{{ route('admin.loyalty.reports') }}">Báo cáo</a>
        </nav>
    </div>

    <form method="GET" action="{{ route('admin.loyalty.members.index') }}" class="p-4 bg-white border border-slate-200 rounded-2xl flex flex-col sm:flex-row gap-3">
        <input name="search" value="{{ request('search') }}" placeholder="Tìm theo tên hoặc email" class="flex-1 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
        <button class="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold">Tìm hội viên</button>
    </form>

    <section class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                    <tr><th class="px-5 py-3">Hội viên</th><th class="px-5 py-3">Email</th><th class="px-5 py-3 text-right">Khả dụng</th><th class="px-5 py-3 text-right">Đang chờ</th><th class="px-5 py-3 text-right">Giao dịch</th><th class="px-5 py-3">Tham gia</th><th class="px-5 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($members as $membership)
                        <tr>
                            <td class="px-5 py-3 font-semibold text-slate-900">{{ $membership->user->name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $membership->user->email }}</td>
                            <td class="px-5 py-3 text-right font-bold text-blue-700">{{ number_format($membership->available_points, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-right text-amber-700">{{ number_format($membership->pending_points, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ number_format($membership->transactions_count, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-slate-500">{{ $membership->created_at->format('d/m/Y') }}</td>
                            <td class="px-5 py-3 text-right"><a class="font-bold text-blue-600 hover:text-blue-800" href="{{ route('admin.loyalty.members.show', $membership->user) }}">Chi tiết</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-slate-500">Không tìm thấy hội viên.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">{{ $members->links() }}</div>
    </section>
</div>
@endsection
