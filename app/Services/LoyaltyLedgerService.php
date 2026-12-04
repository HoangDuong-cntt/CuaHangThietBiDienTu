<?php

namespace App\Services;

use App\Models\LoyaltyMembership;
use App\Models\LoyaltyPointAllocation;
use App\Models\LoyaltyPointTransaction;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoyaltyLedgerService
{
    public function awardPending(
        User $user,
        int $points,
        string $idempotencyKey,
        ?Order $order = null,
        ?string $reason = null,
        ?\DateTimeInterface $availableAt = null,
    ): LoyaltyPointTransaction {
        if ($points <= 0) {
            throw new \InvalidArgumentException('Points to award must be greater than zero.');
        }

        return DB::transaction(function () use ($user, $points, $idempotencyKey, $order, $reason, $availableAt): LoyaltyPointTransaction {
            $membership = $this->lockedMembership($user);
            $existing = $membership->transactions()->where('idempotency_key', $idempotencyKey)->first();

            if ($existing !== null) {
                return $existing;
            }

            $transaction = $membership->transactions()->create([
                'order_id' => $order?->id,
                'type' => 'earn_pending',
                'bucket' => 'pending',
                'points' => $points,
                'idempotency_key' => $idempotencyKey,
                'reason' => $reason,
                'available_at' => $availableAt ?? now()->addDays(app(LoyaltySettings::class)->all()['pending_days']),
            ]);
            $membership->increment('pending_points', $points);

            return $transaction;
        }, attempts: 3);
    }

    public function lockMembership(User $user): LoyaltyMembership
    {
        return $this->lockedMembership($user);
    }

    /** @return Collection<int, LoyaltyPointTransaction> */
    public function activateDuePoints(int $limit = 100): Collection
    {
        $dueTransactions = LoyaltyPointTransaction::query()
            ->where('type', 'earn_pending')
            ->where('bucket', 'pending')
            ->where('points', '>', 0)
            ->where('available_at', '<=', now())
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get();

        $activated = new Collection;

        foreach ($dueTransactions as $pendingTransaction) {
            $availableTransaction = DB::transaction(function () use ($pendingTransaction): ?LoyaltyPointTransaction {
                $membership = LoyaltyMembership::query()
                    ->lockForUpdate()
                    ->findOrFail($pendingTransaction->loyalty_membership_id);
                $idempotencyKey = 'activate:'.$pendingTransaction->id.':available';

                if ($membership->transactions()->where('idempotency_key', $idempotencyKey)->exists()) {
                    return null;
                }

                $lockedPending = $membership->transactions()
                    ->whereKey($pendingTransaction->id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $points = (int) $lockedPending->points;

                if ($points <= 0 || $membership->pending_points < $points) {
                    return null;
                }

                $membership->transactions()->create([
                    'order_id' => $lockedPending->order_id,
                    'type' => 'activate_pending',
                    'bucket' => 'pending',
                    'points' => -$points,
                    'idempotency_key' => 'activate:'.$pendingTransaction->id.':pending',
                ]);
                $available = $membership->transactions()->create([
                    'order_id' => $lockedPending->order_id,
                    'type' => 'earn',
                    'bucket' => 'available',
                    'points' => $points,
                    'idempotency_key' => $idempotencyKey,
                    'reason' => $lockedPending->reason,
                    'expires_at' => now()->addMonths(app(LoyaltySettings::class)->all()['expiration_months']),
                ]);
                $membership->decrement('pending_points', $points);
                $membership->increment('available_points', $points);

                return $available;
            }, attempts: 3);

            if ($availableTransaction !== null) {
                $activated->push($availableTransaction);
            }
        }

        return $activated;
    }

    public function redeem(
        User $user,
        int $points,
        string $idempotencyKey,
        ?Order $order = null,
    ): LoyaltyPointTransaction {
        if ($points <= 0) {
            throw new \InvalidArgumentException('Points to redeem must be greater than zero.');
        }

        return DB::transaction(function () use ($user, $points, $idempotencyKey, $order): LoyaltyPointTransaction {
            $membership = $this->lockedMembership($user);
            $existing = $membership->transactions()->where('idempotency_key', $idempotencyKey)->first();

            if ($existing !== null) {
                return $existing;
            }

            if ($membership->available_points < $points) {
                throw ValidationException::withMessages([
                    'points' => 'Số điểm khả dụng không đủ cho giao dịch này.',
                ]);
            }

            $credits = $membership->transactions()
                ->where('bucket', 'available')
                ->where('points', '>', 0)
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('expires_at')
                ->orderBy('id')
                ->get();
            $debit = $membership->transactions()->create([
                'order_id' => $order?->id,
                'type' => 'redeem',
                'bucket' => 'available',
                'points' => -$points,
                'idempotency_key' => $idempotencyKey,
            ]);
            $pointsLeft = $points;

            foreach ($credits as $credit) {
                $allocatedPoints = (int) $membership->transactions()
                    ->join('loyalty_point_allocations', 'loyalty_point_allocations.debit_transaction_id', '=', 'loyalty_point_transactions.id')
                    ->where('loyalty_point_allocations.credit_transaction_id', $credit->id)
                    ->sum('loyalty_point_allocations.points');
                $remainingPoints = (int) $credit->points - $allocatedPoints;

                if ($remainingPoints <= 0) {
                    continue;
                }

                $allocation = min($remainingPoints, $pointsLeft);
                LoyaltyPointAllocation::query()->create([
                    'debit_transaction_id' => $debit->id,
                    'credit_transaction_id' => $credit->id,
                    'points' => $allocation,
                ]);
                $pointsLeft -= $allocation;

                if ($pointsLeft === 0) {
                    break;
                }
            }

            if ($pointsLeft > 0) {
                throw ValidationException::withMessages([
                    'points' => 'Sổ điểm không khớp với số dư khả dụng. Vui lòng liên hệ cửa hàng.',
                ]);
            }

            $membership->decrement('available_points', $points);

            return $debit;
        }, attempts: 3);
    }

    public function adjust(User $user, int $points, bool $isCredit, string $reason, User $actor): LoyaltyPointTransaction
    {
        if ($points <= 0) {
            throw new \InvalidArgumentException('Adjustment points must be greater than zero.');
        }

        return DB::transaction(function () use ($user, $points, $isCredit, $reason, $actor): LoyaltyPointTransaction {
            $membership = $this->lockedMembership($user);
            $idempotencyKey = 'manual:'.Str::uuid();

            if ($isCredit) {
                $transaction = $membership->transactions()->create([
                    'created_by' => $actor->getKey(),
                    'type' => 'adjustment',
                    'bucket' => 'available',
                    'points' => $points,
                    'idempotency_key' => $idempotencyKey,
                    'reason' => $reason,
                    'expires_at' => now()->addMonths(app(LoyaltySettings::class)->all()['expiration_months']),
                ]);
                $membership->increment('available_points', $points);

                return $transaction;
            }

            if ($membership->available_points < $points) {
                throw ValidationException::withMessages([
                    'points' => 'Số điểm khả dụng không đủ để trừ.',
                ]);
            }

            $credits = $membership->transactions()
                ->where('bucket', 'available')
                ->where('points', '>', 0)
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('expires_at')
                ->orderBy('id')
                ->get();
            $debit = $membership->transactions()->create([
                'created_by' => $actor->getKey(),
                'type' => 'adjustment',
                'bucket' => 'available',
                'points' => -$points,
                'idempotency_key' => $idempotencyKey,
                'reason' => $reason,
            ]);
            $pointsLeft = $points;

            foreach ($credits as $credit) {
                $allocatedPoints = (int) LoyaltyPointAllocation::query()
                    ->where('credit_transaction_id', $credit->id)
                    ->sum('points');
                $remainingPoints = (int) $credit->points - $allocatedPoints;

                if ($remainingPoints <= 0) {
                    continue;
                }

                $allocation = min($remainingPoints, $pointsLeft);
                LoyaltyPointAllocation::query()->create([
                    'debit_transaction_id' => $debit->id,
                    'credit_transaction_id' => $credit->id,
                    'points' => $allocation,
                ]);
                $pointsLeft -= $allocation;

                if ($pointsLeft === 0) {
                    break;
                }
            }

            if ($pointsLeft > 0) {
                throw ValidationException::withMessages([
                    'points' => 'Sổ điểm không khớp với số dư khả dụng. Vui lòng kiểm tra lại.',
                ]);
            }

            $membership->decrement('available_points', $points);

            return $debit;
        }, attempts: 3);
    }

    public function refundOrderRedemptions(Order $order): int
    {
        return DB::transaction(function () use ($order): int {
            $membership = LoyaltyMembership::query()
                ->where('user_id', $order->user_id)
                ->lockForUpdate()
                ->firstOrFail();
            $redemptions = $membership->transactions()
                ->where('order_id', $order->id)
                ->where('type', 'redeem')
                ->where('points', '<', 0)
                ->with('allocations.creditTransaction')
                ->get();
            $refundedPoints = 0;

            foreach ($redemptions as $redemption) {
                foreach ($redemption->allocations as $allocation) {
                    $idempotencyKey = 'refund:'.$redemption->id.':'.$allocation->credit_transaction_id;

                    if ($membership->transactions()->where('idempotency_key', $idempotencyKey)->exists()) {
                        continue;
                    }

                    $source = $allocation->creditTransaction;
                    $expiresAt = $source->expires_at;

                    if ($expiresAt !== null && $expiresAt->isPast()) {
                        $expiresAt = now()->addMonths(app(LoyaltySettings::class)->all()['expiration_months']);
                    }

                    $membership->transactions()->create([
                        'order_id' => $order->id,
                        'source_transaction_id' => $source->id,
                        'type' => 'refund',
                        'bucket' => 'available',
                        'points' => $allocation->points,
                        'idempotency_key' => $idempotencyKey,
                        'reason' => 'Hoàn điểm đổi cho đơn hàng '.$order->order_code,
                        'expires_at' => $expiresAt,
                    ]);
                    $membership->increment('available_points', $allocation->points);
                    $refundedPoints += (int) $allocation->points;
                }
            }

            return $refundedPoints;
        }, attempts: 3);
    }

    public function expireDuePoints(int $limit = 100): int
    {
        $credits = LoyaltyPointTransaction::query()
            ->where('bucket', 'available')
            ->where('points', '>', 0)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('expires_at')
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get();
        $expiredPoints = 0;

        foreach ($credits as $credit) {
            $expiredPoints += DB::transaction(function () use ($credit): int {
                $membership = LoyaltyMembership::query()
                    ->lockForUpdate()
                    ->findOrFail($credit->loyalty_membership_id);
                $idempotencyKey = 'expire:'.$credit->id;

                if ($membership->transactions()->where('idempotency_key', $idempotencyKey)->exists()) {
                    return 0;
                }

                $allocatedPoints = (int) LoyaltyPointAllocation::query()
                    ->where('credit_transaction_id', $credit->id)
                    ->sum('points');
                $pointsToExpire = max(0, (int) $credit->points - $allocatedPoints);

                if ($membership->available_points < $pointsToExpire) {
                    throw ValidationException::withMessages([
                        'points' => 'Sổ điểm không khớp với số dư khi hết hạn điểm.',
                    ]);
                }

                $expiration = $membership->transactions()->create([
                    'type' => 'expire',
                    'bucket' => 'available',
                    'points' => -$pointsToExpire,
                    'idempotency_key' => $idempotencyKey,
                    'source_transaction_id' => $credit->id,
                    'reason' => 'Điểm đã hết hạn.',
                ]);

                if ($pointsToExpire > 0) {
                    LoyaltyPointAllocation::query()->create([
                        'debit_transaction_id' => $expiration->id,
                        'credit_transaction_id' => $credit->id,
                        'points' => $pointsToExpire,
                    ]);
                    $membership->decrement('available_points', $pointsToExpire);
                }

                return $pointsToExpire;
            }, attempts: 3);
        }

        return $expiredPoints;
    }

    private function lockedMembership(User $user): LoyaltyMembership
    {
        $user->loyaltyMembership()->firstOrCreate([], [
            'available_points' => 0,
            'pending_points' => 0,
        ]);

        return LoyaltyMembership::query()
            ->where('user_id', $user->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }
}
