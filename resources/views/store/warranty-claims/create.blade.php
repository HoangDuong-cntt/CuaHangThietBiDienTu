@extends('layouts.client')

@section('title', 'Gửi phiếu bảo hành - D&D.')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8 space-y-6">
    <div class="page-heading">
        <div>
            <p class="eyebrow">BẢO HÀNH</p>
            <h1>Gửi phiếu yêu cầu bảo hành</h1>
        </div>
        <a class="text-link" href="{{ route('warranty-claims.index') }}">&larr; Phiếu bảo hành của tôi</a>
    </div>

    @if ($errors->any())
        <div class="form-errors" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if ($devices->isEmpty())
        <section class="card empty-state">
            <h2>Không có thiết bị nào đủ điều kiện bảo hành</h2>
            <p>Chỉ các thiết bị đã được giao hàng và còn trong thời hạn bảo hành mới có thể gửi phiếu yêu cầu bảo hành.</p>
            <a class="button button-primary" href="{{ route('devices.index') }}">Quay lại Thiết bị của tôi</a>
        </section>
    @else
        <form action="{{ route('warranty-claims.store') }}" method="POST" class="card p-6 space-y-5" x-data="{ method: '{{ old('service_method', 'branch_dropoff') }}' }">
            @csrf

            <div>
                <label for="device_id" class="block text-sm font-semibold text-slate-800 mb-1.5">
                    1. Chọn thiết bị cần bảo hành <span class="text-rose-600">*</span>
                </label>
                <select id="device_id" name="device_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                    @foreach ($groupedDevices as $orderLabel => $orderDevices)
                        <optgroup label="Đơn hàng: {{ $orderLabel }}">
                            @foreach ($orderDevices as $device)
                                @php
                                    $unitInfo = $unitIndexes[$device->id] ?? null;
                                    $unitTag = ($unitInfo && $unitInfo['total'] > 1) ? " [Máy #{$unitInfo['position']}/{$unitInfo['total']}]" : '';
                                    $openClaim = $device->serviceRequests->first();
                                    $identifierLabel = collect([
                                        $device->imei ? 'IMEI: '.$device->imei : null,
                                        $device->serial_number ? 'SN: '.$device->serial_number : null,
                                        $device->warranty_code ? 'Mã BH: '.$device->warranty_code : null,
                                    ])->filter()->implode(' · ');
                                @endphp
                                <option value="{{ $device->id }}" @selected((int) old('device_id', $selectedDeviceId) === $device->id) @disabled($openClaim !== null)>
                                    {{ $device->variant?->product?->name }} ({{ $device->variant?->sku }}){{ $unitTag }} — {{ $identifierLabel }} — Hạn {{ $device->warranty_expires_at->format('d/m/Y') }}{{ $openClaim ? ' [Đang BH: '.$openClaim->ticket_code.']' : '' }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-slate-500">
                    Mỗi máy trong đơn hàng được cấp 1 Mã BH riêng. Các máy đang có phiếu bảo hành chưa hoàn tất sẽ tạm khóa để tránh gửi trùng.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div>
                    <label for="reported_imei" class="block text-xs font-semibold text-slate-700 mb-1">
                        IMEI thực tế của máy bị lỗi (khuyến khích)
                    </label>
                    <input
                        id="reported_imei"
                        name="reported_imei"
                        type="text"
                        value="{{ old('reported_imei') }}"
                        placeholder="Bấm *#06# trên máy để xem (nếu chưa có)"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono"
                    >
                </div>
                <div>
                    <label for="reported_serial" class="block text-xs font-semibold text-slate-700 mb-1">
                        Số Serial thực tế (không bắt buộc)
                    </label>
                    <input
                        id="reported_serial"
                        name="reported_serial"
                        type="text"
                        value="{{ old('reported_serial') }}"
                        placeholder="Xem trong Cài đặt > Giới thiệu"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono"
                    >
                </div>
                <p class="sm:col-span-2 text-xs text-slate-500">
                    Đặc biệt hữu ích khi bạn mua nhiều máy giống nhau cùng lúc — giúp cửa hàng đối chiếu chính xác máy cần bảo hành khi tiếp nhận.
                </p>
            </div>

            <div>
                <label for="issue_category" class="block text-sm font-semibold text-slate-800 mb-1.5">
                    2. Chọn nhóm lỗi / tình trạng cần bảo hành <span class="text-rose-600">*</span>
                </label>
                <select id="issue_category" name="issue_category" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                    <option value="">-- Chọn nhóm lỗi --</option>
                    @foreach ($issueCategories as $key => $label)
                        <option value="{{ $key }}" @selected(old('issue_category') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="service_method" class="block text-sm font-semibold text-slate-800 mb-1.5">
                    3. Chọn hình thức tiếp nhận bảo hành <span class="text-rose-600">*</span>
                </label>
                <select id="service_method" name="service_method" x-model="method" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                    @foreach ($warrantyMethods as $key => $label)
                        <option value="{{ $key }}" @selected(old('service_method', 'branch_dropoff') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div x-show="method === 'branch_dropoff'" x-cloak>
                <label for="branch_id" class="block text-sm font-semibold text-slate-800 mb-1.5">
                    4. Chọn chi nhánh tiếp nhận <span class="text-rose-600">*</span>
                </label>
                <select id="branch_id" name="branch_id" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                    @foreach ($branches as $branch)
                        @php
                            $fullAddress = collect([$branch->street_address, $branch->ward, $branch->province])->filter()->implode(', ');
                        @endphp
                        <option value="{{ $branch->id }}" @selected((int) old('branch_id', $defaultBranchId) === $branch->id)>
                            {{ $branch->name }}{{ $fullAddress !== '' ? ' — '.$fullAddress : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="customer_phone" class="block text-sm font-semibold text-slate-800 mb-1.5">
                    Số điện thoại liên hệ <span class="text-rose-600">*</span>
                </label>
                <input
                    id="customer_phone"
                    name="customer_phone"
                    type="text"
                    required
                    value="{{ old('customer_phone', auth()->user()->phone) }}"
                    placeholder="Nhập số điện thoại để nhân viên liên hệ"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
                >
            </div>

            <div>
                <label for="description" class="block text-sm font-semibold text-slate-800 mb-1.5">
                    Mô tả chi tiết thêm (không bắt buộc)
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    placeholder="Ví dụ: Máy sạc không vào từ hôm qua, màn hình nhấp nháy..."
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
                >{{ old('description') }}</textarea>
            </div>

            <div class="flex flex-wrap justify-end gap-3 pt-2">
                <a class="button button-secondary" href="{{ route('devices.index') }}">Hủy</a>
                <button class="button button-primary" type="submit">Gửi phiếu bảo hành</button>
            </div>
        </form>
    @endif
</div>
@endsection
