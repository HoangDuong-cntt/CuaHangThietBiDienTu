<?php

namespace App\Enums;

enum SocialProvider: string
{
    case Google = 'google';
    case Facebook = 'facebook';
    case Github = 'github';
    case Discord = 'discord';

    /**
     * Tên hiển thị thân thiện của nền tảng.
     */
    public function label(): string
    {
        return match ($this) {
            self::Google => 'Google',
            self::Facebook => 'Facebook',
            self::Github => 'GitHub',
            self::Discord => 'Discord',
        };
    }

    /**
     * Tiền tố biến môi trường trong file .env.
     */
    public function envPrefix(): string
    {
        return match ($this) {
            self::Google => 'GOOGLE',
            self::Facebook => 'FACEBOOK',
            self::Github => 'GITHUB',
            self::Discord => 'DISCORD',
        };
    }

    /**
     * Kiểm tra nền tảng đã được cấu hình client_id và client_secret trong config/services.php hay chưa.
     */
    public function isConfigured(): bool
    {
        $clientId = config("services.{$this->value}.client_id");
        $clientSecret = config("services.{$this->value}.client_secret");

        return is_string($clientId) && trim($clientId) !== ''
            && is_string($clientSecret) && trim($clientSecret) !== '';
    }

    /**
     * Danh sách scope OAuth bổ sung theo từng nền tảng.
     *
     * @return list<string>
     */
    public function scopes(): array
    {
        return match ($this) {
            self::Google => [],
            self::Facebook => ['email'],
            self::Github => ['user:email'],
            self::Discord => ['identify', 'email'],
        };
    }

    /**
     * Danh sách toàn bộ giá trị chuỗi hợp lệ dùng cho ràng buộc route.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $provider): string => $provider->value, self::cases());
    }
}
