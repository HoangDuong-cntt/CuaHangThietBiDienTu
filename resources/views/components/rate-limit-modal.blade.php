@props([
    'lock' => null,
    'overlayHost' => false,
])

@php
    $isActive = is_array($lock) && ! empty($lock['unlock_at']) && ((int) ($lock['retry_after'] ?? 0) > 0);
    $seconds = $isActive ? max(1, (int) $lock['retry_after']) : 0;
    $totalSeconds = $isActive ? max($seconds, (int) ($lock['total_seconds'] ?? $seconds)) : 1;
    $unlockAt = $isActive ? (int) $lock['unlock_at'] : 0;
    $serverNow = $isActive ? (int) ($lock['server_now'] ?? now()->getTimestamp()) : now()->getTimestamp();
    $displayAction = $isActive ? (string) ($lock['action_label'] ?? 'gửi yêu cầu') : 'gửi yêu cầu';
    $displayMessage = $isActive ? (string) ($lock['message'] ?? '') : '';
    $backUrl = $isActive ? (string) ($lock['back_url'] ?? route('home')) : route('home');
    $wasPost = $isActive && (bool) ($lock['was_post'] ?? false);
@endphp

<div id="dd-rate-limit-modal"
     role="alertdialog"
     aria-modal="true"
     aria-labelledby="rate-limit-heading"
     aria-describedby="rate-limit-message"
     data-active="{{ $isActive ? '1' : '0' }}"
     data-unlock-at="{{ $unlockAt }}"
     data-server-now="{{ $serverNow }}"
     data-total-seconds="{{ $totalSeconds }}"
     data-back-url="{{ $backUrl }}"
     data-was-post="{{ $wasPost ? '1' : '0' }}"
     data-overlay-host="{{ $overlayHost ? '1' : '0' }}"
     class="{{ $isActive ? 'flex' : 'hidden' }} fixed inset-0 z-[9999] items-center justify-center p-4 sm:p-6 bg-slate-950/65 backdrop-blur-sm">

    <div class="max-w-md w-full bg-white rounded-3xl border border-slate-200/90 shadow-2xl overflow-hidden animate-[fadeIn_0.2s_ease-out]">
        <!-- Top Gradient Accent Strip -->
        <div class="h-1.5 w-full bg-gradient-to-r from-amber-400 via-orange-500 to-rose-500"></div>

        <div class="p-6 sm:p-8 text-center">
            <!-- Animated Circular Countdown Ring -->
            <div class="relative w-24 h-24 mx-auto mb-5 flex items-center justify-center">
                <svg class="w-24 h-24 -rotate-90" viewBox="0 0 112 112" aria-hidden="true">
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
                        stroke="url(#ddRateLimitModalGrad)"
                        stroke-width="7"
                        stroke-linecap="round"
                        stroke-dasharray="301.59"
                        stroke-dashoffset="0"
                        class="transition-[stroke-dashoffset] duration-300 ease-linear"
                    />
                    <defs>
                        <linearGradient id="ddRateLimitModalGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#F59E0B" />
                            <stop offset="100%" stop-color="#F43F5E" />
                        </linearGradient>
                    </defs>
                </svg>

                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <i id="rate-limit-icon" class="fa-solid fa-shield-halved text-amber-500 text-base mb-0.5"></i>
                    <div class="text-lg font-black text-slate-900 tabular-nums leading-none">
                        <span id="rate-limit-seconds">{{ $seconds }}</span><span class="text-[11px] font-bold text-slate-400 ml-0.5">s</span>
                    </div>
                </div>
            </div>

            <!-- Status Pill -->
            <div id="rate-limit-pill" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200/80 uppercase tracking-wider mb-3">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                <span>Tạm khóa chống spam</span>
            </div>

            <h2 id="rate-limit-heading" class="text-xl font-black text-slate-900 tracking-tight mb-2">
                Chậm lại một nhịp nhé!
            </h2>

            <p id="rate-limit-message" class="text-xs sm:text-sm text-slate-500 leading-relaxed mb-5">
                {{ $displayMessage }}
            </p>

            <!-- Details & Linear Progress Card -->
            <div class="rounded-2xl bg-slate-50/90 border border-slate-200/70 p-4 text-left space-y-2.5 mb-5">
                <div class="flex items-center justify-between gap-2 text-xs">
                    <span class="text-slate-500 font-medium">Thao tác đang giới hạn</span>
                    <span id="rate-limit-action-label" class="font-bold text-slate-800 text-right">{{ $displayAction }}</span>
                </div>
                <div class="w-full h-2 rounded-full bg-slate-200/80 overflow-hidden">
                    <div
                        id="rate-limit-progress"
                        class="h-full rounded-full bg-gradient-to-r from-amber-400 to-rose-500 transition-[width] duration-300 ease-linear"
                        style="width: 0%;"
                    ></div>
                </div>
                <div class="flex items-center justify-between text-[11px] text-slate-400 font-medium">
                    <span id="rate-limit-status-text">Đang giữ khóa ngay cả khi tải lại trang...</span>
                    <span class="tabular-nums"><span id="rate-limit-remaining-inline">{{ $seconds }}</span> giây</span>
                </div>
            </div>

            <!-- Unlock Action Button -->
            <button
                type="button"
                id="rate-limit-retry-btn"
                data-return-url="{{ $backUrl }}"
                disabled
                class="w-full px-6 py-3 rounded-full bg-slate-200 text-slate-500 font-bold text-xs transition-all flex items-center justify-center gap-2 cursor-not-allowed"
            >
                <i class="fa-regular fa-clock text-xs"></i>
                <span id="rate-limit-retry-label">Vui lòng chờ {{ $seconds }}s để mở khóa</span>
            </button>
        </div>

        <!-- Subtle Security Trust Footer -->
        <div class="px-6 py-3 bg-slate-50/80 border-t border-slate-100 flex items-center justify-center gap-2 text-[11px] text-slate-400">
            <i class="fa-solid fa-lock text-[10px] text-emerald-500"></i>
            <span>D&amp;D Shield bảo vệ tần suất thao tác — tự mở khóa khi hết giờ.</span>
        </div>
    </div>
