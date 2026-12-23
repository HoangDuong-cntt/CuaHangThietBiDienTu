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
            {{-- Thanh chào mùa vụ gọn nhẹ, không đè lên top bar hoặc header --}}
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-2.5">
                <div class="seasonal-ribbon rounded-xl px-3.5 py-2 flex flex-wrap items-center justify-between gap-2 text-xs shadow-2xs">
                    <div class="flex items-center gap-2 min-w-0">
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
