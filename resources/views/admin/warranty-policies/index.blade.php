@extends('layouts.admin')

@section('title', 'Chính sách bảo hành')

@section('content')
<div class="mx-auto max-w-6xl space-y-6 p-4 sm:p-6">
    <header>
        <p class="text-xs font-bold uppercase tracking-wider text-blue-700">NỘI DUNG SẢN PHẨM</p>
        <h1 class="mt-1 text-2xl font-black text-slate-900">Chính sách bảo hành</h1>
        <p class="mt-2 text-sm text-slate-600">
            Thời hạn luôn lấy từ dữ liệu thời hạn bảo hành của sản phẩm. Chỉ nhập điều khoản đã được xác nhận.
        </p>
    </header>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
            <p class="font-bold">Vui lòng kiểm tra lại nội dung:</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">Chính sách theo danh mục</h2>
            <form method="GET" action="{{ route('admin.warranty-policies.index') }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
                <label class="flex-1 text-sm font-semibold text-slate-700" for="category_id">
                    Danh mục
                    <select id="category_id" name="category_id" class="mt-1 w-full rounded-lg border-slate-300">
                        <option value="">Chọn danh mục</option>
                        @foreach ($categories as $option)
                            <option value="{{ $option->id }}" @selected($category?->id === $option->id)>
                                {{ $option->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="self-end rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-700">
                    Mở danh mục
                </button>
            </form>

            @if ($category)
                <form method="POST" action="{{ route('admin.warranty-policies.categories.update', $category) }}" class="mt-5 border-t border-slate-100 pt-5">
                    @csrf
                    @method('PUT')
                    <h3 class="font-bold text-slate-900">{{ $category->name }}</h3>
                    <p class="mt-1 text-xs text-slate-500">Chính sách mặc định cho sản phẩm thuộc danh mục này.</p>
                    @include('admin.warranty-policies._fields', ['policy' => $category->warrantyPolicy, 'branches' => $branches, 'idPrefix' => 'category-policy'])
                    <button type="submit" class="mt-5 rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-800">
                        Lưu chính sách danh mục
                    </button>
                </form>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">Ghi đè cho sản phẩm</h2>
            <form method="GET" action="{{ route('admin.warranty-policies.index') }}" class="mt-4 space-y-3">
                <label class="block text-sm font-semibold text-slate-700" for="product_search">
                    Tìm sản phẩm theo tên hoặc SKU
                    <input id="product_search"
                           name="product_search"
                           value="{{ $productSearch }}"
                           class="mt-1 w-full rounded-lg border-slate-300"
                           maxlength="100">
                </label>
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-700">
                    Tìm sản phẩm
                </button>
            </form>

            @if ($productSearch !== '' && $products->isEmpty())
                <p class="mt-3 text-sm text-slate-600">Không tìm thấy sản phẩm phù hợp.</p>
            @elseif ($products->isNotEmpty())
                <form method="GET" action="{{ route('admin.warranty-policies.index') }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
                    <input type="hidden" name="product_search" value="{{ $productSearch }}">
                    <label class="flex-1 text-sm font-semibold text-slate-700" for="product_id">
                        Sản phẩm
                        <select id="product_id" name="product_id" class="mt-1 w-full rounded-lg border-slate-300">
                            <option value="">Chọn sản phẩm</option>
                            @foreach ($products as $option)
                                <option value="{{ $option->id }}" @selected($product?->id === $option->id)>
                                    {{ $option->name }} — {{ $option->sku_master }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit" class="self-end rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-700">
                        Mở sản phẩm
                    </button>
                </form>
            @endif

            @if ($product)
                <form method="POST" action="{{ route('admin.warranty-policies.products.update', $product) }}" class="mt-5 border-t border-slate-100 pt-5">
                    @csrf
                    @method('PUT')
                    <h3 class="font-bold text-slate-900">{{ $product->name }}</h3>
                    <p class="mt-1 text-xs text-slate-500">
                        SKU: {{ $product->sku_master }}. Trường bỏ trống sẽ dùng nội dung danh mục; nếu danh mục cũng chưa có, khách sẽ thấy “Đang cập nhật”.
                    </p>
                    @include('admin.warranty-policies._fields', ['policy' => $product->warrantyPolicy, 'branches' => $branches, 'idPrefix' => 'product-policy'])
                    <button type="submit" class="mt-5 rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-800">
                        Lưu ghi đè sản phẩm
                    </button>
                </form>
            @endif
        </section>
    </div>

    @if (! $category && ! $product)
        <p class="rounded-xl bg-blue-50 p-4 text-sm text-blue-900">
            Chọn danh mục hoặc tìm một sản phẩm để bắt đầu chỉnh sửa. Nội dung để trống không tạo ra điều khoản giả; khách sẽ thấy “Đang cập nhật”.
        </p>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-plan-list]').forEach((list) => {
        const form = list.closest('form');
        const addButton = form.querySelector('[data-add-plan]');
        let nextIndex = Number(list.dataset.nextIndex || 0);

        addButton.addEventListener('click', () => {
            const index = nextIndex++;
            list.dataset.nextIndex = String(nextIndex);
            const row = document.createElement('fieldset');
            row.className = 'rounded-xl border border-slate-200 p-3';
            row.innerHTML = `
                <legend class="px-1 text-xs font-bold text-slate-700">Gói bảo hành mở rộng</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="text-xs font-semibold text-slate-700">Tên gói
                        <input required name="extended_plans[${index}][name]" class="mt-1 w-full rounded-lg border-slate-300 text-sm" maxlength="120">
                    </label>
                    <label class="text-xs font-semibold text-slate-700">Giá (VNĐ)
                        <input required type="text" inputmode="numeric" data-vnd-input name="extended_plans[${index}][price]" class="mt-1 w-full rounded-lg border-slate-300 text-sm font-mono">
                    </label>
                    <label class="text-xs font-semibold text-slate-700">Thời hạn (tháng, nếu có)
                        <input type="number" min="1" max="600" name="extended_plans[${index}][duration_months]" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    </label>
                    <label class="text-xs font-semibold text-slate-700">Mô tả (nếu có)
                        <textarea name="extended_plans[${index}][description]" rows="2" class="mt-1 w-full rounded-lg border-slate-300 text-sm" maxlength="1000"></textarea>
                    </label>
                </div>
                <button type="button" data-remove-plan class="mt-3 text-xs font-bold text-red-700 hover:text-red-900">Xóa gói này</button>
            `;
            list.append(row);
            window.syncVndInputs?.(row);
        });

        form.addEventListener('click', (event) => {
            if (event.target.closest('[data-remove-plan]')) {
                event.target.closest('fieldset').remove();
            }
        });
    });
</script>
@endpush
