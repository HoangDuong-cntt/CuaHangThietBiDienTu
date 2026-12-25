@extends('layouts.admin')

@section('title', 'Quản lý đơn hàng')
@section('page-heading', 'Quản lý đơn hàng')

@section('admin-navigation')
    <a href="{{ route('admin.orders.index') }}">Đơn hàng</a>
    <a href="{{ route('admin.order-returns.index') }}">Trả hàng / hoàn tiền</a>
    <a href="{{ route('admin.inventory.low-stock') }}">Cảnh báo tồn kho</a>
@endsection

@section('admin-content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">VẬN HÀNH</p>
            <h1>Đơn hàng</h1>
        </div>
        <form action="{{ route('admin.orders.index') }}" method="GET" class="filter-form">
            <label class="sr-only" for="branch_id">Lọc chi nhánh</label>
            <select id="branch_id" name="branch_id" onchange="this.form.submit()">
                <option value="">Tất cả chi nhánh</option>
                @foreach (($branches ?? []) as $branch)
                    <option value="{{ $branch->id }}" @selected((int) request('branch_id') === $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="status">Lọc trạng thái</label>
            <select id="status" name="status" onchange="this.form.submit()">
                <option value="">Tất cả trạng thái</option>
                @foreach (($statusFilterOptions ?? \App\Support\OrderStatusFlow::filterOptions()) as $statusKey => $statusLabel)
                    <option value="{{ $statusKey }}" @selected(request('status') === $statusKey)>{{ $statusLabel }}</option>
                @endforeach
            </select>
        </form>
    </div>
    @if (session('status'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif
    <form id="bulk-confirm-form" action="{{ route('admin.orders.bulk-confirm') }}" method="POST">
        @csrf
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                <input id="select-all-orders" type="checkbox" class="rounded border-slate-300">
                Chọn tất cả đơn đủ điều kiện trên trang
            </label>
            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                Xác nhận đơn đã chọn
            </button>
        </div>
        <div class="table-wrap card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><span class="sr-only">Chọn đơn</span></th>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Ngày đặt</th>
                        <th>Thanh toán</th>
                        <th>Trạng thái</th>
                        <th>Tổng tiền</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        @php
                            $canBulkConfirm = $order->status === 'pending'
                                && $order->isEligibleForConfirmation();
                        @endphp
                        <tr>
                            <td>
                                <input
                                    type="checkbox"
                                    name="order_ids[]"
                                    value="{{ $order->id }}"
                                    class="order-select-checkbox rounded border-slate-300"
                                    aria-label="Chọn đơn {{ $order->order_code }}"
                                    @disabled(! $canBulkConfirm)
                                >
                            </td>
                            <td><strong>{{ $order->order_code }}</strong></td>
                            <td>{{ $order->user->name }}<small>{{ $order->receiver_phone }}</small></td>
                            <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $order->paymentMethodLabel() }} / {{ $order->paymentStatusLabel() }}</td>
                            <td>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $order->statusBadgeClasses() }}">
                                    {{ $order->statusLabel() }}
                                </span>
                                @if ($order->isStorePickup())
                                    <span class="block text-[10px] font-semibold text-cyan-700 mt-1">Nhận tại cửa hàng</span>
                                @endif
                            </td>
                            <td>{{ number_format($order->total_amount, 0, ',', '.') }} ₫</td>
                            <td class="space-x-2">
                                <a class="text-link" href="{{ route('admin.orders.show', $order->order_code) }}">Chi tiết</a>
                                <a class="text-link" href="{{ route('admin.orders.edit', $order->order_code) }}">Sửa</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="table-empty">Chưa có đơn hàng.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>
    <div class="pagination-wrap">{{ $orders->links() }}</div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('bulk-confirm-form');
            const selectAll = document.getElementById('select-all-orders');

            if (!form || !selectAll) {
                return;
            }

            const checkboxes = Array.from(form.querySelectorAll('.order-select-checkbox'));

            selectAll.addEventListener('change', () => {
                checkboxes.forEach((checkbox) => {
                    if (!checkbox.disabled) {
                        checkbox.checked = selectAll.checked;
                    }
                });
                selectAll.indeterminate = false;
            });

            checkboxes.forEach((checkbox) => {
                checkbox.addEventListener('change', () => {
                    const selectable = checkboxes.filter((item) => !item.disabled);
                    const selectedCount = selectable.filter((item) => item.checked).length;
                    selectAll.checked = selectable.length > 0 && selectedCount === selectable.length;
                    selectAll.indeterminate = selectedCount > 0 && selectedCount < selectable.length;
                });
            });

            form.addEventListener('submit', async (event) => {
                if (form.dataset.confirmed === '1') {
                    return;
                }

                if (!checkboxes.some((checkbox) => checkbox.checked)) {
                    event.preventDefault();
                    window.alert('Vui lòng chọn ít nhất một đơn hàng có thể xác nhận.');

                    return;
                }

                event.preventDefault();
                const accepted = await window.adminConfirm({
                    title: 'Xác nhận đơn hàng?',
                    message: 'Xác nhận các đơn hàng đã chọn?',
                    confirmText: 'Xác nhận',
                    variant: 'primary',
                });

                if (accepted) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });
        });
    </script>
@endsection
