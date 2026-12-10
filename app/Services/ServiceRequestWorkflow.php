<?php

namespace App\Services;

use App\Models\DeviceServiceHistory;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceRequestWorkflow
{
    private const TRANSITIONS = [
        'pending_intake' => ['accepted', 'cancelled'],
        'accepted' => ['inspecting', 'cancelled'],
        'inspecting' => ['waiting_parts', 'repairing', 'cancelled'],
        'awaiting_customer_approval' => ['cancelled'],
        'waiting_parts' => ['repairing', 'cancelled'],
        'repairing' => ['repaired', 'cancelled'],
        'repaired' => ['ready_for_handover', 'cancelled'],
        'ready_for_handover' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function transition(
        ServiceRequest $serviceRequest,
        string $nextStatus,
        User $actor,
        ?string $internalNote,
        ?string $customerNote,
        ?string $partsReplaced = null,
    ): ServiceRequest {
        return DB::transaction(function () use (
            $serviceRequest,
            $nextStatus,
            $actor,
            $internalNote,
            $customerNote,
            $partsReplaced,
        ): ServiceRequest {
            $lockedRequest = ServiceRequest::query()
                ->lockForUpdate()
                ->findOrFail($serviceRequest->id);

            if (! in_array($nextStatus, self::TRANSITIONS[$lockedRequest->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Không thể chuyển phiếu sang trạng thái đã chọn.',
                ]);
            }

            if (
                $lockedRequest->requires_quote
                && in_array($nextStatus, ['waiting_parts', 'repairing'], true)
                && $lockedRequest->customer_approved_at === null
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Khách cần duyệt báo giá trước khi sửa chữa hoặc đặt linh kiện.',
                ]);
            }

            $previousStatus = $lockedRequest->status;
            $lockedRequest->status = $nextStatus;
            if (
                in_array($nextStatus, ['repaired', 'completed'], true)
                && $partsReplaced !== null
                && trim($partsReplaced) !== ''
            ) {
                $lockedRequest->parts_replaced = trim($partsReplaced);
            }
            if ($nextStatus === 'completed') {
                $lockedRequest->completed_at = now();
            }
            $lockedRequest->save();

            ServiceRequestHistory::query()->create([
                'service_request_id' => $lockedRequest->id,
                'actor_id' => $actor->id,
                'from_status' => $previousStatus,
                'to_status' => $nextStatus,
                'internal_note' => $internalNote,
                'customer_note' => $customerNote,
            ]);

            if ($nextStatus === 'completed' && $lockedRequest->device_id !== null) {
                DeviceServiceHistory::query()->firstOrCreate(
                    ['service_request_id' => $lockedRequest->id],
                    [
                        'device_id' => $lockedRequest->device_id,
                        'created_by' => $actor->id,
                        'service_type' => $lockedRequest->service_type,
                        'description' => $customerNote ?: 'Đã hoàn tất phiếu '.$lockedRequest->ticket_code.'.',
                        'parts_replaced' => $lockedRequest->parts_replaced,
                        'serviced_at' => today(),
                    ],
                );
            }

            return $lockedRequest->fresh();
        }, attempts: 3);
    }

    /**
     * @param array{
     *     labor_amount: string|int|float,
     *     parts_amount: string|int|float,
     *     parts_description?: ?string,
     *     quote_note?: ?string,
     *     parts_required: bool
     * } $quote
     */
    public function sendQuote(
        ServiceRequest $serviceRequest,
        array $quote,
        User $actor,
    ): ServiceRequest {
        return DB::transaction(function () use ($serviceRequest, $quote, $actor): ServiceRequest {
            $lockedRequest = ServiceRequest::query()
                ->lockForUpdate()
                ->findOrFail($serviceRequest->id);

            if ($lockedRequest->status !== 'inspecting') {
                throw ValidationException::withMessages([
                    'quote' => 'Chỉ có thể gửi báo giá khi phiếu đang được kiểm tra.',
                ]);
            }

            $lockedRequest->forceFill([
                'requires_quote' => true,
                'parts_required' => $quote['parts_required'],
                'labor_amount' => $quote['labor_amount'],
                'parts_amount' => $quote['parts_amount'],
                'parts_description' => $quote['parts_description'] ?? null,
                'quote_note' => $quote['quote_note'] ?? null,
                'quote_sent_at' => now(),
                'status' => 'awaiting_customer_approval',
            ])->save();

            ServiceRequestHistory::query()->create([
                'service_request_id' => $lockedRequest->id,
                'actor_id' => $actor->id,
                'from_status' => 'inspecting',
                'to_status' => 'awaiting_customer_approval',
                'internal_note' => 'Đã gửi báo giá cho khách hàng.',
            ]);

            return $lockedRequest->fresh();
        }, attempts: 3);
    }

    public function respondToQuote(
        ServiceRequest $serviceRequest,
        User $customer,
        bool $approved,
        ?string $note,
    ): ServiceRequest {
        return DB::transaction(function () use ($serviceRequest, $customer, $approved, $note): ServiceRequest {
            $lockedRequest = ServiceRequest::query()
                ->whereKey($serviceRequest->id)
                ->where('user_id', $customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== 'awaiting_customer_approval') {
                throw ValidationException::withMessages([
                    'decision' => 'Phiếu hiện không chờ duyệt báo giá.',
                ]);
            }

            $previousStatus = $lockedRequest->status;
            $nextStatus = $approved
                ? ($lockedRequest->parts_required ? 'waiting_parts' : 'repairing')
                : 'cancelled';

            $lockedRequest->forceFill([
                'status' => $nextStatus,
                'customer_approved_at' => $approved ? now() : null,
                'customer_rejected_at' => $approved ? null : now(),
                'customer_response_note' => $note,
            ])->save();

            ServiceRequestHistory::query()->create([
                'service_request_id' => $lockedRequest->id,
                'actor_id' => $customer->id,
                'from_status' => $previousStatus,
                'to_status' => $nextStatus,
                'internal_note' => $note,
            ]);

            return $lockedRequest->fresh();
        }, attempts: 3);
    }

    public function canTransition(ServiceRequest $serviceRequest, string $nextStatus): bool
    {
        if (! in_array($nextStatus, self::TRANSITIONS[$serviceRequest->status] ?? [], true)) {
            return false;
        }

        return ! (
            $serviceRequest->requires_quote
            && in_array($nextStatus, ['waiting_parts', 'repairing'], true)
            && $serviceRequest->customer_approved_at === null
        );
    }
}
