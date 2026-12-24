<?php

namespace App\Http\Controllers;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Branch;
use App\Models\Device;
use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\OrderStatusHistory;
use App\Models\StoreSetting;
use App\Services\AtomicStockService;
use App\Services\CampaignStockService;
use App\Services\DeviceRegistrationService;
use App\Services\LoyaltyLedgerService;
use App\Services\OrderInventoryReservationService;
use App\Services\OrderLoyaltyService;
use App\Services\OrderPaymentMethodService;
use App\Services\OrderReturnService;
use App\Support\OrderStatusFlow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->with(['items.variant.product', 'statusHistories'])
            ->where('user_id', $request->user()->getKey())
            ->latest()
            ->paginate(10);

        return view('store.orders.index', ['orders' => $orders]);
    }

    public function show(
        Request $request,
        string $orderCode,
        OrderLoyaltyService $orderLoyaltyService,
        OrderPaymentMethodService $orderPaymentMethodService,
        OrderReturnService $orderReturnService,
    ): View {
        $order = Order::query()
            ->with(['branch', 'pickupBranch', 'items.variant.product', 'items.review', 'items.devices', 'statusHistories', 'loyaltyPointTransactions', 'user', 'returnRequests.items.orderItem', 'returnRequests.histories.actor'])
            ->where('order_code', $orderCode)
            ->where('user_id', $request->user()->getKey())
            ->firstOrFail();

        $bankTransferDetails = $order->payment_method === 'bank_transfer'
            ? StoreSetting::bankTransferDetails()
            : null;
        $reservationExpiresAt = app(OrderInventoryReservationService::class)->expiresAt($order);
        $redeemedPoints = abs((int) $order->loyaltyPointTransactions->where('type', 'redeem')->sum('points'));
        $earnedTransaction = $order->loyaltyPointTransactions->firstWhere('type', 'earn')
            ?? $order->loyaltyPointTransactions->firstWhere('type', 'earn_pending');
        $earnedPoints = $earnedTransaction ? (int) $earnedTransaction->points : 0;
        $estimatedPoints = ($earnedTransaction === null && $order->status !== 'cancelled')
            ? $orderLoyaltyService->estimatePointsForOrder($order)
            : 0;

        $canChangePaymentMethod = $orderPaymentMethodService->canChange($order);
        $changeablePaymentMethods = $canChangePaymentMethod
            ? $orderPaymentMethodService->availableMethodsFor($order)
            : [];
        $fulfilledAt = $order->delivered_at ?? $order->completed_at;
        $returnRequestDeadline = in_array($order->status, ['delivered', 'completed'], true)
            ? $fulfilledAt?->copy()->addDays(OrderReturnRequest::RETURN_WINDOW_DAYS)
            : null;
        $isChangeOfMindAllowed = $returnRequestDeadline !== null && ! $returnRequestDeadline->isPast();
        $remainingReturnableQuantities = $orderReturnService->remainingReturnableQuantities($order);
        $canRequestReturn = $orderReturnService->canCustomerRequestReturn($order);
        $activeReturnBranches = $order->returnRequests->contains(
            static fn (OrderReturnRequest $returnRequest): bool => $returnRequest->status === OrderReturnRequest::STATUS_APPROVED,
        )
            ? Branch::query()->where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('store.orders.show', [
            'order' => $order,
            'bankTransferDetails' => $bankTransferDetails,
            'reservationExpiresAt' => $reservationExpiresAt,
            'bankTransferQrUrl' => $bankTransferDetails !== null
                && $bankTransferDetails['qr_image_path'] !== ''
                && Storage::disk('public')->exists($bankTransferDetails['qr_image_path'])
                    ? asset('storage/'.$bankTransferDetails['qr_image_path'])
                    : null,
            'redeemedPoints' => $redeemedPoints,
            'earnedTransaction' => $earnedTransaction,
            'earnedPoints' => $earnedPoints,
            'estimatedPoints' => $estimatedPoints,
            'canChangePaymentMethod' => $canChangePaymentMethod,
            'changeablePaymentMethods' => $changeablePaymentMethods,
            'canRequestReturn' => $canRequestReturn,
            'isChangeOfMindAllowed' => $isChangeOfMindAllowed,
            'remainingReturnableQuantities' => $remainingReturnableQuantities,
            'returnRequestDeadline' => $returnRequestDeadline,
            'activeReturnBranches' => $activeReturnBranches,
        ]);
    }

    public function paymentStatus(Request $request, string $orderCode): JsonResponse
    {
        $order = Order::query()
            ->where('order_code', $orderCode)
            ->where('user_id', $request->user()->getKey())
            ->firstOrFail();

        return response()->json([
            'status' => $order->status,
            'payment_status' => $order->payment_status,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function cancel(Request $request, string $orderCode): RedirectResponse
    {
        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'cancel_reason.required' => 'Vui lòng nhập lý do hủy đơn.',
            'cancel_reason.min' => 'Lý do hủy đơn phải có ít nhất 3 ký tự.',
        ]);

        $wasReleased = false;

        $order = DB::transaction(function () use ($request, $orderCode, $validated, &$wasReleased): Order {
            $order = Order::query()
                ->where('order_code', $orderCode)
                ->where('user_id', $request->user()->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! OrderStatusFlow::canCustomerCancel($order)) {
                throw ValidationException::withMessages([
                    'cancel_reason' => 'Đơn hàng này không còn có thể hủy.',
                ]);
            }

            if (
                in_array($order->payment_method, ['bank_transfer', 'paypal', 'momo', 'zalopay'], true)
                && $order->payment_status === 'paid'
            ) {
                throw ValidationException::withMessages([
                    'cancel_reason' => 'Đơn hàng đã thanh toán. Vui lòng liên hệ cửa hàng để được hỗ trợ hủy hoặc hoàn tiền.',
                ]);
            }

            $wasReleased = app(OrderInventoryReservationService::class)->release($order);

            $isPaidVnpay = $order->payment_method === 'vnpay'
                && $order->payment_status === 'paid';

            $order->forceFill([
                'status' => 'cancelled',
                'cancel_reason' => $validated['cancel_reason'],
                'payment_status' => $isPaidVnpay ? 'refund_pending' : $order->payment_status,
                'version' => ((int) $order->version) + 1,
            ])->save();
            if (! $wasReleased) {
                app(CampaignStockService::class)->restoreForOrder($order);
                app(LoyaltyLedgerService::class)->refundOrderRedemptions($order);
            }

            if (
                in_array($order->payment_method, ['vnpay', 'paypal', 'momo', 'zalopay'], true)
                && ! $isPaidVnpay
            ) {
                $order->paymentTransactions()
                    ->where('status', 'pending')
                    ->update(['status' => 'expired']);
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => 'cancelled',
                'description' => OrderStatusFlow::defaultLogMessage($order, OrderStatusFlow::STATUS_CANCELLED, [
                    'cancel_reason' => $validated['cancel_reason'],
                ]),
                'changed_by' => $request->user()->getKey(),
            ]);

            return $order;
        }, attempts: 3);

        if ($wasReleased) {
            app(AtomicStockService::class)->restoreOrderStock($order, includeBranchKeys: false);
        }

        Mail::to($order->user->email)->queue(new OrderStatusUpdatedMail($order));

        $message = match (true) {
            $order->payment_status === 'refund_pending' => 'Đơn hàng đã được hủy. Tiền VNPay đang chờ quản trị viên hoàn tiền.',
            default => 'Đơn hàng đã được hủy và tồn kho đã được hoàn lại.',
        };

        return redirect()
            ->route('orders.show', ['orderCode' => $order->order_code])
            ->with('status', $message);
    }

    public function trackingForm(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('orders.index');
        }

        return view('store.orders.track');
    }

    public function warrantyForm(): View
    {
        return view('store.warranty.lookup');
    }

    public function track(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'order_code' => ['required', 'string', 'max:50'],
            'receiver_phone' => ['required', 'string', 'max:20'],
        ], [
            'order_code.required' => 'Vui lòng nhập mã đơn hàng.',
            'order_code.max' => 'Mã đơn hàng không được vượt quá 50 ký tự.',
            'receiver_phone.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'receiver_phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
        ]);

        $normalizedPhone = preg_replace('/\D+/', '', (string) $validated['receiver_phone']) ?? '';
        if (str_starts_with($normalizedPhone, '84') && strlen($normalizedPhone) >= 11) {
            $normalizedPhone = '0'.substr($normalizedPhone, 2);
        }

        $order = Order::query()
            ->with(['branch', 'pickupBranch', 'items', 'statusHistories'])
            ->where('order_code', strtoupper(trim((string) $validated['order_code'])))
            ->where(function ($query) use ($validated, $normalizedPhone): void {
                $query->where('receiver_phone', trim((string) $validated['receiver_phone']));
                if ($normalizedPhone !== '') {
                    $query->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(receiver_phone, ' ', ''), '-', ''), '.', ''), '+84', '0') = ?", [$normalizedPhone]);
                }
            })
            ->first();

        if ($order === null) {
            return back()->withErrors([
                'tracking' => 'Không tìm thấy đơn hàng với thông tin đã nhập.',
            ])->withInput($request->only('order_code'));
        }

        return view('store.orders.tracking-result', ['order' => $order]);
    }

    public function warrantyLookup(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required_without_all:order_code,receiver_phone', 'nullable', 'string', 'max:100'],
            'order_code' => ['required_with:receiver_phone', 'nullable', 'string', 'max:50'],
            'receiver_phone' => ['required_with:order_code', 'nullable', 'string', 'max:20'],
        ], [
            'identifier.required_without_all' => 'Vui lòng nhập mã bảo hành, mã đơn, serial, IMEI hoặc số điện thoại.',
        ]);
        $identifier = trim((string) ($validated['identifier'] ?? ''));
        $legacyOrderCode = trim((string) ($validated['order_code'] ?? ''));
        $legacyPhone = DeviceRegistrationService::normalizePhone($validated['receiver_phone'] ?? null);

        if ($legacyOrderCode !== '') {
            $identifier = mb_strtoupper($legacyOrderCode);
        }

        $warrantyCode = DeviceRegistrationService::normalizeWarrantyCode($identifier);
        if ($warrantyCode !== null) {
            $device = Device::query()
                ->with(['variant.product', 'order'])
                ->where('warranty_code', $warrantyCode)
                ->first();

            if ($device !== null) {
                return $this->showWarrantyDevice($request, $device);
            }
        }

        $serial = DeviceRegistrationService::normalizeSerial($identifier);
        $imei = DeviceRegistrationService::normalizeImei($identifier);
        $device = Device::query()
            ->with(['variant.product', 'order'])
            ->where(function ($query) use ($serial, $imei): void {
                $query->where('serial_number', $serial)
                    ->orWhere('imei', $imei);
            })
            ->first();

        if ($device !== null) {
            return $this->showWarrantyDevice($request, $device);
        }

        $order = Order::query()
            ->with(['items.devices.variant.product', 'items.devices.order'])
            ->where('order_code', mb_strtoupper($identifier))
            ->first();
        $looksLikeOrderCode = preg_match('/^(?:ST|ORD)[A-Z0-9-]{6,}$/i', $identifier) === 1;

        if ($request->user() === null && ($order !== null || $looksLikeOrderCode)) {
            return redirect()->guest(route('login'))
                ->withErrors(['lookup' => 'Vui lòng đăng nhập để tra cứu bằng mã đơn hàng.']);
        }

        if ($order !== null) {
            $user = $request->user();
            if ($user === null) {
                return redirect()->guest(route('login'))
                    ->withErrors(['lookup' => 'Vui lòng đăng nhập để tra cứu bằng mã đơn hàng.']);
            }

            if ($legacyPhone !== ''
                && DeviceRegistrationService::normalizePhone($order->receiver_phone) !== $legacyPhone) {
                return back()->withErrors([
                    'lookup' => 'Không tìm thấy thiết bị với thông tin đã nhập.',
                ])->withInput($request->only('identifier'));
            }

            if ((int) $order->user_id !== (int) $user->getKey()) {
                return back()->withErrors([
                    'lookup' => 'Không tìm thấy thiết bị với thông tin đã nhập.',
                ])->withInput($request->only('identifier'));
            }

            $devices = $order->items->flatMap->devices;
            if ($devices->isEmpty()) {
                return back()->withErrors([
                    'lookup' => 'Đơn hàng chưa có thiết bị được cấp mã bảo hành.',
                ])->withInput($request->only('identifier'));
            }

            return view('store.warranty.device-result', [
                'devices' => $devices,
                'showPrivateDetails' => true,
            ]);
        }

        $phone = DeviceRegistrationService::normalizePhone($identifier);
        if (strlen($phone) >= 8 && strlen($phone) <= 15) {
            $user = $request->user();
            if ($user === null) {
                return redirect()->guest(route('login'))
                    ->withErrors(['lookup' => 'Vui lòng đăng nhập để tra cứu bằng số điện thoại.']);
            }

            $accountPhones = $user->orders()
                ->pluck('receiver_phone')
                ->push($user->phone)
                ->map(static fn (?string $value): string => DeviceRegistrationService::normalizePhone($value))
                ->filter()
                ->unique()
                ->values();

            if (! $accountPhones->contains($phone)) {
                return back()->withErrors([
                    'lookup' => 'Số điện thoại không thuộc tài khoản đang đăng nhập.',
                ])->withInput($request->only('identifier'));
            }

            $devices = Device::query()
                ->with(['variant.product', 'order'])
                ->where('user_id', $user->getKey())
                ->where('customer_phone', $phone)
                ->latest('id')
                ->get();

            if ($devices->isNotEmpty()) {
                return view('store.warranty.device-result', [
                    'devices' => $devices,
                    'showPrivateDetails' => true,
                ]);
            }
        }

        return back()->withErrors([
            'lookup' => 'Không tìm thấy thiết bị với thông tin đã nhập.',
        ])->withInput($request->only('identifier'));
    }

    private function showWarrantyDevice(Request $request, Device $device): View
    {
        $showPrivateDetails = $request->user() !== null
            && (int) $request->user()->getKey() === (int) $device->user_id;

        $device->loadMissing('order');

        return view('store.warranty.device-result', [
            'devices' => collect([$device]),
            'showPrivateDetails' => $showPrivateDetails,
        ]);
    }
}
