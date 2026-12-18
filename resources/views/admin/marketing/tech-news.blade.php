@extends('layouts.admin')

@section('title', 'Góc công nghệ & Tin tức API')

@section('content')
@php
    $formatSectionsToHtml = static function (mixed $sections): string {
        if (! is_array($sections) || $sections === []) {
            return '';
        }

        $chunks = [];
        foreach ($sections as $sec) {
            if (! is_array($sec)) {
                continue;
            }
            if (! empty($sec['heading'])) {
                $chunks[] = '<h2>'.e((string) $sec['heading']).'</h2>';
            }
            foreach ((array) ($sec['paragraphs'] ?? []) as $p) {
                $chunks[] = '<p>'.e((string) $p).'</p>';
            }
            if (! empty($sec['tips']) && is_array($sec['tips'])) {
                $lis = collect($sec['tips'])->map(static fn (mixed $t): string => '<li>'.e((string) $t).'</li>')->implode('');
                $chunks[] = '<ul>'.$lis.'</ul>';
            }
        }

        return implode("\n", $chunks);
    };

    $articlePayloads = [];
    foreach ($shopArticles->items() as $art) {
        $filters = is_array($art->recommended_filters) ? $art->recommended_filters : [];
        $articlePayloads[$art->id] = [
            'id' => $art->id,
            'article_type' => $art->article_type,
            'title' => $art->title,
            'slug' => $art->slug ?? '',
            'topic' => $art->topic ?? 'workspace',
            'category_label' => $art->category_label ?? 'GÓC LÀM VIỆC',
            'tag_label' => $art->tag_label ?? '',
            'read_time' => $art->read_time ?? '',
            'author_name' => $art->author_name ?? '',
            'excerpt' => $art->excerpt ?? '',
            'content_html' => (string) ($art->content_html ?: $formatSectionsToHtml($art->sections)),
            'takeaways_text' => is_array($art->takeaways) ? implode("\n", $art->takeaways) : '',
            'recommended_category' => (string) ($filters['category'] ?? ''),
            'recommended_battery' => (string) ($filters['battery'] ?? ''),
            'recommended_sort' => (string) ($filters['sort'] ?? 'bestseller'),
            'image_url' => $art->image_url ?? '',
            'resolved_image_url' => $art->resolvedImageUrl(),
            'is_pinned' => (bool) $art->is_pinned,
            'is_active' => (bool) $art->is_active,
            'sort_order' => (int) $art->sort_order,
            'published_at' => $art->published_at?->timezone('Asia/Ho_Chi_Minh')->format('Y-m-d\TH:i') ?? '',
            'update_url' => route('admin.marketing.tech-news.articles.update', $art),
        ];
    }

    foreach ($externalArticles->items() as $art) {
        $articlePayloads[$art->id] = [
            'id' => $art->id,
            'article_type' => $art->article_type,
            'source_id' => $art->source_id ? (string) $art->source_id : '',
            'source_name' => $art->source_name ?? '',
            'external_url' => $art->external_url ?? '',
            'title' => $art->title,
            'category_label' => $art->category_label ?? 'TIN CÔNG NGHỆ',
            'excerpt' => $art->excerpt ?? '',
            'image_url' => $art->image_url ?? '',
            'resolved_image_url' => $art->resolvedImageUrl(),
            'is_pinned' => (bool) $art->is_pinned,
            'is_active' => (bool) $art->is_active,
            'is_manually_edited' => (bool) $art->is_manually_edited,
            'sort_order' => (int) $art->sort_order,
            'published_at' => $art->published_at?->timezone('Asia/Ho_Chi_Minh')->format('Y-m-d\TH:i') ?? '',
            'update_url' => route('admin.marketing.tech-news.articles.update', $art),
        ];
    }

    $sourcePayloads = [];
    foreach ($sources as $src) {
        $sourcePayloads[$src->id] = [
            'id' => $src->id,
            'name' => $src->name,
            'feed_url' => $src->feed_url,
            'default_category_label' => $src->default_category_label ?? 'TIN CÔNG NGHỆ',
            'sort_order' => (int) $src->sort_order,
            'is_active' => (bool) $src->is_active,
            'update_url' => route('admin.marketing.tech-news.sources.update', $src),
        ];
    }
@endphp

