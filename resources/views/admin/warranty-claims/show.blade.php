@extends('layouts.admin')

@section('title', 'Duyệt phiếu bảo hành '.$claim->ticket_code)
@section('page-heading', 'Duyệt phiếu yêu cầu bảo hành')

@section('admin-content')
    @php
        $badgeClass = match ($claim->warranty_approval_status) {
            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-amber-50 text-amber-700 border-amber-200',
        };
        $progressBadgeClass = match ($claim->status) {
            'completed' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'in_warranty' => 'bg-blue-50 text-blue-700 border-blue-200',
            'accepted' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
            'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-amber-50 text-amber-700 border-amber-200',
        };
        $isRejected = $claim->warranty_approval_status === 'rejected';
        $progressSteps = $isRejected
            ? [
                'pending_intake' => 'Chờ tiếp nhận',
                'accepted' => 'Đã tiếp nhận yêu cầu',
                'rejected' => 'Từ chối bảo hành',
            ]
            : [
                'pending_intake' => 'Chờ tiếp nhận',
                'accepted' => 'Đã tiếp nhận yêu cầu',
                'in_warranty' => 'Thiết bị đang trong tiến trình bảo hành',
                'completed' => 'Thiết bị bảo hành hoàn tất',
            ];
        $stepOrder = array_keys($progressSteps);
        $reachedStepIndex = array_search($claim->status, $stepOrder, true);
        $reachedStepIndex = $reachedStepIndex === false ? 0 : $reachedStepIndex;
        $currentStepIndex = $isRejected ? 2 : $reachedStepIndex + 1;
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="eyebrow">MÃ PHIẾU BẢO HÀNH</p>
            <h1 class="text-2xl font-black text-slate-900">{{ $claim->ticket_code }}</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $badgeClass }}">
                {{ $claim->warranty_approval_label }}
            </span>
            @if ($claim->warranty_approval_status === 'approved')
                <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $progressBadgeClass }}">
                    {{ $claim->warrantyStatusLabel() }}
                </span>
            @endif
            <a class="text-link" href="{{ route('admin.warranty-claims.index') }}">&larr; Danh sách phiếu</a>
        </div>
    </div>

    @if (session('success'))
        <p class="flash-message mb-4" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <div class="form-errors mb-4" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="card mb-5 p-5">
        <h2 class="text-lg font-bold text-slate-900">Thông tin phiếu yêu cầu</h2>
        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-slate-500">Khách hàng</dt><dd class="font-semibold">{{ $claim->user?->name ?? 'Tài khoản đã xóa' }} · {{ $claim->customer_phone }}</dd></div>
            <div>
                <dt class="text-slate-500">Thiết bị</dt>
                <dd class="font-semibold">
                    {{ $claim->device_name }}
                    @if (! empty($unitIndex) && $unitIndex['total'] > 1)
                        <span class="ml-1 inline-flex rounded-full bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-xs font-bold text-indigo-700">
                            Máy #{{ $unitIndex['position'] }}/{{ $unitIndex['total'] }}
                        </span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-slate-500">Đơn hàng</dt>
                <dd class="font-semibold">
                    @if ($claim->device?->order)
                        <a class="text-blue-700 hover:underline" href="{{ route('admin.orders.show', $claim->device->order->order_code) }}">
                            {{ $claim->device->order->order_code }}
                        </a>
                        @if (! empty($siblingSummary) && $siblingSummary['total'] > 1)
                            <span class="ml-1 text-xs font-normal text-slate-500">
                                ({{ $siblingSummary['active'] }}/{{ $siblingSummary['total'] }} máy còn hoạt động · {{ $siblingSummary['open_claims'] }} máy đang có phiếu BH · {{ $siblingSummary['returned'] }} đã trả)
                            </span>
                        @endif
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div><dt class="text-slate-500">Mã bảo hành</dt><dd class="font-mono font-semibold">{{ $claim->device?->warranty_code ?? '—' }}</dd></div>
            <div>
                <dt class="text-slate-500">IMEI / Serial trên hệ thống</dt>
                <dd class="font-mono font-semibold">
                    @if ($claim->device?->imei || $claim->device?->serial_number)
                        {{ collect([$claim->device?->imei ? 'IMEI: '.$claim->device->imei : null, $claim->device?->serial_number ? 'SN: '.$claim->device->serial_number : null])->filter()->implode(' · ') }}
                    @else
                        <span class="font-sans text-amber-700">Chưa gán IMEI/Serial</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-slate-500">IMEI / Serial khách báo</dt>
                <dd class="font-mono font-semibold">
                    {{ collect([$claim->imei ? 'IMEI: '.$claim->imei : null, $claim->serial_number ? 'SN: '.$claim->serial_number : null])->filter()->implode(' · ') ?: '—' }}
                </dd>
            </div>
            <div><dt class="text-slate-500">Hạn bảo hành</dt><dd class="font-semibold">{{ $claim->device?->warranty_expires_at?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Nhóm lỗi khách chọn</dt><dd class="font-semibold">{{ $claim->issue_category_label }}</dd></div>
            <div><dt class="text-slate-500">Hình thức tiếp nhận</dt><dd class="font-semibold">{{ $claim->service_method_label }}</dd></div>
            <div><dt class="text-slate-500">Chi nhánh</dt><dd class="font-semibold">{{ $claim->branch?->name ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Gửi lúc</dt><dd class="font-semibold">{{ $claim->created_at->format('d/m/Y H:i') }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-slate-500">Mô tả chi tiết</dt><dd class="whitespace-pre-line font-semibold">{{ $claim->description }}</dd></div>
        </dl>
    </section>

    <section class="card mb-5 p-5">
        <h2 class="text-base font-bold text-slate-900 mb-3">Tiến trình bảo hành</h2>
        <div class="grid gap-2 {{ $isRejected ? 'sm:grid-cols-3' : 'sm:grid-cols-4' }}">
            @foreach ($progressSteps as $stepKey => $stepLabel)
                @php
                    $idx = array_search($stepKey, $stepOrder, true);
                    $isRejectedStep = $isRejected && $stepKey === 'rejected';
                    $isDone = ! $isRejectedStep && ($idx < $currentStepIndex || $claim->status === 'completed');
                    $isCurrent = ! $isRejected && $idx === $currentStepIndex && $claim->status !== 'completed';
                    $stepClass = match (true) {
                        $isRejectedStep => 'border-rose-200 bg-rose-50 text-rose-900',
                        $isDone => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                        $isCurrent => 'border-blue-300 bg-blue-50 text-blue-900 ring-1 ring-blue-200',
                        default => 'border-slate-200 bg-slate-50 text-slate-500',
                    };
                @endphp
                <div class="rounded-xl border p-3 text-xs {{ $stepClass }}">
                    <div class="font-bold">Bước {{ $idx + 1 }}</div>
                    <div class="mt-0.5 font-semibold">{{ $stepLabel }}</div>
                </div>
            @endforeach
        </div>
    </section>

    @if ($claim->warranty_approval_status === 'pending' && $claim->status === 'pending_intake')
        <section class="card mb-5 p-5 border-blue-200">
            <h2 class="text-lg font-bold text-slate-900">Tiếp nhận yêu cầu bảo hành</h2>
            <p class="text-sm text-slate-600 mt-1">Xác nhận đã tiếp nhận phiếu yêu cầu. Khách hàng sẽ thấy phiếu chuyển sang <strong>Bước 2: Đã tiếp nhận yêu cầu</strong> và nhận được thông báo ngay.</p>
            <form action="{{ route('admin.warranty-claims.accept', $claim) }}" method="POST" class="mt-4">
                @csrf
                <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-700 cursor-pointer">
                    Xác nhận tiếp nhận yêu cầu
                </button>
            </form>
        </section>
    @elseif ($claim->warranty_approval_status === 'pending')
        <section class="card mb-5 p-5 border-blue-200" x-data="{ showReject: {{ $errors->has('rejection_reason') ? 'true' : 'false' }}, reason: @js(old('rejection_reason', '')) }">
            <h2 class="text-lg font-bold text-slate-900">Xét duyệt bảo hành</h2>
            <p class="text-sm text-slate-600 mt-1">Chọn <strong>Có</strong> để chấp nhận bảo hành (phiếu chuyển sang <strong>Bước 3: Thiết bị đang trong tiến trình bảo hành</strong>) hoặc <strong>Không</strong> để từ chối. Hệ thống sẽ gửi thông báo ngay đến khách hàng.</p>

            <div class="mt-4 flex flex-col gap-3">
                <form action="{{ route('admin.warranty-claims.approve', $claim) }}" method="POST" class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 space-y-3">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="approve_imei" class="block text-xs font-semibold text-slate-700 mb-1">Xác nhận / Gán IMEI cho máy này (tùy chọn)</label>
                            <input
                                id="approve_imei"
                                name="imei"
                                type="text"
                                value="{{ old('imei', $claim->device?->imei ?: $claim->imei) }}"
                                placeholder="Nhập IMEI để định danh cố định máy trong đơn"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-mono"
                            >
                        </div>
                        <div>
                            <label for="approve_serial" class="block text-xs font-semibold text-slate-700 mb-1">Xác nhận / Gán Serial (tùy chọn)</label>
                            <input
                                id="approve_serial"
                                name="serial_number"
                                type="text"
                                value="{{ old('serial_number', $claim->device?->serial_number ?: $claim->serial_number) }}"
                                placeholder="Nhập Serial nếu có"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-mono"
                            >
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 cursor-pointer">
                            Có — Duyệt bảo hành
                        </button>
                        <button type="button" @click="showReject = !showReject" class="rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-rose-700 cursor-pointer">
                            Không — Từ chối bảo hành
                        </button>
                    </div>
                </form>
            </div>

            <form x-show="showReject" x-cloak action="{{ route('admin.warranty-claims.reject', $claim) }}" method="POST" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 space-y-3">
                @csrf
                <p class="text-sm font-bold text-rose-900">Chọn nhanh hoặc nhập lý do từ chối:</p>
                <div class="flex flex-wrap gap-2">
                    @foreach (['Thiết bị đã hết hạn bảo hành', 'Lỗi vật lý do rơi vỡ / vào nước', 'Không thuộc phạm vi bảo hành của hãng'] as $preset)
                        <button type="button" @click="reason = @js($preset)" class="rounded-lg border border-rose-300 bg-white px-3 py-1 text-xs font-medium text-rose-800 hover:bg-rose-100 cursor-pointer">
                            {{ $preset }}
                        </button>
                    @endforeach
                </div>
                <textarea
                    name="rejection_reason"
                    x-model="reason"
                    rows="3"
                    required
                    placeholder="Nhập lý do từ chối gửi tới khách hàng..."
                    class="w-full rounded-lg border border-rose-300 bg-white px-3 py-2 text-sm"
                ></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showReject = false" class="button button-secondary text-xs">Hủy</button>
                    <button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700 cursor-pointer">
                        Xác nhận từ chối &amp; Gửi thông báo
                    </button>
                </div>
            </form>
        </section>
    @else
        <section class="card mb-5 p-5 space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Kết quả xét duyệt &amp; Tiến trình bảo hành</h2>
                <p class="mt-1.5 text-sm text-slate-700">
                    Trạng thái duyệt: <strong>{{ $claim->warranty_approval_label }}</strong>
                    @if ($claim->reviewer)
                        · Người duyệt: <strong>{{ $claim->reviewer->name }}</strong>
                    @endif
                    @if ($claim->reviewed_at)
                        · Lúc: {{ $claim->reviewed_at->format('d/m/Y H:i') }}
                    @endif
                </p>
                @if ($claim->rejection_reason)
                    <p class="mt-1 text-sm text-rose-700">Lý do từ chối: <strong>{{ $claim->rejection_reason }}</strong></p>
                @endif
            </div>

            @if ($claim->warranty_approval_status === 'approved')
                @if ($claim->status === 'accepted')
                    <form action="{{ route('admin.warranty-claims.progress.update', $claim) }}" method="POST" class="rounded-xl border border-blue-200 bg-blue-50/60 p-4 space-y-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="in_warranty">
                        <div>
                            <p class="text-sm font-bold text-slate-900">Bước tiếp theo: Thiết bị đang trong tiến trình bảo hành</p>
                            <p class="text-xs text-slate-600 mt-0.5">Xác nhận đã nhận máy thực tế và bắt đầu kiểm tra / sửa chữa bảo hành cho khách hàng.</p>
                        </div>
                        <div>
                            <label for="in_warranty_note" class="block text-xs font-semibold text-slate-700 mb-1">Ghi chú gửi khách hàng (tùy chọn)</label>
                            <textarea
                                id="in_warranty_note"
                                name="customer_note"
                                rows="2"
                                placeholder="VD: Đã nhận máy tại chi nhánh, kỹ thuật viên đang kiểm tra màn hình và xử lý bảo hành..."
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                            >{{ old('customer_note') }}</textarea>
                        </div>
                        <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-700 cursor-pointer">
                            Chuyển sang: Thiết bị đang trong tiến trình bảo hành
                        </button>
                    </form>
                @elseif ($claim->status === 'in_warranty')
                    <form action="{{ route('admin.warranty-claims.progress.update', $claim) }}" method="POST" class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 space-y-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="completed">
                        <div>
                            <p class="text-sm font-bold text-slate-900">Bước hoàn tất: Thiết bị bảo hành hoàn tất</p>
                            <p class="text-xs text-slate-600 mt-0.5">Xác nhận thiết bị đã xử lý bảo hành xong và thông báo cho khách hàng nhận lại máy.</p>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="parts_replaced" class="block text-xs font-semibold text-slate-700 mb-1">Hạng mục / Linh kiện đã bảo hành (tùy chọn)</label>
                                <input
                                    id="parts_replaced"
                                    name="parts_replaced"
                                    type="text"
                                    value="{{ old('parts_replaced', $claim->parts_replaced) }}"
                                    placeholder="VD: Thay cụm màn hình chính hãng mới"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                                >
                            </div>
                            <div>
                                <label for="completed_note" class="block text-xs font-semibold text-slate-700 mb-1">Ghi chú hoàn tất gửi khách hàng (tùy chọn)</label>
                                <input
                                    id="completed_note"
                                    name="customer_note"
                                    type="text"
                                    value="{{ old('customer_note') }}"
                                    placeholder="VD: Máy đã bảo hành xong, mời quý khách ghé chi nhánh nhận máy"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                                >
                            </div>
                        </div>
                        <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 cursor-pointer">
                            Xác nhận: Thiết bị bảo hành hoàn tất
                        </button>
                    </form>
                @elseif ($claim->status === 'completed')
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                        <p class="font-bold">Thiết bị bảo hành hoàn tất</p>
                        @if ($claim->completed_at)
                            <p class="mt-1 text-xs text-emerald-800">Hoàn tất lúc: <strong>{{ $claim->completed_at->format('d/m/Y H:i') }}</strong></p>
                        @endif
                        @if ($claim->parts_replaced)
                            <p class="mt-1 text-xs text-emerald-800">Hạng mục đã xử lý: <strong>{{ $claim->parts_replaced }}</strong></p>
                        @endif
                    </div>
                @endif
            @endif
        </section>
    @endif

    <section class="card p-5">
        <h2 class="text-base font-bold text-slate-900">Lịch sử phiếu</h2>
        <div class="mt-3 space-y-2.5">
            @foreach ($claim->histories as $history)
                <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold">{{ $claim->warrantyStatusLabel($history->to_status) }}</span>
                        <span class="text-xs text-slate-500">{{ $history->created_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    @if ($history->customer_note)
                        <p class="mt-1 text-slate-700">{{ $history->customer_note }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endsection
