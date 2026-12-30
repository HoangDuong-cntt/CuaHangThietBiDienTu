@extends('layouts.client')

@section('title', 'Trả hàng & Hoàn tiền của tôi - D&D.')

@section('content')
<div x-data="{
        activeTab: @js($activeTab),
        switchTab(tab) {
            this.activeTab = tab;
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url);
        }
    }" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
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

    {{-- Điều hướng 2 mục con: Tạo đơn trả hàng & Xem chi tiết các đơn đã tạo phiếu hoàn --}}
    <div class="grid gap-3 sm:grid-cols-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-2xs">
        <button type="button"
                @click="switchTab('create')"
                :class="activeTab === 'create'
                    ? 'bg-blue-600 !text-white shadow-sm'
                    : 'bg-transparent text-slate-700 hover:bg-slate-50'"
                class="flex items-center justify-between gap-3 rounded-xl px-4 py-3 text-left transition-all cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <span :class="activeTab === 'create' ? 'bg-white/20 !text-white' : 'bg-blue-50 text-blue-600'"
                      class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg">
                    <i class="fa-solid fa-file-circle-plus text-sm"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-extrabold truncate" :class="activeTab === 'create' ? '!text-white' : 'text-slate-900'">Tạo đơn trả hàng</p>
                    <p class="text-[11px] truncate" :class="activeTab === 'create' ? '!text-blue-100' : 'text-slate-500'">Chọn đơn đã giao để gửi yêu cầu hoàn hàng / hoàn tiền</p>
                </div>
            </div>
            <span :class="activeTab === 'create' ? 'bg-white/20 !text-white' : 'bg-slate-100 text-slate-700'"
                  class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold">{{ count($eligibleOrders) }}</span>
        </button>

        <button type="button"
                @click="switchTab('list')"
                :class="activeTab === 'list'
                    ? 'bg-blue-600 !text-white shadow-sm'
                    : 'bg-transparent text-slate-700 hover:bg-slate-50'"
                class="flex items-center justify-between gap-3 rounded-xl px-4 py-3 text-left transition-all cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <span :class="activeTab === 'list' ? 'bg-white/20 !text-white' : 'bg-amber-50 text-amber-600'"
                      class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg">
                    <i class="fa-solid fa-list-check text-sm"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-extrabold truncate" :class="activeTab === 'list' ? '!text-white' : 'text-slate-900'">Chi tiết các đơn đã tạo phiếu hoàn</p>
                    <p class="text-[11px] truncate" :class="activeTab === 'list' ? '!text-blue-100' : 'text-slate-500'">Theo dõi tiến độ xử lý từng bước, QC &amp; lịch sử hoàn tiền</p>
                </div>
            </div>
            <span :class="activeTab === 'list' ? 'bg-white/20 !text-white' : 'bg-slate-100 text-slate-700'"
                  class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold">{{ $statusCounts['all'] ?? 0 }}</span>
        </button>
    </div>

    {{-- MỤC 1: TẠO ĐƠN TRẢ HÀNG --}}
    <div x-show="activeTab === 'create'" x-cloak class="space-y-4">
        @if (!empty($eligibleOrders))
            <section
            x-data="{
                orders: @js($eligibleOrders),
                selectedCode: @js($eligibleOrders[0]['order_code'] ?? ''),
                requestType: 'defective',
                preferredRefundMethod: 'bank_transfer',
                selectedUnits: {},
                unitReasons: {},
                setItemUnits(key, count) {
                    this.selectedUnits[key] = Number(count || 0);
                },
                setUnitReason(key, val) {
                    this.unitReasons[key] = val;
                },
                get totalSelectedUnits() {
                    return Object.values(this.selectedUnits).reduce((sum, n) => sum + Number(n || 0), 0);
                },
                get activeUnitReasons() {
                    const reasons = [];
                    for (const [itemIdx, count] of Object.entries(this.selectedUnits)) {
                        const qty = Number(count || 0);
                        for (let uIdx = 0; uIdx < qty; uIdx++) {
                            reasons.push(this.unitReasons[`${itemIdx}:${uIdx}`] || this.requestType);
                        }
                    }
                    return reasons;
                },
                get effectiveRequestType() {
                    if (this.totalSelectedUnits >= 2) {
                        return this.activeUnitReasons[0] || this.requestType;
                    }
                    return this.requestType;
                },
                get requiresConditionConfirm() {
                    if (this.totalSelectedUnits >= 2) {
                        return this.activeUnitReasons.includes('change_of_mind');
                    }
                    return this.requestType === 'change_of_mind';
                },
                get currentOrder() {
                    return this.orders.find(o => o.order_code === this.selectedCode) || this.orders[0];
                },
                init() {
                    this.$watch('selectedCode', () => {
                        this.selectedUnits = {};
                        this.unitReasons = {};
                        if (this.currentOrder && !this.currentOrder.change_of_mind_allowed && this.requestType === 'change_of_mind') {
                            this.requestType = 'defective';
                        }
                        if (this.currentOrder && this.currentOrder.payment_method !== 'cod' && this.preferredRefundMethod === 'cash') {
                            this.preferredRefundMethod = 'bank_transfer';
                        }
                    });
                }
            }"
            class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50/60 shadow-sm">
            {{-- Header banner --}}
            <div class="border-b border-slate-200/80 bg-gradient-to-r from-blue-50 via-indigo-50/60 to-white px-5 py-4 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-xs">
                            <i class="fa-solid fa-rotate-left text-sm"></i>
                        </div>
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">Tạo yêu cầu hoàn hàng / hoàn tiền mới</h2>
                            <p class="mt-0.5 text-xs text-slate-600">Chọn đơn hàng đã nhận, từng máy cần trả và đính kèm minh chứng để CSKH thẩm định nhanh.</p>
                        </div>
                    </div>
                    <a x-show="currentOrder"
                       :href="currentOrder ? currentOrder.show_url : '#'"
                       class="inline-flex items-center gap-1.5 rounded-xl border border-blue-200 bg-white px-3 py-1.5 text-xs font-bold text-blue-700 hover:bg-blue-50 transition">
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                        <span>Mở chi tiết đơn đang chọn</span>
                    </a>
                </div>
            </div>

            <form :action="currentOrder ? currentOrder.store_url : '#'" method="POST" enctype="multipart/form-data" class="p-5 sm:p-6 space-y-6">
                @csrf
                <input type="hidden" name="condition_check_required" value="1">
                <input type="hidden" name="request_type" :value="effectiveRequestType">

                {{-- Bước 1: Chọn đơn & Nhóm lý do --}}
                <div class="space-y-3.5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-extrabold !text-white">1</span>
                        <div>
                            <p class="text-sm font-bold text-slate-900" x-text="totalSelectedUnits >= 2 ? 'Chọn đơn hàng đã nhận' : 'Chọn đơn hàng & lý do hoàn hàng'"></p>
                            <p class="text-[11px] text-slate-500" x-text="totalSelectedUnits >= 2 ? 'Khi trả từ 2 máy trở lên, bạn chọn lý do trả riêng ngay trên từng máy ở bước 2' : 'Chính sách miễn phí thu hồi và thời hạn đổi ý được cập nhật theo đơn đã chọn'"></p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-3.5">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5" for="my-return-order-select">Đơn hàng đã nhận</label>
                        <select id="my-return-order-select"
                                x-model="selectedCode"
                                class="w-full !min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white font-semibold">
                            <template x-for="ord in orders" :key="ord.order_code">
                                <option :value="ord.order_code" x-text="`${ord.order_code} · ${ord.created_at_label} · ${ord.total_label}`"></option>
                            </template>
                        </select>
                    </div>

                    <div x-show="totalSelectedUnits < 2" class="space-y-3">
                        <div class="grid gap-3 sm:grid-cols-3">
                            <label :class="requestType === 'defective' ? 'border-blue-600 bg-blue-50/50 ring-2 ring-blue-600/15' : 'border-slate-200 bg-white hover:border-slate-300'"
                                   class="relative flex cursor-pointer flex-col justify-between rounded-xl border p-3.5 transition-all">
                                <input type="radio" value="defective" x-model="requestType" class="sr-only">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-rose-100 text-rose-600">
                                        <i class="fa-solid fa-screwdriver-wrench text-xs"></i>
                                    </span>
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Ưu tiên · Freeship</span>
                                </div>
                                <div class="mt-2.5">
                                    <p class="text-xs font-bold text-slate-900">Lỗi phần cứng / DOA</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500 leading-snug">Lỗi từ NSX, không lên nguồn, sọc màn hình...</p>
                                </div>
                            </label>

                            <label :class="requestType === 'wrong_item' ? 'border-blue-600 bg-blue-50/50 ring-2 ring-blue-600/15' : 'border-slate-200 bg-white hover:border-slate-300'"
                                   class="relative flex cursor-pointer flex-col justify-between rounded-xl border p-3.5 transition-all">
                                <input type="radio" value="wrong_item" x-model="requestType" class="sr-only">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
                                        <i class="fa-solid fa-boxes-stacked text-xs"></i>
                                    </span>
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Ưu tiên · Freeship</span>
                                </div>
                                <div class="mt-2.5">
                                    <p class="text-xs font-bold text-slate-900">Giao sai mẫu / cấu hình</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500 leading-snug">Sai mẫu, sai màu sắc, sai cấu hình hoặc thiếu món.</p>
                                </div>
                            </label>

                            <label :class="currentOrder && !currentOrder.change_of_mind_allowed
                                        ? 'border-slate-200 bg-slate-100/70 opacity-60 cursor-not-allowed'
                                        : (requestType === 'change_of_mind' ? 'border-blue-600 bg-blue-50/50 ring-2 ring-blue-600/15 cursor-pointer' : 'border-slate-200 bg-white hover:border-slate-300 cursor-pointer')"
                                   class="relative flex flex-col justify-between rounded-xl border p-3.5 transition-all">
                                <input type="radio"
                                       value="change_of_mind"
                                       x-model="requestType"
                                       :disabled="currentOrder && !currentOrder.change_of_mind_allowed"
                                       class="sr-only">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                                        <i class="fa-solid fa-repeat text-xs"></i>
                                    </span>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                                          :class="currentOrder && currentOrder.change_of_mind_allowed ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-600'"
                                          x-text="currentOrder && currentOrder.change_of_mind_allowed ? `Đến ${currentOrder.deadline_label}` : 'Quá hạn 7 ngày'"></span>
                                </div>
                                <div class="mt-2.5">
                                    <p class="text-xs font-bold text-slate-900">Đổi ý / Nhu cầu cá nhân</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500 leading-snug">Còn nguyên hộp, đủ phụ kiện, chưa trầy xước.</p>
                                </div>
                            </label>
                        </div>

                        <div x-show="requestType === 'defective' || requestType === 'wrong_item'"
                             class="flex items-start gap-2.5 rounded-xl border border-blue-200 bg-blue-50/90 px-3.5 py-2.5 text-xs text-blue-900">
                            <i class="fa-solid fa-circle-check mt-0.5 text-blue-600"></i>
                            <p><strong>Chính sách ưu tiên:</strong> Hỗ trợ kiểm tra ưu tiên và <strong>miễn phí vận chuyển / thu hồi</strong> khi xác nhận lỗi NSX hoặc giao sai sản phẩm.</p>
                        </div>
                    </div>

                    <div x-show="requiresConditionConfirm" x-cloak
                         class="rounded-xl border border-amber-300 bg-amber-50/70 p-3.5 text-xs text-slate-700 space-y-2">
                        <p class="font-bold text-amber-900 flex items-center gap-1.5">
                            <i class="fa-solid fa-clipboard-check"></i>
                            Điều kiện đổi ý trong 7 ngày
                        </p>
                        <label class="flex items-start gap-2.5 cursor-pointer rounded-lg bg-white p-2.5 border border-amber-200/80">
                            <input type="checkbox"
                                   name="condition_confirmed"
                                   value="1"
                                   :required="requiresConditionConfirm"
                                   class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 accent-blue-600 cursor-pointer">
                            <span class="leading-relaxed">Tôi xác nhận sản phẩm <strong>còn nguyên hộp, đủ phụ kiện, không trầy xước/cấn móp</strong> và đã <strong>đăng xuất toàn bộ tài khoản cá nhân (iCloud / Google / Samsung)</strong>.</span>
                        </label>
                    </div>
                </div>

                {{-- Bước 2: Sản phẩm & từng máy --}}
                <div class="space-y-3 border-t border-slate-200/80 pt-5" x-if="currentOrder">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-extrabold !text-white">2</span>
                        <div>
                            <p class="text-sm font-bold text-slate-900">Chọn sản phẩm, số lượng &amp; ảnh/video riêng cho từng máy</p>
                            <p class="text-[11px] text-slate-500">Chọn đúng mã bảo hành và minh chứng riêng để kỹ thuật viên kiểm tra nhanh từng chiếc</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(item, idx) in currentOrder.items" :key="item.order_item_id">
                            <div x-data="{
                                    checked: false,
                                    qty: 1,
                                    init() {
                                        this.$watch('checked', () => setItemUnits(String(idx), this.checked ? Math.max(1, Math.min(item.remaining_quantity, Number(this.qty || 1))) : 0));
                                        this.$watch('qty', () => setItemUnits(String(idx), this.checked ? Math.max(1, Math.min(item.remaining_quantity, Number(this.qty || 1))) : 0));
                                    }
                                 }"
                                 :class="checked ? 'border-blue-500 bg-white ring-2 ring-blue-500/15 shadow-xs' : 'border-slate-200 bg-white hover:border-slate-300'"
                                 class="rounded-xl border p-4 space-y-3.5 transition-all">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <label class="flex min-w-0 flex-1 items-center gap-3 cursor-pointer">
                                        <input type="checkbox" class="h-4 w-4 shrink-0 rounded border-slate-300 accent-blue-600 cursor-pointer" x-model="checked" :name="`items[${idx}][selected]`" value="1">
                                        <input type="hidden" :name="`items[${idx}][order_item_id]`" :value="item.order_item_id">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                                            <i class="fa-solid fa-box-open text-sm"></i>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-bold text-slate-900" x-text="item.product_name"></p>
                                            <p class="mt-0.5 text-[11px] text-slate-500" x-text="`Còn có thể trả ${item.remaining_quantity} / Đã mua ${item.bought_quantity}`"></p>
                                        </div>
                                    </label>
                                    <div class="inline-flex items-center gap-2 shrink-0 rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5">
                                        <span class="text-[11px] font-semibold text-slate-600">SL trả</span>
                                        <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white overflow-hidden">
                                            <button type="button"
                                                    @click="checked = true; qty = Math.max(1, Number(qty || 1) - 1)"
                                                    class="flex h-7 w-7 items-center justify-center text-slate-600 hover:bg-slate-100 transition cursor-pointer"
                                                    aria-label="Giảm số lượng">
                                                <i class="fa-solid fa-minus text-[10px]"></i>
                                            </button>
                                            <input class="!w-11 !min-h-[28px] !h-[28px] !p-0 !border-0 !rounded-none text-center !text-xs font-bold text-slate-900 bg-white focus:outline-none"
                                                   type="number"
                                                   x-model.number="qty"
                                                   @change="qty = Math.max(1, Math.min(item.remaining_quantity, Number(qty || 1)))"
                                                   :name="`items[${idx}][quantity]`"
                                                   min="1"
                                                   :max="item.remaining_quantity">
                                            <button type="button"
                                                    @click="checked = true; qty = Math.min(item.remaining_quantity, Number(qty || 1) + 1)"
                                                    class="flex h-7 w-7 items-center justify-center text-slate-600 hover:bg-slate-100 transition cursor-pointer"
                                                    aria-label="Tăng số lượng">
                                                <i class="fa-solid fa-plus text-[10px]"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div x-show="checked" x-cloak class="space-y-3 border-t border-slate-100 pt-3.5">
                                    <p class="text-[11px] font-semibold text-blue-800 flex items-center gap-1.5">
                                        <i class="fa-solid fa-camera"></i>
                                        Thông tin mã bảo hành &amp; ảnh/video riêng cho từng máy:
                                    </p>
                                    <template x-for="uIdx in Array.from({ length: Math.max(1, Math.min(item.remaining_quantity, Number(qty || 1))) }, (_, i) => i)" :key="uIdx">
                                        <div class="rounded-xl border border-slate-200/90 bg-slate-50/80 p-3.5 space-y-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-2.5 py-0.5 text-[11px] font-bold !text-white" x-text="`Máy #${uIdx + 1}`"></span>
                                                <span class="text-[11px] font-medium text-slate-500" x-show="qty > 1" x-text="`Thiết bị ${uIdx + 1} / ${qty}`"></span>
                                            </div>
                                            <div class="grid gap-3" :class="totalSelectedUnits >= 2 ? 'md:grid-cols-2' : 'md:grid-cols-3'">
                                                <div x-show="item.devices && item.devices.length > 0">
                                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Chọn mã bảo hành của máy</label>
                                                    <select :name="`items[${idx}][units][${uIdx}][device_id]`"
                                                            class="w-full !min-h-[38px] !h-[38px] !py-1 !px-2.5 !rounded-xl !text-xs border-slate-300 bg-white font-mono">
                                                        <option value="">-- Chọn mã bảo hành của máy --</option>
                                                        <template x-for="dev in item.devices" :key="dev.id">
                                                            <option :value="dev.id" x-text="dev.label"></option>
                                                        </template>
                                                    </select>
                                                </div>
                                                <div x-show="!item.devices || item.devices.length === 0">
                                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Mã bảo hành / IMEI máy (nếu có)</label>
                                                    <input type="text"
                                                           :name="`items[${idx}][units][${uIdx}][imei_or_serial]`"
                                                           placeholder="Mã bảo hành hoặc IMEI trên máy"
                                                           class="w-full !min-h-[38px] !h-[38px] !py-1 !px-2.5 !rounded-xl !text-xs border-slate-300 bg-white font-mono">
                                                </div>
                                                <div x-show="totalSelectedUnits >= 2" x-cloak>
                                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Lý do trả riêng máy này</label>
                                                    <select :name="`items[${idx}][units][${uIdx}][request_type]`"
                                                            :disabled="totalSelectedUnits < 2"
                                                            :value="unitReasons[`${idx}:${uIdx}`] || requestType"
                                                            @change="setUnitReason(`${idx}:${uIdx}`, $event.target.value)"
                                                            class="w-full !min-h-[38px] !h-[38px] !py-1 !px-2.5 !rounded-xl !text-xs border-slate-300 bg-white">
                                                        <option value="defective">Lỗi phần cứng / DOA (lỗi NSX)</option>
                                                        <option value="wrong_item">Giao sai mẫu / cấu hình</option>
                                                        <option value="change_of_mind" :disabled="currentOrder && !currentOrder.change_of_mind_allowed">Đổi ý / Nhu cầu cá nhân</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Tình trạng / lỗi máy này</label>
                                                    <input type="text"
                                                           :name="`items[${idx}][units][${uIdx}][note]`"
                                                           placeholder="VD: Máy 1 sọc màn hình"
                                                           class="w-full !min-h-[38px] !h-[38px] !py-1 !px-2.5 !rounded-xl !text-xs border-slate-300 bg-white">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1" x-text="`Ảnh / Video Máy #${uIdx + 1}`"></label>
                                                    <div class="rounded-xl border border-dashed border-slate-300 bg-white px-2.5 py-1.5 hover:border-blue-400 transition">
                                                        <input type="file"
                                                               :name="`items[${idx}][units][${uIdx}][photos][]`"
                                                               accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"
                                                               multiple
                                                               class="!min-h-0 !border-0 !bg-transparent !p-0 text-[11px] text-slate-600 file:mr-2.5 file:rounded-lg file:border-0 file:bg-blue-50 file:px-2.5 file:py-1 file:text-[11px] file:font-semibold file:text-blue-700 hover:file:bg-blue-100 file:cursor-pointer">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Bước 3: Mô tả & minh chứng --}}
                <div class="space-y-3 border-t border-slate-200/80 pt-5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-extrabold !text-white">3</span>
                        <div>
                            <p class="text-sm font-bold text-slate-900">Mô tả chi tiết &amp; minh chứng bổ sung</p>
                            <p class="text-[11px] text-slate-500">Nêu rõ tình trạng máy và tải lên ảnh/video hóa đơn hoặc kiện hàng</p>
                        </div>
                    </div>

                    <div class="grid gap-4 lg:grid-cols-12">
                        <div class="lg:col-span-7">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Mô tả chi tiết tình trạng / lý do <span class="text-rose-500">*</span></label>
                            <textarea class="w-full !rounded-xl !p-3 !text-xs border-slate-300 bg-white leading-relaxed" name="reason" rows="4" minlength="5" maxlength="1000" placeholder="Mô tả tình trạng máy, lỗi gặp phải hoặc phụ kiện kèm theo..." required></textarea>
                        </div>
                        <div class="lg:col-span-5">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Ảnh / Video minh chứng (tối đa 5 tệp)</label>
                            <div class="flex h-[106px] flex-col justify-center rounded-xl border-2 border-dashed border-slate-300 bg-white p-3.5 hover:border-blue-400 hover:bg-blue-50/20 transition">
                                <input class="!min-h-0 !border-0 !bg-transparent !p-0 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-blue-700 file:cursor-pointer" type="file" name="evidence_photos[]" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm" multiple>
                                <p class="mt-2 text-[11px] text-slate-500">Hỗ trợ JPG, PNG, WEBP, MP4, MOV, WEBM · tối đa 20 MB/tệp</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Bước 4: Hình thức nhận hoàn tiền --}}
                <div class="space-y-3 border-t border-slate-200/80 pt-5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-extrabold !text-white">4</span>
                        <div>
                            <p class="text-sm font-bold text-slate-900">Thông tin nhận tiền hoàn</p>
                            <p class="text-[11px] text-slate-500">Giúp bộ phận tài chính xử lý chuyển hoàn ngay sau khi kiểm tra đạt</p>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <label :class="preferredRefundMethod === 'bank_transfer' ? 'border-blue-600 bg-blue-50/50 ring-2 ring-blue-600/15' : 'border-slate-200 bg-white hover:border-slate-300'"
                               class="flex cursor-pointer items-center gap-3 rounded-xl border p-3.5 transition-all">
                            <input type="radio" name="preferred_refund_method" value="bank_transfer" x-model="preferredRefundMethod" class="h-4 w-4 accent-blue-600 cursor-pointer">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                                <i class="fa-solid fa-building-columns text-xs"></i>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-900">Chuyển khoản ngân hàng</p>
                                <p class="text-[11px] text-slate-500">Nhận hoàn tiền qua tài khoản ngân hàng (VietQR)</p>
                            </div>
                        </label>

                        <label x-show="currentOrder && currentOrder.payment_method === 'cod'"
                               x-cloak
                               :class="preferredRefundMethod === 'cash' ? 'border-blue-600 bg-blue-50/50 ring-2 ring-blue-600/15' : 'border-slate-200 bg-white hover:border-slate-300'"
                               class="flex cursor-pointer items-center gap-3 rounded-xl border p-3.5 transition-all">
                            <input type="radio" name="preferred_refund_method" value="cash" x-model="preferredRefundMethod" class="h-4 w-4 accent-blue-600 cursor-pointer">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                <i class="fa-solid fa-money-bill-wave text-xs"></i>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-900">Nhận tiền mặt tại quầy (đơn COD)</p>
                                <p class="text-[11px] text-slate-500">Nhận trực tiếp tại chi nhánh khi gửi trả hàng</p>
                            </div>
                        </label>
                    </div>

                    <div x-show="preferredRefundMethod === 'bank_transfer'" class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                        <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                            <i class="fa-solid fa-credit-card text-blue-600"></i>
                            Tài khoản ngân hàng nhận tiền hoàn
                        </p>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ngân hàng <span class="text-rose-500">*</span></label>
                                <input class="w-full !min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white" name="refund_bank_name" list="my-returns-bank-list" :required="preferredRefundMethod === 'bank_transfer'" placeholder="VD: Vietcombank, MB Bank">
                                <datalist id="my-returns-bank-list">
                                    @foreach (array_keys(\App\Models\OrderReturnRequest::popularVietnameseBanks()) as $bankLabel)
                                        <option value="{{ $bankLabel }}">
                                    @endforeach
                                </datalist>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Số tài khoản <span class="text-rose-500">*</span></label>
                                <input class="w-full !min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white font-mono" name="refund_bank_account_number" :required="preferredRefundMethod === 'bank_transfer'" placeholder="VD: 0123456789">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tên chủ tài khoản <span class="text-rose-500">*</span></label>
                                <input class="w-full !min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white uppercase" name="refund_bank_account_name" :required="preferredRefundMethod === 'bank_transfer'" placeholder="VD: NGUYEN VAN A">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200/80 pt-4">
                    <p class="text-xs text-slate-500 flex items-center gap-1.5">
                        <i class="fa-solid fa-shield-halved text-emerald-600"></i>
                        Yêu cầu sẽ được gửi đến CSKH và cập nhật trạng thái tự động qua email.
                    </p>
                    <button class="inline-flex h-[42px] items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 text-xs font-bold !text-white shadow-sm hover:bg-blue-700 transition-colors cursor-pointer" type="submit">
                        <i class="fa-solid fa-paper-plane text-[11px]"></i>
                        <span class="!text-white">Gửi yêu cầu hoàn hàng</span>
                    </button>
                </div>
            </form>
        </section>
        @else
            <section class="empty-state card">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-500 border border-slate-200 flex items-center justify-center text-2xl mx-auto mb-4" aria-hidden="true">
                    <i class="fa-solid fa-box-open"></i>
                </div>
                <h2>Chưa có đơn hàng nào đủ điều kiện tạo phiếu trả hàng mới</h2>
                <p>Chỉ các đơn hàng đã giao / hoàn tất, đã thanh toán và chưa có phiếu trả hàng đang xử lý mới có thể tạo yêu cầu mới.</p>
                <div class="flex flex-wrap items-center justify-center gap-3">
                    @if (($statusCounts['all'] ?? 0) > 0)
                        <button type="button" @click="switchTab('list')" class="button button-primary cursor-pointer">Xem phiếu hoàn đã tạo ({{ $statusCounts['all'] }})</button>
                    @endif
                    <a class="button button-secondary" href="{{ route('orders.index') }}">Xem đơn hàng của tôi</a>
                </div>
            </section>
        @endif
    </div>

    {{-- MỤC 2: XEM CHI TIẾT CÁC ĐƠN ĐÃ TẠO PHIẾU HOÀN --}}
    <div x-show="activeTab === 'list'" x-cloak class="space-y-4">
        <div class="flex flex-wrap gap-2">
            @php
                $tabs = [
                    '' => ['label' => 'Tất cả', 'count' => $statusCounts['all'] ?? 0],
                    'requested' => ['label' => 'Chờ duyệt', 'count' => $statusCounts['requested'] ?? 0],
                    'approved' => ['label' => 'Đã duyệt', 'count' => $statusCounts['approved'] ?? 0],
                    'received' => ['label' => 'Đang kiểm tra / chờ hoàn', 'count' => $statusCounts['received'] ?? 0],
                    'refunded' => ['label' => 'Đã hoàn tiền', 'count' => $statusCounts['refunded'] ?? 0],
                    'closed' => ['label' => 'Từ chối / Đã hủy', 'count' => $statusCounts['closed'] ?? 0],
                ];
            @endphp
            @foreach ($tabs as $tabKey => $tab)
                @php
                    $isActive = $statusFilter === $tabKey;
                @endphp
                <a href="{{ $tabKey === '' ? route('orders.returns.index', ['tab' => 'list']) : route('orders.returns.index', ['tab' => 'list', 'status' => $tabKey]) }}"
                   class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $isActive ? 'border-slate-900 bg-slate-900 !text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="rounded-full px-1.5 py-0.2 text-[10px] font-bold {{ $isActive ? 'bg-white/20 !text-white' : 'bg-slate-100 text-slate-600' }}">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </div>

        @if ($returnRequests->isEmpty())
            <section class="empty-state card">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center text-2xl mx-auto mb-4" aria-hidden="true">
                    <i class="fa-solid fa-rotate-left"></i>
                </div>
                <h2>Chưa có phiếu trả hàng nào{{ $statusFilter !== '' ? ' ở trạng thái này' : '' }}</h2>
                <p>Bạn có thể chuyển sang mục <strong>Tạo đơn trả hàng</strong> để gửi yêu cầu cho các đơn đã nhận.</p>
                <div class="flex flex-wrap items-center justify-center gap-3">
                    @if (!empty($eligibleOrders))
                        <button type="button" @click="switchTab('create')" class="button button-primary cursor-pointer">Tạo đơn trả hàng ngay</button>
                    @endif
                    <a class="button button-secondary" href="{{ route('orders.index') }}">Xem đơn hàng của tôi</a>
                </div>
            </section>
        @else
            <div class="space-y-5">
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
                        $returnSteps = $returnRequest->progressSteps();
                        $returnStepColsClass = match (count($returnSteps)) {
                            2 => 'sm:grid-cols-2',
                            3 => 'sm:grid-cols-3',
                            4 => 'sm:grid-cols-4',
                            default => 'sm:grid-cols-5',
                        };
                        $chronologicalHistories = $returnRequest->histories->sortBy('id')->values();
                        $sourceOrder = $returnRequest->order;
                        $orderProgressSteps = $sourceOrder ? \App\Support\OrderStatusFlow::progressSteps($sourceOrder) : [];
                        $orderStepColsClass = count($orderProgressSteps) >= 5 ? 'sm:grid-cols-5' : 'sm:grid-cols-4';
                    @endphp
                    <article class="card p-5 sm:p-6 space-y-5">
                        {{-- Đầu thẻ phiếu hoàn --}}
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-lg bg-slate-900 px-2.5 py-0.5 font-mono text-xs font-bold !text-white">Phiếu #{{ $returnRequest->id }}</span>
                                    <a class="text-sm font-extrabold text-blue-700 hover:underline" href="{{ route('orders.show', $sourceOrder->order_code) }}">
                                        Đơn {{ $sourceOrder->order_code }}
                                    </a>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">{{ $returnRequest->requestTypeLabel() }}</span>
                                    @if ($returnRequest->isPrioritySupport())
                                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700">Ưu tiên · Miễn phí thu hồi</span>
                                    @endif
                                </div>
                                <p class="mt-1.5 text-xs text-slate-500">
                                    Gửi yêu cầu lúc {{ $returnRequest->created_at?->format('d/m/Y H:i') }}
                                    · Tổng đơn gốc: <strong class="text-slate-700">{{ number_format((float) $sourceOrder->total_amount, 0, ',', '.') }} ₫</strong>
                                    @if ($returnRequest->receivedBranch)
                                        · Chi nhánh tiếp nhận: <strong class="text-slate-700">{{ $returnRequest->receivedBranch->name }}</strong>
                                    @endif
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold {{ $badgeClass }}">
                                {{ $returnRequest->statusLabel() }}
                            </span>
                        </div>

                        {{-- Tiến độ xử lý phiếu hoàn hàng (5 bước + Timeline dọc giống trang chi tiết đơn hàng) --}}
                        <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                                    <i class="fa-solid fa-route text-blue-600"></i>
                                    Tiến độ xử lý phiếu hoàn hàng
                                </h3>
                                @if ($returnRequest->customer_tracking_code)
                                    <span class="rounded-lg border border-blue-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-blue-800">
                                        Mã vận đơn gửi trả: <strong class="font-mono">{{ $returnRequest->customer_tracking_code }}</strong>
                                    </span>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 {{ $returnStepColsClass }} gap-2.5">
                                @foreach ($returnSteps as $sIdx => $step)
                                    @php
                                        $stepBoxClasses = match ($step['state']) {
                                            'done' => 'bg-emerald-50/80 border-emerald-200 text-emerald-900',
                                            'current' => 'bg-blue-50/80 border-blue-300 text-blue-900',
                                            'stopped' => 'bg-rose-50/80 border-rose-200 text-rose-900',
                                            default => 'bg-white border-slate-200/80 text-slate-400',
                                        };
                                        $stepDotClasses = match ($step['state']) {
                                            'done' => 'bg-emerald-600 !text-white',
                                            'current' => 'bg-blue-600 !text-white',
                                            'stopped' => 'bg-rose-600 !text-white',
                                            default => 'bg-slate-200 text-slate-500',
                                        };
                                    @endphp
                                    <div class="rounded-xl border p-2.5 text-xs flex items-center gap-2 {{ $stepBoxClasses }}">
                                        <span class="w-5 h-5 rounded-full text-[10px] font-extrabold flex items-center justify-center shrink-0 {{ $stepDotClasses }}">
                                            @if ($step['state'] === 'done')
                                                <i class="fa-solid fa-check text-[9px]"></i>
                                            @elseif ($step['state'] === 'stopped')
                                                <i class="fa-solid fa-xmark text-[9px]"></i>
                                            @else
                                                {{ $sIdx + 1 }}
                                            @endif
                                        </span>
                                        <span class="font-bold leading-snug">{{ $step['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>

                            @if ($chronologicalHistories->isNotEmpty())
                                <ol class="timeline">
                                    @foreach ($chronologicalHistories as $history)
                                        <li class="timeline-item">
                                            <span class="timeline-dot"></span>
                                            <div>
                                                <strong>{{ $history->eventLabel() }}</strong>
                                                @if ($history->note)
                                                    <p>{{ $history->note }}</p>
                                                @endif
                                                <time>{{ $history->created_at?->format('d/m/Y H:i') }}</time>
                                            </div>
                                        </li>
                                    @endforeach
                                </ol>
                            @endif
                        </div>

                        {{-- Tiến độ đơn hàng gốc (mở xem nhanh ngay trong trang Trả hàng / Hoàn tiền) --}}
                        @if ($sourceOrder && $orderProgressSteps !== [])
                            <details class="rounded-2xl border border-slate-200/80 bg-white px-4 py-3 text-xs">
                                <summary class="flex flex-wrap items-center justify-between gap-2 cursor-pointer font-bold text-slate-800">
                                    <span class="flex items-center gap-2">
                                        <i class="fa-solid fa-truck-fast text-emerald-600"></i>
                                        Xem tiến độ đơn hàng gốc {{ $sourceOrder->order_code }}
                                        <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $sourceOrder->statusBadgeClasses() }}">
                                            {{ $sourceOrder->statusLabel() }}
                                        </span>
                                    </span>
                                    <span class="text-[11px] font-semibold text-blue-700">Mở / thu gọn</span>
                                </summary>
                                <div class="mt-3 pt-3 border-t border-slate-100 space-y-4">
                                    <div class="grid grid-cols-2 {{ $orderStepColsClass }} gap-2.5">
                                        @foreach ($orderProgressSteps as $oIdx => $oStep)
                                            <div class="rounded-xl border p-2.5 text-xs flex items-center gap-2 {{ $oStep['state'] === 'done' ? 'bg-emerald-50/60 border-emerald-200 text-emerald-900' : ($oStep['state'] === 'current' ? 'bg-blue-50/70 border-blue-300 text-blue-900' : 'bg-slate-50 border-slate-200/70 text-slate-400') }}">
                                                <span class="w-5 h-5 rounded-full text-[10px] font-extrabold flex items-center justify-center shrink-0 {{ $oStep['state'] === 'done' ? 'bg-emerald-600 !text-white' : ($oStep['state'] === 'current' ? 'bg-blue-600 !text-white' : 'bg-slate-200 text-slate-500') }}">
                                                    @if ($oStep['state'] === 'done')
                                                        <i class="fa-solid fa-check text-[9px]"></i>
                                                    @else
                                                        {{ $oIdx + 1 }}
                                                    @endif
                                                </span>
                                                <span class="font-bold leading-snug">{{ $oStep['label'] }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                    @if ($sourceOrder->statusHistories->isNotEmpty())
                                        <ol class="timeline">
                                            @foreach ($sourceOrder->statusHistories as $orderHistory)
                                                <li class="timeline-item">
                                                    <span class="timeline-dot"></span>
                                                    <div>
                                                        <strong>{{ \App\Support\OrderStatusFlow::label($orderHistory->status, $sourceOrder) }}</strong>
                                                        <p>{{ \App\Support\OrderStatusFlow::displayDescription($sourceOrder, $orderHistory) }}</p>
                                                        <time>{{ $orderHistory->created_at?->format('d/m/Y H:i') }}</time>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ol>
                                    @endif
                                </div>
                            </details>
                        @endif

                        {{-- Chi tiết sản phẩm & từng máy trong phiếu hoàn --}}
                        <div class="space-y-2">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Sản phẩm trong phiếu hoàn</p>
                            <ul class="space-y-2 text-sm text-slate-700">
                                @foreach ($returnRequest->items as $returnItem)
                                    @php
                                        $showMultiUnitDetails = $returnRequest->hasMultipleUnits() || ! empty($returnItem->unit_evidences) || $returnItem->hasPerUnitInspections();
                                        $unitRows = $showMultiUnitDetails
                                            ? $returnItem->unitBreakdown($returnRequest->status, $returnRequest->request_type)
                                            : [];
                                    @endphp
                                    <li class="space-y-1.5 rounded-xl border border-slate-200/80 bg-white p-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-semibold text-slate-900">{{ $returnItem->orderItem?->product_name }} × <strong>{{ $returnItem->quantity }}</strong></span>
                                            @if ($returnRequest->hasMultipleUnits())
                                                <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $returnItem->statusBadgeClasses($returnRequest->status) }}">
                                                    {{ $returnItem->statusLabel($returnRequest->status) }}
                                                </span>
                                            @endif
                                        </div>
                                        @if ($unitRows !== [])
                                            <div class="space-y-1.5 pl-2.5 border-l-2 border-amber-200 text-xs">
                                                @foreach ($unitRows as $unitIdx => $unit)
                                                    <div class="flex flex-wrap items-center gap-1.5 rounded-lg bg-slate-50 px-2.5 py-1.5">
                                                        <strong>Máy #{{ $unit['unit_index'] }}</strong>
                                                        @if ($returnRequest->hasMultipleUnits())
                                                            <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $unit['badge_classes'] }}">{{ $unit['status_label'] }}</span>
                                                            <span class="rounded border border-indigo-200 bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-800">{{ $unit['request_type_label'] }}</span>
                                                        @endif
                                                        @if (! empty($unit['warranty_code']))
                                                            <span class="font-mono rounded border border-blue-200 bg-blue-50 px-1.5 py-0.5 text-[11px] font-semibold text-blue-800">Mã BH: {{ $unit['warranty_code'] }}</span>
                                                        @endif
                                                        @if (! empty($unit['imei_or_serial']) && $unit['imei_or_serial'] !== ($unit['warranty_code'] ?? null))
                                                            <span class="font-mono rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[11px]">{{ $unit['imei_or_serial'] }}</span>
                                                        @endif
                                                        @if (! empty($unit['note']))
                                                            <span class="text-slate-600">— {{ $unit['note'] }}</span>
                                                        @endif
                                                        @if ($returnItem->inspected_at !== null && ! empty($unit['disposition']))
                                                            <span class="text-[11px] text-slate-600">· QC: <strong>{{ $unit['disposition_label'] }}</strong>@if (! empty($unit['inspection_note'])) ({{ $unit['inspection_note'] }})@endif</span>
                                                        @endif
                                                        @foreach ($unit['photos'] ?? [] as $uPhotoIdx => $uPhotoPath)
                                                            @php
                                                                $unitFileUrl = route('orders.returns.unit-evidence', [$sourceOrder->order_code, $returnRequest->id, $returnItem->id, $unitIdx, $uPhotoIdx]);
                                                            @endphp
                                                            <a class="text-blue-700 font-semibold hover:underline" href="{{ $unitFileUrl }}" target="_blank" rel="noopener">
                                                                [{{ \App\Models\OrderReturnRequest::isVideoEvidencePath($uPhotoPath) ? 'Video' : 'Ảnh' }} {{ $uPhotoIdx + 1 }}]
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="grid gap-2 text-xs text-slate-600 sm:grid-cols-2 rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5">
                            <p class="sm:col-span-2"><strong>Lý do chi tiết:</strong> {{ $returnRequest->reason }}</p>
                            @if ($returnRequest->preferredRefundMethodLabel())
                                <p><strong>Hình thức nhận tiền:</strong> {{ $returnRequest->preferredRefundMethodLabel() }}</p>
                            @endif
                            @if ($returnRequest->hasRefundBankDetails())
                                <p>
                                    <strong>Tài khoản nhận tiền:</strong>
                                    {{ $returnRequest->refund_bank_name }} · <span class="font-mono">{{ $returnRequest->refund_bank_account_number }}</span> ({{ $returnRequest->refund_bank_account_name }})
                                </p>
                            @endif
                            @if ($returnRequest->evidence_photos)
                                <div class="sm:col-span-2 flex flex-wrap items-center gap-2 pt-1">
                                    <span class="font-semibold text-slate-700">Minh chứng:</span>
                                    @foreach ($returnRequest->evidence_photos as $photoIndex => $photoPath)
                                        @php
                                            $fileUrl = route('orders.returns.evidence-photo', [$sourceOrder->order_code, $returnRequest->id, $photoIndex]);
                                        @endphp
                                        @if (\App\Models\OrderReturnRequest::isVideoEvidencePath($photoPath))
                                            <a class="inline-flex items-center rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 font-semibold text-indigo-700 hover:bg-indigo-100" href="{{ $fileUrl }}" target="_blank" rel="noopener">Video {{ $photoIndex + 1 }}</a>
                                        @else
                                            <a class="inline-flex items-center rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 font-semibold text-blue-700 hover:bg-blue-100" href="{{ $fileUrl }}" target="_blank" rel="noopener">Ảnh {{ $photoIndex + 1 }}</a>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Thao tác nhanh ngay trên phiếu --}}
                        @if ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_APPROVED)
                            <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-3.5 space-y-2.5 text-xs">
                                <p class="font-bold text-blue-900">Gửi trả hàng về chi nhánh &amp; cập nhật mã vận đơn</p>
                                @if ($activeReturnBranches->isNotEmpty())
                                    <div class="space-y-1 text-slate-700">
                                        @foreach ($activeReturnBranches as $returnBranch)
                                            <p>
                                                <strong>{{ $returnBranch->name }}</strong>:
                                                {{ implode(', ', array_filter([$returnBranch->street_address, $returnBranch->ward, $returnBranch->province])) }}
                                                @if ($returnBranch->phone)
                                                    · ĐT: {{ $returnBranch->phone }}
                                                @endif
                                            </p>
                                        @endforeach
                                    </div>
                                @endif
                                <form action="{{ route('orders.returns.tracking', [$sourceOrder->order_code, $returnRequest->id]) }}" method="POST" class="flex flex-wrap items-center gap-2 pt-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="text"
                                           name="customer_tracking_code"
                                           value="{{ old('customer_tracking_code', $returnRequest->customer_tracking_code) }}"
                                           placeholder="Nhập mã vận đơn gửi trả (VD: GHN123456)..."
                                           minlength="3"
                                           maxlength="100"
                                           required
                                           class="flex-1 min-w-[200px] !min-h-[38px] !h-[38px] !py-1.5 !px-3 !rounded-xl !text-xs border-slate-300 bg-white font-mono">
                                    <button type="submit" class="inline-flex h-[38px] items-center justify-center rounded-xl bg-blue-600 px-4 text-xs font-bold !text-white hover:bg-blue-700 transition cursor-pointer">
                                        Lưu mã vận đơn
                                    </button>
                                </form>
                            </div>
                        @endif

                        @if ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_REFUNDED)
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-800">
                                Đã hoàn {{ number_format((float) $returnRequest->refund_amount, 0, ',', '.') }} ₫
                                @if ((float) $returnRequest->refund_shipping_fee > 0)
                                    (gồm {{ number_format((float) $returnRequest->refund_shipping_fee, 0, ',', '.') }} ₫ phí ship)
                                @endif
                                @if ($returnRequest->refund_reference)
                                    · Mã giao dịch {{ $returnRequest->refund_reference }}
                                @endif
                                @if ($returnRequest->refund_proof_photo)
                                    · <a class="underline font-bold text-emerald-900 hover:text-emerald-700" href="{{ route('orders.returns.refund-proof', [$sourceOrder->order_code, $returnRequest->id]) }}" target="_blank" rel="noopener">Xem ảnh xác nhận thanh toán</a>
                                @endif
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <a class="button button-secondary text-xs" href="{{ route('orders.show', $sourceOrder->order_code) }}">Chi tiết đơn hàng</a>
                                <a class="button button-secondary text-xs" href="{{ route('orders.returns.receipt', [$sourceOrder->order_code, $returnRequest->id]) }}">Tải phiếu PDF</a>
                            </div>
                            @if ($returnRequest->status === \App\Models\OrderReturnRequest::STATUS_REQUESTED)
                                <form action="{{ route('orders.returns.cancel', [$sourceOrder->order_code, $returnRequest->id]) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="inline-flex h-[36px] items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-3.5 text-xs font-bold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                        Hủy yêu cầu trả hàng
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-6">{{ $returnRequests->links() }}</div>
        @endif
    </div>
</div>
@endsection
