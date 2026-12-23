@props([
    'theme' => [],
])

@php
    $themeKey = (string) ($theme['key'] ?? 'default');
    $greeting = trim((string) ($theme['greeting'] ?? ''));
    $badge = (string) ($theme['banner_badge'] ?? '');
    $hasOrnaments = (bool) ($theme['has_ornaments'] ?? false) && $themeKey !== 'default';
    $hasFalling = (bool) ($theme['has_falling_effects'] ?? false);
    $userToggleEnabled = (bool) ($theme['user_toggle_enabled'] ?? true);
    $particleCount = (int) ($theme['particle_count'] ?? 0);

    $particles = [];
    if ($hasFalling && $particleCount > 0) {
        for ($i = 0; $i < $particleCount; $i++) {
            $left = round(3 + (($i * 37) % 94) + (($i % 3) * 0.7), 1);
            $size = $themeKey === 'tet' ? (12 + ($i % 4) * 2) : (10 + ($i % 4) * 2);
            $duration = 9 + ($i % 6) * 1.4;
            $delay = -round(($i * 1.35) % $duration, 2);
            $drift = (($i % 2 === 0 ? 1 : -1) * (16 + ($i % 4) * 8)).'px';
            $opacity = number_format(0.55 + (($i % 4) * 0.1), 2, '.', '');

            $particles[] = [
                'left' => $left.'%',
                'size' => $size.'px',
                'duration' => $duration.'s',
                'delay' => $delay.'s',
                'drift' => $drift,
                'opacity' => $opacity,
            ];
        }
    }

    // Inline SVG Ông già Noel (Noel)
    $santaSvg = <<<'SVG'
<svg viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
  <ellipse cx="48" cy="87" rx="25" ry="5" fill="#0f172a" fill-opacity="0.1"/>
  <!-- Thân áo đỏ -->
  <path d="M24 84c0-15 10-25 24-25s24 10 24 25H24Z" fill="#dc2626"/>
  <rect x="44" y="60" width="8" height="24" rx="2" fill="#ffffff"/>
  <rect x="24" y="73" width="48" height="5" fill="#1e293b"/>
  <rect x="42" y="72" width="12" height="7" rx="1.5" fill="#fbbf24" stroke="#b45309" stroke-width="1"/>
  <!-- Mặt & râu -->
  <circle cx="48" cy="43" r="16" fill="#fed7aa"/>
  <circle cx="32" cy="44" r="3.5" fill="#fdba74"/>
  <circle cx="64" cy="44" r="3.5" fill="#fdba74"/>
  <!-- Mắt & má hồng -->
  <circle cx="42" cy="41" r="2" fill="#1e293b"/>
  <circle cx="54" cy="41" r="2" fill="#1e293b"/>
  <circle cx="38" cy="45" r="2.6" fill="#fb7185" fill-opacity="0.5"/>
  <circle cx="58" cy="45" r="2.6" fill="#fb7185" fill-opacity="0.5"/>
  <!-- Bộ râu trắng -->
  <path d="M31 45c0 12 7 21 17 21s17-9 17-21c-3 3-8 4-17 4s-14-1-17-4Z" fill="#ffffff" stroke="#e2e8f0" stroke-width="1"/>
  <path d="M39 48c3 2.5 6 2 9 0 3 2 6 2.5 9 0" fill="#ffffff" stroke="#cbd5e1" stroke-width="1" stroke-linecap="round"/>
  <circle cx="48" cy="46" r="3.2" fill="#ef4444"/>
  <!-- Mũ Noel -->
  <path d="M30 33c2-13 13-22 26-21 10 1 17 7 19 15-4-4-10-5-14-2-2 1.5-3 4-3 8H30Z" fill="#dc2626"/>
  <rect x="28" y="29" width="38" height="7" rx="3.5" fill="#ffffff" stroke="#e2e8f0" stroke-width="1"/>
  <circle cx="75" cy="28" r="4.5" fill="#ffffff" stroke="#e2e8f0" stroke-width="1"/>
  <!-- Hộp quà nhỏ -->
  <rect x="63" y="65" width="15" height="14" rx="2.5" fill="#16a34a"/>
  <path d="M70.5 65v14M63 72h15" stroke="#fde047" stroke-width="2"/>
