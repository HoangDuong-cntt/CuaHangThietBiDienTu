@php
    $isExternal = ! empty($article['is_external']) && ! empty($article['external_url']);
    $cardUrl = $isExternal ? $article['external_url'] : route('tech-corner.show', $article['slug']);
    $rawImage = (string) ($article['image'] ?? 'images/blog-workspace.jpg');
    $cardImage = (str_starts_with($rawImage, 'http://') || str_starts_with($rawImage, 'https://') || str_starts_with($rawImage, '/'))
        ? $rawImage
        : asset($rawImage);
@endphp
<a href="{{ $cardUrl }}"
   @if($isExternal) target="_blank" rel="noopener noreferrer" @endif
   class="tilt-card rounded-2xl bg-white border border-slate-200/80 overflow-hidden shadow-2xs hover:shadow-md transition-all group flex flex-col" data-tilt>
    <div class="h-48 bg-[#F8FAFC] overflow-hidden relative shrink-0">
        <img
            src="{{ $cardImage }}"
            alt="{{ $article['title'] }}"
            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
            onerror="this.src='/images/placeholder.svg'"
        >
        @if(! empty($article['source_name']))
            <span class="absolute top-3 left-3 px-2.5 py-0.5 rounded-full {{ $isExternal ? 'bg-slate-900/80 text-white' : 'bg-white/90 text-slate-700 border border-slate-200/80' }} backdrop-blur-xs text-[10px] font-bold shadow-2xs">
                {{ $article['source_name'] }}
            </span>
        @endif
    </div>
    <div class="p-5 space-y-2 flex-1 flex flex-col justify-between">
        <div class="space-y-2">
            <span class="text-[10px] font-bold {{ $isExternal ? 'text-blue-600/85' : 'text-slate-400' }} uppercase tracking-wider block">
                {{ $article['category_label'] }}
            </span>
            <h3 class="font-bold text-sm text-slate-900 group-hover:text-blue-600 transition-colors leading-snug line-clamp-2">
                {{ $article['title'] }}
            </h3>
            @if(! empty($showExcerpt) && ! empty($article['excerpt']))
                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    {{ $article['excerpt'] }}
                </p>
            @endif
        </div>
        <div class="pt-3 text-[11px] text-slate-400 font-medium flex items-center justify-between">
            <span>{{ $isExternal ? ($article['published_at'] ?? 'Vừa cập nhật') : (($article['read_time'] ?? '5 phút đọc').' • '.($article['tag_label'] ?? 'Góc công nghệ')) }}</span>
            <span class="group-hover:text-blue-600 transition-colors">&nearr;</span>
        </div>
    </div>
</a>
