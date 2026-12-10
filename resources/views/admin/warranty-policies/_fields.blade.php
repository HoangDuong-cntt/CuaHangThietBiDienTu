<div class="mt-4 space-y-4">
    <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-900">
        Chỉ nhập nội dung đã được xác nhận. Thời hạn bảo hành không nhập tại đây; hệ thống dùng trường thời hạn hiện có của sản phẩm.
    </p>
    @foreach ([
        'coverage_scope' => 'Phạm vi được bảo hành',
        'exclusions' => 'Trường hợp từ chối bảo hành',
        'replacement_terms' => 'Điều kiện đổi 1 đổi 1',
        'process' => 'Quy trình tiếp nhận',
        'receiving_branches' => 'Chi nhánh tiếp nhận',
    ] as $field => $label)
        <label class="block text-sm font-semibold text-slate-700" for="{{ $idPrefix }}-{{ $field }}">
            {{ $label }}
            <textarea id="{{ $idPrefix }}-{{ $field }}"
                      name="{{ $field }}"
                      rows="3"
                      maxlength="10000"
                      class="mt-1 w-full rounded-lg border-slate-300 text-sm">{{ old($field, $policy?->{$field}) }}</textarea>
        </label>
    @endforeach

    <label class="block text-sm font-semibold text-slate-700" for="{{ $idPrefix }}-estimated_processing_time">
        Thời gian xử lý dự kiến
        <input id="{{ $idPrefix }}-estimated_processing_time"
               name="estimated_processing_time"
               value="{{ old('estimated_processing_time', $policy?->estimated_processing_time) }}"
               maxlength="255"
               class="mt-1 w-full rounded-lg border-slate-300 text-sm">
    </label>

    <div>
        <div class="flex items-center justify-between gap-3">
            <h4 class="text-sm font-bold text-slate-800">Gói bảo hành mở rộng</h4>
            <button type="button" data-add-plan class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                Thêm gói
            </button>
        </div>
        <p class="mt-1 text-xs text-slate-500">Không có gói đã xác nhận thì để trống; khách sẽ không thấy mục gói mở rộng.</p>
        <div data-plan-list data-next-index="{{ count($policy?->extended_plans ?? []) }}" class="mt-3 space-y-3">
            @foreach ($policy?->extended_plans ?? [] as $index => $plan)
                <fieldset class="rounded-xl border border-slate-200 p-3">
                    <legend class="px-1 text-xs font-bold text-slate-700">Gói bảo hành mở rộng</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="text-xs font-semibold text-slate-700">Tên gói
                            <input required name="extended_plans[{{ $index }}][name]" value="{{ old('extended_plans.'.$index.'.name', $plan['name']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm" maxlength="120">
                        </label>
                        <label class="text-xs font-semibold text-slate-700">Giá (VNĐ)
                            <input required type="number" min="0" step="1" name="extended_plans[{{ $index }}][price]" value="{{ old('extended_plans.'.$index.'.price', $plan['price']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        </label>
                        <label class="text-xs font-semibold text-slate-700">Thời hạn (tháng, nếu có)
                            <input type="number" min="1" max="600" name="extended_plans[{{ $index }}][duration_months]" value="{{ old('extended_plans.'.$index.'.duration_months', $plan['duration_months'] ?? '') }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        </label>
                        <label class="text-xs font-semibold text-slate-700">Mô tả (nếu có)
                            <textarea name="extended_plans[{{ $index }}][description]" rows="2" class="mt-1 w-full rounded-lg border-slate-300 text-sm" maxlength="1000">{{ old('extended_plans.'.$index.'.description', $plan['description'] ?? '') }}</textarea>
                        </label>
                    </div>
                    <button type="button" data-remove-plan class="mt-3 text-xs font-bold text-red-700 hover:text-red-900">Xóa gói này</button>
                </fieldset>
            @endforeach
        </div>
    </div>
</div>
