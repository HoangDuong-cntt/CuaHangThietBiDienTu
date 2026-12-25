@extends('layouts.client')

@section('title', 'Tra cứu bảo hành - D&D.')

@section('content')
@php
    $activeTab = $selectedPolicy ? 'products' : 'devices';
@endphp
<div class="max-w-3xl mx-auto px-4 py-10 sm:py-12">
    <section class="tracking-card card">
        <p class="eyebrow">HỖ TRỢ SẢN PHẨM</p>
        <h1>Tra cứu bảo hành</h1>
        <p>Xem chính sách sản phẩm đang bán hoặc tra cứu mã bảo hành của máy đã mua.</p>

        <x-antispam-alert />
        @php
            $otherErrors = collect($errors->getMessages())->except('spam')->flatten();
        @endphp
        @if ($otherErrors->isNotEmpty())
            <div class="form-errors" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="mt-6 grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1" role="tablist" aria-label="Chọn nội dung tra cứu">
            <button type="button"
                    id="tab-products"
                    role="tab"
                    aria-controls="panel-products"
                    aria-selected="{{ $activeTab === 'products' ? 'true' : 'false' }}"
                    data-warranty-tab="products"
                    class="rounded-lg px-3 py-3 text-sm font-bold transition {{ $activeTab === 'products' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                Sản phẩm đang bán
            </button>
            <button type="button"
                    id="tab-devices"
                    role="tab"
                    aria-controls="panel-devices"
                    aria-selected="{{ $activeTab === 'devices' ? 'true' : 'false' }}"
                    data-warranty-tab="devices"
                    class="rounded-lg px-3 py-3 text-sm font-bold transition {{ $activeTab === 'devices' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                Máy đã mua
            </button>
        </div>

        <section id="panel-products"
                 role="tabpanel"
                 aria-labelledby="tab-products"
                 data-warranty-panel="products"
                 data-suggestions-url="{{ route('warranty.products.suggestions') }}"
                 data-warranty-page-url="{{ route('warranty.form') }}"
                 class="mt-6 space-y-5 {{ $activeTab === 'products' ? '' : 'hidden' }}">
            <div>
                <label class="field-label" for="policy-product-search">Tìm theo tên sản phẩm hoặc SKU</label>
                <input id="policy-product-search"
                       type="search"
                       class="w-full"
                       autocomplete="off"
                       aria-controls="policy-product-suggestions"
                       aria-expanded="false"
                       placeholder="Ví dụ: laptop, chuột hoặc SKU">
                <p id="policy-search-status" class="mt-2 text-sm text-slate-600" role="status" aria-live="polite">
                    Nhập ít nhất 2 ký tự để xem gợi ý.
                </p>
                <div id="policy-product-suggestions"
                     class="mt-2 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"
                     role="list">
                </div>
            </div>

            @if ($selectedPolicy)
                <div id="policy-result" class="scroll-mt-52 rounded-2xl border border-slate-200 bg-white p-4 sm:scroll-mt-40 sm:p-6">
                    @include('store.warranty._policy-details', ['policy' => $selectedPolicy])
                </div>
            @endif
        </section>

        <section id="panel-devices"
                 role="tabpanel"
                 aria-labelledby="tab-devices"
                 data-warranty-panel="devices"
                 class="mt-6 {{ $activeTab === 'devices' ? '' : 'hidden' }}">
            <p class="mb-5 text-sm text-slate-600">
                Dùng mã bảo hành, serial hoặc IMEI để xem tình trạng bảo hành. Mã đơn hàng và số điện thoại yêu cầu xác thực chủ đơn.
            </p>
            <form class="tracking-form" action="{{ route('warranty.lookup') }}" method="POST">
                @csrf
                <x-honeypot suffix="warranty" />
                <label class="field-label" for="identifier">Mã bảo hành, mã đơn, serial, IMEI hoặc số điện thoại</label>
                <input id="identifier" name="identifier" value="{{ old('identifier', request('identifier')) }}" autocomplete="off" maxlength="100" placeholder="Ví dụ: BH-ABCD-EFGH" required>
                @guest
                    <p class="text-sm text-slate-600">Mã đơn hàng và số điện thoại yêu cầu đăng nhập. Khách chưa đăng nhập chỉ xem tên máy, tình trạng và hạn bảo hành bằng mã bảo hành hoặc serial/IMEI.</p>
                @endguest
                <button class="button button-primary button-full" type="submit">Tra cứu bảo hành</button>
            </form>
        </section>
    </section>
