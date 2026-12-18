@extends('layouts.client')

@section('title', 'Trả hàng & Hoàn tiền của tôi - D&D.')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="page-heading">
        <div>
            <p class="eyebrow">HẬU MÃI &amp; ĐỔI TRẢ</p>
            <h1>Trả hàng / Hoàn tiền của tôi</h1>
        </div>
        <div class="flex flex-wrap gap-4">
            <a class="text-link" href="{{ route('orders.index') }}">Đơn hàng của tôi</a>
            <a class="text-link" href="{{ route('shop.index') }}">Tiếp tục mua sắm</a>
        </div>
    </div>

    @if (session('status'))
        <p class="flash-message" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 space-y-1" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if (!empty($eligibleOrders))
        <section
            x-data="{
                orders: @js($eligibleOrders),
                selectedCode: @js($eligibleOrders[0]['order_code'] ?? ''),
                requestType: 'defective',
                preferredRefundMethod: 'bank_transfer',
                get currentOrder() {
                    return this.orders.find(o => o.order_code === this.selectedCode) || this.orders[0];
                },
                init() {
                    this.$watch('selectedCode', () => {
                        if (this.currentOrder && !this.currentOrder.change_of_mind_allowed && this.requestType === 'change_of_mind') {
                            this.requestType = 'defective';
                        }
                        if (this.currentOrder && this.currentOrder.payment_method !== 'cod' && this.preferredRefundMethod === 'cash') {
                            this.preferredRefundMethod = 'bank_transfer';
                        }
                    });
                }
            }"
            class="rounded-2xl border border-amber-200 bg-amber-50/70 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Tạo yêu cầu hoàn hàng / hoàn tiền mới</h2>
                    <p class="text-xs text-slate-600">Chọn đơn hàng đã nhận, sản phẩm cần trả và đính kèm ảnh/video minh chứng để CSKH xử lý nhanh.</p>
                </div>
                <a x-show="currentOrder" :href="currentOrder ? currentOrder.show_url : '#'" class="text-xs font-semibold text-blue-700 hover:underline">
                    Mở chi tiết đơn đang chọn
                </a>
            </div>

            <form :action="currentOrder ? currentOrder.store_url : '#'" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="condition_check_required" value="1">

                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1" for="my-return-order-select">Chọn đơn hàng đã nhận</label>
                        <select id="my-return-order-select"
                                x-model="selectedCode"
                                class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                            <template x-for="ord in orders" :key="ord.order_code">
                                <option :value="ord.order_code" x-text="`${ord.order_code} · ${ord.created_at_label} · ${ord.total_label}`"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1" for="my-return-type-select">Nhóm lý do hoàn hàng</label>
                        <select id="my-return-type-select"
                                name="request_type"
                                x-model="requestType"
                                required
                                class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                            <option value="defective">Lỗi phần cứng / DOA (lỗi NSX — ưu tiên, miễn phí thu hồi)</option>
                            <option value="wrong_item">Giao sai mẫu / sai cấu hình (ưu tiên, miễn phí thu hồi)</option>
                            <option value="change_of_mind" :disabled="currentOrder && !currentOrder.change_of_mind_allowed"
                                    x-text="currentOrder && currentOrder.change_of_mind_allowed ? `Đổi ý / Nhu cầu cá nhân (đến ${currentOrder.deadline_label})` : 'Đổi ý / Nhu cầu cá nhân (đã quá 7 ngày)'"></option>
                        </select>
                    </div>
                </div>

                <div x-show="requestType === 'defective' || requestType === 'wrong_item'"
                     class="rounded-xl border border-blue-200 bg-blue-50 px-3.5 py-2.5 text-xs text-blue-900">
                    <strong>Chính sách ưu tiên:</strong> Hỗ trợ kiểm tra ưu tiên và <strong>miễn phí vận chuyển / thu hồi</strong> khi xác nhận lỗi NSX hoặc giao sai sản phẩm.
                </div>

                <div x-show="requestType === 'change_of_mind'" x-cloak
                     class="rounded-xl border border-amber-300 bg-white p-3.5 text-xs text-slate-700 space-y-2">
                    <p class="font-bold text-amber-900">Điều kiện đổi ý trong 7 ngày:</p>
                    <label class="flex items-start gap-2 cursor-pointer">
                        <input type="checkbox"
                               name="condition_confirmed"
                               value="1"
                               :required="requestType === 'change_of_mind'"
                               class="mt-0.5 rounded border-slate-300">
                        <span>Tôi xác nhận sản phẩm <strong>còn nguyên hộp, đủ phụ kiện, không trầy xước/cấn móp</strong> và đã <strong>đăng xuất toàn bộ tài khoản cá nhân (iCloud / Google / Samsung)</strong>.</span>
                    </label>
                </div>

                <div class="space-y-2" x-if="currentOrder">
                    <p class="text-xs font-bold text-slate-700">Chọn sản phẩm &amp; số lượng cần trả</p>
                    <template x-for="(item, idx) in currentOrder.items" :key="item.order_item_id">
                        <div class="flex flex-wrap items-center gap-3 rounded-xl border border-amber-200/80 bg-white p-3 text-sm">
                            <label class="flex min-w-0 flex-1 items-center gap-3 cursor-pointer">
                                <input type="checkbox" class="rounded border-slate-300" :name="`items[${idx}][selected]`" value="1">
                                <input type="hidden" :name="`items[${idx}][order_item_id]`" :value="item.order_item_id">
                                <span class="min-w-0 flex-1 font-medium text-slate-800" x-text="`${item.product_name} · Còn có thể trả ${item.remaining_quantity} / Đã mua ${item.bought_quantity}`"></span>
                            </label>
                            <div class="inline-flex items-center gap-2 shrink-0">
                                <span class="text-xs text-slate-500">SL trả</span>
                                <input class="w-20 !min-h-[36px] !h-[36px] !py-1 !px-2.5 !rounded-lg !text-xs border-slate-300 bg-white"
                                       type="number"
                                       :name="`items[${idx}][quantity]`"
                                       min="1"
                                       :max="item.remaining_quantity"
                                       value="1">
                            </div>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Mô tả chi tiết tình trạng / lý do</label>
                    <textarea class="w-full !rounded-xl !p-3 !text-xs border-slate-300 bg-white" name="reason" rows="2" minlength="5" maxlength="1000" placeholder="Mô tả tình trạng máy, lỗi gặp phải hoặc phụ kiện kèm theo..." required></textarea>
                </div>

                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Ảnh / Video minh chứng (tối đa 5 tệp: JPG, PNG, WEBP, MP4, MOV, WEBM · tối đa 20 MB/tệp)</label>
                        <input class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs" type="file" name="evidence_photos[]" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm" multiple>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Hình thức nhận tiền hoàn mong muốn</label>
                        <select name="preferred_refund_method"
                                x-model="preferredRefundMethod"
                                class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white">
                            <option value="bank_transfer">Chuyển khoản ngân hàng</option>
                            <option value="cash" x-show="currentOrder && currentOrder.payment_method === 'cod'">Nhận tiền mặt tại quầy (đơn COD)</option>
                        </select>
                    </div>
                </div>

                <div x-show="preferredRefundMethod === 'bank_transfer'" class="rounded-xl border border-amber-200/80 bg-white p-3.5 space-y-2.5">
                    <p class="text-xs font-bold text-slate-800">Tài khoản ngân hàng nhận tiền hoàn</p>
                    <div class="grid gap-2.5 sm:grid-cols-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ngân hàng</label>
                            <input class="w-full !min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white" name="refund_bank_name" list="my-returns-bank-list" :required="preferredRefundMethod === 'bank_transfer'" placeholder="VD: Vietcombank, MB Bank">
                            <datalist id="my-returns-bank-list">
                                @foreach (array_keys(\App\Models\OrderReturnRequest::popularVietnameseBanks()) as $bankLabel)
                                    <option value="{{ $bankLabel }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Số tài khoản</label>
                            <input class="w-full !min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white" name="refund_bank_account_number" :required="preferredRefundMethod === 'bank_transfer'" placeholder="VD: 0123456789">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tên chủ tài khoản</label>
                            <input class="w-full !min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white" name="refund_bank_account_name" :required="preferredRefundMethod === 'bank_transfer'" placeholder="VD: NGUYEN VAN A">
                        </div>
                    </div>
                </div>

                <button class="inline-flex h-[40px] items-center justify-center rounded-xl bg-blue-600 px-5 text-xs font-bold text-white shadow-xs hover:bg-blue-700 transition-colors cursor-pointer" type="submit">
                    Gửi yêu cầu hoàn hàng
                </button>
            </form>
        </section>
    @endif

    <div class="flex flex-wrap gap-2">
        @php
            $tabs = [
                '' => ['label' => 'Tất cả', 'count' => $statusCounts['all'] ?? 0],
                'requested' => ['label' => 'Chờ duyệt', 'count' => $statusCounts['requested'] ?? 0],
                'approved' => ['label' => 'Đã duyệt', 'count' => $statusCounts['approved'] ?? 0],
                'received' => ['label' => 'Đang kiểm tra / chờ hoàn', 'count' => $statusCounts['received'] ?? 0],
                'refunded' => ['label' => 'Đã hoàn tiền', 'count' => $statusCounts['refunded'] ?? 0],
            ];
        @endphp
        @foreach ($tabs as $tabKey => $tab)
            @php
                $isActive = $statusFilter === $tabKey;
            @endphp
            <a href="{{ $tabKey === '' ? route('orders.returns.index') : route('orders.returns.index', ['status' => $tabKey]) }}"
               class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $isActive ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                <span>{{ $tab['label'] }}</span>
                <span class="rounded-full px-1.5 py-0.2 text-[10px] font-bold {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </div>

    @if ($returnRequests->isEmpty())
        <section class="empty-state card">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center text-2xl mx-auto mb-4" aria-hidden="true">
                <i class="fa-solid fa-rotate-left"></i>
            </div>
            <h2>Chưa có yêu cầu trả hàng nào</h2>
            <p>Bạn có thể tạo yêu cầu trả hàng từ đơn hàng đã giao phía trên hoặc trong chi tiết đơn hàng.</p>
            <a class="button button-primary" href="{{ route('orders.index') }}">Xem đơn hàng của tôi</a>
        </section>
    @else
        <div class="space-y-4">
            @foreach ($returnRequests as $returnRequest)
                @php
                    $badgeClass = match ($returnRequest->status) {
                        \App\Models\OrderReturnRequest::STATUS_REQUESTED => 'border-amber-200 bg-amber-50 text-amber-800',
                        \App\Models\OrderReturnRequest::STATUS_APPROVED => 'border-blue-200 bg-blue-50 text-blue-800',
                        \App\Models\OrderReturnRequest::STATUS_RECEIVED => 'border-indigo-200 bg-indigo-50 text-indigo-800',
                        \App\Models\OrderReturnRequest::STATUS_REFUNDED => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                        \App\Models\OrderReturnRequest::STATUS_REJECTED => 'border-rose-200 bg-rose-50 text-rose-800',
                        default => 'border-slate-200 bg-slate-100 text-slate-700',
                    };
                @endphp
                <article class="card p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-700">#{{ $returnRequest->id }}</span>
                                <a class="font-bold text-blue-700 hover:underline" href="{{ route('orders.show', $returnRequest->order->order_code) }}">
                                    Đơn {{ $returnRequest->order->order_code }}
                                </a>
                                <span class="text-xs text-slate-500">· {{ $returnRequest->requestTypeLabel() }}</span>
                                @if ($returnRequest->isPrioritySupport())
                                    <span class="rounded-full bg-blue-50 border border-blue-200 px-2 py-0.5 text-[10px] font-bold text-blue-700">Miễn phí thu hồi</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Gửi lúc {{ $returnRequest->created_at?->format('d/m/Y H:i') }}</p>
                        </div>
                        <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold {{ $badgeClass }}">
                            {{ $returnRequest->statusLabel() }}
                        </span>
                    </div>

                    <ul class="space-y-1 text-sm text-slate-700">
                        @foreach ($returnRequest->items as $returnItem)
                            <li>{{ $returnItem->orderItem?->product_name }} × <strong>{{ $returnItem->quantity }}</strong></li>
                        @endforeach
                    </ul>

                    <p class="text-xs text-slate-600"><strong>Lý do:</strong> {{ $returnRequest->reason }}</p>

                    @if ($returnRequest->evidence_photos)
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="font-semibold text-slate-600">Minh chứng:</span>
                            @foreach ($returnRequest->evidence_photos as $photoIndex => $photoPath)
                                @php($fileUrl = route('orders.returns.evidence-photo', [$returnRequest->order->order_code, $returnRequest->id, $photoIndex]))
                                @if (\App\Models\OrderReturnRequest::isVideoEvidencePath($photoPath))
                                    <a class="inline-flex items-center rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 font-semibold text-indigo-700 hover:bg-indigo-100" href="{{ $fileUrl }}" target="_blank" rel="noopener">Video {{ $photoIndex + 1 }}</a>
                                @else
                                    <a class="inline-flex items-center rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 font-semibold text-blue-700 hover:bg-blue-100" href="{{ $fileUrl }}" target="_blank" rel="noopener">Ảnh {{ $photoIndex + 1 }}</a>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    @if ($returnRequest->preferredRefundMethodLabel())
                        <p class="text-xs text-slate-600">
                            <strong>Hình thức nhận tiền mong muốn:</strong> {{ $returnRequest->preferredRefundMethodLabel() }}
                        </p>
                    @endif

                    @if ($returnRequest->hasRefundBankDetails())
                        <p class="text-xs text-slate-600">
                            <strong>Tài khoản nhận hoàn tiền:</strong>
                            {{ $returnRequest->refund_bank_name }} · {{ $returnRequest->refund_bank_account_number }} ({{ $returnRequest->refund_bank_account_name }})
                        </p>
                    @endif

                    @if ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_REFUNDED)
                        <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800">
                            Đã hoàn {{ number_format((float) $returnRequest->refund_amount, 0, ',', '.') }} ₫
                            @if ($returnRequest->refund_reference)
                                · Mã giao dịch {{ $returnRequest->refund_reference }}
                            @endif
                        </p>
                    @endif

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a class="button button-secondary text-xs" href="{{ route('orders.show', $returnRequest->order->order_code) }}">Chi tiết đơn hàng</a>
                        <a class="button button-secondary text-xs" href="{{ route('orders.returns.receipt', [$returnRequest->order->order_code, $returnRequest->id]) }}">Tải phiếu PDF</a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $returnRequests->links() }}</div>
    @endif
</div>
@endsection
