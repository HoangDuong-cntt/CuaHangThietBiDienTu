@props([
    'label' => 'Được bảo vệ chống spam bởi D&D Shield',
])

<div {{ $attributes->merge(['class' => 'mt-4 flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-slate-50/90 border border-slate-200/60 text-[11px] text-slate-500']) }}>
    <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-200/80 flex items-center justify-center shrink-0">
        <i class="fa-solid fa-shield-halved text-[10px]"></i>
    </span>
    <span class="font-medium">{{ $label }}</span>
</div>
