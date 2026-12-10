@extends('layouts.client')

@section('title', 'Thu Cũ Đổi Mới — Định Giá Nhanh & Trợ Giá Lên Đời | D&D Store')

@section('content')
<div class="bg-slate-50 min-h-screen py-8"
     x-data="tradeInWizard({
        devices: @js($devicesPayload),
        conditionProfiles: @js($conditionProfiles),
        initialTargetProducts: @js($initialTargetProducts),
        preselectedProduct: @js($preselectedProduct),
        customerDevices: @js($customerDevices),
        estimateUrl: '{{ route('trade-in.estimate') }}',
        productSearchUrl: '{{ route('trade-in.products.search') }}',
        csrfToken: '{{ csrf_token() }}',
        oldTradeInDeviceId: @js(old('trade_in_device_id')),
        oldCustomDeviceName: @js(old('custom_device_name', '')),
        oldTradeMode: @js(old('trade_mode', 'upgrade')),
        oldPower: @js(old('condition.power', 'perfect')),
        oldScreen: @js(old('condition.screen', 'perfect')),
        oldBody: @js(old('condition.body', 'perfect')),
        oldAccessories: @js(old('condition.accessories', 'device_only')),
        oldNoLock: {{ old('condition.no_lock', '1') ? 'true' : 'false' }}
     })">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- Hero Banner -->
        <section class="rounded-3xl bg-gradient-to-br from-slate-950 via-slate-900 to-blue-950 text-white p-6 md:p-8 shadow-lg border border-slate-800 relative overflow-hidden">
            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2.5 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-500/20 border border-blue-400/30 text-blue-200 text-xs font-bold">
                        <i class="fa-solid fa-arrows-rotate"></i>
                        <span>THU CŨ ĐỔI MỚI — ĐỊNH GIÁ ONLINE TRONG 30 GIÂY</span>
                    </div>
                    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight">
                        Lên đời máy mới, trợ giá thu cũ đến <span class="text-amber-400">3.000.000 đ</span>
                    </h1>
                    <p class="text-sm text-slate-300 leading-relaxed">
                        Chọn thiết bị cũ của bạn để nhận báo giá ước tính ngay lập tức. Mang máy tới chi nhánh D&amp;D gần nhất để kỹ thuật viên kiểm tra trong 5 phút và trừ thẳng vào đơn máy mới hoặc nhận Voucher giảm giá 1 lần.
                    </p>
                </div>

                <!-- Quick Lookup Box -->
                <div class="w-full lg:w-96 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 p-4 shrink-0">
                    <p class="text-xs font-bold text-white mb-2.5 flex items-center gap-1.5">
                        <i class="fa-solid fa-magnifying-glass text-blue-300"></i>
                        <span>Tra cứu phiếu thu cũ đã gửi</span>
                    </p>
                    <form action="{{ route('trade-in.index') }}" method="GET" class="space-y-2">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <input type="text" name="lookup_code" value="{{ $lookupCode }}"
                                   placeholder="Mã phiếu (TI-...)"
                                   class="h-9 px-3 rounded-lg bg-slate-900/80 border border-slate-700 text-xs text-white placeholder-slate-400 focus:border-blue-400 focus:outline-none">
                            <input type="text" name="lookup_phone" value="{{ $lookupPhone }}"
                                   placeholder="Số điện thoại"
                                   class="h-9 px-3 rounded-lg bg-slate-900/80 border border-slate-700 text-xs text-white placeholder-slate-400 focus:border-blue-400 focus:outline-none">
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            @auth
                                <a href="{{ route('customer.trade-in.index') }}" class="text-[11px] text-blue-300 hover:text-white font-semibold underline">
                                    Xem phiếu của tôi →
                                </a>
                            @else
                                <span class="text-[11px] text-slate-400">Dành cho cả khách vãng lai</span>
                            @endauth
                            <button type="submit"
                                    class="h-8 px-3.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold cursor-pointer">
                                Tra cứu
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <!-- Flash Messages -->
        @if(session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3 text-sm font-medium flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-2xl border border-rose-200 bg-rose-50 text-rose-800 px-4 py-3 text-sm font-medium flex items-center gap-2.5">
                <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 text-rose-800 px-4 py-3 text-xs space-y-1">
                <p class="font-bold">Vui lòng kiểm tra lại thông tin:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Lookup Result Card -->
        @if($lookupCode !== '' && $lookupPhone !== '')
            <section class="rounded-2xl bg-white border border-blue-200 shadow-xs p-5">
                @if($lookupResult)
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-extrabold px-2.5 py-1 rounded-lg bg-slate-900 text-white">{{ $lookupResult->request_code }}</span>
                                <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                                    {{ $lookupResult->statusLabel() }}
                                </span>
                                <span class="text-xs text-slate-500">{{ $lookupResult->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                            <p class="text-sm font-bold text-slate-900">
                                Thiết bị thu cũ: {{ $lookupResult->deviceDisplayName() }}
                                @if($lookupResult->targetProduct)
                                    <span class="text-slate-400 font-normal">→ Lên đời</span>
                                    <span class="text-blue-700">{{ $lookupResult->targetProduct->name }}</span>
                                @endif
                            </p>
                            <p class="text-xs text-slate-600">
                                Ước tính: <strong>{{ number_format((float) $lookupResult->estimated_total, 0, ',', '.') }} đ</strong>
                                @if($lookupResult->final_total !== null)
                                    • Giá chốt thẩm định: <strong class="text-emerald-700">{{ number_format((float) $lookupResult->final_total, 0, ',', '.') }} đ</strong>
                                @endif
                                @if($lookupResult->branch)
                                    • Chi nhánh: <strong>{{ $lookupResult->branch->name }}</strong>
                                @endif
                            </p>
                        </div>

                        @if($lookupResult->issuedCoupon)
                            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-right shrink-0 space-y-1.5">
                                <p class="text-[11px] text-emerald-700 font-semibold">Mã Voucher giảm giá 1 lần ({{ number_format((float) $lookupResult->issuedCoupon->discount_value, 0, ',', '.') }} đ)</p>
                                <div class="flex items-center justify-end gap-2">
                                    <code class="font-mono text-base font-extrabold text-emerald-900 tracking-wider">{{ $lookupResult->issuedCoupon->code }}</code>
                                    <button type="button"
                                            onclick="navigator.clipboard?.writeText('{{ $lookupResult->issuedCoupon->code }}'); this.textContent='Đã chép!';"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                                        Sao chép
                                    </button>
                                </div>
                                <a href="{{ $lookupResult->targetProduct ? route('products.show', $lookupResult->targetProduct->slug) : route('shop.index') }}"
                                   class="inline-block text-[11px] font-bold text-blue-700 hover:underline">
                                    Dùng mã mua máy ngay →
                                </a>
                            </div>
                        @endif
                    </div>
                @else
                    <p class="text-sm text-rose-600 font-semibold">
                        Không tìm thấy phiếu thu cũ khớp với mã <code>{{ $lookupCode }}</code> và SĐT <code>{{ $lookupPhone }}</code>.
                    </p>
                @endif
            </section>
        @endif

        <!-- Main Wizard Form -->
        <form action="{{ route('trade-in.store') }}" method="POST" enctype="multipart/form-data"
              class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            @csrf

            <input type="hidden" name="trade_in_device_id" :value="selectedDeviceId || ''">
            <input type="hidden" name="device_profile" :value="activeProfile">
            <input type="hidden" name="customer_device_id" :value="selectedCustomerDeviceId || ''">
            <input type="hidden" name="target_product_id" :value="tradeMode === 'upgrade' && selectedProduct ? selectedProduct.id : ''">

            <!-- Left Column: 3 Steps -->
            <div class="lg:col-span-8 space-y-6">

                <!-- STEP 1: Old Device & Condition -->
                <section class="rounded-2xl bg-white border border-slate-200 shadow-xs p-5 md:p-6 space-y-5">
                    <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                        <span class="w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-extrabold flex items-center justify-center shrink-0">1</span>
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">Chọn thiết bị cũ &amp; đánh giá tình trạng</h2>
                            <p class="text-xs text-slate-500">Chọn dòng máy bạn đang dùng để hệ thống tính mức thu mua dự kiến.</p>
                        </div>
                    </div>

                    <!-- Quick pick from user's purchased devices -->
                    @if(count($customerDevices) > 0)
                        <div class="rounded-xl bg-blue-50/70 border border-blue-200 p-3.5 space-y-2">
                            <p class="text-xs font-bold text-blue-900 flex items-center gap-1.5">
                                <i class="fa-solid fa-laptop-mobile text-blue-600"></i>
                                <span>Chọn nhanh từ thiết bị bạn đã mua tại D&amp;D Store:</span>
                            </p>
                            <div class="flex flex-wrap gap-2">
                                @foreach($customerDevices as $cd)
                                    <button type="button"
                                            @click="pickCustomerDevice(@js($cd))"
                                            class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors cursor-pointer"
                                            :class="selectedCustomerDeviceId === {{ $cd['id'] }} ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-700 border-slate-200 hover:border-blue-400'">
                                        {{ $cd['label'] }}
                                        @if($cd['serial_imei'])
                                            <span class="font-mono text-[10px] opacity-80">· {{ $cd['serial_imei'] }}</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Category Filter + Device Search -->
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    @click="activeCategoryId = null"
                                    class="px-3 py-1.5 rounded-full text-xs font-bold border transition-colors cursor-pointer"
                                    :class="activeCategoryId === null ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">
                                Tất cả ({{ count($devicesPayload) }})
                            </button>
                            @foreach($categories as $cat)
                                <button type="button"
                                        @click="activeCategoryId = {{ $cat->id }}"
                                        class="px-3 py-1.5 rounded-full text-xs font-bold border transition-colors cursor-pointer"
                                        :class="activeCategoryId === {{ $cat->id }} ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">
                                    {{ $cat->name }}
                                </button>
                            @endforeach
                            <button type="button"
                                    @click="useCustomDevice()"
                                    class="ml-auto px-3 py-1.5 rounded-full text-xs font-bold border transition-colors cursor-pointer"
                                    :class="isCustomDevice ? 'bg-amber-500 text-white border-amber-500' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100'">
                                + Máy khác chưa có trong bảng giá
                            </button>
                        </div>

                        <template x-if="!isCustomDevice">
                            <div class="space-y-3">
                                <div class="relative">
                                    <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                                    <input type="text"
                                           x-model="deviceSearch"
                                           placeholder="Tìm nhanh dòng máy cũ (VD: iPhone 15 Pro Max, S24 Ultra, MacBook Air M2...)"
                                           class="h-10 w-full pl-9 pr-4 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:outline-none">
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 max-h-64 overflow-y-auto pr-1">
                                    <template x-for="dev in filteredDevices()" :key="dev.id">
                                        <button type="button"
                                                @click="selectDevice(dev)"
                                                class="p-3 rounded-xl border text-left transition-all cursor-pointer"
                                                :class="selectedDeviceId === dev.id ? 'border-blue-600 bg-blue-50/70 ring-1 ring-blue-600' : 'border-slate-200 bg-white hover:border-blue-300'">
                                            <p class="text-xs font-bold text-slate-900 leading-snug" x-text="dev.model_name"></p>
                                            <p class="text-[11px] text-slate-500 mt-0.5" x-text="dev.storage_variant || dev.brand_name"></p>
                                            <p class="text-xs font-extrabold text-blue-700 mt-1.5">
                                                Thu đến <span x-text="formatVnd(dev.max_trade_in_price)"></span>
                                            </p>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="isCustomDevice">
                            <div class="rounded-xl bg-amber-50/70 border border-amber-200 p-4 space-y-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-800 mb-1.5">Loại thiết bị của bạn</label>
                                    <div class="flex flex-wrap gap-2">
                                        <template x-for="[pKey, pObj] in Object.entries(conditionProfiles)" :key="pKey">
                                            <button type="button"
                                                    @click="setProfile(pKey)"
                                                    class="px-3 py-1.5 rounded-lg text-xs font-bold border cursor-pointer transition-colors"
                                                    :class="activeProfile === pKey ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-amber-300 hover:bg-amber-100'"
                                                    x-text="pObj.label.replace('Tiêu chuẩn ', '')"></button>
                                        </template>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-800 mb-1">Nhập tên &amp; cấu hình máy cũ của bạn *</label>
                                    <input type="text" name="custom_device_name" x-model="customDeviceName"
                                           placeholder="VD: iPhone 11 Pro 256GB / Laptop ThinkPad T14 Gen 2..."
                                           class="h-10 w-full px-3 rounded-lg border border-amber-300 bg-white text-xs focus:border-blue-500 focus:outline-none">
                                </div>
                                <p class="text-[11px] text-amber-800">
                                    Model ngoài bảng giá sẽ được kỹ thuật viên liên hệ báo giá trực tiếp sau khi bạn gửi phiếu.
                                </p>
                            </div>
                        </template>
                    </div>

                    <!-- Dynamic Condition Questionnaire per Device Type -->
                    <div class="pt-4 border-t border-slate-100 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-slate-900">Tình trạng thực tế của máy</h3>
                            <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-bold"
                                  x-text="currentProfile().label"></span>
                        </div>

                        <template x-for="field in ['power', 'screen', 'body', 'accessories']" :key="activeProfile + '-' + field">
                            <div class="space-y-2">
                                <p class="text-xs font-bold text-slate-700" x-text="currentProfile().questions[field].title"></p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <template x-for="[val, opt] in Object.entries(currentProfile().questions[field].options)" :key="val">
                                        <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition-colors"
                                               :class="condition[field] === val ? 'border-blue-600 bg-blue-50/70' : 'border-slate-200 hover:border-slate-300'">
                                            <input type="radio"
                                                   :name="'condition[' + field + ']'"
                                                   :value="val"
                                                   :checked="condition[field] === val"
                                                   @change="condition[field] = val; requestEstimate()"
                                                   class="mt-0.5 text-blue-600">
                                            <span class="text-xs text-slate-800 font-medium leading-snug" x-text="opt.label"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <div class="pt-2">
                            <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer"
                                   :class="condition.no_lock ? 'border-emerald-200 bg-emerald-50/60' : 'border-rose-300 bg-rose-50'">
                                <input type="hidden" name="condition[no_lock]" value="0">
                                <input type="checkbox" name="condition[no_lock]" value="1"
                                       x-model="condition.no_lock"
                                       @change="requestEstimate()"
                                       class="mt-0.5 rounded text-emerald-600">
                                <span class="text-xs font-semibold text-slate-800" x-text="currentProfile().lock_label"></span>
                            </label>
                        </div>
                    </div>
                </section>

                <!-- STEP 2: Upgrade vs Sell Only + Target Product Picker -->
                <section class="rounded-2xl bg-white border border-slate-200 shadow-xs p-5 md:p-6 space-y-5">
                    <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                        <span class="w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-extrabold flex items-center justify-center shrink-0">2</span>
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">Chọn hình thức thu cũ &amp; máy mới muốn lên đời</h2>
                            <p class="text-xs text-slate-500">Chọn lên đời máy mới để nhận thêm trợ giá trực tiếp.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="p-4 rounded-xl border cursor-pointer transition-all"
                               :class="tradeMode === 'upgrade' ? 'border-blue-600 bg-blue-50/70 ring-1 ring-blue-600' : 'border-slate-200 hover:border-slate-300'">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="trade_mode" value="upgrade" x-model="tradeMode" @change="requestEstimate()">
                                <span class="text-sm font-extrabold text-slate-900">Thu cũ lên đời máy mới</span>
                                <span class="ml-auto px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">+ TRỢ GIÁ</span>
                            </div>
                            <p class="text-xs text-slate-600 mt-1.5">Cộng thêm trợ giá lên đời vào giá thu máy cũ, trừ thẳng tiền khi mua máy mới.</p>
                        </label>

                        <label class="p-4 rounded-xl border cursor-pointer transition-all"
                               :class="tradeMode === 'sell_only' ? 'border-blue-600 bg-blue-50/70 ring-1 ring-blue-600' : 'border-slate-200 hover:border-slate-300'">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="trade_mode" value="sell_only" x-model="tradeMode" @change="requestEstimate()">
                                <span class="text-sm font-extrabold text-slate-900">Chỉ bán lại máy cũ</span>
                            </div>
                            <p class="text-xs text-slate-600 mt-1.5">Bán đứt thiết bị cũ cho cửa hàng (không áp dụng trợ giá lên đời).</p>
                        </label>
                    </div>

                    <!-- Target Product AJAX Picker -->
                    <div x-show="tradeMode === 'upgrade'" class="space-y-3 relative" @click.outside="productDropdownOpen = false">
                        <label class="block text-xs font-bold text-slate-700">Chọn sản phẩm mới bạn muốn lên đời</label>

                        <template x-if="selectedProduct">
                            <div class="flex items-center gap-3 p-3 rounded-xl border border-blue-200 bg-blue-50/60">
                                <img :src="selectedProduct.image_url || '/images/placeholder.svg'"
                                     :alt="selectedProduct.name"
                                     class="w-12 h-12 rounded-lg object-cover bg-white border border-slate-200 shrink-0"
                                     onerror="this.src='/images/placeholder.svg'">
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-bold text-slate-900 truncate" x-text="selectedProduct.name"></p>
                                    <p class="text-xs font-extrabold text-blue-700 mt-0.5" x-text="selectedProduct.price_formatted"></p>
                                </div>
                                <button type="button" @click="clearProduct()"
                                        class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-white cursor-pointer"
                                        title="Đổi sản phẩm khác">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                        </template>

                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                            <input type="text"
                                   x-model="productQuery"
                                   @focus="productDropdownOpen = true"
                                   @input="onProductQueryInput()"
                                   autocomplete="off"
                                   placeholder="Gõ tên hoặc mã SKU máy mới muốn lên đời..."
                                   class="h-10 w-full pl-9 pr-9 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:outline-none">
                            <i x-show="productSearching" class="fa-solid fa-spinner fa-spin text-blue-600 text-xs absolute right-3.5 top-1/2 -translate-y-1/2"></i>
                        </div>

                        <div x-show="productDropdownOpen" x-cloak
                             class="absolute left-0 right-0 mt-1 z-30 rounded-xl bg-white border border-slate-200 shadow-xl overflow-hidden">
                            <div class="max-h-60 overflow-y-auto divide-y divide-slate-100">
                                <template x-if="!productSearching && productResults.length === 0">
                                    <div class="p-4 text-center text-xs text-slate-400">Không tìm thấy sản phẩm phù hợp.</div>
                                </template>
                                <template x-for="p in productResults" :key="p.id">
                                    <button type="button"
                                            @click="selectProduct(p)"
                                            class="w-full px-3 py-2.5 flex items-center gap-3 text-left hover:bg-blue-50 cursor-pointer">
                                        <img :src="p.image_url || '/images/placeholder.svg'"
                                             class="w-10 h-10 rounded-lg object-cover border border-slate-200 shrink-0"
                                             onerror="this.src='/images/placeholder.svg'">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-semibold text-slate-900 truncate" x-text="p.name"></p>
                                            <p class="text-[11px] text-slate-500 flex items-center gap-2">
                                                <span class="font-mono text-[10px]" x-show="p.sku" x-text="p.sku"></span>
                                                <span class="font-bold text-blue-700" x-text="p.price_formatted"></span>
                                            </p>
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- STEP 3: Contact, Photos & Branch Appointment -->
                <section class="rounded-2xl bg-white border border-slate-200 shadow-xs p-5 md:p-6 space-y-4">
                    <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                        <span class="w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-extrabold flex items-center justify-center shrink-0">3</span>
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">Thông tin liên hệ &amp; đặt lịch thẩm định</h2>
                            <p class="text-xs text-slate-500">Hỗ trợ cả khách vãng lai không cần đăng nhập.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Họ và tên <span class="text-rose-500">*</span></label>
                            <input type="text" name="customer_name" required
                                   value="{{ old('customer_name', auth()->user()?->name) }}"
                                   placeholder="Nguyễn Văn A"
                                   class="h-10 w-full px-3 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại <span class="text-rose-500">*</span></label>
                            <input type="text" name="customer_phone" required
                                   value="{{ old('customer_phone', auth()->user()?->phone) }}"
                                   placeholder="09xxxxxxxx"
                                   class="h-10 w-full px-3 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Email (tùy chọn)</label>
                            <input type="email" name="customer_email"
                                   value="{{ old('customer_email', auth()->user()?->email) }}"
                                   placeholder="email@example.com"
                                   class="h-10 w-full px-3 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Serial / IMEI máy cũ (tùy chọn)</label>
                            <input type="text" name="device_serial_imei" x-model="deviceSerialImei"
                                   value="{{ old('device_serial_imei') }}"
                                   placeholder="Giúp tra cứu nhanh khi đến cửa hàng"
                                   class="h-10 w-full px-3 rounded-xl border border-slate-200 text-xs font-mono focus:border-blue-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Chi nhánh thẩm định</label>
                            <select name="branch_id" class="h-10 w-full px-3 rounded-xl border border-slate-200 text-xs bg-white">
                                <option value="">-- Tư vấn chọn chi nhánh sau --</option>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((string) old('branch_id') === (string) $branch->id)>
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Ngày dự kiến mang máy</label>
                            <input type="date" name="appointment_date"
                                   min="{{ now()->toDateString() }}"
                                   value="{{ old('appointment_date', now()->addDay()->toDateString()) }}"
                                   class="h-10 w-full px-3 rounded-xl border border-slate-200 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Khung giờ</label>
                            <select name="appointment_slot" class="h-10 w-full px-3 rounded-xl border border-slate-200 text-xs bg-white">
                                <option value="">-- Linh hoạt --</option>
                                @foreach($appointmentSlots as $slotKey => $slotLabel)
                                    <option value="{{ $slotKey }}" @selected(old('appointment_slot') === $slotKey)>{{ $slotLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Ảnh chụp thiết bị cũ (tối đa 4 ảnh, không bắt buộc)</label>
                        <input type="file" name="photos[]" accept="image/*" multiple
                               class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Ghi chú thêm</label>
                        <textarea name="customer_note" rows="2"
                                  placeholder="VD: Máy còn bảo hành Apple Care, muốn giữ lại củ sạc..."
                                  class="w-full p-3 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:outline-none">{{ old('customer_note') }}</textarea>
                    </div>
                </section>
            </div>

            <!-- Right Column: Sticky Live Quote Summary -->
            <aside class="lg:col-span-4 lg:sticky lg:top-24 space-y-4">
                <div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-mono uppercase tracking-wider text-blue-300">Báo giá dự kiến</p>
                            <h3 class="text-sm font-extrabold">Tóm tắt Thu cũ đổi mới</h3>
                        </div>
                        <i x-show="estimating" class="fa-solid fa-spinner fa-spin text-blue-400"></i>
                    </div>

                    <div class="p-5 space-y-4">
                        <!-- Selected old device -->
                        <div class="pb-3 border-b border-slate-100">
                            <p class="text-[11px] text-slate-500">Thiết bị thu cũ</p>
                            <p class="text-sm font-bold text-slate-900 mt-0.5"
                               x-text="isCustomDevice ? (customDeviceName || 'Chưa nhập tên máy') : (selectedDevice ? selectedDevice.label : 'Chưa chọn máy cũ')"></p>
                            <span x-show="quote.condition_grade_label"
                                  class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[11px] font-semibold"
                                  x-text="quote.condition_grade_label"></span>
                        </div>

                        <!-- Ineligible Alert -->
                        <template x-if="!quote.eligible">
                            <div class="rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-800 space-y-1">
                                <p class="font-bold flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-xmark text-rose-600"></i>
                                    <span>Chưa đủ điều kiện thu mua</span>
                                </p>
                                <p x-text="quote.rejection_reason"></p>
                            </div>
                        </template>

                        <!-- Manual quote notice -->
                        <template x-if="quote.eligible && quote.needs_manual_quote">
                            <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-900">
                                Model ngoài bảng giá sẽ được kỹ thuật viên thẩm định và báo giá trực tiếp qua điện thoại sau khi bạn gửi phiếu.
                            </div>
                        </template>

                        <!-- Breakdown -->
                        <template x-if="quote.eligible && !quote.needs_manual_quote">
                            <div class="space-y-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-600">Giá máy cũ ước tính</span>
                                    <span class="font-bold text-slate-900" x-text="formatVnd(quote.estimated_device_price)"></span>
                                </div>
                                <div class="flex items-center justify-between" x-show="tradeMode === 'upgrade'">
                                    <span class="text-slate-600">Trợ giá lên đời</span>
                                    <span x-show="selectedProduct" class="font-bold text-emerald-700">+ <span x-text="formatVnd(quote.estimated_bonus)"></span></span>
                                    <span x-show="!selectedProduct" class="text-[11px] font-semibold text-amber-700">Chọn máy mới ở Bước 2</span>
                                </div>
                                <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between text-sm">
                                    <span class="font-bold text-slate-900">Tổng giá trị thu cũ</span>
                                    <span class="font-extrabold text-blue-700" x-text="formatVnd(quote.estimated_total)"></span>
                                </div>

                                <template x-if="tradeMode === 'upgrade' && selectedProduct">
                                    <div class="mt-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="text-slate-600">Giá máy mới</span>
                                            <span class="font-bold text-slate-900" x-text="formatVnd(selectedProduct.price)"></span>
                                        </div>
                                        <div class="flex items-center justify-between text-sm pt-2 border-t border-slate-200">
                                            <span class="font-extrabold text-slate-900">Dự kiến bù thêm</span>
                                            <span class="font-extrabold text-rose-600 text-base" x-text="formatVnd(quote.estimated_pay_diff ?? 0)"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <button type="submit"
                                :disabled="!quote.eligible || (!selectedDeviceId && !customDeviceName.trim())"
                                class="w-full py-3.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-sm font-extrabold shadow-sm transition-colors cursor-pointer">
                            Gửi phiếu định giá &amp; Đặt lịch
                        </button>

                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            * Mức giá trên là ước tính sơ bộ. Giá thu mua chính thức sẽ được kỹ thuật viên xác nhận sau khi kiểm tra thực tế tại cửa hàng.
                        </p>
                    </div>
                </div>
            </aside>
        </form>
    </div>
</div>

<script>
function tradeInWizard(config) {
    const initialDevice = config.oldTradeInDeviceId
        ? config.devices.find(d => String(d.id) === String(config.oldTradeInDeviceId)) || null
        : (config.oldCustomDeviceName ? null : (config.devices[0] || null));

    return {
        devices: config.devices || [],
        conditionProfiles: config.conditionProfiles || {},
        activeProfile: initialDevice ? (initialDevice.profile || 'phone') : 'phone',
        activeCategoryId: null,
        deviceSearch: '',
        selectedDeviceId: initialDevice ? initialDevice.id : null,
        selectedDevice: initialDevice,
        isCustomDevice: Boolean(config.oldCustomDeviceName && !config.oldTradeInDeviceId),
        customDeviceName: config.oldCustomDeviceName || '',
        selectedCustomerDeviceId: null,
        deviceSerialImei: '',
        tradeMode: config.oldTradeMode || 'upgrade',
        condition: {
            power: config.oldPower || 'perfect',
            screen: config.oldScreen || 'perfect',
            body: config.oldBody || 'perfect',
            accessories: config.oldAccessories || 'device_only',
            no_lock: Boolean(config.oldNoLock),
        },
        selectedProduct: config.preselectedProduct || null,
        productQuery: '',
        productResults: config.initialTargetProducts || [],
        productDropdownOpen: false,
        productSearching: false,
        productSearchTimer: null,
        estimating: false,
        quote: {
            eligible: true,
            rejection_reason: null,
            needs_manual_quote: false,
            condition_grade_label: 'Loại 1 — Đẹp như mới',
            estimated_device_price: initialDevice ? initialDevice.max_trade_in_price : 0,
            estimated_bonus: 0,
            estimated_total: initialDevice ? initialDevice.max_trade_in_price : 0,
            estimated_pay_diff: null,
        },
        init() {
            this.requestEstimate();
        },
        filteredDevices() {
            const q = this.deviceSearch.trim().toLowerCase();
            return this.devices.filter(d => {
                if (this.activeCategoryId !== null && d.category_id !== this.activeCategoryId) {
                    return false;
                }
                if (!q) return true;
                return d.label.toLowerCase().includes(q) || d.brand_name.toLowerCase().includes(q);
            });
        },
        currentProfile() {
            return this.conditionProfiles[this.activeProfile] || this.conditionProfiles.phone;
        },
        setProfile(profileKey) {
            if (!this.conditionProfiles[profileKey]) return;
            this.activeProfile = profileKey;
            const questions = this.conditionProfiles[profileKey].questions;
            ['power', 'screen', 'body', 'accessories'].forEach(field => {
                if (!questions[field].options[this.condition[field]]) {
                    this.condition[field] = questions[field].default;
                }
            });
            this.requestEstimate();
        },
        selectDevice(dev) {
            this.isCustomDevice = false;
            this.selectedDeviceId = dev.id;
            this.selectedDevice = dev;
            this.setProfile(dev.profile || 'phone');
        },
        useCustomDevice() {
            this.isCustomDevice = true;
            this.selectedDeviceId = null;
            this.selectedDevice = null;
            this.requestEstimate();
        },
        pickCustomerDevice(cd) {
            this.selectedCustomerDeviceId = cd.id;
            this.deviceSerialImei = cd.serial_imei || '';
            const lowerLabel = (cd.label || '').toLowerCase();
            const matched = this.devices.find(d => lowerLabel.includes(d.model_name.toLowerCase()));
            if (matched) {
                this.selectDevice(matched);
            } else {
                this.customDeviceName = cd.label;
                this.useCustomDevice();
            }
        },
        onProductQueryInput() {
            this.productDropdownOpen = true;
            clearTimeout(this.productSearchTimer);
            const q = this.productQuery.trim();
            if (!q) {
                this.productResults = config.initialTargetProducts || [];
                return;
            }
            this.productSearchTimer = setTimeout(async () => {
                this.productSearching = true;
                try {
                    const res = await fetch(`${config.productSearchUrl}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const json = await res.json();
                    if (res.ok && json.success) {
                        this.productResults = json.products || [];
                    }
                } catch (e) {
                    console.error(e);
                } finally {
                    this.productSearching = false;
                }
            }, 250);
        },
        selectProduct(p) {
            this.selectedProduct = p;
            this.productQuery = '';
            this.productDropdownOpen = false;
            this.requestEstimate();
        },
        clearProduct() {
            this.selectedProduct = null;
            this.requestEstimate();
        },
        async requestEstimate() {
            this.estimating = true;
            try {
                const res = await fetch(config.estimateUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                    },
                    body: JSON.stringify({
                        trade_in_device_id: this.isCustomDevice ? null : this.selectedDeviceId,
                        device_profile: this.activeProfile,
                        trade_mode: this.tradeMode,
                        target_product_id: this.tradeMode === 'upgrade' && this.selectedProduct ? this.selectedProduct.id : null,
                        condition: this.condition,
                    }),
                });
                const json = await res.json();
                if (res.ok && json.success && json.quote) {
                    this.quote = json.quote;
                }
            } catch (e) {
                console.error(e);
            } finally {
                this.estimating = false;
            }
        },
        formatVnd(val) {
            return new Intl.NumberFormat('vi-VN').format(Math.round(Number(val || 0))) + ' đ';
        },
    };
}
</script>
@endsection
