{{-- Lucian UX/UI Prompt #018 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#018 --}}
@props([
    'inputId',
    'name' => 'quantity',
    'value' => 1,
    'min' => 1,
    'max' => 99,
    'unitPrice' => 0,
    'label' => 'Số lượng',
    'limitHint' => null,
])

@php
    $minVal = max(1, (int) $min);
    $maxVal = max($minVal, min(99, (int) $max));
    $initialVal = max($minVal, min(99, (int) $value));
    $unitTotal = max(0, (int) round((float) $unitPrice));
@endphp

@once
<style>
.u018{
  --ux-page:var(--color-dnd-surface,#FFFFFF);
  --ux-surface:#FFFFFF;
  --ux-surface-2:var(--color-dnd-subtle,#F1F5F9);
  --ux-surface-3:#E2E8F0;
  --ux-ink:var(--color-dnd-navy,#0F172A);
  --ux-ink-2:#475569;
  --ux-ink-3:#64748B;
  --ux-line:rgba(15,23,42,.10);
  --ux-line-2:rgba(15,23,42,.17);
  --ux-accent:var(--seasonal-accent,var(--color-dnd-blue,#2563EB));
  --ux-shadow-strong:rgba(15,23,42,.26);
  --ux-ease:cubic-bezier(.2,.8,.2,1);
  --ux-spring:cubic-bezier(.34,1.45,.64,1);
  display:inline-flex;
  align-items:center;
  color:var(--ux-ink);
  -webkit-font-smoothing:antialiased;
  -webkit-tap-highlight-color:transparent;
}
:root[data-theme="dark"] .u018,
.dark .u018{
  --ux-page:#07080D;
  --ux-surface:#13141C;
  --ux-surface-2:#1A1B25;
  --ux-surface-3:#252632;
  --ux-ink:#F4F0E8;
  --ux-ink-2:rgba(244,240,232,.68);
  --ux-ink-3:rgba(244,240,232,.42);
  --ux-line:rgba(255,255,255,.08);
  --ux-line-2:rgba(255,255,255,.16);
  --ux-accent:#7DB4FF;
  --ux-shadow-strong:rgba(0,0,0,.72);
}
.u018,.u018 *,.u018 *::before,.u018 *::after{box-sizing:border-box}
.u018-input{display:none!important}
.u018-step{
  display:inline-flex;
  align-items:center;
  height:52px;
  padding:5px;
  border-radius:999px;
  background:var(--ux-surface);
  box-shadow:0 0 0 1px var(--ux-line),0 16px 30px -22px var(--ux-shadow-strong);
}
.u018-step.is-shake{animation:u018-no .42s var(--ux-ease)}
@keyframes u018-no{
  20%{transform:translateX(-6px)}
  40%{transform:translateX(5px)}
  60%{transform:translateX(-3px)}
  80%{transform:translateX(2px)}
}
.u018-b{
  width:42px;
  height:42px;
  border:0;
  padding:0;
  border-radius:50%;
  background:var(--ux-surface-2);
  color:var(--ux-ink);
  display:grid;
  place-items:center;
  cursor:pointer;
  transition:transform .4s var(--ux-spring),background-color .25s var(--ux-ease),opacity .3s var(--ux-ease);
}
.u018-b:hover{background:var(--ux-surface-3)}
.u018-b:active{transform:scale(.86)}
.u018-b:focus-visible{outline:2px solid var(--ux-accent);outline-offset:2px}
.u018-b[aria-disabled="true"]{opacity:.35}
.u018-b svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2.4;stroke-linecap:round}
.u018-b.pl{background:var(--ux-ink);color:var(--ux-page)}
.u018-b.pl:hover{background:var(--ux-ink)}
.u018-num{
  display:flex;
  justify-content:center;
  width:48px;
  height:34px;
  overflow:hidden;
  font-size:22px;
  font-weight:780;
  line-height:34px;
  font-variant-numeric:tabular-nums;
  letter-spacing:-.02em;
  color:var(--ux-ink);
  user-select:none;
}
.u018-col{
  display:flex;
  flex-direction:column;
  width:15px;
  transition:transform .55s var(--ux-spring),width .4s var(--ux-ease),opacity .3s var(--ux-ease);
}
.u018-col span{height:34px;text-align:center}
.u018-col.is-hide{width:0!important;opacity:0}
.u018-sr{
  position:absolute;
  width:1px;
  height:1px;
  overflow:hidden;
  clip-path:inset(50%);
  white-space:nowrap;
}
@media (max-width:480px){
  .u018-step{height:48px;padding:4px}
  .u018-b{width:40px;height:40px}
  .u018-num{width:44px;font-size:20px}
  .u018-col{width:14px}
}
@media (prefers-reduced-motion:reduce){
  .u018,.u018 *,.u018 *::before,.u018 *::after{
    animation-duration:.001ms!important;
    animation-iteration-count:1!important;
    transition-duration:.001ms!important;
    scroll-behavior:auto!important;
  }
}
</style>
@endonce

<div class="u018"
     data-u018-min="{{ $minVal }}"
     data-u018-max="{{ $maxVal }}"
     data-u018-initial="{{ $initialVal }}"
     data-u018-unit-price="{{ $unitTotal }}"
     @if($limitHint) data-u018-limit-hint="{{ $limitHint }}" @endif>
    <input class="u018-input"
           id="{{ $inputId }}"
           name="{{ $name }}"
           type="hidden"
           value="{{ $initialVal }}">
    <div class="u018-step" role="group" aria-label="{{ $label }}">
        <button class="u018-b mi" type="button" aria-label="Giảm 1 sản phẩm" aria-disabled="{{ $initialVal <= $minVal ? 'true' : 'false' }}">
            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 10h10"/></svg>
        </button>
        <span class="u018-num" aria-live="polite" aria-atomic="true" data-no-translate>
            <span class="u018-sr">{{ $initialVal }} sản phẩm</span>
            <span class="u018-col {{ $initialVal < 10 ? 'is-hide' : '' }}" aria-hidden="true"></span>
            <span class="u018-col" aria-hidden="true"></span>
        </span>
        <button class="u018-b pl" type="button" aria-label="Tăng 1 sản phẩm" aria-disabled="{{ $initialVal >= $maxVal ? 'true' : 'false' }}">
            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 5v10M5 10h10"/></svg>
        </button>
    </div>
</div>

@once
<script>
(function () {
    if (window.__u018StepperBooted) return;
    window.__u018StepperBooted = true;

    var fmt = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 });
    var rafMap = new WeakMap();
    var stateMap = new WeakMap();
    var observerMap = new WeakMap();
    var lastWrittenMap = new WeakMap();
    var controllers = new Set();

    function isReducedMotion() {
        return Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    function parseVnd(text) {
        var digits = String(text || '').replace(/[^\d]/g, '');
        return digits ? parseInt(digits, 10) : 0;
    }

    function formatVnd(amount) {
        return fmt.format(Math.max(0, Math.round(amount))) + ' ₫';
    }

    function setMoneyText(el, text) {
        lastWrittenMap.set(el, text);
        el.textContent = text;
        var obs = observerMap.get(el);
        if (obs) {
            obs.takeRecords();
        }
    }

    function countMoneyTo(el, target) {
        if (!el) return;
        target = Math.max(0, Math.round(Number(target) || 0));

        var prev = stateMap.get(el);
        var from = prev ? prev.shown : parseVnd(el.textContent);

        if (prev && prev.target === target && prev.shown === target && !rafMap.get(el)) {
            return;
        }

        var activeRaf = rafMap.get(el);
        if (activeRaf) {
            cancelAnimationFrame(activeRaf);
            rafMap.delete(el);
        }

        var st = { shown: from, target: target };
        stateMap.set(el, st);

        if (from === target || isReducedMotion()) {
            st.shown = target;
            setMoneyText(el, formatVnd(target));
            return;
        }

        var t0 = performance.now();
        var D = 520;

        function tick(now) {
            var x = Math.min(1, Math.max(0, (now - t0) / D));
            var val = x >= 1
                ? target
                : Math.round(from + (target - from) * (1 - Math.pow(1 - x, 3)));
            st.shown = val;
            setMoneyText(el, formatVnd(val));

            if (x < 1 && el.isConnected) {
                rafMap.set(el, requestAnimationFrame(tick));
            } else {
                st.shown = target;
                rafMap.delete(el);
            }
        }

        rafMap.set(el, requestAnimationFrame(tick));
    }

    function watchMoneyElement(el) {
        if (!el || el.dataset.u018MoneyWatched === '1') return;
        el.dataset.u018MoneyWatched = '1';
        var initial = parseVnd(el.textContent);
        stateMap.set(el, { shown: initial, target: initial });
        lastWrittenMap.set(el, el.textContent);

        var observer = new MutationObserver(function () {
            if (lastWrittenMap.get(el) === el.textContent) return;

            var externalTarget = parseVnd(el.textContent);
            var st = stateMap.get(el) || { shown: externalTarget, target: externalTarget };

            if (externalTarget === st.target) {
                if (rafMap.get(el)) {
                    setMoneyText(el, formatVnd(st.shown));
                } else {
                    lastWrittenMap.set(el, el.textContent);
                }
                return;
            }

            // Server returned a different authoritative amount (e.g., remove item or Hot Sale tier):
            // restore current visual frame first, then count smoothly to server value.
            setMoneyText(el, formatVnd(st.shown));
            countMoneyTo(el, externalTarget);
        });

        observerMap.set(el, observer);
        observer.observe(el, { childList: true, characterData: true, subtree: true });
    }

    function syncCartSummaryOptimistic() {
        var rows = document.querySelectorAll('[data-cart-row]');
        var totalQty = 0;
        var subtotal = 0;

        rows.forEach(function (row) {
            var stepper = row.querySelector('.u018');
            if (stepper && stepper.__u018State) {
                var qty = stepper.__u018State.q;
                var unitPrice = stepper.__u018State.unitPrice;
                totalQty += qty;
                subtotal += qty * unitPrice;
            } else {
                var fallbackQty = parseInt(row.dataset.quantity || '1', 10) || 1;
                var fallbackLine = parseInt(row.dataset.lineTotal || '0', 10) || parseVnd(row.querySelector('.cart-line-total')?.textContent);
                totalQty += fallbackQty;
                subtotal += fallbackLine;
            }
        });

        document.querySelectorAll('[data-cart-count-total]').forEach(function (el) {
            el.textContent = String(totalQty);
        });
        document.querySelectorAll('[data-cart-subtotal], [data-cart-total]').forEach(function (el) {
            watchMoneyElement(el);
            countMoneyTo(el, subtotal);
        });
    }

    function initStepper(root) {
        if (!root || root.dataset.u018Init === '1') return;
        root.dataset.u018Init = '1';

        var step = root.querySelector('.u018-step');
        var input = root.querySelector('.u018-input');
        var mi = root.querySelector('.mi');
        var pl = root.querySelector('.pl');
        var cols = root.querySelectorAll('.u018-col');
        var sr = root.querySelector('.u018-sr');
        var row = root.closest('[data-cart-row]');
        var lineTotalEl = row ? row.querySelector('.cart-line-total') : null;

        var MIN = parseInt(root.dataset.u018Min || '1', 10) || 1;
        var MAX = Math.max(MIN, parseInt(root.dataset.u018Max || '99', 10) || 99);
        var q = parseInt(root.dataset.u018Initial || '1', 10) || MIN;
        var unitPrice = parseInt(root.dataset.u018UnitPrice || '0', 10) || 0;
        var limitHint = root.dataset.u018LimitHint || '';

        if (lineTotalEl) {
            watchMoneyElement(lineTotalEl);
        }

        Array.prototype.forEach.call(cols, function (c) {
            c.innerHTML = '';
            for (var d = 0; d < 10; d++) {
                var s = document.createElement('span');
                s.textContent = String(d);
                c.appendChild(s);
            }
        });

        var state = { q: q, unitPrice: unitPrice };
        root.__u018State = state;

        function shake() {
            step.classList.remove('is-shake');
            void step.offsetWidth;
            step.classList.add('is-shake');
        }

        function render(animateTotals) {
            var tens = Math.floor(q / 10);
            var ones = q % 10;
            cols[0].style.transform = 'translateY(' + (-tens * 34) + 'px)';
            cols[0].classList.toggle('is-hide', tens === 0);
            cols[1].style.transform = 'translateY(' + (-ones * 34) + 'px)';
            mi.setAttribute('aria-disabled', String(q <= MIN));
            pl.setAttribute('aria-disabled', String(q >= MAX));
            sr.textContent = q + ' sản phẩm';
            state.q = q;
            if (input) {
                input.value = String(q);
            }
            if (animateTotals) {
                if (lineTotalEl && unitPrice > 0) {
                    countMoneyTo(lineTotalEl, q * unitPrice);
                }
                syncCartSummaryOptimistic();
            }
        }

        function bump(d) {
            var n = q + d;
            if (n < MIN || n > MAX) {
                shake();
                if (n > MAX && limitHint) {
                    sr.textContent = limitHint;
                }
                return;
            }
            q = n;
            render(true);
            if (input) {
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        mi.addEventListener('click', function () { bump(-1); });
        pl.addEventListener('click', function () { bump(1); });
        step.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowUp' || e.key === 'ArrowRight') {
                e.preventDefault();
                bump(1);
            } else if (e.key === 'ArrowDown' || e.key === 'ArrowLeft') {
                e.preventDefault();
                bump(-1);
            }
        });

        // Initial silent placement without animating on page load
        cols[0].style.transition = 'none';
        cols[1].style.transition = 'none';
        render(false);
        void step.offsetWidth;
        cols[0].style.transition = '';
        cols[1].style.transition = '';

        controllers.add({
            syncFromInput: function () {
                if (!input || !root.isConnected) return;
                var synced = parseInt(input.value || '', 10);
                if (Number.isFinite(synced) && synced >= MIN && synced !== q) {
                    q = synced;
                    shake();
                    render(true);
                }
            }
        });
    }

    function bootAll() {
        document.querySelectorAll('.u018').forEach(initStepper);
        document.querySelectorAll('[data-cart-subtotal], [data-cart-total]').forEach(watchMoneyElement);

        // If app.js reverts quantity after a server rejection, roll odometer & money back
        var msgEl = document.querySelector('[data-cart-message]');
        if (msgEl && msgEl.dataset.u018ErrorWatched !== '1') {
            msgEl.dataset.u018ErrorWatched = '1';
            var msgObserver = new MutationObserver(function () {
                if (msgEl.classList.contains('form-errors')) {
                    controllers.forEach(function (ctrl) { ctrl.syncFromInput(); });
                }
            });
            msgObserver.observe(msgEl, { attributes: true, childList: true, characterData: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootAll);
    } else {
        bootAll();
    }
})();
</script>
@endonce
