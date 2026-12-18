<?php

namespace App\Services;

class LoyaltyPointCalculator
{
    public function earnedPoints(int $eligibleAmountVnd, int $multiplierBasisPoints, int $vndPerPoint): int
    {
        $this->assertNonNegative($eligibleAmountVnd, 'Eligible amount');
        $this->assertNonNegative($multiplierBasisPoints, 'Multiplier');
        $this->assertPositive($vndPerPoint, 'VND per point');

        $denominator = 10000 * $vndPerPoint;
        $wholeUnits = intdiv($eligibleAmountVnd, $denominator);
        $remainder = $eligibleAmountVnd % $denominator;

        return ($wholeUnits * $multiplierBasisPoints) + intdiv($remainder * $multiplierBasisPoints, $denominator);
    }

    public function maximumRedeemablePoints(
        int $eligibleAmountVnd,
        int $availablePoints,
        int $maximumRedemptionPercent,
        int $pointValueVnd,
    ): int {
        $this->assertNonNegative($eligibleAmountVnd, 'Eligible amount');
        $this->assertNonNegative($availablePoints, 'Available points');
        $this->assertPositive($pointValueVnd, 'Point value');

        if ($maximumRedemptionPercent < 0 || $maximumRedemptionPercent > 100) {
            throw new \InvalidArgumentException('Maximum redemption percent must be between 0 and 100.');
        }

        $pointsByOrderCap = intdiv($eligibleAmountVnd * $maximumRedemptionPercent, 100 * $pointValueVnd);

        return min($availablePoints, $pointsByOrderCap);
    }

    /**
     * Calculate the maximum redeemable points by applying the percentage cap per item and summing.
     *
     * @param  array<int|string, int>  $itemAmountsVnd
     */
    public function maximumRedeemablePointsForItems(
        array $itemAmountsVnd,
        int $availablePoints,
        int $maximumRedemptionPercent,
        int $pointValueVnd,
        int $orderDiscountVnd = 0,
    ): int {
        $this->assertNonNegative($availablePoints, 'Available points');
        $itemCaps = $this->perItemRedemptionCaps(
            $itemAmountsVnd,
            $maximumRedemptionPercent,
            $pointValueVnd,
            $orderDiscountVnd,
        );

        return min($availablePoints, array_sum($itemCaps));
    }

    /**
     * Allocate redeemed order points across individual items within each item's cap.
     *
     * @param  array<int|string, int>  $itemAmountsVnd
     * @return array<int|string, int>
     */
    public function allocatePointsAcrossItems(
        array $itemAmountsVnd,
        int $pointsToUse,
        int $maximumRedemptionPercent,
        int $pointValueVnd,
        int $orderDiscountVnd = 0,
    ): array {
        $this->assertNonNegative($pointsToUse, 'Points to use');
        $itemCaps = $this->perItemRedemptionCaps(
            $itemAmountsVnd,
            $maximumRedemptionPercent,
            $pointValueVnd,
            $orderDiscountVnd,
        );
        $totalCap = array_sum($itemCaps);

        if ($pointsToUse > $totalCap) {
            throw new \InvalidArgumentException('Points to use exceed the sum of per-item redemption caps.');
        }

        $allocated = [];
        foreach (array_keys($itemAmountsVnd) as $key) {
            $allocated[$key] = 0;
        }

        if ($pointsToUse === 0 || $totalCap === 0) {
            return $allocated;
        }

        $remainders = [];
        foreach ($itemCaps as $key => $cap) {
            $numerator = $pointsToUse * $cap;
            $allocated[$key] = min($cap, intdiv($numerator, $totalCap));
            $remainders[$key] = $numerator % $totalCap;
        }

        $leftover = $pointsToUse - array_sum($allocated);
        if ($leftover > 0) {
            $keys = array_keys($itemCaps);
            usort($keys, static fn (int|string $a, int|string $b): int => $remainders[$b] <=> $remainders[$a]);

            foreach ($keys as $key) {
                if ($leftover === 0) {
                    break;
                }

                if ($allocated[$key] < $itemCaps[$key]) {
                    $allocated[$key]++;
                    $leftover--;
                }
            }
        }

        return $allocated;
    }

