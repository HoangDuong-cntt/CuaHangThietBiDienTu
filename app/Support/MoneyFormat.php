<?php

namespace App\Support;

class MoneyFormat
{
    /**
     * Chuẩn hóa giá trị tiền VNĐ sang chuỗi phân cách dấu chấm hàng nghìn (vd: 100000 -> "100.000") để hiển thị trong input.
     */
    public static function input(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return '';
            }

            if (preg_match('/^-?\d{1,3}(?:\.\d{3})+$/', $trimmed) === 1) {
                $trimmed = str_replace('.', '', $trimmed);
            }

            if (! is_numeric($trimmed)) {
                return $value;
            }

            $value = (float) $trimmed;
        } elseif (is_numeric($value)) {
            $value = (float) $value;
        } else {
            return '';
        }

        return number_format((int) round($value), 0, ',', '.');
    }
}
