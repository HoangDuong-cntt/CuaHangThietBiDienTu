{{-- Lucian UX/UI Prompt #402 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#402 --}}
@props([
    'mode' => 'login',
])

@php
    $prefix = $mode === 'register' ? 'Đăng ký' : 'Tiếp tục';
    $actionBusyLabel = $mode === 'register' ? 'đang mở trang đăng ký' : 'đang mở trang đăng nhập';

    $providers = [
        [
            'key' => 'google',
            'label' => 'Google',
            'class' => 'u402-google',
            'text' => "{$prefix} với Google",
            'svg' => '<svg viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>',
        ],
        [
            'key' => 'facebook',
            'label' => 'Facebook',
            'class' => 'u402-facebook',
            'text' => "{$prefix} với Facebook",
            'svg' => '<svg viewBox="0 0 24 24"><path fill="currentColor" d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.41c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.236 2.686.236v2.971H15.83c-1.491 0-1.956.93-1.956 1.886v2.267h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z"/></svg>',
        ],
        [
            'key' => 'github',
            'label' => 'GitHub',
            'class' => 'u402-github',
            'text' => "{$prefix} với GitHub",
            'svg' => '<svg viewBox="0 0 24 24"><path fill="currentColor" fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0 1 12 6.844a9.59 9.59 0 0 1 2.504.337c1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.02 10.02 0 0 0 22 12.017C22 6.484 17.522 2 12 2z"/></svg>',
        ],
        [
            'key' => 'discord',
            'label' => 'Discord',
            'class' => 'u402-discord',
            'text' => "{$prefix} với Discord",
            'svg' => '<svg viewBox="0 0 24 24"><path fill="currentColor" d="M20.317 4.37a19.791 19.791 0 0 0-4.885-1.515.074.074 0 0 0-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 0 0-5.487 0 12.64 12.64 0 0 0-.617-1.25.077.077 0 0 0-.079-.037A19.736 19.736 0 0 0 3.677 4.37a.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 0 0 .031.057 19.9 19.9 0 0 0 5.993 3.03.078.078 0 0 0 .084-.028c.462-.63.874-1.295 1.226-1.994.021-.041.001-.09-.041-.106a13.107 13.107 0 0 1-1.872-.892.077.077 0 0 1-.008-.128 10.2 10.2 0 0 0 .372-.292.074.074 0 0 1 .077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127 12.299 12.299 0 0 1-1.873.892.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028 19.839 19.839 0 0 0 6.002-3.03.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.028zM8.02 15.33c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.956-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.956 2.418-2.157 2.418zm7.975 0c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.955-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.946 2.418-2.157 2.418z"/></svg>',
        ],
    ];
@endphp

@once
<style>
.u402 {
    color-scheme: light;
    --ux-page: var(--dnd-bg-page, #ffffff);
    --ux-surface: var(--dnd-bg-page, #ffffff);
    --ux-surface-2: var(--dnd-bg-subtle, #f8fafc);
    --ux-surface-3: var(--dnd-bg-surface, #f1f5f9);
    --ux-ink: var(--dnd-text-heading, #0f172a);
    --ux-ink-2: var(--dnd-text-muted, #475569);
    --ux-ink-3: var(--dnd-text-subtle, #64748b);
    --ux-line: var(--dnd-border-light, #e2e8f0);
    --ux-accent: var(--dnd-primary, #2563eb);
    --ux-accent-2: var(--dnd-primary-hover, #1d4ed8);
    --ux-accent-ink: #ffffff;
    --ux-ease: cubic-bezier(.2,.8,.2,1);
    --ux-spring: cubic-bezier(.34,1.45,.64,1);
    position: relative;
    width: 100%;
    min-height: 226px;
    margin-bottom: 1rem;
    padding: 4px 0;
    display: grid;
    place-items: center;
    color: var(--ux-ink);
    -webkit-font-smoothing: antialiased;
    letter-spacing: -.01em;
    -webkit-tap-highlight-color: transparent;
}
@media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]):not(.light) .u402 {
        color-scheme: dark;
        --ux-page: #07080D;
        --ux-surface: #13141C;
        --ux-surface-2: #1A1B25;
        --ux-surface-3: #252632;
        --ux-ink: #F4F0E8;
        --ux-ink-2: rgba(244,240,232,.68);
        --ux-ink-3: rgba(244,240,232,.42);
        --ux-line: rgba(255,255,255,.08);
        --ux-accent: #60A5FA;
        --ux-accent-2: #93C5FD;
        --ux-accent-ink: #0B0C12;
    }
}
:root[data-theme="dark"] .u402,
:root.dark .u402 {
    color-scheme: dark;
    --ux-page: #07080D;
    --ux-surface: #13141C;
    --ux-surface-2: #1A1B25;
    --ux-surface-3: #252632;
    --ux-ink: #F4F0E8;
    --ux-ink-2: rgba(244,240,232,.68);
    --ux-ink-3: rgba(244,240,232,.42);
    --ux-line: rgba(255,255,255,.08);
    --ux-accent: #60A5FA;
    --ux-accent-2: #93C5FD;
    --ux-accent-ink: #0B0C12;
}
.u402, .u402 *, .u402 *::before, .u402 *::after {
    box-sizing: border-box;
}
.u402-st {
    display: flex;
    flex-direction: column;
    gap: 10px;
    width: 100%;
}
.u402-b {
    --y: 0px;
    position: relative;
    isolation: isolate;
    width: 100%;
    height: 46px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 46px;
    border: 0;
    border-radius: 12px;
    background: var(--bg);
    color: var(--fg);
    box-shadow: var(--bd, 0 0 0 0 transparent);
    font: inherit;
    font-size: 14px;
    font-weight: 600;
    letter-spacing: -.01em;
    line-height: 1.2;
    text-decoration: none;
    white-space: nowrap;
    cursor: pointer;
    transform: translateY(var(--y));
    transition: transform .6s var(--ux-spring), opacity .3s, box-shadow .3s var(--ux-ease);
    transition-delay: calc(var(--d, 0) * 50ms);
    animation: u402-in .7s var(--ux-spring) backwards;
    animation-delay: calc(var(--i) * 70ms + 80ms);
}
@keyframes u402-in {
    from {
        opacity: 0;
        transform: translateY(16px) scale(.94);
    }
}
.u402-b::after {
    content: "";
    position: absolute;
    inset: 0;
    z-index: -1;
    border-radius: inherit;
    background: var(--ov);
    opacity: 0;
    transition: opacity .2s;
}
.u402-b:hover {
    --y: -2px;
    box-shadow: var(--bd, 0 0 0 0 transparent), 0 10px 22px -12px var(--lift);
}
.u402-b:hover::after {
    opacity: 1;
}
.u402-b:active {
    transform: translateY(var(--y)) scale(.96, .93);
    transition-duration: .12s, .3s, .2s;
    transition-delay: 0s;
}
.u402 .u402-b:focus-visible {
    outline: 2px solid var(--ux-accent);
    outline-offset: 3px;
}
.u402-google {
    --bg: #FFFFFF;
    --fg: #1F1F1F;
    --ov: rgba(31,31,31,.05);
    --bd: inset 0 0 0 1px #CBD5E1;
    --lift: rgba(60,64,67,.45);
    --bg: light-dark(#FFFFFF, #131314);
    --fg: light-dark(#1F1F1F, #E3E3E3);
    --ov: light-dark(rgba(31,31,31,.05), rgba(227,227,227,.08));
    --bd: inset 0 0 0 1px light-dark(#CBD5E1, #8E918F);
    --lift: light-dark(rgba(60,64,67,.45), rgba(0,0,0,.9));
}
.u402-facebook {
    --bg: #1877F2;
    --fg: #FFFFFF;
    --ov: rgba(0,0,0,.08);
    --lift: rgba(24,119,242,.55);
}
.u402-github {
    --bg: #0F172A;
    --fg: #FFFFFF;
    --ov: rgba(255,255,255,.14);
    --bd: 0 0 0 0 transparent;
    --lift: rgba(15,23,42,.55);
    --bg: light-dark(#0F172A, #F8FAFC);
    --fg: light-dark(#FFFFFF, #0F172A);
    --ov: light-dark(rgba(255,255,255,.14), rgba(15,23,42,.08));
    --bd: inset 0 0 0 1px light-dark(transparent, rgba(15,23,42,.18));
    --lift: light-dark(rgba(15,23,42,.55), rgba(0,0,0,.9));
}
.u402-discord {
    --bg: #5865F2;
    --fg: #FFFFFF;
    --ov: rgba(0,0,0,.08);
    --lift: rgba(88,101,242,.55);
}
.u402-ic {
    position: absolute;
    left: 16px;
    top: 50%;
    width: 20px;
    height: 20px;
    margin-top: -10px;
    display: grid;
    place-items: center;
}
.u402-ic svg {
    display: block;
    width: 20px;
    height: 20px;
}
.u402-tx, .u402-ss {
    grid-area: 1/1;
}
.u402-lb {
    display: grid;
    place-items: center;
}
.u402-tx {
    transition: opacity .2s, transform .45s var(--ux-spring), filter .3s;
}
.u402-ss {
    display: flex;
    align-items: center;
    gap: 8px;
    opacity: 0;
    transform: translateY(9px);
    filter: blur(2px);
    transition: opacity .2s, transform .45s var(--ux-spring), filter .3s;
}
.u402-ss i {
    position: relative;
    width: 16px;
    height: 16px;
    flex: none;
}
.u402-ss i::before {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: 50%;
    border: 2px solid currentColor;
    border-right-color: transparent;
    animation: u402-spin .7s linear infinite;
    transition: opacity .2s, transform .3s;
}
.u402-ss svg {
    position: absolute;
    inset: -1px;
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.5;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.u402-ss svg path {
    stroke-dasharray: 16;
    stroke-dashoffset: 16;
    transition: stroke-dashoffset .4s var(--ux-ease) .1s;
}
.u402-ss em {
    display: grid;
    font-style: normal;
}
.u402-ss em span {
    grid-area: 1/1;
    transition: opacity .2s, transform .45s var(--ux-spring);
}
.u402-ss em span + span {
    opacity: 0;
    transform: translateY(8px);
}
@keyframes u402-spin {
    to {
        rotate: 360deg;
    }
}
.u402-b.is-busy .u402-tx,
.u402-b.is-ok .u402-tx {
    opacity: 0;
    transform: translateY(-9px);
    filter: blur(2px);
}
.u402-b.is-busy .u402-ss,
.u402-b.is-ok .u402-ss {
    opacity: 1;
    transform: none;
    filter: none;
}
.u402-b.is-ok .u402-ss i::before {
    opacity: 0;
    transform: scale(.4);
}
.u402-b.is-ok .u402-ss svg path {
    stroke-dashoffset: 0;
}
.u402-b.is-ok .u402-ss em span:first-child {
    opacity: 0;
    transform: translateY(-8px);
}
.u402-b.is-ok .u402-ss em span + span {
    opacity: 1;
    transform: none;
}
.u402-b.is-gone {
    opacity: 0;
    transform: translateY(var(--y)) scale(.9);
    pointer-events: none;
    transition: transform .5s var(--ux-ease), opacity .25s, box-shadow .3s;
    transition-delay: calc(var(--d, 0) * 45ms);
}
.u402-b.is-pick {
    z-index: 1;
}
.u402-live {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
@media (prefers-reduced-motion: reduce) {
    .u402,
    .u402 *,
    .u402 *::before,
    .u402 *::after {
        animation-duration: .001ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: .001ms !important;
        scroll-behavior: auto !important;
    }
}
</style>
@endonce

<div class="u402" data-u402-root data-busy-text="{{ $actionBusyLabel }}">
    <div class="u402-st">
        @foreach($providers as $index => $provider)
            <a href="{{ route('social.redirect', ['provider' => $provider['key']]) }}"
               class="u402-b {{ $provider['class'] }}"
               style="--i:{{ $index }}"
               data-n="{{ $provider['label'] }}"
               title="{{ $provider['text'] }}">
                <span class="u402-ic" aria-hidden="true">{!! $provider['svg'] !!}</span>
                <span class="u402-lb">
                    <span class="u402-tx">{{ $provider['text'] }}</span>
                </span>
            </a>
        @endforeach
    </div>
    <p class="u402-live" role="status" aria-live="polite"></p>
</div>

@once
<script>
(function () {
    function resetRoot(root) {
        var st = root.querySelector('.u402-st');
        var live = root.querySelector('.u402-live');
        if (!st) return;

        st.classList.remove('is-pick');
        var bs = [].slice.call(st.querySelectorAll('.u402-b'));
        bs.forEach(function (o) {
            o.classList.remove('is-pick', 'is-busy', 'is-ok', 'is-gone');
            o.removeAttribute('aria-busy');
            o.removeAttribute('tabindex');
            o.removeAttribute('aria-hidden');
            o.style.removeProperty('--y');
            o.style.removeProperty('--d');
        });
        if (live) live.textContent = '';
    }

    function initRoot(root) {
        if (!root || root.dataset.u402Ready === '1') return;
        root.dataset.u402Ready = '1';

        var rmQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
        var busySuffix = root.getAttribute('data-busy-text') || 'đang mở trang đăng nhập';
        var T = { busy: ': ' + busySuffix, ok: ': đã kết nối' };
        var st = root.querySelector('.u402-st');
        var live = root.querySelector('.u402-live');
        var bs = [].slice.call(st.querySelectorAll('.u402-b'));

        bs.forEach(function (b) {
            if (b.querySelector('.u402-ss')) return;
            var s = document.createElement('span');
            s.className = 'u402-ss';
            s.setAttribute('aria-hidden', 'true');
            s.innerHTML = '<i><svg viewBox="0 0 18 18"><path d="M4 9.4l3.2 3.1L14 5.6"/></svg></i><em><span>Đang kết nối…</span><span>Đã kết nối</span></em>';
            b.querySelector('.u402-lb').appendChild(s);
        });

        function later(fn, ms) {
            setTimeout(function () {
                if (root.isConnected) fn();
            }, ms);
        }

        bs.forEach(function (b, i) {
            b.addEventListener('click', function (e) {
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (typeof e.button === 'number' && e.button !== 0)) {
                    return;
                }

                e.preventDefault();
                if (st.classList.contains('is-pick')) return;

                var rm = rmQuery.matches;
                var name = b.getAttribute('data-n') || '';
                var targetHref = b.getAttribute('href');
                var mid = (st.offsetHeight - b.offsetHeight) / 2;
                var top = b.offsetTop - st.offsetTop;

                st.classList.add('is-pick');
                bs.forEach(function (o, k) {
                    o.style.setProperty('--y', (k === i ? mid - top : (mid - (o.offsetTop - st.offsetTop)) * 0.55) + 'px');
                    o.style.setProperty('--d', Math.abs(k - i));
                    o.classList.toggle('is-gone', k !== i);
                    if (k !== i) {
                        o.tabIndex = -1;
                        o.setAttribute('aria-hidden', 'true');
                    }
                });

                b.classList.add('is-pick', 'is-busy');
                b.setAttribute('aria-busy', 'true');
                if (live) live.textContent = name + T.busy;

                later(function () {
                    b.classList.remove('is-busy');
                    b.removeAttribute('aria-busy');
                    b.classList.add('is-ok');
                    if (live) live.textContent = name + T.ok;

                    later(function () {
                        b.classList.remove('is-ok', 'is-pick');
                        bs.forEach(function (o, k) {
                            o.style.setProperty('--y', '0px');
                            o.style.setProperty('--d', Math.max(0, Math.abs(k - i) - 1));
                            o.classList.remove('is-gone');
                            o.removeAttribute('tabindex');
                            o.removeAttribute('aria-hidden');
                        });

                        later(function () {
                            resetRoot(root);
                            if (targetHref) {
                                window.location.assign(targetHref);
                            }
                        }, rm ? 0 : 800);
                    }, rm ? 800 : 1200);
                }, rm ? 500 : 1500);
            });
        });
    }

    function initAll() {
        document.querySelectorAll('[data-u402-root]').forEach(initRoot);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            document.querySelectorAll('[data-u402-root]').forEach(resetRoot);
        }
    });
})();
</script>
@endonce
