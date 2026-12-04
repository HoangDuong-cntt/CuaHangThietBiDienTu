<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyMembership;
use App\Models\LoyaltyPointTransaction;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\LoyaltyLedgerService;
use App\Services\LoyaltySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoyaltyManagementController extends Controller
{
    public function __construct(
        private readonly LoyaltySettings $loyaltySettings,
        private readonly LoyaltyLedgerService $ledgerService,
    ) {}

    public function rules(): View
    {
        return view('admin.loyalty.rules', [
            'rules' => $this->loyaltySettings->all(),
        ]);
    }

    public function updateRules(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'vnd_per_point' => ['required', 'integer', 'min:1'],
            'point_value_vnd' => ['required', 'integer', 'min:1'],
            'maximum_redemption_percent' => ['required', 'integer', 'between:0,100'],
            'pending_days' => ['required', 'integer', 'min:0', 'max:365'],
            'expiration_months' => ['required', 'integer', 'min:1', 'max:120'],
            'tiers' => ['required', 'array', 'min:1', 'max:10'],
            'tiers.*.name' => ['required', 'string', 'max:50', 'distinct'],
            'tiers.*.threshold_vnd' => ['required', 'integer', 'min:0', 'distinct'],
            'tiers.*.multiplier' => ['required', 'numeric', 'min:0.1', 'max:10'],
        ]);
        $tiers = [];

        foreach ($validated['tiers'] as $tier) {
            $tiers[] = [
                'name' => trim($tier['name']),
                'threshold_vnd' => (int) $tier['threshold_vnd'],
                'multiplier_basis_points' => (int) round((float) $tier['multiplier'] * 10000),
            ];
        }

        if (! collect($tiers)->contains('threshold_vnd', 0)) {
            throw ValidationException::withMessages([
                'tiers' => 'Cần có một hạng bắt đầu từ 0 ₫.',
            ]);
        }

        usort($tiers, static fn (array $left, array $right): int => $left['threshold_vnd'] <=> $right['threshold_vnd']);

        $rules = [
            'vnd_per_point' => (int) $validated['vnd_per_point'],
            'point_value_vnd' => (int) $validated['point_value_vnd'],
            'maximum_redemption_percent' => (int) $validated['maximum_redemption_percent'],
            'pending_days' => (int) $validated['pending_days'],
            'expiration_months' => (int) $validated['expiration_months'],
            'tiers' => $tiers,
        ];

        StoreSetting::setMany([
            'loyalty_rules' => json_encode($rules, JSON_THROW_ON_ERROR),
        ]);

        return back()->with('success', 'Đã cập nhật cấu hình hội viên tích điểm.');
    }

    public function members(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $members = LoyaltyMembership::query()
            ->with('user')
            ->withCount('transactions')
            ->when($validated['search'] ?? null, function ($query, string $search): void {
                $query->whereHas('user', function ($userQuery) use ($search): void {
                    $userQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.loyalty.members', [
            'members' => $members,
        ]);
    }

    public function showMember(User $user): View
    {
        $membership = $user->loyaltyMembership()->firstOrCreate([], [
            'available_points' => 0,
            'pending_points' => 0,
        ]);
        $transactions = $membership->transactions()
            ->with(['order', 'createdBy', 'sourceTransaction'])
            ->latest()
            ->paginate(30);

        return view('admin.loyalty.member', [
            'member' => $user,
            'membership' => $membership,
            'transactions' => $transactions,
        ]);
    }

    public function adjust(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403, 'Chỉ Admin được điều chỉnh điểm hội viên.');

        $validated = $request->validate([
            'direction' => ['required', 'in:add,subtract'],
            'points' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $this->ledgerService->adjust(
            $user,
            (int) $validated['points'],
            $validated['direction'] === 'add',
            trim($validated['reason']),
            $request->user(),
        );

        return redirect()
            ->route('admin.loyalty.members.show', $user)
            ->with('success', 'Đã ghi điều chỉnh vào sổ điểm hội viên.');
    }

    public function report(): View
    {
        $issuedPoints = (int) LoyaltyPointTransaction::query()
            ->where('points', '>', 0)
            ->whereIn('type', ['earn_pending', 'adjustment'])
            ->sum('points');
        $usedPoints = max(0, -(int) LoyaltyPointTransaction::query()
            ->where('type', 'redeem')
            ->sum('points'));
        $expiredPoints = max(0, -(int) LoyaltyPointTransaction::query()
            ->where('type', 'expire')
            ->sum('points'));
        $outstandingPoints = (int) LoyaltyMembership::query()->sum(DB::raw('available_points + pending_points'));

        return view('admin.loyalty.report', [
            'memberCount' => LoyaltyMembership::query()->count(),
            'issuedPoints' => $issuedPoints,
            'usedPoints' => $usedPoints,
            'expiredPoints' => $expiredPoints,
            'outstandingPoints' => $outstandingPoints,
        ]);
    }
}
