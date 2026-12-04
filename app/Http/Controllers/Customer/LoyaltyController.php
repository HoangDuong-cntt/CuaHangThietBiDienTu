<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyMembership;
use App\Models\User;
use App\Services\LoyaltySettings;
use App\Services\OrderLoyaltyService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoyaltyController extends Controller
{
    public function __construct(
        private readonly OrderLoyaltyService $orderLoyaltyService,
        private readonly LoyaltySettings $loyaltySettings,
    ) {}

    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        /** @var LoyaltyMembership $membership */
        $membership = $user->loyaltyMembership()->firstOrCreate([], [
            'available_points' => 0,
            'pending_points' => 0,
        ]);
        $spendVnd = $this->orderLoyaltyService->spendFor($user);
        $currentTier = $this->orderLoyaltyService->currentTier($user);
        $rules = $this->loyaltySettings->all();
        $tiers = collect($rules['tiers'])->sortBy('threshold_vnd')->values();
        $nextTier = $tiers->first(fn (array $tier): bool => $tier['threshold_vnd'] > $spendVnd);
        $expiringCredits = $membership->transactions()
            ->where('bucket', 'available')
            ->where('points', '>', 0)
            ->whereBetween('expires_at', [now(), now()->addDays(30)])
            ->withSum('debits', 'points')
            ->get();
        $pointsExpiringSoon = $expiringCredits->sum(
            fn ($credit): int => max(0, (int) $credit->points - (int) ($credit->debits_sum_points ?? 0)),
        );
        $transactions = $membership->transactions()
            ->with(['order', 'sourceTransaction'])
            ->latest()
            ->paginate(15);

        return view('customer.loyalty', [
            'user' => $user,
            'membership' => $membership,
            'currentTier' => $currentTier,
            'nextTier' => $nextTier,
            'spendVnd' => $spendVnd,
            'spendToNextTier' => $nextTier === null ? 0 : max(0, (int) $nextTier['threshold_vnd'] - $spendVnd),
            'pointsExpiringSoon' => $pointsExpiringSoon,
            'transactions' => $transactions,
            'loyaltyRules' => $rules,
        ]);
    }
}
