<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeMoneyInputsMiddleware
{
    /**
     * Các tên trường biểu diễn số tiền VNĐ có thể được người dùng nhập dạng 100.000.
     *
     * @var array<int, string>
     */
    private const MONEY_FIELD_KEYS = [
        'base_price',
        'sale_price',
        'price',
        'selling_price',
        'cost_price',
        'compare_at_price',
        'min_order_amount',
        'max_discount_amount',
        'discount_amount',
        'shipping_fee',
        'unit_price',
        'unit_cost',
        'refund_amount',
        'labor_amount',
        'parts_amount',
        'freeship_min_subtotal',
        'freeship_discount_amount',
        'extra_kg_fee',
        'standard',
        'express',
        'same_day',
        'vnd_per_point',
        'point_value_vnd',
        'threshold_vnd',
        'max_trade_in_price',
        'max_bonus_amount',
        'rounding_step',
        'min_device_price',
        'default_max_bonus_amount',
        'final_device_price',
        'final_bonus',
        'discount_value',
        'default_discount_value',
        'adjust_value',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            $input = $request->all();
            $normalized = $this->normalizeRecursive($input);

            if ($normalized !== $input) {
                $request->merge($normalized);
            }
        }

        return $next($request);
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function normalizeRecursive(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->normalizeRecursive($value);

                continue;
            }

            if (is_string($key) && in_array($key, self::MONEY_FIELD_KEYS, true) && is_string($value)) {
                $trimmed = trim($value);
                if (preg_match('/^-?\d{1,3}(?:\.\d{3})+$/', $trimmed) === 1) {
                    $data[$key] = str_replace('.', '', $trimmed);
                }
            }
        }

        return $data;
    }
}
