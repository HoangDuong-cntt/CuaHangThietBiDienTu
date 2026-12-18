@extends('layouts.admin')

@section('title', 'Yêu cầu trả hàng')
@section('page-heading', 'Yêu cầu trả hàng / hoàn tiền')

@section('admin-navigation')
    <a href="{{ route('admin.orders.index') }}">Đơn hàng</a>
    <a href="{{ route('admin.order-returns.index') }}">Trả hàng / hoàn tiền</a>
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

    <div class="space-y-4">
        @forelse ($returnRequests as $returnRequest)
            <section class="card space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs text-slate-500">Yêu cầu #{{ $returnRequest->id }}</p>
                        <h2 class="text-lg font-bold">
                            <a class="text-blue-700 hover:underline" href="{{ route('admin.orders.show', $returnRequest->order->order_code) }}">
                                Đơn {{ $returnRequest->order->order_code }}
                            </a>
                        </h2>
                        <p class="text-sm text-slate-600">{{ $returnRequest->order->user->name }} · {{ $returnRequest->created_at?->format('d/m/Y H:i') }}</p>
                        <p class="text-sm"><strong>Loại yêu cầu:</strong> {{ $returnRequest->requestTypeLabel() }}</p>
                    </div>
                    <span class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-bold">{{ $returnRequest->statusLabel() }}</span>
                </div>

                <div>
                    <h3 class="text-sm font-bold">Sản phẩm khách yêu cầu trả</h3>
                    <ul class="mt-2 space-y-1 text-sm text-slate-700">
                        @foreach ($returnRequest->items as $returnItem)
                            <li>{{ $returnItem->orderItem->product_name }} × {{ $returnItem->quantity }}</li>
                        @endforeach
                    </ul>
                </div>

                <p class="text-sm"><strong>Lý do:</strong> {{ $returnRequest->reason }}</p>

                @if ($returnRequest->admin_note)
                    <p class="rounded-lg bg-slate-50 p-3 text-sm"><strong>Ghi chú xử lý:</strong> {{ $returnRequest->admin_note }}</p>
                @endif

                @if ($returnRequest->histories->isNotEmpty())
                    <details class="text-sm">
                        <summary class="cursor-pointer font-semibold">Lịch sử thao tác</summary>
                        <ol class="mt-2 space-y-2 border-l border-slate-200 pl-4">
                            @foreach ($returnRequest->histories as $history)
                                <li>
                                    <p class="font-semibold">{{ $history->eventLabel() }} · {{ $history->actor?->name ?? 'Tài khoản đã xóa' }}</p>
                                    <p class="text-xs text-slate-500">{{ $history->created_at?->format('d/m/Y H:i') }}</p>
                                    @if ($history->note)
                                        <p class="text-xs text-slate-600">{{ $history->note }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </details>
                @endif

                @if ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_REQUESTED)
                    <div class="flex flex-wrap gap-3">
                        <form action="{{ route('admin.order-returns.status', $returnRequest->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="approved">
                            <button class="button button-primary" type="submit">Duyệt yêu cầu</button>
                        </form>
                        <form action="{{ route('admin.order-returns.status', $returnRequest->id) }}" method="POST" class="flex flex-wrap items-end gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="rejected">
                            <input class="min-w-56" name="admin_note" placeholder="Lý do từ chối" required>
                            <button class="button button-secondary" type="submit">Từ chối</button>
                        </form>
                    </div>
                @elseif ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_APPROVED)
                    <div class="flex flex-wrap items-end gap-3">
                        <form action="{{ route('admin.order-returns.status', $returnRequest->id) }}" method="POST" class="flex flex-wrap items-end gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="received">
                            @foreach ($returnRequest->items as $returnItem)
                                @php
                                    $activeDevices = $returnItem->orderItem->devices
                                        ->where('status', 'active')
                                        ->whereNull('replaces_device_id');
                                @endphp
                                @if ($activeDevices->isNotEmpty())
                                    <fieldset class="w-full rounded-lg border border-slate-200 p-3">
                                        <legend class="px-1 text-sm font-semibold">Chọn IMEI trả: {{ $returnItem->orderItem->product_name }} ({{ $returnItem->quantity }} máy)</legend>
                                        <div class="space-y-2">
                                            @foreach ($activeDevices as $device)
                                                <label class="flex items-center gap-2 text-sm">
                                                    <input type="checkbox" name="items[{{ $returnItem->id }}][device_ids][]" value="{{ $device->id }}">
                                                    <span>IMEI {{ $device->imei ?: $device->serial_number ?: $device->warranty_code }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endif
                            @endforeach
                            <label class="text-sm">
                                Chi nhánh nhận hàng trả
                                <select class="mt-1 min-w-64" name="received_branch_id" required>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="text-sm">
                                Ghi chú tiếp nhận
                                <input class="mt-1 min-w-64" name="admin_note" required minlength="3" maxlength="1000">
                            </label>
                            <button class="button button-primary" type="submit">Xác nhận đã nhận hàng</button>
                        </form>
                        <form action="{{ route('admin.order-returns.status', $returnRequest->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="rejected">
                            <input type="hidden" name="admin_note" value="Không thể tiếp nhận hàng trả">
                            <button class="button button-secondary" type="submit">Từ chối trước khi nhận</button>
                        </form>
                    </div>
                @elseif ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_RECEIVED)
                    <p class="text-sm text-slate-600">Chi nhánh nhận: {{ $returnRequest->receivedBranch?->name ?? 'Không xác định' }}</p>
                    @if ($returnRequest->items->contains(fn ($returnItem) => $returnItem->inspected_at === null))
                        <form action="{{ route('admin.order-returns.inspect', $returnRequest->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
                            @csrf
                            <h3 class="font-bold">Kiểm tra tình trạng từng sản phẩm</h3>
                            @foreach ($returnRequest->items as $returnItem)
                                <div class="space-y-2 rounded-lg border border-amber-100 bg-white p-3">
                                    <p class="text-sm font-semibold">{{ $returnItem->orderItem->product_name }} × {{ $returnItem->quantity }}</p>
                                    <label class="block text-sm">
                                        Hướng xử lý
                                        <select class="mt-1 w-full" name="items[{{ $returnItem->id }}][disposition]" required>
                                            @if ($returnItem->orderItem->used_device_unit_id)
                                                <option value="used_device_qc">Chuyển sang quy trình QC Like New</option>
                                            @else
                                                <option value="restock">Đạt kiểm tra, nhập kho chi nhánh nhận</option>
                                            @endif
                                            <option value="service">Giữ riêng để sửa chữa</option>
                                            <option value="write_off">Không đủ điều kiện bán lại</option>
                                        </select>
                                    </label>
                                    <label class="block text-sm">
                                        Ghi chú kiểm tra
                                        <textarea class="mt-1 w-full" name="items[{{ $returnItem->id }}][inspection_note]" minlength="3" maxlength="1000" required></textarea>
                                    </label>
                                    <label class="block text-sm">
                                        Ảnh tình trạng sản phẩm (1–5 ảnh, tối đa 5 MB/ảnh)
                                        <input class="mt-1 w-full" type="file" name="items[{{ $returnItem->id }}][photos][]" accept="image/jpeg,image/png,image/webp" multiple required>
                                    </label>
                                </div>
                            @endforeach
                            <button class="button button-primary" type="submit">Lưu kết quả kiểm tra</button>
                        </form>
                    @else
                        @foreach ($returnRequest->items as $returnItem)
                            <div class="rounded-lg bg-slate-50 p-3 text-sm">
                                <p><strong>{{ $returnItem->orderItem->product_name }}:</strong> {{ $returnItem->inspection_disposition }} — {{ $returnItem->inspection_note }}</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($returnItem->inspection_photos ?? [] as $photoIndex => $photoPath)
                                        <a href="{{ route('admin.order-returns.photos', [$returnRequest->id, $returnItem->id, $photoIndex]) }}" target="_blank" rel="noopener">Xem ảnh {{ $photoIndex + 1 }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                        <form action="{{ route('admin.order-returns.refund', $returnRequest->id) }}" method="POST" class="grid gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 md:grid-cols-2">
                            @csrf
                            <label class="text-sm font-semibold">
                                Số tiền hoàn theo số tiền thực trả (kèm phí giao hàng nếu đủ điều kiện)
                                <input class="mt-1 w-full" type="number" name="refund_amount" min="1" max="{{ $returnRequest->order->total_amount }}" step="0.01" required>
                            </label>
                            <label class="text-sm font-semibold">
                                Cách hoàn
                                <select class="mt-1 w-full" name="refund_method" required>
                                    <option value="bank_transfer">Chuyển khoản (phương thức gốc hoặc hoàn thủ công)</option>
                                    @if ($returnRequest->order->payment_method === 'cod')
                                        <option value="cash">Tiền mặt (đơn COD)</option>
                                    @endif
                                </select>
                            </label>
                            <label class="text-sm font-semibold md:col-span-2">
                                Mã giao dịch chuyển khoản (bắt buộc nếu chuyển khoản)
                                <input class="mt-1 w-full" name="refund_reference" maxlength="100">
                            </label>
                            <label class="text-sm md:col-span-2">
                                Ghi chú
                                <input class="mt-1 w-full" name="admin_note" maxlength="1000">
                            </label>
                            <button class="button button-primary md:col-span-2" type="submit" onclick="return confirm('Xác nhận đã thực hiện hoàn tiền thực tế?')">
                                Xác nhận đã hoàn tiền
                            </button>
                        </form>
                    @endif
                @elseif ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_REFUNDED)
                    <p class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">
                        Đã ghi nhận hoàn {{ number_format($returnRequest->refund_amount, 0, ',', '.') }} ₫
                        qua {{ $returnRequest->refund_method === 'bank_transfer' ? 'chuyển khoản' : 'tiền mặt' }}
                        @if ($returnRequest->refund_reference)
                            · Mã giao dịch {{ $returnRequest->refund_reference }}
                        @endif
                        @if ((int) $returnRequest->loyalty_points_refunded > 0)
                            · Đã tự động hoàn {{ number_format($returnRequest->loyalty_points_refunded, 0, ',', '.') }} điểm hội viên
                        @endif
                    </p>
                @endif
            </section>
        @empty
            <div class="card text-sm text-slate-500">Chưa có yêu cầu trả hàng nào.</div>
        @endforelse
    </div>

    <div class="mt-5">{{ $returnRequests->links() }}</div>
@endsection
