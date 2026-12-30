<?php

namespace App\Http\Controllers;

use App\Mail\OrderReturnStatusMail;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\OrderReturnRequestHistory;
use App\Models\OrderReturnRequestItem;
use App\Notifications\OrderReturnStatusNotification;
use App\Services\AdminNotificationService;
use App\Services\OrderReturnService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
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
        $statusFilter = trim((string) $request->query('status', ''));
        $userId = $request->user()->getKey();

        $returnRequests = OrderReturnRequest::query()
            ->with([
                'order.branch',
                'order.pickupBranch',
                'order.statusHistories',
                'receivedBranch',
                'items.orderItem',
                'histories.actor',
            ])
            ->where('user_id', $userId)
            ->when($statusFilter !== '', static function ($query) use ($statusFilter): void {
                if ($statusFilter === 'closed') {
                    $query->whereIn('status', [
                        OrderReturnRequest::STATUS_REJECTED,
                        OrderReturnRequest::STATUS_CANCELLED,
                    ]);
                } else {
                    $query->where('status', $statusFilter);
                }
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statusCounts = [
            'all' => OrderReturnRequest::query()->where('user_id', $userId)->count(),
            'requested' => OrderReturnRequest::query()->where('user_id', $userId)->where('status', OrderReturnRequest::STATUS_REQUESTED)->count(),
            'approved' => OrderReturnRequest::query()->where('user_id', $userId)->where('status', OrderReturnRequest::STATUS_APPROVED)->count(),
            'received' => OrderReturnRequest::query()->where('user_id', $userId)->where('status', OrderReturnRequest::STATUS_RECEIVED)->count(),
            'refunded' => OrderReturnRequest::query()->where('user_id', $userId)->where('status', OrderReturnRequest::STATUS_REFUNDED)->count(),
            'closed' => OrderReturnRequest::query()->where('user_id', $userId)->whereIn('status', [
                OrderReturnRequest::STATUS_REJECTED,
                OrderReturnRequest::STATUS_CANCELLED,
            ])->count(),
        ];

        $activeReturnBranches = $returnRequests->getCollection()->contains(
            static fn (OrderReturnRequest $returnRequest): bool => $returnRequest->status === OrderReturnRequest::STATUS_APPROVED,
        )
            ? Branch::query()->where('is_active', true)->orderBy('name')->get()
            : collect();

        $eligibleOrders = Order::query()
            ->with(['items.devices', 'returnRequests'])
            ->where('user_id', $userId)
            ->whereIn('status', ['delivered', 'completed'])
            ->whereIn('payment_status', ['paid', 'partially_refunded'])
            ->latest()
            ->limit(25)
            ->get()
            ->filter(static fn (Order $order): bool => $orderReturnService->canCustomerRequestReturn($order))
            ->map(static function (Order $order) use ($orderReturnService): array {
                $remainingMap = $orderReturnService->remainingReturnableQuantities($order);
                $fulfilledAt = $order->delivered_at ?? $order->completed_at;
                $deadline = $fulfilledAt?->copy()->addDays(OrderReturnRequest::RETURN_WINDOW_DAYS);
                $changeOfMindAllowed = $deadline !== null && ! $deadline->isPast();

                return [
                    'order_code' => $order->order_code,
                    'created_at_label' => $order->created_at?->format('d/m/Y H:i') ?? '',
                    'payment_method' => $order->payment_method,
                    'total_label' => number_format((float) $order->total_amount, 0, ',', '.').' ₫',
                    'change_of_mind_allowed' => $changeOfMindAllowed,
                    'deadline_label' => $deadline?->format('d/m/Y H:i') ?? '',
                    'store_url' => route('orders.returns.store', $order->order_code),
                    'show_url' => route('orders.show', $order->order_code),
                    'items' => $order->items
                        ->filter(static fn ($item): bool => ($remainingMap[$item->id] ?? 0) > 0)
                        ->values()
                        ->map(static fn ($item): array => [
                            'order_item_id' => $item->id,
                            'product_name' => $item->product_name,
                            'bought_quantity' => (int) $item->quantity,
                            'remaining_quantity' => (int) ($remainingMap[$item->id] ?? 0),
                            'imei_snapshot' => $item->imei_snapshot,
                            'devices' => $item->devices
                                ->where('status', 'active')
                                ->whereNull('replaces_device_id')
                                ->values()
                                ->map(static fn ($device): array => [
                                    'id' => $device->id,
                                    'label' => $device->warranty_code
                                        ? ($device->imei ? $device->warranty_code.' · IMEI: '.$device->imei : $device->warranty_code)
                                        : ($device->imei ?: $device->serial_number),
                                ])
                                ->all(),
                        ])
                        ->all(),
                ];
            })
            ->values()
            ->all();

        $requestedTab = trim((string) $request->query('tab', ''));
        $activeTab = in_array($requestedTab, ['create', 'list'], true)
            ? $requestedTab
            : ($request->session()->has('errors')
                ? 'create'
                : (($statusFilter !== '' || $statusCounts['all'] > 0 || $eligibleOrders === [])
                    ? 'list'
                    : 'create'));

        return view('store.returns.index', [
            'returnRequests' => $returnRequests,
            'statusFilter' => $statusFilter,
            'statusCounts' => $statusCounts,
            'eligibleOrders' => $eligibleOrders,
            'activeReturnBranches' => $activeReturnBranches,
            'activeTab' => $activeTab,
        ]);
    }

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
            'preferred_refund_method' => ['nullable', Rule::in(['bank_transfer', 'cash'])],
            'condition_check_required' => ['nullable', 'boolean'],
            'condition_confirmed' => ['nullable', 'boolean'],
            'refund_bank_name' => ['nullable', 'required_if:preferred_refund_method,bank_transfer', 'required_with:refund_bank_account_number,refund_bank_account_name', 'string', 'max:80'],
            'refund_bank_account_number' => ['nullable', 'required_if:preferred_refund_method,bank_transfer', 'required_with:refund_bank_name,refund_bank_account_name', 'string', 'max:50'],
            'refund_bank_account_name' => ['nullable', 'required_if:preferred_refund_method,bank_transfer', 'required_with:refund_bank_name,refund_bank_account_number', 'string', 'max:120'],
            'evidence_photos' => ['nullable', 'array', 'max:5'],
            'evidence_photos.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4,mov,webm', 'max:20480'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array'],
            'items.*.selected' => ['nullable', 'boolean'],
            'items.*.order_item_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.units' => ['nullable', 'array', 'max:20'],
            'items.*.units.*' => ['nullable', 'array'],
            'items.*.units.*.device_id' => ['nullable', 'integer'],
            'items.*.units.*.imei_or_serial' => ['nullable', 'string', 'max:100'],
            'items.*.units.*.request_type' => ['nullable', Rule::in([
                OrderReturnRequest::TYPE_CHANGE_OF_MIND,
                OrderReturnRequest::TYPE_DEFECTIVE,
                OrderReturnRequest::TYPE_WRONG_ITEM,
            ])],
            'items.*.units.*.note' => ['nullable', 'string', 'max:500'],
            'items.*.units.*.photos' => ['nullable', 'array', 'max:5'],
            'items.*.units.*.photos.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4,mov,webm', 'max:20480'],
        ]);

        $selectedItems = collect($validated['items'])
            ->map(static fn (array $item, int|string $key): array => array_merge($item, ['input_key' => $key]))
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
                $totalSelectedUnits = (int) $selectedItems->sum(static fn (array $item): int => (int) $item['quantity']);
                $resolvedUnitTypes = [];
                foreach ($selectedItems as $item) {
                    $rawUnits = is_array($item['units'] ?? null) ? $item['units'] : [];
                    for ($unitOffset = 0; $unitOffset < (int) $item['quantity']; $unitOffset++) {
                        $unitType = $rawUnits[$unitOffset]['request_type'] ?? null;
                        $resolvedUnitTypes[] = is_string($unitType) && $unitType !== ''
                            ? $unitType
                            : $validated['request_type'];
                    }
                }
                $effectiveRequestType = $resolvedUnitTypes[0] ?? $validated['request_type'];
                $hasAnyChangeOfMind = in_array(OrderReturnRequest::TYPE_CHANGE_OF_MIND, $resolvedUnitTypes, true);
                $isChangeOfMindOutsideWindow = $hasAnyChangeOfMind
                    && ($deadline === null || $deadline->isPast());

                if (! $isFulfilled || ! $isPaid || $isChangeOfMindOutsideWindow) {
                    throw ValidationException::withMessages([
                        'request_type' => 'Yêu cầu đổi ý chỉ được gửi trong 7 ngày từ khi nhận hàng. Báo hàng lỗi hoặc giao sai theo loại yêu cầu tương ứng.',
                    ]);
                }

                if (
                    $request->boolean('condition_check_required')
                    && $hasAnyChangeOfMind
                    && ! $request->boolean('condition_confirmed')
                ) {
                    throw ValidationException::withMessages([
                        'condition_confirmed' => 'Vui lòng xác nhận sản phẩm còn nguyên hộp, đủ phụ kiện, không trầy xước và đã đăng xuất tài khoản cá nhân.',
                    ]);
                }

                $preferredRefundMethod = $validated['preferred_refund_method'] ?? null;
                if ($preferredRefundMethod === 'cash' && $order->payment_method !== 'cod') {
                    throw ValidationException::withMessages([
                        'preferred_refund_method' => 'Chỉ đơn thanh toán COD mới hỗ trợ nhận tiền mặt tại chi nhánh.',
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
                    ->with(['devices' => static fn ($query) => $query->where('status', 'active')->whereNull('replaces_device_id')])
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
                    'request_type' => $effectiveRequestType,
                    'reason' => $validated['reason'],
                    'preferred_refund_method' => $preferredRefundMethod ?? (
                        filled($validated['refund_bank_name'] ?? null) ? 'bank_transfer' : null
                    ),
                    'condition_confirmed' => $request->boolean('condition_confirmed'),
                    'refund_bank_name' => $preferredRefundMethod === 'cash'
                        ? null
                        : (filled($validated['refund_bank_name'] ?? null) ? trim((string) $validated['refund_bank_name']) : null),
                    'refund_bank_account_number' => $preferredRefundMethod === 'cash'
                        ? null
                        : (filled($validated['refund_bank_account_number'] ?? null) ? trim((string) $validated['refund_bank_account_number']) : null),
                    'refund_bank_account_name' => $preferredRefundMethod === 'cash'
                        ? null
                        : (filled($validated['refund_bank_account_name'] ?? null) ? trim((string) $validated['refund_bank_account_name']) : null),
                    'evidence_photos' => $storedEvidencePaths !== [] ? $storedEvidencePaths : null,
                ]);

                foreach ($selectedItems as $item) {
                    $orderItemId = (int) $item['order_item_id'];
                    $orderItem = $orderItems->get($orderItemId);
                    $qty = (int) $item['quantity'];
                    $inputKey = $item['input_key'];
                    $rawUnits = is_array($item['units'] ?? null) ? $item['units'] : [];
                    $usedDeviceIds = [];
                    $unitEvidences = [];

                    for ($unitOffset = 0; $unitOffset < $qty; $unitOffset++) {
                        $unitData = is_array($rawUnits[$unitOffset] ?? null) ? $rawUnits[$unitOffset] : [];
                        $deviceId = isset($unitData['device_id']) && $unitData['device_id'] !== ''
                            ? (int) $unitData['device_id']
                            : null;
                        $matchedDevice = null;
                        $imeiOrSerial = trim((string) ($unitData['imei_or_serial'] ?? ''));

                        if ($deviceId !== null) {
                            $matchedDevice = $orderItem->devices->firstWhere('id', $deviceId);
                            if ($matchedDevice === null) {
                                throw ValidationException::withMessages([
                                    'items' => 'Thiết bị đã chọn không thuộc sản phẩm hoặc không còn hoạt động.',
                                ]);
                            }
                            if (in_array($deviceId, $usedDeviceIds, true)) {
                                throw ValidationException::withMessages([
                                    'items' => 'Không được chọn trùng cùng một mã bảo hành / thiết bị cho nhiều máy trong một yêu cầu.',
                                ]);
                            }
                            $usedDeviceIds[] = $deviceId;
                            if ($imeiOrSerial === '') {
                                $imeiOrSerial = (string) ($matchedDevice->imei ?: $matchedDevice->serial_number ?: $matchedDevice->warranty_code);
                            }
                        }

                        $unitPhotos = [];
                        $uploadedUnitFiles = $request->file("items.{$inputKey}.units.{$unitOffset}.photos", []);
                        foreach (is_array($uploadedUnitFiles) ? $uploadedUnitFiles : [] as $unitFile) {
                            $unitPath = Storage::disk('local')->putFile(
                                'return-evidences/'.$order->order_code.'/item-'.$orderItemId.'-unit-'.($unitOffset + 1),
                                $unitFile,
                            );
                            if (! is_string($unitPath)) {
                                throw new RuntimeException('Không thể lưu tệp minh chứng cho từng máy.');
                            }
                            $storedEvidencePaths[] = $unitPath;
                            $unitPhotos[] = $unitPath;
                        }

                        $unitRequestType = is_string($unitData['request_type'] ?? null) && $unitData['request_type'] !== ''
                            ? $unitData['request_type']
                            : $validated['request_type'];
                        $unitNote = trim((string) ($unitData['note'] ?? ''));
                        if ($totalSelectedUnits >= 2 || $deviceId !== null || $imeiOrSerial !== '' || $unitNote !== '' || $unitPhotos !== []) {
                            $unitEvidences[] = [
                                'unit_index' => $unitOffset + 1,
                                'device_id' => $deviceId,
                                'warranty_code' => $matchedDevice?->warranty_code ?: null,
                                'imei_or_serial' => $imeiOrSerial !== '' ? $imeiOrSerial : null,
                                'request_type' => $unitRequestType,
                                'note' => $unitNote !== '' ? $unitNote : null,
                                'photos' => $unitPhotos,
                            ];
                        }
                    }

                    $returnRequest->items()->create([
                        'order_item_id' => $orderItemId,
                        'quantity' => $qty,
                        'status' => OrderReturnRequestItem::STATUS_REQUESTED,
                        'unit_evidences' => $unitEvidences !== [] ? $unitEvidences : null,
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
            if (filled($request->user()->email)) {
                Mail::to($request->user()->email)->queue(new OrderReturnStatusMail(
                    $createdReturnRequest,
                    'Đã tiếp nhận yêu cầu trả hàng',
                    'Cửa hàng đã nhận yêu cầu trả hàng cho đơn '.$orderCode.' và sẽ phản hồi sớm nhất.',
                ));
            }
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

            $returnRequest->items()->update([
                'status' => OrderReturnRequestItem::STATUS_CANCELLED,
            ]);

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

    public function unitEvidencePhoto(
        Request $request,
        string $orderCode,
        int $returnRequestId,
        int $returnItemId,
        int $unitIndex,
        int $photoIndex,
    ): StreamedResponse {
        $returnItem = OrderReturnRequestItem::query()
            ->whereKey($returnItemId)
            ->where('order_return_request_id', $returnRequestId)
            ->whereHas('returnRequest', static function ($query) use ($request, $orderCode): void {
                $query->where('user_id', $request->user()->getKey())
                    ->whereHas('order', static fn ($orderQuery) => $orderQuery->where('order_code', $orderCode));
            })
            ->firstOrFail();

        $photoPath = $returnItem->unit_evidences[$unitIndex]['photos'][$photoIndex] ?? null;

        abort_unless(is_string($photoPath) && Storage::disk('local')->exists($photoPath), 404);

        return Storage::disk('local')->response($photoPath);
    }

    public function refundProofPhoto(Request $request, string $orderCode, int $returnRequestId): StreamedResponse
    {
        $returnRequest = OrderReturnRequest::query()
            ->whereKey($returnRequestId)
            ->where('user_id', $request->user()->getKey())
            ->whereHas('order', static fn ($query) => $query->where('order_code', $orderCode))
            ->firstOrFail();

        $photoPath = $returnRequest->refund_proof_photo;

        abort_unless(is_string($photoPath) && Storage::disk('local')->exists($photoPath), 404);

        return Storage::disk('local')->response($photoPath);
    }

    public function receipt(Request $request, string $orderCode, int $returnRequestId): Response
    {
        $returnRequest = OrderReturnRequest::query()
            ->with(['order.user', 'receivedBranch', 'items.orderItem'])
            ->whereKey($returnRequestId)
            ->where('user_id', $request->user()->getKey())
            ->whereHas('order', static fn ($query) => $query->where('order_code', $orderCode))
            ->firstOrFail();

        return Pdf::loadView('pdf.return-receipt', ['returnRequest' => $returnRequest])
            ->setPaper('a4')
            ->download('return-receipt-'.$orderCode.'-'.$returnRequest->id.'.pdf');
    }
}