</div>
@endsection

@push('scripts')
<script>
    const warrantyTabs = document.querySelectorAll('[data-warranty-tab]');
    const warrantyPanels = document.querySelectorAll('[data-warranty-panel]');

    warrantyTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const selectedTab = tab.dataset.warrantyTab;
            warrantyTabs.forEach((item) => {
                const isSelected = item.dataset.warrantyTab === selectedTab;
                item.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                item.classList.toggle('bg-white', isSelected);
                item.classList.toggle('text-blue-700', isSelected);
                item.classList.toggle('shadow-sm', isSelected);
                item.classList.toggle('text-slate-600', !isSelected);
            });
            warrantyPanels.forEach((panel) => {
                panel.classList.toggle('hidden', panel.dataset.warrantyPanel !== selectedTab);
            });
        });
    });

    const policySearch = document.getElementById('policy-product-search');
    const policySuggestions = document.getElementById('policy-product-suggestions');
    const policySearchStatus = document.getElementById('policy-search-status');
    const policyPanel = document.getElementById('panel-products');
    const suggestionsUrl = policyPanel.dataset.suggestionsUrl;
    const warrantyPageUrl = policyPanel.dataset.warrantyPageUrl;
    let searchTimer;
    let activeSearch;

    function renderPolicySuggestions(products) {
        policySuggestions.replaceChildren();
        products.forEach((product) => {
            const link = document.createElement('a');
            const productUrl = new URL(warrantyPageUrl, window.location.origin);
            productUrl.searchParams.set('product', product.slug);
            productUrl.hash = 'policy-result';
            link.href = productUrl.toString();
            link.className = 'flex items-center gap-3 border-b border-slate-100 p-3 last:border-b-0 hover:bg-slate-50';
            link.setAttribute('role', 'listitem');

            const image = document.createElement('img');
            image.src = product.image_url || '/images/placeholder.svg';
            image.alt = '';
            image.className = 'h-12 w-12 rounded-lg bg-slate-100 object-cover';
            image.onerror = () => { image.src = '/images/placeholder.svg'; };

            const details = document.createElement('span');
            details.className = 'min-w-0 flex-1';
            const name = document.createElement('span');
            name.className = 'block truncate text-sm font-semibold text-slate-900';
            name.textContent = product.name;
            const sku = document.createElement('span');
            sku.className = 'block text-xs text-slate-500';
            sku.textContent = `SKU: ${product.sku || 'Đang cập nhật'}`;
            details.append(name, sku);
            link.append(image, details);
            policySuggestions.append(link);
        });
        policySuggestions.classList.toggle('hidden', products.length === 0);
    }

    policySearch?.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        activeSearch?.abort();
        const keyword = policySearch.value.trim();

        if (keyword.length < 2) {
            renderPolicySuggestions([]);
            policySearch.setAttribute('aria-expanded', 'false');
            policySearchStatus.textContent = 'Nhập ít nhất 2 ký tự để xem gợi ý.';
            return;
        }

        policySearchStatus.textContent = 'Đang tìm sản phẩm...';
        searchTimer = window.setTimeout(async () => {
            activeSearch = new AbortController();
            const url = new URL(suggestionsUrl, window.location.origin);
            url.searchParams.set('q', keyword);

            try {
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                    signal: activeSearch.signal,
                });
                if (!response.ok) {
                    throw new Error(`Tìm sản phẩm thất bại (${response.status}).`);
                }

                const result = await response.json();
                const products = Array.isArray(result.data) ? result.data : [];
                renderPolicySuggestions(products);
                policySearch.setAttribute('aria-expanded', products.length > 0 ? 'true' : 'false');
                policySearchStatus.textContent = products.length > 0
                    ? 'Chọn sản phẩm để xem chính sách bảo hành.'
                    : 'Không tìm thấy sản phẩm phù hợp.';
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }
                renderPolicySuggestions([]);
                policySearch.setAttribute('aria-expanded', 'false');
                policySearchStatus.textContent = 'Không thể tìm sản phẩm lúc này. Vui lòng thử lại.';
            }
        }, 250);
    });
</script>
@endpush
