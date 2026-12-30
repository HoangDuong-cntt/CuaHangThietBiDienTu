<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderRequest;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\ProductVariant;
use App\Notifications\OrderStatusUpdatedNotification;
use App\Services\AtomicStockService;
use App\Services\CampaignStockService;
use App\Services\DeviceRegistrationService;
use App\Services\LoyaltyLedgerService;
use App\Services\OrderInventoryReservationService;
use App\Services\OrderLoyaltyService;
use App\Support\OrderStatusFlow;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderManagementController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeStaff($request);

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(OrderStatusFlow::ALL_STATUSES)],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $orders = Order::query()
            ->with(['user', 'branch', 'pickupBranch'])
            ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($validated['branch_id'] ?? null, fn ($query, $branchId) => $query->where('branch_id', (int) $branchId))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'branches' => Branch::query()->orderByDesc('is_default')->orderBy('id')->get(),
            'statusFilterOptions' => OrderStatusFlow::filterOptions(),
        ]);
    }

    public function show(Request $request, string $orderCode): View
    {
        $this->authorizeStaff($request);

        $order = Order::query()
            ->with(['user', 'branch', 'pickupBranch', 'items.variant.product', 'items.devices', 'statusHistories.changedBy.roleModel', 'paymentTransactions'])
            ->where('order_code', $orderCode)
            ->firstOrFail();

        return view('admin.orders.show', [
            'order' => $order,
            'nextStatuses' => OrderStatusFlow::allowedTransitions($order),
            'progressSteps' => OrderStatusFlow::progressSteps($order),
        ]);
    }

    public function edit(Request $request, string $orderCode): View
    {
        $this->authorizeStaff($request);

        $order = Order::query()
            ->with(['user', 'branch', 'items.variant.product', 'items.devices'])
            ->where('order_code', $orderCode)
            ->firstOrFail();

        return view('admin.orders.edit', [
            'order' => $order,
        ]);
    }

    public function update(UpdateOrderRequest $request, string $orderCode): RedirectResponse|JsonResponse
    {
        $this->authorizeStaff($request);

        $validated = $request->validated();
        $clientVersion = (int) $validated['version'];
        $conflictMessage = 'Đơn hàng vừa được người khác cập nhật trước bạn. Dữ liệu mới nhất đã được tải lại, vui lòng kiểm tra trước khi lưu.';

        $orderRecord = Order::query()
            ->where('order_code', $orderCode)
            ->first(['id', 'discount_amount', 'shipping_fee']);

        if ($orderRecord === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Đơn hàng không tồn tại.'], 404);
            }

            abort(404);
        }

        $result = DB::transaction(function () use ($orderRecord, $validated, $clientVersion): array {
            $orderId = (int) $orderRecord->id;
            $lockedOrder = Order::query()
                ->with(['user', 'branch', 'items.variant.product'])
                ->lockForUpdate()
                ->find($orderId);

            if ($lockedOrder === null) {
                return ['outcome' => 'not_found', 'order' => null];
            }

            if ((int) $lockedOrder->version !== $clientVersion) {
                return ['outcome' => 'conflict', 'order' => $lockedOrder];
            }

            if ($lockedOrder->status !== 'pending' || $lockedOrder->payment_status !== 'unpaid') {
                throw ValidationException::withMessages([
                    'status' => 'Chỉ có thể chỉnh sửa sản phẩm và giá khi đơn hàng đang ở trạng thái Chờ xác nhận và chưa thanh toán.',
                ]);
            }

            $existingItems = OrderItem::query()
                ->where('order_id', $orderId)
                ->get()
                ->keyBy('id');

            $itemUpdates = [];

            foreach ($validated['items'] as $submittedItem) {
                $itemId = (int) $submittedItem['id'];

                if (! $existingItems->has($itemId)) {
                    throw ValidationException::withMessages([
                        'items' => 'Một hoặc nhiều sản phẩm không thuộc đơn hàng này.',
                    ]);
                }

                $quantity = (int) $submittedItem['quantity'];
                $unitPriceMinor = $this->toMinorUnits((string) $submittedItem['unit_price']);
                $lineTotalMinor = $unitPriceMinor * $quantity;

                $itemUpdates[$itemId] = [
                    'quantity' => $quantity,
                    'unit_price' => $this->fromMinorUnits($unitPriceMinor),
                    'total_price' => $this->fromMinorUnits($lineTotalMinor),
                    'total_minor' => $lineTotalMinor,
                ];
            }

            $subtotalMinor = 0;

            foreach ($existingItems as $existingItem) {
                $itemId = (int) $existingItem->id;
                $subtotalMinor += isset($itemUpdates[$itemId])
                    ? $itemUpdates[$itemId]['total_minor']
                    : $this->toMinorUnits((string) $existingItem->total_price);
            }

            $discountAmount = array_key_exists('discount_amount', $validated) && $validated['discount_amount'] !== null
                ? (string) $validated['discount_amount']
                : (string) $orderRecord->discount_amount;
            $shippingFee = array_key_exists('shipping_fee', $validated) && $validated['shipping_fee'] !== null
                ? (string) $validated['shipping_fee']
                : (string) $orderRecord->shipping_fee;

            $discountMinor = $this->toMinorUnits($discountAmount);
            $shippingMinor = $this->toMinorUnits($shippingFee);
            $totalAmountMinor = max(0, $subtotalMinor - $discountMinor + $shippingMinor);

            $affected = Order::query()
                ->where('id', $orderId)
                ->where('version', $clientVersion)
                ->update([
                    'receiver_name' => $validated['receiver_name'],
                    'receiver_phone' => $validated['receiver_phone'],
                    'shipping_address' => $validated['shipping_address'],
                    'note' => $validated['note'] ?? null,
                    'subtotal' => $this->fromMinorUnits($subtotalMinor),
                    'discount_amount' => $this->fromMinorUnits($discountMinor),
                    'shipping_fee' => $this->fromMinorUnits($shippingMinor),
                    'total_amount' => $this->fromMinorUnits($totalAmountMinor),
                    'version' => DB::raw('version + 1'),
                    'updated_at' => now(),
                ]);

            if ($affected === 0) {
                if (! Order::query()->whereKey($orderId)->exists()) {
                    return ['outcome' => 'not_found', 'order' => null];
                }

                $latestOrder = Order::query()
                    ->with(['user', 'branch', 'items.variant.product'])
                    ->find($orderId);

                return ['outcome' => 'conflict', 'order' => $latestOrder];
            }

            foreach ($itemUpdates as $itemId => $itemData) {
                OrderItem::query()
                    ->where('order_id', $orderId)
                    ->whereKey($itemId)
                    ->update([
                        'quantity' => $itemData['quantity'],
                        'unit_price' => $itemData['unit_price'],
                        'total_price' => $itemData['total_price'],
                    ]);
            }

            $updatedOrder = Order::query()
                ->with(['user', 'branch', 'items.variant.product'])
                ->findOrFail($orderId);

            return ['outcome' => 'updated', 'order' => $updatedOrder];
        }, attempts: 3);

        if ($result['outcome'] === 'not_found') {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Đơn hàng không tồn tại.'], 404);
            }

            abort(404);
        }

        if ($result['outcome'] === 'conflict') {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $conflictMessage,
                    'order' => $result['order'],
                ], 409);
            }

            return redirect()
                ->route('admin.orders.edit', $orderCode)
                ->with('conflict_error', $conflictMessage);
        }

        $updatedOrder = $result['order'];
        if ($updatedOrder instanceof Order && $updatedOrder->user !== null) {
            $updatedOrder->user->notify(new OrderStatusUpdatedNotification(
                $updatedOrder,
                "Thông tin đơn hàng {$updatedOrder->order_code} vừa được cập nhật",
                'Nhân viên D&D vừa điều chỉnh thông tin chi tiết đơn hàng của bạn. Nhấn để xem lại đơn hàng.',
            ));
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Đã cập nhật thông tin đơn hàng.',
                'order' => $result['order'],
            ], 200);
        }

        return redirect()
            ->route('admin.orders.edit', $orderCode)
            ->with('status', 'Đã cập nhật thông tin đơn hàng.');
    }

    public function invoice(Request $request, string $orderCode): Response
    {
        $this->authorizeStaff($request);

        $order = Order::query()
            ->with(['user', 'items.devices', 'gifts', 'statusHistories'])
            ->where('order_code', $orderCode)
            ->firstOrFail();

        return Pdf::loadView('pdf.invoice', ['order' => $order])
            ->setPaper('a4')
            ->download('invoice-'.$order->order_code.'.pdf');
    }

    public function updateStatus(
        Request $request,
        string $orderCode,
        DeviceRegistrationService $deviceRegistrationService,
    ): RedirectResponse {
        $this->authorizeStaff($request);

        $validated = $request->validate([
            'status' => ['required', Rule::in(OrderStatusFlow::ALL_STATUSES)],
            'cancel_reason' => ['required_if:status,cancelled', 'nullable', 'string', 'max:255'],
            'status_note' => ['nullable', 'string', 'max:500'],
            'tracking_code' => ['nullable', 'string', 'max:100'],
        ], [
            'cancel_reason.required_if' => 'Vui lòng nhập lý do hủy đơn hàng.',
        ]);

        $wasReleased = false;

        $order = DB::transaction(function () use (
            $request,
            $orderCode,
            $validated,
            $deviceRegistrationService,
            &$wasReleased,
        ): Order {
            $order = Order::query()
                ->with(['branch', 'pickupBranch', 'items'])
                ->where('order_code', $orderCode)
                ->lockForUpdate()
                ->firstOrFail();
            $nextStatus = $validated['status'];

            if (! OrderStatusFlow::canTransition($order, $nextStatus)) {
                $message = OrderStatusFlow::isStorePickup($order)
                    && in_array($nextStatus, [OrderStatusFlow::STATUS_SHIPPING, OrderStatusFlow::STATUS_DELIVERED], true)
                    ? 'Đơn đặt giữ nhận tại cửa hàng không hỗ trợ trạng thái vận chuyển hoặc giao hàng tận nơi.'
                    : 'Không thể chuyển đơn hàng sang trạng thái đã chọn.';

                throw ValidationException::withMessages([
                    'status' => $message,
                ]);
            }

            if ($nextStatus === 'cancelled' && $order->payment_status === 'paid') {
                throw ValidationException::withMessages([
                    'status' => 'Đơn đã thanh toán cần hoàn tiền trước khi hủy.',
                ]);
            }

            if ($nextStatus === 'cancelled' && $order->payment_status === 'refund_pending') {
                throw ValidationException::withMessages([
                    'status' => 'Đơn VNPay đang chờ hoàn tiền. Vui lòng hoàn tất hoàn tiền trước.',
                ]);
            }

            if (
                ! $order->isEligibleForConfirmation()
                && in_array($nextStatus, [
                    OrderStatusFlow::STATUS_CONFIRMED,
                    OrderStatusFlow::STATUS_IN_TRANSFER,
                    OrderStatusFlow::STATUS_READY_FOR_PICKUP,
                    OrderStatusFlow::STATUS_SHIPPING,
                    OrderStatusFlow::STATUS_DELIVERED,
                    OrderStatusFlow::STATUS_COMPLETED,
                ], true)
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Chỉ xử lý đơn khi đã xác nhận thanh toán.',
                ]);
            }

            if (in_array($nextStatus, [OrderStatusFlow::STATUS_CANCELLED, OrderStatusFlow::STATUS_EXPIRED], true)) {
                $wasReleased = app(OrderInventoryReservationService::class)->release($order);

                if (! $wasReleased) {
                    app(CampaignStockService::class)->restoreForOrder($order);
                    app(LoyaltyLedgerService::class)->refundOrderRedemptions($order);
                }

                $order->paymentTransactions()
                    ->where('status', 'pending')
                    ->update(['status' => 'expired']);
                $order->cancel_reason = $nextStatus === OrderStatusFlow::STATUS_EXPIRED
                    ? OrderStatusFlow::defaultLogMessage($order, OrderStatusFlow::STATUS_EXPIRED)
                    : $validated['cancel_reason'];
            }

            if (
                $nextStatus === OrderStatusFlow::STATUS_CONFIRMED
                && ! app(OrderInventoryReservationService::class)->commit($order)
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Không thể xác nhận đơn hàng sau khi giữ hàng đã được giải phóng.',
                ]);
            }

            $order->status = $nextStatus;
            if ($nextStatus === OrderStatusFlow::STATUS_COMPLETED) {
                $order->completed_at = now();
            }

            if (in_array($nextStatus, [OrderStatusFlow::STATUS_DELIVERED, OrderStatusFlow::STATUS_COMPLETED], true)) {
                $deliveredAt = $order->delivered_at ?? now();
                if ($nextStatus === OrderStatusFlow::STATUS_DELIVERED || $order->delivered_at === null) {
                    $order->delivered_at = $deliveredAt;
                }
                $deviceRegistrationService->registerDeliveredOrderDevices(
                    $order,
                    $request->user(),
                    CarbonImmutable::instance($deliveredAt),
                );

                if (
                    ($nextStatus === OrderStatusFlow::STATUS_DELIVERED || ($nextStatus === OrderStatusFlow::STATUS_COMPLETED && OrderStatusFlow::isStorePickup($order)))
                    && $order->payment_method === 'cod'
                    && $order->payment_status !== 'paid'
                ) {
                    $order->payment_status = 'paid';
                }
            }

            $order->version = ((int) $order->version) + 1;
            $order->save();

            if (in_array($nextStatus, [OrderStatusFlow::STATUS_CONFIRMED, OrderStatusFlow::STATUS_COMPLETED], true)) {
                app(OrderLoyaltyService::class)->awardCompletedOrder($order);
            }

            $historyDescription = OrderStatusFlow::defaultLogMessage($order, $nextStatus, [
                'note' => $validated['status_note'] ?? null,
                'tracking_code' => $validated['tracking_code'] ?? null,
                'cancel_reason' => $validated['cancel_reason'] ?? null,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => $nextStatus,
                'description' => $historyDescription,
                'changed_by' => $request->user()->getKey(),
            ]);

            return $order;
        }, attempts: 3);

        if ($wasReleased && in_array($order->status, [OrderStatusFlow::STATUS_CANCELLED, OrderStatusFlow::STATUS_EXPIRED], true)) {
            app(AtomicStockService::class)->restoreOrderStock($order);
        }

        $order->loadMissing('user');

        if ($order->user !== null) {
            $order->user->notify(new OrderStatusUpdatedNotification($order));
        }

        if (
            in_array($order->status, [
                OrderStatusFlow::STATUS_CONFIRMED,
                OrderStatusFlow::STATUS_IN_TRANSFER,
                OrderStatusFlow::STATUS_READY_FOR_PICKUP,
                OrderStatusFlow::STATUS_SHIPPING,
                OrderStatusFlow::STATUS_DELIVERED,
                OrderStatusFlow::STATUS_COMPLETED,
                OrderStatusFlow::STATUS_CANCELLED,
                OrderStatusFlow::STATUS_EXPIRED,
            ], true)
            && $order->user?->email !== null
        ) {
            Mail::to($order->user->email)->queue(new OrderStatusUpdatedMail($order));
        }

        return redirect()
            ->route('admin.orders.show', $orderCode)
            ->with('status', 'Đã cập nhật trạng thái đơn hàng.');
    }

    public function bulkConfirm(Request $request): RedirectResponse
    {
        $this->authorizeStaff($request);

        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1', 'max:50'],
            'order_ids.*' => ['required', 'integer', 'distinct', 'exists:orders,id'],
        ], [
            'order_ids.required' => 'Vui lòng chọn ít nhất một đơn hàng.',
            'order_ids.min' => 'Vui lòng chọn ít nhất một đơn hàng.',
            'order_ids.max' => 'Mỗi lần chỉ có thể xử lý tối đa 50 đơn hàng.',
            'order_ids.*.exists' => 'Một hoặc nhiều đơn hàng đã chọn không tồn tại.',
        ]);

        $confirmedOrderIds = DB::transaction(function () use ($request, $validated): array {
            $orders = Order::query()
                ->whereIn('id', $validated['order_ids'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $confirmedOrderIds = [];

            foreach ($orders as $order) {
                if (
                    $order->status !== 'pending'
                    || ! $order->isEligibleForConfirmation()
                ) {
                    continue;
                }

                if (! app(OrderInventoryReservationService::class)->commit($order)) {
                    continue;
                }

                $order->status = 'confirmed';
                $order->version = ((int) $order->version) + 1;
                $order->save();

                app(OrderLoyaltyService::class)->awardCompletedOrder($order);

                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'status' => 'confirmed',
                    'description' => OrderStatusFlow::defaultLogMessage($order, OrderStatusFlow::STATUS_CONFIRMED),
                    'changed_by' => $request->user()->getKey(),
                ]);

                $confirmedOrderIds[] = (int) $order->getKey();
            }

            return $confirmedOrderIds;
        }, attempts: 3);

        if ($confirmedOrderIds !== []) {
            $confirmedOrders = Order::query()
                ->with('user')
                ->whereIn('id', $confirmedOrderIds)
                ->get();

            foreach ($confirmedOrders as $order) {
                if ($order->user !== null) {
                    $order->user->notify(new OrderStatusUpdatedNotification($order));
                    if ($order->user->email !== null) {
                        Mail::to($order->user->email)->queue(new OrderStatusUpdatedMail($order));
                    }
                }
            }
        }

        $confirmedCount = count($confirmedOrderIds);
        $skippedCount = count($validated['order_ids']) - $confirmedCount;
        $message = "Đã xác nhận {$confirmedCount} đơn hàng.";

        if ($skippedCount > 0) {
            $message .= " Đã bỏ qua {$skippedCount} đơn không còn ở trạng thái chờ hoặc chưa thanh toán trước.";
        }

        return back()->with('status', $message);
    }

    public function refund(Request $request, string $orderCode): RedirectResponse
    {
        $this->authorizeStaff($request);

        $validated = $request->validate([
            'refund_reason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'refund_reason.required' => 'Vui lòng nhập lý do hoàn tiền.',
        ]);

        DB::transaction(function () use ($request, $orderCode, $validated): void {
            $order = Order::query()
                ->where('order_code', $orderCode)
                ->lockForUpdate()
                ->firstOrFail();

            $hasOnlineSuccessfulTransaction = $order->paymentTransactions()
                ->where('status', 'success')
                ->whereIn('gateway', ['vnpay', 'paypal', 'momo', 'sepay'])
                ->exists();

            if ((! in_array($order->payment_method, ['vnpay', 'paypal', 'momo', 'bank_transfer'], true) && ! $hasOnlineSuccessfulTransaction)
                || $order->status !== 'cancelled'
                || ! in_array($order->payment_status, ['paid', 'refund_pending'], true)) {
                throw ValidationException::withMessages([
                    'refund_reason' => 'Đơn hàng không đủ điều kiện ghi nhận hoàn tiền.',
                ]);
            }

            $transaction = $order->paymentTransactions()
                ->where('status', 'success')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($transaction === null) {
                throw ValidationException::withMessages([
                    'refund_reason' => 'Không tìm thấy giao dịch thành công để ghi nhận hoàn tiền.',
                ]);
            }

            $gatewayResponse = $transaction->gateway_response ?? [];
            $gatewayResponse['refund'] = [
                'status' => 'confirmed',
                'reason' => $validated['refund_reason'],
                'confirmed_by' => $request->user()->getKey(),
                'confirmed_at' => now()->toIso8601String(),
            ];

            $transaction->update([
                'status' => 'refunded',
                'refund_reason' => $validated['refund_reason'],
                'refunded_at' => now(),
                'refunded_by' => $request->user()->getKey(),
                'gateway_response' => $gatewayResponse,
            ]);

            $order->forceFill([
                'payment_status' => 'refunded',
                'version' => ((int) $order->version) + 1,
            ])->save();
            app(LoyaltyLedgerService::class)->refundOrderRedemptions($order);
        }, attempts: 3);

        $order = Order::query()->with('user')->where('order_code', $orderCode)->firstOrFail();
        if ($order->user !== null) {
            $order->user->notify(new OrderStatusUpdatedNotification(
                $order,
                "Đơn hàng {$order->order_code} đã được hoàn tiền",
                'Yêu cầu hoàn tiền cho đơn hàng của bạn đã được xác nhận hoàn tất.',
            ));
            if ($order->user->email !== null) {
                Mail::to($order->user->email)->queue(new OrderStatusUpdatedMail($order));
            }
        }

        return redirect()
            ->route('admin.orders.show', $orderCode)
            ->with('status', 'Đã ghi nhận hoàn tiền thành công.');
    }

    public function lowStock(Request $request): View
    {
        $this->authorizeStaff($request);

        $underTen = $request->boolean('under_ten');

        $variantsQuery = ProductVariant::query()
            ->with('product')
            ->where('is_active', true);

        if ($underTen) {
            $variantsQuery->where('stock_quantity', '<', 10);
        } else {
            $variantsQuery->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
        }

        $variants = $variantsQuery
            ->orderBy('stock_quantity')
            ->paginate(20)
            ->withQueryString();

        return view('admin.inventory.low-stock', [
            'variants' => $variants,
            'underTen' => $underTen,
        ]);
    }

    private function authorizeStaff(Request $request): void
    {
        abort_unless(
            in_array($request->user()->role, ['admin', 'staff'], true),
            403,
        );
    }

    private function toMinorUnits(string $amount): int
    {
        $normalized = number_format((float) trim($amount), 2, '.', '');
        [$whole, $fraction] = explode('.', $normalized, 2);

        return ((int) $whole * 100) + (int) $fraction;
    }

    private function fromMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
