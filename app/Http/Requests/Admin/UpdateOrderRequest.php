<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && in_array($user->role, ['admin', 'staff'], true);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'receiver_name' => ['required', 'string', 'max:255'],
            'receiver_phone' => ['required', 'string', 'max:20'],
            'shipping_address' => ['required', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'shipping_fee' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'distinct'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'version.required' => 'Thiếu mã phiên bản dữ liệu của đơn hàng.',
            'version.integer' => 'Mã phiên bản đơn hàng không hợp lệ.',
            'version.min' => 'Mã phiên bản đơn hàng phải lớn hơn 0.',
            'receiver_name.required' => 'Vui lòng nhập tên người nhận.',
            'receiver_phone.required' => 'Vui lòng nhập số điện thoại người nhận.',
            'shipping_address.required' => 'Vui lòng nhập địa chỉ giao hàng.',
            'items.required' => 'Đơn hàng phải có ít nhất 1 sản phẩm.',
            'items.*.unit_price.required' => 'Vui lòng nhập đơn giá hợp lệ.',
            'items.*.unit_price.min' => 'Đơn giá sản phẩm không được âm.',
            'items.*.quantity.required' => 'Vui lòng nhập số lượng hợp lệ.',
            'items.*.quantity.min' => 'Số lượng sản phẩm phải từ 1 trở lên.',
        ];
    }
}
