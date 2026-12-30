@extends('layouts.client')

@section('title', $product->name . ' Chính Hãng - D&D.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-8">
    @php
        $variantIdsWithImages = $product->images
            ->pluck('variant_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->all();

        $initialVariant = $initialVariant
            ?? $product->variants->first(fn ($v) => filled($v->color_name) && in_array((int) $v->id, $variantIdsWithImages, true))
            ?? $product->variants->first(fn ($v) => in_array((int) $v->id, $variantIdsWithImages, true))
            ?? $product->variants->first(fn ($v) => filled($v->color_name) || filled($v->ram) || filled($v->storage))
            ?? $product->variants->first();

        $initialImages = $initialVariant
            ? $product->images->where('variant_id', $initialVariant->id)->values()
            : collect();

        if ($initialImages->isEmpty() && $initialVariant && filled($initialVariant->color_name)) {
            $initialColorKey = mb_strtolower(trim((string) $initialVariant->color_name));
            $sameColorIds = $product->variants
                ->filter(fn ($v) => mb_strtolower(trim((string) $v->color_name)) === $initialColorKey)
                ->pluck('id')
                ->all();
            $initialImages = $product->images->whereIn('variant_id', $sameColorIds)->values();
        }

        if ($initialImages->isEmpty()) {
            $initialImages = $product->images->values();
        }
    @endphp

    <!-- Breadcrumbs -->
    <nav class="flex items-center space-x-2 text-xs text-slate-500">
        <a href="{{ route('home') }}" class="hover:text-blue-600 transition">Trang chủ</a>
        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300"></i>
        <a href="{{ route('shop.index') }}" class="hover:text-blue-600 transition">Cửa hàng</a>
        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300"></i>
        <a href="{{ route('shop.index', ['category' => $product->category?->slug]) }}" class="hover:text-blue-600 transition">
            {{ $product->category?->name }}
        </a>
        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300"></i>
        <span class="text-slate-800 font-semibold truncate max-w-xs sm:max-w-md">{{ $product->name }}</span>
    </nav>

    <!-- Main PDP Container (2 Columns) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- LEFT COLUMN: Multi-angle Media Gallery (5 cols) -->
        <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-24">
            <div class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-sm relative overflow-hidden">
                <!-- Angle Selector Pills -->
                <div class="flex items-center gap-1.5 mb-4 bg-slate-100 p-1 rounded-xl text-xs font-semibold text-slate-600 w-fit">
                    <button type="button" onclick="filterGalleryAngle('all')" class="gallery-angle-btn active px-3 py-1 rounded-lg transition bg-white text-blue-600 shadow-xs" data-angle="all">
                        Tất cả góc
                    </button>
                    <button type="button" onclick="filterGalleryAngle('main')" class="gallery-angle-btn px-3 py-1 rounded-lg transition hover:text-blue-600" data-angle="main">
                        Mặt trước
                    </button>
                    <button type="button" onclick="filterGalleryAngle('back')" class="gallery-angle-btn px-3 py-1 rounded-lg transition hover:text-blue-600" data-angle="back">
                        Mặt sau
                    </button>
                    <button type="button" onclick="filterGalleryAngle('ports')" class="gallery-angle-btn px-3 py-1 rounded-lg transition hover:text-blue-600" data-angle="ports">
                        Cổng kết nối
                    </button>
                </div>

                <!-- Main Active Image -->
                <div class="relative aspect-[4/3] flex items-center justify-center bg-[#F1F5F9] rounded-2xl overflow-hidden">
                    @php
                        $defaultImg = $initialImages->first()?->image_url ?? '/images/placeholder.svg';
                    @endphp
                    <img
                        id="mainProductImage"
                        src="{{ $defaultImg }}"
                        alt="{{ $product->name }}"
                        class="w-full h-full object-cover transition-all duration-300 transform hover:scale-105 cursor-zoom-in"
                        onerror="this.src='/images/placeholder.svg'"
                    >
                    @php
                        $angleLabelsMap = [
                            'main' => 'Chính diện',
                            'front' => 'Mặt trước',
                            'back' => 'Mặt sau',
                            'side' => 'Cạnh bên',
                            'detail' => 'Chi tiết',
                            'gallery' => 'Góc chụp',
                        ];
                        $initialAngleKey = $initialImages->first()?->angle_type ?? 'main';
                    @endphp
                    <span id="activeAngleBadge" class="absolute bottom-3 right-3 text-[10px] font-bold uppercase bg-slate-900/75 text-white px-2.5 py-1 rounded-full backdrop-blur-xs">
                        Góc: {{ $angleLabelsMap[$initialAngleKey] ?? $initialAngleKey }}
                    </span>
                </div>

                <!-- Thumbnail Strip -->
                <div class="flex items-center gap-3 mt-4 overflow-x-auto pb-2 scrollbar-none" id="galleryThumbnails">
                    @foreach($initialImages as $index => $img)
                        <button
                            type="button"
                            onclick="selectGalleryImage(this.dataset.imageUrl, this.dataset.angle, this.dataset.variantId, this)"
                            data-image-url="{{ $img->image_url }}"
                            data-variant-id="{{ $img->variant_id ?? '' }}"
                            data-angle="{{ $img->angle_type }}"
                            class="gallery-thumb-btn shrink-0 w-16 h-16 rounded-xl border-2 overflow-hidden bg-[#F1F5F9] transition cursor-pointer {{ $index === 0 ? 'border-blue-600 shadow-2xs' : 'border-slate-200 hover:border-slate-400' }}"
                        >
                            <img src="{{ $img->image_url }}" alt="Ảnh góc {{ $angleLabelsMap[$img->angle_type] ?? $img->angle_type }}" class="w-full h-full object-cover" onerror="this.src='/images/placeholder.svg'">
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Assurance Cards -->
            <div class="grid grid-cols-2 gap-3 text-xs">
                <button type="button"
                        data-open-warranty-policy
                        aria-haspopup="dialog"
                        class="flex w-full cursor-pointer items-center gap-2.5 rounded-2xl border border-slate-200/80 bg-white p-3.5 text-left hover:border-blue-300">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-shield-check text-base"></i>
                    </div>
                    <div>
                        <div class="font-bold text-slate-800">Bảo hành chính hãng</div>
                        <div class="text-slate-500 text-[11px]">{{ $product->warranty_months > 0 ? $product->warranty_months . ' tháng' : 'Không bảo hành' }} · Xem chính sách</div>
                    </div>
                </button>
                <button type="button"
                        data-open-warranty-policy
                        aria-haspopup="dialog"
                        class="flex w-full cursor-pointer items-center gap-2.5 rounded-2xl border border-slate-200/80 bg-white p-3.5 text-left hover:border-blue-300">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-arrows-rotate text-base"></i>
                    </div>
                    <div>
                        <div class="font-bold text-slate-800">Điều kiện đổi máy</div>
                        <div class="text-slate-500 text-[11px]">Xem điều khoản bảo hành</div>
                    </div>
                </button>
            </div>
        </div>

        <!-- RIGHT COLUMN: Variant Matrix & Purchase Form (7 cols) -->
        <div class="lg:col-span-7 space-y-6">

            <!-- Title & Brand Header -->
            <div class="bg-white rounded-3xl border border-slate-200/90 p-6 md:p-8 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('products.index', ['brand' => $product->brand?->slug]) }}" class="inline-flex items-center gap-2 px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 transition">
                        @if($product->brand?->logo_url)
                            <img src="{{ $product->brand->logo_url }}" alt="{{ $product->brand->name }}" class="h-3.5 object-contain">
                        @endif
                        <span>{{ $product->brand?->name }}</span>
                    </a>
                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                        <span>Mã SKU: <strong id="skuDisplay" class="text-slate-800 font-mono">{{ $initialVariant?->sku ?? $product->sku_master }}</strong></span>
                        <span>•</span>
                        <span>Đã bán: <strong id="productTotalSold" class="text-slate-800">{{ $product->total_sold }}</strong></span>
                        @php
                            $isWishlisted = in_array($product->id, $wishlistProductIds ?? [], true);
                        @endphp
                        <button
                            type="button"
                            data-wishlist-btn="{{ $product->id }}"
                            aria-pressed="{{ $isWishlisted ? 'true' : 'false' }}"
                            onclick="toggleWishlist({{ $product->id }}, this)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-xs font-bold transition-colors cursor-pointer {{ $isWishlisted ? 'border-rose-200 bg-rose-50 text-rose-600' : 'border-slate-200 bg-white text-slate-600 hover:border-rose-200 hover:text-rose-600' }}"
                            title="{{ $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}"
                        >
                            <i class="{{ $isWishlisted ? 'fa-solid text-red-500' : 'fa-regular text-slate-400' }} fa-heart text-xs"></i>
                            <span data-wishlist-label>{{ $isWishlisted ? 'Đã yêu thích' : 'Yêu thích' }}</span>
                        </button>
                    </div>
                </div>

                <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    {{ $product->name }}
                </h1>

                <!-- Rating and Key Specs bar -->
                @php
                    $reviewsCount = $product->reviews_count;
                    $averageRating = $product->average_rating;
                @endphp
                <div class="flex flex-wrap items-center gap-4 text-xs pt-1 border-b border-slate-100 pb-4">
                    <a href="#reviews-section" class="flex items-center gap-1.5 hover:opacity-80 transition">
                        @if($reviewsCount > 0)
                            <x-star-rating :rating="$averageRating" size-class="text-xs" />
                            <span class="font-bold text-slate-700 ml-0.5 tabular-nums">{{ number_format($averageRating, 1) }} / 5.0</span>
                            <span class="text-slate-500">({{ $reviewsCount }} đánh giá)</span>
                        @else
                            <x-star-rating :rating="0" size-class="text-xs" />
                            <span class="font-medium text-slate-500 ml-0.5">Chưa có đánh giá</span>
                        @endif
                    </a>
                    <span class="text-slate-300">|</span>
                    <a href="#questions-section" class="flex items-center gap-1 text-slate-600 hover:text-blue-600 transition font-medium">
                        <i class="fa-regular fa-circle-question"></i>
                        <span>Hỏi &amp; đáp ({{ ($productQuestions ?? collect())->count() }})</span>
                    </a>
                    <span class="text-slate-300">|</span>
                    @if($product->screen_size)
                        <span class="text-slate-600"><i class="fa-solid fa-tv text-slate-500 mr-1"></i> Màn hình: <strong>{{ $product->screen_size }}"</strong></span>
                    @endif
                    @if($product->weight_grams)
                        <span class="text-slate-600"><i class="fa-solid fa-feather text-slate-500 mr-1"></i> Trọng lượng: <strong>{{ round($product->weight_grams / 1000, 2) }}kg</strong></span>
                    @endif
                    @if($product->battery_mah || $product->battery_wh)
                        <span class="text-slate-600"><i class="fa-solid fa-battery-three-quarters text-slate-500 mr-1"></i> Pin: <strong>{{ $product->battery_mah ? $product->battery_mah . 'mAh' : $product->battery_wh . 'Wh' }}</strong></span>
                    @endif
                    <button type="button"
                            data-open-warranty-policy
                            aria-haspopup="dialog"
                            class="font-semibold text-blue-700 hover:text-blue-900">
                        <i class="fa-solid fa-shield-halved mr-1"></i> Bảo hành: <strong>{{ $product->warranty_months > 0 ? $product->warranty_months . ' tháng' : 'Không bảo hành' }}</strong>
                    </button>
                </div>

                <!-- Live Price Card -->
                @if(($likeNewUnitsCount ?? 0) > 0)
                    <a href="{{ route('like-new.show', $product->slug) }}"
                       class="flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-gradient-to-r from-slate-900 to-blue-950 text-white hover:opacity-95 transition-opacity">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-mobile-screen-button text-blue-300"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold">Tiết kiệm hơn với bản Like New (QC 8/8)</p>
                                <p class="text-[11px] text-slate-300 truncate">
                                    Đang có <strong>{{ $likeNewUnitsCount }} máy</strong> chọn từng IMEI — giá chỉ từ <strong class="text-emerald-300">{{ number_format((float) $likeNewMinPrice, 0, ',', '.') }} ₫</strong>
                                </p>
                            </div>
                        </div>
                        <span class="shrink-0 px-3 py-1.5 rounded-xl bg-white text-slate-900 text-[11px] font-extrabold">
                            Xem máy cũ &rarr;
                        </span>
                    </a>
                @endif
                @if(!empty($activeCampaignDeal))
                    <div class="rounded-2xl bg-gradient-to-r from-rose-600 to-orange-500 text-white px-4 py-3 flex flex-wrap items-center justify-between gap-2 shadow-sm">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="px-2 py-0.5 rounded-full bg-white/20 text-[10px] font-black uppercase tracking-wider shrink-0">
                                <i class="fa-solid fa-fire mr-1"></i>{{ $activeCampaignDeal['promo_badge'] ?? 'HOT SALE' }}
                            </span>
                            <span class="text-xs font-bold truncate">{{ $activeCampaignDeal['campaign_name'] }}</span>
                            @if(($activeCampaignDeal['discount_percent'] ?? 0) > 0)
                                <span class="px-2 py-0.5 rounded-full bg-amber-300 text-slate-950 text-[10px] font-black shrink-0">
                                    Giảm thêm {{ $activeCampaignDeal['discount_percent'] }}% từ giá hiện tại
                                </span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 text-[11px] font-semibold">
                            @if($activeCampaignDeal['remaining_slots'] !== null)
                                <span class="px-2 py-0.5 rounded-full bg-black/20">Còn {{ $activeCampaignDeal['remaining_slots'] }} suất</span>
                            @endif
                            @if(!empty($activeCampaignDeal['expires_at']))
                                <span class="px-2 py-0.5 rounded-full bg-black/20">Đến {{ \Illuminate\Support\Carbon::parse($activeCampaignDeal['expires_at'])->timezone(config('app.timezone'))->format('H:i d/m') }}</span>
                            @endif
                        </div>
                    </div>
                @endif
                @php
                    $displaySalePrice = (float) ($initialVariant?->sale_price ?? $initialVariant?->price ?? $product->sale_price ?? $product->base_price);
                    $displayBasePrice = (float) ($initialVariant?->price ?? $product->base_price);
                @endphp
                <div class="bg-[#F8FAFC] border border-slate-200/70 rounded-2xl p-4 md:p-5 flex flex-wrap items-baseline justify-between gap-4">
                    <div>
                        <span class="text-xs text-slate-600 font-medium block">Giá bán chính hãng (Đã gồm VAT):</span>
                        <div class="flex items-baseline gap-3 mt-1 flex-wrap tabular-nums">
                            <span id="salePriceDisplay" class="text-3xl md:text-4xl font-black text-slate-900 tracking-tight">
                                {{ number_format($displaySalePrice, 0, ',', '.') }}₫
                            </span>
                            <span id="basePriceDisplay" class="text-base text-slate-500 line-through font-semibold {{ $displayBasePrice <= $displaySalePrice ? 'hidden' : '' }}">
                                {{ number_format($displayBasePrice, 0, ',', '.') }}₫
                            </span>
                            <span id="discountBadge" class="bg-rose-50 text-rose-600 border border-rose-100 text-xs font-bold px-2.5 py-0.5 rounded-full {{ $displayBasePrice <= $displaySalePrice ? 'hidden' : '' }}">
                                Tiết kiệm {{ number_format(max(0, $displayBasePrice - $displaySalePrice), 0, ',', '.') }}₫
                            </span>
                        </div>
                    </div>

                </div>

                <div
                    class="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3"
                    id="loyaltyEstimate"
                    data-multiplier-basis-points="{{ $loyaltyMultiplierBasisPoints }}"
                    data-vnd-per-point="{{ $loyaltyRules['vnd_per_point'] }}"
                >
                    <span class="w-9 h-9 rounded-xl bg-white text-amber-600 flex items-center justify-center shadow-2xs">
                        <i class="fa-solid fa-star"></i>
                    </span>
                    <div>
                        <p class="text-xs font-bold text-slate-800">Tích khoảng <strong class="text-amber-700" id="estimatedLoyaltyPoints">{{ number_format($estimatedLoyaltyPoints, 0, ',', '.') }} điểm</strong></p>
                        <p class="text-[11px] text-slate-500">Điểm dự kiến theo hạng hiện tại, khả dụng sau khi đơn hoàn thành 7 ngày.</p>
                    </div>
                </div>

                <!-- Variant Selector: Colors (Ma Trận Biến Thể) -->
                @php
                    $colors = $product->variants->filter(fn ($v) => filled($v->color_name))->unique('color_name')->values();
                    $uniqueConfigs = $product->variants
                        ->filter(fn ($v) => filled($v->ram) || filled($v->storage))
                        ->unique(fn ($v) => ($v->ram ?? '') . '|' . ($v->storage ?? ''))
                        ->values();
                    $initialConfigKey = ($initialVariant?->ram ?? '') . '|' . ($initialVariant?->storage ?? '');
                @endphp

                <!-- 1. COLOR MATRIX -->
                @if($colors->isNotEmpty())
                    <div class="space-y-2.5 pt-2">
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-bold text-slate-700 uppercase tracking-wider">
                                1. Chọn màu sắc: <span id="selectedColorName" class="text-blue-600 font-extrabold">{{ $initialVariant?->color_name ?? $colors->first()?->color_name }}</span>
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            @foreach($colors as $index => $c)
                                <button
                                    type="button"
                                    onclick="selectColor(this.dataset.color, this)"
                                    class="color-btn flex items-center gap-2.5 px-4 py-2.5 rounded-xl border-2 text-xs font-bold transition {{ ($initialVariant?->color_name ?? $colors->first()?->color_name) === $c->color_name ? 'border-blue-600 bg-blue-50/50 text-blue-700 shadow-xs' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300' }}"
                                    data-color="{{ $c->color_name }}"
                                >
                                    <span class="w-4 h-4 rounded-full border border-slate-300 shadow-2xs" style="background-color: {{ $c->color_hex ?? '#333333' }};"></span>
                                    <span>{{ $c->color_name }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- 2. RAM / STORAGE MATRIX -->
                @if($uniqueConfigs->isNotEmpty())
                    <div class="space-y-2.5 pt-2">
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-bold text-slate-700 uppercase tracking-wider">
                                {{ $colors->isNotEmpty() ? '2.' : '1.' }} Cấu hình phần cứng:
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-3" id="configMatrix">
                            @foreach($uniqueConfigs as $cfg)
                                @php
                                    $cfgKey = ($cfg->ram ?? '') . '|' . ($cfg->storage ?? '');
                                    $matchedForInitialColor = $product->variants->first(function ($v) use ($initialVariant, $cfg) {
                                        return $v->color_name === $initialVariant?->color_name
                                            && ($v->ram ?? '') === ($cfg->ram ?? '')
                                            && ($v->storage ?? '') === ($cfg->storage ?? '');
                                    }) ?? $cfg;
                                    $cfgPrice = (float) ($matchedForInitialColor->sale_price ?? $matchedForInitialColor->price);
                                @endphp
                                <button
                                    type="button"
                                    onclick="selectConfig(this.dataset.ram, this.dataset.storage, this)"
                                    class="variant-btn flex flex-col items-start px-4 py-2.5 rounded-xl border-2 text-xs font-bold transition text-left {{ $cfgKey === $initialConfigKey ? 'border-blue-600 bg-blue-50/50 text-blue-700 shadow-xs' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300' }}"
                                    data-config-key="{{ $cfgKey }}"
                                    data-ram="{{ $cfg->ram ?? '' }}"
                                    data-storage="{{ $cfg->storage ?? '' }}"
                                >
                                    <span class="text-slate-900 font-extrabold">{{ $cfg->ram ? $cfg->ram . ($cfg->storage ? ' - ' : '') : '' }}{{ $cfg->storage }}</span>
                                    <span class="config-price text-[11px] font-bold tabular-nums text-blue-600 mt-0.5">{{ number_format($cfgPrice, 0, ',', '.') }}₫</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Stock Availability Badge -->
                @php
                    $initialStock = (int) ($initialVariant?->stock_quantity ?? 0);
                    $preorderPhase = $preorderPhase ?? $product->preorderPhase();
                    $isPreorderLocked = in_array($preorderPhase, ['open', 'priority_window'], true);
                    $activePriorityPreorder = $activePriorityPreorder ?? null;
                    $preorderBranches = $preorderBranches ?? collect();
                    $preorderReservedQty = $preorderReservedQty ?? 0;
                    $preorderRemainingSlots = $preorderRemainingSlots ?? null;
                    $initialVariantLabel = $initialVariant !== null
                        ? app(\App\Services\BackInStockService::class)->formatVariantLabel($initialVariant)
                        : '';
                @endphp
                <div class="flex items-center gap-2 pt-2 text-xs">
                    @if ($preorderPhase === 'open')
                        <span id="stockBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                            <span id="stockDot" class="w-2 h-2 rounded-full bg-indigo-500 animate-pulse"></span>
                            <span id="stockText">Đang nhận Đặt trước (Pre-order) · Đã giữ {{ $preorderReservedQty }} suất</span>
                        </span>
                    @elseif ($preorderPhase === 'priority_window')
                        <span id="stockBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span id="stockDot" class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span id="stockText">Hàng đã về · Đang mở bán ưu tiên {{ $product->preorderPriorityHours() }}h cho khách đặt trước</span>
                        </span>
                    @else
                        <span id="stockBadge"
                              class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-bold border {{ $initialStock > 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                            <span id="stockDot" class="w-2 h-2 rounded-full {{ $initialStock > 0 ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' }}"></span>
                            <span id="stockText">{{ $initialStock > 0 ? "Còn hàng ({$initialStock} máy sẵn tại kho)" : 'Tạm hết hàng' }}</span>
                        </span>
                    @endif
                </div>

                <!-- Branch Stock Availability (Multi-Branch) -->
                @php
                    $initialBranchStocks = $initialVariant?->branchInventories ?? collect();
                @endphp
                @if ($preorderPhase !== 'open')
                    <div id="branchStockBox" class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 text-xs space-y-2 {{ $initialBranchStocks->isEmpty() ? 'hidden' : '' }}">
                        <div class="font-bold text-slate-700 flex items-center gap-1.5">
                            <i class="fa-solid fa-store text-blue-600"></i>
                            <span>Chi nhánh có sẵn hàng:</span>
                        </div>
                        <ul id="branchStockList" class="space-y-1.5 text-slate-600">
                            @foreach($initialBranchStocks as $inv)
                                @if($inv->branch)
                                    <li class="flex items-center justify-between gap-2 bg-white px-3 py-1.5 rounded-xl border border-slate-100">
                                        <span><strong class="text-slate-800">{{ $inv->branch->name }}</strong> ({{ $inv->branch->province }})</span>
                                        <span class="font-bold text-emerald-600 shrink-0">Còn {{ $inv->stock_quantity }}</span>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- PRE-ORDER PHASE: OPEN (Nhận đặt trước cho cả khách vãng lai & thành viên) --}}
                @if ($preorderPhase === 'open')
                    @php
                        $isPreorderFull = $preorderRemainingSlots !== null && $preorderRemainingSlots <= 0;
                        $authUser = auth()->user();
                        $preorderUserAddresses = $preorderUserAddresses ?? collect();
                        $preorderDefaultAddress = $preorderDefaultAddress ?? null;
                        $defaultPreorderFulfillment = old('fulfillment_preference', 'delivery');
                        $initialVariantLabel = implode(' / ', array_filter([$initialVariant?->color_name, $initialVariant?->ram, $initialVariant?->storage])) ?: ($initialVariant?->sku ?? 'Tiêu chuẩn');
                        $prefillPreorderName = (string) old('customer_name', $preorderDefaultAddress?->receiver_name ?: ($authUser?->name ?? ''));
                        $prefillPreorderPhone = (string) old('customer_phone', $preorderDefaultAddress?->receiver_phone ?: ($authUser?->phone ?? ''));
                        $prefillPreorderEmail = (string) old('customer_email', $authUser?->email ?? '');
                        $prefillPreorderAddress = (string) old('shipping_address', $preorderDefaultAddress?->full_address ?? '');
                        $preorderAddressOptions = $preorderUserAddresses->map(static fn ($addr): array => [
                            'id' => (int) $addr->id,
                            'receiver_name' => (string) $addr->receiver_name,
                            'receiver_phone' => (string) $addr->receiver_phone,
                            'full_address' => (string) $addr->full_address,
                            'is_default' => (bool) $addr->is_default,
                        ])->values()->all();
                        $selectedPreorderAddressId = $preorderDefaultAddress ? (string) $preorderDefaultAddress->id : '';
                    @endphp
                    <div id="preorder-box"
                         x-data="{
                             openForm: {{ $errors->any() ? 'true' : 'false' }},
                             fulfillment: @js($defaultPreorderFulfillment),
                             customerName: @js($prefillPreorderName),
                             customerPhone: @js($prefillPreorderPhone),
                             shippingAddress: @js($prefillPreorderAddress),
                             savedAddresses: @js($preorderAddressOptions),
                             selectedAddressId: @js($selectedPreorderAddressId),
                             applySavedAddress(id) {
                                 const found = this.savedAddresses.find(a => String(a.id) === String(id));
                                 if (!found) return;
                                 if (found.receiver_name) this.customerName = found.receiver_name;
                                 if (found.receiver_phone) this.customerPhone = found.receiver_phone;
                                 if (found.full_address) this.shippingAddress = found.full_address;
                             }
                         }"
                         class="rounded-3xl border-2 border-indigo-200 bg-gradient-to-br from-indigo-50 via-white to-blue-50/60 p-5 space-y-4 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-600 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-white">
                                    <i class="fa-solid fa-rocket"></i> Pre-order sản phẩm sắp ra mắt
                                </span>
                                <p class="text-sm font-black text-slate-900">Đặt trước giữ suất — Mua &amp; thanh toán sớm trước {{ $product->preorderPriorityHours() }} giờ</p>
                                <p class="text-xs text-slate-600">Khách vãng lai cũng có thể đặt trước ngay (không cần đăng nhập). Khi hàng nhập về chính thức, cửa hàng sẽ gửi thông báo để bạn mua trước 1 ngày so với khách chưa đặt trước.</p>
                            </div>
                            @if ($product->preorder_release_at)
                                <div class="rounded-2xl border border-indigo-200 bg-white px-3.5 py-2 text-right shrink-0">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Đếm ngược mở bán</p>
                                    <p class="font-mono text-sm font-black text-indigo-950" data-preorder-countdown="{{ $product->preorder_release_at->toIso8601String() }}">
                                        Đang tính...
                                    </p>
                                    <p class="text-[10px] text-slate-500">Dự kiến: {{ $product->preorder_release_at->format('H:i d/m/Y') }}</p>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            @if ($product->preorder_perk_text)
                                <span class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-1.5 font-bold text-emerald-800">
                                    <i class="fa-solid fa-gift text-emerald-600"></i> {{ $product->preorder_perk_text }}
                                </span>
                            @endif
                            @if ($preorderRemainingSlots !== null)
                                <span class="inline-flex items-center gap-1.5 rounded-xl bg-white border border-slate-200 px-3 py-1.5 font-bold {{ $isPreorderFull ? 'text-rose-600' : 'text-slate-700' }}">
                                    {{ $isPreorderFull ? 'Đã hết suất đợt này' : "Còn {$preorderRemainingSlots} / {$product->preorder_limit} suất" }}
                                </span>
                            @endif
                        </div>

                        @if ($product->preorder_note)
                            <p class="text-xs text-slate-600 bg-white/80 border border-slate-200/80 rounded-xl px-3 py-2">{{ $product->preorder_note }}</p>
                        @endif

                        @if ($isPreorderFull)
                            <button type="button" disabled class="w-full rounded-full bg-slate-200 py-4 text-sm font-extrabold text-slate-500 cursor-not-allowed">
                                ĐÃ HẾT SUẤT ĐẶT TRƯỚC ĐỢT NÀY
                            </button>
                        @else
                            <button type="button"
                                    @click="openForm = !openForm"
                                    class="w-full rounded-full bg-indigo-600 hover:bg-indigo-700 py-4 px-5 text-sm font-black !text-white shadow-md shadow-indigo-500/25 transition flex flex-col items-center justify-center cursor-pointer">
                                <span><i class="fa-solid fa-rocket mr-1.5"></i> ĐẶT TRƯỚC NGAY — GIỮ SUẤT ƯU ĐÃI</span>
                                <span class="text-[10px] font-medium opacity-90">Miễn phí giữ suất · Không cần đăng nhập · Ưu tiên mua sớm 24h</span>
                            </button>

                            <form x-show="openForm" x-cloak action="{{ route('preorders.store') }}" method="POST" class="rounded-2xl border border-indigo-200 bg-white p-4 space-y-3.5 text-xs">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="product_variant_id" id="preorderVariantIdInput" value="{{ old('product_variant_id', $initialVariant?->id) }}">

                                <div class="flex items-center justify-between gap-2 rounded-xl bg-indigo-50/70 px-3 py-2 border border-indigo-100">
                                    <span class="text-slate-700">Phiên bản đang chọn: <strong id="preorderVariantSummary" class="text-indigo-900">{{ $initialVariantLabel }}</strong></span>
                                    <span class="text-[11px] font-semibold text-indigo-700">Có thể đổi màu/cấu hình bên trên</span>
                                </div>

                                @if ($authUser)
                                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-[11px] text-emerald-900 space-y-2">
                                        <p class="font-semibold">
                                            <i class="fa-solid fa-user-check mr-1 text-emerald-600"></i>
                                            Thông tin đã được tự động điền từ hồ sơ &amp; địa chỉ của bạn. Bạn có thể chỉnh sửa trực tiếp bên dưới nếu muốn thay đổi.
                                        </p>
                                        @if ($preorderUserAddresses->count() > 0)
                                            <div>
                                                <label class="block font-bold text-emerald-900 mb-1">Chọn nhanh từ sổ địa chỉ đã lưu</label>
                                                <select x-model="selectedAddressId"
                                                        @change="applySavedAddress($event.target.value)"
                                                        class="w-full rounded-lg border border-emerald-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                                                    @foreach ($preorderUserAddresses as $addr)
                                                        <option value="{{ $addr->id }}">
                                                            {{ $addr->receiver_name }} · {{ $addr->receiver_phone }} — {{ $addr->full_address }}@if($addr->is_default) (Mặc định)@endif
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                @if ($errors->any())
                                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-rose-700 space-y-0.5">
                                        @foreach ($errors->all() as $err)
                                            <p>• {{ $err }}</p>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Họ và tên *</label>
                                        <input type="text" name="customer_name" required x-model="customerName" value="{{ $prefillPreorderName }}" placeholder="Nguyễn Văn A"
                                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Số điện thoại *</label>
                                        <input type="text" name="customer_phone" required x-model="customerPhone" value="{{ $prefillPreorderPhone }}" placeholder="0901234567"
                                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Email nhận thông báo hàng về *</label>
                                        <input type="email" name="customer_email" required value="{{ $prefillPreorderEmail }}" placeholder="email@example.com"
                                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Số lượng giữ suất *</label>
                                        <select name="quantity" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                            @for ($q = 1; $q <= min(5, $preorderRemainingSlots ?? 5); $q++)
                                                <option value="{{ $q }}" @selected((int) old('quantity', 1) === $q)>{{ $q }} máy</option>
                                            @endfor
                                        </select>
                                    </div>
                                </div>

                                <div class="grid gap-2.5 sm:grid-cols-2">
                                    <label class="flex items-center gap-2 rounded-xl border p-2.5 cursor-pointer" :class="fulfillment === 'delivery' ? 'border-indigo-500 bg-indigo-50/40' : 'border-slate-200'">
                                        <input type="radio" name="fulfillment_preference" value="delivery" x-model="fulfillment">
                                        <span class="font-bold text-slate-800">Giao hàng tận nơi</span>
                                    </label>
                                    <label class="flex items-center gap-2 rounded-xl border p-2.5 cursor-pointer" :class="fulfillment === 'store_pickup' ? 'border-indigo-500 bg-indigo-50/40' : 'border-slate-200'">
                                        <input type="radio" name="fulfillment_preference" value="store_pickup" x-model="fulfillment">
                                        <span class="font-bold text-slate-800">Nhận tại chi nhánh</span>
                                    </label>
                                </div>

                                <div x-show="fulfillment === 'delivery'">
                                    <label class="block font-bold text-slate-700 mb-1">Địa chỉ giao hàng dự kiến *</label>
                                    <input type="text" name="shipping_address" :required="fulfillment === 'delivery'" x-model="shippingAddress" value="{{ $prefillPreorderAddress }}" placeholder="Số nhà, đường, phường/xã, tỉnh/thành phố..."
                                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                </div>

                                <div x-show="fulfillment === 'store_pickup'" x-cloak>
                                    <label class="block font-bold text-slate-700 mb-1">Chi nhánh dự kiến nhận máy *</label>
                                    <select name="preferred_branch_id" :required="fulfillment === 'store_pickup'" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                        <option value="">-- Chọn chi nhánh --</option>
                                        @foreach ($preorderBranches as $b)
                                            <option value="{{ $b->id }}" @selected(old('preferred_branch_id') == $b->id)>{{ $b->name }} — {{ $b->province }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Ghi chú thêm (tùy chọn)</label>
                                    <input type="text" name="note" value="{{ old('note') }}" placeholder="VD: Gọi báo trước khi giao..."
                                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                </div>

                                <button type="submit" class="w-full rounded-xl bg-indigo-600 hover:bg-indigo-700 py-3 text-xs font-black !text-white transition cursor-pointer">
                                    Xác nhận đăng ký Đặt trước &amp; Nhận mã ưu tiên
                                </button>
                            </form>
                        @endif
                    </div>

                {{-- PRE-ORDER PHASE: PRIORITY WINDOW (24h ưu tiên dành riêng cho khách đặt trước) --}}
                @elseif ($preorderPhase === 'priority_window')
                    <div class="rounded-3xl border-2 {{ $activePriorityPreorder ? 'border-emerald-300 bg-emerald-50/60' : 'border-amber-300 bg-amber-50/70' }} p-5 space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1">
                                <span class="inline-flex items-center gap-1.5 rounded-full {{ $activePriorityPreorder ? 'bg-emerald-600' : 'bg-amber-600' }} px-3 py-1 text-[10px] font-black uppercase tracking-wider text-white">
                                    <i class="fa-solid fa-bolt"></i> Mở bán ưu tiên {{ $product->preorderPriorityHours() }} giờ
                                </span>
                                @if ($activePriorityPreorder)
                                    <p class="text-sm font-black text-emerald-950">Suất ưu tiên <span class="font-mono">{{ $activePriorityPreorder->preorder_code }}</span> của bạn đã được mở khóa!</p>
                                    <p class="text-xs text-emerald-900">Bạn có thể xác nhận mua &amp; thanh toán ngay bây giờ trước khi mở bán đại trà.</p>
                                @else
                                    <p class="text-sm font-black text-amber-950">Đang mở bán độc quyền cho khách đã đặt trước</p>
                                    <p class="text-xs text-amber-900">Khách chưa đặt trước vui lòng đợi mở bán đại trà từ <strong>{{ $product->preorder_public_sale_at?->format('H:i d/m/Y') }}</strong>.</p>
                                @endif
                            </div>
                            @if ($product->preorder_public_sale_at)
                                <div class="rounded-2xl border border-amber-200 bg-white px-3.5 py-2 text-right shrink-0">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Mở bán đại trà sau</p>
                                    <p class="font-mono text-sm font-black text-amber-950" data-preorder-countdown="{{ $product->preorder_public_sale_at->toIso8601String() }}">
                                        Đang tính...
                                    </p>
                                </div>
                            @endif
                        </div>

                        @if ($activePriorityPreorder)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <a href="{{ route('preorders.claim', $activePriorityPreorder->access_token) }}"
                                   class="sm:col-span-2 w-full rounded-full bg-emerald-600 hover:bg-emerald-700 py-4 px-5 text-center text-sm font-black !text-white shadow-md transition">
                                    <i class="fa-solid fa-bag-shopping mr-1.5"></i> XÁC NHẬN MUA &amp; THANH TOÁN ƯU TIÊN NGAY
                                </a>
                                <button type="button" id="btnAddToCart" onclick="addToCart()"
                                        class="w-full bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-xs py-3 rounded-full transition cursor-pointer">
                                    <i class="fa-solid fa-cart-plus mr-1"></i> Thêm vào giỏ hàng
                                </button>
                                <button type="button" id="btnBuyNow" onclick="buyNow()"
                                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs py-3 rounded-full transition cursor-pointer">
                                    Vào giỏ hàng &amp; Checkout
                                </button>
                            </div>
                        @else
                            <div class="rounded-2xl border border-amber-200 bg-white p-4 space-y-2.5">
                                <p class="text-xs font-extrabold text-slate-900">Bạn đã đặt trước (kể cả khách vãng lai)? Mở khóa quyền mua ngay:</p>
                                <form action="{{ route('preorders.unlock') }}" method="POST" class="grid gap-2 sm:grid-cols-3">
                                    @csrf
                                    <input type="text" name="preorder_code" required placeholder="Mã PRE-..." class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono uppercase">
                                    <input type="text" name="customer_phone" required placeholder="SĐT đã đặt trước" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                    <button type="submit" class="rounded-xl bg-amber-600 hover:bg-amber-700 px-3 py-2 text-xs font-extrabold !text-white transition cursor-pointer">
                                        Mở khóa mua ưu tiên
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>

                {{-- NORMAL / PUBLIC SALE --}}
                @else
                    <!-- Action CTA Buttons (In-Stock vs Back-in-Stock Subscription) -->
                    <div id="inStockActions" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-4 {{ $initialStock <= 0 ? 'hidden' : '' }}">
                        <button
                            type="button"
                            id="btnAddToCart"
                            onclick="addToCart()"
                            @disabled($initialStock <= 0)
                            class="w-full bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-sm py-4 rounded-full shadow-md transition duration-200 flex items-center justify-center gap-2 group cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <i class="fa-solid fa-cart-plus text-base group-hover:scale-110 transition-transform"></i>
                            <span>Thêm vào giỏ hàng</span>
                        </button>
                        <button
                            type="button"
                            id="btnBuyNow"
                            onclick="buyNow()"
                            @disabled($initialStock <= 0)
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-sm py-4 rounded-full shadow-md shadow-blue-500/25 transition duration-200 flex flex-col items-center justify-center cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span>MUA NGAY VỚI GIÁ ƯU ĐÃI</span>
                            <span class="text-[10px] font-medium opacity-90">Giao hàng tận nơi hoặc nhận tại cửa hàng</span>
                        </button>
                    </div>
                @endif

                @if($initialVariant && ! $isPreorderLocked)
                    <div
                        id="backInStockPanel"
                        x-data="{
                            variantId: {{ (int) $initialVariant->id }},
                            variantLabel: @js($initialVariantLabel),
                            variantSku: @js((string) ($initialVariant->sku ?? '')),
                            stockQuantity: {{ $initialStock }},
                            formOpen: false,
                            submitting: false,
                            email: @js((string) (auth()->user()?->email ?? '')),
                            customerName: @js((string) (auth()->user()?->name ?? '')),
                            phone: @js((string) (auth()->user()?->phone ?? '')),
                            feedback: '',
                            feedbackType: '',
                            async submitForm(event) {
                                if (this.submitting) return;
                                this.submitting = true;
                                this.feedback = '';
                                this.feedbackType = '';

                                try {
                                    const csrfToken = document.querySelector('meta[name=\'csrf-token\']')?.getAttribute('content') || '';
                                    const formData = new FormData(event.target);
                                    formData.set('product_variant_id', String(this.variantId));

                                    const res = await fetch('{{ route('back-in-stock.subscribe') }}', {
                                        method: 'POST',
                                        headers: {
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': csrfToken,
                                        },
                                        body: formData,
                                    });

                                    const data = await res.json().catch(() => ({}));
                                    if (!res.ok) {
                                        this.feedbackType = 'error';
                                        this.feedback = Object.values(data.errors || {}).flat()[0] || data.message || 'Không thể đăng ký nhận thông báo lúc này.';
                                        return;
                                    }

                                    this.feedbackType = 'success';
                                    this.feedback = data.message || 'Đăng ký nhận thông báo thành công!';
                                    if (typeof window.showToast === 'function') {
                                        window.showToast(this.feedback, 'success');
                                    }
                                } catch (_) {
                                    this.feedbackType = 'error';
                                    this.feedback = 'Mất kết nối tới máy chủ. Vui lòng thử lại sau.';
                                } finally {
                                    this.submitting = false;
                                }
                            }
                        }"
                        x-on:product-variant-changed.window="
                            variantId = Number($event.detail.id || 0);
                            variantLabel = $event.detail.label || '';
                            variantSku = $event.detail.sku || '';
                            stockQuantity = Number($event.detail.stock_quantity || 0);
                            if (stockQuantity > 0) {
                                formOpen = false;
                            }
                            feedback = '';
                            feedbackType = '';
                        "
                        x-show="stockQuantity <= 0"
                        @if($initialStock > 0) style="display: none;" @endif
                        class="pt-4 space-y-3"
                    >
                        <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                                        <i class="fa-solid fa-bell text-sm"></i>
                                    </span>
                                    <div>
                                        <p class="text-sm font-extrabold text-slate-900">Phiên bản này hiện tạm hết hàng</p>
                                        <p class="text-xs text-slate-600">
                                            Đăng ký để nhận email &amp; thông báo ngay khi <strong x-text="variantLabel || variantSku"></strong> nhập kho trở lại.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <button
                                type="button"
                                id="btnOpenBackInStock"
                                @click="formOpen = !formOpen"
                                class="w-full bg-slate-900 hover:bg-blue-600 text-white font-extrabold text-sm py-3.5 px-5 rounded-full shadow-md transition duration-200 flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <i class="fa-solid fa-bell"></i>
                                <span x-text="formOpen ? 'Ẩn biểu mẫu đăng ký' : 'Đăng ký nhận thông báo khi có hàng'">Đăng ký nhận thông báo khi có hàng</span>
                            </button>

                            <form
                                x-show="formOpen"
                                x-cloak
                                @submit.prevent="submitForm($event)"
                                action="{{ route('back-in-stock.subscribe') }}"
                                method="POST"
                                class="rounded-2xl border border-slate-200 bg-white p-4 space-y-3 text-xs"
                            >
                                @csrf
                                <x-honeypot />
                                <input type="hidden" name="product_variant_id" :value="variantId">

                                <div class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2 border border-slate-100">
                                    <span class="text-slate-500">Phiên bản theo dõi:</span>
                                    <strong class="text-slate-900" x-text="variantLabel || variantSku"></strong>
                                </div>

                                <div class="space-y-1">
                                    <label for="bis_email" class="font-bold text-slate-700 block">
                                        Email nhận thông báo <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        id="bis_email"
                                        type="email"
                                        name="email"
                                        x-model="email"
                                        required
                                        placeholder="ban@example.com"
                                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:outline-hidden"
                                    >
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="space-y-1">
                                        <label for="bis_customer_name" class="font-bold text-slate-700 block">Họ tên (tùy chọn)</label>
                                        <input
                                            id="bis_customer_name"
                                            type="text"
                                            name="customer_name"
                                            x-model="customerName"
                                            maxlength="120"
                                            placeholder="Nguyễn Văn A"
                                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:outline-hidden"
                                        >
                                    </div>
                                    <div class="space-y-1">
                                        <label for="bis_phone" class="font-bold text-slate-700 block">Số điện thoại (tùy chọn)</label>
                                        <input
                                            id="bis_phone"
                                            type="text"
                                            name="phone"
                                            x-model="phone"
                                            maxlength="20"
                                            placeholder="09xx xxx xxx"
                                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:outline-hidden"
                                        >
                                    </div>
                                </div>

                                <div
                                    x-show="feedback !== ''"
                                    x-cloak
                                    :class="feedbackType === 'success' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200'"
                                    class="rounded-xl border px-3.5 py-2.5 text-xs font-semibold"
                                    x-text="feedback"
                                    role="status"
                                ></div>

                                <button
                                    type="submit"
                                    :disabled="submitting"
                                    class="w-full rounded-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs py-3 px-4 transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60"
                                >
                                    <i class="fa-solid" :class="submitting ? 'fa-spinner fa-spin' : 'fa-paper-plane'"></i>
                                    <span x-text="submitting ? 'Đang gửi đăng ký...' : 'Xác nhận nhận thông báo khi có hàng'"></span>
                                </button>
                            </form>
                        </div>
                    </div>
                @endif

                <!-- Trade-In CTA -->
                <a href="{{ route('trade-in.index', ['target_product' => $product->id]) }}"
                   class="w-full mt-2 py-3 px-4 rounded-2xl border border-amber-200 bg-amber-50/80 hover:bg-amber-100/80 text-amber-950 transition-colors flex items-center justify-between gap-3 group">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-arrows-rotate text-xs"></i>
                        </span>
                        <div class="text-left">
                            <p class="text-xs font-extrabold leading-tight">Thu cũ lên đời {{ $product->name }}</p>
                            <p class="text-[11px] text-amber-800">Định giá nhanh 30 giây · Trợ giá lên đời đến 3.000.000 đ</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-amber-700 group-hover:translate-x-0.5 transition-transform"></i>
                </a>
            </div>

            <!-- AI Summary Widget (Phân hệ AI D&D) -->
            @if($product->ai_summary)
                <div class="bg-gradient-to-br from-[#F5F3FF] to-[#EDE9FE] rounded-3xl p-6 md:p-8 text-slate-800 border border-purple-100 shadow-2xs relative overflow-hidden">
                    <div class="relative z-10 space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-xl bg-purple-100 border border-purple-200 flex items-center justify-center text-purple-600">
                                    <i class="fa-solid fa-wand-magic-sparkles text-sm"></i>
                                </div>
                                <h3 class="font-extrabold text-base tracking-tight text-slate-900">Tóm tắt thông minh bởi D&amp;D AI</h3>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider bg-white text-purple-700 border border-purple-200 px-2.5 py-1 rounded-full shadow-2xs">
                                Phân tích kỹ thuật tự động
                            </span>
                        </div>

                        <!-- Target Audience -->
                        @if(isset($product->ai_summary['target_users']))
                            <div class="bg-white/90 backdrop-blur-xs rounded-xl p-3 text-xs flex items-center gap-2 border border-purple-100 shadow-2xs">
                                <i class="fa-solid fa-user-check text-purple-600 text-sm"></i>
                                <span class="text-slate-700"><strong>Phù hợp nhất với:</strong> {{ $product->ai_summary['target_users'] }}</span>
                            </div>
                        @endif

                        <!-- Pros & Cons Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs pt-1">
                            <!-- Pros -->
                            <div class="space-y-2 bg-emerald-50/80 border border-emerald-200/80 rounded-2xl p-4">
                                <span class="font-bold text-emerald-800 uppercase tracking-wider flex items-center gap-1.5 text-[11px]">
                                    <i class="fa-solid fa-circle-check text-emerald-600"></i> Ưu điểm nổi trội
                                </span>
                                <ul class="space-y-1.5 text-slate-700">
                                    @foreach($product->ai_summary['pros'] ?? [] as $pro)
                                        <li class="flex items-start gap-1.5">
                                            <span class="text-emerald-600 font-bold">•</span>
                                            <span>{{ $pro }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <!-- Cons -->
                            <div class="space-y-2 bg-rose-50/80 border border-rose-200/80 rounded-2xl p-4">
                                <span class="font-bold text-rose-800 uppercase tracking-wider flex items-center gap-1.5 text-[11px]">
                                    <i class="fa-solid fa-circle-exclamation text-rose-600"></i> Lưu ý / Nhược điểm
                                </span>
                                <ul class="space-y-1.5 text-slate-700">
                                    @foreach($product->ai_summary['cons'] ?? [] as $con)
                                        <li class="flex items-start gap-1.5">
                                            <span class="text-rose-600 font-bold">•</span>
                                            <span>{{ $con }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>

    <!-- LOWER SECTION: Specs Table & Detailed Description -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 pt-6">

        <!-- Left: Product Overview Article (7 cols) -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white rounded-3xl border border-slate-200/90 p-6 md:p-8 shadow-xs space-y-4">
                <h3 class="text-lg font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-newspaper text-blue-600"></i> Đánh Giá Chi Tiết & Giới Thiệu Sản Phẩm
                </h3>
                <div class="prose prose-slate max-w-none text-sm leading-relaxed text-slate-700 space-y-4">
                    @if($product->description && $product->description !== strip_tags($product->description))
                        {!! \App\Support\HtmlSanitizer::clean($product->description) !!}
                    @elseif($product->description)
                        <p>{!! nl2br(e($product->description)) !!}</p>
                    @endif
                    <p>
                        Sản phẩm <strong>{{ $product->name }}</strong> là một trong những sản phẩm tiêu biểu của thương hiệu <strong>{{ $product->brand?->name }}</strong> tại phân khúc {{ strtolower($product->category?->name) }}. Được hoàn thiện với tiêu chuẩn khắt khe, tối ưu hóa trọng lượng chỉ <strong>{{ round($product->weight_grams / 1000, 2) }}kg</strong>, giúp người dùng dễ dàng mang theo di chuyển hằng ngày mà không lo cồng kềnh.
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 my-4">
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200">
                            <div class="font-bold text-slate-800 text-xs mb-1">Thiết kế công thái học</div>
                            <div class="text-slate-500 text-xs">Vỏ máy chế tác tinh xảo, tản nhiệt thông minh và đường viền siêu mỏng.</div>
                        </div>
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200">
                            <div class="font-bold text-slate-800 text-xs mb-1">Thời lượng pin bền bỉ</div>
                            <div class="text-slate-500 text-xs">Dung lượng {{ $product->battery_mah ? $product->battery_mah . 'mAh' : $product->battery_wh . 'Wh' }} cho trải nghiệm suốt ngày dài làm việc.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Full Technical Specifications Table (5 cols) -->
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-white rounded-3xl border border-slate-200/90 p-6 md:p-8 shadow-xs space-y-4">
                <h3 class="text-lg font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-microchip text-blue-600"></i> Bảng Thông Số Kỹ Thuật
                </h3>

                <div class="space-y-4 text-xs">
                    @foreach($specificationsByGroup as $groupName => $specs)
                        <div class="border border-slate-200 rounded-2xl overflow-hidden">
                            <div class="bg-slate-100/80 px-4 py-2.5 font-bold text-slate-800 uppercase tracking-wider">
                                {{ $groupName }}
                            </div>
                            <div class="divide-y divide-slate-100">
                                @foreach($specs as $item)
                                    <div class="px-4 py-2.5 flex justify-between gap-4">
                                        <span class="text-slate-500 font-medium">{{ $item->specification?->name ?? 'Thuộc tính' }}</span>
                                        <span class="text-slate-900 font-bold text-right">{{ $item->value_text }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <!-- Weight and Battery highlights -->
                    <div class="border border-slate-200 rounded-2xl overflow-hidden">
                        <div class="bg-slate-100/80 px-4 py-2.5 font-bold text-slate-800 uppercase tracking-wider">
                            Kích Thước & Trọng Lượng
                        </div>
                        <div class="divide-y divide-slate-100">
                            <div class="px-4 py-2.5 flex justify-between gap-4">
                                <span class="text-slate-500 font-medium">Trọng lượng thân máy</span>
                                <span class="text-slate-900 font-bold text-right">{{ round($product->weight_grams / 1000, 2) }} kg ({{ $product->weight_grams }}g)</span>
                            </div>
                            @if($product->battery_mah || $product->battery_wh)
                                <div class="px-4 py-2.5 flex justify-between gap-4">
                                    <span class="text-slate-500 font-medium">Dung lượng pin thực tế</span>
                                    <span class="text-slate-900 font-bold text-right">{{ $product->battery_mah ? $product->battery_mah . ' mAh' : $product->battery_wh . ' Wh' }}</span>
                                </div>
                            @endif
                            <div class="px-4 py-2.5 flex justify-between gap-4">
                                <span class="text-slate-500 font-medium">Thời hạn bảo hành</span>
                                <button type="button"
                                        data-open-warranty-policy
                                        aria-haspopup="dialog"
                                        class="text-right font-bold text-slate-900 hover:text-blue-700">
                                    {{ $product->warranty_months > 0 ? $product->warranty_months . ' tháng' : 'Không bảo hành' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- PRODUCT GIFTS & BUNDLES (COMBO MUA KÈM & QUÀ TẶNG KÈM) -->
    <div class="pt-6 space-y-6">
        @include('products.partials.product-gifts', ['productGifts' => $productGifts ?? collect()])
        @include('products.partials.product-bundles', ['productBundles' => $productBundles ?? collect()])
    </div>

    <!-- REVIEWS COMPONENT (THÀNH VIÊN 1 - GIAI ĐOẠN 5) -->
    @include('components.product-reviews', ['product' => $product])

    <!-- PRODUCT Q&A COMPONENT -->
    @include('components.product-questions', [
        'product' => $product,
        'productQuestions' => $productQuestions ?? collect(),
    ])

    <!-- RELATED PRODUCTS -->
    @if($relatedProducts->isNotEmpty())
        <div class="pt-8 space-y-4">
            <h3 class="text-xl font-black text-slate-900 tracking-tight">Sản Phẩm Cùng Phân Khúc</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($relatedProducts as $rel)
                    @php
                        $relImg = $rel->images->first()?->image_url ?? '/images/placeholder.svg';
                    @endphp
                    <a href="{{ route('products.show', $rel->slug) }}" class="tilt-card group bg-white rounded-3xl border border-slate-200/80 hover:border-slate-300 p-4 shadow-2xs transition block" data-tilt>
                        <div class="aspect-[4/3] bg-[#F1F5F9] rounded-2xl overflow-hidden mb-3">
                            <img src="{{ $relImg }}" alt="{{ $rel->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out" onerror="this.src='/images/placeholder.svg'">
                        </div>
                        <span class="text-[10px] font-bold uppercase text-blue-600">{{ $rel->brand?->name }}</span>
                        <div class="text-xs font-bold text-slate-900 line-clamp-2 mt-1 group-hover:text-blue-600 transition">{{ $rel->name }}</div>
                        <div class="text-sm font-black text-slate-900 mt-2">{{ number_format($rel->sale_price ?? $rel->base_price, 0, ',', '.') }}₫</div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <dialog id="product-warranty-policy"
            aria-labelledby="product-warranty-policy-title"
            class="w-[calc(100%-2rem)] max-w-3xl rounded-2xl p-0 shadow-2xl backdrop:bg-slate-950/60">
        <div class="max-h-[85vh] overflow-y-auto p-4 sm:p-6">
            <div class="mb-5 flex items-start justify-between gap-4">
                <h2 id="product-warranty-policy-title" class="text-lg font-bold text-slate-900">Chính sách bảo hành</h2>
                <button type="button"
                        data-close-warranty-policy
                        aria-label="Đóng chính sách bảo hành"
                        class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-900">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            @include('store.warranty._policy-details', ['policy' => $warrantyPolicy])
        </div>
    </dialog>

</div>
@endsection

@push('scripts')
<div
    id="product-page-data"
    data-variants="{{ $product->variants->toJson() }}"
    data-images="{{ $product->images->toJson() }}"
    data-initial-variant-id="{{ $initialVariant?->id ?? '' }}"
    data-cart-url="{{ route('cart.index') }}"
    hidden
></div>
<script>
    const productPageData = document.getElementById('product-page-data');
    const variants = JSON.parse(productPageData.dataset.variants);
    const images = JSON.parse(productPageData.dataset.images);
    const initialVariantId = Number(productPageData.dataset.initialVariantId || 0);
    const cartUrl = productPageData.dataset.cartUrl;
    let currentVariant = variants.find(v => v.id === initialVariantId) || (variants.length > 0 ? variants[0] : null);
    let currentAngleFilter = 'all';

    function formatVND(amount) {
        return new Intl.NumberFormat('vi-VN').format(amount) + '₫';
    }

    // ===== Build Gallery Thumbnails Dynamically =====
    function buildGalleryForVariant(variantId) {
        const container = document.getElementById('galleryThumbnails');
        // Filter images for this variant, falling back to same-color siblings or product gallery
        let variantImages = images.filter(img => img.variant_id === variantId);

        if (variantImages.length === 0) {
            const targetVariant = variants.find(v => v.id === variantId);
            const targetColor = (targetVariant?.color_name || '').trim().toLowerCase();
            if (targetColor) {
                const sameColorIds = new Set(
                    variants
                        .filter(v => (v.color_name || '').trim().toLowerCase() === targetColor)
                        .map(v => v.id)
                );
                variantImages = images.filter(img => sameColorIds.has(img.variant_id));
            }
        }

        if (variantImages.length === 0) {
            variantImages = images;
        }

        // Clear old thumbnails
        container.innerHTML = '';

        if (variantImages.length === 0) return;

        variantImages.forEach((img, index) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('data-variant-id', img.variant_id || '');
            btn.setAttribute('data-angle', img.angle_type);
            btn.className = 'gallery-thumb-btn shrink-0 w-16 h-16 rounded-xl border-2 overflow-hidden bg-[#F1F5F9] transition cursor-pointer '
                + (index === 0 ? 'border-blue-600 shadow-2xs' : 'border-slate-200 hover:border-slate-400');

            // Apply angle filter visibility
            if (currentAngleFilter !== 'all' && img.angle_type !== currentAngleFilter) {
                btn.style.display = 'none';
            }

            const imgEl = document.createElement('img');
            imgEl.src = img.image_url;
            imgEl.alt = 'Góc ' + img.angle_type;
            imgEl.className = 'w-full h-full object-cover';
            imgEl.onerror = function() { this.src = '/images/placeholder.svg'; };
            btn.appendChild(imgEl);

            btn.addEventListener('click', function() {
                selectGalleryImage(img.image_url, img.angle_type, img.variant_id, this);
            });

            container.appendChild(btn);
        });

        // Auto-select the first visible thumbnail
        const firstVisible = container.querySelector('.gallery-thumb-btn:not([style*="display: none"])');
        if (firstVisible) {
            firstVisible.click();
        }
    }

    // ===== Interactive Variant Selection =====
    function updateConfigButtonsUI() {
        if (!currentVariant) return;
        const activeColor = currentVariant.color_name || '';
        const activeConfigKey = `${currentVariant.ram || ''}|${currentVariant.storage || ''}`;

        document.querySelectorAll('.variant-btn').forEach(btn => {
            const ram = btn.dataset.ram || '';
            const storage = btn.dataset.storage || '';
            const cfgKey = btn.dataset.configKey || '';
            const matchForColor = variants.find(v => (v.color_name || '') === activeColor && (v.ram || '') === ram && (v.storage || '') === storage);
            const fallbackVariant = matchForColor || variants.find(v => (v.ram || '') === ram && (v.storage || '') === storage);

            const priceEl = btn.querySelector('.config-price');
            if (priceEl && fallbackVariant) {
                priceEl.textContent = formatVND(Number(fallbackVariant.sale_price ?? fallbackVariant.price ?? 0));
            }

            const isActive = cfgKey === activeConfigKey;
            btn.classList.toggle('border-blue-600', isActive);
            btn.classList.toggle('bg-blue-50/50', isActive);
            btn.classList.toggle('text-blue-700', isActive);
            btn.classList.toggle('shadow-xs', isActive);
            btn.classList.toggle('border-slate-200', !isActive);
            btn.classList.toggle('bg-white', !isActive);
            btn.classList.toggle('text-slate-700', !isActive);
            btn.classList.toggle('opacity-50', !matchForColor);
        });
    }

    function updateColorButtonsUI() {
        if (!currentVariant) return;
        const activeColor = currentVariant.color_name || '';
        const selectedColorEl = document.getElementById('selectedColorName');
        if (selectedColorEl) {
            selectedColorEl.textContent = activeColor;
        }
        document.querySelectorAll('.color-btn').forEach(btn => {
            const isActive = (btn.dataset.color || '') === activeColor;
            btn.classList.toggle('border-blue-600', isActive);
            btn.classList.toggle('bg-blue-50/50', isActive);
            btn.classList.toggle('text-blue-700', isActive);
            btn.classList.toggle('shadow-xs', isActive);
            btn.classList.toggle('border-slate-200', !isActive);
            btn.classList.toggle('bg-white', !isActive);
            btn.classList.toggle('text-slate-700', !isActive);
        });
    }

    function formatVariantLabel(variant) {
        if (!variant) return '';
        const parts = [variant.color_name, variant.ram, variant.storage]
            .map(v => String(v || '').trim())
            .filter(Boolean);
        return parts.length > 0 ? parts.join(' · ') : (variant.sku || '');
    }

    function syncStockActionUI(variant) {
        if (!variant) return;
        const stockQty = Number(variant.stock_quantity || 0);
        const inStock = stockQty > 0;

        const stockText = document.getElementById('stockText');
        const stockBadge = document.getElementById('stockBadge');
        const stockDot = document.getElementById('stockDot');
        const inStockActions = document.getElementById('inStockActions');
        const btnAddToCart = document.getElementById('btnAddToCart');
        const btnBuyNow = document.getElementById('btnBuyNow');

        if (stockText) {
            stockText.textContent = inStock
                ? `Còn hàng (${stockQty} máy sẵn tại kho)`
                : 'Tạm hết hàng';
        }

        if (stockBadge) {
            stockBadge.classList.toggle('bg-emerald-50', inStock);
            stockBadge.classList.toggle('text-emerald-700', inStock);
            stockBadge.classList.toggle('border-emerald-200', inStock);
            stockBadge.classList.toggle('bg-rose-50', !inStock);
            stockBadge.classList.toggle('text-rose-700', !inStock);
            stockBadge.classList.toggle('border-rose-200', !inStock);
        }

        if (stockDot) {
            stockDot.classList.toggle('bg-emerald-500', inStock);
            stockDot.classList.toggle('animate-pulse', inStock);
            stockDot.classList.toggle('bg-rose-500', !inStock);
        }

        if (inStockActions) {
            inStockActions.classList.toggle('hidden', !inStock);
        }
        if (btnAddToCart) {
            btnAddToCart.disabled = !inStock;
        }
        if (btnBuyNow) {
            btnBuyNow.disabled = !inStock;
        }

        window.dispatchEvent(new CustomEvent('product-variant-changed', {
            detail: {
                id: variant.id,
                sku: variant.sku || '',
                label: formatVariantLabel(variant),
                stock_quantity: stockQty,
            },
        }));
    }

    function selectVariant(variantId) {
        const found = variants.find(v => v.id === variantId);
        if (!found) return;
        currentVariant = found;

        updateColorButtonsUI();
        updateConfigButtonsUI();

        const effectiveSalePrice = Number(currentVariant.sale_price ?? currentVariant.price ?? 0);
        const effectiveBasePrice = Number(currentVariant.price ?? effectiveSalePrice);

        // Update Price and SKU
        document.getElementById('skuDisplay').textContent = currentVariant.sku;
        document.getElementById('salePriceDisplay').textContent = formatVND(effectiveSalePrice);

        const loyaltyEstimateEl = document.getElementById('loyaltyEstimate');
        const loyaltyPointsEl = document.getElementById('estimatedLoyaltyPoints');
        if (loyaltyEstimateEl && loyaltyPointsEl) {
            const multiplier = Number(loyaltyEstimateEl.dataset.multiplierBasisPoints || '10000');
            const vndPerPoint = Number(loyaltyEstimateEl.dataset.vndPerPoint || '10000');
            const estimatedPoints = Math.floor((effectiveSalePrice * multiplier) / (10000 * vndPerPoint));
            loyaltyPointsEl.textContent = new Intl.NumberFormat('vi-VN').format(estimatedPoints) + ' điểm';
        }

        const basePriceEl = document.getElementById('basePriceDisplay');
        const discountBadgeEl = document.getElementById('discountBadge');

        if (effectiveBasePrice > effectiveSalePrice) {
            basePriceEl.textContent = formatVND(effectiveBasePrice);
            basePriceEl.classList.remove('hidden');
            const diff = effectiveBasePrice - effectiveSalePrice;
            discountBadgeEl.textContent = 'Tiết kiệm ' + formatVND(diff);
            discountBadgeEl.classList.remove('hidden');
        } else {
            basePriceEl.classList.add('hidden');
            discountBadgeEl.classList.add('hidden');
        }

        // Update Pre-order selected variant input & label if present
        const preorderVariantInput = document.getElementById('preorderVariantIdInput');
        const preorderVariantSummary = document.getElementById('preorderVariantSummary');
        if (preorderVariantInput) {
            preorderVariantInput.value = String(currentVariant.id);
        }
        if (preorderVariantSummary) {
            const parts = [currentVariant.color_name, currentVariant.ram, currentVariant.storage].filter(Boolean);
            preorderVariantSummary.textContent = parts.length > 0 ? parts.join(' / ') : (currentVariant.sku || 'Tiêu chuẩn');
        }

        // Update Stock status & Back-in-stock CTA (skip overwriting when locked in Pre-order open/priority mode)
        const isPreorderLocked = {{ in_array($preorderPhase ?? 'none', ['open', 'priority_window'], true) ? 'true' : 'false' }};
        if (!isPreorderLocked) {
            syncStockActionUI(currentVariant);
        }

        // Update Branch stock list
        const branchBox = document.getElementById('branchStockBox');
        const branchList = document.getElementById('branchStockList');
        if (branchBox && branchList) {
            const branchInvs = (currentVariant.branch_inventories || []).filter(inv => inv && inv.branch && inv.stock_quantity > 0);
            const esc = (val) => window.escapeHtml
                ? window.escapeHtml(val)
                : String(val ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
            if (branchInvs.length > 0) {
                branchList.innerHTML = branchInvs.map(inv => `
                    <li class="flex items-center justify-between gap-2 bg-white px-3 py-1.5 rounded-xl border border-slate-100">
                        <span><strong class="text-slate-800">${esc(inv.branch.name)}</strong> (${esc(inv.branch.province)})</span>
                        <span class="font-bold text-emerald-600 shrink-0">Còn ${parseInt(inv.stock_quantity, 10) || 0}</span>
                    </li>
                `).join('');
                branchBox.classList.remove('hidden');
            } else {
                branchList.innerHTML = '';
                branchBox.classList.add('hidden');
            }
        }

        // ★ Rebuild the gallery thumbnails for this variant's images
        buildGalleryForVariant(variantId);
    }

    // ===== Real-time đồng bộ tồn kho & tổng đã bán sản phẩm =====
    (function initProductLiveStockSync() {
        const productId = {{ (int) $product->id }};
        let isSyncingStock = false;

        async function refreshProductLiveStock() {
            if (isSyncingStock || document.visibilityState === 'hidden') return;
            isSyncingStock = true;
            try {
                const res = await fetch(`/api/products/${productId}/live-stock`, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                if (!res.ok) return;
                const data = await res.json();

                const soldEl = document.getElementById('productTotalSold');
                if (soldEl && typeof data.total_sold === 'number') {
                    soldEl.textContent = String(data.total_sold);
                }

                const liveVariants = data.variants || {};
                variants.forEach((v) => {
                    const live = liveVariants[String(v.id)];
                    if (!live) return;
                    v.stock_quantity = live.stock_quantity;
                    v.branch_inventories = live.branch_inventories || [];
                });

                if (currentVariant && liveVariants[String(currentVariant.id)]) {
                    const liveCur = liveVariants[String(currentVariant.id)];
                    currentVariant.stock_quantity = liveCur.stock_quantity;
                    currentVariant.branch_inventories = liveCur.branch_inventories || [];

                    const isPreorderLocked = {{ in_array($preorderPhase ?? 'none', ['open', 'priority_window'], true) ? 'true' : 'false' }};
                    if (!isPreorderLocked) {
                        syncStockActionUI(currentVariant);
                    }

                    const branchBox = document.getElementById('branchStockBox');
                    const branchList = document.getElementById('branchStockList');
                    if (branchBox && branchList) {
                        const branchInvs = (currentVariant.branch_inventories || []).filter(inv => inv && inv.branch && inv.stock_quantity > 0);
                        const esc = (val) => window.escapeHtml
                            ? window.escapeHtml(val)
                            : String(val ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
                        if (branchInvs.length > 0) {
                            branchList.innerHTML = branchInvs.map(inv => `
                                <li class="flex items-center justify-between gap-2 bg-white px-3 py-1.5 rounded-xl border border-slate-100">
                                    <span><strong class="text-slate-800">${esc(inv.branch.name)}</strong> (${esc(inv.branch.province)})</span>
                                    <span class="font-bold text-emerald-600 shrink-0">Còn ${parseInt(inv.stock_quantity, 10) || 0}</span>
                                </li>
                            `).join('');
                            branchBox.classList.remove('hidden');
                        } else {
                            branchList.innerHTML = '';
                            branchBox.classList.add('hidden');
                        }
                    }
                }
            } catch (_) {
                // Bỏ qua lỗi mạng tạm thời
            } finally {
                isSyncingStock = false;
            }
        }

        setInterval(refreshProductLiveStock, 8000);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                refreshProductLiveStock();
            }
        });
        window.addEventListener('pageshow', refreshProductLiveStock);
    })();

    // ===== Color Swatch Selection =====
    function selectColor(colorName) {
        const currentRam = currentVariant?.ram || '';
        const currentStorage = currentVariant?.storage || '';

        const matchedVariant =
            variants.find(v => (v.color_name || '') === colorName && (v.ram || '') === currentRam && (v.storage || '') === currentStorage)
            || variants.find(v => (v.color_name || '') === colorName);

        if (matchedVariant) {
            selectVariant(matchedVariant.id);
        }
    }

    // ===== Hardware Config Selection =====
    function selectConfig(ram, storage) {
        const currentColor = currentVariant?.color_name || '';

        const matchedVariant =
            variants.find(v => (v.color_name || '') === currentColor && (v.ram || '') === ram && (v.storage || '') === storage)
            || variants.find(v => (v.ram || '') === ram && (v.storage || '') === storage);

        if (matchedVariant) {
            selectVariant(matchedVariant.id);
        }
    }

    // ===== Gallery helpers =====
    function switchMainImage(url, angle) {
        const mainImg = document.getElementById('mainProductImage');
        mainImg.style.opacity = '0';
        setTimeout(() => {
            mainImg.src = url;
            mainImg.style.opacity = '1';
        }, 150);

        const badge = document.getElementById('activeAngleBadge');
        if (badge) {
            const labelMap = { main: 'Mặt trước', back: 'Mặt sau', ports: 'Cổng kết nối' };
            badge.textContent = 'Góc: ' + (labelMap[angle] || angle);
        }
    }

    function selectGalleryImage(url, angle, variantId, btnElement) {
        switchMainImage(url, angle);
        document.querySelectorAll('.gallery-thumb-btn').forEach(btn => {
            btn.classList.remove('border-blue-600', 'bg-blue-50/30');
            btn.classList.add('border-slate-200');
        });
        if (btnElement) {
            btnElement.classList.add('border-blue-600', 'bg-blue-50/30');
            btnElement.classList.remove('border-slate-200');
        }
    }

    function filterGalleryAngle(angle) {
        currentAngleFilter = angle;

        document.querySelectorAll('.gallery-angle-btn').forEach(btn => {
            btn.classList.remove('bg-white', 'text-blue-600', 'shadow-xs');
            btn.classList.add('hover:text-blue-600');
        });
        const activeBtn = document.querySelector(`.gallery-angle-btn[data-angle="${angle}"]`);
        if (activeBtn) {
            activeBtn.classList.add('bg-white', 'text-blue-600', 'shadow-xs');
            activeBtn.classList.remove('hover:text-blue-600');
        }

        const thumbs = document.querySelectorAll('.gallery-thumb-btn');
        thumbs.forEach(t => {
            if (angle === 'all' || t.getAttribute('data-angle') === angle) {
                t.style.display = 'block';
            } else {
                t.style.display = 'none';
            }
        });

        // Pick first visible thumb
        const firstVisible = Array.from(thumbs).find(t => t.style.display !== 'none');
        if (firstVisible) {
            firstVisible.click();
        }
    }

    // ===== Real Add to Cart & Buy Now Integration =====
    async function addToCart() {
        if (!currentVariant) {
            window.showToast('Vui lòng chọn cấu hình sản phẩm trước khi mua', 'error');
            return;
        }

        const btn = document.getElementById('btnAddToCart');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang thêm...</span>';
        btn.disabled = true;

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('/cart/add', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    variant_id: currentVariant.id,
                    quantity: 1
                })
            });

            if (res.redirected) {
                window.location.href = res.url;
                return;
            }

            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const msg = Object.values(data.errors || {}).flat()[0] || data.message || 'Không thể thêm sản phẩm vào giỏ hàng.';
                window.showToast(msg, 'error');
                return;
            }

            // Fly product photo to cart and update badge on impact
            const badges = document.querySelectorAll('[data-cart-count]');
            const current = badges.length > 0 ? (parseInt(badges[0].textContent.trim(), 10) || 0) : 0;
            const nextCount = typeof data.cart_count !== 'undefined' ? Number(data.cart_count) : current + 1;

            if (window.DndAddToCartEffect && typeof window.DndAddToCartEffect.trigger === 'function') {
                window.DndAddToCartEffect.trigger(btn, nextCount, '#mainProductImage');
            } else {
                badges.forEach(badge => {
                    badge.textContent = nextCount;
                });
            }

            window.showToast(`Đã thêm ${currentVariant.sku || 'sản phẩm'} vào giỏ hàng!`, 'success');
        } catch (e) {
            window.location.href = '/cart';
        } finally {
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    }

    async function buyNow() {
        if (!currentVariant) {
            window.showToast('Vui lòng chọn phiên bản sản phẩm', 'error');
            return;
        }

        const btn = document.getElementById('btnBuyNow');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<span>Đang chuyển sang giỏ hàng...</span>';
        btn.disabled = true;

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('/cart/add', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    variant_id: currentVariant.id,
                    quantity: 1
                })
            });

            if (res.redirected) {
                window.location.href = res.url;
                return;
            }

            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const msg = Object.values(data.errors || {}).flat()[0] || data.message || 'Không thể thêm sản phẩm vào giỏ hàng.';
                window.showToast(msg, 'error');
                btn.innerHTML = originalText;
                btn.disabled = false;
                return;
            }

            window.location.href = cartUrl;
        } catch (e) {
            window.location.href = cartUrl;
        }
    }

    if (currentVariant) {
        buildGalleryForVariant(currentVariant.id);
    }

    (function initProductPreorderCountdown() {
        const nodes = document.querySelectorAll('[data-preorder-countdown]');
        if (!nodes.length) return;

        function render() {
            const now = Date.now();
            nodes.forEach((el) => {
                const targetMs = Date.parse(el.dataset.preorderCountdown || '');
                if (Number.isNaN(targetMs)) return;
                const diff = Math.max(0, Math.floor((targetMs - now) / 1000));
                if (diff <= 0) {
                    el.textContent = 'Đã đến giờ mở bán!';
                    return;
                }
                const days = Math.floor(diff / 86400);
                const hours = Math.floor((diff % 86400) / 3600);
                const mins = Math.floor((diff % 3600) / 60);
                const secs = diff % 60;
                const pad = (n) => String(n).padStart(2, '0');
                el.textContent = days > 0
                    ? `${days} ngày ${pad(hours)}:${pad(mins)}:${pad(secs)}`
                    : `${pad(hours)}:${pad(mins)}:${pad(secs)}`;
            });
        }

        render();
        setInterval(render, 1000);
    })();

    const warrantyPolicyDialog = document.getElementById('product-warranty-policy');
    document.querySelectorAll('[data-open-warranty-policy]').forEach((button) => {
        button.addEventListener('click', () => warrantyPolicyDialog?.showModal());
    });
    document.querySelector('[data-close-warranty-policy]')?.addEventListener('click', () => {
        warrantyPolicyDialog?.close();
    });
    warrantyPolicyDialog?.addEventListener('click', (event) => {
        if (event.target === warrantyPolicyDialog) {
            warrantyPolicyDialog.close();
        }
    });
</script>
@endpush
