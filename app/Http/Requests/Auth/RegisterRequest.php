<?php

namespace App\Http\Requests\Auth;

use App\Services\TurnstileService;
use App\Support\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone') && $this->phone !== null) {
            $phone = preg_replace('/[^\d+]/', '', (string) $this->phone);
            if (str_starts_with($phone, '+84')) {
                $phone = '0'.substr($phone, 3);
            }
            $this->merge(['phone' => $phone ?: null]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^(0[3|5|7|8|9])[0-9]{8}$/'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'cf-turnstile-response' => app(TurnstileService::class)->isEnabled()
                ? ['required', 'string']
                : ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return array_merge(PasswordPolicy::messages(), [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng bởi một tài khoản khác.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại không hợp lệ (cần đúng 10 số đầu 03, 05, 07, 08, 09).',
            'cf-turnstile-response.required' => 'Vui lòng hoàn tất xác minh "Tôi không phải là người máy" trước khi đăng ký.',
            'cf-turnstile-response.string' => 'Dữ liệu xác minh chống bot không hợp lệ. Vui lòng thử lại.',
        ]);
    }
}
