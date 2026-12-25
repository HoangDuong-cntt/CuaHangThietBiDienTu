@extends('layouts.admin')

@section('title', 'Combo mua kèm & Quà tặng kèm')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Combo mua kèm &amp; Quà tặng kèm</h1>
            <p class="text-sm text-slate-500 mt-1">Quản lý ưu đãi mua kèm giảm thêm và quà tặng / giảm giá theo phương thức thanh toán.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- SECTION 1: COMBO MUA KÈM GIẢM THÊM --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <h2 class="text-base font-bold text-slate-900 mb-4">Thêm combo mua kèm</h2>
            <form action="{{ route('admin.product-promotions.bundles.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sản phẩm chính</label>
                    <select name="product_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- Chọn sản phẩm chính --</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Phụ kiện mua kèm</label>
                    <select name="bundled_product_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- Chọn phụ kiện mua kèm --</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Loại giảm</label>
                        <select name="discount_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="percent">Phần trăm (%)</option>
                            <option value="fixed_amount">Số tiền (VNĐ)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mức giảm</label>
                        <input type="number" name="discount_value" min="1" step="0.01" required placeholder="15 hoặc 300000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tối đa / 1 SP chính</label>
                        <input type="number" name="max_quantity" min="1" value="1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Thứ tự</label>
                        <input type="number" name="sort_order" min="0" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nhãn hiển thị (tùy chọn)</label>
                    <input type="text" name="label" placeholder="VD: Mua kèm giảm 15%" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300">
                    Đang hoạt động
                </label>
                <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-700 transition cursor-pointer">
                    Lưu combo mua kèm
                </button>
            </form>
        </div>

        <div class="lg:col-span-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs overflow-x-auto">
            <h2 class="text-base font-bold text-slate-900 mb-4">Danh sách combo mua kèm ({{ $bundles->count() }})</h2>
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-2 pr-3">Sản phẩm chính</th>
                        <th class="py-2 pr-3">Phụ kiện mua kèm</th>
                        <th class="py-2 pr-3">Ưu đãi</th>
                        <th class="py-2 pr-3">Trạng thái</th>
                        <th class="py-2 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($bundles as $bundle)
                        <tr>
                            <td class="py-3 pr-3 font-medium text-slate-900">
                                @if($bundle->product)
                                    <a href="{{ route('products.show', $bundle->product->slug) }}" target="_blank" class="hover:text-blue-600">{{ $bundle->product->name }}</a>
                                @endif
                            </td>
                            <td class="py-3 pr-3 text-slate-700">{{ $bundle->bundledProduct?->name }}</td>
                            <td class="py-3 pr-3">
                                <span class="inline-flex rounded-full bg-blue-50 border border-blue-200 px-2.5 py-0.5 text-xs font-bold text-blue-700">
                                    {{ $bundle->badgeText() }}
                                </span>
                                <span class="text-xs text-slate-400 ml-1">(max {{ $bundle->max_quantity }})</span>
                            </td>
                            <td class="py-3 pr-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-bold {{ $bundle->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $bundle->is_active ? 'Đang bật' : 'Đang tắt' }}
                                </span>
                            </td>
                            <td class="py-3 text-right space-x-1 whitespace-nowrap">
                                <form action="{{ route('admin.product-promotions.bundles.toggle', $bundle) }}" method="POST" class="inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-semibold hover:bg-slate-50 cursor-pointer">
                                        {{ $bundle->is_active ? 'Tắt' : 'Bật' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.product-promotions.bundles.destroy', $bundle) }}" method="POST" class="inline" onsubmit="return confirm('Xóa combo này?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                        Xóa
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">Chưa có combo mua kèm nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- SECTION 2: QUÀ TẶNG KÈM & ƯU ĐÃI THANH TOÁN --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <h2 class="text-base font-bold text-slate-900 mb-4">Thêm quà tặng / ưu đãi thanh toán</h2>
            <form action="{{ route('admin.product-promotions.gifts.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Áp dụng cho sản phẩm (để trống = toàn shop)</label>
                    <select name="product_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- Toàn shop (theo cổng thanh toán) --</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tiêu đề quà tặng / ưu đãi</label>
                    <input type="text" name="title" required placeholder="VD: Tặng ốp lưng MagSafe" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mô tả chi tiết</label>
                    <input type="text" name="description" placeholder="Giao kèm trong hộp đơn hàng" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Badge</label>
                        <input type="text" name="badge_text" placeholder="Quà tặng" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cổng TT (nếu có)</label>
                        <select name="payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Mọi phương thức</option>
                            <option value="vnpay">VNPay</option>
                            <option value="momo">MoMo</option>
                            <option value="paypal">PayPal</option>
                            <option value="bank_transfer">Chuyển khoản</option>
                            <option value="cod">COD</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Đơn tối thiểu (đ)</label>
                        <input type="number" name="min_order_amount" min="0" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Giảm thêm (đ)</label>
                        <input type="number" name="gift_discount_amount" min="0" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Bắt đầu</label>
                        <input type="datetime-local" name="starts_at" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kết thúc</label>
                        <input type="datetime-local" name="expires_at" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-xs">
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300">
                    Đang hoạt động
                </label>
                <button type="submit" class="w-full rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-rose-700 transition cursor-pointer">
                    Lưu quà tặng / ưu đãi
                </button>
            </form>
        </div>

        <div class="lg:col-span-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs overflow-x-auto">
            <h2 class="text-base font-bold text-slate-900 mb-4">Danh sách quà tặng &amp; ưu đãi ({{ $gifts->count() }})</h2>
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-2 pr-3">Tiêu đề</th>
                        <th class="py-2 pr-3">Phạm vi</th>
                        <th class="py-2 pr-3">Giảm thêm</th>
                        <th class="py-2 pr-3">Trạng thái</th>
                        <th class="py-2 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($gifts as $gift)
                        <tr>
                            <td class="py-3 pr-3">
                                <div class="font-medium text-slate-900">{{ $gift->title }}</div>
                                @if($gift->description)
                                    <div class="text-xs text-slate-500">{{ $gift->description }}</div>
                                @endif
                            </td>
                            <td class="py-3 pr-3 text-xs text-slate-700">
                                @if($gift->product)
                                    <a href="{{ route('products.show', $gift->product->slug) }}" target="_blank" class="font-semibold hover:text-blue-600">{{ $gift->product->name }}</a>
                                @else
                                    <span class="font-semibold text-blue-700">Toàn shop</span>
                                @endif
                                @if($gift->payment_method)
                                    <span class="ml-1 inline-flex rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-bold uppercase text-blue-700">{{ $gift->payment_method }}</span>
                                @endif
                            </td>
                            <td class="py-3 pr-3 font-semibold text-rose-600">
                                {{ (float) $gift->gift_discount_amount > 0 ? number_format((float) $gift->gift_discount_amount, 0, ',', '.').'₫' : 'Quà tặng' }}
                            </td>
                            <td class="py-3 pr-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-bold {{ $gift->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $gift->is_active ? 'Đang bật' : 'Đang tắt' }}
                                </span>
                            </td>
                            <td class="py-3 text-right space-x-1 whitespace-nowrap">
                                <button type="button"
                                        onclick='openEditGiftModal(@json($gift))'
                                        class="rounded-lg border border-blue-200 px-2.5 py-1 text-xs font-semibold text-blue-600 hover:bg-blue-50 cursor-pointer">
                                    Sửa
                                </button>
                                <form action="{{ route('admin.product-promotions.gifts.toggle', $gift) }}" method="POST" class="inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-semibold hover:bg-slate-50 cursor-pointer">
                                        {{ $gift->is_active ? 'Tắt' : 'Bật' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.product-promotions.gifts.destroy', $gift) }}" method="POST" class="inline" onsubmit="return confirm('Xóa quà tặng / ưu đãi này?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                        Xóa
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">Chưa có quà tặng / ưu đãi nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<dialog id="edit-gift-dialog" class="rounded-2xl border border-slate-200 bg-white p-0 shadow-xl w-full max-w-md backdrop:bg-slate-900/50">
    <form id="edit-gift-form" method="POST" class="p-6 space-y-3">
        @csrf
        @method('PUT')
        <div class="flex items-center justify-between mb-1">
            <h3 class="text-base font-bold text-slate-900">Sửa quà tặng / ưu đãi</h3>
            <button type="button" onclick="document.getElementById('edit-gift-dialog').close()" class="text-slate-400 hover:text-slate-700 text-lg leading-none cursor-pointer">&times;</button>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Tiêu đề</label>
            <input type="text" name="title" id="edit-gift-title" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Mô tả</label>
            <input type="text" name="description" id="edit-gift-description" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Badge</label>
                <input type="text" name="badge_text" id="edit-gift-badge" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Cổng thanh toán</label>
                <select name="payment_method" id="edit-gift-payment" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Mọi phương thức</option>
                    <option value="vnpay">VNPay</option>
                    <option value="momo">MoMo</option>
                    <option value="paypal">PayPal</option>
                    <option value="bank_transfer">Chuyển khoản</option>
                    <option value="cod">COD</option>
                </select>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Đơn tối thiểu (đ)</label>
                <input type="number" name="min_order_amount" id="edit-gift-min" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Giảm thêm (đ)</label>
                <input type="number" name="gift_discount_amount" id="edit-gift-discount" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
            <input type="checkbox" name="is_active" id="edit-gift-active" value="1" class="rounded border-slate-300">
            Đang hoạt động
        </label>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('edit-gift-dialog').close()" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">Hủy</button>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white hover:bg-blue-700 cursor-pointer">Lưu thay đổi</button>
        </div>
    </form>
</dialog>

<script>
    function openEditGiftModal(gift) {
        const dialog = document.getElementById('edit-gift-dialog');
        const form = document.getElementById('edit-gift-form');
        form.action = `{{ url('/admin/product-promotions/gifts') }}/${gift.id}`;
        document.getElementById('edit-gift-title').value = gift.title || '';
        document.getElementById('edit-gift-description').value = gift.description || '';
        document.getElementById('edit-gift-badge').value = gift.badge_text || '';
        document.getElementById('edit-gift-payment').value = gift.payment_method || '';
        document.getElementById('edit-gift-min').value = Number(gift.min_order_amount || 0);
        document.getElementById('edit-gift-discount').value = Number(gift.gift_discount_amount || 0);
        document.getElementById('edit-gift-active').checked = Boolean(gift.is_active);
        dialog.showModal();
    }
</script>
@endsection
