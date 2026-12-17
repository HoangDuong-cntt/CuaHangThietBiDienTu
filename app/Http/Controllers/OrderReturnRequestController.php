<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\OrderReturnRequestHistory;
use App\Notifications\OrderReturnStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderReturnRequestController extends Controller
{
    public function store(Request $request, string $orderCode): RedirectResponse
    {
        $validated = $request->validate([
            'request_type' => ['required', Rule::in([
                OrderReturnRequest::TYPE_CHANGE_OF_MIND,
                OrderReturnRequest::TYPE_DEFECTIVE,
                OrderReturnRequest::TYPE_WRONG_ITEM,
            ])],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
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

        DB::transaction(function () use ($request, $orderCode, $validated, $selectedItems): void {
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

            if ($order->returnRequests()->where('status', '!=', OrderReturnRequest::STATUS_REJECTED)->exists()) {
                throw ValidationException::withMessages([
                    'reason' => 'Đơn hàng đã có yêu cầu trả hàng đang xử lý hoặc đã hoàn tất.',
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

            foreach ($selectedItems as $item) {
                $orderItem = $orderItems->get((int) $item['order_item_id']);

                if ($orderItem === null || (int) $item['quantity'] > (int) $orderItem->quantity) {
                    throw ValidationException::withMessages([
                        'items' => 'Số lượng trả vượt quá số lượng đã mua.',
                    ]);
                }
            }

            $returnRequest = $order->returnRequests()->create([
                'user_id' => $request->user()->getKey(),
                'status' => OrderReturnRequest::STATUS_REQUESTED,
                'request_type' => $validated['request_type'],
                'reason' => $validated['reason'],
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
        }, attempts: 3);

        return redirect()
            ->route('orders.show', $orderCode)
            ->with('status', 'Đã gửi yêu cầu trả hàng. Nhân viên sẽ duyệt và cập nhật tiến độ.');
    }
}
