{{-- Lucian UX/UI Prompt #448 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#448 --}}
@props([
    'variant' => 'store',
])

@php
    $currentLocale = app()->getLocale() === 'en' ? 'en' : 'vi';
    $locales = [
        [
            'value' => 'vi',
            'code' => 'VI',
            'lang' => 'vi',
            'button_label' => 'Tiếng Việt',
            'option_label' => 'VI · Tiếng Việt',
        ],
        [
            'value' => 'en',
            'code' => 'EN',
            'lang' => 'en',
            'button_label' => 'English',
            'option_label' => 'EN · English',
        ],
    ];
    $activeIndex = $currentLocale === 'en' ? 1 : 0;
    $activeLocale = $locales[$activeIndex];
    $isAdmin = $variant === 'admin';
@endphp

@once
<style>
.u448{
  --ux-surface:#FFFFFF;
  --ux-surface-2:var(--color-dnd-subtle,#F8FAFC);
  --ux-ink:var(--color-dnd-navy,#0F172A);
  --ux-ink-2:#475569;
  --ux-ink-3:#64748B;
  --ux-line:rgba(15,23,42,.09);
  --ux-line-2:rgba(15,23,42,.15);
  --ux-accent:var(--seasonal-accent,var(--color-dnd-blue,#2563EB));
  --ux-accent-soft:rgba(37,99,235,.10);
  --ux-shadow:rgba(15,23,42,.12);
  --ux-shadow-strong:rgba(15,23,42,.24);
  --ux-ease:cubic-bezier(.2,.8,.2,1);
  --ux-spring:cubic-bezier(.34,1.45,.64,1);
  position:relative;
  display:inline-flex;
  align-items:center;
  flex-shrink:0;
  color:var(--ux-ink);
  -webkit-font-smoothing:antialiased;
  -webkit-tap-highlight-color:transparent;
}
:root[data-theme="dark"] .u448,
.dark .u448{
  --ux-surface:#13141C;
  --ux-surface-2:#1E2030;
  --ux-ink:#F4F0E8;
  --ux-ink-2:rgba(244,240,232,.72);
  --ux-ink-3:rgba(244,240,232,.48);
  --ux-line:rgba(255,255,255,.10);
  --ux-line-2:rgba(255,255,255,.18);
  --ux-accent:#7DB4FF;
  --ux-accent-soft:rgba(125,180,255,.16);
  --ux-shadow:rgba(0,0,0,.45);
  --ux-shadow-strong:rgba(0,0,0,.72);
}
.u448,.u448 *,.u448 *::before,.u448 *::after{box-sizing:border-box}
.u448-w{position:relative;display:inline-flex;align-items:center}
.u448-b{
  display:inline-flex;
  align-items:center;
  gap:7px;
  height:36px;
  padding:0 11px 0 9px;
  border:0;
  border-radius:18px;
  background:var(--ux-surface);
  color:var(--ux-ink);
  font-size:12.5px;
  font-weight:600;
  line-height:1;
  white-space:nowrap;
  cursor:pointer;
  box-shadow:inset 0 0 0 1px var(--ux-line-2),0 6px 16px -10px var(--ux-shadow-strong);
  transition:box-shadow .2s,transform .4s var(--ux-spring),background-color .2s;
}
.u448--admin .u448-b{
  height:32px;
  padding:0 10px 0 8px;
  border-radius:10px;
  font-size:12px;
}
.u448-b:hover{box-shadow:inset 0 0 0 1px var(--ux-accent),0 8px 18px -10px var(--ux-shadow-strong)}
.u448-b:active{transform:scale(.96)}
.u448-b:focus-visible{outline:2px solid var(--ux-accent);outline-offset:3px}
.u448-g{width:19px;height:19px;flex:none;display:inline-flex;align-items:center;justify-content:center;color:var(--ux-accent)}
.u448--admin .u448-g{width:17px;height:17px}
.u448-g svg{width:100%;height:100%;overflow:visible;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round}
.u448-g .mer{transform:translateX(0)}
.u448-g.is-spin .mer{animation:u448-roll .9s cubic-bezier(.3,.7,.2,1)}
.u448-g.is-spin svg{animation:u448-tilt .9s var(--ux-spring)}
@keyframes u448-roll{from{transform:translateX(-16px)}}
@keyframes u448-tilt{30%{transform:rotate(-24deg) scale(1.12)}}
.u448-lb{display:grid;grid-template-columns:minmax(0,1fr);overflow-x:clip;transition:width .45s var(--ux-spring)}
.u448-lb span{grid-area:1/1;justify-self:start;width:max-content;white-space:nowrap;transition:opacity .2s,transform .4s var(--ux-spring),filter .2s}
.u448-lb span.is-out{opacity:0;transform:translateY(-10px);filter:blur(2px)}
.u448-lb span.is-in{animation:u448-in .45s var(--ux-spring)}
@keyframes u448-in{from{opacity:0;transform:translateY(10px);filter:blur(2px)}}
.u448-cv{width:11px;height:11px;flex:none;fill:none;stroke:var(--ux-ink-3);stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;transition:transform .4s var(--ux-spring),stroke .2s}
.u448-b[aria-expanded="true"] .u448-cv{transform:rotate(180deg);stroke:var(--ux-accent)}
.u448-p{
  position:absolute;
  right:0;
  top:calc(100% + 10px);
  min-width:196px;
  margin:0;
  padding:6px;
  list-style:none;
  border-radius:16px;
  background:var(--ux-surface);
  z-index:60;
  box-shadow:inset 0 0 0 1px var(--ux-line),0 22px 44px -18px var(--ux-shadow-strong),0 4px 12px -6px var(--ux-shadow);
  transform-origin:calc(100% - 28px) -24px;
  transform:scale(.3) translateY(-8px);
  opacity:0;
  visibility:hidden;
  outline:none;
  transition:transform .25s var(--ux-ease),opacity .18s,visibility 0s .25s;
}
.u448.is-open .u448-p{
  transform:none;
  opacity:1;
  visibility:visible;
  transition:transform .55s var(--ux-spring),opacity .15s,visibility 0s;
}
.u448-o{
  display:flex;
  align-items:center;
  gap:10px;
  height:38px;
  padding:0 10px;
  border-radius:10px;
  font-size:13px;
  color:var(--ux-ink);
  cursor:pointer;
  opacity:0;
  transform:translateY(-6px);
  transition:background .15s,opacity .15s,transform .35s var(--ux-spring);
}
.u448.is-open .u448-o{
  opacity:1;
  transform:none;
  transition-delay:0s,calc(60ms + var(--i) * 30ms),calc(60ms + var(--i) * 30ms);
}
.u448-o:hover,.u448-o.is-act{background:var(--ux-surface-2)}
.u448-o span{flex:1;white-space:nowrap}
.u448-o em{font-style:normal;font-size:10.5px;font-weight:700;letter-spacing:.04em;color:var(--ux-ink-3)}
.u448-o svg{width:15px;height:15px;flex:none;fill:none;stroke:var(--ux-accent);stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round;opacity:0;transform:scale(.4);transition:opacity .2s,transform .35s var(--ux-spring)}
.u448-o[aria-selected="true"]{font-weight:700;color:var(--ux-accent);background:var(--ux-accent-soft)}
.u448-o[aria-selected="true"] em{color:var(--ux-accent)}
.u448-o[aria-selected="true"] svg{opacity:1;transform:none}
.u448-live{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.u448-form{display:none}
@media (max-width:480px){
  .u448-b{padding:0 9px 0 8px;gap:5px;font-size:12px}
  .u448-p{min-width:176px}
}
@media (prefers-reduced-motion:reduce){
  .u448,.u448 *,.u448 *::before,.u448 *::after{
    animation-duration:.001ms!important;
    animation-iteration-count:1!important;
    transition-duration:.001ms!important;
    scroll-behavior:auto!important;
  }
}
</style>
@endonce

<div class="u448 {{ $isAdmin ? 'u448--admin' : '' }}" data-no-translate data-u448-initial="{{ $activeIndex }}">
    <div class="u448-w">
        <button type="button"
                class="u448-b"
                aria-haspopup="listbox"
                aria-expanded="false"
                aria-label="Chọn ngôn ngữ / Select language">
            <span class="u448-g" aria-hidden="true">
                <svg viewBox="0 0 22 22">
                    <defs><clipPath class="cp"><circle cx="11" cy="11" r="8.6"/></clipPath></defs>
                    <circle cx="11" cy="11" r="8.6"/>
                    <g class="clip">
                        <g class="mer">
                            <path d="M-13 2.4c-4.2 2.6-4.2 14.6 0 17.2M-13 2.4c4.2 2.6 4.2 14.6 0 17.2M-5 2.4c-4.2 2.6-4.2 14.6 0 17.2M-5 2.4c4.2 2.6 4.2 14.6 0 17.2M3 2.4c-4.2 2.6-4.2 14.6 0 17.2M3 2.4c4.2 2.6 4.2 14.6 0 17.2M11 2.4c-4.2 2.6-4.2 14.6 0 17.2M11 2.4c4.2 2.6 4.2 14.6 0 17.2M19 2.4c-4.2 2.6-4.2 14.6 0 17.2M19 2.4c4.2 2.6 4.2 14.6 0 17.2M27 2.4c-4.2 2.6-4.2 14.6 0 17.2M27 2.4c4.2 2.6 4.2 14.6 0 17.2"/>
                        </g>
                        <path d="M2.6 8.2h16.8M2.6 13.8h16.8"/>
                    </g>
                </svg>
            </span>
            <span class="u448-lb"><span lang="{{ $activeLocale['lang'] }}">{{ $activeLocale['button_label'] }}</span></span>
            <svg class="u448-cv" viewBox="0 0 12 12" aria-hidden="true"><path d="M3 4.6 6 7.6l3-3"/></svg>
        </button>

        <ul class="u448-p" role="listbox" aria-label="Chọn ngôn ngữ / Language" tabindex="-1">
            @foreach($locales as $idx => $item)
                <li class="u448-o"
                    role="option"
                    lang="{{ $item['lang'] }}"
                    data-locale="{{ $item['value'] }}"
                    data-label="{{ $item['button_label'] }}"
                    data-code="{{ $item['code'] }}"
                    aria-selected="{{ $idx === $activeIndex ? 'true' : 'false' }}"
                    style="--i:{{ $idx }}">
                    <span>{{ $item['option_label'] }}</span>
                    <em>{{ $item['code'] }}</em>
                    <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8.5l3 3 6-6.5"/></svg>
                </li>
            @endforeach
        </ul>

        <form class="u448-form" action="{{ route('locale.switch') }}" method="POST">
            @csrf
            <input type="hidden" name="locale" value="{{ $currentLocale }}">
        </form>
    </div>
    <p class="u448-live" role="status"></p>
</div>

<script>
(function () {
    var root = document.currentScript && document.currentScript.previousElementSibling;
    if (!root || !root.classList.contains('u448') || root.dataset.u448Init === '1') return;
    root.dataset.u448Init = '1';

    var b = root.querySelector('.u448-b');
    var p = root.querySelector('.u448-p');
    var lb = root.querySelector('.u448-lb');
    var g = root.querySelector('.u448-g');
    var w = root.querySelector('.u448-w');
    var live = root.querySelector('.u448-live');
    var form = root.querySelector('.u448-form');
    var localeInput = form ? form.querySelector('input[name="locale"]') : null;
    var os = [].slice.call(root.querySelectorAll('.u448-o'));
    var cur = parseInt(root.dataset.u448Initial || '0', 10) || 0;
    var act = cur;
    var submitting = false;

    var uid = 'u448' + Math.random().toString(36).slice(2, 7);
    var cp = g.querySelector('.cp');
    cp.id = uid + 'c';
    g.querySelector('.clip').setAttribute('clip-path', 'url(#' + cp.id + ')');
    p.id = uid + 'p';
    b.setAttribute('aria-controls', p.id);
    os.forEach(function (o, k) {
        o.id = uid + 'o' + k;
        o.setAttribute('aria-selected', String(k === cur));
    });

    function fit() {
        var s = lb.querySelector('span:not(.is-out)');
        if (s && s.offsetWidth > 0) {
            lb.style.width = s.offsetWidth + 'px';
        }
    }
    fit();
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(fit);
    }

    function setAct(k) {
        act = (k + os.length) % os.length;
        os.forEach(function (o, n) {
            o.classList.toggle('is-act', n === act);
        });
        p.setAttribute('aria-activedescendant', os[act].id);
    }

    function open() {
        if (submitting) return;
        root.classList.add('is-open');
        b.setAttribute('aria-expanded', 'true');
        setAct(cur);
        p.focus({ preventScroll: true });
    }

    function close(back) {
        root.classList.remove('is-open');
        b.setAttribute('aria-expanded', 'false');
        os.forEach(function (o) {
            o.classList.remove('is-act');
        });
        if (back) {
            b.focus({ preventScroll: true });
        }
    }

    function pick(k) {
        close(true);
        if (k === cur || submitting) return;
        cur = k;
        submitting = true;

        os.forEach(function (o, n) {
            o.setAttribute('aria-selected', String(n === k));
        });

        var chosen = os[k];
        var nextLabel = chosen.dataset.label || chosen.querySelector('span').textContent;
        var nextLocale = chosen.dataset.locale || 'vi';

        lb.querySelectorAll('.is-out').forEach(function (s) {
            s.remove();
        });
        var old = lb.querySelector('span');
        var s = document.createElement('span');
        s.textContent = nextLabel;
        s.lang = chosen.lang;
        s.className = 'is-in';
        if (old) old.classList.add('is-out');
        lb.appendChild(s);
        setTimeout(function () {
            if (old && old.isConnected) old.remove();
        }, 420);
        fit();

        g.classList.remove('is-spin');
        void g.offsetWidth;
        g.classList.add('is-spin');
        live.textContent = 'Language: ' + nextLabel;

        if (form && localeInput) {
            localeInput.value = nextLocale;
            var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.setTimeout(function () {
                form.submit();
            }, reducedMotion ? 0 : 460);
        }
    }

    b.addEventListener('click', function () {
        if (root.classList.contains('is-open')) close();
        else open();
    });

    b.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            open();
        }
    });

    os.forEach(function (o, k) {
        o.addEventListener('click', function () {
            pick(k);
        });
        o.addEventListener('pointerenter', function () {
            if (root.classList.contains('is-open')) setAct(k);
        });
    });

    p.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setAct(act + 1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setAct(act - 1);
        } else if (e.key === 'Home') {
            e.preventDefault();
            setAct(0);
        } else if (e.key === 'End') {
            e.preventDefault();
            setAct(os.length - 1);
        } else if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            pick(act);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            close(true);
        } else if (e.key === 'Tab') {
            close();
        }
    });

    function outside(e) {
        if (!root.isConnected) {
            document.removeEventListener('pointerdown', outside, true);
            return;
        }
        if (root.classList.contains('is-open') && !w.contains(e.target)) {
            close();
        }
    }
    document.addEventListener('pointerdown', outside, true);
})();
</script>