</svg>
SVG;

    // Inline SVG Người tuyết (Noel)
    $snowmanSvg = <<<'SVG'
<svg viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
  <ellipse cx="48" cy="88" rx="24" ry="5" fill="#0f172a" fill-opacity="0.1"/>
  <!-- Cành tay -->
  <path d="M27 60 14 50M18 53l-3-5M69 60l13-10M78 53l3-5" stroke="#78350f" stroke-width="2.6" stroke-linecap="round"/>
  <!-- Thân dưới & đầu -->
  <circle cx="48" cy="68" r="19" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.5"/>
  <circle cx="48" cy="41" r="14" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.5"/>
  <!-- Nút áo -->
  <circle cx="48" cy="63" r="2.2" fill="#334155"/>
  <circle cx="48" cy="71" r="2.2" fill="#334155"/>
  <circle cx="48" cy="79" r="2.2" fill="#334155"/>
  <!-- Khăn quàng đỏ -->
  <rect x="35" y="51" width="26" height="6" rx="3" fill="#dc2626"/>
  <path d="M53 55h7l3 13h-7l-3-13Z" fill="#b91c1c"/>
  <path d="M54 61h7" stroke="#fde047" stroke-width="1.5"/>
  <!-- Khuôn mặt -->
  <circle cx="43" cy="39" r="2" fill="#0f172a"/>
  <circle cx="53" cy="39" r="2" fill="#0f172a"/>
  <circle cx="39" cy="43" r="2.4" fill="#fda4af" fill-opacity="0.6"/>
  <circle cx="57" cy="43" r="2.4" fill="#fda4af" fill-opacity="0.6"/>
  <!-- Mũi cà rốt -->
  <path d="M48 41l10 2.5-10 2.5V41Z" fill="#f97316"/>
  <path d="M43 47c3 2 7 2 10 0" stroke="#334155" stroke-width="1.5" stroke-linecap="round"/>
  <!-- Mũ phớt -->
  <rect x="33" y="25" width="30" height="4" rx="2" fill="#1e293b"/>
  <rect x="38" y="13" width="20" height="13" rx="2.5" fill="#0f172a"/>
  <rect x="38" y="22" width="20" height="3" fill="#dc2626"/>
</svg>
SVG;

    // Inline SVG Đầu Lân (Tết)
    $lionSvg = <<<'SVG'
