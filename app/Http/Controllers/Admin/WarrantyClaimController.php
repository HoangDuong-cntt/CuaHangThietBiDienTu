<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\DeviceServiceHistory;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestHistory;
use App\Notifications\WarrantyRequestReviewedNotification;
use App\Services\DeviceRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WarrantyClaimController extends Controller
{
    private const WARRANTY_TRANSITIONS = [
        'accepted' => 'in_warranty',
        'in_warranty' => 'completed',
    ];

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'approval_status' => ['nullable', Rule::in(array_keys(ServiceRequest::WARRANTY_APPROVAL_STATUSES))],
            'progress_status' => ['nullable', Rule::in(array_keys(ServiceRequest::WARRANTY_STATUSES))],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $claims = ServiceRequest::query()
            ->where('service_type', 'warranty')
            ->with(['user', 'device.variant.product', 'branch', 'reviewer'])
            ->when(
                $validated['approval_status'] ?? null,
                static fn ($query, string $status) => $query->where('warranty_approval_status', $status),
            )
            ->when(
                $validated['progress_status'] ?? null,
                static fn ($query, string $status) => $query->where('status', $status),
            )
            ->when($validated['search'] ?? null, static function ($query, string $search): void {
                $query->where(static function ($nested) use ($search): void {
                    $nested->where('ticket_code', 'like', '%'.$search.'%')
                        ->orWhere('customer_phone', 'like', '%'.$search.'%')
                        ->orWhere('device_name', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.warranty-claims.index', [
            'claims' => $claims,
            'approvalStatuses' => ServiceRequest::WARRANTY_APPROVAL_STATUSES,
            'progressStatuses' => ServiceRequest::WARRANTY_STATUSES,
        ]);
    }

    public function show(ServiceRequest $serviceRequest): View
    {
        abort_unless($serviceRequest->service_type === 'warranty', 404);

        $serviceRequest->load([
            'user',
            'device.variant.product',
            'device.order',
            'device.orderItem',
            'branch',
            'reviewer',
            'histories.actor',
        ]);

        $unitIndex = null;
        $siblingSummary = null;
        $device = $serviceRequest->device;

        if ($device !== null && $device->order_item_id !== null) {
            $siblings = Device::query()
                ->where('order_item_id', $device->order_item_id)
                ->whereNull('replaces_device_id')
                ->with(['serviceRequests' => static fn ($query) => $query
                    ->where('service_type', 'warranty')
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->where('warranty_approval_status', '!=', 'rejected')])
                ->orderBy('id')
                ->get();

            $position = $siblings->search(static fn (Device $item): bool => $item->id === $device->id);
            if ($position !== false) {
                $unitIndex = [
                    'position' => $position + 1,
                    'total' => $siblings->count(),
                ];
            }

            $siblingSummary = [
                'total' => $siblings->count(),
                'active' => $siblings->where('status', 'active')->count(),
                'returned' => $siblings->where('status', 'returned')->count(),
                'open_claims' => $siblings->filter(static fn (Device $item): bool => $item->serviceRequests->isNotEmpty())->count(),
            ];
        }

        return view('admin.warranty-claims.show', [
            'claim' => $serviceRequest,
            'unitIndex' => $unitIndex,
            'siblingSummary' => $siblingSummary,
        ]);
    }

    public function accept(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        abort_unless($serviceRequest->service_type === 'warranty', 404);

        $updatedClaim = DB::transaction(function () use ($request, $serviceRequest): ServiceRequest {
            $lockedClaim = ServiceRequest::query()
                ->lockForUpdate()
                ->findOrFail($serviceRequest->id);

            if ($lockedClaim->warranty_approval_status !== 'pending' || $lockedClaim->status !== 'pending_intake') {
                throw ValidationException::withMessages([
                    'status' => 'Phiếu bảo hành này đã được tiếp nhận hoặc xử lý trước đó.',
                ]);
            }

            $lockedClaim->forceFill(['status' => 'accepted'])->save();

            ServiceRequestHistory::query()->create([
                'service_request_id' => $lockedClaim->id,
                'actor_id' => $request->user()->getKey(),
                'from_status' => 'pending_intake',
                'to_status' => 'accepted',
                'customer_note' => 'Cửa hàng đã tiếp nhận yêu cầu bảo hành và đang kiểm tra điều kiện bảo hành.',
            ]);

            return $lockedClaim->fresh(['user', 'device.variant.product', 'branch']);
        }, attempts: 3);

        if ($updatedClaim->user !== null) {
            $updatedClaim->user->notify(new WarrantyRequestReviewedNotification($updatedClaim));
        }

        return redirect()
            ->route('admin.warranty-claims.show', $updatedClaim)
            ->with('success', "Đã tiếp nhận yêu cầu bảo hành {$updatedClaim->ticket_code} và gửi thông báo cho khách hàng.");
    }

    public function approve(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $validated = $request->validate([
            'imei' => ['nullable', 'string', 'max:30'],
            'serial_number' => ['nullable', 'string', 'max:100'],
        ]);

        $claim = $this->reviewClaim(
            $request,
            $serviceRequest,
            true,
            null,
            $validated['imei'] ?? null,
            $validated['serial_number'] ?? null,
        );

        return redirect()
            ->route('admin.warranty-claims.show', $claim)
            ->with('success', "Đã duyệt phiếu bảo hành {$claim->ticket_code} và gửi thông báo cho khách hàng.");
    }

    public function reject(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Vui lòng nhập hoặc chọn lý do từ chối bảo hành.',
            'rejection_reason.min' => 'Lý do từ chối cần tối thiểu 3 ký tự.',
        ]);

        $claim = $this->reviewClaim($request, $serviceRequest, false, trim($validated['rejection_reason']));

        return redirect()
            ->route('admin.warranty-claims.show', $claim)
            ->with('success', "Đã từ chối phiếu bảo hành {$claim->ticket_code} và gửi thông báo cho khách hàng.");
    }

    public function updateProgress(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        abort_unless($serviceRequest->service_type === 'warranty', 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['in_warranty', 'completed'])],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'parts_replaced' => ['nullable', 'string', 'max:2000'],
        ], [
            'status.required' => 'Vui lòng chọn bước tiến trình bảo hành tiếp theo.',
            'status.in' => 'Trạng thái tiến trình bảo hành không hợp lệ.',
        ]);

        $nextStatus = (string) $validated['status'];
        $rawNote = trim((string) ($validated['customer_note'] ?? ''));
        $partsReplaced = trim((string) ($validated['parts_replaced'] ?? ''));

        $customerNote = $rawNote !== ''
            ? $rawNote
            : ($nextStatus === 'in_warranty'
                ? 'Thiết bị đã được tiếp nhận và đang trong tiến trình kiểm tra, xử lý bảo hành.'
                : 'Thiết bị đã hoàn tất quá trình bảo hành và sẵn sàng bàn giao lại cho khách hàng.');

        $updatedClaim = DB::transaction(function () use ($request, $serviceRequest, $nextStatus, $customerNote, $partsReplaced): ServiceRequest {
            $lockedClaim = ServiceRequest::query()
                ->lockForUpdate()
                ->findOrFail($serviceRequest->id);

            if ($lockedClaim->warranty_approval_status !== 'approved') {
                throw ValidationException::withMessages([
                    'status' => 'Chỉ có thể cập nhật tiến trình cho phiếu bảo hành đã được duyệt.',
                ]);
            }

            $expectedNextStatus = self::WARRANTY_TRANSITIONS[$lockedClaim->status] ?? null;
            if ($expectedNextStatus !== $nextStatus) {
                throw ValidationException::withMessages([
                    'status' => 'Trạng thái chuyển đổi không đúng thứ tự tiến trình bảo hành.',
                ]);
            }

            $previousStatus = $lockedClaim->status;
            $updates = [
                'status' => $nextStatus,
            ];

            if ($partsReplaced !== '') {
                $updates['parts_replaced'] = $partsReplaced;
            }

            if ($nextStatus === 'completed') {
                $updates['completed_at'] = now();
            }

            $lockedClaim->forceFill($updates)->save();

            ServiceRequestHistory::query()->create([
                'service_request_id' => $lockedClaim->id,
                'actor_id' => $request->user()->getKey(),
                'from_status' => $previousStatus,
                'to_status' => $nextStatus,
                'customer_note' => $customerNote,
            ]);

            if ($nextStatus === 'completed' && $lockedClaim->device_id !== null) {
                DeviceServiceHistory::query()->firstOrCreate(
                    ['service_request_id' => $lockedClaim->id],
                    [
                        'device_id' => $lockedClaim->device_id,
                        'created_by' => $request->user()->getKey(),
                        'service_type' => 'warranty',
                        'description' => $customerNote,
                        'parts_replaced' => $lockedClaim->parts_replaced,
                        'serviced_at' => today(),
                    ],
                );
            }

            return $lockedClaim->fresh(['user', 'device.variant.product', 'branch']);
        }, attempts: 3);

        if ($updatedClaim->user !== null) {
            $updatedClaim->user->notify(new WarrantyRequestReviewedNotification($updatedClaim, $customerNote));
        }

        $statusLabel = $updatedClaim->warrantyStatusLabel($nextStatus);

        return redirect()
            ->route('admin.warranty-claims.show', $updatedClaim)
            ->with('success', "Đã cập nhật phiếu {$updatedClaim->ticket_code} sang trạng thái: {$statusLabel}.");
    }

    private function reviewClaim(
        Request $request,
        ServiceRequest $serviceRequest,
        bool $approved,
        ?string $rejectionReason = null,
        ?string $confirmedImei = null,
        ?string $confirmedSerial = null,
    ): ServiceRequest {
        abort_unless($serviceRequest->service_type === 'warranty', 404);

        $updatedClaim = DB::transaction(function () use ($request, $serviceRequest, $approved, $rejectionReason, $confirmedImei, $confirmedSerial): ServiceRequest {
            $lockedClaim = ServiceRequest::query()
                ->lockForUpdate()
                ->findOrFail($serviceRequest->id);

            if ($lockedClaim->warranty_approval_status !== 'pending') {
                throw ValidationException::withMessages([
                    'warranty_approval_status' => 'Phiếu bảo hành này đã được xử lý trước đó.',
                ]);
            }

            if ($lockedClaim->status !== 'accepted') {
                throw ValidationException::withMessages([
                    'warranty_approval_status' => 'Vui lòng xác nhận tiếp nhận yêu cầu trước khi duyệt hoặc từ chối bảo hành.',
                ]);
            }

            $normalizedImei = DeviceRegistrationService::normalizeImei($confirmedImei);
            $normalizedSerial = DeviceRegistrationService::normalizeSerial($confirmedSerial);

            if ($approved && $lockedClaim->device_id !== null && ($normalizedImei !== null || $normalizedSerial !== null)) {
                $lockedDevice = Device::query()->lockForUpdate()->find($lockedClaim->device_id);
                if ($lockedDevice !== null) {
                    $deviceUpdates = [];

                    if ($normalizedImei !== null && $lockedDevice->imei !== $normalizedImei) {
                        $duplicateImei = Device::query()
                            ->where('imei', $normalizedImei)
                            ->where('id', '!=', $lockedDevice->id)
                            ->exists();
                        if ($duplicateImei) {
                            throw ValidationException::withMessages([
                                'imei' => "IMEI {$normalizedImei} đã được gán cho một thiết bị khác.",
                            ]);
                        }
                        $deviceUpdates['imei'] = $normalizedImei;
                    }

                    if ($normalizedSerial !== null && $lockedDevice->serial_number !== $normalizedSerial) {
                        $duplicateSerial = Device::query()
                            ->where('serial_number', $normalizedSerial)
                            ->where('id', '!=', $lockedDevice->id)
                            ->exists();
                        if ($duplicateSerial) {
                            throw ValidationException::withMessages([
                                'serial_number' => "Số Serial {$normalizedSerial} đã được gán cho một thiết bị khác.",
                            ]);
                        }
                        $deviceUpdates['serial_number'] = $normalizedSerial;
                    }

                    if ($deviceUpdates !== []) {
                        $lockedDevice->forceFill($deviceUpdates)->save();
                    }
                }
            }

            $previousStatus = $lockedClaim->status;
            $nextStatus = $approved ? 'in_warranty' : 'cancelled';

            $lockedClaim->forceFill([
                'warranty_approval_status' => $approved ? 'approved' : 'rejected',
                'status' => $nextStatus,
                'imei' => $normalizedImei ?? $lockedClaim->imei,
                'serial_number' => $normalizedSerial ?? $lockedClaim->serial_number,
                'rejection_reason' => $approved ? null : $rejectionReason,
                'reviewed_by' => $request->user()->getKey(),
                'reviewed_at' => now(),
            ])->save();

            ServiceRequestHistory::query()->create([
                'service_request_id' => $lockedClaim->id,
                'actor_id' => $request->user()->getKey(),
                'from_status' => $previousStatus,
                'to_status' => $nextStatus,
                'customer_note' => $approved
                    ? 'Quản trị viên đã duyệt yêu cầu bảo hành. Thiết bị đang trong tiến trình bảo hành.'
                    : 'Quản trị viên đã từ chối yêu cầu bảo hành. Lý do: '.$rejectionReason,
            ]);

            return $lockedClaim->fresh(['user', 'device.variant.product', 'branch']);
        }, attempts: 3);

        if ($updatedClaim->user !== null) {
            $updatedClaim->user->notify(new WarrantyRequestReviewedNotification($updatedClaim));
        }

        return $updatedClaim;
    }
}
