@extends('layouts.admin')

@php
    $isEditing = $product->exists;
    $lockedVariantIds = $lockedVariantIds ?? [];
    $allowedColors = $allowedColors ?? collect();
    $savedSpecifications = $product->productSpecifications->keyBy('specification_id');
    $plainDescription = html_entity_decode(
        trim(strip_tags(str_replace(['</p>', '</h3>', '</li>', '<br>', '<br/>', '<br />'], ["\n", "\n", "\n", "\n", "\n", "\n"], (string) old('description', $product->description)))),
        ENT_QUOTES,
        'UTF-8'
    );
    $displayVariants = old('variants') !== null
        ? collect(old('variants'))->map(function ($data) {
            $variant = new \App\Models\ProductVariant($data);
            $variant->id = $data['id'] ?? null;

            return $variant;
        })
        : $formVariants;
@endphp

@section('title', $isEditing ? 'Sửa sản phẩm' : 'Thêm sản phẩm')

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $isEditing ? route('admin.products.update', $product) : route('admin.products.store') }}" class="space-y-5" id="product-form">
    @csrf
    @if($isEditing) @method('PUT') @endif

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div><a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-blue-600">← Danh sách sản phẩm</a><h1 class="mt-1 text-xl font-bold text-slate-900">{{ $isEditing ? 'Cập nhật sản phẩm' : 'Thêm sản phẩm mới' }}</h1></div>
        <div class="flex gap-2"><a href="{{ route('admin.specifications.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">Cấu hình danh sách thông số</a><button class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white">Lưu sản phẩm</button></div>
    </div>

    <section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-6">
        <h2 class="mb-4 text-base font-bold text-slate-900">Thông tin cơ bản</h2>
        <div class="grid gap-4 md:grid-cols-2">
            <label class="text-xs font-semibold text-slate-700 md:col-span-2">Tên sản phẩm <input name="name" required value="{{ old('name', $product->name) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
            <label class="text-xs font-semibold text-slate-700">Slug <input name="slug" value="{{ old('slug', $product->slug) }}" placeholder="Để trống để tạo tự động" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
            <label class="text-xs font-semibold text-slate-700">SKU sản phẩm <input name="sku_master" required value="{{ old('sku_master', $product->sku_master) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm font-normal"></label>
            <label class="text-xs font-semibold text-slate-700">Danh mục
                <select name="category_id" id="category-select" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
                    <option value="">Chọn danh mục</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" data-parent-id="{{ $category->parent_id ?? '' }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->parent_id ? '↳ ' : '' }}{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id')<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-xs font-semibold text-slate-700">Thương hiệu
                <select name="brand_id" @if(! $isEditing) required @endif class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
                    <option value="">{{ $isEditing ? 'Không có thương hiệu' : 'Chọn thương hiệu' }}</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->id }}" @selected(old('brand_id', $product->brand_id) == $brand->id)>{{ $brand->name }}</option>
                    @endforeach
                </select>
                @error('brand_id')<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-xs font-semibold text-slate-700">Giá niêm yết (₫) <input type="text" inputmode="numeric" data-vnd-input id="base-price-input" name="base_price" required placeholder="VD: 25.990.000" value="{{ \App\Support\MoneyFormat::input(old('base_price', $product->base_price)) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal font-mono"></label>
            <label class="text-xs font-semibold text-slate-700">Giá khuyến mãi (₫) <input type="text" inputmode="numeric" data-vnd-input name="sale_price" placeholder="VD: 22.990.000" value="{{ \App\Support\MoneyFormat::input(old('sale_price', $product->sale_price)) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal font-mono"></label>
            <label class="text-xs font-semibold text-slate-700">Thời hạn bảo hành (tháng) <input type="number" name="warranty_months" required min="0" max="600" value="{{ old('warranty_months', $product->warranty_months ?? 12) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"><span class="mt-1 block text-[10px] font-normal text-slate-500">Nhập 0 nếu sản phẩm không có bảo hành.</span></label>
            <label class="flex items-start gap-2 text-sm font-semibold text-slate-700">
                <input type="hidden" name="tracks_devices" value="0">
                <input type="checkbox" name="tracks_devices" value="1" @checked(old('tracks_devices', $product->tracks_devices ?? false)) class="mt-0.5 rounded border-slate-300 text-blue-600">
                <span>Theo dõi từng thiết bị bằng serial/IMEI <span class="mt-1 block text-xs font-normal text-slate-500">Chỉ bật cho sản phẩm có mã serial hoặc IMEI riêng trên từng máy.</span></span>
            </label>
            <label class="text-xs font-semibold text-slate-700">Khối lượng (gram) <input type="number" name="weight_grams" min="0" value="{{ old('weight_grams', $product->weight_grams) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
            <label class="text-xs font-semibold text-slate-700">Dung lượng pin (mAh) <input type="number" name="battery_mah" min="0" value="{{ old('battery_mah', $product->battery_mah) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
            <label class="text-xs font-semibold text-slate-700">Dung lượng pin (Wh) <input type="number" name="battery_wh" min="0" max="9999.99" step="0.01" placeholder="VD: 21.06" value="{{ old('battery_wh', $product->battery_wh) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">@error('battery_wh')<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror</label>
            <label class="text-xs font-semibold text-slate-700">Kích thước màn hình (inch) <input type="number" name="screen_size" min="0" max="99.99" step="0.01" placeholder="VD: 6.9" value="{{ old('screen_size', $product->screen_size) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">@error('screen_size')<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror</label>
            <label class="text-xs font-semibold text-slate-700">Tổng đã bán <input type="number" name="total_sold" min="0" required value="{{ old('total_sold', $product->total_sold ?? 0) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
            <label class="flex items-center gap-2 self-end pb-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true)) class="rounded border-slate-300 text-blue-600"> Đang hiển thị / kinh doanh</label>
            <div class="md:col-span-2">
                <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                    <label for="product-description-input" class="text-xs font-semibold text-slate-700">Mô tả</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="ai-description-status" class="hidden text-[11px] font-medium text-slate-500"></span>
                        <button
                            type="button"
                            id="btn-ai-generate-description"
                            data-url="/api/ai/generate-description"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-purple-200 bg-purple-50 px-3 py-1.5 text-xs font-bold text-purple-700 transition-colors hover:bg-purple-600 hover:text-white cursor-pointer disabled:opacity-60 disabled:cursor-wait"
                        >
                            <i class="fa-solid fa-wand-magic-sparkles text-[11px]"></i>
                            <span>Viết mô tả bằng AI</span>
                        </button>
                    </div>
                </div>
                <textarea id="product-description-input" name="description" rows="6" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">{{ $plainDescription }}</textarea>
                <span class="mt-1 block text-[11px] font-normal text-slate-500">Có thể tự nhập hoặc bấm "Viết mô tả bằng AI" để Gemini soạn sẵn theo tên máy, hãng và thông số đang nhập.</span>
            </div>

            <div class="md:col-span-2 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="ai-summary-json-input" class="text-xs font-semibold text-slate-700">Tóm tắt AI (JSON)</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="ai-summary-status" class="hidden text-[11px] font-medium text-slate-500"></span>
                        <button
                            type="button"
                            id="btn-ai-clear-summary"
                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 cursor-pointer"
                        >
                            Xóa JSON
                        </button>
                        <button
                            type="button"
                            id="btn-ai-generate-summary"
                            data-summary-url="{{ $isEditing ? '/api/ai/summary/'.$product->id : '/api/ai/summary-preview' }}"
                            data-is-editing="{{ $isEditing ? '1' : '0' }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-purple-200 bg-purple-50 px-3 py-1.5 text-xs font-bold text-purple-700 transition-colors hover:bg-purple-600 hover:text-white cursor-pointer disabled:opacity-60 disabled:cursor-wait"
                        >
                            <i class="fa-solid fa-sparkles text-[11px]"></i>
                            <span>{{ $isEditing ? 'Tạo AI Summary' : 'Tạo AI Summary (Xem trước)' }}</span>
                        </button>
                    </div>
                </div>
                <textarea id="ai-summary-json-input" name="ai_summary_json" rows="5" placeholder='{"pros":[],"cons":[],"target_users":""}' class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs font-normal">{{ old('ai_summary_json', $product->ai_summary ? json_encode($product->ai_summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '') }}</textarea>
                <div id="ai-summary-preview" class="hidden rounded-xl border border-purple-100 bg-purple-50/50 p-3.5 text-xs text-slate-700 space-y-2"></div>
                <span class="block text-[11px] font-normal text-slate-500">Để trống nếu chưa có. Bấm "Tạo AI Summary" để Gemini tự phân tích ưu/nhược điểm và đối tượng phù hợp, hoặc chỉnh sửa trực tiếp JSON bên trên.</span>
            </div>
        </div>
    </section>

    @php
        $preorderEnabledInitial = (bool) old('is_preorder_enabled', $product->is_preorder_enabled ?? false);
    @endphp
    <section class="rounded-xl border border-indigo-200 bg-indigo-50/30 p-4 sm:p-6 space-y-4" x-data="{ preorderEnabled: {{ $preorderEnabledInitial ? 'true' : 'false' }} }">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Đặt trước sản phẩm mới (Pre-order &amp; Ưu tiên 24 giờ)</h2>
                <p class="mt-0.5 text-xs text-slate-600">Bật khi sản phẩm mới sắp về hàng để khách (kể cả khách vãng lai) giữ suất. Khi xác nhận hàng về ở mục Quản lý Đặt trước, khách đặt trước được mua &amp; thanh toán sớm 24 giờ.</p>
            </div>
            @if ($product->exists && $product->is_preorder_enabled)
                <a href="{{ route('admin.preorders.index', ['product_id' => $product->id]) }}" class="rounded-lg border border-indigo-200 bg-white px-3 py-1.5 text-xs font-bold text-indigo-700 hover:bg-indigo-50">
                    Quản lý suất đặt trước &rarr;
                </a>
            @endif
        </div>

        <label class="inline-flex items-center gap-2.5 text-sm font-bold text-slate-800 cursor-pointer">
            <input type="hidden" name="is_preorder_enabled" value="0">
            <input type="checkbox" name="is_preorder_enabled" value="1" x-model="preorderEnabled" class="rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500">
            <span>Bật chế độ Đặt trước (Pre-order) cho sản phẩm này</span>
        </label>

        <div x-show="preorderEnabled" x-cloak class="grid gap-4 md:grid-cols-2 lg:grid-cols-3 pt-1">
            <label class="text-xs font-semibold text-slate-700">
                Ngày giờ dự kiến mở bán / hàng về (đếm ngược)
                <input type="datetime-local"
                       name="preorder_release_at"
                       value="{{ old('preorder_release_at', $product->preorder_release_at?->format('Y-m-d\TH:i')) }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-normal">
            </label>
            <label class="text-xs font-semibold text-slate-700">
                Thời gian ưu tiên cho khách đặt trước (giờ)
                <input type="number"
                       name="preorder_priority_hours"
                       min="1"
                       max="168"
                       value="{{ old('preorder_priority_hours', $product->preorder_priority_hours ?? 24) }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-normal">
                <span class="mt-1 block text-[10px] font-normal text-slate-500">Mặc định 24 giờ (= 1 ngày trước khách chưa đặt trước).</span>
            </label>
            <label class="text-xs font-semibold text-slate-700">
                Giới hạn tổng số suất đặt trước
                <input type="number"
                       name="preorder_limit"
                       min="1"
                       placeholder="Để trống nếu không giới hạn"
                       value="{{ old('preorder_limit', $product->preorder_limit) }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-normal">
            </label>
            <label class="text-xs font-semibold text-slate-700 md:col-span-2 lg:col-span-3">
                Ưu đãi giữ suất đặt trước (hiển thị nổi bật trên trang sản phẩm)
                <input type="text"
                       name="preorder_perk_text"
                       maxlength="255"
                       placeholder="VD: Giảm ngay 1.000.000đ + Tặng ốp lưng chính hãng cho khách đặt trước"
                       value="{{ old('preorder_perk_text', $product->preorder_perk_text) }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-normal">
            </label>
            <label class="text-xs font-semibold text-slate-700 md:col-span-2 lg:col-span-3">
                Ghi chú chính sách đặt trước (tùy chọn)
                <textarea name="preorder_note" rows="2" placeholder="VD: Mỗi khách giữ tối đa 5 máy, ưu tiên giao hàng đợt đầu tiên..." class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-normal">{{ old('preorder_note', $product->preorder_note) }}</textarea>
            </label>

            @if ($product->preorder_arrived_at)
                <div class="md:col-span-2 lg:col-span-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-900">
                    <strong>Trạng thái hiện tại:</strong> Hàng đã xác nhận về lúc <strong>{{ $product->preorder_arrived_at->format('H:i d/m/Y') }}</strong>
                    · Mở bán đại trà: <strong>{{ $product->preorder_public_sale_at?->format('H:i d/m/Y') ?? 'Đã mở bán' }}</strong>.
                </div>
            @endif
        </div>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-6">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">Biến thể, giá và tồn kho</h2>
                <p class="mt-1 text-xs text-slate-500">Mỗi biến thể có SKU, màu/cấu hình, giá bán, tồn kho và bộ ảnh đa góc riêng.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="toggle-matrix-generator" class="inline-flex items-center gap-1.5 shrink-0 rounded-lg border border-slate-300 bg-slate-100 px-3 py-2 text-xs font-bold text-slate-800 hover:bg-slate-200 cursor-pointer">
                    <i class="fa-solid fa-bolt text-blue-600"></i>
                    <span>Sinh ma trận biến thể</span>
                </button>
                <button type="button" id="add-variant" class="shrink-0 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-bold text-blue-700 hover:bg-blue-100 cursor-pointer">
                    + Thêm biến thể
                </button>
            </div>
        </div>

        <div class="mb-4 flex flex-col gap-2 rounded-xl border border-emerald-200/80 bg-emerald-50/60 px-3.5 py-2.5 sm:flex-row sm:items-center sm:justify-between">
            <label class="inline-flex cursor-pointer items-start gap-2.5 text-xs text-emerald-950">
                <input type="hidden" name="auto_sync_color_images" value="0">
                <input
                    type="checkbox"
                    id="auto-sync-color-images"
                    name="auto_sync_color_images"
                    value="1"
                    @checked((bool) old('auto_sync_color_images', true))
                    class="mt-0.5 rounded border-emerald-400 text-emerald-600 focus:ring-emerald-500"
                >
                <span>
                    <strong class="font-bold">Tự động dùng chung ảnh cho các biến thể cùng màu</strong>
                    <span class="mt-0.5 block text-[11px] font-normal text-emerald-800/90">Bỏ ảnh vào 1 bản dung lượng (VD: Đỏ 256GB) sẽ tự áp dụng ngay cho tất cả dung lượng khác cùng màu (Đỏ 512GB, 1TB, 2TB).</span>
                </span>
            </label>
            <div id="color-sync-status" class="hidden shrink-0 rounded-full bg-emerald-600 px-3 py-1 text-[11px] font-semibold text-white"></div>
        </div>

        <!-- Variant Matrix Generator -->
        <div id="matrix-generator-panel" class="hidden mb-5 rounded-xl border border-blue-200 bg-blue-50/40 p-4 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Bộ sinh Ma trận Biến thể tự động (Màu × RAM × Bộ nhớ)</h3>
                    <p class="text-[11px] text-slate-600">Nhập các giá trị cách nhau bởi dấu phẩy. Có thể kèm mã màu dạng <code class="bg-white px-1 rounded">Đen:#111827, Bạc:#CBD5E1</code> hoặc chỉ nhập tên màu.</p>
                </div>
                <button type="button" id="close-matrix-generator" class="text-xs font-semibold text-slate-500 hover:text-slate-700">Đóng ✕</button>
            </div>
            <div class="grid gap-3 md:grid-cols-3">
                <label class="text-xs font-semibold text-slate-700">Danh sách Màu sắc
                    <input type="text" id="mg-colors" value="{{ $allowedColors->isNotEmpty() ? $allowedColors->map(fn ($c) => $c['name'].':'.$c['hex'])->implode(', ') : '' }}" placeholder="VD: Đen:#111827, Bạc:#CBD5E1, Xanh:#2563EB" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-normal">
                </label>
                <label class="text-xs font-semibold text-slate-700">Danh sách RAM (tùy chọn)
                    <input type="text" id="mg-rams" placeholder="VD: 16GB, 32GB" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-normal">
                </label>
                <label class="text-xs font-semibold text-slate-700">Danh sách Bộ nhớ (tùy chọn)
                    <input type="text" id="mg-storages" placeholder="VD: 512GB, 1TB" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-normal">
                </label>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="text-xs font-semibold text-slate-700">Giá bán mặc định (₫)
                    <input type="text" inputmode="numeric" data-vnd-input id="mg-price" placeholder="Lấy theo giá niêm yết nếu trống" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-normal font-mono">
                </label>
                <label class="text-xs font-semibold text-slate-700">Giá khuyến mãi mặc định (₫)
                    <input type="text" inputmode="numeric" data-vnd-input id="mg-sale-price" placeholder="Để trống nếu không giảm" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-normal font-mono">
                </label>
                <label class="text-xs font-semibold text-slate-700">Tồn kho mặc định
                    <input type="number" id="mg-stock" min="0" value="10" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-normal">
                </label>
                <label class="text-xs font-semibold text-slate-700">Ngưỡng cảnh báo tồn
                    <input type="number" id="mg-threshold" min="0" value="5" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-normal">
                </label>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <span id="mg-preview-count" class="text-xs font-medium text-indigo-700"></span>
                <button type="button" id="run-matrix-generator" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700">
                    Tạo tổ hợp biến thể
                </button>
            </div>
        </div>

        <div id="variant-list" class="space-y-4">
            @foreach($displayVariants as $index => $variant)
                @php
                    $variantImages = $variant->exists ? ($existingImages->get($variant->id, collect())->groupBy('angle_type')) : collect();
                    $isLockedVariant = $variant->id && in_array((int) $variant->id, $lockedVariantIds, true);
                    $hexValue = old("variants.{$index}.color_hex", $variant->color_hex);
                    $pickerHex = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $hexValue) ? $hexValue : '#111827';
                @endphp
                <div class="variant-card rounded-xl border border-slate-200 bg-slate-50 p-4" data-variant-index="{{ $index }}">
                    <input type="hidden" name="variants[{{ $index }}][id]" value="{{ $variant->id }}">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <h3 class="variant-title text-sm font-bold text-slate-800">Biến thể {{ $loop->iteration }}</h3>
                            @if($isLockedVariant)
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800" title="Biến thể đã có khách đặt hàng nên khóa sửa SKU và không thể xóa">Đã có đơn hàng · Khóa SKU</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" class="sync-color-images text-xs font-semibold text-indigo-600 hover:text-indigo-800" title="Sao chép các ảnh mới chọn sang những biến thể khác có cùng tên màu">
                                ↻ Đồng bộ ảnh cho cùng màu
                            </button>
                            @if(!$isLockedVariant)
                                <button type="button" class="remove-variant text-xs font-semibold text-rose-600 hover:text-rose-800">Xóa biến thể</button>
                            @endif
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <label class="text-xs font-semibold text-slate-700">SKU <input name="variants[{{ $index }}][sku]" required value="{{ old("variants.{$index}.sku", $variant->sku) }}" @readonly($isLockedVariant) class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs font-normal {{ $isLockedVariant ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : '' }}"></label>
                        <label class="text-xs font-semibold text-slate-700">Tên màu <input name="variants[{{ $index }}][color_name]" value="{{ old("variants.{$index}.color_name", $variant->color_name) }}" @readonly($isLockedVariant) placeholder="VD: Đen Nhung" class="color-name-input mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal {{ $isLockedVariant ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : '' }}"></label>
                        <div class="text-xs font-semibold text-slate-700">
                            <span>Mã màu (#RRGGBB)</span>
                            <div class="mt-1 flex items-center gap-2">
                                <input type="color" value="{{ $pickerHex }}" class="color-picker h-9 w-10 shrink-0 cursor-pointer rounded-lg border border-slate-300 bg-white p-0.5" title="Chọn màu trực quan">
                                <input name="variants[{{ $index }}][color_hex]" value="{{ $hexValue }}" pattern="#[0-9A-Fa-f]{6}" placeholder="#111827" class="color-hex-input w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm font-normal">
                            </div>
                            @if(!$isLockedVariant)
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    @foreach([
                                        ['Đen Nhung', '#111827'],
                                        ['Xám Không Gian', '#4B5563'],
                                        ['Bạc', '#CBD5E1'],
                                        ['Trắng Ngọc', '#F8FAFC'],
                                        ['Titan Tự Nhiên', '#A8A29E'],
                                        ['Xanh Đen', '#1E3A5F'],
                                        ['Xanh Dương', '#2563EB'],
                                        ['Vàng Đồng', '#D97706'],
                                        ['Đỏ', '#DC2626'],
                                        ['Tím Titan', '#7C3AED'],
                                    ] as [$presetName, $presetHex])
                                        <button type="button" class="preset-swatch h-4 w-4 rounded-full border border-slate-300 transition hover:scale-125" style="background-color: {{ $presetHex }}" data-preset-name="{{ $presetName }}" data-preset-hex="{{ $presetHex }}" title="{{ $presetName }} ({{ $presetHex }})"></button>
                                    @endforeach
                                </div>
                                @if($allowedColors->isNotEmpty())
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                        @foreach($allowedColors as $allowed)
                                            <button type="button" class="preset-swatch inline-flex items-center gap-1 rounded-full border border-slate-300 bg-white px-2 py-0.5 text-[10px] font-semibold text-slate-700 hover:border-blue-500 hover:text-blue-700" data-preset-name="{{ $allowed['name'] }}" data-preset-hex="{{ $allowed['hex'] }}">
                                                <span class="h-2.5 w-2.5 rounded-full border border-slate-300 shrink-0" style="background-color: {{ $allowed['hex'] }}"></span>
                                                <span>{{ $allowed['name'] }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            @endif
                            <p class="color-mismatch-warning hidden mt-1 text-[11px] font-medium text-amber-700">
                                <span class="mismatch-text"></span>
                                <button type="button" class="fix-color-match underline font-bold ml-1">Khớp màu chuẩn</button>
                            </p>
                        </div>
                        <label class="text-xs font-semibold text-slate-700">RAM <input name="variants[{{ $index }}][ram]" value="{{ old("variants.{$index}.ram", $variant->ram) }}" @readonly($isLockedVariant) class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal {{ $isLockedVariant ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : '' }}"></label>
                        <label class="text-xs font-semibold text-slate-700">Dung lượng lưu trữ <input name="variants[{{ $index }}][storage]" value="{{ old("variants.{$index}.storage", $variant->storage) }}" @readonly($isLockedVariant) class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal {{ $isLockedVariant ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : '' }}"></label>
                        @php
                            $variantPriceValue = $variant->price ?: $product->base_price;
                            $variantPriceFormatted = \App\Support\MoneyFormat::input($variantPriceValue);
                            $variantSaleFormatted = \App\Support\MoneyFormat::input($variant->sale_price);
                        @endphp
                        <label class="text-xs font-semibold text-slate-700">Giá bán (₫) <input type="text" inputmode="numeric" data-vnd-input name="variants[{{ $index }}][price]" required value="{{ \App\Support\MoneyFormat::input(old("variants.{$index}.price", $variantPriceFormatted)) }}" data-auto-fill="{{ $variant->exists || old("variants.{$index}.price") ? 'false' : 'true' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal font-mono"></label>
                        <label class="text-xs font-semibold text-slate-700">Giá khuyến mãi (₫) <input type="text" inputmode="numeric" data-vnd-input name="variants[{{ $index }}][sale_price]" value="{{ \App\Support\MoneyFormat::input(old("variants.{$index}.sale_price", $variantSaleFormatted)) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal font-mono"></label>
                        <label class="text-xs font-semibold text-slate-700">Tồn kho <input type="number" name="variants[{{ $index }}][stock_quantity]" min="0" required value="{{ old("variants.{$index}.stock_quantity", $variant->stock_quantity ?? 0) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
                        <label class="text-xs font-semibold text-slate-700">Ngưỡng cảnh báo tồn <input type="number" name="variants[{{ $index }}][low_stock_threshold]" min="0" required value="{{ old("variants.{$index}.low_stock_threshold", $variant->low_stock_threshold ?? 5) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
                        <label class="flex items-center gap-2 self-end pb-2 text-xs font-semibold text-slate-700"><input type="checkbox" name="variants[{{ $index }}][is_active]" value="1" @checked(old("variants.{$index}.is_active", $variant->is_active ?? true)) class="rounded border-slate-300 text-blue-600"> Biến thể đang bán</label>
                    </div>
                    <div class="mt-4 grid gap-3 md:grid-cols-3">
                        @foreach(['main' => 'Ảnh mặt trước', 'back' => 'Ảnh mặt sau', 'ports' => 'Ảnh cổng kết nối / cạnh'] as $angle => $label)
                            <div class="dropzone-box rounded-lg border-2 border-dashed border-slate-300 bg-white p-3 text-xs font-semibold text-slate-700 transition-colors" data-angle="{{ $angle }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span>{{ $label }}</span>
                                    <button type="button" class="clear-dropzone hidden text-[11px] font-semibold text-rose-600 hover:underline">Bỏ ảnh mới</button>
                                </div>
                                <label class="mt-2 flex cursor-pointer flex-col items-center justify-center rounded-md bg-slate-50 px-2 py-3 text-center hover:bg-slate-100">
                                    <span class="text-[11px] font-medium text-slate-600">Kéo thả ảnh vào đây hoặc <span class="text-blue-600 underline">chọn file</span></span>
                                    <input type="file" name="variants[{{ $index }}][images][{{ $angle }}][]" accept="image/jpeg,image/png,image/webp" multiple class="dropzone-input sr-only">
                                </label>
                                <div class="dropzone-previews mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3"></div>
                                @foreach($variantImages->get($angle, collect()) as $savedImage)
                                    @php
                                        $isDefaultCatalogImg = str_starts_with((string) $savedImage->getRawOriginal('image_url'), '/images/catalog/');
                                    @endphp
                                    <div class="saved-image-item mt-2 flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2 transition-opacity" data-saved-image-id="{{ $savedImage->id }}">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <img src="{{ $savedImage->image_url }}" alt="{{ $label }}" class="h-14 w-14 shrink-0 rounded-md border border-slate-200/70 bg-white object-contain">
                                            <div class="min-w-0">
                                                @if($isDefaultCatalogImg)
                                                    <span class="inline-block rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Ảnh mặc định</span>
                                                    <p class="mt-0.5 text-[10px] font-normal text-slate-500">Tự gắn khi import Excel</p>
                                                @else
                                                    <span class="block text-[11px] font-semibold text-slate-700">Ảnh đã lưu</span>
                                                @endif
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            class="delete-saved-image-btn inline-flex shrink-0 items-center gap-1 rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-rose-600 transition-colors hover:bg-rose-600 hover:text-white cursor-pointer disabled:opacity-50"
                                            data-delete-url="{{ route('admin.products.images.destroy', [$product, $savedImage]) }}"
                                            title="Xóa ngay ảnh này khỏi sản phẩm"
                                        >
                                            <i class="fa-regular fa-trash-can text-[11px]"></i>
                                            <span>Xóa ảnh</span>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-6">
        <div class="mb-4 flex items-center justify-between gap-3"><div><h2 class="text-base font-bold text-slate-900">Thông số kỹ thuật</h2><p class="mt-1 text-xs text-slate-500">Các trường thay đổi theo danh mục. Có thể thêm tên thông số tại mục Quản lý thông số.</p></div><a href="{{ route('admin.specifications.index') }}" class="text-xs font-semibold text-blue-600">Quản lý trường thông số →</a></div>
        <div id="specification-groups" class="space-y-4">
            @foreach($specificationGroups as $group)
                @if($group->specifications->isNotEmpty())
                    <div class="specification-group rounded-lg border border-slate-200 p-4" data-category-id="{{ $group->category_id }}">
                        <h3 class="mb-3 text-sm font-bold text-slate-800">{{ $group->name }} <span class="font-normal text-slate-400">· {{ $group->category->name }}</span></h3>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach($group->specifications as $specification)
                                @php $savedValue = $savedSpecifications->get($specification->id)?->value_text; @endphp
                                <label class="text-xs font-semibold text-slate-700">{{ $specification->name }} @if($specification->unit)<span class="font-normal text-slate-500">({{ $specification->unit }})</span>@endif
                                    <input name="specifications[{{ $specification->id }}]" value="{{ old("specifications.{$specification->id}", $savedValue) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </section>

    <div class="flex justify-end gap-2"><a href="{{ route('admin.products.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold">Hủy</a><button class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-bold text-white">Lưu sản phẩm</button></div>
</form>

<template id="variant-template">
    <div class="variant-card rounded-xl border border-slate-200 bg-slate-50 p-4" data-variant-index="__INDEX__">
        <input type="hidden" name="variants[__INDEX__][id]" value="">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h3 class="variant-title text-sm font-bold text-slate-800">Biến thể</h3>
            <div class="flex items-center gap-3">
                <button type="button" class="sync-color-images text-xs font-semibold text-indigo-600 hover:text-indigo-800" title="Sao chép các ảnh mới chọn sang những biến thể khác có cùng tên màu">
                    ↻ Đồng bộ ảnh cho cùng màu
                </button>
                <button type="button" class="remove-variant text-xs font-semibold text-rose-600 hover:text-rose-800">Xóa biến thể</button>
            </div>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="text-xs font-semibold text-slate-700">SKU <input name="variants[__INDEX__][sku]" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs font-normal"></label>
            <label class="text-xs font-semibold text-slate-700">Tên màu <input name="variants[__INDEX__][color_name]" placeholder="VD: Đen Nhung" class="color-name-input mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
            <div class="text-xs font-semibold text-slate-700">
                <span>Mã màu (#RRGGBB)</span>
                <div class="mt-1 flex items-center gap-2">
                    <input type="color" value="#111827" class="color-picker h-9 w-10 shrink-0 cursor-pointer rounded-lg border border-slate-300 bg-white p-0.5" title="Chọn màu trực quan">
                    <input name="variants[__INDEX__][color_hex]" pattern="#[0-9A-Fa-f]{6}" placeholder="#111827" class="color-hex-input w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm font-normal">
                </div>
                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                    @foreach([
                        ['Đen Nhung', '#111827'],
                        ['Xám Không Gian', '#4B5563'],
                        ['Bạc', '#CBD5E1'],
                        ['Trắng Ngọc', '#F8FAFC'],
                        ['Titan Tự Nhiên', '#A8A29E'],
                        ['Xanh Đen', '#1E3A5F'],
                        ['Xanh Dương', '#2563EB'],
                        ['Vàng Đồng', '#D97706'],
                        ['Đỏ', '#DC2626'],
                        ['Tím Titan', '#7C3AED'],
                    ] as [$presetName, $presetHex])
                        <button type="button" class="preset-swatch h-4 w-4 rounded-full border border-slate-300 transition hover:scale-125" style="background-color: {{ $presetHex }}" data-preset-name="{{ $presetName }}" data-preset-hex="{{ $presetHex }}" title="{{ $presetName }} ({{ $presetHex }})"></button>
                    @endforeach
                </div>
                @if($allowedColors->isNotEmpty())
                    <div class="mt-1.5 flex flex-wrap items-center gap-1">
                        @foreach($allowedColors as $allowed)
                            <button type="button" class="preset-swatch inline-flex items-center gap-1 rounded-full border border-slate-300 bg-white px-2 py-0.5 text-[10px] font-semibold text-slate-700 hover:border-blue-500 hover:text-blue-700" data-preset-name="{{ $allowed['name'] }}" data-preset-hex="{{ $allowed['hex'] }}">
                                <span class="h-2.5 w-2.5 rounded-full border border-slate-300 shrink-0" style="background-color: {{ $allowed['hex'] }}"></span>
                                <span>{{ $allowed['name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
                <p class="color-mismatch-warning hidden mt-1 text-[11px] font-medium text-amber-700">
                    <span class="mismatch-text"></span>
                    <button type="button" class="fix-color-match underline font-bold ml-1">Khớp màu chuẩn</button>
                </p>
            </div>
            <label class="text-xs font-semibold text-slate-700">RAM <input name="variants[__INDEX__][ram]" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
            <label class="text-xs font-semibold text-slate-700">Dung lượng lưu trữ <input name="variants[__INDEX__][storage]" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
            <label class="text-xs font-semibold text-slate-700">Giá bán (₫) <input type="text" inputmode="numeric" data-vnd-input name="variants[__INDEX__][price]" required data-auto-fill="true" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal font-mono"></label>
            <label class="text-xs font-semibold text-slate-700">Giá khuyến mãi (₫) <input type="text" inputmode="numeric" data-vnd-input name="variants[__INDEX__][sale_price]" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal font-mono"></label>
            <label class="text-xs font-semibold text-slate-700">Tồn kho <input type="number" name="variants[__INDEX__][stock_quantity]" min="0" value="0" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
            <label class="text-xs font-semibold text-slate-700">Ngưỡng cảnh báo tồn <input type="number" name="variants[__INDEX__][low_stock_threshold]" min="0" value="5" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
            <label class="flex items-center gap-2 self-end pb-2 text-xs font-semibold text-slate-700"><input type="checkbox" name="variants[__INDEX__][is_active]" value="1" checked class="rounded border-slate-300 text-blue-600"> Biến thể đang bán</label>
        </div>
        <div class="mt-4 grid gap-3 md:grid-cols-3">
            @foreach(['main' => 'Ảnh mặt trước', 'back' => 'Ảnh mặt sau', 'ports' => 'Ảnh cổng kết nối / cạnh'] as $angle => $label)
                <div class="dropzone-box rounded-lg border-2 border-dashed border-slate-300 bg-white p-3 text-xs font-semibold text-slate-700 transition-colors" data-angle="{{ $angle }}">
                    <div class="flex items-center justify-between gap-2">
                        <span>{{ $label }}</span>
                        <button type="button" class="clear-dropzone hidden text-[11px] font-semibold text-rose-600 hover:underline">Bỏ ảnh mới</button>
                    </div>
                    <label class="mt-2 flex cursor-pointer flex-col items-center justify-center rounded-md bg-slate-50 px-2 py-3 text-center hover:bg-slate-100">
                        <span class="text-[11px] font-medium text-slate-600">Kéo thả ảnh vào đây hoặc <span class="text-blue-600 underline">chọn file</span></span>
                    <input type="file" name="variants[__INDEX__][images][{{ $angle }}][]" accept="image/jpeg,image/png,image/webp" multiple class="dropzone-input sr-only">
                    </label>
                    <div class="dropzone-previews mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3"></div>
                </div>
            @endforeach
        </div>
    </div>
</template>

<script>
    (() => {
        const list = document.getElementById('variant-list');
        const template = document.getElementById('variant-template');
        let nextIndex = Math.max(-1, ...Array.from(list.querySelectorAll('[data-variant-index]')).map((row) => Number(row.dataset.variantIndex))) + 1;

        const updateTitles = () => list.querySelectorAll('.variant-card').forEach((card, index) => {
            card.querySelector('.variant-title').textContent = `Biến thể ${index + 1}`;
        });

        const basePriceInput = document.getElementById('base-price-input');
        const syncDefaultPrice = (card) => {
            const priceInput = card.querySelector('[name$="[price]"]');
            if (priceInput.dataset.autoFill === 'true') priceInput.value = basePriceInput.value;
        };
        list.querySelectorAll('.variant-card').forEach(syncDefaultPrice);
        basePriceInput.addEventListener('input', () => list.querySelectorAll('.variant-card').forEach(syncDefaultPrice));
        const hexToRgb = (hex) => {
            const m = /^#([0-9A-Fa-f]{6})$/.exec((hex || '').trim());
            if (!m) return null;
            const n = parseInt(m[1], 16);
            return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
        };

        const checkColorConsistency = (card) => {
            const nameInput = card.querySelector('.color-name-input');
            const hexInput = card.querySelector('.color-hex-input');
            const warningEl = card.querySelector('.color-mismatch-warning');
            const textEl = card.querySelector('.mismatch-text');
            if (!nameInput || !hexInput || !warningEl || !textEl) return;

            const name = nameInput.value.trim().toLowerCase();
            const rgb = hexToRgb(hexInput.value);
            if (!name || !rgb) {
                warningEl.classList.add('hidden');
                return;
            }

            const [r, g, b] = rgb;
            const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
            let mismatch = '';
            let suggestedHex = '';

            if ((name.includes('đen') || name.includes('black')) && lum > 0.45) {
                mismatch = `Tên màu "${nameInput.value.trim()}" nhưng mã màu đang quá sáng.`;
                suggestedHex = '#111827';
            } else if ((name.includes('trắng') || name.includes('white')) && lum < 0.65) {
                mismatch = `Tên màu "${nameInput.value.trim()}" nhưng mã màu đang quá tối.`;
                suggestedHex = '#F8FAFC';
            } else if ((name.includes('đỏ') || name.includes('red')) && r < Math.max(g, b) + 35) {
                mismatch = `Tên màu "${nameInput.value.trim()}" nhưng mã màu không thuộc tông đỏ.`;
                suggestedHex = '#DC2626';
            } else if ((name.includes('xanh dương') || name.includes('blue')) && b < Math.max(r, g) + 20) {
                mismatch = `Tên màu "${nameInput.value.trim()}" nhưng mã màu không thuộc tông xanh dương.`;
                suggestedHex = '#2563EB';
            }

            if (mismatch) {
                textEl.textContent = mismatch;
                warningEl.dataset.suggestedHex = suggestedHex;
                warningEl.classList.remove('hidden');
            } else {
                warningEl.classList.add('hidden');
            }
        };

        list.querySelectorAll('.variant-card').forEach(checkColorConsistency);

        list.addEventListener('input', (event) => {
            if (event.target.matches('[name$="[price]"]')) event.target.dataset.autoFill = 'false';

            if (event.target.matches('.color-picker')) {
                const card = event.target.closest('.variant-card');
                const hexInput = card.querySelector('.color-hex-input');
                if (hexInput) hexInput.value = event.target.value.toUpperCase();
                checkColorConsistency(card);
            }

            if (event.target.matches('.color-hex-input')) {
                const card = event.target.closest('.variant-card');
                const val = event.target.value.trim();
                if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
                    const picker = card.querySelector('.color-picker');
                    if (picker) picker.value = val;
                }
                checkColorConsistency(card);
            }

            if (event.target.matches('.color-name-input')) {
                const card = event.target.closest('.variant-card');
                const hexInput = card.querySelector('.color-hex-input');
                const picker = card.querySelector('.color-picker');
                if (hexInput && hexInput.value.trim() === '') {
                    const lowerName = event.target.value.trim().toLowerCase();
                    const matchedKey = Object.keys(colorPresetMap).find((k) => lowerName.includes(k));
                    if (matchedKey) {
                        hexInput.value = colorPresetMap[matchedKey];
                        if (picker) picker.value = colorPresetMap[matchedKey];
                    }
                }
                checkColorConsistency(card);
            }
        });

        document.getElementById('add-variant').addEventListener('click', () => {
            const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
            list.insertAdjacentHTML('beforeend', html);
            updateTitles();
            syncDefaultPrice(list.lastElementChild);
        });

        list.addEventListener('click', (event) => {
            if (!event.target.closest('.remove-variant')) return;
            if (list.querySelectorAll('.variant-card').length <= 1) {
                alert('Sản phẩm cần có ít nhất một biến thể.');
                return;
            }
            event.target.closest('.variant-card').remove();
            updateTitles();
        });

        const categorySelect = document.getElementById('category-select');
        const showSpecifications = () => {
            const selectedOption = categorySelect.options[categorySelect.selectedIndex];
            const selectedId = categorySelect.value;
            const parentId = selectedOption ? (selectedOption.dataset.parentId || '') : '';
            document.querySelectorAll('.specification-group').forEach((group) => {
                const groupCatId = group.dataset.categoryId;
                group.hidden = !selectedId || (groupCatId !== selectedId && groupCatId !== parentId);
            });
        };
        categorySelect.addEventListener('change', showSpecifications);
        showSpecifications();

        // ===== Drag & Drop Upload & Preview + Auto-sync Same Color =====
        const dropzoneFiles = new WeakMap();
        let draggedPreview = null;
        const autoSyncCheckbox = document.getElementById('auto-sync-color-images');
        const colorSyncStatus = document.getElementById('color-sync-status');
        let colorSyncStatusTimer = null;

        const angleLabels = {
            main: 'Ảnh mặt trước',
            back: 'Ảnh mặt sau',
            ports: 'Ảnh cổng kết nối / cạnh',
        };

        const normalizeColorKey = (val) => String(val || '').trim().toLocaleLowerCase('vi-VN').replace(/\s+/g, ' ');

        const showColorSyncStatus = (message) => {
            if (!colorSyncStatus || !message) return;
            colorSyncStatus.textContent = message;
            colorSyncStatus.classList.remove('hidden');
            if (colorSyncStatusTimer) clearTimeout(colorSyncStatusTimer);
            colorSyncStatusTimer = setTimeout(() => {
                colorSyncStatus.classList.add('hidden');
            }, 4500);
        };

        const getSameColorVariantCards = (sourceCard) => {
            const rawColor = (sourceCard?.querySelector('[name$="[color_name]"]')?.value || '').trim();
            const colorKey = normalizeColorKey(rawColor);
            if (!colorKey) return { rawColor: '', siblings: [] };

            const siblings = Array.from(list.querySelectorAll('.variant-card')).filter((card) => {
                if (card === sourceCard) return false;
                const cardColorKey = normalizeColorKey(card.querySelector('[name$="[color_name]"]')?.value || '');
                return cardColorKey === colorKey;
            });

            return { rawColor, siblings };
        };

        const flashSyncedDropzone = (box) => {
            box.classList.add('border-emerald-400', 'bg-emerald-50/50');
            setTimeout(() => {
                box.classList.remove('border-emerald-400', 'bg-emerald-50/50');
            }, 1400);
        };

        const renderDropzoneFiles = (box, files) => {
            const input = box.querySelector('.dropzone-input');
            const previews = box.querySelector('.dropzone-previews');
            const clearBtn = box.querySelector('.clear-dropzone');
            const transfer = new DataTransfer();

            files.forEach((file) => transfer.items.add(file));
            input.files = transfer.files;
            dropzoneFiles.set(box, files);
            previews.querySelectorAll('img').forEach((image) => URL.revokeObjectURL(image.src));
            previews.replaceChildren();

            files.forEach((file, index) => {
                const item = document.createElement('div');
                item.className = 'dropzone-preview-item relative cursor-grab rounded-md border border-slate-200 bg-slate-50 p-1 active:cursor-grabbing';
                item.draggable = true;
                item.dataset.fileIndex = String(index);
                item.title = 'Kéo để sắp xếp ảnh';

                const image = document.createElement('img');
                image.src = URL.createObjectURL(file);
                image.alt = file.name;
                image.className = 'h-20 w-full rounded bg-white object-contain';

                const filename = document.createElement('span');
                filename.className = 'mt-1 block truncate text-[10px] font-normal text-slate-600';
                filename.textContent = file.name;

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'absolute right-1 top-1 rounded-full bg-slate-900/80 px-1.5 text-xs font-bold text-white';
                remove.dataset.removeFileIndex = String(index);
                remove.setAttribute('aria-label', `Bỏ ảnh ${file.name}`);
                remove.textContent = '×';

                item.append(image, filename, remove);
                previews.append(item);
            });

            clearBtn.classList.toggle('hidden', files.length === 0);
        };

        const syncDropzoneToSameColor = (sourceBox, files) => {
            if (!autoSyncCheckbox?.checked) return 0;

            const sourceCard = sourceBox.closest('.variant-card');
            const angle = sourceBox.dataset.angle;
            const { rawColor, siblings } = getSameColorVariantCards(sourceCard);
            if (!rawColor || siblings.length === 0) return 0;

            siblings.forEach((card) => {
                const targetBox = card.querySelector(`.dropzone-box[data-angle="${angle}"]`);
                if (!targetBox) return;
                renderDropzoneFiles(targetBox, [...files]);
                flashSyncedDropzone(targetBox);
            });

            const label = angleLabels[angle] || 'Ảnh';
            if (files.length > 0) {
                showColorSyncStatus(`✓ Đã tự áp dụng ${label} cho ${siblings.length} biến thể cùng màu "${rawColor}"`);
            } else {
                showColorSyncStatus(`✓ Đã bỏ ảnh mới (${label}) trên ${siblings.length} biến thể cùng màu "${rawColor}"`);
            }

            return siblings.length;
        };

        const inheritPendingImagesFromSameColor = (targetCard) => {
            if (!autoSyncCheckbox?.checked || !targetCard) return;

            const { rawColor, siblings } = getSameColorVariantCards(targetCard);
            if (!rawColor || siblings.length === 0) return;

            let inherited = false;
            ['main', 'back', 'ports'].forEach((angle) => {
                const targetBox = targetCard.querySelector(`.dropzone-box[data-angle="${angle}"]`);
                if (!targetBox) return;
                const targetFiles = dropzoneFiles.get(targetBox) || [];
                if (targetFiles.length > 0) return;

                const donor = siblings.find((card) => {
                    const box = card.querySelector(`.dropzone-box[data-angle="${angle}"]`);
                    return (dropzoneFiles.get(box) || []).length > 0;
                });

                if (donor) {
                    const donorBox = donor.querySelector(`.dropzone-box[data-angle="${angle}"]`);
                    renderDropzoneFiles(targetBox, [...(dropzoneFiles.get(donorBox) || [])]);
                    flashSyncedDropzone(targetBox);
                    inherited = true;
                }
            });

            if (inherited) {
                showColorSyncStatus(`✓ Đã tự nhận ảnh mới từ biến thể cùng màu "${rawColor}"`);
            }
        };

        const setDropzoneFiles = (box, incomingFiles, append = false, shouldAutoSync = true) => {
            const currentFiles = dropzoneFiles.get(box) || [];
            const acceptedFiles = Array.from(incomingFiles).filter((file) => {
                const validType = ['image/jpeg', 'image/png', 'image/webp'].includes(file.type);
                const validSize = file.size <= 5 * 1024 * 1024;

                if (!validType || !validSize) {
                    alert(!validType ? 'Chỉ hỗ trợ ảnh JPG, PNG hoặc WebP.' : `Ảnh ${file.name} vượt quá 5 MB.`);
                    return false;
                }

                return true;
            });

            const nextFiles = append ? [...currentFiles, ...acceptedFiles] : acceptedFiles;
            renderDropzoneFiles(box, nextFiles);
            if (shouldAutoSync) {
                syncDropzoneToSameColor(box, nextFiles);
            }
        };

        list.addEventListener('change', (event) => {
            if (event.target.matches('.dropzone-input')) {
                const box = event.target.closest('.dropzone-box');
                setDropzoneFiles(box, event.target.files || [], true, true);
                return;
            }

            if (event.target.matches('.color-name-input')) {
                inheritPendingImagesFromSameColor(event.target.closest('.variant-card'));
            }
        });

        list.addEventListener('click', (event) => {
            const presetBtn = event.target.closest('.preset-swatch');
            if (presetBtn) {
                const card = presetBtn.closest('.variant-card');
                const nameInput = card.querySelector('.color-name-input');
                const hexInput = card.querySelector('.color-hex-input');
                const picker = card.querySelector('.color-picker');
                if (nameInput) nameInput.value = presetBtn.dataset.presetName;
                if (hexInput) hexInput.value = presetBtn.dataset.presetHex;
                if (picker) picker.value = presetBtn.dataset.presetHex;
                checkColorConsistency(card);
                inheritPendingImagesFromSameColor(card);
                return;
            }

            const fixMatchBtn = event.target.closest('.fix-color-match');
            if (fixMatchBtn) {
                const card = fixMatchBtn.closest('.variant-card');
                const warningEl = fixMatchBtn.closest('.color-mismatch-warning');
                const suggested = warningEl?.dataset.suggestedHex;
                if (suggested) {
                    const hexInput = card.querySelector('.color-hex-input');
                    const picker = card.querySelector('.color-picker');
                    if (hexInput) hexInput.value = suggested;
                    if (picker) picker.value = suggested;
                    checkColorConsistency(card);
                }
                return;
            }

            const clearBtn = event.target.closest('.clear-dropzone');
            if (clearBtn) {
                setDropzoneFiles(clearBtn.closest('.dropzone-box'), [], false, true);
                return;
            }

            const removePreview = event.target.closest('[data-remove-file-index]');
            if (removePreview) {
                const box = removePreview.closest('.dropzone-box');
                const files = [...(dropzoneFiles.get(box) || [])];
                files.splice(Number(removePreview.dataset.removeFileIndex), 1);
                renderDropzoneFiles(box, files);
                syncDropzoneToSameColor(box, files);
                return;
            }

            const deleteSavedBtn = event.target.closest('.delete-saved-image-btn');
            if (deleteSavedBtn) {
                const baseDeleteUrl = deleteSavedBtn.dataset.deleteUrl;
                const row = deleteSavedBtn.closest('.saved-image-item');
                if (!baseDeleteUrl || !row || deleteSavedBtn.disabled) return;

                const syncSameColor = Boolean(autoSyncCheckbox?.checked);
                const deleteUrl = syncSameColor
                    ? `${baseDeleteUrl}${baseDeleteUrl.includes('?') ? '&' : '?'}sync_same_color=1`
                    : baseDeleteUrl;

                deleteSavedBtn.disabled = true;
                const defaultHtml = deleteSavedBtn.innerHTML;
                deleteSavedBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-[11px]"></i><span>Đang xóa...</span>';
                row.classList.add('opacity-60');

                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                    || document.querySelector('#product-form input[name="_token"]')?.value
                    || '';

                fetch(deleteUrl, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                })
                    .then(async (res) => {
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok || !data.success) {
                            throw new Error(data.message || 'Không thể xóa ảnh, vui lòng thử lại.');
                        }

                        const deletedIds = Array.isArray(data.deleted_ids) && data.deleted_ids.length > 0
                            ? data.deleted_ids
                            : [row.dataset.savedImageId];

                        deletedIds.forEach((id) => {
                            list.querySelectorAll(`.saved-image-item[data-saved-image-id="${id}"]`).forEach((el) => el.remove());
                        });

                        if (row.isConnected) {
                            row.remove();
                        }

                        if (deletedIds.length > 1 && data.message) {
                            showColorSyncStatus(`✓ ${data.message}`);
                        }
                    })
                    .catch((err) => {
                        row.classList.remove('opacity-60');
                        deleteSavedBtn.disabled = false;
                        deleteSavedBtn.innerHTML = defaultHtml;
                        alert(err.message || 'Lỗi kết nối khi xóa ảnh.');
                    });
                return;
            }

            const syncBtn = event.target.closest('.sync-color-images');
            if (syncBtn) {
                const sourceCard = syncBtn.closest('.variant-card');
                const { rawColor, siblings } = getSameColorVariantCards(sourceCard);
                if (!rawColor) {
                    alert('Vui lòng nhập Tên màu trước khi đồng bộ ảnh.');
                    return;
                }

                const sourceFiles = {};
                sourceCard.querySelectorAll('.dropzone-box').forEach((box) => {
                    const files = dropzoneFiles.get(box) || Array.from(box.querySelector('.dropzone-input')?.files || []);
                    if (files.length > 0) sourceFiles[box.dataset.angle] = files;
                });

                if (Object.keys(sourceFiles).length === 0) {
                    alert('Chưa có ảnh mới nào được chọn ở biến thể này để đồng bộ.');
                    return;
                }

                if (siblings.length === 0) {
                    alert(`Không tìm thấy biến thể khác có cùng màu "${rawColor}".`);
                    return;
                }

                siblings.forEach((card) => {
                    Object.entries(sourceFiles).forEach(([angle, files]) => {
                        const targetBox = card.querySelector(`.dropzone-box[data-angle="${angle}"]`);
                        if (targetBox) {
                            setDropzoneFiles(targetBox, files, false, false);
                            flashSyncedDropzone(targetBox);
                        }
                    });
                });

                showColorSyncStatus(`✓ Đã đồng bộ ảnh sang ${siblings.length} biến thể cùng màu "${rawColor}"`);
            }
        });

        list.addEventListener('dragover', (event) => {
            if (event.target.closest('.dropzone-preview-item')) {
                event.preventDefault();
                return;
            }
            const box = event.target.closest('.dropzone-box');
            if (!box) return;
            event.preventDefault();
            box.classList.add('border-blue-500', 'bg-blue-50/60');
        });

        list.addEventListener('dragleave', (event) => {
            const box = event.target.closest('.dropzone-box');
            if (!box) return;
            box.classList.remove('border-blue-500', 'bg-blue-50/60');
        });

        list.addEventListener('dragstart', (event) => {
            const item = event.target.closest('.dropzone-preview-item');
            if (!item) return;
            draggedPreview = item;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', item.dataset.fileIndex);
        });

        list.addEventListener('drop', (event) => {
            const targetPreview = event.target.closest('.dropzone-preview-item');
            if (targetPreview && draggedPreview && targetPreview.closest('.dropzone-box') === draggedPreview.closest('.dropzone-box')) {
                event.preventDefault();
                const box = targetPreview.closest('.dropzone-box');
                const files = [...(dropzoneFiles.get(box) || [])];
                const fromIndex = Number(draggedPreview.dataset.fileIndex);
                const toIndex = Number(targetPreview.dataset.fileIndex);
                const [movedFile] = files.splice(fromIndex, 1);
                files.splice(toIndex, 0, movedFile);
                draggedPreview = null;
                renderDropzoneFiles(box, files);
                syncDropzoneToSameColor(box, files);
                return;
            }

            const box = event.target.closest('.dropzone-box');
            if (!box) return;
            event.preventDefault();
            box.classList.remove('border-blue-500', 'bg-blue-50/60');
            if (event.dataTransfer?.files?.length) setDropzoneFiles(box, event.dataTransfer.files, true, true);
        });

        list.addEventListener('dragend', () => {
            draggedPreview = null;
        });

        // ===== Variant Matrix Generator =====
        const mgPanel = document.getElementById('matrix-generator-panel');
        const mgColors = document.getElementById('mg-colors');
        const mgRams = document.getElementById('mg-rams');
        const mgStorages = document.getElementById('mg-storages');
        const mgPrice = document.getElementById('mg-price');
        const mgSalePrice = document.getElementById('mg-sale-price');
        const mgStock = document.getElementById('mg-stock');
        const mgThreshold = document.getElementById('mg-threshold');
        const mgPreviewCount = document.getElementById('mg-preview-count');

        const colorPresetMap = {
            'đen': '#111827', 'black': '#111827',
            'trắng': '#F8FAFC', 'white': '#F8FAFC',
            'bạc': '#CBD5E1', 'silver': '#CBD5E1',
            'xám': '#64748B', 'gray': '#64748B', 'grey': '#64748B',
            'xanh': '#2563EB', 'xanh dương': '#2563EB', 'blue': '#2563EB',
            'đỏ': '#DC2626', 'red': '#DC2626',
            'vàng': '#EAB308', 'gold': '#EAB308',
            'hồng': '#EC4899', 'pink': '#EC4899',
            'tím': '#7C3AED', 'purple': '#7C3AED',
            'titan tự nhiên': '#A8A29E', 'titan': '#94A3B8',
        };

        const toSkuToken = (str) => String(str || '')
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd').replace(/Đ/g, 'D')
            .replace(/[^a-zA-Z0-9]+/g, '')
            .toUpperCase();

        const parseList = (val) => val.split(',').map((s) => s.trim()).filter(Boolean);

        const parseColors = (val) => parseList(val).map((item) => {
            const [rawName, rawHex] = item.split(':').map((s) => s.trim());
            const hex = rawHex && /^#[0-9A-Fa-f]{6}$/.test(rawHex)
                ? rawHex.toUpperCase()
                : (colorPresetMap[rawName.toLowerCase()] || '#1E293B');
            return { name: rawName, hex };
        });

        const updateMatrixPreview = () => {
            const colors = parseColors(mgColors.value);
            const rams = parseList(mgRams.value);
            const storages = parseList(mgStorages.value);
            const total = (colors.length || 1) * (rams.length || 1) * (storages.length || 1);
            mgPreviewCount.textContent = (colors.length || rams.length || storages.length)
                ? `Sẽ tạo tối đa ${total} biến thể`
                : '';
        };

        [mgColors, mgRams, mgStorages].forEach((el) => el.addEventListener('input', updateMatrixPreview));
        document.getElementById('toggle-matrix-generator').addEventListener('click', () => mgPanel.classList.toggle('hidden'));
        document.getElementById('close-matrix-generator').addEventListener('click', () => mgPanel.classList.add('hidden'));

        document.getElementById('run-matrix-generator').addEventListener('click', () => {
            const colors = parseColors(mgColors.value);
            const rams = parseList(mgRams.value);
            const storages = parseList(mgStorages.value);

            if (colors.length === 0 && rams.length === 0 && storages.length === 0) {
                alert('Vui lòng nhập ít nhất Màu sắc, RAM hoặc Bộ nhớ để sinh biến thể.');
                return;
            }

            const colorItems = colors.length ? colors : [{ name: '', hex: '' }];
            const ramItems = rams.length ? rams : [''];
            const storageItems = storages.length ? storages : [''];

            const masterSku = (document.querySelector('[name="sku_master"]')?.value || 'SP').trim().toUpperCase();
            const defaultPrice = mgPrice.value !== '' ? mgPrice.value : (basePriceInput.value || '0');
            const defaultSalePrice = mgSalePrice.value;
            const defaultStock = mgStock.value !== '' ? mgStock.value : '10';
            const defaultThreshold = mgThreshold.value !== '' ? mgThreshold.value : '5';

            // Nếu đang có đúng 1 biến thể trống chưa nhập SKU/ID hoặc chỉ là biến thể mặc định sau import Excel (chưa có màu/RAM/bộ nhớ và chưa khóa đơn hàng) thì thay bằng ma trận mới
            const existingCards = Array.from(list.querySelectorAll('.variant-card'));
            if (existingCards.length === 1) {
                const onlyCard = existingCards[0];
                const hasId = Boolean(onlyCard.querySelector('[name$="[id]"]')?.value);
                const skuVal = (onlyCard.querySelector('[name$="[sku]"]')?.value || '').trim();
                const hasColor = Boolean((onlyCard.querySelector('[name$="[color_name]"]')?.value || '').trim());
                const hasRam = Boolean((onlyCard.querySelector('[name$="[ram]"]')?.value || '').trim());
                const hasStorage = Boolean((onlyCard.querySelector('[name$="[storage]"]')?.value || '').trim());
                const canRemove = Boolean(onlyCard.querySelector('.remove-variant'));
                const isUntouchedImportDefault = canRemove && !hasColor && !hasRam && !hasStorage && /-DEFAULT$/i.test(skuVal);
                if ((!hasId && !skuVal) || isUntouchedImportDefault) {
                    onlyCard.remove();
                }
            }

            const existingKeys = new Set(
                Array.from(list.querySelectorAll('.variant-card')).map((card) => {
                    const c = (card.querySelector('[name$="[color_name]"]')?.value || '').trim().toLowerCase();
                    const r = (card.querySelector('[name$="[ram]"]')?.value || '').trim().toLowerCase();
                    const s = (card.querySelector('[name$="[storage]"]')?.value || '').trim().toLowerCase();
                    return `${c}|${r}|${s}`;
                })
            );

            let created = 0;
            colorItems.forEach((c) => {
                ramItems.forEach((r) => {
                    storageItems.forEach((s) => {
                        const key = `${c.name.toLowerCase()}|${r.toLowerCase()}|${s.toLowerCase()}`;
                        if (existingKeys.has(key)) return;
                        existingKeys.add(key);

                        const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
                        list.insertAdjacentHTML('beforeend', html);
                        const card = list.lastElementChild;

                        const skuParts = [masterSku, toSkuToken(c.name), toSkuToken(r), toSkuToken(s)].filter(Boolean);
                        card.querySelector('[name$="[sku]"]').value = skuParts.join('-');
                        card.querySelector('[name$="[color_name]"]').value = c.name;
                        card.querySelector('[name$="[color_hex]"]').value = c.hex;
                        const pickerEl = card.querySelector('.color-picker');
                        if (pickerEl && /^#[0-9A-Fa-f]{6}$/.test(c.hex)) pickerEl.value = c.hex;
                        card.querySelector('[name$="[ram]"]').value = r;
                        card.querySelector('[name$="[storage]"]').value = s;
                        const priceEl = card.querySelector('[name$="[price]"]');
                        priceEl.value = defaultPrice;
                        priceEl.dataset.autoFill = mgPrice.value !== '' ? 'false' : 'true';
                        card.querySelector('[name$="[sale_price]"]').value = defaultSalePrice;
                        card.querySelector('[name$="[stock_quantity]"]').value = defaultStock;
                        card.querySelector('[name$="[low_stock_threshold]"]').value = defaultThreshold;
                        inheritPendingImagesFromSameColor(card);
                        created++;
                    });
                });
            });

            updateTitles();
            mgPanel.classList.add('hidden');
            if (created === 0) {
                alert('Tất cả tổ hợp biến thể đã tồn tại trong danh sách.');
            }
        });
    })();

    // ===== Trợ lý AI viết mô tả & tạo AI Summary =====
    (function () {
        const descBtn = document.getElementById('btn-ai-generate-description');
        const descInput = document.getElementById('product-description-input');
        const descStatus = document.getElementById('ai-description-status');

        const summaryBtn = document.getElementById('btn-ai-generate-summary');
        const clearSummaryBtn = document.getElementById('btn-ai-clear-summary');
        const summaryInput = document.getElementById('ai-summary-json-input');
        const summaryStatus = document.getElementById('ai-summary-status');
        const summaryPreview = document.getElementById('ai-summary-preview');

        if (!descBtn || !descInput || !summaryBtn || !summaryInput) return;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const setStatus = (el, text, tone = 'muted') => {
            if (!el) return;
            if (!text) {
                el.textContent = '';
                el.classList.add('hidden');
                return;
            }
            const toneClass = {
                muted: 'text-slate-500',
                success: 'text-emerald-600',
                error: 'text-rose-600',
            }[tone] || 'text-slate-500';
            el.className = `text-[11px] font-semibold ${toneClass}`;
            el.textContent = text;
            el.classList.remove('hidden');
        };

        const setButtonLoading = (btn, loading, defaultHtml, loadingLabel) => {
            btn.disabled = loading;
            btn.innerHTML = loading
                ? `<i class="fa-solid fa-spinner fa-spin text-[11px]"></i><span>${loadingLabel}</span>`
                : defaultHtml;
        };

        const collectFormPayload = () => {
            const nameInput = document.querySelector('[name="name"]');
            const categorySelect = document.getElementById('category-select');
            const brandSelect = document.querySelector('[name="brand_id"]');

            const productName = (nameInput?.value || '').trim();
            const brandText = brandSelect && brandSelect.value !== ''
                ? brandSelect.options[brandSelect.selectedIndex]?.textContent?.trim() || ''
                : '';
            const categoryText = categorySelect && categorySelect.value !== ''
                ? (categorySelect.options[categorySelect.selectedIndex]?.textContent || '').replace(/^↳\s*/, '').trim()
                : '';

            const specs = {};
            if (categoryText) specs['Danh mục'] = categoryText;

            const basePriceRaw = document.querySelector('[name="base_price"]')?.value;
            const basePrice = window.parseVndOrNull ? window.parseVndOrNull(basePriceRaw) : (basePriceRaw ? Number(String(basePriceRaw).replace(/\./g, '')) : null);
            if (basePrice) specs['Giá niêm yết'] = `${Number(basePrice).toLocaleString('vi-VN')} VNĐ`;
            const salePriceRaw = document.querySelector('[name="sale_price"]')?.value;
            const salePrice = window.parseVndOrNull ? window.parseVndOrNull(salePriceRaw) : (salePriceRaw ? Number(String(salePriceRaw).replace(/\./g, '')) : null);
            if (salePrice) specs['Giá khuyến mãi'] = `${Number(salePrice).toLocaleString('vi-VN')} VNĐ`;
            const weight = document.querySelector('[name="weight_grams"]')?.value;
            if (weight) specs['Trọng lượng'] = `${weight} g`;
            const batteryMah = document.querySelector('[name="battery_mah"]')?.value;
            if (batteryMah) specs['Pin (mAh)'] = `${batteryMah} mAh`;
            const batteryWh = document.querySelector('[name="battery_wh"]')?.value;
            if (batteryWh) specs['Pin (Wh)'] = `${batteryWh} Wh`;
            const screenSize = document.querySelector('[name="screen_size"]')?.value;
            if (screenSize) specs['Màn hình'] = `${screenSize} inch`;

            document.querySelectorAll('#specification-groups .specification-group:not([hidden]) input[name^="specifications["]').forEach((input) => {
                const val = input.value.trim();
                if (!val) return;
                const label = input.closest('label')?.childNodes[0]?.textContent?.trim() || 'Thông số';
                specs[label] = val;
            });

            return {
                product_name: productName,
                brand: brandText,
                category: categoryText,
                category_id: categorySelect?.value ? Number(categorySelect.value) : null,
                base_price: basePrice ? Number(basePrice) : null,
                sale_price: salePrice ? Number(salePrice) : null,
                warranty_months: document.querySelector('[name="warranty_months"]')?.value ? Number(document.querySelector('[name="warranty_months"]').value) : 12,
                weight_grams: weight ? Number(weight) : null,
                battery_mah: batteryMah ? Number(batteryMah) : null,
                battery_wh: batteryWh ? Number(batteryWh) : null,
                screen_size: screenSize ? Number(screenSize) : null,
                description: descInput.value.trim() || null,
                specs,
            };
        };

        const htmlToReadableText = (html) => {
            const normalized = String(html || '')
                .replace(/<h[1-6][^>]*>/gi, '\n\n')
                .replace(/<\/h[1-6]>/gi, '\n')
                .replace(/<li[^>]*>/gi, '\n• ')
                .replace(/<\/(p|div|ul|ol|li)>/gi, '\n')
                .replace(/<br\s*\/?>/gi, '\n');
            const doc = new DOMParser().parseFromString(normalized, 'text/html');
            return (doc.body.textContent || '')
                .replace(/[ \t]+\n/g, '\n')
                .replace(/\n{3,}/g, '\n\n')
                .trim();
        };

        const escapeHtml = (str) => String(str || '').replace(/[&<>"']/g, (ch) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        }[ch]));

        const renderSummaryPreview = () => {
            if (!summaryPreview) return;
            const raw = summaryInput.value.trim();
            if (!raw) {
                summaryPreview.innerHTML = '';
                summaryPreview.classList.add('hidden');
                return;
            }

            try {
                const parsed = JSON.parse(raw);
                if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
                    throw new Error('Invalid shape');
                }
                const targetUsers = parsed.target_users ? `<p><strong class="text-purple-800">Phù hợp nhất với:</strong> ${escapeHtml(parsed.target_users)}</p>` : '';
                const pros = Array.isArray(parsed.pros) && parsed.pros.length
                    ? `<div><div class="font-bold text-emerald-700 mb-1">Ưu điểm nổi trội</div><ul class="space-y-1 text-slate-700">${parsed.pros.map((item) => `<li>• ${escapeHtml(item)}</li>`).join('')}</ul></div>`
                    : '';
                const cons = Array.isArray(parsed.cons) && parsed.cons.length
                    ? `<div><div class="font-bold text-rose-700 mb-1">Lưu ý / Nhược điểm</div><ul class="space-y-1 text-slate-700">${parsed.cons.map((item) => `<li>• ${escapeHtml(item)}</li>`).join('')}</ul></div>`
                    : '';

                if (!targetUsers && !pros && !cons) {
                    summaryPreview.classList.add('hidden');
                    return;
                }

                summaryPreview.innerHTML = `
                    <div class="flex items-center justify-between border-b border-purple-200/70 pb-2">
                        <span class="font-bold text-purple-800"><i class="fa-solid fa-eye mr-1"></i>Xem trước hiển thị trên web</span>
                    </div>
                    ${targetUsers}
                    <div class="grid gap-3 md:grid-cols-2">${pros}${cons}</div>
                `;
                summaryPreview.classList.remove('hidden');
            } catch (e) {
                summaryPreview.innerHTML = '<span class="font-semibold text-rose-600">JSON chưa hợp lệ — vui lòng kiểm tra lại cú pháp dấu ngoặc hoặc dấu phẩy.</span>';
                summaryPreview.classList.remove('hidden');
            }
        };

        const descDefaultHtml = descBtn.innerHTML;
        descBtn.addEventListener('click', async () => {
            const payload = collectFormPayload();
            if (!payload.product_name) {
                setStatus(descStatus, 'Vui lòng nhập Tên sản phẩm trước.', 'error');
                document.querySelector('[name="name"]')?.focus();
                return;
            }

            setStatus(descStatus, 'Đang gọi Gemini AI...', 'muted');
            setButtonLoading(descBtn, true, descDefaultHtml, 'Đang tạo mô tả...');

            try {
                const res = await fetch(descBtn.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        product_name: payload.product_name,
                        brand: payload.brand,
                        specs: payload.specs,
                    }),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    throw new Error(json.message || 'Không thể tạo mô tả.');
                }

                descInput.value = htmlToReadableText(json.description);
                setStatus(descStatus, 'Đã tạo mô tả xong — nhớ bấm Lưu sản phẩm để ghi lại.', 'success');
            } catch (e) {
                setStatus(descStatus, e.message || 'Lỗi kết nối khi gọi Gemini.', 'error');
            } finally {
                setButtonLoading(descBtn, false, descDefaultHtml, '');
            }
        });

        const summaryDefaultHtml = summaryBtn.innerHTML;
        summaryBtn.addEventListener('click', async () => {
            const isEditing = summaryBtn.dataset.isEditing === '1';
            const payload = collectFormPayload();

            if (!isEditing && !payload.product_name) {
                setStatus(summaryStatus, 'Vui lòng nhập Tên sản phẩm trước.', 'error');
                document.querySelector('[name="name"]')?.focus();
                return;
            }

            setStatus(summaryStatus, 'Đang phân tích thông số bằng Gemini...', 'muted');
            setButtonLoading(summaryBtn, true, summaryDefaultHtml, 'Đang phân tích...');

            try {
                const res = await fetch(summaryBtn.dataset.summaryUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: isEditing ? JSON.stringify({}) : JSON.stringify(payload),
                });
                const json = await res.json();
                if (!res.ok || !json.success || !json.summary) {
                    throw new Error(json.message || 'Không thể tạo AI Summary.');
                }

                summaryInput.value = JSON.stringify(json.summary, null, 2);
                renderSummaryPreview();
                setStatus(
                    summaryStatus,
                    isEditing ? 'Đã tạo và lưu AI Summary vào CSDL.' : 'Đã tạo bản xem trước — bấm Lưu sản phẩm để lưu.',
                    'success'
                );
            } catch (e) {
                setStatus(summaryStatus, e.message || 'Lỗi kết nối khi gọi Gemini.', 'error');
            } finally {
                setButtonLoading(summaryBtn, false, summaryDefaultHtml, '');
            }
        });

        clearSummaryBtn?.addEventListener('click', () => {
            summaryInput.value = '';
            setStatus(summaryStatus, '');
            renderSummaryPreview();
        });

        summaryInput.addEventListener('input', renderSummaryPreview);
        renderSummaryPreview();
    })();
</script>
@endsection
