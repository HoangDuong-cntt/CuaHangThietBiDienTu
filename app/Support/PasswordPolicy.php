<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rules\Password;

class PasswordPolicy
{
    /**
     * Trả về quy tắc mật khẩu chuẩn của hệ thống.
     */
    public static function rule(): Password
    {
        return Password::min(10)
            ->mixedCase()
            ->numbers()
            ->symbols()
            ->rules([
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }
                },
            ]);
    }

    /**
     * Thông báo lỗi tiếng Việt chuẩn hóa cho các quy tắc mật khẩu.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.string' => 'Mật khẩu không hợp lệ.',
            'password.min' => 'Mật khẩu phải có ít nhất :min ký tự.',
            'password.mixed' => 'Mật khẩu phải chứa ít nhất 1 chữ cái in hoa và 1 chữ cái in thường.',
            'password.numbers' => 'Mật khẩu phải chứa ít nhất 1 chữ số.',
            'password.symbols' => 'Mật khẩu phải chứa ít nhất 1 ký tự đặc biệt.',
            'password.confirmed' => 'Xác nhận mật khẩu không trùng khớp.',
            'password.different' => 'Mật khẩu mới không được trùng với mật khẩu hiện tại.',
        ];
    }
}
