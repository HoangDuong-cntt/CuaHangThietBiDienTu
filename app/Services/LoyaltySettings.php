<?php

namespace App\Services;

use App\Models\StoreSetting;

class LoyaltySettings
{
    /**
     * @return array{
     *     vnd_per_point: int,
     *     point_value_vnd: int,
     *     maximum_redemption_percent: int,
     *     pending_days: int,
     *     expiration_months: int,
     *     tiers: array<int, array{name: string, threshold_vnd: int, multiplier_basis_points: int}>
     * }
     */
    public function all(): array
    {
        $defaults = config('store.loyalty', []);
        $rawRules = StoreSetting::getValue('loyalty_rules');
        $storedRules = is_string($rawRules) ? json_decode($rawRules, true) : null;

        if (! is_array($storedRules)) {
            $storedRules = [];
        }

        $rules = array_replace($defaults, array_intersect_key($storedRules, $defaults));
        $rules['tiers'] = is_array($storedRules['tiers'] ?? null)
            ? array_values($storedRules['tiers'])
            : $defaults['tiers'];

        return $rules;
    }
}
