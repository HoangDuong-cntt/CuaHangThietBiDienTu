@extends('layouts.admin')

@section('title', 'Tra cứu nhanh sản phẩm (CSKH)')

@section('content')
<div class="space-y-5" id="cskh-quick-lookup">
    <!-- Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl font-bold text-slate-900">Tra cứu nhanh sản phẩm</h1>
                <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-bold text-blue-700 border border-blue-200">
                    Dành cho CSKH &amp; Tư vấn
                </span>
            </div>
            <p class="mt-1 text-xs text-slate-500">
                Gõ tên máy, mã SKU sản phẩm/biến thể hoặc màu sắc để xem tức thì giá bán, tồn kho từng phiên bản, bảo hành và thông số kỹ thuật.
            </p>
        </div>
        <div class="text-xs text-slate-500">
            Phím tắt tìm nhanh: <kbd class="rounded border border-slate-300 bg-white px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-700">/</kbd>
        </div>
    </div>

    <!-- Search & Filter Toolbar -->
    <form id="lookup-filter-form" method="GET" action="{{ route('admin.quick-lookup.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs md:grid-cols-12">
        <div class="relative md:col-span-5">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input
                id="lookup-search-input"
                type="search"
                name="q"
                value="{{ $filters['q'] }}"
                placeholder="Tìm tên máy, SKU (VD: IP16PM, LOGI-G915X), màu sắc..."
                class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm text-slate-900 focus:border-blue-500 focus:outline-hidden"
            >
        </div>

        <div class="md:col-span-2">
            <select id="lookup-category-select" name="category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-hidden">
                <option value="">Tất cả danh mục</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="md:col-span-2">
            <select id="lookup-brand-select" name="brand_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-hidden">
                <option value="">Tất cả hãng</option>
                @foreach($brands as $brand)
                    <option value="{{ $brand->id }}" @selected((string) $filters['brand_id'] === (string) $brand->id)>{{ $brand->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="md:col-span-2">
            <select id="lookup-stock-select" name="stock" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-hidden">
                <option value="all" @selected($filters['stock'] === 'all')>Tất cả tồn kho</option>
                <option value="in_stock" @selected($filters['stock'] === 'in_stock')>Còn hàng</option>
                <option value="low_stock" @selected($filters['stock'] === 'low_stock')>Sắp hết hàng</option>
                <option value="out_of_stock" @selected($filters['stock'] === 'out_of_stock')>Hết hàng</option>
            </select>
        </div>

        <div class="flex gap-2 md:col-span-1">
            <a href="{{ route('admin.quick-lookup.index') }}" class="flex w-full items-center justify-center rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100" title="Xóa bộ lọc">
                Đặt lại
            </a>
        </div>
    </form>

    <!-- 2-Column Split Workspace -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 lg:items-start">
        <!-- Left Result List -->
        <section id="lookup-results-panel" class="rounded-xl border border-slate-200 bg-white shadow-2xs {{ $selectedDetail ? 'lg:col-span-5' : 'lg:col-span-12' }}">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">
                    Kết quả tra cứu
                </span>
                <span id="lookup-count-badge" class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                    {{ count($products) }} / {{ $totalMatching }} sản phẩm
                </span>
            </div>

            <div id="lookup-results-list" class="max-h-[72vh] divide-y divide-slate-100 overflow-y-auto">
                @forelse($products as $item)
                    @php
                        $isSelected = $selectedDetail && $selectedDetail['id'] === $item['id'];
                        $stockClasses = match ($item['stock_badge']) {
                            'out_of_stock' => 'bg-rose-50 text-rose-700 border-rose-200',
                            'low_stock' => 'bg-amber-50 text-amber-700 border-amber-200',
                            default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        };
                        $stockText = match ($item['stock_badge']) {
                            'out_of_stock' => 'Hết hàng',
                            'low_stock' => "Sắp hết ({$item['total_stock']})",
                            default => "Còn {$item['total_stock']} sp",
                        };
                    @endphp
                    <button
                        type="button"
                        data-product-id="{{ $item['id'] }}"
                        class="lookup-item-btn flex w-full items-start gap-3 p-3.5 text-left transition-colors hover:bg-slate-50 cursor-pointer {{ $isSelected ? 'bg-blue-50/70 ring-1 ring-inset ring-blue-200' : '' }}"
                    >
                        <img
                            src="{{ $item['image_url'] }}"
                            alt="{{ $item['name'] }}"
                            class="h-14 w-14 shrink-0 rounded-lg border border-slate-200 bg-slate-50 object-cover"
                            onerror="this.src='/images/placeholder.svg'"
                        >
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-sm font-bold text-slate-900 line-clamp-2">{{ $item['name'] }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                <span class="font-mono font-semibold text-slate-700">{{ $item['sku_master'] }}</span>
                                <span>&bull;</span>
                                <span>{{ $item['brand'] }}</span>
                                <span>&bull;</span>
                                <span>BH {{ $item['warranty_months'] }} tháng</span>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-sm font-black text-blue-600">{{ $item['current_price_formatted'] }}</span>
                                    @if($item['is_on_sale'])
                                        <span class="text-[11px] text-slate-400 line-through">{{ $item['base_price_formatted'] }}</span>
                                    @endif
                                </div>
                                <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $stockClasses }}">
                                    {{ $stockText }}
                                </span>
                            </div>
                        </div>
                    </button>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">
                        Không tìm thấy sản phẩm phù hợp với từ khóa tra cứu.
                    </div>
                @endforelse
            </div>
        </section>

        <!-- Right Quick Info Detail Panel -->
        <section id="lookup-detail-panel" class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs lg:col-span-7 lg:sticky lg:top-20 {{ $selectedDetail ? '' : 'hidden' }}">
            @if($selectedDetail)
                @include('admin.quick-lookup._detail', ['detail' => $selectedDetail])
            @else
                <div class="py-16 text-center text-sm text-slate-500">
                    Chọn một sản phẩm ở cột bên trái để xem nhanh thông tin tư vấn khách hàng.
                </div>
            @endif
        </section>
    </div>
