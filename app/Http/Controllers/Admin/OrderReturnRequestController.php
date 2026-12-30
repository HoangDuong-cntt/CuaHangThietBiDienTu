<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderReturnStatusMail;
use App\Models\Branch;
use App\Models\Device;
use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\OrderReturnRequestHistory;
use App\Models\OrderReturnRequestItem;
use App\Models\UsedDeviceUnit;
use App\Notifications\OrderReturnStatusNotification;
use App\Services\InventoryAlertService;
use App\Services\LoyaltyLedgerService;
use App\Services\OrderReturnService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class OrderReturnRequestController extends Controller
{
    public function index(Request $request, OrderReturnService $orderReturnService): View
    {
        $this->authorizeStaff($request);

        $statusFilter = trim((string) $request->query('status', ''));
        $typeFilter = trim((string) $request->query('request_type', ''));
        $branchFilter = $request->integer('received_branch_id');
        $search = trim((string) $request->query('q', ''));

        $query = OrderReturnRequest::query()
            ->with([
                'order.user',
                'receivedBranch',
                'items.orderItem.usedUnit',
                'items.orderItem.devices' => static fn ($deviceQuery) => $deviceQuery
                    ->whereNull('replaces_device_id')
                    ->orderBy('id')
                    ->with(['serviceRequests' => static fn ($srQuery) => $srQuery
                        ->where('service_type', 'warranty')
                        ->whereNotIn('status', ['completed', 'cancelled'])
                        ->where('warranty_approval_status', '!=', 'rejected')
                        ->latest('id')]),
                'histories.actor',
            ]);

        if ($statusFilter === 'received_pending_inspect') {
            $query->where('status', OrderReturnRequest::STATUS_RECEIVED)
                ->whereHas('items', static fn ($itemQuery) => $itemQuery->whereNull('inspected_at'));
        } elseif ($statusFilter === 'inspected_ready') {
            $query->where('status', OrderReturnRequest::STATUS_RECEIVED)
                ->whereHas('items')
                ->whereDoesntHave('items', static fn ($itemQuery) => $itemQuery->whereNull('inspected_at'));
        } elseif ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        if ($typeFilter !== '') {
            $query->where('request_type', $typeFilter);
        }

        if ($branchFilter > 0) {
            $query->where('received_branch_id', $branchFilter);
        }

        if ($search !== '') {
            $query->where(static function ($searchQuery) use ($search): void {
                if (ctype_digit($search)) {
                    $searchQuery->orWhere('id', (int) $search);
                }

                $searchQuery->orWhereHas('order', static function ($orderQuery) use ($search): void {
                    $orderQuery->where('order_code', 'like', '%'.$search.'%')
                        ->orWhereHas('user', static function ($userQuery) use ($search): void {
                            $userQuery->where('name', 'like', '%'.$search.'%')
                                ->orWhere('email', 'like', '%'.$search.'%');
                        });
                });
            });
        }

        $returnRequests = $query
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $refundSummaries = [];
        foreach ($returnRequests as $returnRequest) {
            $allInspected = $returnRequest->items->isNotEmpty()
                && ! $returnRequest->items->contains(static fn (OrderReturnRequestItem $item): bool => $item->inspected_at === null);

            if ($returnRequest->status === OrderReturnRequest::STATUS_RECEIVED && $allInspected && $returnRequest->order !== null) {
                $refundSummaries[$returnRequest->id] = $orderReturnService->calculateRefundSummary(
                    $returnRequest->order,
                    $returnRequest,
                );
            }
        }

        $statusCounts = [
            'all' => OrderReturnRequest::query()->count(),
            'requested' => OrderReturnRequest::query()->where('status', OrderReturnRequest::STATUS_REQUESTED)->count(),
            'approved' => OrderReturnRequest::query()->where('status', OrderReturnRequest::STATUS_APPROVED)->count(),
            'received' => OrderReturnRequest::query()->where('status', OrderReturnRequest::STATUS_RECEIVED)->count(),
            'received_pending_inspect' => OrderReturnRequest::query()
                ->where('status', OrderReturnRequest::STATUS_RECEIVED)
                ->whereHas('items', static fn ($itemQuery) => $itemQuery->whereNull('inspected_at'))
                ->count(),
            'inspected_ready' => OrderReturnRequest::query()
                ->where('status', OrderReturnRequest::STATUS_RECEIVED)
                ->whereHas('items')
                ->whereDoesntHave('items', static fn ($itemQuery) => $itemQuery->whereNull('inspected_at'))
                ->count(),
            'refunded' => OrderReturnRequest::query()->where('status', OrderReturnRequest::STATUS_REFUNDED)->count(),
        ];

        return view('admin.order-returns.index', [
            'returnRequests' => $returnRequests,
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
            'refundSummaries' => $refundSummaries,
            'statusCounts' => $statusCounts,
            'filters' => [
                'status' => $statusFilter,
                'request_type' => $typeFilter,
                'received_branch_id' => $branchFilter > 0 ? $branchFilter : null,
                'q' => $search,
            ],
        ]);
    }

    public function updateStatus(Request $request, int $returnRequestId): RedirectResponse
    {
        $this->authorizeStaff($request);

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                OrderReturnRequest::STATUS_APPROVED,
                OrderReturnRequest::STATUS_REJECTED,
                OrderReturnRequest::STATUS_RECEIVED,
            ])],
            'admin_note' => ['required_if:status,rejected,received', 'nullable', 'string', 'min:3', 'max:1000'],
            'received_branch_id' => ['required_if:status,received', 'nullable', 'integer', 'exists:branches,id'],
            'items' => ['nullable', 'array'],
            'items.*' => ['nullable', 'array'],
            'items.*.device_ids' => ['nullable', 'array'],
            'items.*.device_ids.*' => ['required', 'integer', 'distinct', 'exists:devices,id'],
            'items.*.scanned_imei' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($request, $returnRequestId, $validated): void {
            $returnRequest = OrderReturnRequest::query()
                ->with('items.orderItem.devices', 'items.orderItem.usedUnit')
                ->lockForUpdate()
                ->findOrFail($returnRequestId);
            $order = Order::query()->with('user')->lockForUpdate()->findOrFail($returnRequest->order_id);

            if (! $returnRequest->canTransitionTo($validated['status'])) {
                throw ValidationException::withMessages([
                    'status' => 'Không thể chuyển yêu cầu trả hàng sang trạng thái đã chọn.',
                ]);
            }

            $previousStatus = $returnRequest->status;
            $returnRequest->status = $validated['status'];
            if (isset($validated['admin_note'])) {
                $returnRequest->admin_note = $validated['admin_note'];
            }

            if (in_array($validated['status'], [
                OrderReturnRequest::STATUS_APPROVED,
                OrderReturnRequest::STATUS_REJECTED,
            ], true)) {
                $returnRequest->reviewed_by = $request->user()->getKey();
                $returnRequest->reviewed_at = now();
            }

            if ($validated['status'] === OrderReturnRequest::STATUS_RECEIVED) {
                $branch = Branch::query()
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->findOrFail($validated['received_branch_id']);
                $returnRequest->received_by = $request->user()->getKey();
                $returnRequest->received_branch_id = $branch->id;
                $returnRequest->received_at = now();

                foreach ($returnRequest->items as $returnItem) {
                    $orderItem = $returnItem->orderItem;
                    if ($orderItem === null) {
                        continue;
                    }

                    $scannedIdentifier = trim((string) ($validated['items'][$returnItem->id]['scanned_imei'] ?? ''));

                    if ($orderItem->usedUnit !== null) {
                        $usedUnit = UsedDeviceUnit::query()->lockForUpdate()->find($orderItem->used_device_unit_id);
                        if ($usedUnit !== null) {
                            if ($scannedIdentifier !== '' && ! in_array($scannedIdentifier, array_filter([$usedUnit->imei, $usedUnit->serial_number]), true)) {
                                throw ValidationException::withMessages([
                                    'items' => 'Cảnh báo tráo máy: IMEI/Serial kiểm tra không khớp với máy Like New đã bán.',
                                ]);
                            }

                            $usedUnit->forceFill([
                                'status' => UsedDeviceUnit::STATUS_RETURNED,
                                'branch_id' => $branch->id,
                                'is_published' => false,
                                'locked_by_order_id' => null,
                                'locked_until' => null,
                                'sold_at' => null,
                            ])->save();
                        }
                    }

                    $activeDevices = Device::query()
                        ->where('order_item_id', $orderItem->id)
                        ->where('status', 'active')
                        ->whereNull('replaces_device_id')
                        ->with(['serviceRequests' => static fn ($srQuery) => $srQuery
                            ->where('service_type', 'warranty')
                            ->whereNotIn('status', ['completed', 'cancelled'])
                            ->where('warranty_approval_status', '!=', 'rejected')])
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();
                    $deviceIds = array_map(
                        'intval',
                        $validated['items'][$returnItem->id]['device_ids'] ?? [],
                    );

                    $unitEvidences = collect($returnItem->unit_evidences ?? []);
                    $declaredIds = $unitEvidences
                        ->pluck('device_id')
                        ->filter(static fn ($id): bool => is_numeric($id))
                        ->map(static fn ($id): int => (int) $id);
                    $declaredIdentifiers = $unitEvidences
                        ->flatMap(static fn ($unit): array => [
                            trim((string) ($unit['warranty_code'] ?? '')),
                            trim((string) ($unit['imei_or_serial'] ?? '')),
                        ])
                        ->filter()
                        ->values()
                        ->all();
                    $declaredActiveDevices = $activeDevices
                        ->filter(static function (Device $device) use ($declaredIds, $declaredIdentifiers): bool {
                            if ($declaredIds->contains((int) $device->id)) {
                                return true;
                            }

                            return collect([$device->warranty_code, $device->imei, $device->serial_number])
                                ->filter()
                                ->contains(static fn ($code): bool => in_array((string) $code, $declaredIdentifiers, true));
                        })
                        ->take((int) $returnItem->quantity)
                        ->values();
                    $declaredActiveDeviceIds = $declaredActiveDevices
                        ->pluck('id')
                        ->map(static fn ($id): int => (int) $id)
                        ->all();

                    $allUnidentified = $activeDevices->isNotEmpty()
                        && $activeDevices->every(static fn (Device $device): bool => blank($device->imei) && blank($device->serial_number));

                    if ($deviceIds === [] && $scannedIdentifier === '' && $allUnidentified) {
                        $devicesWithoutOpenClaims = $activeDevices
                            ->filter(static fn (Device $device): bool => $device->serviceRequests->isEmpty())
                            ->sortByDesc(static fn (Device $device): int => in_array((int) $device->id, $declaredActiveDeviceIds, true) ? 1 : 0)
                            ->values();

                        if ($devicesWithoutOpenClaims->count() >= (int) $returnItem->quantity) {
                            $deviceIds = $devicesWithoutOpenClaims
                                ->take((int) $returnItem->quantity)
                                ->pluck('id')
                                ->map(static fn ($id): int => (int) $id)
                                ->all();
                        }
                    }

                    if ($scannedIdentifier !== '' && $activeDevices->isNotEmpty()) {
                        $matchedDevice = $activeDevices->first(
                            static fn (Device $device): bool => in_array(
                                $scannedIdentifier,
                                array_filter([$device->imei, $device->serial_number, $device->warranty_code]),
                                true,
                            ),
                        );

                        if ($matchedDevice === null) {
                            throw ValidationException::withMessages([
                                'items' => 'Cảnh báo tráo máy: IMEI/Serial quét được không thuộc thiết bị đã bán trong đơn hàng.',
                            ]);
                        }

                        if ($deviceIds !== [] && ! in_array($matchedDevice->id, $deviceIds, true)) {
                            throw ValidationException::withMessages([
                                'items' => 'IMEI/Serial đối soát không khớp với thiết bị đang được chọn.',
                            ]);
                        }

                        if ($deviceIds === [] && (int) $returnItem->quantity === 1) {
                            $deviceIds = [(int) $matchedDevice->id];
                        }
                    }

                    if ($activeDevices->isNotEmpty() && count($deviceIds) !== (int) $returnItem->quantity) {
                        throw ValidationException::withMessages([
                            'items' => 'Chọn đúng '.$returnItem->quantity.' thiết bị khách đã gửi trả (nếu máy chưa có IMEI, hãy bấm "Chọn nhanh").',
                        ]);
                    }

                    if ($deviceIds !== [] && $activeDevices->whereIn('id', $deviceIds)->count() !== count($deviceIds)) {
                        throw ValidationException::withMessages([
                            'items' => 'Thiết bị đã chọn không thuộc sản phẩm này hoặc không còn hoạt động.',
                        ]);
                    }

                    if ($declaredActiveDeviceIds !== [] && array_diff($declaredActiveDeviceIds, $deviceIds) !== []) {
                        $requiredLabels = $declaredActiveDevices
                            ->map(static fn (Device $device): string => (string) ($device->warranty_code ?: $device->imei ?: $device->serial_number ?: '#'.$device->id))
                            ->implode(', ');

                        throw ValidationException::withMessages([
                            'items' => 'Thiết bị tiếp nhận không khớp với mã bảo hành khách hàng đã chọn trả ('.$requiredLabels.'). Vui lòng kiểm tra và chọn đúng thiết bị khách đã khai báo.',
                        ]);
                    }

                    $activeDevices->when($deviceIds !== [], fn ($devices) => $devices->whereIn('id', $deviceIds))
                        ->each(function (Device $device) use ($request, $returnRequest): void {
                            $device->forceFill([
                                'status' => 'returned',
                                'locked_at' => now(),
                                'locked_by' => $request->user()->getKey(),
                                'lock_reason' => 'Đã nhận hàng trả theo yêu cầu #'.$returnRequest->id,
                            ])->save();
                        });
                }
            }

            $returnRequest->save();

            $syncedItemStatus = match ($validated['status']) {
                OrderReturnRequest::STATUS_APPROVED => OrderReturnRequestItem::STATUS_APPROVED,
                OrderReturnRequest::STATUS_RECEIVED => OrderReturnRequestItem::STATUS_RECEIVED,
                OrderReturnRequest::STATUS_REJECTED => OrderReturnRequestItem::STATUS_REJECTED,
                default => null,
            };
            if ($syncedItemStatus !== null) {
                $returnRequest->items()->update(['status' => $syncedItemStatus]);
            }

            $eventDetails = match ($validated['status']) {
                OrderReturnRequest::STATUS_APPROVED => [
                    OrderReturnRequestHistory::EVENT_APPROVED,
                    'Yêu cầu trả hàng đã được duyệt',
                    'Cửa hàng đã duyệt yêu cầu trả hàng của bạn và đang chờ tiếp nhận sản phẩm.',
                ],
                OrderReturnRequest::STATUS_REJECTED => [
                    OrderReturnRequestHistory::EVENT_REJECTED,
                    'Yêu cầu trả hàng chưa được chấp nhận',
                    $validated['admin_note'] ?? 'Cửa hàng đã từ chối yêu cầu trả hàng.',
                ],
                default => [
                    OrderReturnRequestHistory::EVENT_RECEIVED,
                    'Cửa hàng đã nhận hàng trả',
                    'Cửa hàng đã nhận sản phẩm tại '.$returnRequest->receivedBranch()->value('name').'. Sản phẩm sẽ được kiểm tra trước khi hoàn tiền.',
                ],
            };
            $returnRequest->setRelation('order', $order);
            $this->recordEvent(
                $request,
                $returnRequest,
                $eventDetails[0],
                $previousStatus,
                $returnRequest->status,
                $validated['admin_note'] ?? null,
                $eventDetails[1],
                $eventDetails[2],
            );
        }, attempts: 3);

        return redirect()
            ->route('admin.order-returns.index')
            ->with('status', 'Đã cập nhật yêu cầu trả hàng.');
    }

    public function inspect(
        Request $request,
        int $returnRequestId,
        InventoryAlertService $inventoryAlertService,
    ): RedirectResponse {
        $this->authorizeStaff($request);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array'],
            'items.*.unit_status' => ['nullable', Rule::in([
                OrderReturnRequestItem::UNIT_STATUS_APPROVED,
                OrderReturnRequestItem::UNIT_STATUS_REJECTED,
            ])],
            'items.*.disposition' => ['nullable', Rule::in(['restock', 'service', 'write_off', 'used_device_qc', 'return_to_customer'])],
            'items.*.inspection_note' => ['nullable', 'string', 'min:3', 'max:1000'],
            'items.*.photos' => ['nullable', 'array', 'min:1', 'max:5'],
            'items.*.photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'items.*.units' => ['nullable', 'array', 'min:1', 'max:20'],
            'items.*.units.*' => ['required', 'array'],
            'items.*.units.*.unit_status' => ['required', Rule::in([
                OrderReturnRequestItem::UNIT_STATUS_APPROVED,
                OrderReturnRequestItem::UNIT_STATUS_REJECTED,
            ])],
            'items.*.units.*.disposition' => ['required', Rule::in(['restock', 'service', 'write_off', 'used_device_qc', 'return_to_customer'])],
            'items.*.units.*.inspection_note' => ['required', 'string', 'min:3', 'max:1000'],
            'items.*.units.*.photos' => ['required', 'array', 'min:1', 'max:5'],
            'items.*.units.*.photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $storedPhotoPaths = [];
        $allUnitsRejected = false;

        try {
            DB::transaction(function () use ($request, $returnRequestId, $validated, $inventoryAlertService, &$storedPhotoPaths, &$allUnitsRejected): void {
                $returnRequest = OrderReturnRequest::query()
                    ->with(['receivedBranch', 'items.orderItem.usedUnit', 'items.orderItem.devices'])
                    ->lockForUpdate()
                    ->findOrFail($returnRequestId);

                if ($returnRequest->status !== OrderReturnRequest::STATUS_RECEIVED || $returnRequest->receivedBranch === null) {
                    throw ValidationException::withMessages([
                        'items' => 'Chỉ kiểm tra hàng sau khi đã tiếp nhận tại một chi nhánh.',
                    ]);
                }

                if ($returnRequest->items->contains(static fn (OrderReturnRequestItem $item): bool => $item->inspected_at !== null)) {
                    throw ValidationException::withMessages([
                        'items' => 'Yêu cầu này đã được kiểm tra trước đó.',
                    ]);
                }

                if (count($validated['items']) !== $returnRequest->items->count()) {
                    throw ValidationException::withMessages([
                        'items' => 'Cần ghi nhận kết quả cho từng sản phẩm trong yêu cầu.',
                    ]);
                }

                $summaryParts = [];
                $totalApprovedUnits = 0;

                foreach ($returnRequest->items as $returnItem) {
                    $itemData = $validated['items'][$returnItem->id] ?? null;
                    $orderItem = $returnItem->orderItem;
                    if ($itemData === null || $orderItem === null) {
                        throw ValidationException::withMessages([
                            'items' => 'Dữ liệu kiểm tra không khớp với sản phẩm trả hàng.',
                        ]);
                    }

                    $isUsedDevice = $orderItem->used_device_unit_id !== null;
                    $allowedApprovedDispositions = $isUsedDevice
                        ? ['used_device_qc', 'service', 'write_off']
                        : ['restock', 'service', 'write_off'];

                    $rawUnits = is_array($itemData['units'] ?? null) ? array_values($itemData['units']) : [];
                    $qty = (int) $returnItem->quantity;

                    if ($rawUnits !== []) {
                        if (count($rawUnits) !== $qty) {
                            throw ValidationException::withMessages([
                                'items' => 'Cần kiểm tra và ghi nhận kết quả đầy đủ cho tất cả '.$qty.' máy của '.$orderItem->product_name.'.',
                            ]);
                        }

                        $unitInspections = [];
                        $allPhotoPaths = [];
                        $restockCount = 0;
                        $approvedCount = 0;
                        $rejectedCount = 0;
                        $unitEvidences = is_array($returnItem->unit_evidences) ? $returnItem->unit_evidences : [];

                        foreach ($rawUnits as $uIdx => $unitInput) {
                            $unitStatus = (string) $unitInput['unit_status'];
                            $unitDisposition = (string) $unitInput['disposition'];
                            $unitNote = trim((string) $unitInput['inspection_note']);

                            if ($unitStatus === OrderReturnRequestItem::UNIT_STATUS_REJECTED) {
                                $unitDisposition = 'return_to_customer';
                                $rejectedCount++;
                            } else {
                                if (! in_array($unitDisposition, $allowedApprovedDispositions, true)) {
                                    throw ValidationException::withMessages([
                                        'items' => 'Hướng xử lý cho Máy #'.($uIdx + 1).' không hợp lệ với loại thiết bị.',
                                    ]);
                                }
                                $approvedCount++;
                                if ($unitDisposition === 'restock') {
                                    $restockCount++;
                                }
                            }

                            $unitPhotoPaths = [];
                            foreach ($unitInput['photos'] as $photo) {
                                $photoPath = Storage::disk('local')->putFile(
                                    'return-inspections/'.$returnRequest->id.'/item-'.$returnItem->id.'-unit-'.($uIdx + 1),
                                    $photo,
                                );
                                if (! is_string($photoPath)) {
                                    throw new RuntimeException('Không thể lưu ảnh kiểm tra cho Máy #'.($uIdx + 1).'.');
                                }
                                $storedPhotoPaths[] = $photoPath;
                                $unitPhotoPaths[] = $photoPath;
                                $allPhotoPaths[] = $photoPath;
                            }

                            $ev = is_array($unitEvidences[$uIdx] ?? null) ? $unitEvidences[$uIdx] : [];
                            $unitDeviceId = isset($ev['device_id']) && is_numeric($ev['device_id']) ? (int) $ev['device_id'] : null;

                            if ($unitStatus === OrderReturnRequestItem::UNIT_STATUS_REJECTED && $unitDeviceId !== null) {
                                Device::query()
                                    ->whereKey($unitDeviceId)
                                    ->where('order_item_id', $orderItem->id)
                                    ->where('status', 'returned')
                                    ->update([
                                        'status' => 'active',
                                        'locked_at' => null,
                                        'locked_by' => null,
                                        'lock_reason' => null,
                                    ]);
                            }

                            $unitInspections[] = [
                                'unit_index' => $uIdx + 1,
                                'device_id' => $unitDeviceId,
                                'warranty_code' => filled($ev['warranty_code'] ?? null) ? (string) $ev['warranty_code'] : null,
                                'status' => $unitStatus,
                                'disposition' => $unitDisposition,
                                'inspection_note' => $unitNote,
                                'photos' => $unitPhotoPaths,
                                'restocked' => $unitStatus === OrderReturnRequestItem::UNIT_STATUS_APPROVED && $unitDisposition === 'restock',
                            ];
                        }

                        if ($restockCount > 0) {
                            $orderItem->loadMissing('variant');
                            if ($orderItem->variant === null) {
                                throw ValidationException::withMessages([
                                    'items' => 'Không tìm thấy biến thể để nhập lại kho.',
                                ]);
                            }

                            $inventoryAlertService->restock(
                                $returnRequest->receivedBranch,
                                $orderItem->variant,
                                $restockCount,
                                (float) $orderItem->unit_price,
                                'Hàng trả #'.$returnRequest->id.' đạt QC ('.$restockCount.'/'.$qty.' máy) và nhập lại kho.',
                                $request->user(),
                            );
                        }

                        $uniqueDispositions = collect($unitInspections)->pluck('disposition')->unique()->values();
                        $aggregateDisposition = $uniqueDispositions->count() === 1
                            ? (string) $uniqueDispositions->first()
                            : 'mixed';
                        $itemStatus = $approvedCount === 0
                            ? OrderReturnRequestItem::STATUS_REJECTED
                            : ($rejectedCount > 0
                                ? OrderReturnRequestItem::STATUS_PARTIALLY_APPROVED
                                : OrderReturnRequestItem::STATUS_INSPECTED);

                        $combinedNotes = collect($unitInspections)
                            ->map(static fn (array $u): string => 'Máy #'.$u['unit_index'].' ('.OrderReturnRequestItem::dispositionLabelFor($u['disposition']).'): '.$u['inspection_note'])
                            ->implode(' | ');

                        $returnItem->forceFill([
                            'status' => $itemStatus,
                            'inspection_disposition' => $aggregateDisposition,
                            'inspection_note' => $combinedNotes,
                            'inspection_photos' => $allPhotoPaths,
                            'unit_inspections' => $unitInspections,
                            'inspected_by' => $request->user()->getKey(),
                            'inspected_at' => now(),
                            'restocked_at' => $restockCount > 0 ? now() : null,
                        ])->save();

                        $totalApprovedUnits += $approvedCount;
                        $summaryParts[] = $orderItem->product_name.': đạt '.$approvedCount.'/'.$qty.' máy';
                    } else {
                        $unitStatus = (string) ($itemData['unit_status'] ?? OrderReturnRequestItem::UNIT_STATUS_APPROVED);
                        $disposition = (string) ($itemData['disposition'] ?? '');
                        $inspectionNote = trim((string) ($itemData['inspection_note'] ?? ''));
                        $uploadedPhotos = is_array($itemData['photos'] ?? null) ? $itemData['photos'] : [];

                        if ($inspectionNote === '' || $uploadedPhotos === []) {
                            throw ValidationException::withMessages([
                                'items' => 'Vui lòng nhập ghi chú và tải ít nhất 1 ảnh kiểm tra cho '.$orderItem->product_name.'.',
                            ]);
                        }

                        if ($unitStatus === OrderReturnRequestItem::UNIT_STATUS_REJECTED) {
                            $disposition = 'return_to_customer';
                        } elseif (! in_array($disposition, $allowedApprovedDispositions, true)) {
                            throw ValidationException::withMessages([
                                'items' => 'Thiết bị Like New phải đi qua QC riêng trước khi được đăng bán lại.',
                            ]);
                        }

                        $photoPaths = [];
                        foreach ($uploadedPhotos as $photo) {
                            $photoPath = Storage::disk('local')->putFile('return-inspections/'.$returnRequest->id, $photo);
                            if (! is_string($photoPath)) {
                                throw new RuntimeException('Không thể lưu ảnh kiểm tra hàng trả.');
                            }
                            $storedPhotoPaths[] = $photoPath;
                            $photoPaths[] = $photoPath;
                        }

                        if ($unitStatus === OrderReturnRequestItem::UNIT_STATUS_APPROVED && $disposition === 'restock') {
                            $orderItem->loadMissing('variant');
                            if ($orderItem->variant === null) {
                                throw ValidationException::withMessages([
                                    'items' => 'Không tìm thấy biến thể để nhập lại kho.',
                                ]);
                            }

                            $inventoryAlertService->restock(
                                $returnRequest->receivedBranch,
                                $orderItem->variant,
                                $qty,
                                (float) $orderItem->unit_price,
                                'Hàng trả #'.$returnRequest->id.' đã qua kiểm tra và nhập lại kho.',
                                $request->user(),
                            );
                        }

                        $itemStatus = $unitStatus === OrderReturnRequestItem::UNIT_STATUS_REJECTED
                            ? OrderReturnRequestItem::STATUS_REJECTED
                            : OrderReturnRequestItem::STATUS_INSPECTED;

                        $returnItem->forceFill([
                            'status' => $itemStatus,
                            'inspection_disposition' => $disposition,
                            'inspection_note' => $inspectionNote,
                            'inspection_photos' => $photoPaths,
                            'inspected_by' => $request->user()->getKey(),
                            'inspected_at' => now(),
                            'restocked_at' => ($unitStatus === OrderReturnRequestItem::UNIT_STATUS_APPROVED && $disposition === 'restock') ? now() : null,
                        ])->save();

                        if ($unitStatus === OrderReturnRequestItem::UNIT_STATUS_APPROVED) {
                            $totalApprovedUnits += $qty;
                        }
                        $summaryParts[] = $orderItem->product_name.': '.$disposition;
                    }
                }

                $inspectionSummary = implode('; ', $summaryParts);
                if ($totalApprovedUnits === 0) {
                    $allUnitsRejected = true;
                    $returnRequest->forceFill([
                        'status' => OrderReturnRequest::STATUS_REJECTED,
                        'admin_note' => 'Từ chối hoàn tiền sau kiểm tra QC: '.$inspectionSummary,
                    ])->save();

                    $this->recordEvent(
                        $request,
                        $returnRequest,
                        OrderReturnRequestHistory::EVENT_REJECTED,
                        OrderReturnRequest::STATUS_RECEIVED,
                        OrderReturnRequest::STATUS_REJECTED,
                        $inspectionSummary,
                        'Từ chối hoàn tiền sau kiểm tra hàng trả',
                        'Toàn bộ sản phẩm trong yêu cầu không đạt điều kiện hoàn tiền sau kiểm tra QC. Cửa hàng sẽ liên hệ hoàn trả lại thiết bị cho bạn.',
                    );
                } else {
                    $this->recordEvent(
                        $request,
                        $returnRequest,
                        OrderReturnRequestHistory::EVENT_INSPECTED,
                        OrderReturnRequest::STATUS_RECEIVED,
                        OrderReturnRequest::STATUS_RECEIVED,
                        $inspectionSummary,
                        'Cửa hàng đã kiểm tra hàng trả',
                        'Sản phẩm đã được kiểm tra. Cửa hàng đang tiếp tục xử lý yêu cầu hoàn tiền.',
                    );
                }
            }, attempts: 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPhotoPaths);
            throw $exception;
        }

        return redirect()
            ->route('admin.order-returns.index')
            ->with('status', $allUnitsRejected
                ? 'Đã lưu kết quả kiểm tra QC. Toàn bộ sản phẩm không đạt điều kiện hoàn tiền nên phiếu đã chuyển sang Từ chối.'
                : 'Đã lưu kết quả kiểm tra hàng trả. Các máy đạt QC nhập kho đã được cộng vào chi nhánh nhận hàng.');
    }

    public function inspectionPhoto(Request $request, int $returnRequestId, int $returnItemId, int $photoIndex): StreamedResponse
    {
        $this->authorizeStaff($request);

        $returnItem = OrderReturnRequestItem::query()
            ->where('order_return_request_id', $returnRequestId)
            ->findOrFail($returnItemId);
        $photoPath = $returnItem->inspection_photos[$photoIndex] ?? null;

        abort_unless(is_string($photoPath) && Storage::disk('local')->exists($photoPath), 404);

        return Storage::disk('local')->response($photoPath);
    }

    public function unitInspectionPhoto(
        Request $request,
        int $returnRequestId,
        int $returnItemId,
        int $unitIndex,
        int $photoIndex,
    ): StreamedResponse {
        $this->authorizeStaff($request);

        $returnItem = OrderReturnRequestItem::query()
            ->where('order_return_request_id', $returnRequestId)
            ->findOrFail($returnItemId);
        $photoPath = $returnItem->unit_inspections[$unitIndex]['photos'][$photoIndex] ?? null;

        abort_unless(is_string($photoPath) && Storage::disk('local')->exists($photoPath), 404);

        return Storage::disk('local')->response($photoPath);
    }

    public function unitEvidencePhoto(
        Request $request,
        int $returnRequestId,
        int $returnItemId,
        int $unitIndex,
        int $photoIndex,
    ): StreamedResponse {
        $this->authorizeStaff($request);

        $returnItem = OrderReturnRequestItem::query()
            ->where('order_return_request_id', $returnRequestId)
            ->findOrFail($returnItemId);
        $photoPath = $returnItem->unit_evidences[$unitIndex]['photos'][$photoIndex] ?? null;

        abort_unless(is_string($photoPath) && Storage::disk('local')->exists($photoPath), 404);

        return Storage::disk('local')->response($photoPath);
    }

    public function evidencePhoto(Request $request, int $returnRequestId, int $photoIndex): StreamedResponse
    {
        $this->authorizeStaff($request);

        $returnRequest = OrderReturnRequest::query()->findOrFail($returnRequestId);
        $photoPath = $returnRequest->evidence_photos[$photoIndex] ?? null;

        abort_unless(is_string($photoPath) && Storage::disk('local')->exists($photoPath), 404);

        return Storage::disk('local')->response($photoPath);
    }

    public function refundProofPhoto(Request $request, int $returnRequestId): StreamedResponse
    {
        $this->authorizeStaff($request);

        $returnRequest = OrderReturnRequest::query()->findOrFail($returnRequestId);
        $photoPath = $returnRequest->refund_proof_photo;

        abort_unless(is_string($photoPath) && Storage::disk('local')->exists($photoPath), 404);

        return Storage::disk('local')->response($photoPath);
    }

    public function refund(
        Request $request,
        int $returnRequestId,
        LoyaltyLedgerService $loyaltyLedgerService,
        OrderReturnService $orderReturnService,
    ): RedirectResponse {
        $this->authorizeStaff($request);

        $validated = $request->validate([
            'refund_amount' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'refund_method' => ['required', Rule::in(['bank_transfer', 'cash'])],
            'refund_reference' => ['required_if:refund_method,bank_transfer', 'nullable', 'string', 'max:100'],
            'refund_proof_photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $storedProofPath = null;

        try {
            DB::transaction(function () use ($request, $returnRequestId, $validated, $loyaltyLedgerService, $orderReturnService, &$storedProofPath): void {
                $returnRequest = OrderReturnRequest::query()
                    ->with('items.orderItem')
                    ->lockForUpdate()
                    ->findOrFail($returnRequestId);
                $order = Order::query()
                    ->lockForUpdate()
                    ->findOrFail($returnRequest->order_id);

                if ($returnRequest->status !== OrderReturnRequest::STATUS_RECEIVED) {
                    throw ValidationException::withMessages([
                        'refund_amount' => 'Chỉ ghi nhận hoàn tiền sau khi đã nhận và kiểm tra hàng trả.',
                    ]);
                }

                if ($returnRequest->items->contains(static fn (OrderReturnRequestItem $item): bool => $item->inspected_at === null)) {
                    throw ValidationException::withMessages([
                        'refund_amount' => 'Cần kiểm tra và ghi nhận kết quả cho toàn bộ sản phẩm trước khi hoàn tiền.',
                    ]);
                }

                $preferredMethod = $returnRequest->preferred_refund_method;
                if ($preferredMethod === 'cash') {
                    if ($order->payment_method !== 'cod' || $validated['refund_method'] !== 'cash') {
                        throw ValidationException::withMessages([
                            'refund_method' => 'Khách hàng đã chọn nhận hoàn tiền mặt tại chi nhánh (COD). Quản trị viên chỉ được xác nhận đúng phương thức hoàn tiền mặt.',
                        ]);
                    }
                } elseif ($preferredMethod === 'bank_transfer') {
                    if ($validated['refund_method'] !== 'bank_transfer') {
                        throw ValidationException::withMessages([
                            'refund_method' => 'Khách hàng đã chọn nhận hoàn tiền qua chuyển khoản ngân hàng. Quản trị viên chỉ được xác nhận đúng phương thức chuyển khoản.',
                        ]);
                    }
                } else {
                    $allowedRefundMethods = $order->payment_method === 'cod'
                        ? ['bank_transfer', 'cash']
                        : ['bank_transfer'];
                    if (! in_array($validated['refund_method'], $allowedRefundMethods, true)) {
                        throw ValidationException::withMessages([
                            'refund_method' => 'Đơn đã thanh toán không dùng tiền mặt cần hoàn về phương thức gốc hoặc chuyển khoản.',
                        ]);
                    }
                }

                $summary = $orderReturnService->calculateRefundSummary($order, $returnRequest);
                $refundAmountCents = $orderReturnService->toMinorUnits((string) $validated['refund_amount']);

                if ($refundAmountCents !== $summary['refund_amount_cents']) {
                    throw ValidationException::withMessages([
                        'refund_amount' => 'Số tiền hoàn phải bằng số tiền thực trả phân bổ cho sản phẩm trả và phí giao hàng đủ điều kiện.',
                    ]);
                }

                if ($validated['refund_method'] === 'bank_transfer' && $request->hasFile('refund_proof_photo')) {
                    $proofPath = Storage::disk('local')->putFile(
                        'return-refund-proofs/'.$order->order_code,
                        $request->file('refund_proof_photo'),
                    );
                    if (! is_string($proofPath)) {
                        throw new RuntimeException('Không thể lưu ảnh xác nhận đơn thanh toán.');
                    }
                    $storedProofPath = $proofPath;
                }

                $refundedPoints = $summary['points_to_refund'] > 0
                    ? $loyaltyLedgerService->refundOrderRedemptionsForReturn(
                        $order,
                        $returnRequest->id,
                        $summary['points_to_refund'],
                    )
                    : 0;
                $clawedBackPoints = $summary['points_to_clawback'] > 0
                    ? $loyaltyLedgerService->clawbackEarnedPointsForReturn(
                        $order,
                        $returnRequest->id,
                        $summary['points_to_clawback'],
                    )
                    : 0;

                $refundAmountFormatted = $orderReturnService->fromMinorUnits($refundAmountCents);
                $refundShippingFormatted = $orderReturnService->fromMinorUnits($summary['shipping_refund_cents']);
                $orderTotalCents = $orderReturnService->toMinorUnits((string) $order->total_amount);

                $refundReference = $validated['refund_method'] === 'cash'
                    ? null
                    : (filled($validated['refund_reference'] ?? null) ? trim((string) $validated['refund_reference']) : null);

                $returnRequest->forceFill([
                    'status' => OrderReturnRequest::STATUS_REFUNDED,
                    'refund_amount' => $refundAmountFormatted,
                    'refund_shipping_fee' => $refundShippingFormatted,
                    'loyalty_points_refunded' => $refundedPoints,
                    'loyalty_points_clawed_back' => $clawedBackPoints,
                    'refund_method' => $validated['refund_method'],
                    'refund_reference' => $refundReference,
                    'refund_proof_photo' => $storedProofPath,
                    'refunded_by' => $request->user()->getKey(),
                    'refunded_at' => now(),
                    'admin_note' => $validated['admin_note'] ?? $returnRequest->admin_note,
                ])->save();

                foreach ($returnRequest->items as $item) {
                    $approvedQty = $item->approvedRefundQuantity();
                    $finalItemStatus = $approvedQty === 0
                        ? OrderReturnRequestItem::STATUS_REJECTED
                        : ($item->rejectedQuantity() > 0
                            ? OrderReturnRequestItem::STATUS_PARTIALLY_REFUNDED
                            : OrderReturnRequestItem::STATUS_REFUNDED);

                    $item->forceFill(['status' => $finalItemStatus])->save();
                }

                $order->paymentTransactions()->create([
                    'transaction_ref' => 'RETURN-'.$returnRequest->id.'-'.Str::upper(Str::random(6)),
                    'gateway' => $validated['refund_method'],
                    'amount' => $refundAmountFormatted,
                    'status' => 'refunded',
                    'refund_reason' => 'Hoàn tiền theo yêu cầu trả hàng #'.$returnRequest->id,
                    'refunded_at' => now(),
                    'refunded_by' => $request->user()->getKey(),
                    'gateway_response' => [
                        'return_request_id' => $returnRequest->id,
                        'refund_reference' => $refundReference,
                        'refund_proof_photo' => $storedProofPath,
                        'refund_shipping_fee' => $refundShippingFormatted,
                        'loyalty_points_refunded' => $refundedPoints,
                        'loyalty_points_clawed_back' => $clawedBackPoints,
                    ],
                ]);

                $grossRefundedCents = $summary['already_refunded_cents'] + $refundAmountCents + ($summary['clawback_deduction_cents'] ?? 0);

                $order->forceFill([
                    'payment_status' => $orderTotalCents <= $grossRefundedCents
                        ? 'refunded'
                        : 'partially_refunded',
                    'version' => ((int) $order->version) + 1,
                ])->save();

                $deductionNote = ($summary['clawback_deduction_cents'] ?? 0) > 0
                    ? ' (đã khấu trừ '.number_format($summary['clawback_deduction_cents'] / 100, 0, ',', '.').' ₫ cho '.$summary['clawback_shortfall_points'].' điểm thưởng đã tiêu)'
                    : '';

                $returnRequest->setRelation('order', $order);
                $this->recordEvent(
                    $request,
                    $returnRequest,
                    OrderReturnRequestHistory::EVENT_REFUNDED,
                    OrderReturnRequest::STATUS_RECEIVED,
                    OrderReturnRequest::STATUS_REFUNDED,
                    'Hoàn '.number_format($refundAmountCents / 100, 0, ',', '.').' ₫'.$deductionNote.'; kênh '.$validated['refund_method'].'.',
                    'Cửa hàng đã ghi nhận hoàn tiền',
                    'Yêu cầu trả hàng đã hoàn tất. Số tiền hoàn: '.number_format($refundAmountCents / 100, 0, ',', '.').' ₫.',
                );
            }, attempts: 3);
        } catch (Throwable $exception) {
            if (is_string($storedProofPath)) {
                Storage::disk('local')->delete($storedProofPath);
            }

            throw $exception;
        }

        $statusMessage = $validated['refund_method'] === 'cash'
            ? 'Đã ghi nhận hoàn tiền mặt tại chi nhánh thành công.'
            : 'Đã ghi nhận hoàn tiền chuyển khoản thành công.';

        return redirect()
            ->route('admin.order-returns.index')
            ->with('status', $statusMessage);
    }

    public function receipt(Request $request, int $returnRequestId): Response
    {
        $this->authorizeStaff($request);

        $returnRequest = OrderReturnRequest::query()
            ->with(['order.user', 'receivedBranch', 'items.orderItem'])
            ->findOrFail($returnRequestId);

        return Pdf::loadView('pdf.return-receipt', ['returnRequest' => $returnRequest])
            ->setPaper('a4')
            ->download('return-receipt-'.($returnRequest->order?->order_code ?? $returnRequest->id).'-'.$returnRequest->id.'.pdf');
    }

    private function authorizeStaff(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['admin', 'staff'], true), 403);
    }

    private function recordEvent(
        Request $request,
        OrderReturnRequest $returnRequest,
        string $event,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $note,
        string $title,
        string $message,
    ): void {
        $returnRequest->loadMissing('order.user');
        $returnRequest->histories()->create([
            'actor_id' => $request->user()->getKey(),
            'event' => $event,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
        ]);
        $returnRequest->order->user?->notify(new OrderReturnStatusNotification($returnRequest, $title, $message));
        $recipientEmail = $returnRequest->order->user?->email;
        if (filled($recipientEmail)) {
            DB::afterCommit(static function () use ($recipientEmail, $returnRequest, $title, $message): void {
                Mail::to($recipientEmail)->queue(new OrderReturnStatusMail($returnRequest, $title, $message));
            });
        }
    }
}