<svg viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
  <ellipse cx="48" cy="88" rx="26" ry="5" fill="#7c2d12" fill-opacity="0.12"/>
  <!-- Dây ruy băng đỏ hai bên -->
  <path d="M23 64c-5 8-5 16-2 21M73 64c5 8 5 16 2 21" stroke="#dc2626" stroke-width="4" stroke-linecap="round"/>
  <!-- Tai lân -->
  <ellipse cx="22" cy="38" rx="8" ry="11" transform="rotate(-18 22 38)" fill="#f59e0b" stroke="#b91c1c" stroke-width="2"/>
  <ellipse cx="74" cy="38" rx="8" ry="11" transform="rotate(18 74 38)" fill="#f59e0b" stroke="#b91c1c" stroke-width="2"/>
  <!-- Đầu lân đỏ son -->
  <path d="M22 44c0-17 11-28 26-28s26 11 26 28c0 14-8 23-26 23S22 58 22 44Z" fill="#dc2626" stroke="#991b1b" stroke-width="2"/>
  <!-- Sừng vàng & quả cầu trán -->
  <path d="M44 16 48 6l4 10h-8Z" fill="#fbbf24" stroke="#b45309" stroke-width="1.5" stroke-linejoin="round"/>
  <circle cx="48" cy="24" r="5" fill="#fde047" stroke="#b45309" stroke-width="1.5"/>
  <!-- Lông mày bờm trắng vàng -->
  <path d="M27 36c4-6 11-7 16-3" stroke="#fef3c7" stroke-width="4.5" stroke-linecap="round"/>
  <path d="M69 36c-4-6-11-7-16-3" stroke="#fef3c7" stroke-width="4.5" stroke-linecap="round"/>
  <!-- Mắt lân sáng -->
  <ellipse cx="37" cy="43" rx="6" ry="5" fill="#ffffff"/>
  <ellipse cx="59" cy="43" rx="6" ry="5" fill="#ffffff"/>
  <circle cx="38" cy="43" r="2.8" fill="#0f172a"/>
  <circle cx="58" cy="43" r="2.8" fill="#0f172a"/>
  <circle cx="39" cy="42" r="1" fill="#ffffff"/>
  <circle cx="59" cy="42" r="1" fill="#ffffff"/>
  <!-- Mũi vàng & má -->
  <ellipse cx="48" cy="49" rx="6.5" ry="4.5" fill="#fbbf24" stroke="#b45309" stroke-width="1.2"/>
  <circle cx="29" cy="51" r="4" fill="#f59e0b"/>
  <circle cx="67" cy="51" r="4" fill="#f59e0b"/>
  <!-- Miệng cười & viền râu -->
  <path d="M33 56c4 7 26 7 30 0" fill="#7f1d1d" stroke="#fde047" stroke-width="2" stroke-linecap="round"/>
  <path d="M25 62c6 6 12 8 23 8s17-2 23-8" stroke="#fef3c7" stroke-width="5" stroke-linecap="round" stroke-dasharray="1 6"/>
  <!-- Liễn chúc Tết nhỏ -->
  <rect x="40" y="70" width="16" height="17" rx="2.5" fill="#b91c1c" stroke="#fbbf24" stroke-width="1.5"/>
  <path d="M45 76h6M48 74v8M44 82h8" stroke="#fde047" stroke-width="1.5" stroke-linecap="round"/>
</svg>
SVG;
@endphp

