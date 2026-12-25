<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Device;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestHistory;
use App\Services\DeviceRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WarrantyClaimController extends Controller
{
    public function index(Request $request): View
    {
        $claims = $request->user()
            ->serviceRequests()
            ->where('service_type', 'warranty')
            ->with(['device.variant.product', 'branch'])
            ->latest()
            ->paginate(15);

        return view('store.warranty-claims.index', [
            'claims' => $claims,
        ]);
    }

    public function create(Request $request): View
    {
        $devices = $request->user()->devices()
            ->where('status', 'active')
            ->whereDate('warranty_expires_at', '>=', today())
            ->with([
                'variant.product',
                'order',
                'orderItem',
                'serviceRequests' => static fn ($query) => $query
                    ->where('service_type', 'warranty')
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->where('warranty_approval_status', '!=', 'rejected')
                    ->latest('id'),
            ])
            ->orderByDesc('order_id')
            ->orderBy('order_item_id')
            ->orderBy('id')
            ->get();

        $unitIndexes = $this->computeUnitIndexes($devices);

        $requestedDeviceId = filter_var(
            $request->query('device_id'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        );

        $eligibleDevices = $devices->filter(
            static fn (Device $device): bool => $device->serviceRequests->isEmpty(),
        );

        $selectedDeviceId = $requestedDeviceId !== false
            && $eligibleDevices->contains('id', $requestedDeviceId)
            ? $requestedDeviceId
            : $eligibleDevices->first()?->id;

        $branches = Branch::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $groupedDevices = $devices->groupBy(
            static fn (Device $device): string => $device->order?->order_code ?? 'Khác',
        );

        return view('store.warranty-claims.create', [
            'devices' => $devices,
            'groupedDevices' => $groupedDevices,
            'unitIndexes' => $unitIndexes,
            'selectedDeviceId' => $selectedDeviceId,
            'branches' => $branches,
            'defaultBranchId' => $branches->first()?->id,
            'issueCategories' => ServiceRequest::ISSUE_CATEGORIES,
            'warrantyMethods' => ServiceRequest::WARRANTY_METHODS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'device_id' => ['required', 'integer'],
            'reported_imei' => ['nullable', 'string', 'max:30'],
            'reported_serial' => ['nullable', 'string', 'max:100'],
            'issue_category' => ['required', Rule::in(array_keys(ServiceRequest::ISSUE_CATEGORIES))],
            'service_method' => ['required', Rule::in(array_keys(ServiceRequest::WARRANTY_METHODS))],
            'branch_id' => [
                Rule::requiredIf(fn (): bool => $request->input('service_method') === 'branch_dropoff'),
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('is_active', true),
            ],
            'customer_phone' => ['required', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'device_id.required' => 'Vui lòng chọn thiết bị cần bảo hành.',
            'issue_category.required' => 'Vui lòng chọn tình trạng lỗi cần bảo hành.',
            'service_method.required' => 'Vui lòng chọn hình thức tiếp nhận bảo hành.',
            'branch_id.required' => 'Vui lòng chọn chi nhánh tiếp nhận.',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại liên hệ.',
        ]);

        /** @var Device|null $device */
        $device = $request->user()->devices()
            ->with('variant.product')
            ->whereKey((int) $validated['device_id'])
            ->first();

        if ($device === null) {
            throw ValidationException::withMessages([
                'device_id' => 'Thiết bị không hợp lệ hoặc không thuộc tài khoản của bạn.',
            ]);
        }

        if ($device->status !== 'active' || $device->warranty_expires_at === null || $device->warranty_expires_at->lt(today())) {
            throw ValidationException::withMessages([
                'device_id' => 'Thiết bị này không còn trong thời hạn hoặc trạng thái được bảo hành.',
            ]);
        }

        $existingOpenClaim = $device->serviceRequests()
            ->where('service_type', 'warranty')
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->where('warranty_approval_status', '!=', 'rejected')
            ->first();

        if ($existingOpenClaim !== null) {
            throw ValidationException::withMessages([
                'device_id' => "Thiết bị này đang có phiếu bảo hành {$existingOpenClaim->ticket_code} chưa hoàn tất. Vui lòng chọn máy khác.",
            ]);
        }

        $claim = DB::transaction(function () use ($request, $validated, $device): ServiceRequest {
            do {
                $ticketCode = 'BH-'.strtoupper(Str::random(7));
            } while (ServiceRequest::query()->where('ticket_code', $ticketCode)->exists());

            $description = trim((string) ($validated['description'] ?? ''));
            if ($description === '') {
                $description = ServiceRequest::ISSUE_CATEGORIES[$validated['issue_category']];
            }

            $productName = $device->variant?->product?->name ?? 'Thiết bị';
            $sku = $device->variant?->sku;
            $deviceName = $sku ? "{$productName} ({$sku})" : $productName;
            $imei = $device->imei ?: DeviceRegistrationService::normalizeImei($validated['reported_imei'] ?? null);
            $serialNumber = $device->serial_number ?: DeviceRegistrationService::normalizeSerial($validated['reported_serial'] ?? null);

            $serviceRequest = ServiceRequest::query()->create([
                'ticket_code' => $ticketCode,
                'user_id' => $request->user()->id,
                'device_id' => $device->id,
                'service_appointment_slot_id' => null,
                'branch_id' => $validated['branch_id'] ?? null,
                'service_type' => 'warranty',
                'issue_category' => $validated['issue_category'],
                'service_method' => $validated['service_method'],
                'status' => 'pending_intake',
                'warranty_approval_status' => 'pending',
                'device_name' => $deviceName,
                'serial_number' => $serialNumber,
                'imei' => $imei,
                'customer_phone' => trim($validated['customer_phone']),
                'description' => $description,
            ]);

            ServiceRequestHistory::query()->create([
                'service_request_id' => $serviceRequest->id,
                'actor_id' => $request->user()->id,
                'from_status' => null,
                'to_status' => 'pending_intake',
                'customer_note' => 'Khách hàng đã gửi phiếu yêu cầu bảo hành, đang chờ quản trị viên xét duyệt.',
            ]);

            return $serviceRequest;
        });

        return redirect()
            ->route('warranty-claims.show', $claim->ticket_code)
            ->with('success', "Đã gửi phiếu yêu cầu bảo hành {$claim->ticket_code}. Vui lòng chờ quản trị viên xét duyệt.");
    }

    /**
     * @param  Collection<int, Device>  $devices
     * @return array<int, array{position: int, total: int}>
     */
    private function computeUnitIndexes($devices): array
    {
        $orderItemIds = $devices->pluck('order_item_id')->filter()->unique()->values();
        if ($orderItemIds->isEmpty()) {
            return [];
        }

        $siblingGroups = Device::query()
            ->whereIn('order_item_id', $orderItemIds)
            ->whereNull('replaces_device_id')
            ->orderBy('id')
            ->get(['id', 'order_item_id'])
            ->groupBy('order_item_id');

        $indexes = [];
        foreach ($siblingGroups as $siblings) {
            $total = $siblings->count();
            foreach ($siblings->values() as $position => $sibling) {
                $indexes[$sibling->id] = [
                    'position' => $position + 1,
                    'total' => $total,
                ];
            }
        }

        return $indexes;
    }

    public function show(Request $request, ServiceRequest $serviceRequest): View
    {
        abort_unless(
            $serviceRequest->user_id === $request->user()->id && $serviceRequest->service_type === 'warranty',
            404
        );

        $serviceRequest->load([
            'device.variant.product',
            'branch',
            'reviewer',
            'histories.actor',
        ]);

        return view('store.warranty-claims.show', [
            'claim' => $serviceRequest,
        ]);
    }
}
