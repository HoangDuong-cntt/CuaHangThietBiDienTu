<?php

namespace Tests\Unit;

use App\Services\LoyaltyPointCalculator;
use PHPUnit\Framework\TestCase;

class LoyaltyPointCalculatorTest extends TestCase
{
    public function test_it_rounds_earned_points_down_after_applying_the_tier_multiplier(): void
    {
        $calculator = new LoyaltyPointCalculator;

        $this->assertSame(1, $calculator->earnedPoints(10000, 10000, 10000));
        $this->assertSame(1, $calculator->earnedPoints(9999, 12000, 10000));
        $this->assertSame(3, $calculator->earnedPoints(20000, 15000, 10000));
        $this->assertSame(14, $calculator->earnedPoints(70000, 20000, 10000));
    }

    public function test_maximum_redemption_is_limited_by_both_balance_and_ten_percent_of_items(): void
    {
        $calculator = new LoyaltyPointCalculator;

        $this->assertSame(50, $calculator->maximumRedeemablePoints(50000, 500, 10, 100));
        $this->assertSame(35, $calculator->maximumRedeemablePoints(50000, 35, 10, 100));
        $this->assertSame(0, $calculator->maximumRedeemablePoints(999, 500, 10, 100));
    }

    public function test_maximum_redemption_for_items_calculates_ten_percent_per_item_and_sums_them(): void
    {
        $calculator = new LoyaltyPointCalculator;

        // Each 19,500 VND item allows 19 points (1,900 VND). Two items sum to 38 points, not 39.
        $this->assertSame(38, $calculator->maximumRedeemablePointsForItems([19500, 19500], 500, 10, 100));
        $this->assertSame(25, $calculator->maximumRedeemablePointsForItems([19500, 19500], 25, 10, 100));
        $this->assertSame(10800, $calculator->maximumRedeemablePointsForItems([10000000, 2000000], 50000, 10, 100, 1200000));
        $this->assertSame(0, $calculator->maximumRedeemablePointsForItems([1000000], 500, 10, 100, 1000000));
    }

    public function test_allocate_points_across_items_respects_per_item_caps_and_sums_exactly(): void
    {
        $calculator = new LoyaltyPointCalculator;

        $allocated = $calculator->allocatePointsAcrossItems([1000000, 2000000], 1500, 10, 100);
        $this->assertSame([500, 1000], $allocated);

        $allocatedOdd = $calculator->allocatePointsAcrossItems([19500, 19500], 38, 10, 100);
        $this->assertSame([19, 19], $allocatedOdd);
    }

    public function test_point_discount_is_calculated_in_integer_vietnamese_dong(): void
    {
        $this->assertSame(12300, (new LoyaltyPointCalculator)->discountForPoints(123, 100));
    }

    public function test_tier_is_selected_from_the_rolling_spend_thresholds(): void
    {
        $tiers = [
            ['name' => 'Member', 'threshold_vnd' => 0, 'multiplier_basis_points' => 10000],
            ['name' => 'Silver', 'threshold_vnd' => 10000000, 'multiplier_basis_points' => 12000],
            ['name' => 'Gold', 'threshold_vnd' => 30000000, 'multiplier_basis_points' => 15000],
            ['name' => 'Diamond', 'threshold_vnd' => 70000000, 'multiplier_basis_points' => 20000],
        ];

        $this->assertSame('Silver', (new LoyaltyPointCalculator)->tierForSpend(10000000, $tiers)['name']);
        $this->assertSame('Gold', (new LoyaltyPointCalculator)->tierForSpend(30000000, $tiers)['name']);
    }
}
