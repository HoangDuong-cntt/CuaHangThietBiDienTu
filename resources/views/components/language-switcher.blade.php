@props([
    'variant' => 'store',
])

@php
    $currentLocale = app()->getLocale() === 'en' ? 'en' : 'vi';
    $buttonClass = $variant === 'admin'
        ? 'inline-flex items-center gap-1.5 h-8 px-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 hover:border-blue-300 text-slate-700 hover:text-blue-600 text-xs font-semibold shadow-2xs transition-all cursor-pointer'
        : 'inline-flex items-center gap-2 h-9 px-3 rounded-full border border-slate-200/90 bg-slate-50/90 hover:bg-white hover:border-blue-300 text-slate-700 hover:text-blue-600 text-xs font-bold shadow-2xs transition-all cursor-pointer';
@endphp

<div class="relative inline-flex shrink-0" x-data="{ open: false }" @click.away="open = false" @keydown.escape.window="open = false" data-no-translate>
    <button type="button"
            @click="open = !open"
            :aria-expanded="open.toString()"
            aria-label="Chọn ngôn ngữ / Select language"
            class="{{ $buttonClass }}">
        <i class="fa-solid fa-globe text-blue-600 text-xs"></i>
        <span class="tracking-tight">{{ $currentLocale === 'en' ? 'EN' : 'VI' }}<span class="hidden sm:inline">{{ $currentLocale === 'en' ? ' · English' : ' · Tiếng Việt' }}</span></span>
        <i class="fa-solid fa-chevron-down text-[9px] text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180 text-blue-600' : ''"></i>
    </button>

    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 translate-y-1 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-1 scale-95"
         class="absolute right-0 top-full mt-2 w-44 rounded-2xl bg-white border border-slate-200/90 shadow-xl p-1.5 z-50 space-y-0.5">
        <form action="{{ route('locale.switch') }}" method="POST">
            @csrf
            <input type="hidden" name="locale" value="vi">
            <button type="submit"
                    class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $currentLocale === 'vi' ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-slate-900' }}">
                <span class="inline-flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md text-[10px] font-black {{ $currentLocale === 'vi' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600' }}">VI</span>
                    <span>VI · Tiếng Việt</span>
                </span>
                @if($currentLocale === 'vi')
                    <i class="fa-solid fa-check text-[11px] text-blue-600"></i>
                @endif
            </button>
        </form>

        <form action="{{ route('locale.switch') }}" method="POST">
            @csrf
            <input type="hidden" name="locale" value="en">
            <button type="submit"
                    class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $currentLocale === 'en' ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-slate-900' }}">
                <span class="inline-flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md text-[10px] font-black {{ $currentLocale === 'en' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600' }}">EN</span>
                    <span>EN · English</span>
                </span>
                @if($currentLocale === 'en')
                    <i class="fa-solid fa-check text-[11px] text-blue-600"></i>
                @endif
            </button>
        </form>
    </div>
</div>
