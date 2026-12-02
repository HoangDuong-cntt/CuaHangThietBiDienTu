<?php

namespace App\Services;

class ReviewModerationService
{
    /**
     * Xác định trạng thái kiểm duyệt ban đầu cho đánh giá hợp lệ.
     *
     * - Tự động duyệt (approved) nếu: >= 3.0 sao, không có hình ảnh đính kèm,
     *   không chứa đường link/SĐT quảng cáo hoặc ký tự lặp bất thường.
     * - Đưa về chờ duyệt (pending) nếu thuộc các trường hợp cần người thật kiểm tra.
     *
     * @param  array<int, string>  $images
     */
    public function determineInitialStatus(float $rating, string $comment, array $images = []): string
    {
        if ($rating < 3.0) {
            return 'pending';
        }

        if ($images !== []) {
            return 'pending';
        }

        if ($this->containsSuspiciousSpam($comment)) {
            return 'pending';
        }

        return 'approved';
    }

    /**
     * Kiểm tra nội dung có chứa link, số điện thoại quảng cáo hoặc ký tự lặp bất thường hay không.
     */
    public function containsSuspiciousSpam(string $comment): bool
    {
        $trimmed = trim($comment);
        if ($trimmed === '') {
            return false;
        }

        // Chứa URL / domain quảng cáo
        if (preg_match('/(https?:\/\/|www\.|[a-z0-9-]+\.(com|vn|net|org|xyz|info|shop|store)\b)/iu', $trimmed)) {
            return true;
        }

        // Chứa số điện thoại liên hệ (8+ chữ số liên tiếp hoặc ngăn cách bằng dấu chấm/gạch)
        if (preg_match('/(?:\+?84|0)(?:[\s.\-]*\d){8,10}/u', $trimmed)) {
            return true;
        }

        // Lặp cùng 1 ký tự liên tiếp >= 7 lần (vd: "aaaaaaa", "!!!!!!!")
        if (preg_match('/(.)\1{6,}/u', $trimmed)) {
            return true;
        }

        return false;
    }
}
