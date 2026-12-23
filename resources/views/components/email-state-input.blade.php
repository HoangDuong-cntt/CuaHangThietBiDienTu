{{-- Lucian UX/UI Prompt #434 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#434 --}}
@props([
    'id' => 'email',
    'name' => 'email',
    'label' => 'Địa chỉ Email',
    'value' => '',
    'placeholder' => 'name@email.com',
    'required' => true,
    'autofocus' => false,
    'autocomplete' => 'email',
    'showRequiredMark' => false,
    'helpText' => 'Dùng địa chỉ email hợp lệ của bạn',
    'badText' => 'Email chưa đúng định dạng',
    'okText' => 'Email hợp lệ, bạn có thể tiếp tục',
    'error' => null,
])

@php
    $hasInitialError = is_string($error) && trim($error) !== '';
    $trimmedValue = is_string($value) ? trim($value) : '';
    $hasInitialValid = ! $hasInitialError && $trimmedValue !== '' && filter_var($trimmedValue, FILTER_VALIDATE_EMAIL) !== false;
    $initialState = $hasInitialError ? 'err' : ($hasInitialValid ? 'ok' : 'idle');
    $msgId = $id.'-u434-msg';
@endphp

@once
<style>
.u434 {
    color-scheme: light;
    --ux-page: var(--dnd-bg-page, #ffffff);
    --ux-surface: var(--dnd-bg-page, #ffffff);
    --ux-surface-2: var(--dnd-bg-subtle, #f8fafc);
    --ux-surface-3: var(--dnd-bg-surface, #f1f5f9);
    --ux-ink: var(--dnd-text-heading, #0f172a);
    --ux-ink-2: var(--dnd-text-body, #334155);
    --ux-ink-3: var(--dnd-text-subtle, #64748b);
    --ux-line: var(--dnd-border-light, #e2e8f0);
    --ux-line-2: rgba(15, 23, 42, .16);
    --ux-accent: var(--dnd-primary, #2563eb);
    --ux-accent-2: var(--dnd-primary-hover, #1d4ed8);
    --ux-accent-soft: rgba(37, 99, 235, .12);
    --ux-mint: #119C72;
    --ux-danger: #D93A55;
    --ux-shadow-strong: rgba(15, 23, 42, .22);
    --ux-ease: cubic-bezier(.2, .8, .2, 1);
    --ux-spring: cubic-bezier(.34, 1.45, .64, 1);
    position: relative;
    width: 100%;
    display: block;
    color: var(--ux-ink);
    -webkit-font-smoothing: antialiased;
    letter-spacing: -.01em;
    -webkit-tap-highlight-color: transparent;
}
:root[data-theme="dark"] .u434,
:root.dark .u434 {
    color-scheme: dark;
    --ux-page: #07080D;
    --ux-surface: #13141C;
    --ux-surface-2: #1A1B25;
    --ux-surface-3: #252632;
    --ux-ink: #F4F0E8;
    --ux-ink-2: rgba(244, 240, 232, .68);
    --ux-ink-3: rgba(244, 240, 232, .42);
    --ux-line: rgba(255, 255, 255, .08);
    --ux-line-2: rgba(255, 255, 255, .16);
    --ux-accent: #60A5FA;
    --ux-accent-2: #93C5FD;
    --ux-accent-soft: rgba(96, 165, 250, .18);
    --ux-mint: #7EE8C0;
    --ux-danger: #FF7D8C;
    --ux-shadow-strong: rgba(0, 0, 0, .72);
}
.u434, .u434 *, .u434 *::before, .u434 *::after {
    box-sizing: border-box;
}
.u434-w {
    width: 100%;
}
.u434-lb {
    display: block;
    margin: 0 0 4px 2px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: var(--ux-ink-2);
}
.u434-f {
    position: relative;
    display: flex;
    align-items: center;
    height: 46px;
    padding: 0 12px 0 14px;
    border-radius: 14px;
    background: var(--ux-surface);
    background: light-dark(var(--ux-surface), var(--ux-surface-2));
    box-shadow: 0 0 0 1px var(--ux-line-2), 0 8px 20px -14px var(--ux-shadow-strong);
    transition: box-shadow .3s var(--ux-ease);
    cursor: text;
}
.u434-f.is-focus {
    box-shadow: 0 0 0 1.5px var(--ux-accent), 0 0 0 6px var(--ux-accent-soft), 0 8px 20px -14px var(--ux-shadow-strong);
}
.u434-f.is-err {
    box-shadow: 0 0 0 1.5px var(--ux-danger), 0 0 0 6px color-mix(in srgb, var(--ux-danger) 14%, transparent);
    animation: u434-shake .45s cubic-bezier(.36, .07, .19, .97);
}
.u434-f.is-ok {
    box-shadow: 0 0 0 1.5px var(--ux-mint), 0 0 0 6px color-mix(in srgb, var(--ux-mint) 14%, transparent);
}
@keyframes u434-shake {
    15%, 85% { transform: translateX(-2px); }
    30%, 70% { transform: translateX(5px); }
    45%, 55% { transform: translateX(-7px); }
}
.u434-in {
    flex: 1;
    min-width: 0;
    height: 100%;
    padding: 0;
    border: 0;
    background: none;
    outline: none;
    font: inherit;
    font-size: 14.5px;
    font-weight: 500;
    color: var(--ux-ink);
}
.u434-in::placeholder {
    color: var(--ux-ink-3);
    opacity: .75;
}
.u434 .u434-in:focus-visible {
    outline: none;
}
.u434-ic {
    position: relative;
    flex: none;
    width: 26px;
    height: 26px;
    margin-left: 8px;
}
.u434-ic span {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    display: grid;
    place-items: center;
    opacity: 0;
    transform: scale(.2) rotate(-40deg);
    transition: opacity .15s, transform .25s var(--ux-ease);
}
.u434-ic svg {
    width: 14px;
    height: 14px;
    fill: none;
    stroke: currentColor;
    stroke-width: 3;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.u434-ic .ok {
    background: var(--ux-mint);
    color: var(--ux-surface);
}
.u434-ic .no {
    background: var(--ux-danger);
    color: var(--ux-surface);
}
.u434-f.is-ok .u434-ic .ok,
.u434-f.is-err .u434-ic .no {
    opacity: 1;
    transform: none;
    transition: opacity .15s, transform .6s cubic-bezier(.3, 1.9, .5, 1);
}
.u434-ok path {
    stroke-dasharray: 20;
    stroke-dashoffset: 20;
    transition: none;
}
.u434-f.is-ok .u434-ic .ok path {
    stroke-dashoffset: 0;
    transition: stroke-dashoffset .35s var(--ux-ease) .12s;
}
.u434-msg {
    display: grid;
    margin: 7px 0 0 2px;
    min-height: 18px;
    font-size: 12px;
    line-height: 1.4;
}
.u434-msg span {
    grid-area: 1/1;
    opacity: 0;
    transform: translateY(-6px);
    transition: opacity .2s var(--ux-ease), transform .45s cubic-bezier(.3, 1.5, .5, 1);
}
.u434-msg .h {
    color: var(--ux-ink-3);
}
.u434-msg .e {
    color: var(--ux-danger);
    font-weight: 500;
}
.u434-msg .s {
    color: var(--ux-mint);
    font-weight: 500;
}
.u434-w[data-s="idle"] .u434-msg .h,
.u434-w[data-s="err"] .u434-msg .e,
.u434-w[data-s="ok"] .u434-msg .s {
    opacity: 1;
    transform: none;
}
@media (prefers-reduced-motion: reduce) {
    .u434,
    .u434 *,
    .u434 *::before,
    .u434 *::after {
        animation-duration: .001ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: .001ms !important;
        scroll-behavior: auto !important;
    }
}
</style>
@endonce

<div class="u434" data-u434-root data-bad-msg="{{ $badText }}">
    <div class="u434-w" data-s="{{ $initialState }}">
        <label class="u434-lb" for="{{ $id }}">
            {{ $label }}
            @if($showRequiredMark)
                <span class="text-rose-500">*</span>
            @endif
        </label>
        <div class="u434-f {{ $hasInitialError ? 'is-err' : ($hasInitialValid ? 'is-ok' : '') }}">
            <input class="u434-in"
                   type="email"
                   id="{{ $id }}"
                   name="{{ $name }}"
                   value="{{ $value }}"
                   @if($required) required @endif
                   @if($autofocus) autofocus @endif
                   @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
                   spellcheck="false"
                   placeholder="{{ $placeholder }}"
                   aria-describedby="{{ $msgId }}"
                   aria-invalid="{{ $hasInitialError ? 'true' : 'false' }}">
            <span class="u434-ic" aria-hidden="true">
                <span class="ok u434-ok"><svg viewBox="0 0 24 24"><path d="m5.5 12.5 4 4 9-9.5"/></svg></span>
                <span class="no"><svg viewBox="0 0 24 24"><path d="M12 7v6M12 17h.01"/></svg></span>
            </span>
        </div>
        <p class="u434-msg" id="{{ $msgId }}" aria-live="polite">
            <span class="h" @if($initialState !== 'idle') aria-hidden="true" @endif>{{ $helpText }}</span>
            <span class="e" @if($initialState !== 'err') aria-hidden="true" @endif>{{ $hasInitialError ? $error : $badText }}</span>
            <span class="s" @if($initialState !== 'ok') aria-hidden="true" @endif>{{ $okText }}</span>
        </p>
    </div>
</div>

@once
<script>
(function () {
    var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i;

    function initField(root) {
        if (!root || root.dataset.u434Ready === '1') return;
        root.dataset.u434Ready = '1';

        var w = root.querySelector('.u434-w');
        var f = root.querySelector('.u434-f');
        var input = root.querySelector('.u434-in');
        var h = root.querySelector('.u434-msg .h');
        var e = root.querySelector('.u434-msg .e');
        var s = root.querySelector('.u434-msg .s');
        var badText = root.getAttribute('data-bad-msg') || 'Email chưa đúng định dạng';
        var rmQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
        var timer = 0;

        function set(st, customErr) {
            w.dataset.s = st;
            f.classList.toggle('is-ok', st === 'ok');
            if (st === 'err') {
                if (customErr) {
                    e.textContent = customErr;
                }
                f.classList.remove('is-err');
                void f.offsetWidth;
                f.classList.add('is-err');
            } else {
                f.classList.remove('is-err');
            }

            input.setAttribute('aria-invalid', st === 'err' ? 'true' : 'false');
            [h, e, s].forEach(function (x) {
                x.setAttribute('aria-hidden', 'true');
            });
            ({ idle: h, err: e, ok: s })[st].removeAttribute('aria-hidden');
        }

        function check() {
            var v = input.value.trim();
            if (!v) {
                e.textContent = badText;
                set('idle');
                return;
            }
            e.textContent = badText;
            set(EMAIL_RE.test(v) ? 'ok' : 'err');
        }

        input.addEventListener('input', function () {
            clearTimeout(timer);
            e.textContent = badText;
            f.classList.add('is-focus');
            if (w.dataset.s !== 'idle') {
                set('idle');
            }
            timer = setTimeout(function () {
                if (root.isConnected) {
                    check();
                }
            }, rmQuery.matches ? 300 : 800);
        });

        input.addEventListener('focus', function () {
            f.classList.add('is-focus');
        });

        input.addEventListener('blur', function () {
            f.classList.remove('is-focus');
            clearTimeout(timer);
            check();
        });

        f.addEventListener('click', function () {
            f.classList.add('is-focus');
            input.focus({ preventScroll: true });
        });

        if (document.activeElement === input) {
            f.classList.add('is-focus');
        }
    }

    function initAll() {
        document.querySelectorAll('[data-u434-root]').forEach(initField);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
</script>
@endonce
