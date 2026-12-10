@extends('layouts.admin')

@section('title', 'Cảnh báo dữ liệu sản phẩm')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700">KIỂM TRA DỮ LIỆU</p>
                <h1 class="mt-1 text-xl font-bold text-slate-900">Cảnh báo dữ liệu sản phẩm</h1>
                <p class="mt-1 max-w-3xl text-sm text-slate-600">
                    Đây chỉ là cảnh báo để nhân viên kiểm tra; hệ thống không tự sửa dữ liệu.
                    Tên thương hiệu gần giống là gợi ý tham khảo vì chưa có danh mục thương hiệu chuẩn độc lập.
                </p>
            </div>
            <a href="{{ route('admin.products.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-center text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Quay lại sản phẩm
            </a>
        </div>

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                'missing_brand' => 'Thiếu thương hiệu',
                'unknown_brand' => 'Thương hiệu không hợp lệ',
                'hidden_brand' => 'Thương hiệu đang ẩn',
                'invalid_brand_name' => 'Thương hiệu thiếu tên',
                'possible_brand_typo' => 'Tên gần giống thương hiệu khác',
                'product_price' => 'Giá sản phẩm bất thường',
                'variant_price' => 'Giá biến thể bất thường',
                'missing_image' => 'Chưa gắn ảnh',
            ] as $key => $label)
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-xl font-black text-slate-900">{{ number_format($warningCounts[$key]) }}</p>
                </div>
            @endforeach
        </div>

        <div class="space-y-3">
            @forelse ($products as $product)
                <article class="rounded-xl border border-amber-200 bg-white p-4 shadow-sm">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h2 class="font-bold text-slate-900">{{ $product->name }}</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                SKU {{ $product->sku_master }}
                                · {{ $product->category?->name ?? 'Chưa có danh mục' }}
                                · {{ $product->brand?->name ?? 'Chưa có thương hiệu' }}
                            </p>
                            <ul class="mt-3 space-y-1 text-sm text-amber-800">
                                @foreach ($product->data_health_issues as $issue)
                                    <li>• {{ $issue }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <a href="{{ route('admin.products.edit', $product) }}" class="shrink-0 rounded-lg border border-slate-300 px-3 py-2 text-center text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Kiểm tra sản phẩm
                        </a>
                    </div>
                </article>
            @empty
                <section class="rounded-xl border border-emerald-200 bg-emerald-50 p-6 text-center">
                    <h2 class="font-bold text-emerald-900">Không tìm thấy cảnh báo dữ liệu</h2>
                    <p class="mt-1 text-sm text-emerald-800">Các kiểm tra hiện có không phát hiện lỗi cần xem xét.</p>
                </section>
            @endforelse
        </div>

        <div>{{ $products->links() }}</div>
    </div>
@endsection
