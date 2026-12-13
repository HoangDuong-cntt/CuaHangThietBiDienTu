@extends('layouts.client')

@section('title', $product->name . ' Like New (Chọn từng chiếc IMEI) - D&D.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    <!-- Breadcrumb -->
    <nav class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
        <a href="{{ route('home') }}" class="hover:text-blue-600">Trang chủ</a>
        <span>/</span>
        <a href="{{ route('like-new.index') }}" class="hover:text-blue-600 font-semibold">Máy cũ Like New</a>
        <span>/</span>
        <span class="text-slate-900 font-bold">{{ $product->name }}</span>
    </nav>

    <!-- Flash alerts -->
    @if(session('success'))
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3.5 text-xs sm:text-sm text-emerald-900 font-semibold flex items-start gap-2.5">
            <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3.5 text-xs sm:text-sm text-rose-800 space-y-1">
            <p class="font-bold">Vui lòng kiểm tra lại thông tin:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($availableUnits->isNotEmpty())
        <div x-data="{
                units: @js($unitsPayload),
                packages: @js($packagesPayload),
                branches: @js($branches->map(fn ($b) => ['id' => $b->id, 'name' => $b->name, 'province' => $b->province, 'full_address' => $b->full_address])->values()),
                selectedUnitId: {{ (int) ($initialUnit?->id ?? $availableUnits->first()->id) }},
                selectedImageIndex: 0,
                selectedPackageId: {{ (int) ($packagesPayload[0]['id'] ?? 0) }},
                transferOpen: false,
                transferRouteTemplate: @js(route('like-new.transfer-request', ['unit' => '__UNIT__'])),
                get activeUnit() {
                    return this.units.find(u => u.id === this.selectedUnitId) || this.units[0];
                },
                get activePackage() {
                    return this.packages.find(p => p.id === this.selectedPackageId) || null;
                },
                get totalPrice() {
                    return Number(this.activeUnit?.selling_price || 0) + Number(this.activePackage?.price || 0);
                },
                get totalWarrantyMonths() {
                    return Number(this.activeUnit?.warranty_months || 0) + Number(this.activePackage?.extra_months || 0);
                },
                get otherBranches() {
                    return this.branches.filter(b => b.id !== this.activeUnit?.branch_id);
                },
                get transferActionUrl() {
                    return this.transferRouteTemplate.replace('__UNIT__', String(this.activeUnit?.id || ''));
                },
                selectUnit(id) {
                    this.selectedUnitId = id;
                    this.selectedImageIndex = 0;
                },
                formatVnd(v) {
                    return new Intl.NumberFormat('vi-VN').format(Math.max(0, Math.round(Number(v || 0)))) + ' ₫';
                }
             }"
             class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">

            <!-- LEFT COLUMN: Real Photos Gallery & 8-Point QC Report -->
            <div class="lg:col-span-6 space-y-5 lg:sticky lg:top-24">
                <!-- Gallery Card -->
                <div class="rounded-3xl bg-white border border-slate-200/90 p-4 sm:p-5 shadow-2xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 font-bold">
                            <i class="fa-solid fa-camera"></i>
                            <span>Ảnh chụp thực tế của chiếc máy này</span>
                        </span>
                        <span class="font-mono text-[11px] font-bold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-full"
                              x-text="'IMEI: ' + activeUnit.masked_imei"></span>
                    </div>

                    <div class="relative aspect-[4/3] rounded-2xl bg-slate-50 border border-slate-100 overflow-hidden flex items-center justify-center">
                        <img :src="activeUnit.gallery[selectedImageIndex]?.url || '/images/placeholder.svg'"
                             :alt="activeUnit.gallery[selectedImageIndex]?.caption || @js($product->name)"
                             class="w-full h-full object-contain p-4"
                             onerror="this.src='/images/placeholder.svg'">
                        <span class="absolute bottom-3 left-3 px-3 py-1 rounded-full bg-slate-900/75 text-white text-[11px] font-semibold"
                              x-text="activeUnit.gallery[selectedImageIndex]?.caption || 'Ảnh thực tế'"></span>
                    </div>

                    <div class="flex items-center gap-2.5 overflow-x-auto pb-1">
                        <template x-for="(img, idx) in activeUnit.gallery" :key="idx">
                            <button type="button"
                                    @click="selectedImageIndex = idx"
                                    :class="selectedImageIndex === idx ? 'border-blue-600 ring-2 ring-blue-600/20' : 'border-slate-200 hover:border-slate-300'"
                                    class="w-16 h-16 rounded-xl border bg-slate-50 overflow-hidden shrink-0 cursor-pointer transition-all">
                                <img :src="img.url" :alt="img.caption" class="w-full h-full object-cover" onerror="this.src='/images/placeholder.svg'">
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Unit Appearance Notes & Accessories -->
                <div class="rounded-3xl bg-white border border-slate-200/90 p-5 shadow-2xs space-y-3 text-xs">
                    <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-magnifying-glass text-blue-600"></i>
                        <span>Mô tả ngoại hình &amp; phụ kiện riêng của máy</span>
                    </h2>
                    <p class="text-slate-700 leading-relaxed" x-text="activeUnit.appearance_notes"></p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-2 border-t border-slate-100">
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Pin thực tế</p>
                            <p class="text-sm font-extrabold text-emerald-700 mt-0.5" x-text="activeUnit.battery_health_percent + '%'"></p>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Số lần sạc</p>
                            <p class="text-sm font-extrabold text-slate-900 mt-0.5" x-text="activeUnit.charge_cycles !== null ? activeUnit.charge_cycles + ' lần' : 'Chưa ghi nhận'"></p>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Xuất xứ</p>
                            <p class="text-sm font-extrabold text-slate-900 mt-0.5 font-mono" x-text="activeUnit.origin_market"></p>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Ngoại hình</p>
                            <p class="text-xs font-extrabold text-blue-700 mt-1" x-text="activeUnit.grade_label"></p>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-600 pt-1">
                        <i class="fa-solid fa-box-open text-slate-400 mr-1.5"></i>
                        <strong>Phụ kiện đi kèm:</strong> <span x-text="activeUnit.accessories_included"></span>
                    </p>
                </div>

                <!-- 8-Point QC Report Card -->
                <div class="rounded-3xl bg-white border border-slate-200/90 p-5 shadow-2xs space-y-3.5 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-clipboard-check text-emerald-600"></i>
                            <span>Phiếu kiểm định kỹ thuật QC</span>
                        </h2>
                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[11px]"
                              x-text="'Đạt ' + activeUnit.qc_passed_count + '/' + activeUnit.qc_total_count + ' hạng mục'"></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <template x-for="item in activeUnit.qc_checklist" :key="item.key">
                            <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl border"
                                 :class="item.passed ? 'bg-emerald-50/40 border-emerald-200/70' : 'bg-rose-50/40 border-rose-200'">
                                <span class="font-semibold text-slate-800" x-text="item.label"></span>
                                <span class="shrink-0 font-bold text-[11px]"
                                      :class="item.passed ? 'text-emerald-700' : 'text-rose-600'">
                                    <i :class="item.passed ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-xmark'" class="mr-0.5"></i>
                                    <span x-text="item.passed ? 'Đạt' : 'Lưu ý'"></span>
                                </span>
                            </div>
                        </template>
                    </div>

                    <template x-if="activeUnit.qc_note">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-700">
                            <p class="font-bold text-slate-900">Nhận xét kỹ thuật viên<span x-show="activeUnit.qc_inspected_at" x-text="' (' + activeUnit.qc_inspected_at + ')'"></span>:</p>
                            <p class="mt-0.5 leading-relaxed" x-text="activeUnit.qc_note"></p>
                        </div>
                    </template>
                </div>
            </div>

            <!-- RIGHT COLUMN: IMEI Selector, Warranty Packages & Purchase Actions -->
            <div class="lg:col-span-6 space-y-5">
                <div class="rounded-3xl bg-white border border-slate-200/90 p-5 sm:p-6 shadow-2xs space-y-5">
                    <!-- Title & Brand -->
                    <div class="space-y-2 border-b border-slate-100 pb-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-full bg-slate-900 text-white text-[10px] font-extrabold uppercase tracking-wider">
                                Máy cũ Like New · {{ $availableUnits->count() }} chiếc sẵn kho
                            </span>
                            <a href="{{ route('products.show', $product->slug) }}" class="text-xs font-bold text-blue-600 hover:underline">
                                Xem bản máy mới 100% &rarr;
                            </a>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $product->name }}</h1>
                        <div class="flex flex-wrap items-baseline gap-3 pt-1">
                            <span class="text-3xl font-black text-blue-600 tabular-nums" x-text="formatVnd(totalPrice)"></span>
                            <template x-if="activeUnit.compare_at_price > activeUnit.selling_price">
                                <span class="text-sm text-slate-400 line-through tabular-nums" x-text="formatVnd(activeUnit.compare_at_price)"></span>
                            </template>
                            <template x-if="activeUnit.discount_percent">
                                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-600 border border-rose-200 text-xs font-extrabold"
                                      x-text="'Tiết kiệm ' + activeUnit.discount_percent + '%'"></span>
                            </template>
                        </div>
                        <p class="text-xs text-slate-500">
                            Đang chọn: <strong class="text-slate-800" x-text="activeUnit.color_name + (activeUnit.storage ? ' · ' + activeUnit.storage : '')"></strong>
                            · <span x-text="activeUnit.grade_label"></span>
                            · Pin <strong class="text-emerald-700" x-text="activeUnit.battery_health_percent + '%'"></strong>
                            · Bảo hành điện tử <strong class="text-blue-700" x-text="totalWarrantyMonths + ' tháng'"></strong> theo IMEI
                        </p>
                    </div>

                    <!-- STEP 1: Pick Specific IMEI Unit -->
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-900">1. Chọn chiếc máy cụ thể (theo từng IMEI)</h2>
                            <span class="text-[11px] text-slate-500">Bấm vào từng máy để xem ảnh &amp; QC riêng</span>
                        </div>

                        <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                            <template x-for="u in units" :key="u.id">
                                <button type="button"
                                        @click="selectUnit(u.id)"
                                        :class="selectedUnitId === u.id ? 'border-blue-600 bg-blue-50/60 ring-1 ring-blue-600/20' : 'border-slate-200 bg-white hover:border-slate-300'"
                                        class="w-full text-left p-3 rounded-2xl border transition-all cursor-pointer flex items-center justify-between gap-3">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="text-xs font-extrabold text-slate-900"
                                                  x-text="u.color_name + (u.storage ? ' · ' + u.storage : '')"></span>
                                            <span class="px-2 py-0.5 rounded-full bg-slate-900 text-white text-[10px] font-bold"
                                                  x-text="u.grade_label"></span>
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold"
                                                  x-text="'Pin ' + u.battery_health_percent + '%'"></span>
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[10px] font-bold"
                                                  x-text="u.origin_market"></span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 truncate">
                                            <span class="font-mono" x-text="'IMEI ' + u.masked_imei"></span>
                                            <span> · </span>
                                            <i class="fa-solid fa-location-dot text-slate-400"></i>
                                            <span x-text="u.branch_name"></span>
                                        </p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="text-sm font-black text-blue-600 tabular-nums" x-text="formatVnd(u.selling_price)"></p>
                                        <span class="text-[10px] font-semibold text-emerald-700" x-show="selectedUnitId === u.id">Đang chọn</span>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Branch Info & Inter-Branch Transfer CTA -->
                    <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div>
                            <p class="text-[10px] font-bold uppercase text-slate-400">Chi nhánh đang lưu giữ chiếc máy này</p>
                            <p class="font-extrabold text-slate-900 mt-0.5">
                                <i class="fa-solid fa-store text-blue-600 mr-1"></i>
                                <span x-text="activeUnit.branch_name"></span>
                            </p>
                            <p class="text-[11px] text-slate-500" x-text="activeUnit.branch_address"></p>
                        </div>
                        <button type="button"
                                x-show="otherBranches.length > 0"
                                @click="transferOpen = true"
                                class="shrink-0 px-3 py-2 rounded-xl bg-white hover:bg-blue-50 text-blue-700 border border-blue-200 font-bold text-[11px] cursor-pointer transition-colors">
                            <i class="fa-solid fa-truck-arrow-right mr-1"></i>
                            Chuyển sang chi nhánh khác
                        </button>
                    </div>

                    <!-- STEP 2: Extended Warranty Packages -->
                    @if(! empty($packagesPayload))
                        <div class="space-y-2.5">
                            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-900">2. Chọn gói bảo hành bảo vệ máy</h2>
                            <div class="grid grid-cols-1 gap-2">
                                <template x-for="pkg in packages" :key="pkg.id">
                                    <label :class="selectedPackageId === pkg.id ? 'border-blue-600 bg-blue-50/50 ring-1 ring-blue-600/20' : 'border-slate-200 hover:border-slate-300 bg-white'"
                                           class="flex items-start justify-between gap-3 p-3 rounded-2xl border cursor-pointer transition-all text-xs">
                                        <div class="flex items-start gap-2.5">
                                            <input type="radio" name="warranty_pkg_selector"
                                                   :value="pkg.id"
                                                   @change="selectedPackageId = pkg.id"
                                                   :checked="selectedPackageId === pkg.id"
                                                   class="mt-0.5 text-blue-600">
                                            <div>
                                                <p class="font-extrabold text-slate-900" x-text="pkg.name"></p>
                                                <p class="text-[11px] text-slate-500 mt-0.5" x-text="pkg.description"></p>
                                            </div>
                                        </div>
                                        <span class="font-extrabold shrink-0 tabular-nums"
                                              :class="pkg.price === 0 ? 'text-emerald-600' : 'text-slate-900'"
                                              x-text="pkg.price === 0 ? 'Miễn phí' : '+' + formatVnd(pkg.price)"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    @endif

                    <!-- STEP 3: Purchase & Hold Actions -->
                    <div class="space-y-2.5 pt-2">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <!-- Buy Now (Delivery / Installment / Online) -->
                            <form method="POST" action="{{ route('cart.add') }}">
                                @csrf
                                <input type="hidden" name="variant_id" :value="activeUnit.variant_id">
                                <input type="hidden" name="used_device_unit_id" :value="activeUnit.id">
                                <input type="hidden" name="warranty_package_id" :value="selectedPackageId || ''">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="buy_now" value="1">
                                <input type="hidden" name="fulfillment" value="delivery">
                                <button type="submit"
                                        class="w-full py-3.5 px-4 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-sm shadow-sm transition-colors cursor-pointer">
                                    <span class="block">MUA NGAY CHIẾC NÀY</span>
                                    <span class="block text-[11px] font-medium text-blue-100">Giao tận nơi · COD · VNPay · Trả góp 0%</span>
                                </button>
                            </form>

                            <!-- Hold / Pickup at Branch -->
                            <form method="POST" action="{{ route('cart.add') }}">
                                @csrf
                                <input type="hidden" name="variant_id" :value="activeUnit.variant_id">
                                <input type="hidden" name="used_device_unit_id" :value="activeUnit.id">
                                <input type="hidden" name="warranty_package_id" :value="selectedPackageId || ''">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="buy_now" value="1">
                                <input type="hidden" name="fulfillment" value="store_pickup">
                                <input type="hidden" name="branch_id" :value="activeUnit.branch_id">
                                <button type="submit"
                                        class="w-full py-3.5 px-4 rounded-2xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-sm shadow-sm transition-colors cursor-pointer">
                                    <span class="block">ĐẶT GIỮ TẠI CỬA HÀNG</span>
                                    <span class="block text-[11px] font-medium text-slate-300">Khóa IMEI 15 phút · Miễn phí vận chuyển</span>
                                </button>
                            </form>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <!-- Add to Cart -->
                            <form method="POST" action="{{ route('cart.add') }}">
                                @csrf
                                <input type="hidden" name="variant_id" :value="activeUnit.variant_id">
                                <input type="hidden" name="used_device_unit_id" :value="activeUnit.id">
                                <input type="hidden" name="warranty_package_id" :value="selectedPackageId || ''">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit"
                                        class="w-full py-2.5 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-800 border border-slate-200 font-bold text-xs transition-colors cursor-pointer">
                                    <i class="fa-solid fa-cart-plus mr-1.5 text-blue-600"></i>Thêm vào giỏ hàng
                                </button>
                            </form>

                            <!-- Trade-In CTA -->
                            <a href="{{ route('trade-in.index', ['target_product_id' => $product->id]) }}"
                               class="w-full py-2.5 px-4 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-xs transition-colors flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-arrows-rotate"></i>
                                <span>Ước tính Thu cũ lên đời</span>
                            </a>
                        </div>

                        <p class="text-[11px] text-slate-500 text-center pt-1">
                            <i class="fa-solid fa-shield-halved text-emerald-600 mr-1"></i>
                            Hệ thống tự động khóa IMEI 15 phút khi đặt hàng để chống trùng đơn và tự kích hoạt bảo hành điện tử theo IMEI khi giao thành công.
                        </p>
                    </div>
                </div>
            </div>

            <!-- MODAL: YÊU CẦU ĐIỀU CHUYỂN CHIẾC IMEI SANG CHI NHÁNH KHÁC -->
            <div x-show="transferOpen" x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
                <div @click.outside="transferOpen = false"
                     class="w-full max-w-lg rounded-3xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Đặt cọc điều chuyển máy về chi nhánh gần bạn</h3>
                            <p class="text-xs text-slate-500" x-text="'Từ ' + activeUnit.branch_name + ' · IMEI ' + activeUnit.masked_imei"></p>
                        </div>
                        <button type="button" @click="transferOpen = false" class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer">
                            <i class="fa-solid fa-xmark text-lg"></i>
                        </button>
                    </div>

                    <form method="POST" :action="transferActionUrl" class="p-5 space-y-4 text-xs">
                        @csrf
                        <div class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 space-y-1">
                            <p class="font-bold"><i class="fa-solid fa-circle-info mr-1"></i>Chính sách điều chuyển liên chi nhánh:</p>
                            <p>Đặt cọc giữ máy <strong>500.000 ₫</strong> (trừ thẳng vào giá mua hoặc hoàn 100% nếu máy không đúng mô tả QC). Thời gian chuyển dự kiến <strong>2 ngày</strong>.</p>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Chi nhánh bạn muốn nhận máy *</label>
                            <select name="to_branch_id" required class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200">
                                <template x-for="b in otherBranches" :key="b.id">
                                    <option :value="b.id" x-text="b.name + ' (' + b.province + ')'"></option>
                                </template>
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Họ tên của bạn *</label>
                                <input type="text" name="customer_name" required value="{{ old('customer_name', auth()->user()?->name) }}"
                                       placeholder="VD: Nguyễn Văn A"
                                       class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Số điện thoại *</label>
                                <input type="text" name="customer_phone" required value="{{ old('customer_phone', auth()->user()?->phone) }}"
                                       placeholder="VD: 0912345678"
                                       class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Ghi chú thêm (nếu có)</label>
                            <textarea name="note" rows="2" placeholder="VD: Mình ghé xem máy buổi chiều sau 17h..."
                                      class="w-full p-3 rounded-xl border border-slate-200 text-xs"></textarea>
                        </div>

                        <div class="pt-2 flex items-center justify-end gap-2">
                            <button type="button" @click="transferOpen = false"
                                    class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50 cursor-pointer">
                                Hủy
                            </button>
                            <button type="submit"
                                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">
                                Xác nhận đặt cọc điều chuyển
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @else
        <!-- OUT OF STOCK STATE (HTTP 200 — KHÔNG BAO GIỜ 404) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 space-y-4">
                <div class="flex items-start gap-4">
                    <div class="w-20 h-20 rounded-2xl bg-slate-50 border border-slate-200 overflow-hidden shrink-0">
                        <img src="{{ $product->images->first()?->image_url ?? '/images/placeholder.svg' }}"
                             alt="{{ $product->name }}" class="w-full h-full object-contain p-2"
                             onerror="this.src='/images/placeholder.svg'">
                    </div>
                    <div class="space-y-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold">
                            <i class="fa-regular fa-bell"></i>Tạm hết máy Like New đạt chuẩn QC
                        </span>
                        <h1 class="text-2xl font-black text-slate-900">{{ $product->name }} (Like New)</h1>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Toàn bộ các máy <strong>{{ $product->name }}</strong> Like New vừa có khách đặt mua hết. Để lại thông tin bên cạnh — ngay khi kỹ thuật viên kiểm định xong máy mới về kho, D&amp;D sẽ báo bạn đầu tiên!
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2">
                    <a href="{{ route('products.show', $product->slug) }}"
                       class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold">
                        Xem bản máy mới 100% của dòng này &rarr;
                    </a>
                    <a href="{{ route('like-new.index') }}"
                       class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold">
                        Xem tất cả máy Like New đang sẵn kho
                    </a>
                </div>
            </div>

            <!-- Back-in-Stock Alert Form -->
            <form method="POST" action="{{ route('like-new.stock-alert', $product) }}"
                  class="lg:col-span-5 rounded-3xl bg-white border border-blue-200 shadow-sm p-6 space-y-3.5 text-xs">
                @csrf
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Đăng ký nhận tin khi máy về kho</h2>
                    <p class="text-slate-500 mt-0.5">Nhận thông báo ưu tiên ngay khi có chiếc {{ $product->name }} Like New mới đạt QC 8/8.</p>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Email nhận thông báo *</label>
                    <input type="email" name="email" required value="{{ old('email', auth()->user()?->email) }}"
                           placeholder="VD: khachhang@gmail.com"
                           class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Số điện thoại (tùy chọn)</label>
                    <input type="text" name="phone" value="{{ old('phone', auth()->user()?->phone) }}"
                           placeholder="VD: 0912345678"
                           class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Ngoại hình mong muốn</label>
                        <select name="preferred_grade" class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs w-full border-slate-200">
                            <option value="">Bất kỳ</option>
                            @foreach(\App\Models\UsedDeviceUnit::GRADE_LABELS as $gKey => $gLabel)
                                <option value="{{ $gKey }}">{{ $gLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Pin tối thiểu (%)</label>
                        <input type="number" name="min_battery_health" value="90" min="75" max="100"
                               class="!min-h-[40px] !h-[40px] !py-1.5 !px-3 !rounded-xl !text-xs font-mono">
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold cursor-pointer">
                    <i class="fa-regular fa-bell mr-1.5"></i>Đăng ký nhận thông báo ngay
                </button>
            </form>
        </div>
    @endif

    <!-- Suggested Available Like New Units -->
    @if($suggestedUnits->isNotEmpty())
        <section class="pt-6 border-t border-slate-200 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-extrabold text-slate-900">Máy Like New tương đương đang sẵn kho</h2>
                <a href="{{ route('like-new.index') }}" class="text-xs font-bold text-blue-600 hover:underline">Xem tất cả &rarr;</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($suggestedUnits as $sUnit)
                    <a href="{{ route('like-new.show', ['slug' => $sUnit->product->slug, 'unit' => $sUnit->id]) }}"
                       class="group rounded-2xl bg-white border border-slate-200 hover:border-blue-400 p-3.5 transition-all flex flex-col justify-between space-y-3">
                        <div class="aspect-[4/3] rounded-xl bg-slate-50 overflow-hidden flex items-center justify-center">
                            <img src="{{ $sUnit->primaryImageUrl() }}" alt="{{ $sUnit->product->name }}"
                                 class="w-full h-full object-contain p-3 group-hover:scale-105 transition-transform"
                                 onerror="this.src='/images/placeholder.svg'">
                        </div>
                        <div class="space-y-1">
                            <div class="flex items-center gap-1.5 text-[10px]">
                                <span class="px-2 py-0.5 rounded-full bg-slate-900 text-white font-bold">{{ $sUnit->gradeLabel() }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">Pin {{ $sUnit->battery_health_percent }}%</span>
                            </div>
                            <p class="text-xs font-extrabold text-slate-900 group-hover:text-blue-600 line-clamp-2">{{ $sUnit->product->name }}</p>
                            <p class="text-sm font-black text-blue-600 tabular-nums">{{ number_format((float) $sUnit->selling_price, 0, ',', '.') }} ₫</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
