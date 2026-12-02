<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rules\Password;

class PasswordPolicy
{
    /**
     * Danh sách mật khẩu phổ biến/dễ đoán cần chặn bổ sung ngay cả khi không kết nối được API kiểm tra rò rỉ.
     *
     * @var list<string>
     */
    private const COMMON_WEAK_PASSWORDS = [
        'password123!',
        'password@123',
        'admin@12345',
        'admin12345!',
        'qwerty1234!',
        'qwerty@1234',
        'abcd12345!',
        'welcome123!',
        'p@ssw0rd123',
        'iloveyou123!',
        'smarttech123!',
        'smarttech@123',
        '123456789a!',
    ];

    /**
     * Trả về quy tắc mật khẩu chuẩn của hệ thống.
     */
    public static function rule(): Password
    {
        return Password::min(10)
            ->mixedCase()
            ->numbers()
            ->symbols()
            ->uncompromised()
            ->rules([
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    if (self::isCommonWeakPassword($value)) {
                        $fail('Mật khẩu này quá phổ biến hoặc dễ đoán. Vui lòng chọn mật khẩu khác an toàn hơn.');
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
            'password.uncompromised' => 'Mật khẩu này đã từng bị rò rỉ trong các vụ lộ dữ liệu. Vui lòng chọn mật khẩu khác an toàn hơn.',
            'password.confirmed' => 'Xác nhận mật khẩu không trùng khớp.',
            'password.different' => 'Mật khẩu mới không được trùng với mật khẩu hiện tại.',
        ];
    }

    /**
     * Kiểm tra mật khẩu có nằm trong danh sách mật khẩu phổ biến/dễ đoán hay không.
     */
    public static function isCommonWeakPassword(string $password): bool
    {
        return in_array(mb_strtolower(trim($password)), self::COMMON_WEAK_PASSWORDS, true);
    }
}
