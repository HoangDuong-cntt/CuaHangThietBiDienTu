<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\ProductVariant;
use App\Models\TradeInRequest;
use App\Models\UsedDeviceUnit;
use App\Services\TradeInPricingService;
use App\Services\TradeInWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class TradeInRequestController extends Controller
{
    public function __construct(
        protected TradeInWorkflowService $workflowService,
        protected TradeInPricingService $pricingService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $branchId = trim((string) $request->query('branch_id', ''));

        $query = TradeInRequest::query()
            ->with(['tradeInDevice', 'targetProduct:id,name', 'branch:id,name', 'issuedCoupon:id,code,discount_value'])
            ->latest('id');

        if ($search !== '') {
            $query->where(static function ($q) use ($search): void {
                $q->where('request_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('custom_device_name', 'like', "%{$search}%");
            });
        }

        if ($status !== '' && array_key_exists($status, TradeInRequest::STATUS_LABELS)) {
            $query->where('status', $status);
        }

        if ($branchId !== '' && is_numeric($branchId)) {
            $query->where('branch_id', (int) $branchId);
        }

        $requests = $query->paginate(20)->withQueryString();
        $branches = Branch::query()->orderBy('name')->get(['id', 'name']);

        $stats = [
            'total' => TradeInRequest::query()->count(),
            'pending' => TradeInRequest::query()->where('status', TradeInRequest::STATUS_PENDING)->count(),
            'scheduled' => TradeInRequest::query()->where('status', TradeInRequest::STATUS_SCHEDULED)->count(),
            'completed' => TradeInRequest::query()->where('status', TradeInRequest::STATUS_COMPLETED)->count(),
        ];

        return view('admin.trade-in.requests', [
            'requests' => $requests,
            'branches' => $branches,
            'stats' => $stats,
            'search' => $search,
            'status' => $status,
            'branchId' => $branchId,
            'statusLabels' => TradeInRequest::STATUS_LABELS,
        ]);
    }

    public function show(TradeInRequest $tradeInRequest): View
    {
        $tradeInRequest->load([
            'user:id,name,email,phone',
            'tradeInDevice.category',
            'tradeInDevice.brand',
            'targetProduct:id,name,slug,base_price,sale_price',
            'branch',
            'issuedCoupon',
            'inspector:id,name',
            'histories.actor:id,name',
        ]);

        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $profiles = $this->pricingService->conditionProfiles();
        $savedProfile = (string) ($tradeInRequest->condition_answers['profile'] ?? '');
        $profileKey = array_key_exists($savedProfile, $profiles)
            ? $savedProfile
            : $this->pricingService->resolveProfile($tradeInRequest->tradeInDevice?->category?->slug);

        $importedLikeNewUnit = UsedDeviceUnit::query()
            ->where('trade_in_request_id', $tradeInRequest->id)
            ->first();

        $likeNewVariants = $tradeInRequest->status === TradeInRequest::STATUS_COMPLETED && $importedLikeNewUnit === null
            ? ProductVariant::query()->with('product:id,name,base_price')->where('is_active', true)->orderBy('product_id')->get()
            : collect();

        return view('admin.trade-in.show', [
            'tradeInRequest' => $tradeInRequest,
            'branches' => $branches,
            'statusLabels' => TradeInRequest::STATUS_LABELS,
            'appointmentSlots' => TradeInRequest::APPOINTMENT_SLOTS,
            'conditionProfile' => $profiles[$profileKey],
            'importedLikeNewUnit' => $importedLikeNewUnit,
            'likeNewVariants' => $likeNewVariants,
            'likeNewOrigins' => UsedDeviceUnit::ORIGIN_MARKETS,
        ]);
    }

    public function update(Request $request, TradeInRequest $tradeInRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(TradeInRequest::STATUS_LABELS))],
            'final_device_price' => ['nullable', 'numeric', 'min:0', 'max:500000000'],
            'final_bonus' => ['nullable', 'numeric', 'min:0', 'max:50000000'],
            'settlement_method' => ['nullable', Rule::in([
                TradeInRequest::SETTLEMENT_VOUCHER,
                TradeInRequest::SETTLEMENT_STORE_CREDIT,
            ])],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'appointment_date' => ['nullable', 'date'],
            'appointment_slot' => ['nullable', 'string', 'max:40'],
            'inspection_note' => ['nullable', 'string', 'max:2000'],
            'history_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->workflowService->updateByAdmin($tradeInRequest, $validated, $request->user());
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.trade-in.requests.show', $tradeInRequest)
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $msg = "Đã cập nhật phiếu [{$updated->request_code}] ({$updated->statusLabel()}).";
        if ($updated->issuedCoupon !== null && $updated->status === TradeInRequest::STATUS_COMPLETED) {
            $msg .= " Mã Voucher cấp cho khách: {$updated->issuedCoupon->code}.";
        }

        return redirect()->route('admin.trade-in.requests.show', $updated)
            ->with('success', $msg);
    }
}
