<?php

namespace App\Services;

class ReviewBadWordsFilter
{
    /**
     * Danh sách từ khóa nhạy cảm / xúc phạm / phản cảm cần chặn.
     *
     * @var list<string>
     */
    protected array $badWords = [
        'lừa đảo',
        'lua dao',
        'gian lận',
        'gian lan',
        'đồ lừa',
        'do lua',
        'cặc',
        'cac',
        'lồn',
        'lon',
        'đụ',
        'du ma',
        'địt',
        'dit me',
        'buồi',
        'buoi',
        'chó đẻ',
        'cho de',
        'súc sinh',
        'suc sinh',
        'đĩ',
        'con đĩ',
        'mẹ mày',
        'me may',
        'fuck',
        'fucker',
        'shit',
        'bitch',
        'asshole',
        'scam',
        'scammer',
    ];

    /**
     * Kiểm tra xem chuỗi văn bản có chứa từ ngữ phản cảm không (kể cả cố tình chèn ký tự phân cách để lách lọc).
     */
    public function containsBadWords(?string $text): bool
    {
        return $this->findBadWords($text) !== [];
    }

    /**
     * Trả về danh sách các từ ngữ vi phạm tìm thấy trong văn bản.
     *
     * @return list<string>
     */
    public function findBadWords(?string $text): array
    {
        if (empty($text)) {
            return [];
        }

        $variants = $this->normalizedVariants($text);
        $found = [];

        foreach ($this->badWords as $word) {
            $escaped = preg_quote($word, '/');
            $pattern = '/(^|[^\p{L}\p{N}])'.$escaped.'([^\p{L}\p{N}]|$)/iu';

            foreach ($variants as $variant) {
                if (preg_match($pattern, $variant)) {
                    $found[] = $word;
                    break;
                }
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * Tạo các biến thể chuỗi chuẩn hóa để bắt cả trường hợp lách lọc như "l.ừ.a đ.ả.o", "s-c-a-m", "s c a m".
     *
     * @return list<string>
     */
    protected function normalizedVariants(string $text): array
    {
        $lower = mb_strtolower($text, 'UTF-8');
        // Gỡ các ký tự chèn giữa chữ (., -, _, *, ~, |, /)
        $strippedPunctuation = preg_replace('/(?<=\p{L})[.\-_*~|\/]+(?=\p{L})/u', '', $lower) ?? $lower;
        // Gộp chuỗi các chữ cái đơn lẻ cách nhau bằng khoảng trắng (vd: "s c a m" -> "scam")
        $collapsedSpacedLetters = preg_replace_callback(
            '/(?:^|(?<=\s))(\p{L}(?:\s+\p{L}){2,})(?=\s|$)/u',
            static fn (array $matches): string => preg_replace('/\s+/u', '', $matches[1]) ?? $matches[1],
            $strippedPunctuation,
        ) ?? $strippedPunctuation;

        return array_values(array_unique([$lower, $strippedPunctuation, $collapsedSpacedLetters]));
    }

    /**
     * Làm mờ các từ ngữ nhạy cảm bằng ký tự *
     */
    public function maskBadWords(?string $text): string
    {
        if (empty($text)) {
            return '';
        }

        $result = $text;
        foreach ($this->badWords as $word) {
            $escaped = preg_quote($word, '/');
            $result = preg_replace_callback(
                '/(^|[^\p{L}\p{N}])('.$escaped.')([^\p{L}\p{N}]|$)/iu',
                function ($matches) {
                    $prefix = $matches[1];
                    $matchWord = $matches[2];
                    $suffix = $matches[3];
                    $replacement = str_repeat('*', mb_strlen($matchWord, 'UTF-8'));

                    return $prefix.$replacement.$suffix;
                },
                $result
            );
        }

        return $result;
    }
}
