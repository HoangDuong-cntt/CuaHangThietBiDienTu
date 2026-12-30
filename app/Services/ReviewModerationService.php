<?php

namespace App\Services;

class ReviewModerationService
{
    /**
     * Xác định trạng thái kiểm duyệt ban đầu cho đánh giá hợp lệ.
     *
     * - Tự động duyệt (approved) nếu: >= 3.0 sao, không có hình ảnh đính kèm,
     *   không trùng lặp nội dung cũ và không chứa dấu hiệu spam.
     * - Đưa về chờ duyệt (pending) nếu thuộc các trường hợp cần người thật kiểm tra.
     *
     * @param  array<int, string>  $images
     */
    public function determineInitialStatus(
        float $rating,
        string $comment,
        array $images = [],
        bool $isDuplicateContent = false,
    ): string {
        if ($rating < 3.0) {
            return 'pending';
        }

        if ($images !== []) {
            return 'pending';
        }

        if ($isDuplicateContent) {
            return 'pending';
        }

        if ($this->containsSuspiciousSpam($comment)) {
            return 'pending';
        }

        return 'approved';
    }

    /**
     * Kiểm tra nội dung có chứa link, số điện thoại quảng cáo, lặp ký tự/từ,
     * viết IN HOA bất thường hoặc chuỗi ký tự vô nghĩa hay không.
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

        // Lặp cùng 1 từ liên tiếp >= 4 lần (vd: "ngon ngon ngon ngon", "ok ok ok ok")
        if (preg_match('/(?:^|[^\p{L}\p{N}])([\p{L}\p{N}]{2,})(?:[\s,!?.]+\1){3,}(?:$|[^\p{L}\p{N}])/iu', $trimmed)) {
            return true;
        }

        // Nội dung dài >= 4 ký tự nhưng không có bất kỳ chữ cái nào (chỉ số/ký tự đặc biệt vô nghĩa)
        if (mb_strlen($trimmed, 'UTF-8') >= 4 && ! preg_match('/\p{L}/u', $trimmed)) {
            return true;
        }

        // Lạm dụng chữ IN HOA (> 80% khi có ít nhất 20 ký tự chữ cái)
        $totalLetters = preg_match_all('/\p{L}/u', $trimmed);
        if ($totalLetters !== false && $totalLetters >= 20) {
            $upperLetters = preg_match_all('/\p{Lu}/u', $trimmed);
            if ($upperLetters !== false && ($upperLetters / $totalLetters) > 0.8) {
                return true;
            }
        }

        return false;
    }
}
