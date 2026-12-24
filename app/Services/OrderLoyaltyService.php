<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Carbon;

class OrderLoyaltyService
{
    public function __construct(
        private readonly LoyaltyPointCalculator $calculator,
        private readonly LoyaltyLedgerService $ledgerService,
        private readonly LoyaltySettings $settings,
    ) {}

    public function awardCompletedOrder(Order $order): int
    {
        if ($order->user === null) {
            return 0;
        }

        $completedAt = $order->completed_at ?? now();
        $eligibleAmountVnd = $this->eligibleAmountVnd($order);
        $rollingSpendVnd = $this->rollingSpendVnd($order->user, $completedAt);
        $rules = $this->settings->all();
        $tiers = $rules['tiers'];
        $tier = $this->calculator->tierForSpend($rollingSpendVnd, $tiers);
        $points = $this->calculator->earnedPoints(
            $eligibleAmountVnd,
            (int) $tier['multiplier_basis_points'],
            $rules['vnd_per_point'],
        );

        if ($points === 0) {
            return 0;
        }

        $this->ledgerService->awardAvailable(
            $order->user,
            $points,
            'order:'.$order->id.':earn',
            $order,
            'Tích điểm đơn '.$order->order_code.' · hạng '.$tier['name'],
        );

        return $points;
    }

    public function estimatePointsForOrder(Order $order): int
    {
        if ($order->status === 'cancelled' || $order->user === null) {
            return 0;
        }

        $eligibleAmountVnd = $this->eligibleAmountVnd($order);
        $rollingSpendVnd = $this->rollingSpendVnd($order->user, $order->created_at ?? now());
        $rules = $this->settings->all();
        $tier = $this->calculator->tierForSpend($rollingSpendVnd, $rules['tiers']);

        return $this->calculator->earnedPoints(
            $eligibleAmountVnd,
            (int) $tier['multiplier_basis_points'],
            $rules['vnd_per_point'],
        );
    }

    /**
     * @return array{name: string, threshold_vnd: int, multiplier_basis_points: int}
     */
    public function currentTier(User $user, ?\DateTimeInterface $asOf = null): array
    {
        $tiers = $this->settings->all()['tiers'];

        return $this->calculator->tierForSpend(
            $this->rollingSpendVnd($user, $asOf ?? now()),
            $tiers,
        );
    }

    public function multiplierFor(?User $user): int
    {
        $tier = $user === null
            ? $this->calculator->tierForSpend(0, $this->settings->all()['tiers'])
            : $this->currentTier($user);

        return (int) $tier['multiplier_basis_points'];
    }

    public function spendFor(User $user, ?\DateTimeInterface $asOf = null): int
    {
        return $this->rollingSpendVnd($user, $asOf ?? now());
    }

    private function eligibleAmountVnd(Order $order): int
    {
        return max(
            0,
            $this->toVnd((string) $order->subtotal)
                - $this->toVnd((string) $order->discount_amount)
                - $this->toVnd((string) $order->loyalty_discount_amount),
        );
    }

    private function rollingSpendVnd(User $user, \DateTimeInterface $asOf): int
    {
        $asOf = Carbon::instance($asOf);
        $cutoff = $asOf->copy()->subMonths(12);
        $netSpend = $user->orders()
            ->where('status', 'completed')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$cutoff, $asOf])
            ->selectRaw('COALESCE(SUM(CASE WHEN subtotal - discount_amount - loyalty_discount_amount > 0 THEN subtotal - discount_amount - loyalty_discount_amount ELSE 0 END), 0) AS net_spend')
            ->value('net_spend');

        return $this->toVnd((string) $netSpend);
    }

    private function toVnd(string $amount): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
            throw new \UnexpectedValueException('Order loyalty amount must be a non-negative decimal amount.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return (int) $whole + ((int) str_pad(substr($fraction, 0, 2), 2, '0') >= 50 ? 1 : 0);
    }
}
