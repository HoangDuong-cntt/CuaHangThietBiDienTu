@extends('layouts.admin')

@section('title', 'Trả hàng / Hoàn tiền')
@section('page-heading', 'Yêu cầu trả hàng / hoàn tiền')

@section('admin-content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">BÁN HÀNG &amp; CSKH</p>
            <h1>Yêu cầu trả hàng / hoàn tiền</h1>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('admin.orders.index') }}">Quay lại đơn hàng</a>
        </div>
    </div>

    @if (session('status'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Bộ lọc & thống kê nhanh -->
    <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            @php
                $quickTabs = [
                    '' => ['label' => 'Tất cả', 'count' => $statusCounts['all'] ?? 0],
                    'requested' => ['label' => 'Chờ duyệt', 'count' => $statusCounts['requested'] ?? 0],
                    'approved' => ['label' => 'Chờ nhận hàng', 'count' => $statusCounts['approved'] ?? 0],
                    'received_pending_inspect' => ['label' => 'Đã nhận / Chờ kiểm tra', 'count' => $statusCounts['received_pending_inspect'] ?? 0],
                    'inspected_ready' => ['label' => 'Đã kiểm tra, chờ hoàn tiền', 'count' => $statusCounts['inspected_ready'] ?? 0],
                    'refunded' => ['label' => 'Đã hoàn tiền', 'count' => $statusCounts['refunded'] ?? 0],
                ];
            @endphp
            @foreach ($quickTabs as $tabKey => $tab)
                @php
                    $isActiveTab = ($filters['status'] ?? '') === $tabKey;
                @endphp
                <a href="{{ $tabKey === '' ? route('admin.order-returns.index') : route('admin.order-returns.index', ['status' => $tabKey]) }}"
                   class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors {{ $isActiveTab ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="rounded-full px-1.5 py-0.2 text-[10px] font-bold tabular-nums {{ $isActiveTab ? 'bg-white/20 text-white' : 'bg-white text-slate-600 border border-slate-200' }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <form action="{{ route('admin.order-returns.index') }}" method="GET" class="grid gap-3 md:grid-cols-12 items-end">
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-slate-600 mb-1" for="filter-q">Tìm kiếm</label>
                <input id="filter-q"
                       name="q"
                       value="{{ $filters['q'] ?? '' }}"
                       placeholder="Mã đơn, #ID, tên/email khách..."
                       class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1" for="filter-status">Trạng thái</label>
                <select id="filter-status"
                        name="status"
                        class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                    <option value="">Tất cả trạng thái</option>
                    <option value="requested" @selected(($filters['status'] ?? '') === 'requested')>Chờ duyệt</option>
                    <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>Đã duyệt, chờ nhận</option>
                    <option value="received_pending_inspect" @selected(($filters['status'] ?? '') === 'received_pending_inspect')>Đã nhận / Chờ kiểm tra</option>
                    <option value="received" @selected(($filters['status'] ?? '') === 'received')>Tất cả đã nhận hàng</option>
                    <option value="inspected_ready" @selected(($filters['status'] ?? '') === 'inspected_ready')>Đã kiểm tra, chờ hoàn tiền</option>
                    <option value="refunded" @selected(($filters['status'] ?? '') === 'refunded')>Đã hoàn tiền</option>
                    <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>Từ chối</option>
                    <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>Khách đã hủy</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1" for="filter-type">Loại yêu cầu</label>
                <select id="filter-type"
                        name="request_type"
                        class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                    <option value="">Tất cả loại</option>
                    <option value="change_of_mind" @selected(($filters['request_type'] ?? '') === 'change_of_mind')>Đổi ý</option>
                    <option value="defective" @selected(($filters['request_type'] ?? '') === 'defective')>Hàng lỗi</option>
                    <option value="wrong_item" @selected(($filters['request_type'] ?? '') === 'wrong_item')>Giao sai sản phẩm</option>
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-slate-600 mb-1" for="filter-branch">Chi nhánh nhận</label>
                <select id="filter-branch"
                        name="received_branch_id"
                        class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                    <option value="">Tất cả chi nhánh nhận</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(($filters['received_branch_id'] ?? null) === $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit"
                        class="inline-flex h-[40px] flex-1 items-center justify-center rounded-xl bg-blue-600 px-4 text-xs font-bold text-white shadow-xs hover:bg-blue-700 transition-colors cursor-pointer">
                    Lọc
                </button>
                <a href="{{ route('admin.order-returns.index') }}"
                   class="inline-flex h-[40px] items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition-colors">
                    Đặt lại
                </a>
            </div>
        </form>
    </section>

    <!-- Danh sách yêu cầu -->
    <div class="space-y-5">
        @forelse ($returnRequests as $returnRequest)
            @php
                $statusBadgeClass = match ($returnRequest->status) {
                    \App\Models\OrderReturnRequest::STATUS_REQUESTED => 'border-amber-200 bg-amber-50 text-amber-800',
                    \App\Models\OrderReturnRequest::STATUS_APPROVED => 'border-blue-200 bg-blue-50 text-blue-800',
                    \App\Models\OrderReturnRequest::STATUS_RECEIVED => 'border-indigo-200 bg-indigo-50 text-indigo-800',
                    \App\Models\OrderReturnRequest::STATUS_REFUNDED => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                    \App\Models\OrderReturnRequest::STATUS_REJECTED => 'border-rose-200 bg-rose-50 text-rose-800',
                    default => 'border-slate-200 bg-slate-100 text-slate-700',
                };
                $typeBadgeClass = match ($returnRequest->request_type) {
                    \App\Models\OrderReturnRequest::TYPE_DEFECTIVE => 'border-rose-200 bg-rose-50 text-rose-700',
                    \App\Models\OrderReturnRequest::TYPE_WRONG_ITEM => 'border-amber-200 bg-amber-50 text-amber-700',
                    default => 'border-slate-200 bg-slate-100 text-slate-700',
                };
            @endphp

            <section class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
                <!-- Card Header -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/70 px-5 py-4">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-md bg-slate-200/70 px-2 py-0.5 font-mono text-[11px] font-bold text-slate-700">
                                Yêu cầu #{{ $returnRequest->id }}
                            </span>
                            <a class="text-base font-extrabold text-blue-700 hover:underline"
                               href="{{ route('admin.orders.show', $returnRequest->order->order_code) }}">
                                Đơn {{ $returnRequest->order->order_code }}
                            </a>
                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $typeBadgeClass }}">
                                {{ $returnRequest->requestTypeLabel() }}
                            </span>
                            @if ($returnRequest->isPrioritySupport())
                                <span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-[11px] font-bold text-blue-700">
                                    Ưu tiên · Miễn phí thu hồi
                                </span>
                            @endif
                            @if ($returnRequest->condition_confirmed)
                                <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                    Khách đã xác nhận nguyên hộp / thoát TK
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500">
                            <span class="font-semibold text-slate-700">{{ $returnRequest->order->user->name }}</span>
                            · {{ $returnRequest->order->user->email }}
                            · {{ $returnRequest->created_at?->format('d/m/Y H:i') }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.order-returns.receipt', $returnRequest->id) }}"
                           class="inline-flex items-center rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            Phiếu PDF
                        </a>
                        <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold {{ $statusBadgeClass }}">
                            {{ $returnRequest->statusLabel() }}
                        </span>
                    </div>
                </div>

                <!-- Card Body -->
                <div class="p-5 space-y-5">
                    <div class="grid gap-4 lg:grid-cols-12">
                        <!-- Sản phẩm trả -->
                        <div class="lg:col-span-7 rounded-xl border border-slate-200/80 bg-slate-50/50 p-4 space-y-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Sản phẩm khách yêu cầu trả</h3>
                            <ul class="divide-y divide-slate-200/70">
                                @foreach ($returnRequest->items as $returnItem)
                                    @php
                                        $showMultiUnitDetails = $returnRequest->hasMultipleUnits() || ! empty($returnItem->unit_evidences) || $returnItem->hasPerUnitInspections();
                                        $unitRows = $showMultiUnitDetails
                                            ? $returnItem->unitBreakdown($returnRequest->status, $returnRequest->request_type)
                                            : [];
                                    @endphp
                                    <li class="py-2 first:pt-0 last:pb-0 space-y-2 text-sm">
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <span class="font-semibold text-slate-800">
                                                {{ $returnItem->orderItem->product_name }}
                                                @if ($returnItem->orderItem->used_device_unit_id)
                                                    <span class="ml-1 rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-700">Like New</span>
                                                @endif
                                            </span>
                                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                                @if ($returnRequest->hasMultipleUnits())
                                                    <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $returnItem->statusBadgeClasses($returnRequest->status) }}">
                                                        {{ $returnItem->statusLabel($returnRequest->status) }}
                                                    </span>
                                                @endif
                                                <span class="rounded-lg bg-white border border-slate-200 px-2.5 py-0.5 text-xs font-bold text-slate-700">
                                                    × {{ $returnItem->quantity }}
                                                </span>
                                            </div>
                                        </div>
                                        @if ($unitRows !== [])
                                            <div class="space-y-1.5 pl-2.5 border-l-2 border-amber-300 text-xs">
                                                @foreach ($unitRows as $unitIdx => $unit)
                                                    <div class="rounded-lg border border-slate-200 bg-white p-2 space-y-1">
                                                        <div class="flex flex-wrap items-center gap-1.5">
                                                            <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[11px] font-bold text-amber-900">
                                                                Máy #{{ $unit['unit_index'] }}
                                                            </span>
                                                            @if ($returnRequest->hasMultipleUnits())
                                                                <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $unit['badge_classes'] }}">
                                                                    {{ $unit['status_label'] }}
                                                                </span>
                                                                <span class="rounded bg-indigo-50 border border-indigo-200 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-800">
                                                                    {{ $unit['request_type_label'] }}
                                                                </span>
                                                            @endif
                                                            @if (! empty($unit['warranty_code']))
                                                                <span class="rounded bg-blue-50 border border-blue-200 px-1.5 py-0.5 font-mono font-bold text-blue-800">Mã BH: {{ $unit['warranty_code'] }}</span>
                                                            @endif
                                                            @if (! empty($unit['imei_or_serial']) && $unit['imei_or_serial'] !== ($unit['warranty_code'] ?? null))
                                                                <span class="font-mono font-bold text-slate-800">IMEI/SN: {{ $unit['imei_or_serial'] }}</span>
                                                            @endif
                                                            @if (! empty($unit['note']))
                                                                <span class="text-slate-600">— {{ $unit['note'] }}</span>
                                                            @endif
                                                        </div>
                                                        @if (! empty($unit['photos']))
                                                            <div class="flex flex-wrap gap-1.5">
                                                                @foreach ($unit['photos'] as $uPhotoIdx => $uPhotoPath)
                                                                    @php
                                                                        $unitEvidenceUrl = route('admin.order-returns.unit-evidence', [$returnRequest->id, $returnItem->id, $unitIdx, $uPhotoIdx]);
                                                                    @endphp
                                                                    <a href="{{ $unitEvidenceUrl }}"
                                                                       target="_blank"
                                                                       rel="noopener"
                                                                       class="inline-flex items-center rounded border border-blue-200 bg-blue-50 px-2 py-0.5 font-semibold text-blue-700 hover:bg-blue-100">
                                                                        {{ \App\Models\OrderReturnRequest::isVideoEvidencePath($uPhotoPath) ? 'Video' : 'Ảnh' }} {{ $uPhotoIdx + 1 }}
                                                                    </a>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <!-- Lý do, ảnh minh chứng, vận đơn -->
                        <div class="lg:col-span-5 rounded-xl border border-slate-200/80 bg-slate-50/50 p-4 space-y-2.5 text-sm">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Thông tin yêu cầu</h3>
                            <p class="text-slate-800"><strong class="text-slate-600">Lý do:</strong> {{ $returnRequest->reason }}</p>

                            @if ($returnRequest->evidence_photos)
                                <div class="flex flex-wrap items-center gap-2 pt-1 text-xs">
                                    <span class="font-semibold text-slate-600">Minh chứng:</span>
                                    @foreach ($returnRequest->evidence_photos as $photoIndex => $photoPath)
                                        @php
                                            $evidenceUrl = route('admin.order-returns.evidence-photo', [$returnRequest->id, $photoIndex]);
                                        @endphp
                                        @if (\App\Models\OrderReturnRequest::isVideoEvidencePath($photoPath))
                                            <a href="{{ $evidenceUrl }}"
                                               target="_blank"
                                               rel="noopener"
                                               class="inline-flex items-center rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 font-semibold text-indigo-700 hover:bg-indigo-100">
                                                Video {{ $photoIndex + 1 }}
                                            </a>
                                        @else
                                            <a href="{{ $evidenceUrl }}"
                                               target="_blank"
                                               rel="noopener"
                                               class="inline-flex items-center rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 font-semibold text-blue-700 hover:bg-blue-100">
                                                Ảnh {{ $photoIndex + 1 }}
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @endif

                            @if ($returnRequest->preferredRefundMethodLabel())
                                <p class="text-xs text-slate-700">
                                    <strong class="text-slate-600">Khách chọn nhận tiền:</strong>
                                    <span class="rounded bg-white border border-slate-200 px-2 py-0.5 font-semibold">{{ $returnRequest->preferredRefundMethodLabel() }}</span>
                                </p>
                            @endif

                            @if ($returnRequest->customer_tracking_code)
                                <p class="text-xs text-slate-700">
                                    <strong class="text-slate-600">Mã vận đơn gửi trả:</strong>
                                    <span class="rounded bg-white border border-slate-200 px-2 py-0.5 font-mono font-bold">{{ $returnRequest->customer_tracking_code }}</span>
                                </p>
                            @endif

                            @if ($returnRequest->hasRefundBankDetails())
                                <p class="text-xs text-slate-700">
                                    <strong class="text-slate-600">TK nhận hoàn tiền:</strong>
                                    {{ $returnRequest->refund_bank_name }} ·
                                    <span class="font-mono font-bold">{{ $returnRequest->refund_bank_account_number }}</span>
                                    ({{ $returnRequest->refund_bank_account_name }})
                                </p>
                            @endif

                            @if ($returnRequest->receivedBranch)
                                <p class="text-xs text-slate-700">
                                    <strong class="text-slate-600">Chi nhánh nhận:</strong> {{ $returnRequest->receivedBranch->name }}
                                </p>
                            @endif

                            @if ($returnRequest->admin_note)
                                <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700">
                                    <strong class="text-slate-600">Ghi chú xử lý:</strong> {{ $returnRequest->admin_note }}
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($returnRequest->histories->isNotEmpty())
                        <details class="rounded-xl border border-slate-200/80 bg-slate-50/40 px-4 py-3 text-xs">
                            <summary class="cursor-pointer font-bold text-slate-700 select-none">
                                Lịch sử thao tác ({{ $returnRequest->histories->count() }})
                            </summary>
                            <ol class="mt-3 space-y-2.5 border-l-2 border-slate-200 pl-4">
                                @foreach ($returnRequest->histories as $history)
                                    <li>
                                        <p class="font-bold text-slate-800">
                                            {{ $history->eventLabel() }}
                                            <span class="font-normal text-slate-500">· {{ $history->actor?->name ?? 'Tài khoản đã xóa' }}</span>
                                        </p>
                                        <p class="text-[11px] text-slate-400">{{ $history->created_at?->format('d/m/Y H:i') }}</p>
                                        @if ($history->note)
                                            <p class="mt-0.5 text-slate-600">{{ $history->note }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </details>
                    @endif

                    <!-- Khu vực thao tác theo trạng thái -->
                    @if ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_REQUESTED)
                        <div class="border-t border-slate-100 pt-4 grid gap-3 lg:grid-cols-12 items-center">
                            <form action="{{ route('admin.order-returns.status', $returnRequest->id) }}" method="POST" class="lg:col-span-3">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="approved">
                                <button type="submit"
                                        class="inline-flex h-[40px] w-full items-center justify-center rounded-xl bg-blue-600 px-4 text-xs font-bold text-white shadow-xs hover:bg-blue-700 transition-colors cursor-pointer">
                                    Duyệt yêu cầu
                                </button>
                            </form>

                            <form action="{{ route('admin.order-returns.status', $returnRequest->id) }}" method="POST" class="lg:col-span-9 flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="rejected">
                                <input name="admin_note"
                                       placeholder="Nhập lý do từ chối yêu cầu..."
                                       required
                                       class="flex-1 !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                                <button type="submit"
                                        class="inline-flex h-[40px] shrink-0 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-5 text-xs font-bold text-rose-700 hover:bg-rose-100 transition-colors cursor-pointer">
                                    Từ chối
                                </button>
                            </form>
                        </div>
                    @elseif ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_APPROVED)
                        <div class="border-t border-slate-100 pt-4 space-y-3">
                            <form action="{{ route('admin.order-returns.status', $returnRequest->id) }}" method="POST" class="rounded-xl border border-blue-200 bg-blue-50/50 p-4 space-y-3">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="received">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-blue-900">Tiếp nhận hàng trả tại chi nhánh</h4>

                                @foreach ($returnRequest->items as $returnItem)
                                    @php
                                        $allLineDevices = $returnItem->orderItem->devices
                                            ->whereNull('replaces_device_id')
                                            ->values();
                                        $activeDevices = $allLineDevices
                                            ->where('status', 'active')
                                            ->values();
                                        $totalLineDevices = $allLineDevices->count();
                                        $allUnidentified = $activeDevices->isNotEmpty()
                                            && $activeDevices->every(static fn ($d): bool => blank($d->imei) && blank($d->serial_number));
                                        $usedUnit = $returnItem->orderItem->usedUnit;
                                        $unitEvidences = collect($returnItem->unit_evidences ?? []);
                                        $declaredIds = $unitEvidences
                                            ->pluck('device_id')
                                            ->filter(static fn ($id): bool => is_numeric($id))
                                            ->map(static fn ($id): int => (int) $id);
                                        $declaredIdentifiers = $unitEvidences
                                            ->flatMap(static fn ($u): array => [
                                                trim((string) ($u['warranty_code'] ?? '')),
                                                trim((string) ($u['imei_or_serial'] ?? '')),
                                            ])
                                            ->filter()
                                            ->values()
                                            ->all();
                                        $customerSelectedDeviceIds = $activeDevices
                                            ->filter(static function ($device) use ($declaredIds, $declaredIdentifiers): bool {
                                                if ($declaredIds->contains((int) $device->id)) {
                                                    return true;
                                                }

                                                return collect([$device->warranty_code, $device->imei, $device->serial_number])
                                                    ->filter()
                                                    ->contains(static fn ($code): bool => in_array((string) $code, $declaredIdentifiers, true));
                                            })
                                            ->pluck('id')
                                            ->map(static fn ($id): int => (int) $id)
                                            ->take((int) $returnItem->quantity)
                                            ->values()
                                            ->all();
                                        $lockOtherDevices = count($customerSelectedDeviceIds) === (int) $returnItem->quantity;
                                    @endphp
                                    @if ($activeDevices->isNotEmpty() || $usedUnit !== null)
                                        <fieldset x-ref="deviceFieldset"
                                                  class="rounded-xl border border-blue-200 bg-white p-3 space-y-2.5"
                                                  x-data="{
                                                      requiredQty: {{ (int) $returnItem->quantity }},
                                                      selectedCount: {{ count($customerSelectedDeviceIds) }},
                                                      init() {
                                                          this.updateCount();
                                                      },
                                                      updateCount() {
                                                          const root = this.$refs.deviceFieldset;
                                                          if (!root) {
                                                              return;
                                                          }
                                                          this.selectedCount = root.querySelectorAll('input[type=checkbox]:checked').length;
                                                      },
                                                      autoSelectEligible() {
                                                          const root = this.$refs.deviceFieldset;
                                                          if (!root) {
                                                              return;
                                                          }
                                                          const boxes = Array.from(root.querySelectorAll('input[type=checkbox]:not(:disabled)'));
                                                          boxes.forEach(cb => cb.checked = false);
                                                          const customerPicked = boxes.filter(cb => cb.dataset.customerSelected === '1' && cb.dataset.hasOpenClaim === '0');
                                                          const customerFallback = boxes.filter(cb => cb.dataset.customerSelected === '1' && cb.dataset.hasOpenClaim === '1');
                                                          const preferred = boxes.filter(cb => cb.dataset.customerSelected !== '1' && cb.dataset.hasOpenClaim === '0');
                                                          const fallback = boxes.filter(cb => cb.dataset.customerSelected !== '1' && cb.dataset.hasOpenClaim === '1');
                                                          [...customerPicked, ...customerFallback, ...preferred, ...fallback].slice(0, this.requiredQty).forEach(cb => cb.checked = true);
                                                          this.updateCount();
                                                      },
                                                      clearSelection() {
                                                          const root = this.$refs.deviceFieldset;
                                                          if (!root) {
                                                              return;
                                                          }
                                                          root.querySelectorAll('input[type=checkbox]:not(:disabled)').forEach(cb => {
                                                              if (cb.dataset.customerSelected !== '1') {
                                                                  cb.checked = false;
                                                              }
                                                          });
                                                          this.updateCount();
                                                      }
                                                  }">
                                            <legend class="px-1.5 text-xs font-bold text-slate-700">
                                                Đối soát thiết bị: {{ $returnItem->orderItem->product_name }} (Cần khóa {{ $returnItem->quantity }}/{{ $activeDevices->count() }} máy đang hoạt động)
                                            </legend>
                                            @if ($usedUnit !== null)
                                                <p class="text-xs text-slate-600">
                                                    IMEI Like New đã bán: <strong class="font-mono text-slate-900">{{ $usedUnit->imei ?: $usedUnit->serial_number }}</strong>
                                                </p>
                                            @endif
                                            @if ($activeDevices->isNotEmpty())
                                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                                    <span class="font-semibold" :class="selectedCount === requiredQty ? 'text-emerald-700' : 'text-amber-700'">
                                                        Đã chọn <span x-text="selectedCount">{{ count($customerSelectedDeviceIds) }}</span> / {{ $returnItem->quantity }} máy
                                                    </span>
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        @if (! $lockOtherDevices)
                                                            <button type="button"
                                                                    @click="autoSelectEligible()"
                                                                    class="rounded-md border border-blue-200 bg-blue-50 px-2.5 py-1 font-semibold text-blue-700 hover:bg-blue-100 cursor-pointer">
                                                                Chọn nhanh {{ $returnItem->quantity }} máy hợp lệ
                                                            </button>
                                                            <button type="button"
                                                                    x-show="selectedCount > {{ count($customerSelectedDeviceIds) }}"
                                                                    @click="clearSelection()"
                                                                    class="rounded-md border border-slate-200 bg-white px-2 py-1 font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">
                                                                Bỏ chọn thêm
                                                            </button>
                                                        @else
                                                            <button type="button"
                                                                    x-show="selectedCount < requiredQty"
                                                                    @click="autoSelectEligible()"
                                                                    class="rounded-md border border-blue-200 bg-blue-50 px-2.5 py-1 font-semibold text-blue-700 hover:bg-blue-100 cursor-pointer">
                                                                Chọn lại đúng {{ $returnItem->quantity }} mã khách khai báo
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                                @if ($lockOtherDevices)
                                                    <p class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 text-[11px] text-blue-900">
                                                        Đã khóa đúng <strong>{{ count($customerSelectedDeviceIds) }}/{{ $returnItem->quantity }}</strong> mã bảo hành khách hàng đã chọn trả. Các máy không khớp đã được khóa để chống sai lệch thiết bị.
                                                    </p>
                                                @elseif ($customerSelectedDeviceIds !== [])
                                                    <p class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 text-[11px] text-blue-900">
                                                        Khách đã khai báo sẵn <strong>{{ count($customerSelectedDeviceIds) }}/{{ $returnItem->quantity }}</strong> mã bảo hành (bắt buộc khớp). Vui lòng chọn thêm {{ (int) $returnItem->quantity - count($customerSelectedDeviceIds) }} máy thực tế còn lại.
                                                    </p>
                                                @elseif ($allUnidentified)
                                                    <p class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-[11px] text-amber-800">
                                                        Các máy trong dòng hàng này chưa được gán IMEI/Serial riêng. Bạn có thể bấm <strong>“Chọn nhanh {{ $returnItem->quantity }} máy hợp lệ”</strong> hoặc bỏ trống để hệ thống tự động khóa các mã BH không có phiếu bảo hành mở.
                                                    </p>
                                                @endif
                                                <div class="grid gap-2 sm:grid-cols-2">
                                                    @foreach ($activeDevices as $device)
                                                        @php
                                                            $unitPosition = $allLineDevices->search(static fn ($d): bool => $d->id === $device->id);
                                                            $unitLabel = ($unitPosition !== false && $totalLineDevices > 1)
                                                                ? 'Máy #'.($unitPosition + 1).'/'.$totalLineDevices
                                                                : null;
                                                            $openClaim = $device->relationLoaded('serviceRequests') ? $device->serviceRequests->first() : null;
                                                            $isCustomerSelected = in_array((int) $device->id, $customerSelectedDeviceIds, true);
                                                            $isDisabledOption = $lockOtherDevices && ! $isCustomerSelected;
                                                            $cardClasses = $isDisabledOption
                                                                ? 'border-slate-200 bg-slate-50/80 opacity-55 cursor-not-allowed'
                                                                : ($openClaim
                                                                    ? 'border-amber-300 bg-amber-50/60 cursor-pointer'
                                                                    : ($isCustomerSelected
                                                                        ? 'border-blue-400 bg-blue-50/40 ring-1 ring-blue-500/20 cursor-pointer'
                                                                        : 'border-slate-200 hover:bg-slate-50 cursor-pointer'));
                                                        @endphp
                                                        <label class="flex items-start gap-2 rounded-lg border px-3 py-2 text-xs {{ $cardClasses }}">
                                                            <input type="checkbox"
                                                                   name="items[{{ $returnItem->id }}][device_ids][]"
                                                                   value="{{ $device->id }}"
                                                                   @checked($isCustomerSelected)
                                                                   @disabled($isDisabledOption)
                                                                   data-customer-selected="{{ $isCustomerSelected ? '1' : '0' }}"
                                                                   data-has-open-claim="{{ $openClaim ? '1' : '0' }}"
                                                                   @change="updateCount()"
                                                                   class="mt-0.5 rounded border-slate-300 accent-blue-600 disabled:cursor-not-allowed">
                                                            <span class="flex flex-col gap-0.5 min-w-0">
                                                                <span class="font-semibold text-slate-800 flex flex-wrap items-center gap-1">
                                                                    @if ($unitLabel)
                                                                        <span class="rounded bg-indigo-50 border border-indigo-200 px-1.5 py-0.2 text-[10px] font-bold text-indigo-700">{{ $unitLabel }}</span>
                                                                    @endif
                                                                    <span class="font-mono">Mã BH: {{ $device->warranty_code ?: '—' }}</span>
                                                                    @if ($isCustomerSelected)
                                                                        <span class="rounded bg-blue-600 px-1.5 py-0.2 text-[10px] font-bold text-white">Khách chọn trả</span>
                                                                    @elseif ($isDisabledOption)
                                                                        <span class="rounded bg-slate-200 px-1.5 py-0.2 text-[10px] font-semibold text-slate-600">Không khớp phiếu</span>
                                                                    @endif
                                                                </span>
                                                                <span class="text-[11px] text-slate-600 font-mono">
                                                                    @if ($device->imei)
                                                                        IMEI: {{ $device->imei }}
                                                                    @elseif ($device->serial_number)
                                                                        SN: {{ $device->serial_number }}
                                                                    @else
                                                                        <span class="font-sans text-slate-400">Chưa gán IMEI/Serial</span>
                                                                    @endif
                                                                </span>
                                                                @if ($openClaim)
                                                                    <span class="inline-flex w-fit rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">
                                                                        Đang có phiếu BH: {{ $openClaim->ticket_code }}
                                                                    </span>
                                                                @endif
                                                            </span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @endif
                                            <div>
                                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Quét / nhập IMEI-Serial hoặc Mã BH thực tế để chống tráo máy (tùy chọn)</label>
                                                <input name="items[{{ $returnItem->id }}][scanned_imei]"
                                                       placeholder="Quét mã vạch hoặc nhập IMEI/Serial/Mã BH trên máy khách gửi về..."
                                                       class="w-full !min-h-[36px] !h-[36px] !py-1 !px-3 !rounded-lg !text-xs border-slate-300 bg-slate-50 font-mono">
                                            </div>
                                        </fieldset>
                                    @endif
                                @endforeach

                                <div class="grid gap-3 md:grid-cols-12 items-end">
                                    <div class="md:col-span-4">
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Chi nhánh nhận hàng trả</label>
                                        <select name="received_branch_id" required class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                                            @foreach ($branches as $branch)
                                                <option value="{{ $branch->id }}" @selected((int) old('received_branch_id') === $branch->id)>{{ $branch->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="md:col-span-5">
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Ghi chú tiếp nhận</label>
                                        <input name="admin_note"
                                               value="{{ old('admin_note') }}"
                                               required
                                               minlength="3"
                                               maxlength="1000"
                                               placeholder="VD: Đã nhận đủ hộp và phụ kiện..."
                                               class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                                    </div>
                                    <div class="md:col-span-3">
                                        <button type="submit"
                                                class="inline-flex h-[40px] w-full items-center justify-center rounded-xl bg-blue-600 px-4 text-xs font-bold text-white shadow-xs hover:bg-blue-700 transition-colors cursor-pointer">
                                            Xác nhận đã nhận hàng
                                        </button>
                                    </div>
                                </div>
                            </form>

                            <form action="{{ route('admin.order-returns.status', $returnRequest->id) }}" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 pt-1">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="rejected">
                                <input name="admin_note"
                                       required
                                       minlength="3"
                                       maxlength="1000"
                                       placeholder="Nhập lý do từ chối nếu không thể tiếp nhận hàng trả..."
                                       class="flex-1 !min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                                <button type="submit"
                                        onclick="return confirm('Xác nhận từ chối yêu cầu trả hàng này trước khi nhận?')"
                                        class="inline-flex h-[38px] shrink-0 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-4 text-xs font-bold text-rose-700 hover:bg-rose-100 transition-colors cursor-pointer">
                                    Từ chối trước khi nhận
                                </button>
                            </form>
                        </div>
                    @elseif ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_RECEIVED)
                        <div class="border-t border-slate-100 pt-4 space-y-4">
                            @if ($returnRequest->items->contains(fn ($returnItem) => $returnItem->inspected_at === null))
                                @php
                                    $usePerUnitInspection = $returnRequest->hasMultipleUnits();
                                @endphp
                                <form action="{{ route('admin.order-returns.inspect', $returnRequest->id) }}" method="POST" enctype="multipart/form-data" class="rounded-xl border border-amber-200 bg-amber-50/70 p-4 space-y-4">
                                    @csrf
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h3 class="text-sm font-bold text-amber-950">Kiểm tra tình trạng từng sản phẩm</h3>
                                        @if ($usePerUnitInspection)
                                            <span class="rounded-full bg-amber-200/80 px-2.5 py-0.5 text-[11px] font-bold text-amber-950">
                                                Tách kiểm tra riêng cho {{ $returnRequest->totalUnitsCount() }} máy
                                            </span>
                                        @endif
                                    </div>
                                    @foreach ($returnRequest->items as $returnItem)
                                        @php
                                            $inspectUnits = $returnItem->unitBreakdown($returnRequest->status, $returnRequest->request_type);
                                            $splitThisItemByUnit = (int) $returnItem->quantity >= 2 || $usePerUnitInspection;
                                        @endphp
                                        <div class="rounded-xl border border-amber-200/80 bg-white p-4 space-y-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <p class="text-sm font-bold text-slate-900">{{ $returnItem->orderItem->product_name }} × {{ $returnItem->quantity }}</p>
                                                @if ($usePerUnitInspection)
                                                    <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $returnItem->statusBadgeClasses($returnRequest->status) }}">
                                                        {{ $returnItem->statusLabel($returnRequest->status) }}
                                                    </span>
                                                @endif
                                            </div>

                                            @if ($splitThisItemByUnit)
                                                <div class="space-y-3">
                                                    @foreach ($inspectUnits as $uIdx => $unit)
                                                        @php
                                                            $oldUnitStatus = old("items.{$returnItem->id}.units.{$uIdx}.unit_status", \App\Models\OrderReturnRequestItem::UNIT_STATUS_APPROVED);
                                                            $defaultUnitDisposition = $returnItem->orderItem->used_device_unit_id ? 'used_device_qc' : 'restock';
                                                            $oldUnitDisposition = old("items.{$returnItem->id}.units.{$uIdx}.disposition", $defaultUnitDisposition);
                                                        @endphp
                                                        <div x-data="{
                                                                unitStatus: @js($oldUnitStatus),
                                                                disposition: @js($oldUnitDisposition)
                                                             }"
                                                             :class="unitStatus === 'rejected' ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-slate-50/70'"
                                                             class="rounded-xl border p-3.5 space-y-3 transition-colors">
                                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                                                    <span class="rounded-lg bg-slate-900 px-2 py-0.5 text-[11px] font-bold text-white">
                                                                        Máy #{{ $unit['unit_index'] }}
                                                                    </span>
                                                                    @if (! empty($unit['warranty_code']))
                                                                        <span class="rounded bg-blue-50 border border-blue-200 px-2 py-0.5 font-mono text-[11px] font-bold text-blue-800">
                                                                            Mã BH: {{ $unit['warranty_code'] }}
                                                                        </span>
                                                                    @endif
                                                                    @if (! empty($unit['imei_or_serial']) && $unit['imei_or_serial'] !== ($unit['warranty_code'] ?? null))
                                                                        <span class="rounded bg-white border border-slate-200 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-700">
                                                                            IMEI/SN: {{ $unit['imei_or_serial'] }}
                                                                        </span>
                                                                    @endif
                                                                    <span class="rounded bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[11px] font-semibold text-indigo-800">
                                                                        Lý do khách: {{ $unit['request_type_label'] }}
                                                                    </span>
                                                                </div>
                                                                <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                                                      :class="unitStatus === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800'"
                                                                      x-text="unitStatus === 'rejected' ? 'Từ chối hoàn máy này' : 'Đạt điều kiện hoàn tiền'"></span>
                                                            </div>
                                                            @if (! empty($unit['note']))
                                                                <p class="text-[11px] text-slate-600"><strong>Mô tả của khách:</strong> {{ $unit['note'] }}</p>
                                                            @endif
                                                            <div class="grid gap-3 md:grid-cols-3">
                                                                <div>
                                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Trạng thái thẩm định Máy #{{ $unit['unit_index'] }}</label>
                                                                    <select name="items[{{ $returnItem->id }}][units][{{ $uIdx }}][unit_status]"
                                                                            x-model="unitStatus"
                                                                            @change="if (unitStatus === 'rejected') { disposition = 'return_to_customer'; } else if (disposition === 'return_to_customer') { disposition = '{{ $defaultUnitDisposition }}'; }"
                                                                            required
                                                                            class="w-full !min-h-[38px] !h-[38px] !py-1 !px-3 !rounded-xl !text-xs border-slate-300 bg-white font-semibold">
                                                                        <option value="approved_for_refund">Đạt kiểm tra · Chấp nhận hoàn tiền</option>
                                                                        <option value="rejected">Không đạt · Từ chối hoàn máy này</option>
                                                                    </select>
                                                                </div>
                                                                <div>
                                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Hướng xử lý kho</label>
                                                                    <select name="items[{{ $returnItem->id }}][units][{{ $uIdx }}][disposition]"
                                                                            x-model="disposition"
                                                                            required
                                                                            class="w-full !min-h-[38px] !h-[38px] !py-1 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                                                                        <template x-if="unitStatus === 'approved_for_refund'">
                                                                            <optgroup label="Hướng xử lý máy đạt hoàn">
                                                                                @if ($returnItem->orderItem->used_device_unit_id)
                                                                                    <option value="used_device_qc">Chuyển sang quy trình QC Like New</option>
                                                                                @else
                                                                                    <option value="restock">Đạt kiểm tra, nhập kho chi nhánh nhận</option>
                                                                                @endif
                                                                                <option value="service">Giữ riêng để sửa chữa</option>
                                                                                <option value="write_off">Không đủ điều kiện bán lại</option>
                                                                            </optgroup>
                                                                        </template>
                                                                        <template x-if="unitStatus === 'rejected'">
                                                                            <option value="return_to_customer">Từ chối hoàn - Trả lại máy cho khách</option>
                                                                        </template>
                                                                    </select>
                                                                </div>
                                                                <div>
                                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ảnh tình trạng Máy #{{ $unit['unit_index'] }} (1–5 ảnh)</label>
                                                                    <input type="file"
                                                                           name="items[{{ $returnItem->id }}][units][{{ $uIdx }}][photos][]"
                                                                           accept="image/jpeg,image/png,image/webp"
                                                                           multiple
                                                                           required
                                                                           class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs file:mr-2.5 file:rounded-lg file:border-0 file:bg-amber-100 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-amber-900 hover:file:bg-amber-200">
                                                                </div>
                                                                <div class="md:col-span-3">
                                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ghi chú kiểm tra Máy #{{ $unit['unit_index'] }}</label>
                                                                    <textarea name="items[{{ $returnItem->id }}][units][{{ $uIdx }}][inspection_note]"
                                                                              rows="2"
                                                                              minlength="3"
                                                                              maxlength="1000"
                                                                              required
                                                                              placeholder="Mô tả ngoại hình, chức năng, phụ kiện riêng của Máy #{{ $unit['unit_index'] }}..."
                                                                              class="w-full !rounded-xl !p-2.5 !text-xs border-slate-300 bg-white">{{ old("items.{$returnItem->id}.units.{$uIdx}.inspection_note") }}</textarea>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <div class="grid gap-3 md:grid-cols-2">
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Hướng xử lý</label>
                                                        @php
                                                            $selectedDisposition = old("items.{$returnItem->id}.disposition");
                                                        @endphp
                                                        <select name="items[{{ $returnItem->id }}][disposition]" required class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                                                            @if ($returnItem->orderItem->used_device_unit_id)
                                                                <option value="used_device_qc" @selected($selectedDisposition === 'used_device_qc')>Chuyển sang quy trình QC Like New</option>
                                                            @else
                                                                <option value="restock" @selected($selectedDisposition === 'restock')>Đạt kiểm tra, nhập kho chi nhánh nhận</option>
                                                            @endif
                                                            <option value="service" @selected($selectedDisposition === 'service')>Giữ riêng để sửa chữa</option>
                                                            <option value="write_off" @selected($selectedDisposition === 'write_off')>Không đủ điều kiện bán lại</option>
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Ảnh tình trạng sản phẩm (1–5 ảnh, tối đa 5 MB/ảnh)</label>
                                                        <input type="file"
                                                               name="items[{{ $returnItem->id }}][photos][]"
                                                               accept="image/jpeg,image/png,image/webp"
                                                               multiple
                                                               required
                                                               class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-amber-100 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-amber-900 hover:file:bg-amber-200">
                                                    </div>
                                                    <div class="md:col-span-2">
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Ghi chú kiểm tra</label>
                                                        <textarea name="items[{{ $returnItem->id }}][inspection_note]"
                                                                  rows="2"
                                                                  minlength="3"
                                                                  maxlength="1000"
                                                                  required
                                                                  placeholder="Mô tả ngoại hình, chức năng, phụ kiện kèm theo..."
                                                                  class="w-full !rounded-xl !p-3 !text-xs border-slate-300 bg-white">{{ old("items.{$returnItem->id}.inspection_note") }}</textarea>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                    <button type="submit"
                                            class="inline-flex h-[40px] items-center justify-center rounded-xl bg-amber-600 px-5 text-xs font-bold text-white shadow-xs hover:bg-amber-700 transition-colors cursor-pointer">
                                        Lưu kết quả kiểm tra
                                    </button>
                                </form>
                            @else
                                <div class="grid gap-3 md:grid-cols-2">
                                    @foreach ($returnRequest->items as $returnItem)
                                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs space-y-2">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <strong class="text-slate-900">{{ $returnItem->orderItem->product_name }} × {{ $returnItem->quantity }}</strong>
                                                <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $returnItem->statusBadgeClasses($returnRequest->status) }}">
                                                    {{ $returnItem->statusLabel($returnRequest->status) }}
                                                </span>
                                            </div>
                                            @if ($returnItem->hasPerUnitInspections())
                                                <div class="space-y-2">
                                                    @foreach ($returnItem->unit_inspections as $uIdx => $uIns)
                                                        @php
                                                            $uRejected = ($uIns['status'] ?? null) === \App\Models\OrderReturnRequestItem::UNIT_STATUS_REJECTED;
                                                        @endphp
                                                        <div class="rounded-lg border p-2.5 space-y-1.5 {{ $uRejected ? 'border-rose-200 bg-rose-50/60' : 'border-slate-200 bg-white' }}">
                                                            <div class="flex flex-wrap items-center gap-1.5">
                                                                <span class="rounded bg-slate-900 px-1.5 py-0.5 text-[10px] font-bold text-white">Máy #{{ $uIns['unit_index'] ?? ($uIdx + 1) }}</span>
                                                                @if (! empty($uIns['warranty_code']))
                                                                    <span class="rounded bg-blue-50 border border-blue-200 px-1.5 py-0.5 font-mono text-[10px] font-bold text-blue-800">{{ $uIns['warranty_code'] }}</span>
                                                                @endif
                                                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $uRejected ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                                                    {{ $uRejected ? 'Từ chối hoàn' : 'Đạt hoàn tiền' }}
                                                                </span>
                                                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700">
                                                                    {{ \App\Models\OrderReturnRequestItem::dispositionLabelFor($uIns['disposition'] ?? null) }}
                                                                </span>
                                                            </div>
                                                            <p class="text-slate-700">{{ $uIns['inspection_note'] ?? '' }}</p>
                                                            @if (! empty($uIns['photos']))
                                                                <div class="flex flex-wrap gap-1.5">
                                                                    @foreach ($uIns['photos'] as $uPhotoIndex => $uPhotoPath)
                                                                        <a href="{{ route('admin.order-returns.unit-inspection-photo', [$returnRequest->id, $returnItem->id, $uIdx, $uPhotoIndex]) }}"
                                                                           target="_blank"
                                                                           rel="noopener"
                                                                           class="inline-flex items-center rounded border border-blue-200 bg-white px-2 py-0.5 font-semibold text-blue-700 hover:bg-blue-50">
                                                                            Ảnh QC {{ $uPhotoIndex + 1 }}
                                                                        </a>
                                                                    @endforeach
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <p class="text-slate-800">
                                                    <span class="rounded bg-white border border-slate-200 px-1.5 py-0.5 font-semibold text-slate-700">{{ $returnItem->dispositionLabel() }}</span>
                                                    — {{ $returnItem->inspection_note }}
                                                </p>
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($returnItem->inspection_photos ?? [] as $photoIndex => $photoPath)
                                                        <a href="{{ route('admin.order-returns.photos', [$returnRequest->id, $returnItem->id, $photoIndex]) }}"
                                                           target="_blank"
                                                           rel="noopener"
                                                           class="inline-flex items-center rounded-lg border border-blue-200 bg-white px-2.5 py-1 font-semibold text-blue-700 hover:bg-blue-50">
                                                            Xem ảnh {{ $photoIndex + 1 }}
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                @php
                                    $refundSummary = $refundSummaries[$returnRequest->id] ?? null;
                                    $lockedRefundMethod = in_array($returnRequest->preferred_refund_method, ['cash', 'bank_transfer'], true)
                                        ? $returnRequest->preferred_refund_method
                                        : null;
                                    $defaultRefundMethod = $lockedRefundMethod ?? old(
                                        'refund_method',
                                        ($returnRequest->order->payment_method === 'cod' && $returnRequest->preferred_refund_method === 'cash')
                                            ? 'cash'
                                            : 'bank_transfer'
                                    );
                                    $prefilledRefundAmount = \App\Support\MoneyFormat::input(
                                        old('refund_amount', $refundSummary['refund_amount'] ?? '')
                                    );
                                @endphp
                                <form action="{{ route('admin.order-returns.refund', $returnRequest->id) }}"
                                      method="POST"
                                      enctype="multipart/form-data"
                                      x-data="{
                                          refundMethod: @js($defaultRefundMethod),
                                          proofPreviewUrl: null,
                                          updateProofPreview(event) {
                                              if (this.proofPreviewUrl) {
                                                  URL.revokeObjectURL(this.proofPreviewUrl);
                                                  this.proofPreviewUrl = null;
                                              }
                                              const file = event.target.files && event.target.files[0];
                                              if (file) {
                                                  this.proofPreviewUrl = URL.createObjectURL(file);
                                              }
                                          }
                                      }"
                                      class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 space-y-4">
                                    @csrf
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h4 class="text-sm font-bold text-emerald-950">Ghi nhận hoàn tiền</h4>
                                        @if ($refundSummary !== null)
                                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                                <span class="rounded-lg bg-white border border-emerald-200 px-2.5 py-1 text-slate-700">
                                                    Tiền hàng: <strong>{{ number_format($refundSummary['item_refund_cents'] / 100, 0, ',', '.') }} ₫</strong>
                                                </span>
                                                <span class="rounded-lg bg-white border border-emerald-200 px-2.5 py-1 text-slate-700">
                                                    Phí ship: <strong>{{ number_format($refundSummary['shipping_refund_cents'] / 100, 0, ',', '.') }} ₫</strong>
                                                </span>
                                                @if (($refundSummary['rejected_units_count'] ?? 0) > 0)
                                                    <span class="rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-1 text-rose-800 font-semibold">
                                                        Đủ ĐK hoàn: {{ $refundSummary['approved_units_count'] }}/{{ $refundSummary['total_units_count'] }} máy · Từ chối: {{ $refundSummary['rejected_units_count'] }} máy
                                                    </span>
                                                @endif
                                                <span class="rounded-lg bg-emerald-600 px-2.5 py-1 font-bold text-white">
                                                    Tổng hoàn: {{ number_format($refundSummary['refund_amount_cents'] / 100, 0, ',', '.') }} ₫
                                                </span>
                                                @if ($refundSummary['points_to_refund'] > 0)
                                                    <span class="rounded-lg bg-white border border-emerald-200 px-2.5 py-1 text-emerald-700 font-semibold">
                                                        Hoàn +{{ number_format($refundSummary['points_to_refund']) }} điểm
                                                    </span>
                                                @endif
                                                @if ($refundSummary['points_to_clawback'] > 0)
                                                    <span class="rounded-lg bg-white border border-rose-200 px-2.5 py-1 text-rose-700 font-semibold">
                                                        Thu hồi -{{ number_format($refundSummary['points_to_clawback']) }} điểm
                                                    </span>
                                                @endif
                                                @if (($refundSummary['clawback_deduction_cents'] ?? 0) > 0)
                                                    <span class="rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-1 text-rose-800 font-semibold">
                                                        Khấu trừ {{ number_format($refundSummary['clawback_shortfall_points']) }} điểm đã tiêu (-{{ number_format($refundSummary['clawback_deduction_cents'] / 100, 0, ',', '.') }} ₫)
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <div class="grid gap-3 md:grid-cols-2">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Số tiền hoàn thực trả (₫)</label>
                                            <div class="relative">
                                                <input type="text"
                                                       inputmode="numeric"
                                                       data-vnd-input
                                                       name="refund_amount"
                                                       value="{{ $prefilledRefundAmount }}"
                                                       required
                                                       placeholder="VD: 1.500.000"
                                                       class="w-full !min-h-[40px] !h-[40px] !py-1.5 !pl-3 !pr-8 !rounded-xl !text-xs border-slate-300 bg-white font-mono font-bold text-slate-900">
                                                <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">₫</span>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                                Cách hoàn tiền
                                                @if ($lockedRefundMethod !== null)
                                                    <span class="ml-1 rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold text-blue-800">Khóa theo lựa chọn của khách</span>
                                                @endif
                                            </label>
                                            @if ($lockedRefundMethod !== null)
                                                <input type="hidden" name="refund_method" value="{{ $lockedRefundMethod }}">
                                                <div class="flex h-[40px] w-full items-center justify-between rounded-xl border border-slate-300 bg-slate-100 px-3 text-xs font-bold text-slate-800">
                                                    <span>
                                                        {{ $lockedRefundMethod === 'cash' ? 'Tiền mặt tại chi nhánh (đơn COD)' : 'Chuyển khoản ngân hàng' }}
                                                    </span>
                                                    <i class="fa-solid fa-lock text-[11px] text-slate-500"></i>
                                                </div>
                                            @else
                                                <select name="refund_method"
                                                        x-model="refundMethod"
                                                        required
                                                        class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                                                    <option value="bank_transfer" @selected($defaultRefundMethod === 'bank_transfer')>Chuyển khoản (phương thức gốc hoặc hoàn thủ công)</option>
                                                    @if ($returnRequest->order->payment_method === 'cod')
                                                        <option value="cash" @selected($defaultRefundMethod === 'cash')>Tiền mặt (đơn COD)</option>
                                                    @endif
                                                </select>
                                            @endif
                                        </div>
                                        <div x-show="refundMethod === 'bank_transfer'" x-cloak>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Mã giao dịch chuyển khoản <span class="text-rose-500">*</span></label>
                                            <input name="refund_reference"
                                                   value="{{ old('refund_reference') }}"
                                                   maxlength="100"
                                                   @if ($defaultRefundMethod === 'bank_transfer') required @endif
                                                   :required="refundMethod === 'bank_transfer'"
                                                   :disabled="refundMethod !== 'bank_transfer'"
                                                   placeholder="VD: VCB-REF-20261217"
                                                   class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white font-mono">
                                        </div>
                                        <div :class="refundMethod === 'cash' ? 'md:col-span-2' : ''">
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Ghi chú đối soát</label>
                                            <input name="admin_note"
                                                   value="{{ old('admin_note') }}"
                                                   maxlength="1000"
                                                   placeholder="Ghi chú thêm (nếu có)..."
                                                   class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                                        </div>
                                        <div x-show="refundMethod === 'bank_transfer'" x-cloak class="md:col-span-2">
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Thêm ảnh xác nhận đơn thanh toán (JPG, PNG, WEBP · tối đa 5 MB)</label>
                                            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-dashed border-emerald-300 bg-white p-3">
                                                <input type="file"
                                                       name="refund_proof_photo"
                                                       accept="image/jpeg,image/png,image/webp"
                                                       :disabled="refundMethod !== 'bank_transfer'"
                                                       @change="updateProofPreview($event)"
                                                       class="flex-1 min-w-[200px] !min-h-0 !border-0 !bg-transparent !p-0 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-900 hover:file:bg-emerald-200 file:cursor-pointer">
                                                <template x-if="proofPreviewUrl">
                                                    <a :href="proofPreviewUrl" target="_blank" rel="noopener" class="shrink-0">
                                                        <img :src="proofPreviewUrl" alt="Xem trước ảnh xác nhận thanh toán" class="h-14 w-14 rounded-lg border border-emerald-200 object-cover">
                                                    </a>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    <div x-show="refundMethod === 'cash'" x-cloak class="rounded-xl border border-emerald-200 bg-white px-3.5 py-2.5 text-xs text-emerald-800">
                                        Hoàn tiền mặt trực tiếp cho khách tại chi nhánh (đơn COD) — không cần nhập mã giao dịch chuyển khoản.
                                    </div>

                                    @if ($returnRequest->hasRefundBankDetails())
                                        @php
                                            $qrAmount = $refundSummary !== null ? (int) round($refundSummary['refund_amount_cents'] / 100) : null;
                                            $vietQrUrl = $returnRequest->vietQrUrl($qrAmount);
                                        @endphp
                                        <div x-show="refundMethod === 'bank_transfer'" x-cloak class="flex flex-wrap items-center gap-4 rounded-xl border border-emerald-200 bg-white p-3.5 text-xs">
                                            @if ($vietQrUrl !== null)
                                                <img src="{{ $vietQrUrl }}" alt="VietQR hoàn tiền #{{ $returnRequest->id }}" class="h-28 w-28 rounded-lg border border-slate-200 object-contain bg-white" loading="lazy">
                                            @endif
                                            <div class="space-y-1">
                                                <p class="font-bold text-slate-900">Thông tin chuyển khoản hoàn tiền cho khách:</p>
                                                <p>Ngân hàng: <strong>{{ $returnRequest->refund_bank_name }}</strong></p>
                                                <p>Số tài khoản: <strong class="font-mono">{{ $returnRequest->refund_bank_account_number }}</strong></p>
                                                <p>Chủ tài khoản: <strong>{{ $returnRequest->refund_bank_account_name }}</strong></p>
                                                @if ($qrAmount)
                                                    <p class="text-emerald-700 font-semibold">Nội dung CK gợi ý: HOAN DON {{ $returnRequest->order->order_code }} YC{{ $returnRequest->id }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    <button type="submit"
                                            class="inline-flex h-[40px] items-center justify-center rounded-xl bg-emerald-600 px-5 text-xs font-bold text-white shadow-xs hover:bg-emerald-700 transition-colors cursor-pointer">
                                        Xác nhận đã hoàn tiền
                                    </button>
                                </form>
                            @endif
                        </div>
                    @elseif ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_REFUNDED)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
                            <span>
                                Đã ghi nhận hoàn {{ number_format($returnRequest->refund_amount, 0, ',', '.') }} ₫
                                qua {{ $returnRequest->refund_method === 'bank_transfer' ? 'chuyển khoản' : 'tiền mặt' }}
                                @if ((int) $returnRequest->loyalty_points_refunded > 0)
                                    · Hoàn +{{ number_format($returnRequest->loyalty_points_refunded) }} điểm
                                @endif
                                @if ((int) $returnRequest->loyalty_points_clawed_back > 0)
                                    · Thu hồi -{{ number_format($returnRequest->loyalty_points_clawed_back) }} điểm
                                @endif
                                @if ($returnRequest->refund_reference)
                                    · Mã giao dịch {{ $returnRequest->refund_reference }}
                                @endif
                            </span>
                            @if ($returnRequest->refund_proof_photo)
                                <a href="{{ route('admin.order-returns.refund-proof', $returnRequest->id) }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-white px-2.5 py-1 text-xs font-bold text-emerald-800 hover:bg-emerald-100 transition">
                                    <i class="fa-regular fa-image"></i>
                                    <span>Xem ảnh xác nhận thanh toán</span>
                                </a>
                            @endif
                        </div>
                    @endif
            </section>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500 shadow-xs">
                Chưa có yêu cầu trả hàng nào phù hợp với bộ lọc.
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $returnRequests->links() }}</div>
@endsection
