{{-- Lucian UX/UI Prompt #442 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#442 --}}
@once
<style>
.u442-root {
    --ux-surface: var(--dnd-bg-page, #ffffff);
    --ux-surface-2: var(--dnd-bg-subtle, #f8fafc);
    --ux-ink: var(--dnd-text-heading, #0f172a);
    --ux-line-2: rgba(15, 23, 42, .16);
    --ux-accent: var(--dnd-primary, #2563eb);
    --ux-accent-ink: #ffffff;
    --ux-danger: #ef4444;
    --ux-shadow-strong: rgba(15, 23, 42, .3);
    --ux-ease: cubic-bezier(.2, .8, .2, 1);
}
:root[data-theme="dark"] .u442-root,
:root.dark .u442-root {
    --ux-surface: #13141C;
    --ux-surface-2: #1A1B25;
    --ux-ink: #F4F0E8;
    --ux-line-2: rgba(255, 255, 255, .16);
    --ux-accent: #60A5FA;
    --ux-accent-ink: #0B0C12;
    --ux-danger: #FF7D8C;
    --ux-shadow-strong: rgba(0, 0, 0, .72);
}
.u442-cart {
    --ux-surface: var(--dnd-bg-page, #ffffff);
    --ux-surface-2: var(--dnd-bg-subtle, #f8fafc);
    --ux-ink: var(--dnd-text-heading, #0f172a);
    --ux-accent: var(--dnd-primary, #2563eb);
    --ux-ease: cubic-bezier(.2, .8, .2, 1);
}
:root[data-theme="dark"] .u442-cart,
:root.dark .u442-cart {
    --ux-surface: #13141C;
    --ux-surface-2: #1A1B25;
    --ux-ink: #F4F0E8;
    --ux-accent: #60A5FA;
}
.u442-cart .u442-cart-ic {
    display: inline-block;
    transform-origin: center center;
}
.u442-cart.is-hit .u442-cart-ic {
    animation: u442-wig .6s cubic-bezier(.3, 1.4, .5, 1);
}
@keyframes u442-wig {
    0% { transform: none; }
    20% { transform: translateY(3px) scale(1.08, .9); }
    40% { transform: rotate(-12deg); }
    60% { transform: rotate(9deg); }
    80% { transform: rotate(-4deg); }
    100% { transform: none; }
}
.u442-cart .u442-bd {
    display: inline-flex;
    transform-origin: center center;
}
.u442-cart.is-hit .u442-bd {
    animation: u442-bump .55s cubic-bezier(.3, 1.8, .5, 1) .05s;
}
@keyframes u442-bump {
    0% { transform: scale(1); }
    35% { transform: scale(1.5) translateY(-3px); }
    100% { transform: none; }
}
.u442-cart:focus-visible,
.u442-add:focus-visible {
    outline: 2px solid var(--ux-accent, #2563eb);
    outline-offset: 3px;
}
.u442-add {
    transform: scale(var(--u442-k, 1));
    transition: transform .45s cubic-bezier(.34, 1.7, .5, 1);
}
.u442-add:active {
    --u442-k: .92;
    transition: transform .1s var(--ux-ease, cubic-bezier(.2, .8, .2, 1));
}
.u442-fly {
    position: fixed;
    left: 0;
    top: 0;
    width: 56px;
    height: 56px;
    border-radius: 14px;
    overflow: hidden;
    display: grid;
    place-items: center;
    background: #F1F5F9;
    border: 1px solid rgba(15, 23, 42, .12);
    box-shadow: 0 12px 24px -8px rgba(15, 23, 42, .32);
    z-index: 60;
    pointer-events: none;
    will-change: transform, opacity;
}
:root[data-theme="dark"] .u442-fly,
:root.dark .u442-fly {
    background: #1A1B25;
    border-color: rgba(255, 255, 255, .16);
    box-shadow: 0 12px 24px -8px rgba(0, 0, 0, .72);
}
.u442-fly img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.u442-fly svg {
    width: 28px;
    height: 28px;
    color: var(--dnd-primary, #2563eb);
}
.u442-live {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip-path: inset(50%);
    white-space: nowrap;
}
@media (prefers-reduced-motion: reduce) {
    .u442-cart,
    .u442-cart *,
    .u442-add,
    .u442-fly {
        animation-duration: .001ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: .001ms !important;
    }
}
</style>

<div class="u442-root" aria-hidden="false">
    <p id="u442-live-region" class="u442-live" role="status" aria-live="polite"></p>
</div>

<script>
(function () {
    if (window.DndAddToCartEffect) return;

    var rmQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    var lastTrigger = null;

    document.addEventListener('pointerdown', function (event) {
        if (event.target instanceof Element) {
            var btn = event.target.closest('button, a');
            if (btn) {
                lastTrigger = btn;
            }
        }
    }, true);

    document.addEventListener('click', function (event) {
        if (event.target instanceof Element) {
            var btn = event.target.closest('button, a');
            if (btn) {
                lastTrigger = btn;
            }
        }
    }, true);

    function markAddButtons() {
        document.querySelectorAll('button[onclick*="addToCart"], #btnAddToCart, #video-modal-product-cart').forEach(function (btn) {
            btn.classList.add('u442-add');
        });
    }

    function resolveCartTargets() {
        var carts = [].slice.call(document.querySelectorAll('[data-u442-cart]')).filter(function (el) {
            var rect = el.getBoundingClientRect();
            return rect.width > 0 && rect.height > 0;
        });

        return {
            primary: carts[0] || document.querySelector('[data-u442-cart]'),
            all: document.querySelectorAll('[data-u442-cart]'),
            badges: document.querySelectorAll('[data-cart-count]')
        };
    }

    function resolveSourceElement(triggerEl, preferredSelector) {
        if (preferredSelector) {
            var explicit = document.querySelector(preferredSelector);
            if (explicit) return explicit;
        }

        var trigger = triggerEl || lastTrigger;
        if (!(trigger instanceof Element)) {
            return document.getElementById('mainProductImage');
        }

        var container = trigger.closest('[data-u442-card], article, .group, #video-modal-product-box, .rounded-2xl, .rounded-3xl, .bg-white');
        if (container) {
            var imgs = [].slice.call(container.querySelectorAll('img')).filter(function (img) {
                var r = img.getBoundingClientRect();
                return r.width >= 36 && r.height >= 36 && img.getAttribute('src');
            });
            if (imgs.length > 0) {
                return imgs[0];
            }
        }

        var pdpImage = document.getElementById('mainProductImage');
        if (pdpImage) {
            return pdpImage;
        }

        return trigger;
    }

    function updateBadgesAndHit(nextCount) {
        var targets = resolveCartTargets();

        targets.badges.forEach(function (badge) {
            if (typeof nextCount === 'number' && !Number.isNaN(nextCount)) {
                badge.textContent = String(nextCount);
            } else {
                var current = parseInt((badge.textContent || '').trim(), 10) || 0;
                badge.textContent = String(current + 1);
            }
        });

        var resolvedCount = targets.badges.length > 0
            ? (parseInt((targets.badges[0].textContent || '').trim(), 10) || 0)
            : (typeof nextCount === 'number' ? nextCount : 0);

        targets.all.forEach(function (cartEl) {
            cartEl.setAttribute('aria-label', 'Giỏ hàng, ' + resolvedCount + ' sản phẩm');
            cartEl.classList.remove('is-hit');
            void cartEl.offsetWidth;
            cartEl.classList.add('is-hit');
        });

        var live = document.getElementById('u442-live-region');
        if (live) {
            live.textContent = 'Đã thêm vào giỏ hàng, hiện có ' + resolvedCount + ' sản phẩm';
        }
    }

    function createFlyingNode(sourceEl) {
        var fly = document.createElement('span');
        fly.className = 'u442-fly';
        fly.setAttribute('aria-hidden', 'true');

        var imgSrc = null;
        if (sourceEl instanceof HTMLImageElement) {
            imgSrc = sourceEl.currentSrc || sourceEl.getAttribute('src');
        } else if (sourceEl instanceof Element) {
            var nestedImg = sourceEl.querySelector('img');
            if (nestedImg) {
                imgSrc = nestedImg.currentSrc || nestedImg.getAttribute('src');
            }
        }

        if (imgSrc) {
            var img = document.createElement('img');
            img.src = imgSrc;
            img.alt = '';
            fly.appendChild(img);
        } else {
            fly.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14l-1.2 11a2 2 0 0 1-2 1.8H8.2a2 2 0 0 1-2-1.8z"/><path d="M9 7V6a3 3 0 0 1 6 0v1"/></svg>';
        }

        return fly;
    }

    function trigger(triggerEl, nextCount, preferredSelector) {
        markAddButtons();

        var targets = resolveCartTargets();
        var cart = targets.primary;
        var source = resolveSourceElement(triggerEl, preferredSelector);
        var rm = rmQuery.matches;

        if (rm || !cart || !source || typeof Element.prototype.animate !== 'function') {
            updateBadgesAndHit(nextCount);
            return;
        }

        var sourceRect = source.getBoundingClientRect();
        var badgeEl = cart.querySelector('[data-cart-count]') || cart;
        var cartRect = badgeEl.getBoundingClientRect();

        if (sourceRect.width <= 0 || sourceRect.height <= 0 || cartRect.width <= 0) {
            updateBadgesAndHit(nextCount);
            return;
        }

        var fly = createFlyingNode(source);
        document.body.appendChild(fly);

        var sx = sourceRect.left + (sourceRect.width / 2) - 28;
        var sy = sourceRect.top + (sourceRect.height / 2) - 28;
        var ex = cartRect.left + (cartRect.width / 2) - 28;
        var ey = cartRect.top + (cartRect.height / 2) - 28;
        var cx = (sx + ex) / 2 - 20;
        var cy = Math.max(8, Math.min(sy, ey) - 90);
        var frames = [];

        for (var i = 0; i <= 12; i++) {
            var t = i / 12;
            var u = 1 - t;
            var x = (u * u * sx) + (2 * u * t * cx) + (t * t * ex);
            var y = (u * u * sy) + (2 * u * t * cy) + (t * t * ey);

            frames.push({
                transform: 'translate(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px) scale(' + (1 - (t * 0.66)).toFixed(3) + ') rotate(' + (t * 24).toFixed(1) + 'deg)',
                opacity: t > 0.92 ? 0 : 1,
                offset: t
            });
        }

        var settled = false;
        function finish() {
            if (settled) return;
            settled = true;
            if (fly.isConnected) fly.remove();
            updateBadgesAndHit(nextCount);
        }

        var anim = fly.animate(frames, {
            duration: 720,
            easing: 'cubic-bezier(.45, 0, .55, 1)',
            fill: 'forwards'
        });

        anim.onfinish = finish;
        anim.oncancel = finish;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', markAddButtons);
    } else {
        markAddButtons();
    }

    window.DndAddToCartEffect = {
        trigger: trigger,
        hit: updateBadgesAndHit,
        refreshButtons: markAddButtons
    };
})();
</script>
@endonce
