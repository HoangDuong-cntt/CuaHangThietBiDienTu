@extends('layouts.client')

@section('title', '429 - Thao tác quá nhanh - D&D.')

@section('content')
@php
    $seconds = max(1, (int) ($retryAfter ?? 60));
    $displayMessage = $message
        ?? (isset($exception) && $exception->getMessage() !== ''
            ? $exception->getMessage()
            : "Bạn đang gửi yêu cầu quá nhanh. Vui lòng thử lại sau {$seconds} giây.");
    $displayAction = $actionLabel ?? 'gửi yêu cầu';
    $returnUrl = $backUrl ?? route('home');
@endphp

<div class="min-h-[68vh] flex items-center justify-center py-14 px-4 sm:px-6 lg:px-8 bg-gradient-to-b from-slate-50/70 via-white to-white">
    <div class="max-w-lg w-full bg-white rounded-3xl border border-slate-200/80 shadow-xl shadow-slate-200/45 overflow-hidden">
        <!-- Top Gradient Accent Strip -->
        <div class="h-1.5 w-full bg-gradient-to-r from-amber-400 via-orange-500 to-rose-500"></div>

        <div class="p-8 sm:p-10 text-center">
            <!-- Animated Circular Countdown Ring -->
            <div class="relative w-28 h-28 mx-auto mb-6 flex items-center justify-center">
                <svg class="w-28 h-28 -rotate-90" viewBox="0 0 112 112" aria-hidden="true">
                    <circle
                        cx="56"
                        cy="56"
                        r="48"
                        fill="none"
                        stroke="#FEF3C7"
                        stroke-width="7"
                    />
                    <circle
                        id="rate-limit-ring"
                        cx="56"
                        cy="56"
                        r="48"
                        fill="none"
                        stroke="url(#ddRateLimitGrad)"
                        stroke-width="7"
                        stroke-linecap="round"
                        stroke-dasharray="301.59"
                        stroke-dashoffset="0"
                        class="transition-[stroke-dashoffset] duration-1000 ease-linear"
                    />
                    <defs>
                        <linearGradient id="ddRateLimitGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#F59E0B" />
                            <stop offset="100%" stop-color="#F43F5E" />
                        </linearGradient>
                    </defs>
                </svg>

                <div id="rate-limit-center" class="absolute inset-0 flex flex-col items-center justify-center">
                    <i id="rate-limit-icon" class="fa-solid fa-shield-halved text-amber-500 text-lg mb-0.5"></i>
                    <div class="text-xl font-black text-slate-900 tabular-nums leading-none">
                        <span id="rate-limit-seconds">{{ $seconds }}</span><span class="text-xs font-bold text-slate-400 ml-0.5">s</span>
                    </div>
                </div>
            </div>

            <!-- Status Pill -->
            <div id="rate-limit-pill" class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-[11px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200/80 uppercase tracking-wider mb-3">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                <span>Bảo vệ chống spam &bull; HTTP 429</span>
            </div>

            <h1 id="rate-limit-heading" class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight mb-2">
                Chậm lại một nhịp nhé!
            </h1>

            <p class="text-xs sm:text-sm text-slate-500 leading-relaxed mb-5">
                {{ $displayMessage }}
            </p>

            <!-- Details & Linear Progress Card -->
            <div class="rounded-2xl bg-slate-50/90 border border-slate-200/70 p-4 text-left space-y-3 mb-6">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-500 font-medium">Thao tác đang giới hạn</span>
                    <span class="font-bold text-slate-800 capitalize">{{ $displayAction }}</span>
                </div>
                <div class="w-full h-2 rounded-full bg-slate-200/80 overflow-hidden">
                    <div
                        id="rate-limit-progress"
                        class="h-full rounded-full bg-gradient-to-r from-amber-400 to-rose-500 transition-[width] duration-1000 ease-linear"
                        style="width: 0%;"
                    ></div>
                </div>
                <div class="flex items-center justify-between text-[11px] text-slate-400 font-medium">
                    <span id="rate-limit-status-text">Đang mở khóa tự động...</span>
                    <span class="tabular-nums"><span id="rate-limit-remaining-inline">{{ $seconds }}</span> giây còn lại</span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                <button
                    type="button"
                    id="rate-limit-retry-btn"
                    data-return-url="{{ $returnUrl }}"
                    disabled
                    class="w-full sm:w-auto px-6 py-2.5 rounded-full bg-slate-200 text-slate-500 font-bold text-xs transition-all flex items-center justify-center gap-2 cursor-not-allowed"
                >
                    <i class="fa-regular fa-clock text-xs"></i>
                    <span id="rate-limit-retry-label">Thử lại sau {{ $seconds }}s</span>
                </button>

                <a
                    href="{{ route('home') }}"
                    class="w-full sm:w-auto px-6 py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors flex items-center justify-center gap-2"
                >
                    <i class="fa-solid fa-house text-xs text-slate-400"></i>
                    <span>Về Trang Chủ</span>
                </a>
            </div>
        </div>

        <!-- Subtle Security Trust Footer -->
        <div class="px-6 py-3.5 bg-slate-50/80 border-t border-slate-100 flex items-center justify-center gap-2 text-[11px] text-slate-400">
            <i class="fa-solid fa-lock text-[10px] text-emerald-500"></i>
            <span>D&amp;D Shield tự động giới hạn tần suất gửi yêu cầu để bảo vệ hệ thống khỏi spam.</span>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function initRateLimitCountdown() {
        const total = Math.max(1, {{ $seconds }});
        let remaining = total;
        const circumference = 301.59;

        const secondsEl = document.getElementById('rate-limit-seconds');
        const inlineEl = document.getElementById('rate-limit-remaining-inline');
        const ringEl = document.getElementById('rate-limit-ring');
        const progressEl = document.getElementById('rate-limit-progress');
        const retryBtn = document.getElementById('rate-limit-retry-btn');
        const retryLabel = document.getElementById('rate-limit-retry-label');
        const statusText = document.getElementById('rate-limit-status-text');
        const headingEl = document.getElementById('rate-limit-heading');
        const pillEl = document.getElementById('rate-limit-pill');
        const iconEl = document.getElementById('rate-limit-icon');

        if (!retryBtn) return;

        retryBtn.addEventListener('click', () => {
            if (retryBtn.disabled) return;
            const target = retryBtn.getAttribute('data-return-url');
            if (target && target !== window.location.href) {
                window.location.href = target;
            } else {
                window.location.reload();
            }
        });

        function renderState() {
            const elapsed = total - remaining;
            const pct = Math.min(100, Math.max(0, (elapsed / total) * 100));

            if (secondsEl) secondsEl.textContent = String(remaining);
            if (inlineEl) inlineEl.textContent = String(remaining);
            if (ringEl) ringEl.style.strokeDashoffset = String((circumference * pct) / 100);
            if (progressEl) progressEl.style.width = `${pct.toFixed(1)}%`;

            if (remaining > 0) {
                if (retryLabel) retryLabel.textContent = `Thử lại sau ${remaining}s`;
                return;
            }

            if (headingEl) headingEl.textContent = 'Bạn có thể tiếp tục rồi!';
            if (statusText) statusText.textContent = 'Giới hạn tạm thời đã được gỡ bỏ';
            if (iconEl) {
                iconEl.className = 'fa-solid fa-circle-check text-emerald-500 text-2xl';
            }
            if (secondsEl && secondsEl.parentElement) {
                secondsEl.parentElement.classList.add('hidden');
            }
            if (pillEl) {
                pillEl.className = 'inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200/80 uppercase tracking-wider mb-3';
                pillEl.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span><span>Đã sẵn sàng tiếp tục</span>';
            }
            if (progressEl) {
                progressEl.className = 'h-full rounded-full bg-emerald-500 transition-[width] duration-500';
                progressEl.style.width = '100%';
            }

            retryBtn.disabled = false;
            retryBtn.className = 'w-full sm:w-auto px-6 py-2.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/20 transition-all flex items-center justify-center gap-2 cursor-pointer';
            retryBtn.innerHTML = '<i class="fa-solid fa-rotate-right text-xs"></i><span>Thử lại ngay</span>';
        }

        renderState();

        const timer = setInterval(() => {
            remaining = Math.max(0, remaining - 1);
            renderState();
            if (remaining <= 0) {
                clearInterval(timer);
            }
        }, 1000);
    })();
</script>
@endpush
@endsection