    /**
     * @param  array<int|string, int>  $itemAmountsVnd
     * @return array<int|string, int>
     */
    private function perItemRedemptionCaps(
        array $itemAmountsVnd,
        int $maximumRedemptionPercent,
        int $pointValueVnd,
        int $orderDiscountVnd,
    ): array {
        $this->assertPositive($pointValueVnd, 'Point value');
        $this->assertNonNegative($orderDiscountVnd, 'Order discount');

        if ($maximumRedemptionPercent < 0 || $maximumRedemptionPercent > 100) {
            throw new \InvalidArgumentException('Maximum redemption percent must be between 0 and 100.');
        }

        foreach ($itemAmountsVnd as $amount) {
            $this->assertNonNegative($amount, 'Item amount');
        }

        $totalGrossVnd = array_sum($itemAmountsVnd);
        $caps = [];

        if ($totalGrossVnd <= 0 || $orderDiscountVnd >= $totalGrossVnd) {
            foreach (array_keys($itemAmountsVnd) as $key) {
                $caps[$key] = 0;
            }

            return $caps;
        }

        $distributedDiscount = [];
        $discountRemainders = [];
        $effectiveDiscount = min($orderDiscountVnd, $totalGrossVnd);

        foreach ($itemAmountsVnd as $key => $amount) {
            if ($effectiveDiscount === 0) {
                $distributedDiscount[$key] = 0;
                $discountRemainders[$key] = 0;
            } else {
                $numerator = $amount * $effectiveDiscount;
                $distributedDiscount[$key] = intdiv($numerator, $totalGrossVnd);
                $discountRemainders[$key] = $numerator % $totalGrossVnd;
            }
        }

        $discountLeftover = $effectiveDiscount - array_sum($distributedDiscount);
        if ($discountLeftover > 0) {
            $keys = array_keys($itemAmountsVnd);
            usort($keys, static fn (int|string $a, int|string $b): int => $discountRemainders[$b] <=> $discountRemainders[$a]);

            foreach ($keys as $key) {
                if ($discountLeftover === 0) {
                    break;
                }

                if ($distributedDiscount[$key] < $itemAmountsVnd[$key]) {
                    $distributedDiscount[$key]++;
                    $discountLeftover--;
                }
            }
        }

        foreach ($itemAmountsVnd as $key => $amount) {
            $netItemVnd = max(0, $amount - $distributedDiscount[$key]);
            $caps[$key] = intdiv($netItemVnd * $maximumRedemptionPercent, 100 * $pointValueVnd);
        }

        return $caps;
    }

    public function discountForPoints(int $points, int $pointValueVnd): int
    {
        $this->assertNonNegative($points, 'Points');
        $this->assertPositive($pointValueVnd, 'Point value');

        return $points * $pointValueVnd;
    }

    /**
     * @param  array<int, array{name: string, threshold_vnd: int, multiplier_basis_points: int}>  $tiers
     * @return array{name: string, threshold_vnd: int, multiplier_basis_points: int}
     */
    public function tierForSpend(int $spendVnd, array $tiers): array
    {
        $this->assertNonNegative($spendVnd, 'Spend');
        usort($tiers, static fn (array $left, array $right): int => $right['threshold_vnd'] <=> $left['threshold_vnd']);

        foreach ($tiers as $tier) {
            if ($spendVnd >= $tier['threshold_vnd']) {
                return $tier;
            }
        }

        throw new \InvalidArgumentException('At least one loyalty tier must start at zero VND.');
    }

    private function assertNonNegative(int $value, string $name): void
    {
        if ($value < 0) {
            throw new \InvalidArgumentException("{$name} cannot be negative.");
        }
    }

    private function assertPositive(int $value, string $name): void
    {
        if ($value <= 0) {
            throw new \InvalidArgumentException("{$name} must be greater than zero.");
        }
    }
}
