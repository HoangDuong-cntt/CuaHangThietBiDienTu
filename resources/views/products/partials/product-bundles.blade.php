@if(isset($productBundles) && $productBundles->isNotEmpty())
    <section class="rounded-3xl border border-blue-200/80 bg-white p-5 sm:p-6 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-blue-600 text-white text-sm shadow-xs">
                    <i class="fa-solid fa-layer-group"></i>
                </span>
                <div>
                    <h3 class="text-base sm:text-lg font-black text-slate-900 tracking-tight">Mua kèm giảm thêm</h3>
                    <p class="text-xs text-slate-500">Thêm cùng sản phẩm chính vào giỏ hàng để tự động nhận ưu đãi combo</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($productBundles as $bundle)
                @php
                    $bundledProduct = $bundle->bundledProduct;
                    $activeVariants = $bundledProduct?->variants ?? collect();
                    $bundledVariant = $activeVariants->first();
                    $bundledImg = $bundledProduct?->images?->first()?->image_url ?? '/images/placeholder.svg';
                    $originalPrice = (float) ($bundledVariant?->currentPrice() ?? $bundledProduct?->sale_price ?? $bundledProduct?->base_price ?? 0);
                    $discountAmount = $bundle->discountForUnitPrice($originalPrice);
                    $bundlePrice = max(0, $originalPrice - $discountAmount);
                @endphp
                @if($bundledProduct && $bundledVariant)
                    <div class="flex flex-col rounded-2xl border border-slate-200/80 bg-slate-50/40 p-3.5 transition hover:border-blue-300" data-bundle-card>
                        <a href="{{ route('products.show', $bundledProduct->slug) }}" class="block aspect-[4/3] rounded-xl overflow-hidden bg-white mb-3">
                            <img src="{{ $bundledImg }}" alt="{{ $bundledProduct->name }}" class="w-full h-full object-cover" onerror="this.src='/images/placeholder.svg'">
                        </a>
                        <div class="mb-2">
                            <span class="inline-flex items-center rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-bold text-white">
                                {{ $bundle->badgeText() }}
                            </span>
                        </div>
                        <a href="{{ route('products.show', $bundledProduct->slug) }}" class="text-xs font-bold text-slate-900 line-clamp-2 hover:text-blue-600 transition">
                            {{ $bundledProduct->name }}
                        </a>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-sm font-black text-rose-600" data-bundle-price>{{ number_format($bundlePrice, 0, ',', '.') }}₫</span>
                            @if($discountAmount > 0)
                                <span class="text-[11px] text-slate-400 line-through" data-bundle-original>{{ number_format($originalPrice, 0, ',', '.') }}₫</span>
                            @endif
                        </div>
                        <form action="{{ route('cart.add') }}" method="POST" class="mt-3 pt-2 mt-auto space-y-2" data-bundle-add-form>
                            @csrf
                            @if($activeVariants->count() > 1)
                                <select name="variant_id" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-medium text-slate-700" aria-label="Chọn phiên bản phụ kiện">
                                    @foreach($activeVariants as $v)
                                        @php
                                            $vLabel = collect([$v->color_name, $v->ram, $v->storage])->filter()->implode(' / ') ?: $v->sku;
                                        @endphp
                                        <option value="{{ $v->id }}">{{ $vLabel }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="hidden" name="variant_id" value="{{ $bundledVariant->id }}">
                                @php
                                    $singleLabel = collect([$bundledVariant->color_name, $bundledVariant->ram, $bundledVariant->storage])->filter()->implode(' / ');
                                @endphp
                                @if($singleLabel !== '')
                                    <p class="text-[11px] text-slate-500 truncate">{{ $singleLabel }}</p>
                                @endif
                            @endif
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-bold text-white transition hover:bg-blue-600 cursor-pointer">
                                <i class="fa-solid fa-plus text-[10px]"></i>
                                <span>Thêm mua kèm</span>
                            </button>
                        </form>
                    </div>
                @endif
            @endforeach
        </div>
    </section>

    <script>
        document.querySelectorAll('[data-bundle-add-form]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const btn = form.querySelector('button[type="submit"]');
                if (!btn || btn.disabled) return;
                const labelEl = btn.querySelector('span');
                const originalLabel = labelEl ? labelEl.textContent : '';
                btn.disabled = true;
                if (labelEl) labelEl.textContent = 'Đang thêm...';

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const variantId = Number(form.querySelector('[name="variant_id"]')?.value || 0);
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ variant_id: variantId, quantity: 1 }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        const msg = Object.values(data.errors || {}).flat()[0] || data.message || 'Không thể thêm phụ kiện.';
                        if (typeof window.showToast === 'function') window.showToast(msg, 'error');
                        return;
                    }
                    document.querySelectorAll('[data-cart-count]').forEach((badge) => {
                        if (typeof data.cart_count !== 'undefined') badge.textContent = data.cart_count;
                    });
                    if (typeof window.showToast === 'function') {
                        window.showToast('Đã thêm phụ kiện mua kèm vào giỏ hàng!', 'success');
                    }
                } catch {
                    form.submit();
                } finally {
                    btn.disabled = false;
                    if (labelEl) labelEl.textContent = originalLabel;
                }
            });
        });
    </script>
@endif
