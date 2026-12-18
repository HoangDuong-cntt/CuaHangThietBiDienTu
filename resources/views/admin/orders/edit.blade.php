@extends('layouts.admin')

@section('title', 'Chỉnh sửa đơn '.$order->order_code)
@section('page-heading', 'Chỉnh sửa đơn hàng')

@section('admin-navigation')
    <a href="{{ route('admin.orders.index') }}">Đơn hàng</a>
    <a href="{{ route('admin.inventory.low-stock') }}">Cảnh báo tồn kho</a>
@endsection

@section('admin-content')
    @if (session('conflict_error'))
        <div id="order-conflict-alert" class="mb-4 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
            <p class="font-bold">Xung đột phiên bản dữ liệu (Phiên bản mới nhất: #{{ $order->version }})</p>
            <p class="mt-1">{{ session('conflict_error') }}</p>
        </div>
    @endif

    @if (session('status'))
        <div class="flash-message mb-4" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="form-errors mb-4" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="page-heading">
        <div>
            <p class="eyebrow">ĐƠN {{ $order->order_code }} · PHIÊN BẢN #{{ $order->version }}</p>
            <h1>Chỉnh sửa đơn — {{ $order->user->name }}</h1>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('admin.orders.show', $order->order_code) }}">Xem chi tiết</a>
            <a class="button button-secondary" href="{{ route('admin.orders.index') }}">Quay lại danh sách</a>
        </div>
    </div>

    <form id="order-edit-form" action="{{ route('admin.orders.update', $order->order_code) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="version" value="{{ $order->version }}">

        <div class="admin-order-grid">
            <section class="card admin-panel space-y-4">
                <h2>Thông tin nhận hàng &amp; chi phí</h2>

                <div>
                    <label class="mb-1.5 block text-xs font-bold text-slate-700" for="receiver_name">Người nhận</label>
                    <input
                        id="receiver_name"
                        type="text"
                        name="receiver_name"
                        value="{{ old('receiver_name', $order->receiver_name) }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-hidden"
                        required
                    >
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold text-slate-700" for="receiver_phone">Số điện thoại</label>
                    <input
                        id="receiver_phone"
                        type="text"
                        name="receiver_phone"
                        value="{{ old('receiver_phone', $order->receiver_phone) }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-hidden"
                        required
                    >
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold text-slate-700" for="shipping_address">Địa chỉ giao hàng</label>
                    <textarea
                        id="shipping_address"
                        name="shipping_address"
                        rows="3"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-hidden"
                        required
                    >{{ old('shipping_address', $order->shipping_address) }}</textarea>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700" for="discount_amount">Giảm giá (₫)</label>
                        <input
                            id="discount_amount"
                            type="text"
                            inputmode="numeric"
                            data-vnd-input
                            name="discount_amount"
                            value="{{ \App\Support\MoneyFormat::input(old('discount_amount', $order->discount_amount)) }}"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono text-slate-900 focus:border-blue-500 focus:outline-hidden"
                        >
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700" for="shipping_fee">Phí vận chuyển (₫)</label>
                        <input
                            id="shipping_fee"
                            type="text"
                            inputmode="numeric"
                            data-vnd-input
                            name="shipping_fee"
                            value="{{ \App\Support\MoneyFormat::input(old('shipping_fee', $order->shipping_fee)) }}"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono text-slate-900 focus:border-blue-500 focus:outline-hidden"
                        >
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold text-slate-700" for="note">Ghi chú</label>
                    <textarea
                        id="note"
                        name="note"
                        rows="2"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-hidden"
                    >{{ old('note', $order->note) }}</textarea>
                </div>
            </section>

            <section class="card admin-panel space-y-4">
                <h2>Chi tiết sản phẩm &amp; đơn giá</h2>

                <div class="space-y-4">
                    @foreach ($order->items as $index => $item)
                        <div class="space-y-3 rounded-lg border border-slate-200 p-3">
                            <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">

                            <div>
                                <p class="font-semibold text-slate-900">{{ $item->product_name }}</p>
                                @if ($item->variant_info)
                                    <p class="text-xs text-slate-500">{{ $item->variant_info }}</p>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold text-slate-700" for="item_unit_price_{{ $item->id }}">Đơn giá (₫)</label>
                                    <input
                                        id="item_unit_price_{{ $item->id }}"
                                        type="text"
                                        inputmode="numeric"
                                        data-vnd-input
                                        name="items[{{ $index }}][unit_price]"
                                        value="{{ \App\Support\MoneyFormat::input(old("items.{$index}.unit_price", $item->unit_price)) }}"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono text-slate-900 focus:border-blue-500 focus:outline-hidden"
                                        required
                                    >
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold text-slate-700" for="item_quantity_{{ $item->id }}">Số lượng</label>
                                    <input
                                        id="item_quantity_{{ $item->id }}"
                                        type="number"
                                        min="1"
                                        step="1"
                                        name="items[{{ $index }}][quantity]"
                                        value="{{ old("items.{$index}.quantity", $item->quantity) }}"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-hidden"
                                        required
                                    >
                                </div>
                            </div>

                            <p class="text-xs text-slate-500">
                                Thành tiền hiện tại: <strong>{{ number_format((float) $item->total_price, 0, ',', '.') }} ₫</strong>
                            </p>
                        </div>
                    @endforeach
                </div>

                <div class="space-y-1 border-t border-slate-200 pt-3 text-sm">
                    <div class="summary-line"><span>Tạm tính hiện tại</span><strong>{{ number_format((float) $order->subtotal, 0, ',', '.') }} ₫</strong></div>
                    <div class="summary-line"><span>Giảm giá</span><strong>{{ number_format((float) $order->discount_amount, 0, ',', '.') }} ₫</strong></div>
                    <div class="summary-line"><span>Phí vận chuyển</span><strong>{{ number_format((float) $order->shipping_fee, 0, ',', '.') }} ₫</strong></div>
                    <div class="summary-total"><span>Tổng thanh toán</span><strong>{{ number_format((float) $order->total_amount, 0, ',', '.') }} ₫</strong></div>
                    <p class="text-xs text-slate-500">Thành tiền và tổng cộng sẽ được hệ thống tính lại tự động sau khi lưu.</p>
                </div>
            </section>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a class="button button-secondary" href="{{ route('admin.orders.show', $order->order_code) }}">Hủy bỏ</a>
            <button class="button button-primary" type="submit">Lưu thay đổi đơn hàng</button>
        </div>
    </form>
@endsection
