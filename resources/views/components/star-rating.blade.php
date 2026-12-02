@props(['rating' => 5, 'sizeClass' => 'text-sm'])

@php
    $rating = (float) $rating;
@endphp

<div {{ $attributes->merge(['class' => "inline-flex items-center gap-0.5 text-amber-400 {$sizeClass}"]) }}>
    @for($i = 1; $i <= 5; $i++)
        @if($rating >= $i)
            <i class="fa-solid fa-star"></i>
        @elseif($rating >= ($i - 0.5))
            <i class="fa-solid fa-star-half-stroke"></i>
        @else
            <i class="fa-regular fa-star text-slate-300"></i>
        @endif
    @endfor
</div>
