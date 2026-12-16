@extends('layouts.admin')

@section('title', 'Quản lý Chiến dịch & Lịch Khuyến mãi')

@section('content')
<div class="space-y-6" x-data="campaignManager({
    storeUrl: '{{ route('admin.marketing.campaigns.store') }}',
    searchUrl: '{{ route('admin.marketing.campaigns.products.search') }}'
})" @keydown.escape.window="modalOpen = false; productsModalOpen = false">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 flex flex-wrap items-center gap-2.5">
                <span>Quản lý Chiến dịch &amp; Lịch Khuyến mãi</span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <i class="fa-solid fa-clock-rotate-left text-[9px]"></i>
                    CRON MỖI PHÚT · UTC+7
                </span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Hẹn lịch tự động bật/tắt theo khung giờ cho <strong>HOT SALE CUỐI TUẦN</strong> (trang chủ) và <strong>Back to School</strong> (<code class="font-mono text-blue-600">/uu-dai-hssv</code>), hỗ trợ ép bật/tắt thủ công bất kỳ lúc nào.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('admin.marketing.campaigns.sync-schedules') }}" method="POST" class="inline">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold cursor-pointer">
                    <i class="fa-solid fa-rotate"></i>
                    <span>Đồng bộ lịch ngay</span>
                </button>
            </form>

            <a href="{{ route('admin.banners.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold">
                <i class="fa-regular fa-images text-blue-500"></i>
                <span>Quản lý Banner</span>
            </a>

            <a href="{{ route('admin.marketing.homepage.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold">
                <i class="fa-solid fa-sliders text-violet-500"></i>
                <span>Bố cục &amp; Lối tắt</span>
            </a>

            <button type="button" @click="openCreate()"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-xs cursor-pointer">
                <i class="fa-solid fa-bolt"></i>
                <span>Tạo Chiến dịch mới</span>
            </button>
        </div>
    </div>

    <!-- Schedule Summary Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-2xs">
            <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Tổng chiến dịch</p>
            <p class="text-2xl font-black text-slate-900 mt-1 font-mono">{{ $scheduleStats['total'] ?? $campaigns->count() }}</p>
        </div>
        <div class="rounded-2xl bg-emerald-50/60 border border-emerald-200/80 p-4 shadow-2xs">
            <p class="text-[11px] font-semibold text-emerald-700 uppercase tracking-wider">Đang chạy / Bật thủ công</p>
            <p class="text-2xl font-black text-emerald-800 mt-1 font-mono">{{ $scheduleStats['active'] ?? 0 }}</p>
        </div>
        <div class="rounded-2xl bg-amber-50/60 border border-amber-200/80 p-4 shadow-2xs">
            <p class="text-[11px] font-semibold text-amber-700 uppercase tracking-wider">Sắp diễn ra (Chờ Cron)</p>
            <p class="text-2xl font-black text-amber-800 mt-1 font-mono">{{ $scheduleStats['upcoming'] ?? 0 }}</p>
        </div>
        <div class="rounded-2xl bg-slate-100/80 border border-slate-200 p-4 shadow-2xs">
            <p class="text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Đã kết thúc / Tắt thủ công</p>
            <p class="text-2xl font-black text-slate-800 mt-1 font-mono">{{ $scheduleStats['inactive'] ?? 0 }}</p>
        </div>
    </div>

    <!-- Campaigns List -->
    <div class="space-y-4">
        @forelse($campaigns as $campaign)
            @php
                $scheduleStatus = $campaign->scheduleStatus();
                $campaignType = $campaign->resolvedCampaignType();
                $scheduleMode = $campaign->resolvedScheduleMode();
                $isBackToSchool = $campaign->isBackToSchool();
                $campaignPayload = [
                    'id' => $campaign->id,
                    'name' => $campaign->name,
                    'campaign_type' => $campaignType,
                    'badge_text' => $campaign->badge_text,
                    'subtitle' => $campaign->subtitle,
                    'theme_color' => $campaign->theme_color ?: ($isBackToSchool ? 'blue' : 'rose'),
                    'default_discount_type' => $campaign->default_discount_type ?? '',
                    'default_discount_value' => $campaign->default_discount_value !== null ? (float) $campaign->default_discount_value : '',
                    'banner_image_url' => $campaign->banner_image_url,
                    'link_url' => $campaign->link_url,
                    'starts_at_local' => $campaign->starts_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i') ?? '',
                    'expires_at_local' => $campaign->expires_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i') ?? '',
                    'is_active' => (bool) $campaign->is_active,
                    'schedule_mode' => $scheduleMode,
                    'sort_order' => $campaign->sort_order,
                ];
                $productItemsPayload = $campaign->campaignProducts->map(static fn ($item): array => [
                    'product_id' => $item->product_id,
                    'name' => $item->product?->name ?? 'Sản phẩm #'.$item->product_id,
                    'sku' => $item->product?->sku_master ?? '',
                    'image_url' => $item->product?->images->first()?->image_url ?? '/images/placeholder.svg',
                    'base_price' => $item->product ? (float) $item->product->base_price : 0,
                    'current_price' => $item->product ? (float) $item->product->current_price : 0,
                    'price_formatted' => $item->product ? number_format((float) $item->product->current_price, 0, ',', '.').' đ' : '',
                    'is_on_sale' => $item->product ? (bool) $item->product->is_on_sale : false,
                    'promo_badge' => $item->promo_badge ?? '',
                    'discount_type' => $item->discount_type ?? '',
                    'discount_value' => $item->discount_value !== null ? (float) $item->discount_value : '',
                    'stock_limit' => $item->stock_limit ?? '',
                    'sold_count' => $item->sold_count ?? 0,
                ])->values()->all();
            @endphp
            <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-5 flex flex-col xl:flex-row xl:items-center justify-between gap-4 border-b border-slate-100 bg-slate-50/60">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            @if($isBackToSchool)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-800 border border-blue-200">
                                    <i class="fa-solid fa-graduation-cap text-[9px]"></i>
                                    <span>BACK TO SCHOOL · /uu-dai-hssv</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-rose-100 text-rose-700 border border-rose-200">
                                    <i class="fa-solid fa-bolt text-[9px]"></i>
                                    <span>HOT SALE TRANG CHỦ</span>
                                </span>
                            @endif

                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $campaign->scheduleStatusBadgeClasses() }}">
                                {{ $campaign->scheduleStatusLabel() }}
                            </span>

                            <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-white text-slate-600 border border-slate-200">
                                Chế độ: {{ $scheduleModes[$scheduleMode] ?? $scheduleMode }}
                            </span>

                            @if($campaign->badge_text)
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                    Badge: {{ $campaign->badge_text }}
                                </span>
                            @endif
                        </div>

                        <h2 class="text-base font-bold text-slate-900">{{ $campaign->name }}</h2>

                        @if($campaign->subtitle)
                            <p class="text-xs text-slate-500">{{ $campaign->subtitle }}</p>
                        @endif

                        <div class="flex flex-wrap items-center gap-4 text-[11px] text-slate-500 font-mono pt-1">
                            <span>
                                <i class="fa-regular fa-clock mr-1 text-blue-600"></i>
                                {{ $campaign->starts_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Ngay lập tức' }}
                                &rarr;
                                {{ $campaign->expires_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Không giới hạn' }}
                            </span>
                            @if($isBackToSchool)
                                <a href="{{ route('student-deals.index') }}" target="_blank" class="text-blue-600 hover:underline font-sans font-semibold">
                                    <i class="fa-solid fa-arrow-up-right-from-square mr-1 text-[10px]"></i>Xem trang /uu-dai-hssv
                                </a>
                            @else
                                <span>
                                    <i class="fa-solid fa-box-open mr-1"></i>
                                    {{ $campaign->campaignProducts->count() }} sản phẩm tham gia
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Quick Schedule Mode Switcher -->
                        <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white p-0.5 shadow-2xs">
                            @foreach([
                                \App\Models\MarketingCampaign::MODE_AUTO => ['label' => 'Tự động', 'activeClass' => 'bg-emerald-600 text-white'],
                                \App\Models\MarketingCampaign::MODE_FORCE_ON => ['label' => 'Ép bật', 'activeClass' => 'bg-blue-600 text-white'],
                                \App\Models\MarketingCampaign::MODE_FORCE_OFF => ['label' => 'Ép tắt', 'activeClass' => 'bg-rose-600 text-white'],
                            ] as $modeKey => $modeMeta)
                                <form action="{{ route('admin.marketing.campaigns.schedule-mode', $campaign) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="schedule_mode" value="{{ $modeKey }}">
                                    <button type="submit"
                                            class="px-2.5 py-1 rounded-md text-[11px] font-bold transition-colors cursor-pointer {{ $scheduleMode === $modeKey ? $modeMeta['activeClass'] : 'text-slate-600 hover:bg-slate-100' }}">
                                        {{ $modeMeta['label'] }}
                                    </button>
                                </form>
                            @endforeach
                        </div>

                        @if(! $isBackToSchool)
                            <button type="button"
                                    @click='openProducts(@json($campaignPayload), @json($productItemsPayload))'
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">
                                <i class="fa-solid fa-boxes-stacked"></i>
                                <span>Chọn sản phẩm ({{ $campaign->campaignProducts->count() }})</span>
                            </button>
                        @endif

                        <button type="button"
                                @click='openEdit(@json($campaignPayload))'
                                class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer">
                            Sửa lịch
                        </button>

                        <form action="{{ route('admin.marketing.campaigns.destroy', $campaign) }}"
                              method="POST"
                              data-confirm="Chiến dịch [{{ $campaign->name }}] sẽ bị xóa."
                              data-confirm-title="Xóa chiến dịch?"
                              data-confirm-button="Xóa">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer">
                                Xóa
                            </button>
                        </form>
                    </div>
                </div>

                @if($isBackToSchool)
                    <div class="px-5 py-3.5 bg-blue-50/40 text-xs text-slate-600 flex flex-wrap items-center justify-between gap-2">
                        <span>
                            <i class="fa-solid fa-circle-info text-blue-600 mr-1.5"></i>
                            Chiến dịch này điều khiển tự động trang <strong class="font-mono text-blue-700">/uu-dai-hssv</strong>, đồng hồ đếm ngược, lối tắt <strong>Đặc Quyền HSSV</strong> và banner HSSV trên trang chủ.
                        </span>
                        <span class="font-mono text-[11px] font-semibold {{ $campaign->shouldBeActiveAt(now()) ? 'text-emerald-700' : 'text-rose-700' }}">
                            Trạng thái hiển thị: {{ $campaign->shouldBeActiveAt(now()) ? 'ĐANG MỞ' : 'ĐANG ĐÓNG' }}
                        </span>
                    </div>
                @elseif($campaign->campaignProducts->isNotEmpty())
                    <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        @foreach($campaign->campaignProducts as $item)
                            @if($item->product)
                                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/50 flex items-center gap-3">
                                    <img src="{{ $item->product->images->first()?->image_url ?? '/images/placeholder.svg' }}"
                                         alt="{{ $item->product->name }}"
                                         class="w-12 h-12 rounded-lg object-cover bg-white border border-slate-200 shrink-0"
                                         onerror="this.src='/images/placeholder.svg'">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-bold text-slate-800 truncate">{{ $item->product->name }}</div>
                                        <div class="text-[11px] font-mono text-rose-600 font-bold">
                                            {{ number_format((float) $item->product->current_price, 0, ',', '.') }} đ
                                        </div>
                                        <div class="text-[10px] text-slate-500">
                                            @if($item->promo_badge)
                                                <span class="font-semibold text-amber-700">{{ $item->promo_badge }}</span> &bull;
                                            @endif
                                            @if($item->stock_limit)
                                                <span>Đã bán {{ $item->sold_count }}/{{ $item->stock_limit }} suất</span>
                                            @else
                                                <span>Không giới hạn suất</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="p-6 text-center text-xs text-slate-400">
                        Chưa gắn sản phẩm nào cho chiến dịch này. Bấm nút <strong>Chọn sản phẩm</strong> để thêm thiết bị vào khối Hot Sale.
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-2xl bg-white border border-slate-200 p-12 text-center space-y-2">
                <i class="fa-solid fa-bolt text-3xl text-rose-300"></i>
                <p class="text-sm font-bold text-slate-700">Chưa có chiến dịch khuyến mãi nào</p>
                <p class="text-xs text-slate-400">Tạo chiến dịch đầu tiên để hẹn lịch bật/tắt tự động bằng Cron Schedule.</p>
            </div>
        @endforelse
    </div>

    <!-- Modal Create / Edit Campaign -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-xs">
        <div @click.away="modalOpen = false" class="w-full max-w-xl rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <h2 class="text-base font-bold text-slate-900" x-text="isEdit ? 'Cập nhật Chiến dịch & Lịch chạy' : 'Tạo Chiến dịch Khuyến mãi mới'"></h2>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form :action="formAction" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 max-h-[82vh] overflow-y-auto">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Loại chương trình <span class="text-rose-500">*</span></label>
                        <select name="campaign_type" x-model="formData.campaign_type" @change="onTypeChanged()"
                                class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800 bg-white">
                            @foreach($campaignTypes as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Chế độ chạy lịch <span class="text-rose-500">*</span></label>
                        <select name="schedule_mode" x-model="formData.schedule_mode"
                                class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800 bg-white">
                            @foreach($scheduleModes as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tên chiến dịch <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="formData.name" required maxlength="180"
                           placeholder="Ví dụ: HOT SALE CUỐI TUẦN hoặc Back To School 2026"
                           class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nhãn Badge</label>
                        <input type="text" name="badge_text" x-model="formData.badge_text" maxlength="60"
                               placeholder="Ví dụ: GIỜ VÀNG GIÁ SỐC"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Màu chủ đề</label>
                        <select name="theme_color" x-model="formData.theme_color"
                                class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800">
                            @foreach($themeColors as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-3 rounded-xl bg-rose-50/60 border border-rose-200/70">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Mức giảm mặc định cả chiến dịch</label>
                        <select name="default_discount_type" x-model="formData.default_discount_type"
                                class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs text-slate-800">
                            <option value="">Đặt riêng theo từng sản phẩm</option>
                            <option value="percent">Giảm theo phần trăm (%)</option>
                            <option value="fixed_amount">Giảm trực tiếp số tiền (VNĐ)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Giá trị giảm mặc định</label>
                        <input type="number" step="any" min="0" name="default_discount_value" x-model="formData.default_discount_value"
                               :disabled="!formData.default_discount_type"
                               :placeholder="formData.default_discount_type === 'percent' ? 'Ví dụ: 15 (%)' : 'Ví dụ: 1000000 (VNĐ)'"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-mono text-slate-800 disabled:bg-slate-100">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Mô tả ngắn (Subtitle)</label>
                    <input type="text" name="subtitle" x-model="formData.subtitle" maxlength="255"
                           placeholder="Số lượng có hạn • Áp dụng giá giảm trực tiếp trên website"
                           class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Liên kết nút "Xem tất cả" (tùy chọn)</label>
                    <input type="text" name="link_url" x-model="formData.link_url" maxlength="2048"
                           placeholder="/shop?sort=sale"
                           class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-mono text-slate-800">
                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                        <button type="button" @click="formData.link_url = '/shop?sort=sale'" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-mono text-slate-600 cursor-pointer">/shop?sort=sale</button>
                        <button type="button" @click="formData.link_url = '/shop?sort=bestseller'" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-mono text-slate-600 cursor-pointer">/shop?sort=bestseller</button>
                        <button type="button" @click="formData.link_url = '/uu-dai-hssv'" class="px-2 py-0.5 rounded bg-blue-50 hover:bg-blue-100 text-[10px] font-mono text-blue-700 cursor-pointer">/uu-dai-hssv</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Ảnh Header Chiến dịch (tùy chọn)</label>
                        <input type="file" name="banner_image" accept="image/jpeg,image/png,image/webp,image/gif"
                               class="block w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-rose-50 file:text-rose-700 cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Hoặc URL ảnh Header</label>
                        <div class="flex items-center gap-2">
                            <input type="text" name="banner_image_url" x-model="formData.banner_image_url" maxlength="2048"
                                   placeholder="/images/banners/popup-weekend-sale.jpg"
                                   class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-mono">
                            <button type="button" x-show="formData.banner_image_url" @click="formData.banner_image_url = ''; removeBannerImage = true"
                                    class="px-2 py-1.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-semibold cursor-pointer">
                                Gỡ
                            </button>
                        </div>
                        <input type="hidden" name="remove_banner_image" :value="removeBannerImage ? '1' : '0'">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 p-3.5 rounded-xl bg-blue-50/50 border border-blue-200/70">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Bắt đầu (Asia/Ho_Chi_Minh)</label>
                        <input type="datetime-local" name="starts_at" x-model="formData.starts_at"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-mono text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kết thúc / Đếm ngược tới</label>
                        <input type="datetime-local" name="expires_at" x-model="formData.expires_at"
                               class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-mono text-slate-800">
                    </div>
                    <p class="col-span-2 text-[11px] text-slate-600">
                        <i class="fa-solid fa-robot text-blue-600 mr-1"></i>
                        Khi chọn <strong>Tự động theo lịch (Cron)</strong>, hệ thống tự động bật/tắt mỗi phút theo 2 mốc giờ trên. Chọn <strong>Ép bật</strong> hoặc <strong>Ép tắt</strong> để ghi đè ngay lập tức.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <span class="text-xs font-semibold text-slate-600">Thứ tự hiển thị:</span>
                    <input type="number" name="sort_order" x-model="formData.sort_order" min="0"
                           class="w-20 px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-mono">
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 cursor-pointer">Hủy</button>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                        <span x-text="isEdit ? 'Lưu thay đổi' : 'Tạo Chiến dịch'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Sync Products for Campaign -->
    <div x-show="productsModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-xs">
        <div @click.away="productsModalOpen = false" class="w-full max-w-4xl rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden flex flex-col max-h-[88vh]">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Chọn sản phẩm tham gia: <span class="text-rose-600" x-text="activeCampaignName"></span></h2>
                    <p class="text-[11px] text-slate-500">Giá hiển thị lấy trực tiếp từ giá bán / giá khuyến mãi của sản phẩm để đồng bộ với Giỏ hàng &amp; Thanh toán.</p>
                </div>
                <button type="button" @click="productsModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form :action="syncProductsAction" method="POST" class="flex-1 flex flex-col overflow-hidden">
                @csrf
                @method('PUT')

                <div class="p-4 border-b border-slate-100 bg-white space-y-2.5">
                    <div class="flex gap-2">
                        <input type="text" x-model="searchQuery" @input.debounce.300ms="searchCatalog()"
                               placeholder="Tìm nhanh sản phẩm theo tên hoặc mã SKU để thêm vào chiến dịch..."
                               class="flex-1 px-3.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-800">
                    </div>

                    <div x-show="searchResults.length > 0" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 max-h-44 overflow-y-auto pt-1">
                        <template x-for="prod in searchResults" :key="prod.id">
                            <button type="button" @click="addProduct(prod)"
                                    class="p-2 rounded-lg border border-slate-200 hover:border-blue-400 hover:bg-blue-50/50 flex items-center gap-2.5 text-left transition-colors cursor-pointer">
                                <img :src="prod.image_url" class="w-9 h-9 rounded object-cover bg-slate-100 shrink-0" onerror="this.src='/images/placeholder.svg'">
                                <div class="min-w-0 flex-1">
                                    <div class="text-[11px] font-bold text-slate-800 truncate" x-text="prod.name"></div>
                                    <div class="text-[10px] font-mono text-rose-600 font-semibold" x-text="prod.price_formatted"></div>
                                </div>
                                <span class="text-blue-600 text-xs font-bold">+</span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto p-4 space-y-2.5 bg-slate-50/50">
                    <template x-if="selectedProducts.length === 0">
                        <div class="text-center py-8 text-xs text-slate-400">
                            Chưa có sản phẩm nào được chọn. Tìm ở ô trên để thêm vào chiến dịch.
                        </div>
                    </template>

                    <template x-for="(item, idx) in selectedProducts" :key="item.product_id">
                        <div class="p-3 rounded-xl bg-white border border-slate-200 space-y-2.5">
                            <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.product_id">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 flex-1 min-w-0">
                                    <img :src="item.image_url" class="w-11 h-11 rounded-lg object-cover border border-slate-200 shrink-0" onerror="this.src='/images/placeholder.svg'">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-900 truncate" x-text="item.name"></div>
                                        <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                            <span class="text-[11px] font-mono text-slate-500" x-text="'Gốc: ' + formatVnd(item.base_price || item.current_price)"></span>
                                            <span class="text-[11px] font-mono text-rose-600 font-bold" x-text="'Hot Sale: ' + formatVnd(previewDealPrice(item))"></span>
                                        </div>
                                    </div>
                                </div>

                                <button type="button" @click="removeProduct(item.product_id)"
                                        class="p-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs cursor-pointer shrink-0">
                                    <i class="fa-regular fa-trash-can"></i>
                                </button>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-0.5">Kiểu giảm giá</label>
                                    <select :name="`items[${idx}][discount_type]`" x-model="item.discount_type"
                                            class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white text-[11px]">
                                        <option value="">Theo chiến dịch</option>
                                        <option value="percent">Giảm %</option>
                                        <option value="fixed_amount">Giảm tiền (đ)</option>
                                        <option value="fixed_price">Giá cố định (đ)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-0.5">Giá trị giảm</label>
                                    <input type="number" step="any" min="0" :name="`items[${idx}][discount_value]`" x-model="item.discount_value"
                                           :placeholder="item.discount_type === 'percent' ? '15' : '1000000'"
                                           class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] font-mono">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-0.5">Nhãn deal</label>
                                    <input type="text" :name="`items[${idx}][promo_badge]`" x-model="item.promo_badge" placeholder="GIÁ SỐC"
                                           class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px]">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-0.5">Tổng suất</label>
                                    <input type="number" :name="`items[${idx}][stock_limit]`" x-model="item.stock_limit" min="1" placeholder="20"
                                           class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] font-mono">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-0.5">Đã bán</label>
                                    <input type="number" :name="`items[${idx}][sold_count]`" x-model="item.sold_count" min="0" placeholder="0"
                                           class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] font-mono">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="px-6 py-3.5 border-t border-slate-200 bg-white flex items-center justify-between">
                    <span class="text-xs text-slate-500">Đang chọn <strong class="font-mono text-slate-900" x-text="selectedProducts.length"></strong> sản phẩm</span>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="productsModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 cursor-pointer">Đóng</button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">Lưu danh sách sản phẩm</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@php
    $candidateProductsPayload = $candidateProducts->map(static fn ($p): array => [
        'id' => $p->id,
        'name' => $p->name,
        'sku' => $p->sku_master,
        'price_formatted' => number_format((float) $p->current_price, 0, ',', '.').' đ',
        'is_on_sale' => (bool) $p->is_on_sale,
        'image_url' => $p->images->first()?->image_url ?? '/images/placeholder.svg',
    ])->values()->all();
@endphp

<script>
function campaignManager(config) {
    return {
        modalOpen: false,
        productsModalOpen: false,
        isEdit: false,
        formAction: config.storeUrl,
        syncProductsAction: '',
        activeCampaignName: '',
        removeBannerImage: false,
        searchQuery: '',
        searchResults: @json($candidateProductsPayload),
        selectedProducts: [],
        formData: {
            name: '',
            campaign_type: 'hot_sale',
            schedule_mode: 'auto',
            badge_text: 'HOT SALE',
            subtitle: '',
            theme_color: 'rose',
            default_discount_type: '',
            default_discount_value: '',
            banner_image_url: '',
            link_url: '/shop?sort=sale',
            starts_at: '',
            expires_at: '',
            is_active: true,
            sort_order: 1,
        },

        onTypeChanged() {
            if (!this.isEdit) {
                if (this.formData.campaign_type === 'back_to_school') {
                    this.formData.theme_color = 'blue';
                    this.formData.link_url = '/uu-dai-hssv';
                    if (!this.formData.badge_text || this.formData.badge_text === 'HOT SALE') {
                        this.formData.badge_text = 'CHÀO NĂM HỌC MỚI 2026';
                    }
                } else {
                    this.formData.theme_color = 'rose';
                    if (!this.formData.link_url || this.formData.link_url === '/uu-dai-hssv') {
                        this.formData.link_url = '/shop?sort=sale';
                    }
                    if (!this.formData.badge_text || this.formData.badge_text === 'CHÀO NĂM HỌC MỚI 2026') {
                        this.formData.badge_text = 'HOT SALE';
                    }
                }
            }
        },

        openCreate() {
            this.isEdit = false;
            this.removeBannerImage = false;
            this.formAction = config.storeUrl;
            this.formData = {
                name: '',
                campaign_type: 'hot_sale',
                schedule_mode: 'auto',
                badge_text: 'HOT SALE',
                subtitle: 'Số lượng có hạn • Săn deal chính hãng mỗi ngày',
                theme_color: 'rose',
                default_discount_type: 'percent',
                default_discount_value: 15,
                banner_image_url: '',
                link_url: '/shop?sort=sale',
                starts_at: '',
                expires_at: '',
                is_active: true,
                sort_order: 1,
            };
            this.modalOpen = true;
        },

        openEdit(campaign) {
            this.isEdit = true;
            this.removeBannerImage = false;
            this.formAction = '/admin/marketing/campaigns/' + campaign.id;
            this.formData = {
                name: campaign.name || '',
                campaign_type: campaign.campaign_type || 'hot_sale',
                schedule_mode: campaign.schedule_mode || 'auto',
                badge_text: campaign.badge_text || '',
                subtitle: campaign.subtitle || '',
                theme_color: campaign.theme_color || 'rose',
                default_discount_type: campaign.default_discount_type || '',
                default_discount_value: campaign.default_discount_value ?? '',
                banner_image_url: campaign.banner_image_url || '',
                link_url: campaign.link_url || '',
                starts_at: campaign.starts_at_local || '',
                expires_at: campaign.expires_at_local || '',
                is_active: Boolean(campaign.is_active),
                sort_order: campaign.sort_order ?? 1,
            };
            this.modalOpen = true;
        },

        activeCampaignDefaultType: '',
        activeCampaignDefaultValue: '',

        openProducts(campaign, items) {
            this.activeCampaignName = campaign.name;
            this.activeCampaignDefaultType = campaign.default_discount_type || '';
            this.activeCampaignDefaultValue = campaign.default_discount_value ?? '';
            this.syncProductsAction = '/admin/marketing/campaigns/' + campaign.id + '/products';
            this.selectedProducts = Array.isArray(items) ? items : [];
            this.productsModalOpen = true;
        },

        formatVnd(val) {
            const num = Math.max(0, Math.round(Number(val) || 0));
            return num.toLocaleString('vi-VN') + ' đ';
        },

        previewDealPrice(item) {
            const base = Number(item.base_price) || Number(item.current_price) || 0;
            const regular = Number(item.current_price) || base;
            const type = item.discount_type || this.activeCampaignDefaultType;
            const rawVal = item.discount_type ? item.discount_value : (item.discount_value !== '' ? item.discount_value : this.activeCampaignDefaultValue);
            const val = Number(rawVal);
            if (!type || !val || val <= 0 || base <= 0) {
                return regular;
            }
            let calc = regular;
            if (type === 'percent') {
                calc = Math.max(0, Math.round(base * (1 - Math.min(99, val) / 100)));
            } else if (type === 'fixed_amount') {
                calc = Math.max(0, Math.round(base - val));
            } else if (type === 'fixed_price' && val < base) {
                calc = Math.max(0, Math.round(val));
            }
            return Math.min(calc, regular);
        },

        async searchCatalog() {
            try {
                const res = await fetch(config.searchUrl + '?q=' + encodeURIComponent(this.searchQuery));
                const data = await res.json();
                if (data.success) {
                    this.searchResults = data.products;
                }
            } catch (e) {
                console.error(e);
            }
        },

        addProduct(prod) {
            if (this.selectedProducts.some((item) => item.product_id === prod.id)) {
                return;
            }
            this.selectedProducts.push({
                product_id: prod.id,
                name: prod.name,
                sku: prod.sku || '',
                image_url: prod.image_url,
                base_price: Number(prod.base_price) || Number(prod.current_price) || 0,
                current_price: Number(prod.current_price) || 0,
                price_formatted: prod.price_formatted,
                is_on_sale: Boolean(prod.is_on_sale),
                promo_badge: 'HOT DEAL',
                discount_type: '',
                discount_value: '',
                stock_limit: 20,
                sold_count: 0,
            });
        },

        removeProduct(productId) {
            this.selectedProducts = this.selectedProducts.filter((item) => item.product_id !== productId);
        }
    };
}
</script>
@endsection
