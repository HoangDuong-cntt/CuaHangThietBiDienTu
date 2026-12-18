@props([
    'leftBanners' => collect(),
    'rightBanners' => collect(),
    'couponsMap' => [],
])

@php
    $rails = [
        'left' => [
            'banners' => $leftBanners,
            'positionClass' => 'left-[calc(50%-640px-136px)] min-[1640px]:left-[calc(50%-640px-192px)] min-[1840px]:left-[calc(50%-640px-252px)]',
            'closeAlignClass' => 'self-start',
            'label' => 'Banner quảng cáo bên trái',
        ],
        'right' => [
            'banners' => $rightBanners,
            'positionClass' => 'right-[calc(50%-640px-136px)] min-[1640px]:right-[calc(50%-640px-192px)] min-[1840px]:right-[calc(50%-640px-252px)]',
            'closeAlignClass' => 'self-end',
            'label' => 'Banner quảng cáo bên phải',
        ],
    ];
@endphp

@foreach ($rails as $side => $rail)
    @if ($rail['banners']->isNotEmpty())
        @php
            $count = $rail['banners']->count();
            $cardHeightClass = $count === 1
                ? 'h-[420px] min-[1640px]:h-[480px] min-[1840px]:h-[540px]'
                : ($count === 2
                    ? 'h-[240px] min-[1640px]:h-[280px] min-[1840px]:h-[320px]'
                    : 'h-[190px] min-[1640px]:h-[215px] min-[1840px]:h-[245px]');
        @endphp
        <div
            id="sticky-side-rail-{{ $side }}"
            data-side-banner-rail="{{ $side }}"
            class="pointer-events-none absolute inset-y-0 {{ $rail['positionClass'] }} z-20 hidden 2xl:block w-[124px] min-[1640px]:w-[176px] min-[1840px]:w-[232px] pt-6 pb-6"
        >
            <aside
                aria-label="{{ $rail['label'] }}"
                class="pointer-events-auto sticky top-32 flex flex-col gap-3 max-h-[calc(100vh-9.5rem)]"
            >
                <button
                    type="button"
                    data-close-side-rail="{{ $side }}"
                    title="Ẩn banner bên này"
                    aria-label="Ẩn {{ strtolower($rail['label']) }}"
                    class="{{ $rail['closeAlignClass'] }} inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/95 hover:bg-slate-900 text-slate-500 hover:text-white border border-slate-200/90 shadow-xs text-[10px] min-[1840px]:text-[11px] font-bold transition-colors cursor-pointer"
                >
                    <i class="fa-solid fa-xmark text-[9px]"></i>
                    <span>Ẩn</span>
                </button>

                <div class="flex flex-col gap-3 overflow-y-auto pr-0.5">
                    @foreach ($rail['banners'] as $banner)
                        @php
                            $attachedCoupon = $banner->coupon_id ? ($couponsMap[$banner->coupon_id] ?? null) : null;
                        @endphp
                        <div
                            class="group relative {{ $cardHeightClass }} w-full shrink-0 rounded-2xl overflow-hidden bg-slate-900 border border-slate-200/80 shadow-lg hover:shadow-2xl hover:-translate-y-0.5 transition-all duration-300"
                            data-banner-impression="{{ $banner->id }}"
                        >
                            <a
                                href="{{ route('banners.go', $banner) }}"
                                @if ($banner->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif
                                class="block w-full h-full relative"
                            >
                                <img
                                    src="{{ $banner->image_url }}"
                                    alt="{{ $banner->alt_text ?: $banner->title }}"
                                    loading="lazy"
                                    class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500"
                                >

                                @if ($banner->show_overlay)
                                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/92 via-slate-950/45 to-slate-950/15 p-3 min-[1840px]:p-4 flex flex-col justify-between">
                                        <div class="flex items-start justify-between gap-1.5">
                                            @if (! empty($banner->badge_text))
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full {{ $banner->themeBadgeClass() }} text-[9px] min-[1840px]:text-[10px] font-black uppercase tracking-wider shadow-xs">
                                                    {{ $banner->badge_text }}
                                                </span>
                                            @endif
                                        </div>

                                        <div class="space-y-1.5">
                                            <p class="text-xs min-[1640px]:text-sm min-[1840px]:text-[15px] font-extrabold text-white leading-snug line-clamp-2 drop-shadow-xs">
                                                {{ $banner->title }}
                                            </p>
                                            @if (! empty($banner->subtitle) && $count <= 2)
                                                <p class="text-[10px] min-[1640px]:text-[11px] min-[1840px]:text-xs text-slate-200/95 leading-snug line-clamp-2">
                                                    {{ $banner->subtitle }}
                                                </p>
                                            @endif
                                            <div class="pt-1 flex items-center justify-between gap-1.5">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full {{ $banner->themeCtaClass() }} text-[10px] min-[1840px]:text-[11px] font-bold shadow-xs">
                                                    <span>{{ $banner->cta_text ?: 'Xem ngay' }}</span>
                                                    <i class="fa-solid fa-arrow-right text-[9px]"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </a>

                            @if ($attachedCoupon)
                                <button
                                    type="button"
                                    onclick="event.stopPropagation(); window.copyPromoCode && window.copyPromoCode('{{ $attachedCoupon->code }}')"
                                    title="Sao chép mã {{ $attachedCoupon->code }}"
                                    class="absolute top-2.5 right-2.5 z-10 px-2 py-0.5 rounded-md bg-white/95 hover:bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-mono font-extrabold shadow-xs transition-colors cursor-pointer"
                                >
                                    {{ $attachedCoupon->code }}
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </aside>
        </div>
    @endif
@endforeach

@if ($leftBanners->isNotEmpty() || $rightBanners->isNotEmpty())
    <script>
        (function setupStickySideBanners() {
            ['left', 'right'].forEach((side) => {
                const rail = document.getElementById('sticky-side-rail-' + side);
                if (!rail) return;

                const storageKey = 'dnd_side_rail_closed_' + side;
                try {
                    if (window.sessionStorage && window.sessionStorage.getItem(storageKey) === '1') {
                        rail.style.display = 'none';
                        return;
                    }
                } catch {}

                const closeBtn = rail.querySelector('[data-close-side-rail="' + side + '"]');
                if (closeBtn) {
                    closeBtn.addEventListener('click', () => {
                        rail.style.display = 'none';
                        try {
                            window.sessionStorage && window.sessionStorage.setItem(storageKey, '1');
                        } catch {}
                    });
                }
            });
        })();
    </script>
@endif
