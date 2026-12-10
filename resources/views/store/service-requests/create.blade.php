@extends('layouts.client')

@section('title', 'Đặt lịch dịch vụ - D&D.')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
    <div class="mb-6">
        <p class="eyebrow">BẢO TRÌ &amp; SỬA CHỮA</p>
        <h1 class="text-2xl font-black text-slate-900">Đặt lịch dịch vụ</h1>
        <p class="mt-2 text-sm text-slate-600">Bạn cần đăng nhập để tạo phiếu và duyệt báo giá. Ảnh đính kèm chỉ người có quyền mới xem được.</p>
    </div>

    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if ($slots->isEmpty())
        <section class="card p-5">
            <h2 class="font-bold text-slate-900">Chưa có khung giờ nhận lịch</h2>
            <p class="mt-2 text-sm text-slate-600">Vui lòng quay lại sau hoặc liên hệ cửa hàng để được hỗ trợ.</p>
        </section>
    @else
        <form action="{{ route('service-requests.store') }}" method="POST" enctype="multipart/form-data" class="card space-y-5 p-5 sm:p-7">
            @csrf
            <x-honeypot suffix="service-request" />

            <label class="block text-sm font-semibold text-slate-700" for="service_appointment_slot_id">
                Khung giờ và hình thức phục vụ
                <select id="service_appointment_slot_id" name="service_appointment_slot_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    <option value="">Chọn khung giờ</option>
                    @foreach ($slots as $slot)
                        <option value="{{ $slot->id }}" @selected((int) old('service_appointment_slot_id') === $slot->id)>
                            {{ $slot->branch->name }} · {{ \App\Models\ServiceAppointmentSlot::METHODS[$slot->method] }} ·
                            {{ $slot->starts_at->format('d/m/Y H:i') }}–{{ $slot->ends_at->format('H:i') }}
                        </option>
                    @endforeach
                </select>
                @error('service_appointment_slot_id')<span class="mt-1 block text-rose-600">{{ $message }}</span>@enderror
                <span class="mt-1 block text-xs font-normal text-slate-500">Lịch được xác nhận theo công suất còn lại tại thời điểm gửi.</span>
            </label>

            <label class="block text-sm font-semibold text-slate-700" for="service_type">
                Loại yêu cầu
                <select id="service_type" name="service_type" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    @foreach (\App\Models\ServiceRequest::SERVICE_TYPES as $type => $label)
                        <option value="{{ $type }}" @selected(old('service_type') === $type)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label class="block text-sm font-semibold text-slate-700" for="device_id">
                Thiết bị đã đăng ký (không bắt buộc)
                <select id="device_id" name="device_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    <option value="">Tôi sẽ nhập thông tin thiết bị</option>
                    @foreach ($devices as $device)
                        <option value="{{ $device->id }}" @selected((int) old('device_id', $selectedDeviceId) === (int) $device->id)>
                            {{ $device->variant?->product?->name ?? $device->variant?->sku ?? 'Thiết bị' }}
                            · {{ $device->serial_number ?: $device->imei ?: 'Không có serial/IMEI' }}
                        </option>
                    @endforeach
                </select>
                @error('device_id')<span class="mt-1 block text-rose-600">{{ $message }}</span>@enderror
            </label>

            <div class="grid gap-4 sm:grid-cols-3">
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-3" for="manual_device_name">
                    Hãng và tên/model thiết bị nếu chưa chọn thiết bị trên
                    <input id="manual_device_name" name="manual_device_name" value="{{ old('manual_device_name') }}" maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    @error('manual_device_name')<span class="mt-1 block text-rose-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-semibold text-slate-700" for="serial_number">
                    Serial (nếu có)
                    <input id="serial_number" name="serial_number" value="{{ old('serial_number') }}" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5">
                </label>
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2" for="imei">
                    IMEI (nếu có)
                    <input id="imei" name="imei" value="{{ old('imei') }}" inputmode="numeric" maxlength="20" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    @error('imei')<span class="mt-1 block text-rose-600">{{ $message }}</span>@enderror
                </label>
            </div>

            <label class="block text-sm font-semibold text-slate-700" for="customer_phone">
                Số điện thoại liên hệ
                <input id="customer_phone" name="customer_phone" value="{{ old('customer_phone', auth()->user()->phone) }}" inputmode="tel" maxlength="20" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5">
                @error('customer_phone')<span class="mt-1 block text-rose-600">{{ $message }}</span>@enderror
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2" for="service_address">
                    Địa chỉ gửi máy hoặc cần hỗ trợ tại nhà
                    <textarea id="service_address" name="service_address" rows="2" maxlength="2000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5">{{ old('service_address') }}</textarea>
                    @error('service_address')<span class="mt-1 block text-rose-600">{{ $message }}</span>@enderror
                    <span class="mt-1 block text-xs font-normal text-slate-500">Bắt buộc với hình thức gửi máy hoặc kỹ thuật viên đến nhà.</span>
                </label>
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2" for="service_province">
                    Tỉnh/thành cần hỗ trợ tại nhà (nếu chọn hình thức đến nhà)
                    <input id="service_province" name="service_province" value="{{ old('service_province') }}" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    @error('service_province')<span class="mt-1 block text-rose-600">{{ $message }}</span>@enderror
                    <span class="mt-1 block text-xs font-normal text-slate-500">Hỗ trợ tại nhà giới hạn trong tỉnh/thành của chi nhánh phục vụ.</span>
                </label>
            </div>

            <label class="block text-sm font-semibold text-slate-700" for="description">
                Mô tả lỗi hoặc nội dung cần bảo dưỡng
                <textarea id="description" name="description" rows="4" maxlength="5000" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5">{{ old('description') }}</textarea>
                @error('description')<span class="mt-1 block text-rose-600">{{ $message }}</span>@enderror
            </label>

            <label class="block text-sm font-semibold text-slate-700" for="photos">
                Ảnh đính kèm (tối đa 5 ảnh, mỗi ảnh 5 MB; JPG/PNG/WEBP)
                <input id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                @error('photos')<span class="mt-1 block text-rose-600">{{ $message }}</span>@enderror
                @error('photos.*')<span class="mt-1 block text-rose-600">{{ $message }}</span>@enderror
            </label>

            <button type="submit" class="button button-primary w-full sm:w-auto">Gửi yêu cầu đặt lịch</button>
        </form>
    @endif
</div>
@endsection
