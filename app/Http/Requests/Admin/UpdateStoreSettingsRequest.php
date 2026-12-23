<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_store_settings') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge([
            'store_name' => ['required', 'string', 'max:255'],
            'store_phone' => ['required', 'string', 'max:20'],
            'store_province' => ['required', 'string', 'max:100'],
            'store_ward' => ['required', 'string', 'max:100'],
            'store_street_address' => ['required', 'string', 'max:255'],
            'freeship_min_subtotal' => ['required', 'integer', 'min:0'],
            'freeship_discount_amount' => ['required', 'integer', 'min:0'],
            'weight_free_threshold_grams' => ['sometimes', 'required', 'integer', 'min:0'],
            'weight_default_item_grams' => ['sometimes', 'required', 'integer', 'min:100'],
            'bank_transfer_bank_name' => ['nullable', 'string', 'max:100'],
            'bank_transfer_account_number' => ['nullable', 'string', 'max:50'],
            'bank_transfer_account_name' => ['nullable', 'string', 'max:255'],
            'bank_transfer_qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'zones' => ['sometimes', 'array'],
            'zones.*.extra_kg_fee' => ['required_with:zones', 'integer', 'min:0'],
            'zones.*.fees' => ['required_with:zones', 'array'],
            'zones.*.fees.standard' => ['required_with:zones', 'integer', 'min:0'],
            'zones.*.fees.express' => ['required_with:zones', 'integer', 'min:0'],
            'zones.*.fees.same_day' => ['nullable', 'integer', 'min:0'],
        ], UpdateSeasonalThemeRequest::seasonalRules(sometimes: true));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge([
            'store_name.required' => 'Vui lòng nhập tên cửa hàng / kho xuất hàng.',
            'store_phone.required' => 'Vui lòng nhập số điện thoại liên hệ kho.',
            'store_province.required' => 'Vui lòng chọn Tỉnh / Thành phố của cửa hàng.',
            'store_ward.required' => 'Vui lòng nhập Phường / Xã của cửa hàng.',
            'store_street_address.required' => 'Vui lòng nhập địa chỉ cụ thể của cửa hàng.',
            'freeship_min_subtotal.required' => 'Vui lòng nhập ngưỡng giá trị đơn hàng áp dụng giảm phí ship.',
            'freeship_discount_amount.required' => 'Vui lòng nhập mức giảm phí ship tối đa.',
            'zones.*.extra_kg_fee.min' => 'Phụ phí cân nặng không được âm.',
            'zones.*.fees.*.min' => 'Cước vận chuyển không được âm.',
        ], UpdateSeasonalThemeRequest::seasonalMessages());
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            UpdateSeasonalThemeRequest::validateDateWindows($validator, $this->all());
        });
    }
}
