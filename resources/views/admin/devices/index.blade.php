@extends('layouts.admin')

@section('title', 'Thiết bị bảo hành')
@section('page-heading', 'Thiết bị bảo hành')

@section('admin-navigation')
    <a href="{{ route('admin.orders.index') }}">Đơn hàng</a>
    <a href="{{ route('admin.devices.index') }}">Thiết bị bảo hành</a>
    <a href="{{ route('admin.inventory.low-stock') }}">Cảnh báo tồn kho</a>
@endsection

@section('admin-content')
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

    <section class="card admin-panel mb-6">
        <h2 class="mb-4 text-lg font-bold">Đăng ký thiết bị đã bán trước đây</h2>
        <p class="mb-4 text-sm text-slate-600">Mỗi thiết bị được cấp mã bảo hành riêng. Serial và IMEI không bắt buộc; ngày giao và thời hạn bảo hành được lưu cố định.</p>
        <form action="{{ route('admin.devices.store') }}" method="POST" class="grid gap-4 sm:grid-cols-2">
            @csrf
            <label class="text-sm font-semibold">Biến thể sản phẩm
                <select name="product_variant_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">Chọn sản phẩm</option>
                    @foreach ($variants as $variant)
                        <option value="{{ $variant->id }}" @selected(old('product_variant_id') == $variant->id)>{{ $variant->product->name }} · {{ $variant->sku }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold">Số điện thoại khách
                <input name="customer_phone" value="{{ old('customer_phone') }}" inputmode="tel" maxlength="20" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="text-sm font-semibold">Serial (không bắt buộc)
                <input name="serial_number" value="{{ old('serial_number') }}" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="text-sm font-semibold">IMEI (không bắt buộc)
                <input name="imei" value="{{ old('imei') }}" inputmode="numeric" maxlength="20" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="text-sm font-semibold">Tài khoản khách (nếu có)
                <select name="customer_user_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">Không gắn tài khoản</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_user_id') == $customer->id)>{{ $customer->name }} · {{ $customer->phone ?: $customer->email }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold">Mã đơn hàng cũ (nếu có)
                <input name="order_code" value="{{ old('order_code') }}" maxlength="50" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="text-sm font-semibold">Ngày giao hàng
                <input type="date" name="warranty_started_at" value="{{ old('warranty_started_at') }}" max="{{ today()->toDateString() }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="text-sm font-semibold">Thời hạn bảo hành lúc bán (tháng)
                <input type="number" name="warranty_months_snapshot" value="{{ old('warranty_months_snapshot', 12) }}" min="0" max="600" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <div class="sm:col-span-2">
                <button class="button button-primary" type="submit">Đăng ký thiết bị</button>
            </div>
        </form>
    </section>

    <section class="card admin-panel">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-lg font-bold">Danh sách thiết bị</h2>
            <form method="GET" action="{{ route('admin.devices.index') }}" class="flex gap-2">
                <input name="search" value="{{ request('search') }}" placeholder="Mã bảo hành, serial, IMEI hoặc điện thoại" class="min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button class="button button-secondary" type="submit">Tìm</button>
            </form>
        </div>

        <div class="space-y-4">
            @forelse ($devices as $device)
                <article class="rounded-lg border border-slate-200 p-4">
                    <div class="flex flex-col gap-3 lg:flex-row lg:justify-between">
                        <div>
                            <h3 class="font-bold">{{ $device->variant->product->name }} · {{ $device->variant->sku }}</h3>
                            <p class="mt-1 text-sm font-semibold">Mã bảo hành: {{ $device->warranty_code ?: 'Chưa cấp mã' }}</p>
                            <p class="text-sm">Trạng thái: {{ $device->status === 'active' ? 'Đang hoạt động' : ($device->status === 'returned' ? 'Đã trả hàng — đã khóa' : 'Đã đổi máy — đã khóa') }}</p>
                            <p class="mt-1 text-sm">Serial: {{ $device->serial_number ?: '—' }} · IMEI: {{ $device->imei ?: '—' }}</p>
                            <p class="text-sm">Khách: {{ $device->customer_phone }}{{ $device->user ? ' · '.$device->user->name : '' }}</p>
                            <p class="text-sm">Bảo hành: {{ $device->warranty_started_at->format('d/m/Y') }} – {{ $device->warranty_expires_at->format('d/m/Y') }} ({{ $device->warranty_months_snapshot }} tháng)</p>
                            @if ($device->order)
                                <p class="text-sm">Đơn hàng: {{ $device->order->order_code }}</p>
                            @endif
                            @if ($device->lock_reason)
                                <p class="text-sm text-amber-700">Lý do khóa: {{ $device->lock_reason }}</p>
                            @endif
                        </div>
                        <form action="{{ route('admin.devices.histories.store', $device) }}" method="POST" class="grid gap-2 sm:grid-cols-2 lg:w-1/2">
                            @csrf
                            <select name="service_type" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="repair">Sửa chữa</option>
                                <option value="cleaning">Vệ sinh</option>
                                <option value="maintenance">Bảo dưỡng</option>
                                <option value="parts_replacement">Thay linh kiện</option>
                            </select>
                            <input type="date" name="serviced_at" max="{{ today()->toDateString() }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <textarea name="description" rows="2" maxlength="5000" placeholder="Nội dung dịch vụ" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm sm:col-span-2"></textarea>
                            <input name="parts_replaced" maxlength="2000" placeholder="Linh kiện đã thay (nếu có)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm sm:col-span-2">
                            <button class="button button-secondary sm:col-span-2" type="submit">Thêm lịch sử dịch vụ</button>
                        </form>
                    </div>
                    <div class="mt-4 grid gap-3 border-t border-slate-200 pt-4">
                        <form action="{{ route('admin.devices.identifiers.update', $device) }}" method="POST" class="grid gap-2 sm:grid-cols-3">
                            @csrf
                            @method('PATCH')
                            <input name="serial_number" value="{{ $device->serial_number }}" maxlength="100" placeholder="Bổ sung serial" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <input name="imei" value="{{ $device->imei }}" inputmode="numeric" maxlength="20" placeholder="Bổ sung IMEI" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <button class="button button-secondary" type="submit">Lưu serial/IMEI</button>
                        </form>
                        @if ($device->status === 'active')
                            <div class="grid gap-3 lg:grid-cols-2">
                                <form action="{{ route('admin.devices.return', $device) }}" method="POST" class="flex flex-col gap-2 sm:flex-row">
                                    @csrf
                                    @method('PATCH')
                                    <input name="lock_reason" maxlength="255" required placeholder="Lý do trả hàng" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <button class="button button-secondary" type="submit" onclick="return confirm('Khóa mã bảo hành này do trả hàng?')">Đánh dấu đã trả</button>
                                </form>
                                <form action="{{ route('admin.devices.replace', $device) }}" method="POST" class="grid gap-2 sm:grid-cols-2">
                                    @csrf
                                    <select name="product_variant_id" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm sm:col-span-2">
                                        <option value="">Biến thể máy thay thế</option>
                                        @foreach ($variants as $variant)
                                            <option value="{{ $variant->id }}">{{ $variant->product->name }} · {{ $variant->sku }}</option>
                                        @endforeach
                                    </select>
                                    <input name="serial_number" maxlength="100" placeholder="Serial (không bắt buộc)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <input name="imei" inputmode="numeric" maxlength="20" placeholder="IMEI (không bắt buộc)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <input name="lock_reason" maxlength="255" required placeholder="Lý do đổi máy" class="rounded-lg border border-slate-300 px-3 py-2 text-sm sm:col-span-2">
                                    <button class="button button-secondary sm:col-span-2" type="submit" onclick="return confirm('Khóa mã cũ và cấp mã mới cho máy thay thế?')">Đổi máy 1-1</button>
                                </form>
                            </div>
                        @endif
                    </div>
                    @if ($device->serviceHistories->isNotEmpty())
                        <div class="mt-4 border-t border-slate-200 pt-3">
                            <p class="text-sm font-bold">Lịch sử đã ghi</p>
                            @foreach ($device->serviceHistories as $history)
                                <p class="mt-1 text-sm text-slate-600">{{ $history->serviced_at->format('d/m/Y') }} · {{ $history->service_type }} · {{ $history->description }}</p>
                            @endforeach
                        </div>
                    @endif
                </article>
            @empty
                <p class="text-sm text-slate-600">Chưa có thiết bị nào được đăng ký.</p>
            @endforelse
        </div>

        <div class="mt-5">{{ $devices->links() }}</div>
    </section>
@endsection
