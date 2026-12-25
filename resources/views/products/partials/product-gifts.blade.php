@if(isset($productGifts) && $productGifts->isNotEmpty())
    <section class="rounded-3xl border border-rose-200/80 bg-rose-50/40 p-5 sm:p-6 space-y-4">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-rose-600 text-white text-sm shadow-xs">
                <i class="fa-solid fa-gift"></i>
            </span>
            <div>
                <h3 class="text-base sm:text-lg font-black text-slate-900 tracking-tight">Ưu đãi &amp; Quà tặng kèm</h3>
                <p class="text-xs text-slate-500">Tự động áp dụng khi đặt hàng hợp lệ</p>
            </div>
        </div>

        <ul class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($productGifts as $gift)
                <li class="flex items-start gap-3 rounded-2xl bg-white border border-rose-100 p-3.5 shadow-2xs">
                    <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600 text-[11px] font-bold">
                        <i class="fa-solid fa-check"></i>
                    </span>
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            @if($gift->badge_text)
                                <span class="inline-flex items-center rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">
                                    {{ $gift->badge_text }}
                                </span>
                            @endif
                            @if($gift->payment_method)
                                <span class="inline-flex items-center rounded-full bg-blue-50 border border-blue-200 px-2 py-0.5 text-[10px] font-bold uppercase text-blue-700">
                                    {{ strtoupper($gift->payment_method) }}
                                </span>
                            @endif
                            <span class="text-sm font-bold text-slate-900">{{ $gift->title }}</span>
                        </div>
                        @if($gift->description)
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $gift->description }}</p>
                        @endif
                        @if((float) $gift->gift_discount_amount > 0)
                            <p class="text-xs font-bold text-rose-600">
                                Giảm thêm {{ number_format((float) $gift->gift_discount_amount, 0, ',', '.') }}₫
                                @if((float) $gift->min_order_amount > 0)
                                    cho đơn từ {{ number_format((float) $gift->min_order_amount, 0, ',', '.') }}₫
                                @endif
                            </p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif
