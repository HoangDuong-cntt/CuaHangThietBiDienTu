<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Device;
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
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'approval_status' => ['nullable', Rule::in(array_keys(ServiceRequest::WARRANTY_APPROVAL_STATUSES))],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $claims = ServiceRequest::query()
            ->where('service_type', 'warranty')
            ->with(['user', 'device.variant.product', 'branch', 'reviewer'])
            ->when(
                $validated['approval_status'] ?? null,
                static fn ($query, string $status) => $query->where('warranty_approval_status', $status),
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
            $nextStatus = $approved ? 'accepted' : 'cancelled';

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
                    ? 'Quản trị viên đã duyệt yêu cầu bảo hành.'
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
