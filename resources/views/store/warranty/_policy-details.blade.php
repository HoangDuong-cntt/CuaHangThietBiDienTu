<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row">
        <img src="{{ $policy['image_url'] ?: '/images/placeholder.svg' }}"
             alt="{{ $policy['product']->name }}"
             class="h-28 w-28 rounded-xl bg-slate-100 object-cover">
        <div class="min-w-0 flex-1">
            <p class="text-xs font-bold uppercase tracking-wide text-blue-700">Chính sách bảo hành sản phẩm</p>
            <h2 class="mt-1 text-xl font-bold text-slate-900">{{ $policy['product']->name }}</h2>
            <p class="mt-1 text-sm text-slate-600">SKU: {{ $policy['sku'] !== '' ? $policy['sku'] : 'Đang cập nhật' }}</p>
            <p class="mt-2 text-sm font-semibold text-slate-800">
                Thời hạn bảo hành:
                @if ($policy['warranty_months'] === null)
                    Đang cập nhật
                @elseif ($policy['warranty_months'] > 0)
                    {{ $policy['warranty_months'] }} tháng
                @else
                    Không bảo hành
                @endif
            </p>
        </div>
    </div>

    @php
        $policySections = [
            'Phạm vi được bảo hành' => $policy['coverage_scope'],
            'Trường hợp từ chối bảo hành' => $policy['exclusions'],
            'Điều kiện đổi máy / 1 đổi 1' => $policy['replacement_terms'],
            'Quy trình tiếp nhận' => $policy['process'],
            'Thời gian xử lý dự kiến' => $policy['estimated_processing_time'],
        ];
    @endphp
    <dl class="grid gap-3 sm:grid-cols-2">
        @foreach ($policySections as $label => $value)
            <div class="rounded-xl bg-slate-50 p-4">
                <dt class="text-sm font-bold text-slate-800">{{ $label }}</dt>
                <dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ filled($value) ? $value : 'Đang cập nhật' }}</dd>
            </div>
        @endforeach
    </dl>

    <section aria-label="Chi nhánh tiếp nhận bảo hành">
        <h3 class="text-base font-bold text-slate-900">Chi nhánh tiếp nhận bảo hành</h3>
        @if ($policy['branches'] !== [])
            <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($policy['branches'] as $branch)
                    <li class="rounded-xl border border-slate-200 p-4">
                        <h4 class="font-bold text-slate-900">{{ $branch['name'] }}</h4>
                        <p class="mt-1 text-sm text-slate-600">{{ $branch['address'] }}</p>
                        <p class="mt-1 text-sm text-slate-600">Điện thoại: {{ $branch['phone'] }}</p>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-2 text-sm text-slate-600">Chưa cập nhật chi nhánh tiếp nhận.</p>
        @endif
    </section>

    @if (filled($policy['receiving_branches']))
        <section>
            <h3 class="text-base font-bold text-slate-900">Hướng dẫn gửi bảo hành từ xa</h3>
            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $policy['receiving_branches'] }}</p>
        </section>
    @endif

    @if (!empty($policy['extended_plans']))
        <section aria-label="Gói bảo hành mở rộng">
            <h3 class="text-base font-bold text-slate-900">Gói bảo hành mở rộng</h3>
            <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($policy['extended_plans'] as $plan)
                    <li class="rounded-xl border border-slate-200 p-4">
                        <h4 class="font-bold text-slate-900">{{ $plan['name'] }}</h4>
                        @if (!empty($plan['duration_months']))
                            <p class="mt-1 text-sm text-slate-600">Thời hạn: {{ $plan['duration_months'] }} tháng</p>
                        @endif
                        <p class="mt-1 text-sm font-semibold text-blue-700">{{ number_format((float) $plan['price'], 0, ',', '.') }} ₫</p>
                        @if (filled($plan['description'] ?? null))
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $plan['description'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
