<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\OrderReturnRequestHistory;
use App\Notifications\OrderReturnStatusNotification;
use App\Services\AdminNotificationService;
use App\Services\OrderReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class OrderReturnRequestController extends Controller
{
    public function store(
        Request $request,
        string $orderCode,
        OrderReturnService $orderReturnService,
    ): RedirectResponse {
        $validated = $request->validate([
            'request_type' => ['required', Rule::in([
                OrderReturnRequest::TYPE_CHANGE_OF_MIND,
                OrderReturnRequest::TYPE_DEFECTIVE,
                OrderReturnRequest::TYPE_WRONG_ITEM,
            ])],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'evidence_photos' => ['nullable', 'array', 'max:5'],
            'evidence_photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array'],
            'items.*.selected' => ['nullable', 'boolean'],
            'items.*.order_item_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $selectedItems = collect($validated['items'])
            ->filter(static fn (array $item): bool => (bool) ($item['selected'] ?? false))
            ->values();

        if ($selectedItems->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Chọn ít nhất một sản phẩm cần trả.',
            ]);
        }

        $storedEvidencePaths = [];
        $createdReturnRequest = null;

        try {
            DB::transaction(function () use ($request, $orderCode, $validated, $selectedItems, $orderReturnService, &$storedEvidencePaths, &$createdReturnRequest): void {
                $order = Order::query()
                    ->where('order_code', $orderCode)
                    ->where('user_id', $request->user()->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $fulfilledAt = $order->delivered_at ?? $order->completed_at;
                $deadline = $fulfilledAt?->copy()->addDays(OrderReturnRequest::RETURN_WINDOW_DAYS);

                $isFulfilled = in_array($order->status, ['delivered', 'completed'], true);
                $isPaid = in_array($order->payment_status, ['paid', 'partially_refunded'], true);
                $isChangeOfMindOutsideWindow = $validated['request_type'] === OrderReturnRequest::TYPE_CHANGE_OF_MIND
                    && ($deadline === null || $deadline->isPast());

                if (! $isFulfilled || ! $isPaid || $isChangeOfMindOutsideWindow) {
                    throw ValidationException::withMessages([
                        'request_type' => 'Yêu cầu đổi ý chỉ được gửi trong 7 ngày từ khi nhận hàng. Báo hàng lỗi hoặc giao sai theo loại yêu cầu tương ứng.',
                    ]);
                }

                if ($orderReturnService->hasInProgressRequest($order)) {
                    throw ValidationException::withMessages([
                        'reason' => 'Đơn hàng đang có yêu cầu trả hàng chưa hoàn tất.',
                    ]);
                }

                $orderItemIds = $selectedItems
                    ->map(static fn (array $item): int => (int) $item['order_item_id'])
                    ->all();
                $orderItems = $order->items()
                    ->whereIn('id', $orderItemIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($orderItems->count() !== count($orderItemIds)) {
                    throw ValidationException::withMessages([
                        'items' => 'Có sản phẩm không thuộc đơn hàng này.',
                    ]);
                }

                $remainingByItem = $orderReturnService->remainingReturnableQuantities($order);

                foreach ($selectedItems as $item) {
                    $itemId = (int) $item['order_item_id'];
                    $orderItem = $orderItems->get($itemId);
                    $remainingQty = $remainingByItem[$itemId] ?? 0;

                    if ($orderItem === null || (int) $item['quantity'] > $remainingQty) {
                        throw ValidationException::withMessages([
                            'items' => 'Số lượng trả vượt quá số lượng còn có thể trả.',
                        ]);
                    }
                }

                foreach ($request->file('evidence_photos', []) as $photo) {
                    $photoPath = Storage::disk('local')->putFile('return-evidences/'.$order->order_code, $photo);
                    if (! is_string($photoPath)) {
                        throw new RuntimeException('Không thể lưu ảnh minh chứng trả hàng.');
                    }
                    $storedEvidencePaths[] = $photoPath;
                }

                $returnRequest = $order->returnRequests()->create([
                    'user_id' => $request->user()->getKey(),
                    'status' => OrderReturnRequest::STATUS_REQUESTED,
                    'request_type' => $validated['request_type'],
                    'reason' => $validated['reason'],
                    'evidence_photos' => $storedEvidencePaths !== [] ? $storedEvidencePaths : null,
                ]);

                foreach ($selectedItems as $item) {
                    $returnRequest->items()->create([
                        'order_item_id' => (int) $item['order_item_id'],
                        'quantity' => (int) $item['quantity'],
                    ]);
                }

                $returnRequest->setRelation('order', $order);
                $returnRequest->histories()->create([
                    'actor_id' => $request->user()->getKey(),
                    'event' => OrderReturnRequestHistory::EVENT_SUBMITTED,
                    'from_status' => null,
                    'to_status' => OrderReturnRequest::STATUS_REQUESTED,
                    'note' => $validated['reason'],
                ]);
                $request->user()->notify(new OrderReturnStatusNotification(
                    $returnRequest,
                    'Đã tiếp nhận yêu cầu trả hàng',
                    'Cửa hàng đã nhận yêu cầu trả hàng cho đơn '.$order->order_code.' và sẽ cập nhật tiến độ tại đây.',
                ));
                $createdReturnRequest = $returnRequest;
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($storedEvidencePaths !== []) {
                Storage::disk('local')->delete($storedEvidencePaths);
            }
            throw $exception;
        }

        if ($createdReturnRequest instanceof OrderReturnRequest) {
            app(AdminNotificationService::class)->orderReturnSubmitted($createdReturnRequest);
        }

        return redirect()
            ->route('orders.show', $orderCode)
            ->with('status', 'Đã gửi yêu cầu trả hàng. Nhân viên sẽ duyệt và cập nhật tiến độ.');
    }

    public function cancel(Request $request, string $orderCode, int $returnRequestId): RedirectResponse
    {
        $cancelledReturnRequest = null;

        DB::transaction(function () use ($request, $orderCode, $returnRequestId, &$cancelledReturnRequest): void {
            $order = Order::query()
                ->where('order_code', $orderCode)
                ->where('user_id', $request->user()->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $returnRequest = $order->returnRequests()
                ->whereKey($returnRequestId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($returnRequest->status !== OrderReturnRequest::STATUS_REQUESTED) {
                throw ValidationException::withMessages([
                    'return_request' => 'Chỉ có thể hủy yêu cầu trả hàng khi cửa hàng chưa duyệt.',
                ]);
            }

            $returnRequest->forceFill([
                'status' => OrderReturnRequest::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ])->save();

            $returnRequest->setRelation('order', $order);
            $returnRequest->histories()->create([
                'actor_id' => $request->user()->getKey(),
                'event' => OrderReturnRequestHistory::EVENT_CANCELLED,
                'from_status' => OrderReturnRequest::STATUS_REQUESTED,
                'to_status' => OrderReturnRequest::STATUS_CANCELLED,
                'note' => 'Khách hàng chủ động hủy yêu cầu trả hàng.',
            ]);
            $cancelledReturnRequest = $returnRequest;
        }, attempts: 3);

        if ($cancelledReturnRequest instanceof OrderReturnRequest) {
            app(AdminNotificationService::class)->orderReturnCancelled($cancelledReturnRequest);
        }

        return redirect()
            ->route('orders.show', $orderCode)
            ->with('status', 'Đã hủy yêu cầu trả hàng.');
    }

    public function updateTracking(Request $request, string $orderCode, int $returnRequestId): RedirectResponse
    {
        $validated = $request->validate([
            'customer_tracking_code' => ['required', 'string', 'min:3', 'max:100'],
        ], [
            'customer_tracking_code.required' => 'Vui lòng nhập mã vận đơn gửi trả hàng.',
        ]);

        $updatedReturnRequest = null;

        DB::transaction(function () use ($request, $orderCode, $returnRequestId, $validated, &$updatedReturnRequest): void {
            $order = Order::query()
                ->where('order_code', $orderCode)
                ->where('user_id', $request->user()->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $returnRequest = $order->returnRequests()
                ->whereKey($returnRequestId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($returnRequest->status !== OrderReturnRequest::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'customer_tracking_code' => 'Chỉ cập nhật mã vận đơn gửi trả sau khi yêu cầu đã được duyệt.',
                ]);
            }

            $trackingCode = trim($validated['customer_tracking_code']);
            $returnRequest->forceFill([
                'customer_tracking_code' => $trackingCode,
            ])->save();

            $returnRequest->setRelation('order', $order);
            $returnRequest->histories()->create([
                'actor_id' => $request->user()->getKey(),
                'event' => OrderReturnRequestHistory::EVENT_APPROVED,
                'from_status' => OrderReturnRequest::STATUS_APPROVED,
                'to_status' => OrderReturnRequest::STATUS_APPROVED,
                'note' => 'Khách cập nhật mã vận đơn gửi trả: '.$trackingCode,
            ]);
            $updatedReturnRequest = $returnRequest;
        }, attempts: 3);

        if ($updatedReturnRequest instanceof OrderReturnRequest) {
            app(AdminNotificationService::class)->orderReturnTrackingUpdated($updatedReturnRequest);
        }

        return redirect()
            ->route('orders.show', $orderCode)
            ->with('status', 'Đã cập nhật mã vận đơn gửi trả hàng.');
    }

    public function evidencePhoto(Request $request, string $orderCode, int $returnRequestId, int $photoIndex): StreamedResponse
    {
        $returnRequest = OrderReturnRequest::query()
            ->whereKey($returnRequestId)
            ->where('user_id', $request->user()->getKey())
            ->whereHas('order', static fn ($query) => $query->where('order_code', $orderCode))
            ->firstOrFail();

        $photoPath = $returnRequest->evidence_photos[$photoIndex] ?? null;

        abort_unless(is_string($photoPath) && Storage::disk('local')->exists($photoPath), 404);

        return Storage::disk('local')->response($photoPath);
    }
}
