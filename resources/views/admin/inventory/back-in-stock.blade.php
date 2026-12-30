@extends('layouts.admin')

@section('title', 'Khách chờ báo có hàng (Back-in-stock)')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Danh sách chờ báo có hàng (Sản phẩm mới)</h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 tabular-nums">
                    {{ number_format($stats['pending']) }} lượt đang chờ
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Theo dõi nhu cầu khách hàng đối với các phiên bản sản phẩm mới tạm hết hàng và kích hoạt thông báo ngay khi nhập kho.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.inventory.low-stock') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors">
                <i class="fa-solid fa-boxes-stacked text-blue-600"></i>
                <span>Đi tới Cảnh báo tồn kho &amp; Nhập hàng</span>
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-amber-600">Đang chờ có hàng</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fa-solid fa-bell text-xs"></i>
                </span>
            </div>
            <div class="mt-2 text-2xl font-black text-slate-900 tabular-nums">{{ number_format($stats['pending']) }}</div>
            <p class="mt-1 text-[11px] text-slate-500">Tổng lượt đăng ký ở trạng thái pending</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-rose-600">Biến thể hết hàng có người chờ</span>
                <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                </span>
            </div>
            <div class="mt-2 text-2xl font-black text-slate-900 tabular-nums">{{ number_format($stats['waiting_variants']) }}</div>
            <p class="mt-1 text-[11px] text-slate-500">Ưu tiên nhập kho để chốt đơn ngay</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Sẵn sàng gửi ngay</span>
                <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i class="fa-solid fa-paper-plane text-xs"></i>
                </span>
            </div>
            <div class="mt-2 text-2xl font-black text-slate-900 tabular-nums">{{ number_format($stats['ready_to_notify']) }}</div>
            <p class="mt-1 text-[11px] text-slate-500">Lượt chờ thuộc biến thể đã có tồn kho &gt; 0</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Đã gửi thông báo</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fa-solid fa-circle-check text-xs"></i>
                </span>
            </div>
            <div class="mt-2 text-2xl font-black text-slate-900 tabular-nums">{{ number_format($stats['notified']) }}</div>
            <p class="mt-1 text-[11px] text-slate-500">Tổng số thông báo có hàng đã phát đi</p>
        </div>
    </div>

    <!-- Top Waiting Variants -->
    <section class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Top biến thể được chờ nhiều nhất</h2>
                <p class="text-xs text-slate-500 mt-0.5">Xếp hạng theo số khách hàng đang chờ (`pending`). Nhập kho hoặc kích hoạt gửi thông báo trực tiếp.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Sản phẩm &amp; Biến thể</th>
                        <th class="px-4 py-3">SKU</th>
                        <th class="px-4 py-3 text-right">Tồn kho hiện tại</th>
                        <th class="px-4 py-3 text-right">Số người đang chờ</th>
                        <th class="px-5 py-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($topVariants as $row)
                        @php
                            $variant = $row['variant'];
                            $product = $row['product'];
                            $hasStock = (int) $variant->stock_quantity > 0;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3">
                                <div class="font-bold text-slate-900">{{ $product->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $row['variant_label'] }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-slate-700">{{ $variant->sku }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                @if ($hasStock)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 font-bold text-emerald-700 border border-emerald-200">
                                        Còn {{ number_format($variant->stock_quantity) }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 font-bold text-rose-700 border border-rose-200">
                                        Hết hàng (0)
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-extrabold text-amber-700 tabular-nums">
                                {{ number_format($row['pending_count']) }} khách
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    @if ($hasStock)
                                        <form action="{{ route('admin.inventory.back-in-stock.notify', $variant) }}" method="POST">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-blue-700 transition cursor-pointer">
                                                <i class="fa-solid fa-paper-plane"></i>
                                                <span>Gửi thông báo ngay</span>
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('admin.inventory.low-stock', ['q' => $variant->sku]) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 transition">
                                        <i class="fa-solid fa-warehouse text-slate-400"></i>
                                        <span>Cập nhật kho</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">
                                Hiện chưa có biến thể nào đang có khách hàng chờ thông báo có hàng.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Detailed Subscriptions List -->
    <section class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Chi tiết lượt đăng ký nhận thông báo</h2>
                <p class="text-xs text-slate-500 mt-0.5">Lọc theo trạng thái hoặc tìm kiếm theo sản phẩm, SKU, email, số điện thoại.</p>
            </div>

            <form action="{{ route('admin.inventory.back-in-stock.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <select name="status" class="!w-auto !min-h-[36px] !py-1.5 !px-3 text-xs rounded-lg border-slate-200">
                    <option value="all" @selected($filters['status'] === 'all')>Tất cả trạng thái</option>
                    <option value="pending" @selected($filters['status'] === 'pending')>Đang chờ có hàng</option>
                    <option value="notified" @selected($filters['status'] === 'notified')>Đã gửi thông báo</option>
                    <option value="cancelled" @selected($filters['status'] === 'cancelled')>Đã hủy theo dõi</option>
                </select>
                <input type="text"
                       name="q"
                       value="{{ $filters['q'] }}"
                       placeholder="Tìm sản phẩm, SKU, email, SĐT..."
                       class="!w-56 !min-h-[36px] !py-1.5 !px-3 text-xs rounded-lg border-slate-200">
                <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer">
                    <i class="fa-solid fa-magnifying-glass text-[11px]"></i>
                    <span>Lọc</span>
                </button>
                @if ($filters['status'] !== 'all' || $filters['q'] !== '')
                    <a href="{{ route('admin.inventory.back-in-stock.index') }}"
                       class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        Xóa lọc
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Khách hàng</th>
                        <th class="px-4 py-3">Sản phẩm &amp; Phiên bản</th>
                        <th class="px-4 py-3 text-right">Tồn kho</th>
                        <th class="px-4 py-3">Trạng thái</th>
                        <th class="px-4 py-3">Thời gian</th>
                        <th class="px-5 py-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($subscriptions as $sub)
                        @php
                            $variant = $sub->variant;
                            $product = $sub->product;
                            $variantLabel = $variant !== null ? $backInStockService->formatVariantLabel($variant) : '—';
                            $badgeClass = match ($sub->status) {
                                \App\Models\BackInStockSubscription::STATUS_PENDING => 'bg-amber-50 text-amber-800 border-amber-200',
                                \App\Models\BackInStockSubscription::STATUS_NOTIFIED => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                default => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3">
                                <div class="font-bold text-slate-900">
                                    {{ $sub->customer_name ?: ($sub->user?->name ?: 'Khách vãng lai') }}
                                    @if ($sub->user_id)
                                        <span class="ml-1 rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700">Thành viên</span>
                                    @endif
                                </div>
                                <div class="text-slate-600">{{ $sub->email }}</div>
                                @if ($sub->phone)
                                    <div class="text-[11px] text-slate-500">{{ $sub->phone }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $product?->name ?? '—' }}</div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $variantLabel }}
                                    @if ($variant?->sku)
                                        · <span class="font-mono">{{ $variant->sku }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                <span class="font-bold {{ ($variant?->stock_quantity ?? 0) > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ number_format((int) ($variant?->stock_quantity ?? 0)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badgeClass }}">
                                    {{ $sub->statusLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-500">
                                <div>Đăng ký: {{ $sub->created_at?->format('d/m/Y H:i') }}</div>
                                @if ($sub->notified_at)
                                    <div class="text-emerald-700">Đã gửi: {{ $sub->notified_at->format('d/m/Y H:i') }}</div>
                                @endif
                                @if ($sub->cancelled_at)
                                    <div class="text-slate-400">Đã hủy: {{ $sub->cancelled_at->format('d/m/Y H:i') }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                @if ($sub->status === \App\Models\BackInStockSubscription::STATUS_PENDING)
                                    <form action="{{ route('admin.inventory.back-in-stock.cancel', $sub) }}"
                                          method="POST"
                                          data-confirm="Xác nhận hủy lượt đăng ký chờ có hàng của {{ $sub->email }}?">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[11px] font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                            <i class="fa-solid fa-xmark"></i>
                                            <span>Hủy đăng ký</span>
                                        </button>
                                    </form>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">
                                Không tìm thấy lượt đăng ký nhận thông báo nào phù hợp.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($subscriptions->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">
                {{ $subscriptions->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