<div class="space-y-6" x-data="techNewsManager({
    storeArticleUrl: '{{ route('admin.marketing.tech-news.articles.store') }}',
    storeSourceUrl: '{{ route('admin.marketing.tech-news.sources.store') }}',
    nextShopSort: {{ (int) $stats['next_shop_sort'] }},
    nextSourceSort: {{ (int) $stats['next_source_sort'] }},
    articlesMap: @js($articlePayloads),
    sourcesMap: @js($sourcePayloads)
})" @keydown.escape.window="articleModalOpen = false; sourceModalOpen = false">

    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 flex flex-wrap items-center gap-2.5">
                <span>Góc công nghệ &amp; Tin tức API ngoài</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-blue-600 text-white">
                    HOME • /tech-corner
                </span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Tin tức ngoài tự động cập nhật bài báo mới nhất từ nguồn RSS (VnExpress, Thanh Niên...) theo lịch Cron; bài viết riêng của Shop được thêm &amp; biên tập trực tiếp bằng tay.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('tech-corner.index') }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold">
                <i class="fa-solid fa-arrow-up-right-from-square text-slate-500"></i>
                <span>Xem /tech-corner</span>
            </a>

            <form method="POST" action="{{ route('admin.marketing.tech-news.sync') }}" class="inline">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs cursor-pointer">
                    <i class="fa-solid fa-rotate"></i>
                    <span>Đồng bộ RSS ngay</span>
                </button>
            </form>

            <button type="button" @click="openCreateSource()"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold cursor-pointer">
                <i class="fa-solid fa-rss text-amber-600"></i>
                <span>+ Nguồn RSS</span>
            </button>

            <button type="button" @click="openCreateArticle('shop')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-2xs cursor-pointer">
                <i class="fa-solid fa-pen-nib"></i>
                <span>+ Viết bài mới (Shop)</span>
            </button>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 space-y-1">
            <div class="font-bold">Vui lòng kiểm tra lại dữ liệu nhập:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-2xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Bài viết của Shop</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-2xl font-black text-slate-900 tabular-nums">{{ $stats['shop_active'] }}</span>
                <span class="text-xs text-slate-500">/ {{ $stats['shop_total'] }} tổng bài</span>
            </div>
        </div>
        <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-2xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Tin từ API / RSS</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-2xl font-black text-blue-600 tabular-nums">{{ $stats['external_active'] }}</span>
                <span class="text-xs text-slate-500">/ {{ $stats['external_total'] }} tổng tin</span>
            </div>
        </div>
        <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-2xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Nguồn RSS hoạt động</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-2xl font-black text-emerald-600 tabular-nums">{{ $stats['sources_active'] }}</span>
                <span class="text-xs text-slate-500">/ {{ $stats['sources_total'] }} nguồn</span>
            </div>
        </div>
        <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-2xs">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Thùng rác (Chặn kéo lại)</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-2xl font-black text-rose-600 tabular-nums">{{ $stats['trash_total'] }}</span>
                <span class="text-xs text-slate-500">bài đã xóa mềm</span>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs & Filter Bar -->
    <div class="rounded-xl bg-white border border-slate-200 shadow-2xs overflow-hidden">
        <div class="border-b border-slate-200 px-4 pt-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1 -mb-px">
                @foreach ([
                    'shop' => ['label' => 'Bài viết của Shop', 'count' => $stats['shop_total']],
                    'external' => ['label' => 'Tin tức từ API/RSS', 'count' => $stats['external_total']],
                    'sources' => ['label' => 'Nguồn API/RSS', 'count' => $stats['sources_total']],
                    'trash' => ['label' => 'Thùng rác tin API', 'count' => $stats['trash_total']],
                ] as $tabKey => $tabMeta)
                    <a href="{{ route('admin.marketing.tech-news.index', array_filter(['tab' => $tabKey, 'search' => $search])) }}"
                       class="px-4 py-2.5 text-xs font-bold border-b-2 transition-colors flex items-center gap-1.5 {{ $tab === $tabKey ? 'border-blue-600 text-blue-600 bg-blue-50/40' : 'border-transparent text-slate-600 hover:text-slate-900 hover:border-slate-300' }}">
                        <span>{{ $tabMeta['label'] }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums {{ $tab === $tabKey ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600' }}">{{ $tabMeta['count'] }}</span>
                    </a>
                @endforeach
            </div>

            @if ($tab !== 'sources')
                <form method="GET" action="{{ route('admin.marketing.tech-news.index') }}" class="flex flex-wrap items-center gap-2 pb-2.5">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Tìm tiêu đề, slug, nguồn..."
                           class="h-8 px-3 rounded-lg border border-slate-300 text-xs focus:border-blue-500 outline-none w-48 sm:w-56">

                    @if ($tab === 'shop')
                        <select name="topic" class="h-8 px-2.5 rounded-lg border border-slate-300 text-xs bg-white">
                            <option value="">Tất cả chuyên mục</option>
                            @foreach ($shopTopics as $tKey => $tLabel)
                                <option value="{{ $tKey }}" @selected($topic === $tKey)>{{ $tLabel }}</option>
                            @endforeach
                        </select>
                    @elseif ($tab === 'external')
                        <select name="source_id" class="h-8 px-2.5 rounded-lg border border-slate-300 text-xs bg-white">
                            <option value="">Tất cả nguồn</option>
                            @foreach ($sources as $src)
                                <option value="{{ $src->id }}" @selected($sourceFilter === (int) $src->id)>{{ $src->name }}</option>
                            @endforeach
                        </select>
                    @endif

                    @if ($tab !== 'trash')
                        <select name="status" class="h-8 px-2.5 rounded-lg border border-slate-300 text-xs bg-white">
                            <option value="">Tất cả trạng thái</option>
                            <option value="active" @selected($status === 'active')>Đang hiển thị</option>
                            <option value="inactive" @selected($status === 'inactive')>Đang ẩn</option>
                            <option value="pinned" @selected($status === 'pinned')>Đang ghim ưu tiên</option>
                            @if ($tab === 'external')
                                <option value="edited" @selected($status === 'edited')>Đã sửa tay</option>
                            @endif
                        </select>
                    @endif

                    <button type="submit" class="h-8 px-3 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                        Lọc
                    </button>
                </form>
            @endif
        </div>

        <!-- TAB 1: SHOP ARTICLES -->
        @if ($tab === 'shop')
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px]">
                        <tr>
                            <th class="px-4 py-3 text-left">Bài viết</th>
                            <th class="px-4 py-3 text-left">Chuyên mục</th>
                            <th class="px-4 py-3 text-center">Thứ tự</th>
                            <th class="px-4 py-3 text-center">Hiển thị</th>
                            <th class="px-4 py-3 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($shopArticles as $article)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 max-w-md">
                                    <div class="flex items-start gap-3">
                                        <img src="{{ $article->resolvedImageUrl() }}" alt="{{ $article->title }}"
                                             class="w-16 h-12 rounded-lg object-cover border border-slate-200 shrink-0 bg-slate-100"
                                             onerror="this.src='/images/placeholder.svg'">
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 flex items-center gap-1.5 flex-wrap">
                                                @if ($article->is_pinned)
                                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">GHIM</span>
                                                @endif
                                                <a href="{{ route('tech-corner.show', $article->slug) }}" target="_blank" rel="noopener noreferrer" class="hover:text-blue-600 truncate">
                                                    {{ $article->title }}
                                                </a>
                                            </div>
                                            <div class="text-[11px] text-slate-500 font-mono truncate mt-0.5">/tech-corner/{{ $article->slug }}</div>
                                            @if ($article->excerpt)
                                                <p class="text-[11px] text-slate-500 line-clamp-1 mt-0.5">{{ $article->excerpt }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold text-[11px]">
                                        {{ $shopTopics[$article->topic] ?? $article->category_label }}
                                    </span>
                                    <div class="text-[10px] text-slate-400 mt-1">{{ $article->read_time ?: '5 phút đọc' }}</div>
                                </td>
                                <td class="px-4 py-3 text-center font-mono text-slate-700">{{ $article->sort_order }}</td>
                                <td class="px-4 py-3 text-center">
                                    @if ($article->is_active)
                                        <span class="inline-flex px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[10px] border border-emerald-200">Đang hiện</span>
                                    @else
                                        <span class="inline-flex px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px] border border-slate-200">Đang ẩn</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <form method="POST" action="{{ route('admin.marketing.tech-news.articles.toggle-pin', $article) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded border text-[11px] font-semibold cursor-pointer {{ $article->is_pinned ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                                            {{ $article->is_pinned ? 'Bỏ ghim' : 'Ghim' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.marketing.tech-news.articles.toggle-status', $article) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold cursor-pointer">
                                            {{ $article->is_active ? 'Ẩn' : 'Hiện' }}
                                        </button>
                                    </form>
                                    <button type="button" @click="openEditArticle({{ $article->id }})"
                                            class="px-2.5 py-1 rounded border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-semibold cursor-pointer">
                                        Sửa
                                    </button>
                                    <form method="POST" action="{{ route('admin.marketing.tech-news.articles.destroy', $article) }}" class="inline"
                                          data-confirm="Bạn chắc chắn muốn xóa bài viết này khỏi Góc công nghệ?" data-confirm-title="Xóa bài viết Shop" data-confirm-button="Xóa bài">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-semibold cursor-pointer">
                                            Xóa
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-500">Chưa có bài viết Shop nào khớp điều kiện lọc.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($shopArticles->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $shopArticles->links() }}</div>
            @endif

        <!-- TAB 2: EXTERNAL API/RSS ARTICLES -->
        @elseif ($tab === 'external')
            <div class="px-4 py-2.5 bg-blue-50/70 border-b border-blue-100 flex flex-wrap items-center justify-between gap-2 text-xs text-blue-900">
                <span>Danh sách bên dưới được <strong>kéo tự động từ nguồn RSS mỗi 10 phút</strong> (và tự làm mới khi cache hết hạn). Bạn có thể sửa ghi đè, ghim, ẩn hoặc xóa bớt tin không phù hợp.</span>
                <button type="button" @click="openCreateArticle('external')"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white hover:bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-semibold cursor-pointer shrink-0">
                    <i class="fa-solid fa-plus"></i>
                    <span>Thêm tin ngoài thủ công</span>
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px]">
                        <tr>
                            <th class="px-4 py-3 text-left">Tin tức ngoài</th>
                            <th class="px-4 py-3 text-left">Nguồn &amp; Bảo vệ sửa tay</th>
                            <th class="px-4 py-3 text-left">Ngày đăng</th>
                            <th class="px-4 py-3 text-center">Trạng thái</th>
                            <th class="px-4 py-3 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($externalArticles as $article)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 max-w-md">
                                    <div class="flex items-start gap-3">
                                        <img src="{{ $article->resolvedImageUrl() }}" alt="{{ $article->title }}"
                                             class="w-16 h-12 rounded-lg object-cover border border-slate-200 shrink-0 bg-slate-100"
                                             onerror="this.src='/images/placeholder.svg'">
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 flex items-center gap-1.5 flex-wrap">
                                                @if ($article->is_pinned)
                                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">GHIM</span>
                                                @endif
                                                <a href="{{ $article->external_url }}" target="_blank" rel="noopener noreferrer" class="hover:text-blue-600 truncate">
                                                    {{ $article->title }} &nearr;
                                                </a>
                                            </div>
                                            <p class="text-[11px] text-slate-500 line-clamp-1 mt-0.5">{{ $article->excerpt }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">{{ $article->source_name }}</div>
                                    <div class="mt-1 flex items-center gap-1">
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">{{ $article->category_label }}</span>
                                        @if ($article->is_manually_edited)
                                            <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">Đã sửa tay (Cron không ghi đè)</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600">
                                    {{ $article->published_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') ?? 'Vừa cập nhật' }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if ($article->is_active)
                                        <span class="inline-flex px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[10px] border border-emerald-200">Đang hiện</span>
                                    @else
                                        <span class="inline-flex px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px] border border-slate-200">Đang ẩn</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <form method="POST" action="{{ route('admin.marketing.tech-news.articles.toggle-pin', $article) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded border text-[11px] font-semibold cursor-pointer {{ $article->is_pinned ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                                            {{ $article->is_pinned ? 'Bỏ ghim' : 'Ghim' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.marketing.tech-news.articles.toggle-status', $article) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold cursor-pointer">
                                            {{ $article->is_active ? 'Ẩn' : 'Hiện' }}
                                        </button>
                                    </form>
                                    <button type="button" @click="openEditArticle({{ $article->id }})"
                                            class="px-2.5 py-1 rounded border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-semibold cursor-pointer">
                                        Sửa ghi đè
                                    </button>
                                    <form method="POST" action="{{ route('admin.marketing.tech-news.articles.destroy', $article) }}" class="inline"
                                          data-confirm="Bài viết sẽ bị chuyển vào thùng rác và Cron RSS sẽ KHÔNG tự động kéo lại bài này nữa. Tiếp tục?" data-confirm-title="Xóa tin tức API ngoài" data-confirm-button="Xóa tin">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-semibold cursor-pointer">
                                            Xóa
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-500">Chưa có bài viết API ngoài nào. Nhấn "Đồng bộ RSS ngay" để kéo tin mới nhất.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($externalArticles->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $externalArticles->links() }}</div>
            @endif

        <!-- TAB 3: RSS SOURCES -->
        @elseif ($tab === 'sources')
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px]">
                        <tr>
                            <th class="px-4 py-3 text-left">Tên nguồn &amp; Feed URL</th>
                            <th class="px-4 py-3 text-left">Nhãn mặc định</th>
                            <th class="px-4 py-3 text-center">Số tin</th>
                            <th class="px-4 py-3 text-left">Trạng thái đồng bộ gần nhất</th>
                            <th class="px-4 py-3 text-center">Kích hoạt</th>
                            <th class="px-4 py-3 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($sources as $source)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 max-w-md">
                                    <div class="font-bold text-slate-900">{{ $source->name }}</div>
                                    <div class="text-[11px] font-mono text-slate-500 truncate mt-0.5">{{ $source->feed_url }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold text-[11px]">{{ $source->default_category_label }}</span>
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-slate-800 tabular-nums">{{ $source->articles_count }}</td>
                                <td class="px-4 py-3">
                                    @if ($source->last_synced_at)
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $source->last_sync_status === 'success' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                                {{ $source->last_sync_status === 'success' ? 'Thành công' : 'Lỗi' }}
                                            </span>
                                            <span class="text-[11px] text-slate-500">{{ $source->last_synced_at->timezone('Asia/Ho_Chi_Minh')->format('d/m H:i') }} ({{ $source->last_sync_count }} tin)</span>
                                        </div>
                                        @if ($source->last_error)
                                            <div class="text-[10px] text-rose-600 mt-0.5 line-clamp-1">{{ $source->last_error }}</div>
                                        @endif
                                    @else
                                        <span class="text-[11px] text-slate-400">Chưa đồng bộ lần nào</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if ($source->is_active)
                                        <span class="inline-flex px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[10px] border border-emerald-200">Đang bật</span>
                                    @else
                                        <span class="inline-flex px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px] border border-slate-200">Đang tắt</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <form method="POST" action="{{ route('admin.marketing.tech-news.sync') }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="source_id" value="{{ $source->id }}">
                                        <button type="submit" class="px-2.5 py-1 rounded border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[11px] font-semibold cursor-pointer">
                                            Đồng bộ
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.marketing.tech-news.sources.toggle', $source) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold cursor-pointer">
                                            {{ $source->is_active ? 'Tắt' : 'Bật' }}
                                        </button>
                                    </form>
                                    <button type="button" @click="openEditSource({{ $source->id }})"
                                            class="px-2.5 py-1 rounded border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-semibold cursor-pointer">
                                        Sửa
                                    </button>
                                    <form method="POST" action="{{ route('admin.marketing.tech-news.sources.destroy', $source) }}" class="inline"
                                          data-confirm="Xóa nguồn RSS này? Các tin đã kéo trước đó sẽ được giữ lại (gỡ liên kết nguồn)." data-confirm-title="Xóa nguồn RSS" data-confirm-button="Xóa nguồn">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-semibold cursor-pointer">
                                            Xóa
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-500">Chưa có nguồn RSS/API nào được cấu hình.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        <!-- TAB 4: TRASH (BLOCKED FROM CRON RE-PULL) -->
        @else
            <div class="px-4 py-3 bg-amber-50 border-b border-amber-200 text-xs text-amber-800">
                Các tin tức nằm trong thùng rác sẽ <strong>tự động bị Cron Schedule bỏ qua</strong> (không kéo lại từ RSS). Nếu bạn "Xóa vĩnh viễn", Cron có thể kéo lại nếu tin vẫn còn trên feed gốc.
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px]">
                        <tr>
                            <th class="px-4 py-3 text-left">Tiêu đề tin đã xóa</th>
                            <th class="px-4 py-3 text-left">Nguồn</th>
                            <th class="px-4 py-3 text-left">Thời gian xóa</th>
                            <th class="px-4 py-3 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($trashedArticles as $article)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-800">{{ $article->title }}</div>
                                    <div class="text-[11px] text-slate-500 truncate max-w-lg">{{ $article->external_url }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $article->source_name }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $article->deleted_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <form method="POST" action="{{ route('admin.marketing.tech-news.articles.restore', $article->id) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[11px] font-semibold cursor-pointer">
                                            Khôi phục
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.marketing.tech-news.articles.force-destroy', $article->id) }}" class="inline"
                                          data-confirm="Xóa vĩnh viễn bản ghi này? Nếu RSS vẫn còn bài viết này, lần đồng bộ sau có thể kéo lại." data-confirm-title="Xóa vĩnh viễn" data-confirm-button="Xóa vĩnh viễn">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-semibold cursor-pointer">
                                            Xóa vĩnh viễn
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-slate-500">Thùng rác hiện đang trống.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($trashedArticles->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $trashedArticles->links() }}</div>
            @endif
        @endif
    </div>

    <!-- MODAL 1: CREATE / EDIT ARTICLE -->
    <div x-show="articleModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div @click.outside="articleModalOpen = false" class="w-full max-w-3xl rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900" x-text="articleModalTitle"></h3>
                <button type="button" @click="articleModalOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form method="POST" :action="articleFormAction" enctype="multipart/form-data" class="p-6 overflow-y-auto space-y-4 text-xs">
                @csrf
                <template x-if="articleIsEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="article_type" x-model="articleForm.article_type">

                <template x-if="articleForm.article_type === 'external' && articleIsEdit">
                    <div class="rounded-lg bg-indigo-50 border border-indigo-200 px-3 py-2 text-[11px] text-indigo-800">
                        Khi lưu chỉnh sửa bài viết từ nguồn ngoài, hệ thống tự đánh dấu <strong>Đã sửa tay</strong> để Cron RSS không ghi đè lại nội dung của bạn.
                    </div>
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Tiêu đề bài viết <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" x-model="articleForm.title" required maxlength="255"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                    </div>

                    <template x-if="articleForm.article_type === 'shop'">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Chuyên mục <span class="text-rose-500">*</span></label>
                            <select name="topic" x-model="articleForm.topic" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                                @foreach ($shopTopics as $tKey => $tLabel)
                                    <option value="{{ $tKey }}">{{ $tLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </template>

                    <template x-if="articleForm.article_type === 'shop'">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Slug URL (để trống tự tạo)</label>
                            <input type="text" name="slug" x-model="articleForm.slug" placeholder="vd: chon-laptop-sinh-vien"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                        </div>
                    </template>

                    <template x-if="articleForm.article_type === 'external'">
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Liên kết gốc (URL) <span class="text-rose-500">*</span></label>
                            <input type="url" name="external_url" x-model="articleForm.external_url" required maxlength="700" placeholder="https://vnexpress.net/..."
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                        </div>
                    </template>

                    <template x-if="articleForm.article_type === 'external'">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nguồn RSS liên kết</label>
                            <select name="source_id" x-model="articleForm.source_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                                <option value="">-- Nhập thủ công / Không gắn --</option>
                                @foreach ($sources as $src)
                                    <option value="{{ $src->id }}">{{ $src->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </template>

                    <template x-if="articleForm.article_type === 'external'">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tên nguồn hiển thị</label>
                            <input type="text" name="source_name" x-model="articleForm.source_name" placeholder="VD: VnExpress Số Hóa"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                    </template>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nhãn chuyên mục trên thẻ</label>
                        <input type="text" name="category_label" x-model="articleForm.category_label" placeholder="VD: GÓC LÀM VIỆC hoặc TIN CÔNG NGHỆ"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Thứ tự sắp xếp</label>
                        <input type="number" name="sort_order" x-model="articleForm.sort_order" min="0" max="9999"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Tóm tắt ngắn (Excerpt)</label>
                        <textarea name="excerpt" x-model="articleForm.excerpt" rows="2" maxlength="1000"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                    </div>

                    <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl bg-slate-50 border border-slate-200 p-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tải ảnh đại diện lên (tối đa 4MB)</label>
                            <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif"
                                   class="block w-full text-[11px] text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 file:font-semibold">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Hoặc URL ảnh</label>
                            <input type="text" name="image_url" x-model="articleForm.image_url" placeholder="/images/blog-workspace.jpg hoặc https://..."
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono bg-white">
                        </div>
                    </div>

                    <template x-if="articleForm.article_type === 'shop'">
                        <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Thời gian đọc</label>
                                <input type="text" name="read_time" x-model="articleForm.read_time" placeholder="5 phút đọc"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Nhãn tag</label>
                                <input type="text" name="tag_label" x-model="articleForm.tag_label" placeholder="Cảm hứng mỗi ngày"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Tác giả</label>
                                <input type="text" name="author_name" x-model="articleForm.author_name" placeholder="Đội ngũ D&D Studio"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                            </div>
                        </div>
                    </template>

                    <template x-if="articleForm.article_type === 'shop'">
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Nội dung chi tiết (hỗ trợ HTML an toàn như &lt;h2&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;strong&gt;)</label>
                            <textarea name="content_html" x-model="articleForm.content_html" rows="7"
                                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono"></textarea>
                        </div>
                    </template>

                    <template x-if="articleForm.article_type === 'shop'">
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Điểm cốt lõi cần nhớ (mỗi dòng 1 ý)</label>
                            <textarea name="takeaways_text" x-model="articleForm.takeaways_text" rows="3"
                                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                        </div>
                    </template>

                    <template x-if="articleForm.article_type === 'shop'">
                        <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Danh mục sản phẩm gợi ý trong bài</label>
                                <select name="recommended_category" x-model="articleForm.recommended_category" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                                    <option value="">-- Tất cả danh mục --</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->slug }}">{{ $cat->name }} ({{ $cat->slug }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Sắp xếp gợi ý SP</label>
                                <select name="recommended_sort" x-model="articleForm.recommended_sort" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                                    <option value="bestseller">Bán chạy nhất</option>
                                    <option value="battery_desc">Pin trâu nhất</option>
                                    <option value="sale">Đang giảm giá</option>
                                    <option value="newest">Mới nhất</option>
                                </select>
                            </div>
                        </div>
                    </template>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Ngày đăng</label>
                        <input type="datetime-local" name="published_at" x-model="articleForm.published_at"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>

                    <div class="flex items-center gap-6 pt-5">
                        <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="articleForm.is_active" class="rounded border-slate-300 text-blue-600">
                            <span>Hiển thị ngoài web</span>
                        </label>
                        <label class="inline-flex items-center gap-2 font-semibold text-amber-800 cursor-pointer">
                            <input type="hidden" name="is_pinned" value="0">
                            <input type="checkbox" name="is_pinned" value="1" x-model="articleForm.is_pinned" class="rounded border-slate-300 text-amber-600">
                            <span>Ghim lên đầu</span>
                        </label>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="articleModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                        Hủy
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">
                        Lưu bài viết
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: CREATE / EDIT RSS SOURCE -->
    <div x-show="sourceModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div @click.outside="sourceModalOpen = false" class="w-full max-w-lg rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900" x-text="sourceIsEdit ? 'Cập nhật nguồn RSS/API' : 'Thêm nguồn RSS/API mới'"></h3>
                <button type="button" @click="sourceModalOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form method="POST" :action="sourceFormAction" class="p-6 space-y-4 text-xs">
                @csrf
                <template x-if="sourceIsEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tên nguồn hiển thị <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="sourceForm.name" required maxlength="120" placeholder="VD: VnExpress Số Hóa"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Feed URL (RSS / XML) <span class="text-rose-500">*</span></label>
                    <input type="url" name="feed_url" x-model="sourceForm.feed_url" required maxlength="500" placeholder="https://vnexpress.net/rss/khoa-hoc-cong-nghe.rss"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nhãn chuyên mục mặc định</label>
                        <input type="text" name="default_category_label" x-model="sourceForm.default_category_label" maxlength="60"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Thứ tự</label>
                        <input type="number" name="sort_order" x-model="sourceForm.sort_order" min="0" max="9999"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="sourceForm.is_active" class="rounded border-slate-300 text-blue-600">
                    <span>Kích hoạt đồng bộ tự động qua Cron Schedule</span>
                </label>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="sourceModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                        Hủy
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">
                        Lưu nguồn RSS
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function techNewsManager(config) {
    return {
        articleModalOpen: false,
        articleIsEdit: false,
        articleFormAction: config.storeArticleUrl,
        articleModalTitle: 'Thêm bài viết Góc công nghệ',
        articleForm: {
            article_type: 'shop',
            title: '',
            slug: '',
            topic: 'workspace',
            source_id: '',
            source_name: '',
            external_url: '',
            category_label: 'GÓC LÀM VIỆC',
            tag_label: 'Cảm hứng mỗi ngày',
            read_time: '5 phút đọc',
            author_name: 'Đội ngũ D&D Studio',
            excerpt: '',
            content_html: '',
            takeaways_text: '',
            recommended_category: '',
            recommended_battery: '',
            recommended_sort: 'bestseller',
            image_url: '',
            is_pinned: false,
            is_active: true,
            sort_order: config.nextShopSort,
            published_at: '',
        },
        sourceModalOpen: false,
        sourceIsEdit: false,
        sourceFormAction: config.storeSourceUrl,
        sourceForm: {
            name: '',
            feed_url: '',
            default_category_label: 'TIN CÔNG NGHỆ',
            sort_order: config.nextSourceSort,
            is_active: true,
        },
        openCreateArticle(type) {
            this.articleIsEdit = false;
            this.articleFormAction = config.storeArticleUrl;
            this.articleModalTitle = type === 'external' ? 'Thêm bài viết ngoài thủ công' : 'Viết bài mới cho Góc công nghệ (Shop)';
            this.articleForm = {
                article_type: type,
                title: '',
                slug: '',
                topic: 'workspace',
                source_id: '',
                source_name: type === 'external' ? 'Tin công nghệ' : 'Góc công nghệ D&D',
                external_url: '',
                category_label: type === 'external' ? 'TIN CÔNG NGHỆ' : 'GÓC LÀM VIỆC',
                tag_label: 'Cảm hứng mỗi ngày',
                read_time: '5 phút đọc',
                author_name: 'Đội ngũ D&D Studio',
                excerpt: '',
                content_html: '',
                takeaways_text: '',
                recommended_category: '',
                recommended_battery: '',
                recommended_sort: 'bestseller',
                image_url: '',
                is_pinned: false,
                is_active: true,
                sort_order: type === 'external' ? 0 : config.nextShopSort,
                published_at: '',
            };
            this.articleModalOpen = true;
        },
        openEditArticle(id) {
            const item = config.articlesMap?.[id];
            if (!item) return;
            this.articleIsEdit = true;
            this.articleFormAction = item.update_url;
            this.articleModalTitle = item.article_type === 'external' ? 'Sửa ghi đè tin tức từ nguồn ngoài' : 'Chỉnh sửa bài viết Góc công nghệ';
            this.articleForm = {
                article_type: item.article_type,
                title: item.title || '',
                slug: item.slug || '',
                topic: item.topic || 'workspace',
                source_id: item.source_id || '',
                source_name: item.source_name || '',
                external_url: item.external_url || '',
                category_label: item.category_label || '',
                tag_label: item.tag_label || '',
                read_time: item.read_time || '',
                author_name: item.author_name || '',
                excerpt: item.excerpt || '',
                content_html: item.content_html || '',
                takeaways_text: item.takeaways_text || '',
                recommended_category: item.recommended_category || '',
                recommended_battery: item.recommended_battery || '',
                recommended_sort: item.recommended_sort || 'bestseller',
                image_url: item.image_url || '',
                is_pinned: Boolean(item.is_pinned),
                is_active: Boolean(item.is_active),
                sort_order: Number(item.sort_order || 0),
                published_at: item.published_at || '',
            };
            this.articleModalOpen = true;
        },
        openCreateSource() {
            this.sourceIsEdit = false;
            this.sourceFormAction = config.storeSourceUrl;
            this.sourceForm = {
                name: '',
                feed_url: '',
                default_category_label: 'TIN CÔNG NGHỆ',
                sort_order: config.nextSourceSort,
                is_active: true,
            };
            this.sourceModalOpen = true;
        },
        openEditSource(id) {
            const src = config.sourcesMap?.[id];
            if (!src) return;
            this.sourceIsEdit = true;
            this.sourceFormAction = src.update_url;
            this.sourceForm = {
                name: src.name || '',
                feed_url: src.feed_url || '',
                default_category_label: src.default_category_label || 'TIN CÔNG NGHỆ',
                sort_order: Number(src.sort_order || 0),
                is_active: Boolean(src.is_active),
            };
            this.sourceModalOpen = true;
        },
    };
}
</script>
@endsection
