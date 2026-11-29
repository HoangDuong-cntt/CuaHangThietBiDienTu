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
     * Kiểm tra xem chuỗi văn bản có chứa từ ngữ phản cảm không.
     */
    public function containsBadWords(?string $text): bool
    {
        if (empty($text)) {
            return false;
        }

        $normalized = mb_strtolower($text, 'UTF-8');

        foreach ($this->badWords as $word) {
            $escaped = preg_quote($word, '/');
            // Tìm kiếm dạng word boundary hoặc xuất hiện trong chuỗi
            if (preg_match('/(^|[^\p{L}\p{N}])'.$escaped.'([^\p{L}\p{N}]|$)/iu', $normalized)) {
                return true;
            }
        }

        return false;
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

        $found = [];
        $normalized = mb_strtolower($text, 'UTF-8');

        foreach ($this->badWords as $word) {
            $escaped = preg_quote($word, '/');
            if (preg_match('/(^|[^\p{L}\p{N}])'.$escaped.'([^\p{L}\p{N}]|$)/iu', $normalized)) {
                $found[] = $word;
            }
        }

        return array_values(array_unique($found));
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
