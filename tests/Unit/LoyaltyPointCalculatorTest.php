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
