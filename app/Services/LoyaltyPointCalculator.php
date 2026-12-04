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
