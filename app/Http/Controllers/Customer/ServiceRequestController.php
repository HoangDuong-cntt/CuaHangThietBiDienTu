<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ServiceAppointmentSlot;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestAttachment;
use App\Models\ServiceRequestHistory;
use App\Models\User;
use App\Services\ServiceRequestWorkflow;
use App\Services\VietnamAddressService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ServiceRequestController extends Controller
{
    public function index(Request $request): View
    {
        $serviceRequests = $request->user()
            ->serviceRequests()
            ->with(['appointmentSlot.branch', 'assignedTechnician'])
            ->latest()
            ->paginate(15);

        return view('store.service-requests.index', [
            'serviceRequests' => $serviceRequests,
        ]);
    }

    public function create(Request $request): View
    {
        $slots = ServiceAppointmentSlot::query()
            ->with('branch')
            ->withCount([
                'serviceRequests as booked_count' => static fn ($query) => $query->where('status', '!=', 'cancelled'),
            ])
            ->where('is_active', true)
            ->where('starts_at', '>', now())
            ->whereHas('branch', static fn ($query) => $query->where('is_active', true))
            ->orderBy('starts_at')
            ->get()
            ->filter(static fn (ServiceAppointmentSlot $slot): bool => $slot->booked_count < $slot->capacity);
        $requestedDeviceId = filter_var(
            $request->query('device_id'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        );
        $selectedDeviceId = $requestedDeviceId === false
            ? null
            : $request->user()->devices()
                ->where('status', 'active')
                ->whereKey($requestedDeviceId)
                ->value('id');

        return view('store.service-requests.create', [
            'slots' => $slots,
            'devices' => $request->user()->devices()
                ->where('status', 'active')
                ->with('variant.product')
                ->latest()
                ->get(),
            'selectedDeviceId' => $selectedDeviceId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service_appointment_slot_id' => ['required', 'integer', 'exists:service_appointment_slots,id'],
            'service_type' => ['required', 'in:repair,cleaning,maintenance'],
            'device_id' => ['nullable', 'integer', 'min:1'],
            'manual_device_name' => ['required_without:device_id', 'nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'imei' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]+$/'],
            'customer_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\s().-]+$/'],
            'description' => ['required', 'string', 'max:5000'],
            'service_address' => ['nullable', 'string', 'max:2000'],
            'service_province' => ['nullable', 'string', 'max:100'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $user = $request->user();
        $device = null;
        if (! empty($validated['device_id'])) {
            $device = $user->devices()
                ->with('variant.product')
                ->where('status', 'active')
                ->whereKey($validated['device_id'])
                ->first();

            if ($device === null) {
                throw ValidationException::withMessages([
                    'device_id' => 'Thiết bị không thuộc tài khoản của bạn hoặc mã bảo hành đã bị khóa.',
                ]);
            }
        }

        $phone = preg_replace('/\D+/', '', $validated['customer_phone']) ?? '';
        if (strlen($phone) < 9 || strlen($phone) > 15) {
            throw ValidationException::withMessages([
                'customer_phone' => 'Vui lòng nhập số điện thoại hợp lệ.',
            ]);
        }

        $ticketCode = 'BT-'.Str::upper(Str::random(10));
        $storedPaths = [];

        try {
            $serviceRequest = DB::transaction(function () use (
                $request,
                $validated,
                $user,
                $device,
                $phone,
                $ticketCode,
                &$storedPaths,
            ): ServiceRequest {
                $slot = ServiceAppointmentSlot::query()
                    ->with('branch')
                    ->lockForUpdate()
                    ->findOrFail($validated['service_appointment_slot_id']);

                if (! $slot->is_active || ! $slot->branch?->is_active || $slot->starts_at->isPast()) {
                    throw ValidationException::withMessages([
                        'service_appointment_slot_id' => 'Khung giờ này không còn nhận lịch.',
                    ]);
                }

                $bookedCount = $slot->serviceRequests()
                    ->where('status', '!=', 'cancelled')
                    ->count();

                if ($bookedCount >= $slot->capacity) {
                    throw ValidationException::withMessages([
                        'service_appointment_slot_id' => 'Khung giờ đã đủ công suất. Vui lòng chọn giờ khác.',
                    ]);
                }

                $serviceAddress = trim((string) ($validated['service_address'] ?? ''));
                $serviceProvince = trim((string) ($validated['service_province'] ?? ''));
                if (in_array($slot->method, ['ship_in', 'home_visit'], true) && $serviceAddress === '') {
                    throw ValidationException::withMessages([
                        'service_address' => 'Vui lòng nhập địa chỉ nhận hoặc hỗ trợ thiết bị.',
                    ]);
                }

                if ($slot->method === 'home_visit') {
                    if ($serviceProvince === '') {
                        throw ValidationException::withMessages([
                            'service_province' => 'Vui lòng nhập tỉnh/thành cần hỗ trợ tại nhà.',
                        ]);
                    }

                    $serviceProvince = VietnamAddressService::normalizeTo34($serviceProvince);
                    $branchProvince = VietnamAddressService::normalizeTo34((string) $slot->branch->province);
                    if (VietnamAddressService::toSlug($serviceProvince) !== VietnamAddressService::toSlug($branchProvince)) {
                        throw ValidationException::withMessages([
                            'service_province' => 'Dịch vụ tại nhà chỉ hỗ trợ trong tỉnh/thành của chi nhánh đã chọn.',
                        ]);
                    }
                } else {
                    $serviceProvince = '';
                }

                $deviceName = $device !== null
                    ? $device->variant?->product?->name ?? $device->variant?->sku ?? 'Thiết bị đã đăng ký'
                    : trim((string) ($validated['manual_device_name'] ?? ''));
                $serialNumber = $device?->serial_number ?? trim((string) ($validated['serial_number'] ?? ''));
                $imei = $device?->imei ?? trim((string) ($validated['imei'] ?? ''));
                $requiresQuote = $device === null || $device->warranty_expires_at->lt(today());

                $serviceRequest = ServiceRequest::query()->create([
                    'ticket_code' => $ticketCode,
                    'user_id' => $user->id,
                    'device_id' => $device?->id,
                    'service_appointment_slot_id' => $slot->id,
                    'branch_id' => $slot->branch_id,
                    'service_type' => $validated['service_type'],
                    'service_method' => $slot->method,
                    'status' => 'pending_intake',
                    'device_name' => $deviceName,
                    'serial_number' => $serialNumber !== '' ? $serialNumber : null,
                    'imei' => $imei !== '' ? $imei : null,
                    'customer_phone' => $phone,
                    'description' => trim($validated['description']),
                    'service_address' => $serviceAddress !== '' ? $serviceAddress : null,
                    'service_province' => $serviceProvince !== '' ? $serviceProvince : null,
                    'requires_quote' => $requiresQuote,
                ]);

                ServiceRequestHistory::query()->create([
                    'service_request_id' => $serviceRequest->id,
                    'actor_id' => $user->id,
                    'to_status' => 'pending_intake',
                ]);

                foreach ($request->file('photos', []) as $photo) {
                    $path = $photo->store('service-requests/'.$ticketCode, 'local');
                    if (! is_string($path)) {
                        throw ValidationException::withMessages([
                            'photos' => 'Không thể lưu ảnh đính kèm. Vui lòng thử lại.',
                        ]);
                    }

                    $storedPaths[] = $path;
                    $serviceRequest->attachments()->create([
                        'uploaded_by' => $user->id,
                        'path' => $path,
                        'original_name' => 'anh-dinh-kem.'.$photo->extension(),
                        'mime_type' => (string) $photo->getMimeType(),
                        'size' => (int) $photo->getSize(),
                    ]);
                }

                return $serviceRequest;
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                try {
                    if (! Storage::disk('local')->delete($storedPaths)) {
                        Log::error('Không thể dọn ảnh phiếu dịch vụ sau khi transaction thất bại.', [
                            'ticket_code' => $ticketCode,
                            'paths' => $storedPaths,
                        ]);
                    }
                } catch (Throwable $cleanupException) {
                    Log::error('Lỗi khi dọn ảnh phiếu dịch vụ sau khi transaction thất bại.', [
                        'ticket_code' => $ticketCode,
                        'paths' => $storedPaths,
                        'exception' => $cleanupException,
                    ]);
                }
            }

            throw $exception;
        }

        return redirect()
            ->route('service-requests.show', $serviceRequest->ticket_code)
            ->with('success', 'Đã gửi yêu cầu dịch vụ. Mã phiếu của bạn là '.$serviceRequest->ticket_code.'.');
    }

    public function show(Request $request, string $ticketCode): View
    {
        $serviceRequest = $request->user()
            ->serviceRequests()
            ->with([
                'appointmentSlot.branch',
                'assignedTechnician',
                'histories.actor',
                'attachments',
            ])
            ->where('ticket_code', mb_strtoupper(trim($ticketCode)))
            ->firstOrFail();

        return view('store.service-requests.show', [
            'serviceRequest' => $serviceRequest,
        ]);
    }

    public function trackingForm(): View
    {
        return view('store.service-requests.track');
    }

    public function track(Request $request): View
    {
        $validated = $request->validate([
            'ticket_code' => ['required', 'string', 'max:20'],
            'customer_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\s().-]+$/'],
        ]);

        $phone = preg_replace('/\D+/', '', $validated['customer_phone']) ?? '';
        $serviceRequest = ServiceRequest::query()
            ->select([
                'id',
                'ticket_code',
                'service_appointment_slot_id',
                'branch_id',
                'service_type',
                'service_method',
                'status',
                'created_at',
            ])
            ->with([
                'appointmentSlot:id,branch_id,starts_at,ends_at,method',
                'branch:id,name',
                'histories' => static fn ($query) => $query->select([
                    'id',
                    'service_request_id',
                    'from_status',
                    'to_status',
                    'customer_note',
                    'created_at',
                ]),
            ])
            ->where('ticket_code', mb_strtoupper(trim($validated['ticket_code'])))
            ->where('customer_phone', $phone)
            ->first();

        return view('store.service-requests.track', [
            'serviceRequest' => $serviceRequest,
            'searched' => true,
        ]);
    }

    public function respondToQuote(
        Request $request,
        string $ticketCode,
        ServiceRequestWorkflow $workflow,
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $serviceRequest = $request->user()
            ->serviceRequests()
            ->where('ticket_code', mb_strtoupper(trim($ticketCode)))
            ->firstOrFail();

        $updatedRequest = $workflow->respondToQuote(
            $serviceRequest,
            $request->user(),
            $validated['decision'] === 'approve',
            $validated['note'] ?? null,
        );

        $message = $updatedRequest->status === 'cancelled'
            ? 'Bạn đã từ chối báo giá và phiếu đã được hủy.'
            : 'Đã ghi nhận xác nhận báo giá của bạn.';

        return redirect()
            ->route('service-requests.show', $updatedRequest->ticket_code)
            ->with('success', $message);
    }

    public function downloadAttachment(
        Request $request,
        ServiceRequestAttachment $attachment,
    ): StreamedResponse {
        $user = $request->user();
        $serviceRequest = $attachment->serviceRequest;
        $isOwner = $serviceRequest->user_id === $user->id;
        $isAuthorizedStaff = $user instanceof User
            && $user->isStaff()
            && $user->hasAnyPermission(['manage_service_requests', 'manage_orders']);

        abort_unless($isOwner || $isAuthorizedStaff, 403);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->download($attachment->path, $attachment->original_name);
    }
}
