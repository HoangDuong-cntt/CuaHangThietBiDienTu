<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBackInStockSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawEmail = $this->input('email');
        if ((! is_string($rawEmail) || trim($rawEmail) === '') && $this->user() !== null) {
            $rawEmail = $this->user()->email;
        }

        $this->merge([
            'email' => is_string($rawEmail) ? mb_strtolower(trim($rawEmail)) : $rawEmail,
            'customer_name' => is_string($this->input('customer_name')) ? trim($this->input('customer_name')) : $this->input('customer_name'),
            'phone' => is_string($this->input('phone')) ? trim($this->input('phone')) : $this->input('phone'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'email' => ['required', 'email', 'max:255'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_variant_id.required' => 'Vui lòng chọn phiên bản sản phẩm cần theo dõi.',
            'product_variant_id.exists' => 'Phiên bản sản phẩm không tồn tại.',
            'email.required' => 'Vui lòng nhập địa chỉ email nhận thông báo.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'email.max' => 'Địa chỉ email không được vượt quá 255 ký tự.',
            'customer_name.max' => 'Họ tên không được vượt quá 120 ký tự.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
        ];
    }
}
