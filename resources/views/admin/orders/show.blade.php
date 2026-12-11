@extends('layouts.admin')

@section('title', 'Đơn '.$order->order_code)
@section('page-heading', 'Chi tiết đơn hàng')

@section('admin-navigation')
    <a href="{{ route('admin.orders.index') }}">Đơn hàng</a>
    <a href="{{ route('admin.inventory.low-stock') }}">Cảnh báo tồn kho</a>
@endsection

@section('admin-content')
    @if (session('status'))
        <div class="flash-message" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="form-errors" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="page-heading">
        <div>
            <p class="eyebrow">ĐƠN {{ $order->order_code }}</p>
            <h1>{{ $order->user->name }}</h1>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('admin.devices.index') }}">Thiết bị bảo hành</a>
            <a class="button button-primary" href="{{ route('admin.orders.edit', $order->order_code) }}">Chỉnh sửa đơn hàng</a>
            <a class="button button-secondary" href="{{ route('admin.orders.invoice', $order->order_code) }}">Tải hóa đơn PDF</a>
            <a class="button button-secondary" href="{{ route('admin.orders.index') }}">Quay lại danh sách</a>
        </div>
    </div>

    <div class="admin-order-grid">
        <section class="card admin-panel">
            <h2>Sản phẩm</h2>
            @foreach ($order->items as $item)
                <div class="summary-product">
                    <div>
                        <span>{{ $item->product_name }} {{ $item->variant_info ? ' - '.$item->variant_info : '' }} × {{ $item->quantity }}</span>
                        @foreach ($item->devices as $device)
                            <p class="text-xs text-slate-600">Mã bảo hành: {{ $device->warranty_code ?: 'Chưa cấp' }}</p>
                        @endforeach
                    </div>
                    <strong>{{ number_format($item->total_price, 0, ',', '.') }} ₫</strong>
                </div>
            @endforeach
            <div class="summary-line"><span>Tạm tính</span><strong>{{ number_format($order->subtotal, 0, ',', '.') }} ₫</strong></div>
            <div class="summary-line"><span>Vận chuyển</span><strong>{{ number_format($order->shipping_fee, 0, ',', '.') }} ₫</strong></div>
            <div class="summary-total"><span>Tổng cộng</span><strong>{{ number_format($order->total_amount, 0, ',', '.') }} ₫</strong></div>
        </section>

        <section class="card admin-panel">
            <h2>Nhận hàng & thanh toán</h2>
            <p><strong>{{ $order->receiver_name }}</strong> · {{ $order->receiver_phone }}</p>
            <p>{{ $order->shipping_address }}</p>
            @if ($order->branch)
                <p>Chi nhánh xuất hàng: <strong>{{ $order->branch->name }}</strong> ({{ $order->branch->province }})</p>
            @endif
            <p>{{ $order->shipping_method }} · {{ number_format($order->shipping_fee, 0, ',', '.') }} ₫</p>
            <p>{{ $order->paymentMethodLabel() }} · {{ $order->paymentStatusLabel() }}</p>
            @if ($order->note)
                <p>Ghi chú: {{ $order->note }}</p>
            @endif
        </section>
    </div>

    <section class="card admin-panel status-management">
        <div>
            <h2>Trạng thái đơn hàng</h2>
            <span class="status-pill status-{{ $order->status }}">{{ str($order->status)->replace('_', ' ')->title() }}</span>
        </div>
        @if ($nextStatuses !== [])
            <form action="{{ route('admin.orders.status.update', $order->order_code) }}" method="POST" class="status-form">
                @csrf
                @method('PATCH')
                @if (in_array($order->status, ['shipping', 'delivered', 'completed'], true))
                    <p class="mb-4 text-sm text-slate-600">Mã bảo hành riêng cho từng sản phẩm sẽ được tạo tự động khi xác nhận giao hàng. Serial/IMEI có thể được bổ sung sau tại mục Thiết bị bảo hành.</p>
                @endif
                <label class="field-label" for="next-status">Chuyển trạng thái</label>
                <select id="next-status" name="status">
                    @foreach ($nextStatuses as $status)
                        <option value="{{ $status }}">{{ str($status)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
                <label class="field-label" for="cancel_reason">Lý do hủy (nếu hủy đơn)</label>
                <input id="cancel_reason" name="cancel_reason" maxlength="255">
                <button class="button button-primary" type="submit">Cập nhật trạng thái</button>
            </form>
        @endif
        @if (in_array($order->payment_method, ['vnpay', 'paypal', 'momo', 'zalopay', 'bank_transfer'], true)
            && $order->status === 'cancelled'
            && in_array($order->payment_status, ['paid', 'refund_pending'], true))
            <form action="{{ route('admin.orders.refund', $order->order_code) }}" method="POST" class="status-form mt-4">
                @csrf
                <h3>Ghi nhận hoàn tiền</h3>
                @if ($order->payment_method === 'bank_transfer')
                    <p class="mt-2 text-sm text-amber-800">SePay không tự hoàn tiền. Hãy thực hiện hoàn tiền qua ngân hàng trước khi ghi nhận tại đây.</p>
                @endif
                <label class="field-label" for="refund_reason">Lý do hoàn tiền</label>
                <input id="refund_reason" name="refund_reason" maxlength="255" required>
                <button class="button button-primary" type="submit"
                        data-confirm="Đánh dấu đã hoàn tiền VNPay cho đơn hàng này."
                        data-confirm-title="Xác nhận đã hoàn tiền?"
                        data-confirm-button="Xác nhận"
                        data-confirm-variant="warning">
                    Xác nhận hoàn tiền
                </button>
            </form>
        @elseif ($order->payment_status === 'refunded')
            <p class="mt-4 text-xs font-semibold text-emerald-700">Đã ghi nhận hoàn tiền.</p>
        @endif
        <ol class="timeline">
            @foreach ($order->statusHistories as $history)
                <li class="timeline-item">
                    <span class="timeline-dot"></span>
                    <div>
                        <strong>{{ str($history->status)->replace('_', ' ')->title() }}</strong>
                        <p>{{ $history->description }} {{ $history->changedBy ? ' · '.$history->changedBy->name : '' }}</p>
                        <time>{{ $history->created_at->format('d/m/Y H:i') }}</time>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>
@endsection
