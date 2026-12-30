@extends('layouts.admin')

@section('title', 'Quản lý sản phẩm')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Sản phẩm</h1>
            <p class="mt-1 text-xs text-slate-500">Quản lý thông tin, giá, tồn kho, biến thể và thông số kỹ thuật.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.products.data-health') }}" class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-100">Cảnh báo dữ liệu</a>
            <a href="{{ route('admin.specifications.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Quản lý thông số</a>
            @if(auth()->user()->hasPermission('create_products'))
                <a href="{{ route('admin.products.import.template') }}" class="rounded-lg border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-50">Tải file mẫu</a>
                <a href="{{ route('admin.products.import.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">Nhập từ Excel</a>
            @endif
            <a href="{{ route('admin.products.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">+ Thêm sản phẩm</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-white p-3 sm:flex-row sm:items-center">
        <input
            type="text"
            name="search"
            value="{{ request('search') }}"
            placeholder="Tìm theo tên sản phẩm hoặc mã SKU..."
            class="w-full min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
        >
        <select name="brand_id" class="w-full sm:w-56 shrink-0 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Tất cả thương hiệu</option>
            <option value="none" @selected(request('brand_id') === 'none')>Chưa có thương hiệu</option>
            @foreach($brands as $brand)
                <option value="{{ $brand->id }}" @selected((string) request('brand_id') === (string) $brand->id)>{{ $brand->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="shrink-0 rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900 cursor-pointer">Lọc</button>
        @if(request()->filled('search') || request()->filled('brand_id'))
            <a href="{{ route('admin.products.index') }}" class="shrink-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Xóa lọc</a>
        @endif
    </form>

    <form id="bulk-brand-form" method="POST" action="{{ route('admin.products.brand.bulk') }}" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2">
        @csrf
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <div class="flex items-center gap-2 shrink-0">
                <span class="text-sm font-semibold text-slate-700">Gán thương hiệu hàng loạt</span>
                <span id="bulk-selected-badge" class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-bold text-slate-600">Chưa chọn SP</span>
            </div>
            <select name="brand_id" class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"><option value="">Chưa có thương hiệu</option>@foreach($brands as $brand)<option value="{{ $brand->id }}">{{ $brand->name }}</option>@endforeach</select>
            <button id="bulk-brand-submit" type="submit" class="shrink-0 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 cursor-pointer">Áp dụng</button>
        </div>
        <p id="bulk-brand-hint" class="hidden text-xs font-semibold text-amber-700">
            <i class="fa-solid fa-circle-info mr-1"></i>Vui lòng tích vào ô vuông ở cột đầu bảng bên dưới để chọn ít nhất 1 sản phẩm trước khi bấm Áp dụng.
        </p>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr>
                    <th class="px-4 py-3"><input id="select-all-products" type="checkbox" aria-label="Chọn toàn bộ"></th><th class="px-4 py-3">Sản phẩm</th><th class="px-4 py-3">SKU</th><th class="px-4 py-3">Danh mục / Thương hiệu</th><th class="px-4 py-3">Giá</th><th class="px-4 py-3">Bảo hành</th><th class="px-4 py-3">Biến thể</th><th class="px-4 py-3">Trạng thái</th><th class="px-4 py-3 text-right">Thao tác</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $product)
                        <tr class="align-middle hover:bg-slate-50">
                            <td class="px-4 py-3"><input form="bulk-brand-form" class="product-row-checkbox" type="checkbox" name="product_ids[]" value="{{ $product->id }}" aria-label="Chọn {{ $product->name }}"></td>
                            <td class="px-4 py-3"><div class="font-semibold text-slate-900">{{ $product->name }}</div><div class="mt-0.5 text-xs text-slate-500">Đã bán {{ number_format($product->total_sold) }}</div></td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $product->sku_master }}</td>
                            <td class="px-4 py-3"><div>{{ $product->category?->name }}</div><div class="text-xs text-slate-500">{{ $product->brand?->name ?? 'Chưa có thương hiệu' }}</div></td>
                            <td class="whitespace-nowrap px-4 py-3">{{ number_format((float) $product->sale_price ?: (float) $product->base_price) }}₫</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $product->warranty_months > 0 ? $product->warranty_months . ' tháng' : 'Không bảo hành' }}</td>
                            <td class="px-4 py-3">{{ $product->variants_count }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-1 text-xs {{ $product->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $product->is_active ? 'Đang bán' : 'Đang ẩn' }}</span></td>
                            <td class="px-4 py-3"><div class="flex justify-end gap-2"><a href="{{ route('admin.products.edit', $product) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold hover:bg-slate-100">Sửa</a><form method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Sản phẩm [{{ $product->name }}] sẽ bị xóa." data-confirm-title="Xóa sản phẩm?" data-confirm-button="Xóa">@csrf @method('DELETE')<button class="rounded-md border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Xóa</button></form></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-10 text-center text-sm text-slate-500">Chưa có sản phẩm phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-3">{{ $products->links() }}</div>
    </div>
</div>
@push('scripts')
<script>
    (function () {
        const bulkForm = document.getElementById('bulk-brand-form');
        const selectAll = document.getElementById('select-all-products');
        const rowCheckboxes = Array.from(document.querySelectorAll('.product-row-checkbox'));
        const badge = document.getElementById('bulk-selected-badge');
        const hint = document.getElementById('bulk-brand-hint');

        function syncSelectionUI() {
            const checkedCount = rowCheckboxes.filter((cb) => cb.checked).length;
            if (badge) {
                badge.textContent = checkedCount > 0 ? `Đã chọn ${checkedCount} SP` : 'Chưa chọn SP';
                badge.classList.toggle('bg-blue-100', checkedCount > 0);
                badge.classList.toggle('text-blue-700', checkedCount > 0);
                badge.classList.toggle('bg-slate-200', checkedCount === 0);
                badge.classList.toggle('text-slate-600', checkedCount === 0);
            }
            if (hint && checkedCount > 0) {
                hint.classList.add('hidden');
            }
            if (selectAll) {
                selectAll.checked = rowCheckboxes.length > 0 && checkedCount === rowCheckboxes.length;
                selectAll.indeterminate = checkedCount > 0 && checkedCount < rowCheckboxes.length;
            }
        }

        bulkForm?.addEventListener('submit', (event) => {
            const checkedCount = rowCheckboxes.filter((cb) => cb.checked).length;
            if (checkedCount === 0) {
                event.preventDefault();
                hint?.classList.remove('hidden');
                selectAll?.focus();
            }
        });

        selectAll?.addEventListener('change', () => {
            rowCheckboxes.forEach((cb) => { cb.checked = selectAll.checked; });
            syncSelectionUI();
        });

        rowCheckboxes.forEach((cb) => cb.addEventListener('change', syncSelectionUI));
        syncSelectionUI();
    })();
</script>
@endpush
@endsection