</div>

@once
<script>
    (function initDndRateLimitModal() {
        const modal = document.getElementById('dd-rate-limit-modal');
        if (!modal) return;

        const secondsEl = document.getElementById('rate-limit-seconds');
        const inlineEl = document.getElementById('rate-limit-remaining-inline');
        const ringEl = document.getElementById('rate-limit-ring');
        const progressEl = document.getElementById('rate-limit-progress');
        const retryBtn = document.getElementById('rate-limit-retry-btn');
        const retryLabel = document.getElementById('rate-limit-retry-label');
        const statusText = document.getElementById('rate-limit-status-text');
        const headingEl = document.getElementById('rate-limit-heading');
        const messageEl = document.getElementById('rate-limit-message');
        const actionEl = document.getElementById('rate-limit-action-label');
        const pillEl = document.getElementById('rate-limit-pill');
        const iconEl = document.getElementById('rate-limit-icon');

        const circumference = 301.59;
        let timer = null;
        let unlockAtMs = 0;
        let totalSeconds = 1;
        let skewMs = 0;
        let returnUrl = modal.getAttribute('data-back-url') || '/';
        const shouldReloadOnClose = modal.getAttribute('data-overlay-host') === '1';

        function setBackgroundInert(locked) {
            document.documentElement.style.overflow = locked ? 'hidden' : '';
            document.body.style.overflow = locked ? 'hidden' : '';

            Array.from(document.body.children).forEach((el) => {
                if (el === modal || el.contains(modal) || el.tagName === 'SCRIPT' || el.tagName === 'STYLE') return;
                if (locked) {
                    el.setAttribute('inert', '');
                } else {
                    el.removeAttribute('inert');
                }
            });
        }

        function currentRemaining() {
            const nowServerMs = Date.now() + skewMs;
            return Math.max(0, Math.ceil((unlockAtMs - nowServerMs) / 1000));
        }

        function renderState() {
            const remaining = currentRemaining();
            const elapsed = Math.max(0, totalSeconds - remaining);
            const pct = Math.min(100, Math.max(0, (elapsed / Math.max(1, totalSeconds)) * 100));

            if (secondsEl) secondsEl.textContent = String(remaining);
            if (inlineEl) inlineEl.textContent = String(remaining);
            if (ringEl) ringEl.style.strokeDashoffset = String((circumference * pct) / 100);
            if (progressEl) progressEl.style.width = `${pct.toFixed(1)}%`;

            if (remaining > 0) {
                if (messageEl && modal.dataset.actionLabel) {
                    messageEl.textContent = `Bạn đang ${modal.dataset.actionLabel} quá nhanh. Vui lòng thử lại sau ${remaining} giây.`;
                }
                if (retryBtn) {
                    retryBtn.disabled = true;
                    retryBtn.className = 'w-full px-6 py-3 rounded-full bg-slate-200 text-slate-500 font-bold text-xs transition-all flex items-center justify-center gap-2 cursor-not-allowed';
                    retryBtn.innerHTML = `<i class="fa-regular fa-clock text-xs"></i><span>Vui lòng chờ ${remaining}s để mở khóa</span>`;
                }
                return;
            }

            if (timer) {
                clearInterval(timer);
                timer = null;
            }

            if (headingEl) headingEl.textContent = 'Bạn có thể tiếp tục rồi!';
            if (messageEl) messageEl.textContent = 'Thời gian chờ đã kết thúc. Bấm nút bên dưới để tiếp tục sử dụng trang.';
            if (statusText) statusText.textContent = 'Giới hạn tạm thời đã được gỡ bỏ';
            if (iconEl) iconEl.className = 'fa-solid fa-circle-check text-emerald-500 text-xl';
            if (secondsEl && secondsEl.parentElement) secondsEl.parentElement.classList.add('hidden');

            if (pillEl) {
                pillEl.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200/80 uppercase tracking-wider mb-3';
                pillEl.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span><span>Đã sẵn sàng tiếp tục</span>';
            }

            if (progressEl) {
                progressEl.className = 'h-full rounded-full bg-emerald-500 transition-[width] duration-300';
                progressEl.style.width = '100%';
            }

            if (retryBtn) {
                retryBtn.disabled = false;
                retryBtn.className = 'w-full px-6 py-3 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/20 transition-all flex items-center justify-center gap-2 cursor-pointer';
                retryBtn.innerHTML = '<i class="fa-solid fa-unlock-keyhole text-xs"></i><span>Tiếp tục ngay</span>';
            }
        }

        function openModal(lockData) {
            if (!lockData || !lockData.unlock_at) return;

            const serverNowSec = Number(lockData.server_now || Math.floor(Date.now() / 1000));
            const unlockAtSec = Number(lockData.unlock_at);
            const remainingSec = Math.max(0, unlockAtSec - serverNowSec);
            if (remainingSec <= 0) return;

            skewMs = (serverNowSec * 1000) - Date.now();
            unlockAtMs = unlockAtSec * 1000;
            totalSeconds = Math.max(remainingSec, Number(lockData.total_seconds || lockData.retry_after || remainingSec));
            returnUrl = lockData.back_url || returnUrl || '/';
            modal.dataset.actionLabel = lockData.action_label || 'gửi yêu cầu';

            if (actionEl) actionEl.textContent = modal.dataset.actionLabel;
            if (messageEl) messageEl.textContent = lockData.message || `Bạn đang ${modal.dataset.actionLabel} quá nhanh. Vui lòng thử lại sau ${remainingSec} giây.`;
            if (secondsEl && secondsEl.parentElement) secondsEl.parentElement.classList.remove('hidden');
            if (headingEl) headingEl.textContent = 'Chậm lại một nhịp nhé!';
            if (statusText) statusText.textContent = 'Đang giữ khóa ngay cả khi tải lại trang...';
            if (iconEl) iconEl.className = 'fa-solid fa-shield-halved text-amber-500 text-base mb-0.5';
            if (pillEl) {
                pillEl.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200/80 uppercase tracking-wider mb-3';
                pillEl.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span><span>Tạm khóa chống spam</span>';
            }
            if (progressEl) {
                progressEl.className = 'h-full rounded-full bg-gradient-to-r from-amber-400 to-rose-500 transition-[width] duration-300 ease-linear';
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setBackgroundInert(true);

            renderState();
            if (timer) clearInterval(timer);
            timer = setInterval(renderState, 250);
        }

        function closeModal() {
            if (currentRemaining() > 0) return;

            if (timer) {
                clearInterval(timer);
                timer = null;
            }
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            setBackgroundInert(false);

            if (shouldReloadOnClose) {
                const target = returnUrl || '/';
                window.location.href = target;
            }
        }

        if (retryBtn) {
            retryBtn.addEventListener('click', closeModal);
        }

        document.addEventListener('keydown', (event) => {
            if (!modal.classList.contains('hidden') && currentRemaining() > 0 && event.key === 'Escape') {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, true);

        // Nếu vừa submit POST gây 429, chuyển ngay bằng GET (location.replace) về trang trước đó để khi user F5/Cmd+R không bị trình duyệt gửi lại POST gây lỗi 405
        if (shouldReloadOnClose && modal.getAttribute('data-was-post') === '1' && returnUrl) {
            try {
                const parsed = new URL(returnUrl, window.location.origin);
                if (parsed.origin === window.location.origin) {
                    window.location.replace(parsed.href);
                    return;
                }
            } catch (_) {}
        }

        // Khởi tạo ngay nếu server render trạng thái đang bị khóa
        if (modal.getAttribute('data-active') === '1') {
            openModal({
                unlock_at: Number(modal.getAttribute('data-unlock-at') || 0),
                server_now: Number(modal.getAttribute('data-server-now') || Math.floor(Date.now() / 1000)),
                total_seconds: Number(modal.getAttribute('data-total-seconds') || 60),
                action_label: actionEl ? actionEl.textContent : 'gửi yêu cầu',
                message: messageEl ? messageEl.textContent : '',
                back_url: returnUrl,
            });
        }

        // Tự động bắt HTTP 429 từ các request AJAX (fetch) để bật modal giữa màn hình
        if (typeof window.fetch === 'function' && !window.__dndRateLimitFetchPatched) {
            window.__dndRateLimitFetchPatched = true;
            const originalFetch = window.fetch.bind(window);
            window.fetch = async function (...args) {
                const response = await originalFetch(...args);
                if (response && response.status === 429) {
                    try {
                        const data = await response.clone().json();
                        if (data && data.lock_screen === true && data.unlock_at) {
                            openModal(data);
                        }
                    } catch (_) {}
                }
                return response;
            };
        }

        window.DndRateLimitModal = {
            open: openModal,
            close: closeModal,
        };
    })();
</script>
@endonce
