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
            <p class="eyebrow flex flex-wrap items-center gap-2">
                <span>ĐƠN {{ $order->order_code }}</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $order->isStorePickup() ? 'bg-cyan-50 text-cyan-800 border-cyan-200' : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                    {{ $order->fulfillmentLabel() }}
                </span>
            </p>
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
                        @if ($item->imei_snapshot)
                            <p class="text-xs font-mono text-slate-600 mt-0.5">
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 font-bold text-slate-800">Like New</span>
                                IMEI: <strong>{{ $item->imei_snapshot }}</strong>
                            </p>
                        @endif
                        @if ($item->warranty_package_name)
                            <p class="text-xs text-blue-700 font-medium mt-0.5">
                                Gói bảo hành: {{ $item->warranty_package_name }}
                            </p>
                        @endif
                        @foreach ($item->devices as $device)
                            <p class="text-xs text-slate-600">
                                Mã bảo hành: {{ $device->warranty_code ?: 'Chưa cấp' }}
                                @if ($device->imei)
                                    · IMEI: <span class="font-mono">{{ $device->imei }}</span>
                                @endif
                            </p>
                        @endforeach
                    </div>
                    <strong>{{ number_format($item->total_price, 0, ',', '.') }} ₫</strong>
                </div>
            @endforeach
            <div class="summary-line"><span>Tạm tính</span><strong>{{ number_format($order->subtotal, 0, ',', '.') }} ₫</strong></div>
            @if ((float) $order->discount_amount > 0)
                <div class="summary-line text-blue-700"><span>Giảm giá / Combo &amp; ưu đãi</span><strong>-{{ number_format($order->discount_amount, 0, ',', '.') }} ₫</strong></div>
            @endif
            @if ((float) $order->loyalty_discount_amount > 0)
                <div class="summary-line text-emerald-700"><span>Đổi điểm hội viên</span><strong>-{{ number_format($order->loyalty_discount_amount, 0, ',', '.') }} ₫</strong></div>
            @endif
            <div class="summary-line"><span>Vận chuyển</span><strong>{{ number_format($order->shipping_fee, 0, ',', '.') }} ₫</strong></div>
            <div class="summary-total"><span>Tổng cộng</span><strong>{{ number_format($order->total_amount, 0, ',', '.') }} ₫</strong></div>
            @if ($order->gifts && $order->gifts->isNotEmpty())
                <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50/60 p-3 space-y-1">
                    <p class="text-xs font-bold uppercase text-rose-700">Quà tặng kèm đơn</p>
                    @foreach ($order->gifts as $gift)
                        <div class="flex items-center justify-between text-xs text-slate-800">
                            <span>• {{ $gift->title }}@if($gift->quantity > 1) ×{{ $gift->quantity }}@endif</span>
                            @if ((float) $gift->discount_amount > 0)
                                <strong class="text-rose-700">-{{ number_format($gift->discount_amount, 0, ',', '.') }} ₫</strong>
                            @else
                                <span class="text-rose-600 font-semibold">Miễn phí</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card admin-panel space-y-1.5">
            <h2>Nhận hàng &amp; thanh toán</h2>
            <p>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $order->isStorePickup() ? 'bg-cyan-50 text-cyan-800 border-cyan-200' : 'bg-blue-50 text-blue-700 border-blue-200' }}">
                    {{ $order->fulfillmentLabel() }}
                </span>
            </p>
            <p><strong>{{ $order->receiver_name }}</strong> · {{ $order->receiver_phone }}</p>
            <p>{{ $order->shipping_address }}</p>
            @if ($order->isStorePickup() && $order->pickupBranch)
                <p>Chi nhánh nhận máy: <strong>{{ $order->pickupBranch->name }}</strong> ({{ $order->pickupBranch->full_address }})</p>
            @elseif ($order->branch)
                <p>Chi nhánh xuất hàng: <strong>{{ $order->branch->name }}</strong> ({{ $order->branch->province }})</p>
            @endif
            <p>{{ $order->shipping_method }} · {{ number_format($order->shipping_fee, 0, ',', '.') }} ₫</p>
            @if ($order->invoice_requested)
                <div class="mt-3 rounded-xl border border-indigo-200 bg-indigo-50/70 p-3 text-xs text-slate-800 space-y-1">
                    <p class="inline-flex items-center rounded-full bg-indigo-600 px-2 py-0.5 text-[10px] font-bold uppercase text-white">Yêu cầu xuất VAT</p>
                    <p><strong>Công ty:</strong> {{ $order->invoice_company_name }}</p>
                    <p><strong>Mã số thuế:</strong> {{ $order->invoice_tax_code }}</p>
                    <p><strong>Địa chỉ:</strong> {{ $order->invoice_address }}</p>
                    <p><strong>Email nhận e-invoice:</strong> {{ $order->invoice_email }}</p>
                </div>
            @endif
            <p>{{ $order->paymentMethodLabel() }} · {{ $order->paymentStatusLabel() }}</p>
            @if ($order->note)
                <p>Ghi chú: {{ $order->note }}</p>
            @endif
        </section>
    </div>

    @php
        $steps = $progressSteps ?? \App\Support\OrderStatusFlow::progressSteps($order);
        $stepColsClass = count($steps) >= 5 ? 'lg:grid-cols-5' : 'lg:grid-cols-4';
        $canRecordRefund = in_array($order->payment_method, ['vnpay', 'paypal', 'momo', 'zalopay', 'bank_transfer'], true)
            && $order->status === 'cancelled'
            && in_array($order->payment_status, ['paid', 'refund_pending'], true);
        $hasActionForms = $nextStatuses !== [] || $canRecordRefund || $order->payment_status === 'refunded';
    @endphp

    <section class="card admin-panel status-management">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div>
                <h2 class="!mb-1">Trạng thái đơn hàng</h2>
                <p class="text-xs text-slate-500">Luồng xử lý: <strong>{{ $order->fulfillmentLabel() }}</strong></p>
            </div>
            <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold border {{ $order->statusBadgeClasses() }}">
                {{ $order->statusLabel() }}
            </span>
        </div>

        <!-- Visual Progress Stepper theo đúng hình thức nhận hàng (full width) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 {{ $stepColsClass }} gap-3">
            @foreach ($steps as $idx => $step)
                <div class="rounded-xl border px-3.5 py-3 text-xs flex items-center gap-3 min-w-0 {{ $step['state'] === 'done' ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : ($step['state'] === 'current' ? 'bg-blue-50/80 border-blue-300 text-blue-900 shadow-2xs' : 'bg-slate-50/80 border-slate-200/80 text-slate-500') }}">
                    <span class="w-7 h-7 rounded-full text-xs font-extrabold flex items-center justify-center shrink-0 {{ $step['state'] === 'done' ? 'bg-emerald-600 text-white' : ($step['state'] === 'current' ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-500') }}">
                        @if ($step['state'] === 'done')
                            <i class="fa-solid fa-check text-[11px]"></i>
                        @else
                            {{ $idx + 1 }}
                        @endif
                    </span>
                    <span class="font-bold leading-snug break-words">{{ $step['label'] }}</span>
                </div>
            @endforeach
        </div>

        <div class="{{ $hasActionForms ? 'grid grid-cols-1 lg:grid-cols-12 gap-6 items-start pt-1' : 'pt-1' }}">
            @if ($hasActionForms)
                <div class="lg:col-span-5 space-y-4">
                    @if ($nextStatuses !== [])
                        <form action="{{ route('admin.orders.status.update', $order->order_code) }}" method="POST"
                              x-data="{ selectedStatus: '{{ old('status', $nextStatuses[0]) }}' }"
                              class="status-form rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3.5">
                            @csrf
                            @method('PATCH')

                            @if (in_array($order->status, ['shipping', 'delivered', 'ready_for_pickup', 'completed'], true))
                                <p class="text-xs text-slate-600 bg-white border border-slate-200 rounded-xl p-3">
                                    <i class="fa-solid fa-shield-halved text-blue-600 mr-1"></i>
                                    Mã bảo hành điện tử riêng cho từng sản phẩm (gắn sẵn IMEI với máy Like New) sẽ được kích hoạt tự động khi hoàn tất bàn giao máy.
                                </p>
                            @endif

                            <div class="space-y-3">
                                <div>
                                    <label class="field-label" for="next-status">Chuyển sang trạng thái tiếp theo</label>
                                    <select id="next-status" name="status" x-model="selectedStatus" class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs bg-white w-full">
                                        @foreach ($nextStatuses as $status)
                                            <option value="{{ $status }}">
                                                {{ \App\Support\OrderStatusFlow::label($status, $order) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div x-show="selectedStatus === 'shipping'" x-cloak>
                                    <label class="field-label" for="tracking_code">Mã vận đơn (nếu có)</label>
                                    <input id="tracking_code" name="tracking_code" value="{{ old('tracking_code') }}" maxlength="100"
                                           placeholder="VD: GHN-88291042"
                                           class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs bg-white w-full">
                                </div>

                                <div x-show="selectedStatus === 'cancelled'" x-cloak>
                                    <label class="field-label" for="cancel_reason">Lý do hủy <span class="text-rose-500">*</span></label>
                                    <input id="cancel_reason" name="cancel_reason" value="{{ old('cancel_reason') }}" maxlength="255"
                                           :required="selectedStatus === 'cancelled'"
                                           placeholder="{{ $order->isStorePickup() ? 'VD: Khách đổi ý / xem máy tại quầy không ưng' : 'VD: Khách yêu cầu hủy đơn' }}"
                                           class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs bg-white w-full">
                                </div>

                                <div x-show="selectedStatus !== 'cancelled'">
                                    <label class="field-label" for="status_note">Ghi chú bổ sung (để trống = hệ thống tự tạo log chi tiết)</label>
                                    <input id="status_note" name="status_note" value="{{ old('status_note') }}" maxlength="500"
                                           placeholder="VD: Đã kiểm tra ngoại hình & dán tem niêm phong..."
                                           class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs bg-white w-full">
                                </div>
                            </div>

                            <div class="pt-1">
                                <button class="button button-primary w-full justify-center" type="submit">Cập nhật trạng thái</button>
                            </div>
                        </form>
                    @endif

                    @if ($canRecordRefund)
                        <form action="{{ route('admin.orders.refund', $order->order_code) }}" method="POST" class="status-form rounded-2xl border border-amber-200 bg-amber-50/60 p-4 space-y-3">
                            @csrf
                            <h3 class="text-sm font-bold text-slate-900">Ghi nhận hoàn tiền</h3>
                            @if ($order->payment_method === 'bank_transfer')
                                <p class="text-xs text-amber-800">SePay không tự hoàn tiền. Hãy thực hiện hoàn tiền qua ngân hàng trước khi ghi nhận tại đây.</p>
                            @endif
                            <div>
                                <label class="field-label" for="refund_reason">Lý do hoàn tiền</label>
                                <input id="refund_reason" name="refund_reason" maxlength="255" required class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs bg-white w-full">
                            </div>
                            <button class="button button-primary w-full justify-center" type="submit"
                                    data-confirm="Đánh dấu đã hoàn tiền cho đơn hàng này."
                                    data-confirm-title="Xác nhận đã hoàn tiền?"
                                    data-confirm-button="Xác nhận"
                                    data-confirm-variant="warning">
                                Xác nhận hoàn tiền
                            </button>
                        </form>
                    @elseif ($order->payment_status === 'refunded')
                        <p class="text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl px-3.5 py-2.5">
                            <i class="fa-solid fa-circle-check mr-1"></i>Đã ghi nhận hoàn tiền.
                        </p>
                    @endif
                </div>
            @endif

            <!-- Lịch sử trạng thái (Admin Audit: hiển thị rõ người thao tác & vai trò) -->
            <div class="{{ $hasActionForms ? 'lg:col-span-7' : 'w-full' }} rounded-2xl border border-slate-200/80 bg-slate-50/40 p-4 sm:p-5">
                <h3 class="text-sm font-extrabold text-slate-900 mb-3">Lịch sử cập nhật đơn hàng (Nhật ký nội bộ)</h3>
                <ol class="timeline">
                    @foreach ($order->statusHistories as $history)
                        <li class="timeline-item">
                            <span class="timeline-dot"></span>
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <strong class="text-slate-900">{{ \App\Support\OrderStatusFlow::label($history->status, $order) }}</strong>
                                    <span class="px-2 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600 text-[11px] font-semibold">
                                        {{ \App\Support\OrderStatusFlow::formatActorForAdmin($history) }}
                                    </span>
                                </div>
                                <p class="text-sm text-slate-700">{{ \App\Support\OrderStatusFlow::displayDescription($order, $history) }}</p>
                                <time class="text-xs text-slate-400 block">{{ $history->created_at->format('d/m/Y H:i') }}</time>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>
@endsection
