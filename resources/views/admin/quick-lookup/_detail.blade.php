@php
    $stockBadgeMap = [
        'out_of_stock' => ['cls' => 'bg-rose-50 text-rose-700 border-rose-200', 'text' => 'Hết hàng'],
        'low_stock' => ['cls' => 'bg-amber-50 text-amber-700 border-amber-200'],
        'in_stock' => ['cls' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
    ];
@endphp

<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
        <img
            src="{{ $detail['image_url'] }}"
            alt="{{ $detail['name'] }}"
            class="h-24 w-24 shrink-0 rounded-xl border border-slate-200 bg-slate-50 object-cover"
            onerror="this.src='/images/placeholder.svg'"
        >
        <div class="min-w-0 flex-1 space-y-2">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="rounded bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">{{ $detail['brand'] }}</span>
                <span class="text-slate-400">&bull;</span>
                <span class="text-slate-600">{{ $detail['category'] }}</span>
                <span class="text-slate-400">&bull;</span>
                <span class="font-mono text-slate-600">{{ $detail['sku_master'] }}</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $detail['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                    {{ $detail['is_active'] ? 'Đang kinh doanh' : 'Đang ẩn' }}
                </span>
            </div>

            <h2 class="text-lg font-extrabold text-slate-900 leading-snug">{{ $detail['name'] }}</h2>

            <div class="flex flex-wrap items-baseline gap-2.5">
                <span class="text-2xl font-black text-blue-600">{{ $detail['current_price_formatted'] }}</span>
                @if($detail['is_on_sale'])
                    <span class="text-sm text-slate-400 line-through">{{ $detail['base_price_formatted'] }}</span>
                @endif
                @if($detail['discount_percent'] > 0)
                    <span class="rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-700">
                        Giảm {{ $detail['discount_percent'] }}%
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
                <span>Bảo hành: <strong>{{ $detail['warranty_months'] }} tháng</strong></span>
                <span>&bull;</span>
                <span>Đã bán: <strong>{{ $detail['total_sold'] }}</strong></span>
                @if($detail['reviews_count'] > 0)
                    <span>&bull;</span>
                    <span>Đánh giá: <strong>{{ $detail['reviews_avg'] }}/5</strong> ({{ $detail['reviews_count'] }})</span>
                @endif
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
            href="{{ $detail['public_url'] }}"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
        >
            <span>Mở trang khách xem ↗</span>
        </a>
        @if($detail['admin_edit_url'])
            <a
                href="{{ $detail['admin_edit_url'] }}"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
            >
                Sửa sản phẩm
            </a>
        @endif
        <span id="copy-cskh-feedback" class="hidden text-xs font-semibold text-emerald-700">Đã copy vào clipboard!</span>
    </div>

    @if($detail['weight_label'] || $detail['battery_label'] || $detail['screen_label'])
        <div class="flex flex-wrap gap-2">
            @if($detail['weight_label'])
                <span class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700">
                    Trọng lượng: <strong>{{ $detail['weight_label'] }}</strong>
                </span>
            @endif
            @if($detail['battery_label'])
                <span class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700">
                    Pin: <strong>{{ $detail['battery_label'] }}</strong>
                </span>
            @endif
            @if($detail['screen_label'])
                <span class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700">
                    Màn hình: <strong>{{ $detail['screen_label'] }}</strong>
                </span>
            @endif
        </div>
    @endif

    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                Biến thể &amp; Tồn kho ({{ count($detail['variants']) }})
            </h3>
            <span class="text-xs text-slate-500">
                Tổng tồn: <strong class="text-slate-900">{{ $detail['total_stock'] }}</strong>
            </span>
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
                <tbody class="divide-y divide-slate-100">
                    @foreach($detail['variants'] as $variant)
                        @php
                            $vCls = match ($variant['stock_status']) {
                                'out_of_stock' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'low_stock' => 'bg-amber-50 text-amber-700 border-amber-200',
                                default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            };
                            $vText = match ($variant['stock_status']) {
                                'out_of_stock' => 'Hết hàng',
                                'low_stock' => "Sắp hết ({$variant['stock_quantity']})",
                                default => "Còn {$variant['stock_quantity']} sp",
                            };
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-2 font-semibold text-slate-800">
                                    @if($variant['color_hex'])
                                        <span class="inline-block h-3 w-3 shrink-0 rounded-full border border-slate-300" style="background-color: {{ $variant['color_hex'] }}"></span>
                                    @endif
                                    <span>{{ $variant['label'] }}</span>
                                </div>
                            </td>
                            <td class="px-3 py-2.5 font-mono text-xs text-slate-600">{{ $variant['sku'] }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <div class="font-bold text-slate-900">{{ $variant['price_formatted'] }}</div>
                                @if($variant['is_on_sale'])
                                    <div class="text-[11px] text-slate-400 line-through">{{ $variant['base_price_formatted'] }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <span class="rounded-full border px-2 py-0.5 text-[11px] font-bold {{ $vCls }}">
                                    {{ $vText }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                @if($variant['is_active'])
                                    <span class="text-[11px] font-semibold text-emerald-700">Đang bán</span>
                                @else
                                    <span class="text-[11px] font-semibold text-slate-400">Tạm ẩn</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if(! empty($detail['ai_summary']) && (! empty($detail['ai_summary']['pros']) || ! empty($detail['ai_summary']['cons']) || ! empty($detail['ai_summary']['target_users'])))
        <div class="rounded-xl border border-blue-100 bg-blue-50/50 p-4 space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-blue-700">Điểm nhấn tư vấn nhanh</h3>
            @if(! empty($detail['ai_summary']['target_users']))
                <p class="text-xs text-slate-700"><strong>Phù hợp:</strong> {{ $detail['ai_summary']['target_users'] }}</p>
            @endif
            @if(! empty($detail['ai_summary']['pros']))
                <ul class="space-y-1 text-xs text-emerald-800">
                    @foreach((array) $detail['ai_summary']['pros'] as $pro)
                        <li>+ {{ $pro }}</li>
                    @endforeach
                </ul>
            @endif
            @if(! empty($detail['ai_summary']['cons']))
                <ul class="space-y-1 text-xs text-amber-800">
                    @foreach((array) $detail['ai_summary']['cons'] as $con)
                        <li>- {{ $con }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="space-y-2">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Thông số kỹ thuật</h3>
        @if(count($detail['spec_groups']) > 0)
            <div class="grid gap-3 md:grid-cols-2">
                @foreach($detail['spec_groups'] as $group)
                    <div class="overflow-hidden rounded-lg border border-slate-200">
                        <div class="bg-slate-50 px-3 py-2 text-xs font-bold text-slate-700">{{ $group['group'] }}</div>
                        <dl class="divide-y divide-slate-100 text-xs">
                            @foreach($group['items'] as $specItem)
                                <div class="grid grid-cols-5 gap-2 px-3 py-2">
                                    <dt class="col-span-2 text-slate-500">{{ $specItem['name'] }}</dt>
                                    <dd class="col-span-3 font-semibold text-slate-800">{{ $specItem['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endforeach
            </div>
        @else
            <div class="rounded-lg border border-dashed border-slate-200 p-4 text-center text-xs text-slate-400">
                Chưa có bảng thông số kỹ thuật chi tiết cho sản phẩm này.
            </div>
        @endif
    </div>
</div>
