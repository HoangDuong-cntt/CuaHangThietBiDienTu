@extends('layouts.client')

@section('title', 'Giỏ hàng - D&D.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="page-heading">
        <div>
            <p class="eyebrow">MUA SẮM</p>
            <h1>Giỏ hàng của bạn</h1>
        </div>
        <a class="text-link" href="{{ route('shop.index') }}">&larr; Tiếp tục mua sắm</a>
    </div>

    @if ($errors->any())
        <div class="form-errors" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if ($items->isEmpty())
        <section class="empty-state card">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center text-2xl mx-auto mb-4" aria-hidden="true">
                <i class="fa-solid fa-bag-shopping"></i>
            </div>
            <h2>Giỏ hàng đang trống</h2>
            <p>Thêm sản phẩm bạn yêu thích để tiếp tục đặt hàng.</p>
            <a class="button button-primary" href="{{ route('shop.index') }}">Khám phá sản phẩm</a>
        </section>
    @else
        <div class="cart-layout">
            <section class="cart-list card" aria-label="Sản phẩm trong giỏ">
                @foreach ($items as $item)
                    @php
                        $variant = $item['variant'];
                        $usedUnit = $item['used_unit'] ?? null;
                        $warrantyPackage = $item['warranty_package'] ?? null;
                        $unitPrice = (float) ($item['unit_price'] ?? $variant->currentPrice());
                        $warrantyPrice = (float) ($item['warranty_price'] ?? 0);
                        $thumbUrl = $usedUnit
                            ? $usedUnit->primaryImageUrl()
                            : ($variant->product->images->first()?->image_url ?? null);
                        $itemUrl = $usedUnit
                            ? route('like-new.show', ['slug' => $variant->product->slug, 'unit' => $usedUnit->id])
                            : route('products.show', $variant->product->slug);
                        $stockMax = max(1, min(99, (int) $variant->stock_quantity));
                        $campaignCap = (! empty($item['is_campaign_price']) && ($item['campaign_remaining_slots'] ?? null) !== null)
                            ? max(1, (int) $item['campaign_remaining_slots'])
                            : null;
                        $stepperMax = $campaignCap !== null ? min($stockMax, $campaignCap) : $stockMax;
                        $stepperLimitHint = $campaignCap !== null && $campaignCap <= $stockMax
                            ? 'Tối đa ' . $campaignCap . ' suất ưu đãi ' . ($item['campaign_name'] ?? 'Hot Sale')
                            : 'Tối đa ' . $stepperMax . ' sản phẩm trong kho';
                    @endphp
                    <article
                        class="cart-row"
                        data-cart-row
                        data-variant-id="{{ $variant->id }}"
                        @if($usedUnit) data-used-unit-id="{{ $usedUnit->id }}" @endif
                        data-quantity="{{ $item['quantity'] }}"
                        data-unit-total="{{ (int) round($unitPrice + $warrantyPrice) }}"
                        data-line-total="{{ (int) round((float) $item['lineTotal']) }}"
                    >
                        @if($thumbUrl)
                            <div class="w-16 h-16 rounded-2xl bg-[#F1F5F9] overflow-hidden flex items-center justify-center shrink-0">
                                <img src="{{ $thumbUrl }}" alt="{{ $variant->product->name }}" class="w-full h-full object-cover" onerror="this.src='/images/placeholder.svg'">
                            </div>
                        @else
                            <div class="product-placeholder" aria-hidden="true">{{ mb_substr($variant->product->name, 0, 1) }}</div>
                        @endif
                        <div class="cart-product">
                            <h2>
                                <a href="{{ $itemUrl }}" class="hover:text-blue-600 transition-colors">
                                    {{ $variant->product->name }}
                                </a>
                            </h2>
                            <p>{{ collect([$variant->color_name, $variant->ram, $variant->storage])->filter()->join(' / ') ?: $variant->sku }}</p>
                            @if ($usedUnit)
                                <div class="flex flex-wrap items-center gap-1.5 my-1 text-[11px]">
                                    <span class="px-2 py-0.5 rounded-full bg-slate-900 text-white font-bold">{{ $usedUnit->gradeLabel() }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">Pin {{ $usedUnit->battery_health_percent }}%</span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono font-bold">IMEI {{ $usedUnit->maskedImei() }}</span>
                                    @if($usedUnit->branch)
                                        <span class="text-slate-500">· {{ $usedUnit->branch->name }}</span>
                                    @endif
                                </div>
                            @endif
                            @if ($warrantyPackage)
                                <p class="text-xs text-blue-700 font-semibold">
                                    <i class="fa-solid fa-shield-halved mr-1"></i>{{ $warrantyPackage->name }}
                                    ({{ $warrantyPrice > 0 ? '+' . number_format($warrantyPrice, 0, ',', '.') . ' ₫' : 'Miễn phí' }})
                                </p>
                            @endif
                            <strong>{{ number_format($unitPrice, 0, ',', '.') }} ₫</strong>
                            @if (! empty($item['is_campaign_price']) && ($item['campaign_remaining_slots'] ?? null) !== null)
                                <div class="mt-1 inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-700 border border-rose-200">
                                    <span>🔥 {{ $item['campaign_name'] ?? 'Hot Sale' }}</span>
                                    <span>· Tối đa {{ (int) $item['campaign_remaining_slots'] }} suất</span>
                                </div>
                            @endif
                            @if (! $usedUnit && $item['quantity'] > $variant->stock_quantity)
                                <span class="stock-warning">Chỉ còn {{ $variant->stock_quantity }} sản phẩm trong kho.</span>
                            @endif
                            @if ($usedUnit && ! $usedUnit->isAvailableForSale())
                                <span class="stock-warning">Chiếc máy này vừa có khách khác giữ chỗ hoặc đã bán.</span>
                            @endif
                        </div>
                        @if ($usedUnit)
                            <div class="text-xs text-slate-500 font-semibold px-2 text-center">
                                <span class="inline-block px-2.5 py-1 rounded-lg bg-slate-100 text-slate-800 font-bold">SL: 1</span>
                                <span class="block text-[10px] mt-1">Máy duy nhất</span>
                            </div>
                        @else
                            <form class="cart-quantity-form" action="{{ route('cart.items.update', $variant->id) }}" method="POST" data-ajax-cart data-cart-action="update" data-auto-cart-update data-stock="{{ $variant->stock_quantity }}">
                                @csrf
                                @method('PATCH')
                                <label class="sr-only" for="quantity-{{ $variant->id }}">Số lượng</label>
                                <x-rolling-quantity-stepper
                                    :input-id="'quantity-' . $variant->id"
                                    name="quantity"
                                    :value="$item['quantity']"
                                    :min="1"
                                    :max="$stepperMax"
                                    :unit-price="$unitPrice + $warrantyPrice"
                                    :label="'Số lượng ' . $variant->product->name"
                                    :limit-hint="$stepperLimitHint"
                                />
                            </form>
                        @endif
                        <div class="cart-row-total">
                            <strong class="cart-line-total tabular-nums">{{ number_format($item['lineTotal'], 0, ',', '.') }} ₫</strong>
                            @if ($usedUnit)
                                <form action="{{ route('cart.used-units.destroy', $usedUnit->id) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button-link" type="submit">Xóa</button>
                                </form>
                            @else
                                <form action="{{ route('cart.items.destroy', $variant->id) }}" method="POST" data-ajax-cart data-cart-action="remove">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button-link" type="submit">Xóa</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
                <div class="ajax-message" data-cart-message role="status" hidden></div>
            </section>

            <aside class="order-summary card">
                <h2>Tóm tắt đơn hàng</h2>
                <div class="summary-line"><span>Sản phẩm</span><span data-cart-count-total>{{ $items->sum('quantity') }}</span></div>
                <div class="summary-line"><span>Tạm tính</span><strong data-cart-subtotal>{{ number_format($subtotal, 0, ',', '.') }} ₫</strong></div>
                <div class="summary-line text-blue-700 {{ ($bundleDiscount ?? 0) > 0 ? '' : 'hidden' }}" data-cart-bundle-row>
                    <span>Giảm giá mua kèm (Combo)</span>
                    <strong data-cart-bundle-discount>-{{ number_format($bundleDiscount ?? 0, 0, ',', '.') }} ₫</strong>
                </div>
                <div class="summary-line"><span>Phí vận chuyển</span><span>Tính ở bước thanh toán</span></div>
                <div class="summary-total"><span>Tổng tạm tính</span><strong data-cart-total>{{ number_format(max(0, $subtotal - ($bundleDiscount ?? 0)), 0, ',', '.') }} ₫</strong></div>
                @auth
                    <a class="button button-primary button-full" href="{{ route('checkout.create') }}">Tiến hành đặt hàng</a>
                @else
                    @if (Route::has('login'))
                        <a class="button button-primary button-full" href="{{ route('login') }}">Đăng nhập để thanh toán</a>
                    @else
                        <p class="muted-text">Đăng nhập sẽ được bật khi hoàn tất phân hệ xác thực.</p>
                    @endif
                @endauth
                <p class="secure-note">Thông tin đơn hàng được bảo vệ an toàn.</p>
            </aside>
        </div>
    @endif
</div>
@endsection
