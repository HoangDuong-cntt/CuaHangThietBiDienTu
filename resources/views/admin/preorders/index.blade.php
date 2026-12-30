@extends('layouts.admin')

@section('title', 'Quản lý Đặt trước (Pre-order)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Quản lý Đặt trước sản phẩm mới (Pre-order)</h1>
            <p class="text-xs text-slate-500 mt-1">Theo dõi khách đặt trước (cả khách vãng lai &amp; thành viên), xác nhận hàng về để mở bán ưu tiên 24 giờ và tự động gửi thông báo.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('preorders.index') }}" target="_blank" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Xem trang Pre-order khách hàng ↗
            </a>
            <a href="{{ route('admin.products.create') }}" class="rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-blue-700">
                + Thêm sản phẩm Pre-order mới
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-800">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 space-y-1">
            @foreach ($errors->all() as $error)
                <p>• {{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- KHỐI 1: SẢN PHẨM ĐANG BẬT CHẾ ĐỘ PRE-ORDER --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Sản phẩm đang chạy Pre-order / Mở bán ưu tiên</h2>
                <p class="text-xs text-slate-500">Khi hàng đã nhập về chính thức, bấm <strong>"Xác nhận hàng đã về &amp; Mở ưu tiên"</strong> để gửi thông báo đồng loạt cho toàn bộ khách đặt trước.</p>
            </div>
            <span class="rounded-full bg-indigo-50 border border-indigo-200 px-3 py-1 text-xs font-bold text-indigo-700">{{ $preorderProducts->count() }} sản phẩm</span>
        </div>

        @if ($preorderProducts->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-xs text-slate-500">
                Chưa có sản phẩm nào bật chế độ Pre-order. Vào <a href="{{ route('admin.products.index') }}" class="font-bold text-blue-600 hover:underline">Quản lý sản phẩm</a> → sửa/thêm sản phẩm và tick <strong>"Bật chế độ Đặt trước (Pre-order)"</strong>.
            </div>
        @else
            <div class="space-y-4">
                @foreach ($preorderProducts as $product)
                    @php
                        $phase = $product->preorderPhase();
                        $totalStock = (int) $product->variants->sum('stock_quantity');
                    @endphp
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-3" x-data="{ showArriveForm: false }">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="text-sm font-extrabold text-slate-900 hover:text-blue-600">{{ $product->name }}</a>
                                    @if ($phase === 'open')
                                        <span class="rounded-full bg-indigo-100 border border-indigo-200 px-2.5 py-0.5 text-[10px] font-bold text-indigo-800">Đang nhận đặt trước</span>
                                    @elseif ($phase === 'priority_window')
                                        <span class="rounded-full bg-emerald-100 border border-emerald-200 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800">Đang mở ưu tiên {{ $product->preorderPriorityHours() }}h (đến {{ $product->preorder_public_sale_at?->format('H:i d/m') }})</span>
                                    @else
                                        <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-[10px] font-bold text-slate-700">Đã mở bán đại trà</span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
                                    <span>Chờ hàng về: <strong class="text-indigo-700">{{ $product->reserved_count }} phiếu</strong></span>
                                    <span>Đã báo mua ưu tiên: <strong class="text-emerald-700">{{ $product->notified_count }}</strong></span>
                                    <span>Đã chốt đơn: <strong class="text-blue-700">{{ $product->converted_count }}</strong></span>
                                    <span>Tổng máy đặt: <strong>{{ (int) ($product->reserved_units_sum ?? 0) }}</strong>@if($product->preorder_limit) / {{ $product->preorder_limit }}@endif</span>
                                    <span>Tồn kho hiện có: <strong class="{{ $totalStock > 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $totalStock }}</strong></span>
                                </div>
                                @if ($product->preorder_release_at)
                                    <p class="text-[11px] text-slate-500">Dự kiến mở bán: {{ $product->preorder_release_at->format('H:i d/m/Y') }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($phase === 'open' || $product->reserved_count > 0)
                                    <button type="button"
                                            @click="showArriveForm = !showArriveForm"
                                            class="rounded-lg bg-emerald-600 hover:bg-emerald-700 px-3.5 py-2 text-xs font-bold text-white transition cursor-pointer">
                                        <i class="fa-solid fa-box-open mr-1"></i> Xác nhận hàng đã về &amp; Mở ưu tiên {{ $product->preorderPriorityHours() }}h
                                    </button>
                                @endif

                                @if ($phase === 'priority_window')
                                    <form action="{{ route('admin.preorders.products.open-public', $product) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 px-3 py-2 text-xs font-bold text-amber-800 cursor-pointer">
                                            Mở bán đại trà ngay
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route('admin.preorders.index', ['product_id' => $product->id]) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Lọc phiếu
                                </a>
                            </div>
                        </div>

                        {{-- Form xác nhận hàng về + nhập kho nhanh --}}
                        <form x-show="showArriveForm" x-cloak action="{{ route('admin.preorders.products.arrive', $product) }}" method="POST"
                              class="rounded-xl border border-emerald-200 bg-white p-4 space-y-3 text-xs">
                            @csrf
                            <p class="font-bold text-emerald-900">Xác nhận nhập hàng chính thức &amp; gửi thông báo cho {{ $product->reserved_count }} khách đang chờ</p>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <label class="font-semibold text-slate-700">
                                    Thời gian ưu tiên cho khách đặt trước (giờ)
                                    <input type="number" name="priority_hours" min="1" max="168" value="{{ $product->preorderPriorityHours() }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                                    <span class="block text-[10px] font-normal text-slate-500 mt-0.5">Mặc định 24 giờ (mua trước 1 ngày so với khách chưa đặt trước).</span>
                                </label>
                                <label class="font-semibold text-slate-700">
                                    Chi nhánh nhập kho (nếu nhập thêm tồn bên dưới)
                                    <select name="restock_branch_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                                        @foreach ($branches as $branch)
                                            <option value="{{ $branch->id }}">{{ $branch->name }} ({{ $branch->province }})</option>
                                        @endforeach
                                    </select>
                                </label>
                            </div>

                            <div class="space-y-1.5">
                                <p class="font-semibold text-slate-700">Nhập thêm tồn kho đợt hàng về (để 0 nếu tồn hiện có đã đủ):</p>
                                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($product->variants as $variant)
                                        @php
                                            $vLabel = implode(' / ', array_filter([$variant->color_name, $variant->ram, $variant->storage])) ?: $variant->sku;
                                        @endphp
                                        <label class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                                            <span class="truncate">
                                                <strong class="text-slate-800">{{ $vLabel }}</strong>
                                                <span class="block text-[10px] text-slate-500">Tồn hiện tại: {{ $variant->stock_quantity }}</span>
                                            </span>
                                            <input type="number" name="restock[{{ $variant->id }}]" min="0" value="{{ $totalStock === 0 ? 10 : 0 }}" class="w-20 rounded-lg border border-slate-300 bg-white px-2 py-1 text-right text-xs font-mono">
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-1">
                                <button type="button" @click="showArriveForm = false" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 cursor-pointer">Đóng</button>
                                <button type="submit" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-1.5 text-xs font-bold text-white cursor-pointer">
                                    Xác nhận hàng về &amp; Gửi thông báo ngay
                                </button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- KHỐI 2: DANH SÁCH PHIẾU ĐẶT TRƯỚC CỦA KHÁCH HÀNG --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap gap-1.5 text-xs">
                @php
                    $tabs = [
                        '' => ['Tất cả', $statusCounts['all']],
                        'reserved' => ['Chờ hàng về', $statusCounts['reserved']],
                        'notified' => ['Đang ưu tiên 24h', $statusCounts['notified']],
                        'converted' => ['Đã chốt đơn', $statusCounts['converted']],
                        'expired' => ['Hết hạn', $statusCounts['expired']],
                        'cancelled' => ['Đã hủy', $statusCounts['cancelled']],
                    ];
                @endphp
                @foreach ($tabs as $key => [$label, $count])
                    <a href="{{ route('admin.preorders.index', array_filter(['status' => $key, 'product_id' => $productFilter, 'q' => $search])) }}"
                       class="rounded-full border px-3 py-1.5 font-semibold transition {{ $statusFilter === $key ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100' }}">
                        {{ $label }} ({{ $count }})
                    </a>
                @endforeach
            </div>

            <form action="{{ route('admin.preorders.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                @if ($statusFilter !== '') <input type="hidden" name="status" value="{{ $statusFilter }}"> @endif
                @if ($productFilter !== null) <input type="hidden" name="product_id" value="{{ $productFilter }}"> @endif
                <input type="text" name="q" value="{{ $search }}" placeholder="Tìm mã PRE, tên, SĐT, email..."
                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs w-56">
                <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white cursor-pointer">Tìm</button>
                @if ($search !== '' || $productFilter !== null || $statusFilter !== '')
                    <a href="{{ route('admin.preorders.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Xóa lọc</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-3 py-2.5">Mã &amp; Trạng thái</th>
                        <th class="px-3 py-2.5">Khách hàng</th>
                        <th class="px-3 py-2.5">Sản phẩm &amp; SL</th>
                        <th class="px-3 py-2.5">Nhận hàng &amp; Mốc ưu tiên</th>
                        <th class="px-3 py-2.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($preorders as $preorder)
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="px-3 py-3 space-y-1 whitespace-nowrap">
                                <p class="font-mono font-extrabold text-slate-900">{{ $preorder->preorder_code }}</p>
                                <span class="inline-block rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $preorder->statusBadgeClasses() }}">
                                    {{ $preorder->statusLabel() }}
                                </span>
                                <p class="text-[10px] text-slate-400">{{ $preorder->created_at?->format('H:i d/m/Y') }}</p>
                            </td>
                            <td class="px-3 py-3 space-y-0.5">
                                <p class="font-bold text-slate-900">
                                    {{ $preorder->customer_name }}
                                    @if ($preorder->isGuest())
                                        <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">Khách vãng lai</span>
                                    @else
                                        <span class="ml-1 rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold text-blue-800">Thành viên</span>
                                    @endif
                                </p>
                                <p class="text-slate-600">{{ $preorder->customer_phone }} · {{ $preorder->customer_email }}</p>
                                @if ($preorder->note)
                                    <p class="text-[11px] text-slate-500 italic">Ghi chú khách: {{ $preorder->note }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-3 space-y-0.5">
                                <p class="font-bold text-slate-900">{{ $preorder->product?->name ?? '—' }}</p>
                                <p class="text-slate-600">{{ $preorder->variantLabel() }} × <strong>{{ $preorder->quantity }}</strong></p>
                                @if ($preorder->convertedOrder)
                                    <a href="{{ route('admin.orders.show', $preorder->convertedOrder->order_code) }}" class="inline-block font-mono font-bold text-blue-600 hover:underline">
                                        Đơn: {{ $preorder->convertedOrder->order_code }} &rarr;
                                    </a>
                                @endif
                            </td>
                            <td class="px-3 py-3 space-y-0.5">
                                <p class="font-semibold text-slate-700">{{ $preorder->fulfillmentLabel() }}</p>
                                @if ($preorder->preferredBranch)
                                    <p class="text-[11px] text-slate-500">{{ $preorder->preferredBranch->name }}</p>
                                @elseif ($preorder->shipping_address)
                                    <p class="text-[11px] text-slate-500 max-w-xs truncate" title="{{ $preorder->shipping_address }}">{{ $preorder->shipping_address }}</p>
                                @endif
                                @if ($preorder->priority_expires_at)
                                    <p class="text-[11px] font-semibold text-amber-700">Hạn ưu tiên: {{ $preorder->priority_expires_at->format('H:i d/m/Y') }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-right space-y-1.5 whitespace-nowrap">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    @if (in_array($preorder->status, [\App\Models\ProductPreorder::STATUS_NOTIFIED, \App\Models\ProductPreorder::STATUS_RESERVED], true) && $preorder->product?->preorder_arrived_at !== null)
                                        <form action="{{ route('admin.preorders.resend', $preorder) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 px-2.5 py-1 text-[11px] font-bold text-emerald-700 cursor-pointer">
                                                Gửi báo ưu tiên
                                            </button>
                                        </form>
                                    @endif
                                    @if ($preorder->canCancel())
                                        <form action="{{ route('admin.preorders.cancel', $preorder) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 px-2.5 py-1 text-[11px] font-bold text-rose-700 cursor-pointer">
                                                Hủy suất
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-8 text-center text-slate-500">Chưa có phiếu đặt trước nào phù hợp bộ lọc.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $preorders->links() }}</div>
    </section>
</div>
@endsection