@if($themeKey !== 'default')
    <div id="seasonal-theme-root"
         class="relative"
         data-seasonal-active="{{ $themeKey }}"
         x-data="{
             muted: false,
             init() {
                 try {
                     this.muted = window.localStorage.getItem('dd_seasonal_effects_muted') === '1';
                 } catch (e) {
                     this.muted = false;
                 }
             },
             toggle() {
                 this.muted = !this.muted;
                 try {
                     window.localStorage.setItem('dd_seasonal_effects_muted', this.muted ? '1' : '0');
                 } catch (e) {}
             }
         }">
        @if($hasOrnaments)
            {{-- Thanh chào mùa vụ gọn nhẹ kèm linh vật thu nhỏ ở 2 đầu (không che nội dung) --}}
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-2.5">
                <div class="seasonal-ribbon rounded-xl px-3.5 py-2 flex flex-wrap items-center justify-between gap-2 text-xs shadow-2xs">
                    <div class="flex items-center gap-2.5 min-w-0">
                        @if($themeKey === 'noel')
                            <span class="hidden sm:inline-flex w-8 h-8 shrink-0" aria-hidden="true">{!! $santaSvg !!}</span>
                        @elseif($themeKey === 'tet')
                            <span class="hidden sm:inline-flex w-8 h-8 shrink-0" aria-hidden="true">{!! $lionSvg !!}</span>
                        @endif
                        <span class="seasonal-ribbon-badge inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold tracking-wider uppercase shrink-0">
                            @if($themeKey === 'noel')
                                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v20M4.93 7l14.14 10M19.07 7 4.93 17" />
                                </svg>
                            @elseif($themeKey === 'tet')
                                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M12 2.5a2.6 2.6 0 0 1 2.45 3.47A2.6 2.6 0 0 1 18.6 9.6a2.6 2.6 0 0 1-1.35 4.77 2.6 2.6 0 0 1-4.12 3.16A2.6 2.6 0 0 1 8.5 19.1a2.6 2.6 0 0 1-1.75-4.73A2.6 2.6 0 0 1 5.4 9.6a2.6 2.6 0 0 1 4.15-3.63A2.6 2.6 0 0 1 12 2.5Zm0 6.8a2.7 2.7 0 1 0 0 5.4 2.7 2.7 0 0 0 0-5.4Z" />
                                </svg>
                            @else
                                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m12 3 9 4.5-9 4.5-9-4.5L12 3Zm-6 7.5v4.5c0 1.66 2.69 3 6 3s6-1.34 6-3v-4.5" />
                                </svg>
                            @endif
                            <span>{{ $badge }}</span>
                        </span>
                        @if($greeting !== '')
                            <p class="font-semibold truncate sm:whitespace-normal">{{ $greeting }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if($hasFalling && $userToggleEnabled)
                            <button type="button"
                                    @click="toggle()"
                                    :aria-pressed="muted ? 'true' : 'false'"
                                    class="seasonal-toggle-btn inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold transition cursor-pointer shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full" :class="muted ? 'bg-slate-400' : 'bg-emerald-500'"></span>
                                <span x-text="muted ? '{{ $themeKey === 'tet' ? 'Bật hoa rơi' : 'Bật tuyết rơi' }}' : '{{ $themeKey === 'tet' ? 'Tắt hoa rơi' : 'Tắt tuyết rơi' }}'">
                                    {{ $themeKey === 'tet' ? 'Tắt hoa rơi' : 'Tắt tuyết rơi' }}
                                </span>
                            </button>
                        @endif
                        @if($themeKey === 'noel')
                            <span class="hidden sm:inline-flex w-8 h-8 shrink-0" aria-hidden="true">{!! $snowmanSvg !!}</span>
                        @elseif($themeKey === 'tet')
                            <span class="hidden sm:inline-flex w-8 h-8 shrink-0 -scale-x-100" aria-hidden="true">{!! $lionSvg !!}</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Họa tiết SVG tinh tế ở góc trên vùng nội dung (ẩn trên mobile < 640px) --}}
            @if($themeKey === 'noel' || $themeKey === 'tet')
                <div class="seasonal-ornaments" aria-hidden="true">
                    @if($themeKey === 'noel')
                        <svg class="absolute top-1 left-3 w-20 h-20 text-emerald-700/20" viewBox="0 0 120 120" fill="none">
                            <path d="M8 10C26 20 42 28 66 24" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                            <path d="M22 18L16 32M34 22L28 38M48 25L45 40M28 19L38 8M44 24L54 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                            <circle cx="30" cy="24" r="3.5" fill="#dc2626" fill-opacity="0.45" />
                            <circle cx="52" cy="26" r="3" fill="#dc2626" fill-opacity="0.4" />
                        </svg>
                        <svg class="absolute top-2 right-4 w-16 h-16 text-sky-600/20" viewBox="0 0 64 64" fill="none">
                            <path d="M32 6v52M9.5 19l45 26M54.5 19l-45 26M26 11l6 5 6-5M26 53l6-5 6 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    @elseif($themeKey === 'tet')
                        <svg class="absolute top-1 left-3 w-24 h-20 text-amber-600/35" viewBox="0 0 140 100" fill="none">
                            <path d="M6 12C34 28 62 24 98 38" stroke="#92400e" stroke-opacity="0.35" stroke-width="2.5" stroke-linecap="round" />
                            <circle cx="36" cy="24" r="6" fill="#f59e0b" fill-opacity="0.55" />
                            <circle cx="36" cy="24" r="2" fill="#dc2626" fill-opacity="0.65" />
                            <circle cx="68" cy="28" r="5" fill="#fbbf24" fill-opacity="0.6" />
                            <circle cx="96" cy="38" r="4.5" fill="#f59e0b" fill-opacity="0.5" />
                        </svg>
                        <svg class="absolute top-1 right-4 w-16 h-20 text-red-600/30" viewBox="0 0 64 80" fill="none">
                            <path d="M32 4v12" stroke="#b45309" stroke-opacity="0.45" stroke-width="2" stroke-linecap="round" />
                            <rect x="20" y="16" width="24" height="28" rx="11" fill="#dc2626" fill-opacity="0.28" stroke="#b91c1c" stroke-opacity="0.4" stroke-width="1.5" />
                            <path d="M27 44v10M32 44v13M37 44v10" stroke="#d97706" stroke-opacity="0.45" stroke-width="1.5" stroke-linecap="round" />
                        </svg>
                    @endif
                </div>

                {{-- Linh vật cố định ở các góc trống hai bên màn hình desktop rộng (>= 1400px), không đè lên nội dung hay nút chat --}}
                <div class="seasonal-fixed-mascots" aria-hidden="true">
                    @if($themeKey === 'noel')
                        <div class="seasonal-corner-mascot seasonal-corner-mascot--left w-20 h-20" data-seasonal-mascot="santa">
                            {!! $santaSvg !!}
                        </div>
                        <div class="seasonal-corner-mascot seasonal-corner-mascot--right w-20 h-20" data-seasonal-mascot="snowman">
                            {!! $snowmanSvg !!}
                        </div>
                    @elseif($themeKey === 'tet')
                        <div class="seasonal-corner-mascot seasonal-corner-mascot--left w-20 h-20" data-seasonal-mascot="lion-left">
                            {!! $lionSvg !!}
                        </div>
                        <div class="seasonal-corner-mascot seasonal-corner-mascot--right w-20 h-20 -scale-x-100" data-seasonal-mascot="lion-right">
                            {!! $lionSvg !!}
                        </div>
                    @endif
                </div>
            @endif
        @endif

        @if($hasFalling && $particles !== [])
            <div class="seasonal-effects-layer"
                 x-show="!muted"
                 x-cloak
                 aria-hidden="true">
                @foreach($particles as $particle)
                    @if($themeKey === 'noel')
                        <span class="seasonal-particle seasonal-snow-particle"
                              style="--p-left:{{ $particle['left'] }};--p-size:{{ $particle['size'] }};--p-duration:{{ $particle['duration'] }};--p-delay:{{ $particle['delay'] }};--p-drift:{{ $particle['drift'] }};--p-opacity:{{ $particle['opacity'] }};">
                            <svg viewBox="0 0 24 24" class="w-full h-full" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" d="M12 2v20M4.93 7l14.14 10M19.07 7 4.93 17" />
                            </svg>
                        </span>
                    @elseif($themeKey === 'tet')
                        <span class="seasonal-particle seasonal-petal-particle"
                              style="--p-left:{{ $particle['left'] }};--p-size:{{ $particle['size'] }};--p-duration:{{ $particle['duration'] }};--p-delay:{{ $particle['delay'] }};--p-drift:{{ $particle['drift'] }};--p-opacity:{{ $particle['opacity'] }};">
                            <svg viewBox="0 0 24 24" class="w-full h-full" fill="currentColor">
                                <path d="M12 2.5a2.6 2.6 0 0 1 2.45 3.47A2.6 2.6 0 0 1 18.6 9.6a2.6 2.6 0 0 1-1.35 4.77 2.6 2.6 0 0 1-4.12 3.16A2.6 2.6 0 0 1 8.5 19.1a2.6 2.6 0 0 1-1.75-4.73A2.6 2.6 0 0 1 5.4 9.6a2.6 2.6 0 0 1 4.15-3.63A2.6 2.6 0 0 1 12 2.5Zm0 6.8a2.7 2.7 0 1 0 0 5.4 2.7 2.7 0 0 0 0-5.4Z" />
                            </svg>
                        </span>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
@endif
