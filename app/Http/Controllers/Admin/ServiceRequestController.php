<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestHistory;
use App\Models\User;
use App\Services\ServiceRequestWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceRequestController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:'.implode(',', array_keys(ServiceRequest::STATUSES))],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $serviceRequests = ServiceRequest::query()
            ->with(['user', 'branch', 'appointmentSlot', 'assignedTechnician'])
            ->when(
                $validated['status'] ?? null,
                static fn ($query, string $status) => $query->where('status', $status),
            )
            ->when(
                $validated['branch_id'] ?? null,
                static fn ($query, int|string $branchId) => $query->where('branch_id', (int) $branchId),
            )
            ->when($validated['search'] ?? null, static function ($query, string $search): void {
                $query->where(static function ($query) use ($search): void {
                    $query->where('ticket_code', 'like', '%'.$search.'%')
                        ->orWhere('customer_phone', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.service-requests.index', [
            'serviceRequests' => $serviceRequests,
            'branches' => Branch::query()->orderBy('name')->get(),
            'statuses' => ServiceRequest::STATUSES,
        ]);
    }

    public function show(ServiceRequest $serviceRequest, ServiceRequestWorkflow $workflow): View
    {
        $serviceRequest->load([
            'user',
            'branch',
            'appointmentSlot.branch',
            'device.variant.product',
            'assignedTechnician',
            'histories.actor',
            'attachments',
        ]);

        $nextStatuses = array_filter(
            ServiceRequest::STATUSES,
            static fn (string $label, string $status): bool => $workflow->canTransition($serviceRequest, $status),
            ARRAY_FILTER_USE_BOTH,
        );

        return view('admin.service-requests.show', [
            'serviceRequest' => $serviceRequest,
            'nextStatuses' => $nextStatuses,
            'technicians' => User::query()
                ->whereIn('role', ['admin', 'staff'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function updateStatus(
        Request $request,
        ServiceRequest $serviceRequest,
        ServiceRequestWorkflow $workflow,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(ServiceRequest::STATUSES))],
            'internal_note' => ['nullable', 'string', 'max:2000'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'parts_replaced' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validated['status'] === 'cancelled' && trim((string) ($validated['internal_note'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'internal_note' => 'Vui lòng ghi lý do hủy phiếu.',
            ]);
        }

        $workflow->transition(
            $serviceRequest,
            $validated['status'],
            $request->user(),
            $validated['internal_note'] ?? null,
            $validated['customer_note'] ?? null,
            $validated['parts_replaced'] ?? null,
        );

        return redirect()
            ->route('admin.service-requests.show', $serviceRequest)
            ->with('success', 'Đã cập nhật trạng thái phiếu dịch vụ.');
    }

    public function sendQuote(
        Request $request,
        ServiceRequest $serviceRequest,
        ServiceRequestWorkflow $workflow,
    ): RedirectResponse {
        $validated = $request->validate([
            'labor_amount' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'parts_amount' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'parts_required' => ['nullable', 'boolean'],
            'parts_description' => ['nullable', 'required_if:parts_required,1', 'string', 'max:2000'],
            'quote_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $workflow->sendQuote($serviceRequest, [
            'labor_amount' => $validated['labor_amount'],
            'parts_amount' => $validated['parts_amount'],
            'parts_description' => $validated['parts_description'] ?? null,
            'quote_note' => $validated['quote_note'] ?? null,
            'parts_required' => $request->boolean('parts_required'),
        ], $request->user());

        return redirect()
            ->route('admin.service-requests.show', $serviceRequest)
            ->with('success', 'Đã gửi báo giá chờ khách xác nhận.');
    }

    public function assignTechnician(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $validated = $request->validate([
            'assigned_technician_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $technician = isset($validated['assigned_technician_id'])
            ? User::query()->findOrFail($validated['assigned_technician_id'])
            : null;

        if ($technician !== null && (! $technician->isStaff() || ! $technician->is_active)) {
            throw ValidationException::withMessages([
                'assigned_technician_id' => 'Chỉ có thể phân công cho nhân viên đang hoạt động.',
            ]);
        }

        DB::transaction(function () use ($request, $serviceRequest, $technician): void {
            $lockedRequest = ServiceRequest::query()
                ->lockForUpdate()
                ->findOrFail($serviceRequest->id);
            $previousTechnicianId = $lockedRequest->assigned_technician_id;
            $lockedRequest->assigned_technician_id = $technician?->id;
            $lockedRequest->save();

            if ($previousTechnicianId !== $lockedRequest->assigned_technician_id) {
                ServiceRequestHistory::query()->create([
                    'service_request_id' => $lockedRequest->id,
                    'actor_id' => $request->user()->id,
                    'from_status' => $lockedRequest->status,
                    'to_status' => $lockedRequest->status,
                    'internal_note' => $technician === null
                        ? 'Đã gỡ phân công kỹ thuật viên.'
                        : 'Đã phân công kỹ thuật viên: '.$technician->name.'.',
                ]);
            }
        });

        return redirect()
            ->route('admin.service-requests.show', $serviceRequest)
            ->with('success', 'Đã cập nhật phân công kỹ thuật viên.');
    }
}
