<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\DeviceServiceHistory;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\DeviceRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeviceManagementController extends Controller
{
    public function index(Request $request): View
    {
        $devices = Device::query()
            ->with(['variant.product', 'user', 'order', 'serviceHistories'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = trim((string) $request->input('search'));
                $query->where(function ($query) use ($search): void {
                    $query->where('serial_number', 'like', "%{$search}%")
                        ->orWhere('warranty_code', 'like', "%{$search}%")
                        ->orWhere('imei', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.devices.index', [
            'devices' => $devices,
            'variants' => ProductVariant::query()
                ->with('product')
                ->where('is_active', true)
                ->orderBy('sku')
                ->get(),
            'customers' => User::query()
                ->where('role', 'customer')
                ->orderByDesc('id')
                ->limit(200)
                ->get(['id', 'name', 'email', 'phone']),
        ]);
    }

    public function store(Request $request, DeviceRegistrationService $deviceRegistrationService): RedirectResponse
    {
        $request->merge([
            'serial_number' => DeviceRegistrationService::normalizeSerial($request->input('serial_number')),
            'imei' => DeviceRegistrationService::normalizeImei($request->input('imei')),
            'customer_phone' => DeviceRegistrationService::normalizePhone($request->input('customer_phone')),
        ]);

        $validated = $request->validate([
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'serial_number' => ['nullable', 'string', 'max:100', 'unique:devices,serial_number'],
            'imei' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]+$/', 'unique:devices,imei'],
            'customer_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9]{8,15}$/'],
            'customer_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'order_code' => ['nullable', 'string', 'max:50', 'exists:orders,order_code'],
            'warranty_started_at' => ['required', 'date', 'before_or_equal:today'],
            'warranty_months_snapshot' => ['required', 'integer', 'min:0', 'max:600'],
        ], [
            'customer_phone.regex' => 'Số điện thoại phải có từ 8 đến 15 chữ số.',
            'order_code.exists' => 'Không tìm thấy mã đơn hàng này.',
        ]);

        $variant = ProductVariant::query()->with('product')->findOrFail($validated['product_variant_id']);

        DB::transaction(function () use ($validated, $variant, $request, $deviceRegistrationService): void {
            $order = isset($validated['order_code'])
                ? Order::query()
                    ->where('order_code', strtoupper($validated['order_code']))
                    ->lockForUpdate()
                    ->firstOrFail()
                : null;
            $orderItem = null;
            $userId = $validated['customer_user_id'] ?? null;

            if ($order !== null) {
                if (! in_array($order->status, ['delivered', 'completed'], true)) {
                    throw ValidationException::withMessages([
                        'order_code' => 'Chỉ liên kết thiết bị với đơn hàng đã giao.',
                    ]);
                }

                if (DeviceRegistrationService::normalizePhone($order->receiver_phone) !== $validated['customer_phone']) {
                    throw ValidationException::withMessages([
                        'customer_phone' => 'Số điện thoại không khớp với số nhận hàng của đơn.',
                    ]);
                }

                if ($userId !== null && (int) $userId !== (int) $order->user_id) {
                    throw ValidationException::withMessages([
                        'customer_user_id' => 'Tài khoản khách không khớp với chủ đơn hàng.',
                    ]);
                }

                $userId = (int) $order->user_id;
                $matchingItems = $order->items()
                    ->where('product_variant_id', $variant->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                $orderItem = $matchingItems->first(
                    static fn ($item): bool => $item->devices()->whereNull('replaces_device_id')->count() < $item->quantity,
                );

                if ($orderItem === null) {
                    throw ValidationException::withMessages([
                        'order_code' => 'Đơn không còn dòng sản phẩm phù hợp để liên kết thiết bị.',
                    ]);
                }
            } elseif ($userId !== null) {
                $customer = User::query()->findOrFail($userId);
                $accountPhones = $customer->orders()
                    ->pluck('receiver_phone')
                    ->push($customer->phone)
                    ->map(static fn (?string $phone): string => DeviceRegistrationService::normalizePhone($phone))
                    ->filter();

                if (! $accountPhones->contains($validated['customer_phone'])) {
                    throw ValidationException::withMessages([
                        'customer_user_id' => 'Số điện thoại không khớp với tài khoản khách đã chọn.',
                    ]);
                }
            }

            $startedAt = Carbon::parse($validated['warranty_started_at'])->startOfDay();
            $months = (int) $validated['warranty_months_snapshot'];

            Device::query()->create([
                'product_variant_id' => $variant->id,
                'order_id' => $order?->getKey(),
                'order_item_id' => $orderItem?->getKey(),
                'user_id' => $userId,
                'registered_by' => $request->user()->getKey(),
                'customer_phone' => $validated['customer_phone'],
                'serial_number' => $validated['serial_number'] ?? null,
                'imei' => $validated['imei'] ?? null,
                'warranty_code' => $deviceRegistrationService->generateWarrantyCode(),
                'status' => 'active',
                'warranty_started_at' => $startedAt->toDateString(),
                'warranty_months_snapshot' => $months,
                'warranty_expires_at' => $startedAt->copy()->addMonths($months)->toDateString(),
            ]);
        });

        return redirect()->route('admin.devices.index')
            ->with('status', 'Đã đăng ký thiết bị bảo hành.');
    }

    public function updateIdentifiers(Request $request, Device $device): RedirectResponse
    {
        $normalizedIdentifiers = [];
        if ($request->exists('serial_number')) {
            $normalizedIdentifiers['serial_number'] = DeviceRegistrationService::normalizeSerial($request->input('serial_number'));
        }
        if ($request->exists('imei')) {
            $normalizedIdentifiers['imei'] = DeviceRegistrationService::normalizeImei($request->input('imei'));
        }
        $request->merge($normalizedIdentifiers);
        $validated = $request->validate([
            'serial_number' => ['sometimes', 'nullable', 'string', 'max:100', Rule::unique('devices', 'serial_number')->ignore($device)],
            'imei' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/^[0-9]+$/', Rule::unique('devices', 'imei')->ignore($device)],
        ]);

        $device->forceFill($validated)->save();

        return redirect()->route('admin.devices.index')
            ->with('status', 'Đã cập nhật serial/IMEI cho thiết bị.');
    }

    public function markReturned(Request $request, Device $device): RedirectResponse
    {
        $validated = $request->validate([
            'lock_reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        DB::transaction(function () use ($device, $request, $validated): void {
            $lockedDevice = Device::query()->lockForUpdate()->findOrFail($device->getKey());
            if ($lockedDevice->status !== 'active') {
                throw ValidationException::withMessages([
                    'lock_reason' => 'Chỉ có thể khóa thiết bị đang hoạt động.',
                ]);
            }

            $lockedDevice->forceFill([
                'status' => 'returned',
                'locked_at' => now(),
                'locked_by' => $request->user()->getKey(),
                'lock_reason' => $validated['lock_reason'],
            ])->save();
        });

        return redirect()->route('admin.devices.index')
            ->with('status', 'Đã khóa mã bảo hành do trả hàng.');
    }

    public function replace(Request $request, Device $device, DeviceRegistrationService $deviceRegistrationService): RedirectResponse
    {
        $request->merge([
            'serial_number' => DeviceRegistrationService::normalizeSerial($request->input('serial_number')),
            'imei' => DeviceRegistrationService::normalizeImei($request->input('imei')),
        ]);
        $validated = $request->validate([
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'serial_number' => ['nullable', 'string', 'max:100', 'unique:devices,serial_number'],
            'imei' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]+$/', 'unique:devices,imei'],
            'lock_reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $replacementVariant = ProductVariant::query()
            ->with('product')
            ->where('is_active', true)
            ->findOrFail($validated['product_variant_id']);

        DB::transaction(function () use ($device, $request, $validated, $replacementVariant, $deviceRegistrationService): void {
            $oldDevice = Device::query()->lockForUpdate()->findOrFail($device->getKey());
            if ($oldDevice->status !== 'active') {
                throw ValidationException::withMessages([
                    'lock_reason' => 'Chỉ có thể đổi thiết bị đang hoạt động.',
                ]);
            }

            $oldDevice->forceFill([
                'status' => 'replaced',
                'locked_at' => now(),
                'locked_by' => $request->user()->getKey(),
                'lock_reason' => $validated['lock_reason'],
            ])->save();

            Device::query()->create([
                'product_variant_id' => $replacementVariant->getKey(),
                'order_id' => $oldDevice->order_id,
                'order_item_id' => $oldDevice->order_item_id,
                'user_id' => $oldDevice->user_id,
                'registered_by' => $request->user()->getKey(),
                'customer_phone' => $oldDevice->customer_phone,
                'serial_number' => $validated['serial_number'] ?? null,
                'imei' => $validated['imei'] ?? null,
                'warranty_code' => $deviceRegistrationService->generateWarrantyCode(),
                'status' => 'active',
                'replaces_device_id' => $oldDevice->getKey(),
                'warranty_started_at' => $oldDevice->warranty_started_at,
                'warranty_months_snapshot' => $oldDevice->warranty_months_snapshot,
                'warranty_expires_at' => $oldDevice->warranty_expires_at,
            ]);
        });

        return redirect()->route('admin.devices.index')
            ->with('status', 'Đã khóa mã cũ và cấp mã mới. Hạn bảo hành được giữ nguyên.');
    }

    public function storeServiceHistory(Request $request, Device $device): RedirectResponse
    {
        $validated = $request->validate([
            'service_type' => ['required', 'in:repair,cleaning,maintenance,parts_replacement'],
            'description' => ['required', 'string', 'max:5000'],
            'parts_replaced' => ['nullable', 'string', 'max:2000'],
            'serviced_at' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'service_type.required' => 'Vui lòng chọn loại dịch vụ.',
            'description.required' => 'Vui lòng nhập nội dung công việc.',
        ]);

        DeviceServiceHistory::query()->create([
            ...$validated,
            'device_id' => $device->getKey(),
            'created_by' => $request->user()->getKey(),
        ]);

        return redirect()->route('admin.devices.index')
            ->with('status', 'Đã thêm lịch sử dịch vụ cho thiết bị.');
    }
}