</div>

<script>
(() => {
    const searchUrl = @json(route('admin.quick-lookup.search'));
    const detailUrlTemplate = @json(route('admin.quick-lookup.show', ['product' => '__ID__']));

    const searchInput = document.getElementById('lookup-search-input');
    const categorySelect = document.getElementById('lookup-category-select');
    const brandSelect = document.getElementById('lookup-brand-select');
    const stockSelect = document.getElementById('lookup-stock-select');
    const resultsList = document.getElementById('lookup-results-list');
    const countBadge = document.getElementById('lookup-count-badge');
    const detailPanel = document.getElementById('lookup-detail-panel');
    const resultsPanel = document.getElementById('lookup-results-panel');

    let activeProductId = @json($selectedDetail['id'] ?? null);
    let debounceTimer = null;
    let searchController = null;
    let detailController = null;

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        }[char]));
    }

    function setDetailVisibility(isVisible) {
        detailPanel.classList.toggle('hidden', !isVisible);
        resultsPanel.classList.toggle('lg:col-span-5', isVisible);
        resultsPanel.classList.toggle('lg:col-span-12', !isVisible);
    }

    function stockBadgeConfig(badge, totalStock) {
        if (badge === 'out_of_stock') {
            return { cls: 'bg-rose-50 text-rose-700 border-rose-200', text: 'Hết hàng' };
        }
        if (badge === 'low_stock') {
            return { cls: 'bg-amber-50 text-amber-700 border-amber-200', text: `Sắp hết (${totalStock})` };
        }
        return { cls: 'bg-emerald-50 text-emerald-700 border-emerald-200', text: `Còn ${totalStock} sp` };
    }

    function renderResultsList(items, total) {
        countBadge.textContent = `${items.length} / ${total} sản phẩm`;

        if (!items.length) {
            resultsList.innerHTML = '<div class="p-8 text-center text-sm text-slate-500">Không tìm thấy sản phẩm phù hợp với từ khóa tra cứu.</div>';
            activeProductId = null;
            setDetailVisibility(false);

            if (detailController) {
                detailController.abort();
            }

            const pageUrl = new URL(window.location.href);
            pageUrl.searchParams.delete('selected');
            window.history.replaceState({}, '', pageUrl.toString());
            return;
        }

        setDetailVisibility(true);

        resultsList.innerHTML = items.map((item) => {
            const isSelected = Number(activeProductId) === Number(item.id);
            const stock = stockBadgeConfig(item.stock_badge, item.total_stock);
            const oldPrice = item.is_on_sale
                ? `<span class="text-[11px] text-slate-400 line-through">${escapeHtml(item.base_price_formatted)}</span>`
                : '';

            return `
                <button
                    type="button"
                    data-product-id="${item.id}"
                    class="lookup-item-btn flex w-full items-start gap-3 p-3.5 text-left transition-colors hover:bg-slate-50 cursor-pointer ${isSelected ? 'bg-blue-50/70 ring-1 ring-inset ring-blue-200' : ''}"
                >
                    <img
                        src="${escapeHtml(item.image_url)}"
                        alt="${escapeHtml(item.name)}"
                        class="h-14 w-14 shrink-0 rounded-lg border border-slate-200 bg-slate-50 object-cover"
                        onerror="this.src='/images/placeholder.svg'"
                    >
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="text-sm font-bold text-slate-900 line-clamp-2">${escapeHtml(item.name)}</div>
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                            <span class="font-mono font-semibold text-slate-700">${escapeHtml(item.sku_master)}</span>
                            <span>&bull;</span>
                            <span>${escapeHtml(item.brand)}</span>
                            <span>&bull;</span>
                            <span>BH ${escapeHtml(item.warranty_months)} tháng</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                            <div class="flex items-baseline gap-1.5">
                                <span class="text-sm font-black text-blue-600">${escapeHtml(item.current_price_formatted)}</span>
                                ${oldPrice}
                            </div>
                            <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold ${stock.cls}">${stock.text}</span>
                        </div>
                    </div>
                </button>
            `;
        }).join('');
    }

    function renderDetail(product) {
        const discountBadge = product.discount_percent > 0
            ? `<span class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-700 border border-rose-200">Giảm ${product.discount_percent}%</span>`
            : '';
        const basePrice = product.is_on_sale
            ? `<span class="text-sm text-slate-400 line-through">${escapeHtml(product.base_price_formatted)}</span>`
            : '';
        const editBtn = product.admin_edit_url
            ? `<a href="${escapeHtml(product.admin_edit_url)}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Sửa sản phẩm</a>`
            : '';

        const hardwarePills = [
            product.weight_label ? `<span class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700">Trọng lượng: <strong>${escapeHtml(product.weight_label)}</strong></span>` : '',
            product.battery_label ? `<span class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700">Pin: <strong>${escapeHtml(product.battery_label)}</strong></span>` : '',
            product.screen_label ? `<span class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700">Màn hình: <strong>${escapeHtml(product.screen_label)}</strong></span>` : '',
        ].filter(Boolean).join('');

        const variantRows = (product.variants || []).map((variant) => {
            const dot = variant.color_hex
                ? `<span class="inline-block h-3 w-3 shrink-0 rounded-full border border-slate-300" style="background-color: ${escapeHtml(variant.color_hex)}"></span>`
                : '';
            const status = stockBadgeConfig(variant.stock_status, variant.stock_quantity);
            const activeBadge = variant.is_active
                ? '<span class="text-[11px] font-semibold text-emerald-700">Đang bán</span>'
                : '<span class="text-[11px] font-semibold text-slate-400">Tạm ẩn</span>';
            const oldVarPrice = variant.is_on_sale
                ? `<div class="text-[11px] text-slate-400 line-through">${escapeHtml(variant.base_price_formatted)}</div>`
                : '';

            return `
                <tr class="hover:bg-slate-50">
                    <td class="px-3 py-2.5">
                        <div class="flex items-center gap-2 font-semibold text-slate-800">${dot}<span>${escapeHtml(variant.label)}</span></div>
                    </td>
                    <td class="px-3 py-2.5 font-mono text-xs text-slate-600">${escapeHtml(variant.sku)}</td>
                    <td class="px-3 py-2.5 whitespace-nowrap">
                        <div class="font-bold text-slate-900">${escapeHtml(variant.price_formatted)}</div>
                        ${oldVarPrice}
                    </td>
                    <td class="px-3 py-2.5 whitespace-nowrap">
                        <span class="rounded-full border px-2 py-0.5 text-[11px] font-bold ${status.cls}">${status.text}</span>
                    </td>
                    <td class="px-3 py-2.5 text-right whitespace-nowrap">${activeBadge}</td>
                </tr>
            `;
        }).join('');

        let aiHtml = '';
        if (product.ai_summary && (product.ai_summary.pros || product.ai_summary.cons || product.ai_summary.target_users)) {
            const pros = (product.ai_summary.pros || []).map((item) => `<li>+ ${escapeHtml(item)}</li>`).join('');
            const cons = (product.ai_summary.cons || []).map((item) => `<li>- ${escapeHtml(item)}</li>`).join('');
            const target = product.ai_summary.target_users
                ? `<p class="text-xs text-slate-700"><strong>Phù hợp:</strong> ${escapeHtml(product.ai_summary.target_users)}</p>`
                : '';
            aiHtml = `
                <div class="rounded-xl border border-blue-100 bg-blue-50/50 p-4 space-y-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-blue-700">Điểm nhấn tư vấn nhanh</h3>
                    ${target}
                    ${pros ? `<ul class="space-y-1 text-xs text-emerald-800">${pros}</ul>` : ''}
                    ${cons ? `<ul class="space-y-1 text-xs text-amber-800">${cons}</ul>` : ''}
                </div>
            `;
        }

        const specsHtml = (product.spec_groups || []).length
            ? product.spec_groups.map((group) => `
                <div class="overflow-hidden rounded-lg border border-slate-200">
                    <div class="bg-slate-50 px-3 py-2 text-xs font-bold text-slate-700">${escapeHtml(group.group)}</div>
                    <dl class="divide-y divide-slate-100 text-xs">
                        ${group.items.map((item) => `
                            <div class="grid grid-cols-5 gap-2 px-3 py-2">
                                <dt class="col-span-2 text-slate-500">${escapeHtml(item.name)}</dt>
                                <dd class="col-span-3 font-semibold text-slate-800">${escapeHtml(item.value)}</dd>
                            </div>
                        `).join('')}
                    </dl>
                </div>
            `).join('')
            : '<div class="rounded-lg border border-dashed border-slate-200 p-4 text-center text-xs text-slate-400">Chưa có bảng thông số kỹ thuật chi tiết cho sản phẩm này.</div>';

        detailPanel.innerHTML = `
            <div class="space-y-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                    <img
                        src="${escapeHtml(product.image_url)}"
                        alt="${escapeHtml(product.name)}"
                        class="h-24 w-24 shrink-0 rounded-xl border border-slate-200 bg-slate-50 object-cover"
                        onerror="this.src='/images/placeholder.svg'"
                    >
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">${escapeHtml(product.brand)}</span>
                            <span class="text-slate-400">&bull;</span>
                            <span class="text-slate-600">${escapeHtml(product.category)}</span>
                            <span class="text-slate-400">&bull;</span>
                            <span class="font-mono text-slate-600">${escapeHtml(product.sku_master)}</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold ${product.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'}">${product.is_active ? 'Đang kinh doanh' : 'Đang ẩn'}</span>
                        </div>
                        <h2 class="text-lg font-extrabold text-slate-900 leading-snug">${escapeHtml(product.name)}</h2>
                        <div class="flex flex-wrap items-baseline gap-2.5">
                            <span class="text-2xl font-black text-blue-600">${escapeHtml(product.current_price_formatted)}</span>
                            ${basePrice}
                            ${discountBadge}
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
                            <span>Bảo hành: <strong>${escapeHtml(product.warranty_months)} tháng</strong></span>
                            <span>&bull;</span>
                            <span>Đã bán: <strong>${escapeHtml(product.total_sold)}</strong></span>
                            ${product.reviews_count > 0 ? `<span>&bull;</span><span>Đánh giá: <strong>${escapeHtml(product.reviews_avg)}/5</strong> (${escapeHtml(product.reviews_count)})</span>` : ''}
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 border-y border-slate-100 py-3">
                    <button
                        type="button"
                        id="copy-cskh-summary-btn"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-blue-700 cursor-pointer"
                    >
                        <span>Copy thông tin gửi khách</span>
                    </button>
                    <a
                        href="${escapeHtml(product.public_url)}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        <span>Mở trang khách xem ↗</span>
                    </a>
                    ${editBtn}
                    <span id="copy-cskh-feedback" class="hidden text-xs font-semibold text-emerald-700">Đã copy vào clipboard!</span>
                </div>

                ${hardwarePills ? `<div class="flex flex-wrap gap-2">${hardwarePills}</div>` : ''}

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Biến thể &amp; Tồn kho (${(product.variants || []).length})</h3>
                        <span class="text-xs text-slate-500">Tổng tồn: <strong class="text-slate-900">${escapeHtml(product.total_stock)}</strong></span>
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-[11px] uppercase text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">Phiên bản / Màu sắc</th>
                                    <th class="px-3 py-2">SKU</th>
                                    <th class="px-3 py-2">Giá bán</th>
                                    <th class="px-3 py-2">Tồn kho</th>
                                    <th class="px-3 py-2 text-right">Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">${variantRows}</tbody>
                        </table>
                    </div>
                </div>

                ${aiHtml}

                <div class="space-y-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Thông số kỹ thuật</h3>
                    <div class="grid gap-3 md:grid-cols-2">${specsHtml}</div>
                </div>
            </div>
        `;

        bindCopyButton(product.copy_text || '');
    }

    function bindCopyButton(copyText) {
        const copyBtn = document.getElementById('copy-cskh-summary-btn');
        const feedback = document.getElementById('copy-cskh-feedback');
        if (!copyBtn) {
            return;
        }

        copyBtn.onclick = async () => {
            try {
                await navigator.clipboard.writeText(copyText);
                if (feedback) {
                    feedback.classList.remove('hidden');
                    setTimeout(() => feedback.classList.add('hidden'), 2200);
                }
            } catch {
                window.prompt('Sao chép thông tin sản phẩm:', copyText);
            }
        };
    }

    async function selectProduct(productId) {
        activeProductId = Number(productId);
        setDetailVisibility(true);

        resultsList.querySelectorAll('.lookup-item-btn').forEach((btn) => {
            const match = Number(btn.dataset.productId) === activeProductId;
            btn.classList.toggle('bg-blue-50/70', match);
            btn.classList.toggle('ring-1', match);
            btn.classList.toggle('ring-inset', match);
            btn.classList.toggle('ring-blue-200', match);
        });

        if (detailController) {
            detailController.abort();
        }
        detailController = new AbortController();

        try {
            const url = detailUrlTemplate.replace('__ID__', String(activeProductId));
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json' },
                signal: detailController.signal,
            });
            const data = await res.json();
            if (data.success && data.product) {
                renderDetail(data.product);
                const pageUrl = new URL(window.location.href);
                pageUrl.searchParams.set('selected', String(activeProductId));
                window.history.replaceState({}, '', pageUrl.toString());
            }
        } catch (err) {
            if (err.name !== 'AbortError') {
                console.error(err);
            }
        }
    }

    async function runSearch(autoSelectFirst = true) {
        const params = new URLSearchParams();
        const q = searchInput.value.trim();
        if (q) params.set('q', q);
        if (categorySelect.value) params.set('category_id', categorySelect.value);
        if (brandSelect.value) params.set('brand_id', brandSelect.value);
        if (stockSelect.value && stockSelect.value !== 'all') params.set('stock', stockSelect.value);

        if (searchController) {
            searchController.abort();
        }
        searchController = new AbortController();

        try {
            const res = await fetch(`${searchUrl}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' },
                signal: searchController.signal,
            });
            const data = await res.json();
            if (!data.success) {
                return;
            }

            if (autoSelectFirst && data.products.length && !data.products.some((p) => Number(p.id) === Number(activeProductId))) {
                activeProductId = Number(data.products[0].id);
                renderResultsList(data.products, data.total);
                selectProduct(activeProductId);
            } else {
                renderResultsList(data.products, data.total);
            }
        } catch (err) {
            if (err.name !== 'AbortError') {
                console.error(err);
            }
        }
    }

    resultsList.addEventListener('click', (event) => {
        const btn = event.target.closest('.lookup-item-btn');
        if (!btn) {
            return;
        }
        selectProduct(btn.dataset.productId);
    });

    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => runSearch(true), 220);
    });

    [categorySelect, brandSelect, stockSelect].forEach((selectEl) => {
        selectEl.addEventListener('change', () => runSearch(true));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
            event.preventDefault();
            searchInput.focus();
            searchInput.select();
        }
    });

    @if($selectedDetail)
        bindCopyButton(@json($selectedDetail['copy_text']));
    @endif
})();
</script>
@endsection
