<?php

namespace App\Services;

use App\Mail\OrderConfirmationMail;
use App\Mail\PreorderArrivedMail;
use App\Mail\PreorderConfirmedMail;
use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductPreorder;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\PreorderStatusNotification;
use App\Support\OrderStatusFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PreorderService
{
    public const SESSION_PRIORITY_TOKENS_KEY = 'preorder_priority_tokens';

    public function __construct(
        private readonly ShippingService $shippingService,
        private readonly BranchInventoryService $branchInventoryService,
        private readonly OrderInventoryReservationService $inventoryReservationService,
        private readonly AtomicStockService $atomicStockService,
        private readonly InventoryAlertService $inventoryAlertService,
        private readonly AdminNotificationService $adminNotificationService,
    ) {}

    /**
     * Tạo phiếu đặt trước sản phẩm mới (hỗ trợ cả khách vãng lai & khách đã đăng nhập).
     *
     * @param  array<string, mixed>  $data
     */
    public function createPreorder(array $data, ?User $user = null): ProductPreorder
    {
        $normalizedEmail = mb_strtolower(trim((string) $data['customer_email']));
        $normalizedPhone = preg_replace('/\s+/', '', trim((string) $data['customer_phone'])) ?? trim((string) $data['customer_phone']);
        $quantity = max(1, (int) ($data['quantity'] ?? 1));

        $preorder = DB::transaction(function () use ($data, $user, $normalizedEmail, $normalizedPhone, $quantity): ProductPreorder {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail((int) $data['product_id']);

            if (! $product->is_active || ! $product->isPreorderOpen()) {
                throw ValidationException::withMessages([
                    'product_id' => 'Sản phẩm này hiện không trong giai đoạn nhận đặt trước.',
                ]);
            }

            $variant = null;
            if (! empty($data['product_variant_id'])) {
                $variant = ProductVariant::query()
                    ->where('product_id', $product->id)
                    ->where('is_active', true)
                    ->find((int) $data['product_variant_id']);

                if ($variant === null) {
                    throw ValidationException::withMessages([
                        'product_variant_id' => 'Phiên bản sản phẩm đã chọn không hợp lệ.',
                    ]);
                }
            } else {
                $variant = $product->variants()->where('is_active', true)->orderBy('id')->first();
            }

            if ($product->preorder_limit !== null && $product->preorder_limit > 0) {
                $reservedQty = (int) ProductPreorder::query()
                    ->where('product_id', $product->id)
                    ->whereIn('status', ProductPreorder::ACTIVE_SLOT_STATUSES)
                    ->lockForUpdate()
                    ->sum('quantity');

                if (($reservedQty + $quantity) > $product->preorder_limit) {
                    $remaining = max(0, $product->preorder_limit - $reservedQty);

                    throw ValidationException::withMessages([
                        'quantity' => $remaining > 0
                            ? "Sản phẩm chỉ còn {$remaining} suất đặt trước."
                            : 'Sản phẩm đã hết suất đặt trước cho đợt này.',
                    ]);
                }
            }

            $hasExisting = ProductPreorder::query()
                ->where('product_id', $product->id)
                ->whereIn('status', ProductPreorder::PENDING_FULFILLMENT_STATUSES)
                ->where(function ($query) use ($normalizedEmail, $normalizedPhone, $user): void {
                    $query->where('customer_email', $normalizedEmail)
                        ->orWhere('customer_phone', $normalizedPhone);
                    if ($user !== null) {
                        $query->orWhere('user_id', $user->getKey());
                    }
                })
                ->exists();

            if ($hasExisting) {
                throw ValidationException::withMessages([
                    'customer_email' => 'Bạn đã có suất đặt trước đang chờ cho sản phẩm này. Vui lòng tra cứu mã đặt trước hoặc kiểm tra email.',
                ]);
            }

            $preferredBranchId = ! empty($data['preferred_branch_id']) ? (int) $data['preferred_branch_id'] : null;
            if ($preferredBranchId !== null && ! Branch::query()->active()->whereKey($preferredBranchId)->exists()) {
                $preferredBranchId = null;
            }

            $fulfillment = ($data['fulfillment_preference'] ?? 'delivery') === 'store_pickup'
                ? 'store_pickup'
                : 'delivery';

            return ProductPreorder::query()->create([
                'preorder_code' => $this->generatePreorderCode(),
                'access_token' => $this->generateAccessToken(),
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'user_id' => $user?->getKey(),
                'preferred_branch_id' => $preferredBranchId,
                'customer_name' => trim((string) $data['customer_name']),
                'customer_phone' => $normalizedPhone,
                'customer_email' => $normalizedEmail,
                'fulfillment_preference' => $fulfillment,
                'shipping_address' => filled($data['shipping_address'] ?? null) ? trim((string) $data['shipping_address']) : null,
                'quantity' => $quantity,
                'note' => filled($data['note'] ?? null) ? trim((string) $data['note']) : null,
                'status' => ProductPreorder::STATUS_RESERVED,
            ]);
        }, attempts: 3);

        $preorder->load(['product', 'variant', 'preferredBranch', 'user']);

        Mail::to($preorder->customer_email)->queue(new PreorderConfirmedMail($preorder));

        $notifiableUser = $this->resolveNotifiableUser($preorder);
        if ($notifiableUser !== null) {
            $notifiableUser->notify(new PreorderStatusNotification(
                preorder: $preorder,
                title: 'Đăng ký đặt trước thành công',
                message: sprintf(
                    'Mã đặt trước %s cho %s đã được ghi nhận. Bạn sẽ nhận thông báo mua ưu tiên trước %d giờ ngay khi hàng về.',
                    $preorder->preorder_code,
                    $preorder->product?->name ?? 'sản phẩm mới',
                    $preorder->product?->preorderPriorityHours() ?? 24,
                ),
            ));
        }

        $this->adminNotificationService->preorderCreated($preorder);

        return $preorder;
    }

    /**
     * Admin xác nhận sản phẩm đã nhập về chính thức -> mở cửa sổ ưu tiên 24 giờ (1 ngày) và báo toàn bộ khách đặt trước.
     *
     * @param  array<int, int>  $variantRestocks  Map variant_id => quantity_to_add
     * @return array{notified_count: int, public_sale_at: Carbon, priority_hours: int, total_stock: int}
     */
    public function markProductArrivedAndNotify(
        Product $product,
        ?int $priorityHours = null,
        ?int $restockBranchId = null,
        array $variantRestocks = [],
        ?User $actor = null,
    ): array {
        $notifiedPreorders = collect();
        $arrivedAt = now();
        $hours = max(1, min(168, (int) ($priorityHours ?? $product->preorderPriorityHours())));
        $publicSaleAt = $arrivedAt->copy()->addHours($hours);
        $restockedVariantIds = [];

        $totalStock = DB::transaction(function () use (
            $product,
            $restockBranchId,
            $variantRestocks,
            $actor,
            $arrivedAt,
            $hours,
            $publicSaleAt,
            &$notifiedPreorders,
            &$restockedVariantIds,
        ): int {
            $lockedProduct = Product::query()
                ->with('variants')
                ->lockForUpdate()
                ->findOrFail($product->id);

            $restockBranch = null;
            if ($restockBranchId !== null) {
                $restockBranch = Branch::query()->active()->find($restockBranchId);
            }
            if ($restockBranch === null) {
                $restockBranch = Branch::query()->active()->orderByDesc('is_default')->orderBy('id')->first();
            }

            foreach ($variantRestocks as $variantId => $qtyToAdd) {
                $addQty = max(0, (int) $qtyToAdd);
                if ($addQty <= 0) {
                    continue;
                }

                $variant = $lockedProduct->variants->firstWhere('id', (int) $variantId);
                if ($variant === null) {
                    continue;
                }

                if ($restockBranch !== null && Schema::hasTable('branch_inventories')) {
                    $inventory = BranchInventory::query()
                        ->where('branch_id', $restockBranch->id)
                        ->where('product_variant_id', $variant->id)
                        ->lockForUpdate()
                        ->first();

                    if ($inventory === null) {
                        $inventory = BranchInventory::query()->create([
                            'branch_id' => $restockBranch->id,
                            'product_variant_id' => $variant->id,
                            'stock_quantity' => 0,
                            'low_stock_threshold' => max(0, (int) ($variant->low_stock_threshold ?? 5)),
                        ]);
                    }

                    $before = (int) $inventory->stock_quantity;
                    $after = $before + $addQty;
                    $inventory->forceFill(['stock_quantity' => $after])->save();
                    $variant->syncTotalStockQuantity();

                    if (Schema::hasTable('stock_movements')) {
                        StockMovement::query()->create([
                            'branch_id' => $restockBranch->id,
                            'product_variant_id' => $variant->id,
                            'user_id' => $actor?->getKey(),
                            'type' => 'restock',
                            'quantity_change' => $addQty,
                            'quantity_before' => $before,
                            'quantity_after' => $after,
                            'note' => "Nhập hàng đợt mở bán Pre-order [{$lockedProduct->name}]",
                        ]);
                    }
                } else {
                    $variant->increment('stock_quantity', $addQty);
                    $variant->refresh();
                }

                $restockedVariantIds[] = (int) $variant->id;
            }

            $freshTotalStock = (int) $lockedProduct->variants()
                ->where('is_active', true)
                ->sum('stock_quantity');

            if ($freshTotalStock <= 0) {
                throw ValidationException::withMessages([
                    'restock' => 'Tổng tồn kho sản phẩm đang bằng 0. Vui lòng nhập số lượng hàng về kho trước khi xác nhận mở bán ưu tiên.',
                ]);
            }

            $lockedProduct->forceFill([
                'is_preorder_enabled' => true,
                'preorder_arrived_at' => $lockedProduct->preorder_arrived_at ?? $arrivedAt,
                'preorder_public_sale_at' => $publicSaleAt,
                'preorder_priority_hours' => $hours,
            ])->save();

            $preorders = ProductPreorder::query()
                ->where('product_id', $lockedProduct->id)
                ->where('status', ProductPreorder::STATUS_RESERVED)
                ->lockForUpdate()
                ->get();

            foreach ($preorders as $preorder) {
                $preorder->forceFill([
                    'status' => ProductPreorder::STATUS_NOTIFIED,
                    'notified_at' => $arrivedAt,
                    'priority_expires_at' => $publicSaleAt,
                ])->save();
            }

            $notifiedPreorders = $preorders;

            return $freshTotalStock;
        }, attempts: 3);

        if ($restockedVariantIds !== []) {
            $this->atomicStockService->invalidateAllBranchesForVariants($restockedVariantIds);
            $this->inventoryAlertService->clearCache();
        }

        foreach ($notifiedPreorders as $preorder) {
            $this->dispatchArrivalNotification($preorder);
        }

        return [
            'notified_count' => $notifiedPreorders->count(),
            'public_sale_at' => $publicSaleAt,
            'priority_hours' => $hours,
            'total_stock' => $totalStock,
        ];
    }

    /**
     * Gửi email + thông báo trong app cho khách hàng đặt trước khi hàng đã nhập về.
     */
    public function dispatchArrivalNotification(ProductPreorder $preorder): void
    {
        $preorder->loadMissing(['product', 'variant', 'preferredBranch', 'user']);

        Mail::to($preorder->customer_email)->queue(new PreorderArrivedMail($preorder));

        $notifiableUser = $this->resolveNotifiableUser($preorder);
        if ($notifiableUser !== null) {
            $deadlineLabel = $preorder->priority_expires_at?->format('H:i d/m/Y') ?? 'trong 24 giờ tới';

            $notifiableUser->notify(new PreorderStatusNotification(
                preorder: $preorder,
                title: 'Sản phẩm đặt trước đã về hàng — Mua ưu tiên ngay!',
                message: sprintf(
                    '%s (suất %s) đã có hàng. Bạn có quyền mua & thanh toán ưu tiên trước %s.',
                    $preorder->product?->name ?? 'Sản phẩm đặt trước',
                    $preorder->preorder_code,
                    $deadlineLabel,
                ),
            ));
        }
    }

    /**
     * Kết thúc sớm cửa sổ ưu tiên 24h và mở bán đại trà ngay.
     */
    public function openPublicSaleNow(Product $product): int
    {
        return DB::transaction(function () use ($product): int {
            $now = now();
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);

            $locked->forceFill([
                'preorder_arrived_at' => $locked->preorder_arrived_at ?? $now,
                'preorder_public_sale_at' => $now,
            ])->save();

            return ProductPreorder::query()
                ->where('product_id', $locked->id)
                ->where('status', ProductPreorder::STATUS_NOTIFIED)
                ->update([
                    'status' => ProductPreorder::STATUS_EXPIRED,
                    'updated_at' => $now,
                ]);
        }, attempts: 3);
    }

    /**
     * Tự động đánh dấu hết hạn các suất ưu tiên đã quá hạn 24h.
     */
    public function expireElapsedWindows(): int
    {
        return ProductPreorder::query()
            ->where('status', ProductPreorder::STATUS_NOTIFIED)
            ->whereNotNull('priority_expires_at')
            ->where('priority_expires_at', '<=', now())
            ->update([
                'status' => ProductPreorder::STATUS_EXPIRED,
                'updated_at' => now(),
            ]);
    }

    public function unlockTokenInSession(Request $request, ProductPreorder $preorder): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $tokens = $request->session()->get(self::SESSION_PRIORITY_TOKENS_KEY, []);
        $tokens = is_array($tokens) ? $tokens : [];
        $tokens[(int) $preorder->product_id] = $preorder->access_token;
        $request->session()->put(self::SESSION_PRIORITY_TOKENS_KEY, $tokens);
    }

    /**
     * Tìm suất đặt trước đang có hiệu lực ưu tiên 24h của người dùng hoặc phiên khách vãng lai.
     */
    public function findActivePriorityPreorder(Product $product, ?User $user = null, ?Request $request = null): ?ProductPreorder
    {
        if (! Schema::hasTable('product_preorders')) {
            return null;
        }

        $sessionTokens = [];
        if ($request !== null && $request->hasSession()) {
            $rawTokens = $request->session()->get(self::SESSION_PRIORITY_TOKENS_KEY, []);
            if (is_array($rawTokens)) {
                $sessionTokens = array_values(array_filter($rawTokens, static fn ($v): bool => is_string($v) && $v !== ''));
            }
        }

        if ($user === null && $sessionTokens === []) {
            return null;
        }

        return ProductPreorder::query()
            ->where('product_id', $product->id)
            ->where('status', ProductPreorder::STATUS_NOTIFIED)
            ->where(function ($query): void {
                $query->whereNull('priority_expires_at')
                    ->orWhere('priority_expires_at', '>', now());
            })
            ->where(function ($query) use ($user, $sessionTokens): void {
                $hasClause = false;

                if ($sessionTokens !== []) {
                    $query->whereIn('access_token', $sessionTokens);
                    $hasClause = true;
                }

                if ($user !== null) {
                    $method = $hasClause ? 'orWhere' : 'where';
                    $query->{$method}(function ($userQuery) use ($user): void {
                        $userQuery->where('user_id', $user->getKey());
                        if (filled($user->email)) {
                            $userQuery->orWhere('customer_email', mb_strtolower(trim((string) $user->email)));
                        }
                    });
                }
            })
            ->orderBy('id')
            ->first();
    }

    /**
     * Kiểm tra quyền mua biến thể theo giai đoạn Pre-order / Cửa sổ ưu tiên 24h.
     */
    public function assertCanPurchaseVariant(
        ProductVariant $variant,
        int $quantity,
        ?User $user = null,
        ?Request $request = null,
    ): ?ProductPreorder {
        $product = $variant->relationLoaded('product') ? $variant->product : $variant->product()->first();
        if ($product === null) {
            return null;
        }

        $phase = $product->preorderPhase();
        if ($phase === 'none' || $phase === 'public_open') {
            return null;
        }

        if ($phase === 'open') {
            $releaseText = $product->preorder_release_at !== null
                ? ' (dự kiến mở bán từ '.$product->preorder_release_at->format('H:i d/m/Y').')'
                : '';

            throw ValidationException::withMessages([
                'quantity' => "{$product->name} đang mở đặt trước (Pre-order){$releaseText}. Vui lòng đăng ký đặt trước để giữ suất mua ưu tiên trước {$product->preorderPriorityHours()} giờ.",
            ]);
        }

        // Phase: priority_window (24h ưu tiên dành riêng cho khách đã đặt trước)
        $priorityPreorder = $this->findActivePriorityPreorder($product, $user, $request);
        if ($priorityPreorder === null) {
            $publicAt = $product->preorder_public_sale_at?->format('H:i d/m/Y') ?? 'sau 24 giờ';

            throw ValidationException::withMessages([
                'quantity' => "{$product->name} đang trong thời gian mở bán ưu tiên {$product->preorderPriorityHours()} giờ dành riêng cho khách đã đặt trước. Khách chưa đặt trước có thể mua từ {$publicAt}.",
            ]);
        }

        if ($quantity > $priorityPreorder->quantity) {
            throw ValidationException::withMessages([
                'quantity' => "Suất đặt trước ưu tiên {$priorityPreorder->preorder_code} của bạn được giữ tối đa {$priorityPreorder->quantity} sản phẩm trong thời gian ưu tiên.",
            ]);
        }

        return $priorityPreorder;
    }

    /**
     * Đánh dấu các suất đặt trước đã chuyển thành đơn hàng thật sau khi đặt hàng qua Checkout chuẩn.
     *
     * @param  list<int>  $preorderIds
     */
    public function markPreordersConverted(array $preorderIds, Order $order): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $preorderIds))));
        if ($ids === []) {
            return;
        }

        ProductPreorder::query()
            ->whereIn('id', $ids)
            ->where('status', ProductPreorder::STATUS_NOTIFIED)
            ->update([
                'status' => ProductPreorder::STATUS_CONVERTED,
                'converted_order_id' => $order->id,
                'converted_at' => now(),
                'user_id' => DB::raw('COALESCE(user_id, '.(int) $order->user_id.')'),
                'updated_at' => now(),
            ]);
    }

    /**
     * Xác nhận mua & tạo đơn hàng trực tiếp từ trang nhận suất ưu tiên (/pre-order/claim/{token}).
     * Hoạt động cho cả khách vãng lai (không cần đăng nhập) lẫn khách đã có tài khoản.
     *
     * @param  array<string, mixed>  $checkoutData
     */
    public function confirmPriorityOrder(ProductPreorder $preorder, array $checkoutData, ?User $actingUser = null): Order
    {
        $order = DB::transaction(function () use ($preorder, $checkoutData, $actingUser): Order {
            $lockedPreorder = ProductPreorder::query()
                ->with(['product', 'variant'])
                ->lockForUpdate()
                ->findOrFail($preorder->id);

            if ($lockedPreorder->status === ProductPreorder::STATUS_CONVERTED && $lockedPreorder->converted_order_id !== null) {
                throw ValidationException::withMessages([
                    'preorder' => 'Suất đặt trước này đã được xác nhận mua trước đó.',
                ]);
            }

            if (! $lockedPreorder->canConfirmPurchase()) {
                throw ValidationException::withMessages([
                    'preorder' => 'Suất đặt trước chưa đến thời điểm mở bán ưu tiên hoặc đã hết hạn.',
                ]);
            }

            $product = Product::query()->lockForUpdate()->findOrFail($lockedPreorder->product_id);
            $variantId = ! empty($checkoutData['product_variant_id'])
                ? (int) $checkoutData['product_variant_id']
                : ($lockedPreorder->product_variant_id ?? $product->variants()->where('is_active', true)->value('id'));

            $variant = ProductVariant::query()
                ->with('product')
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->findOrFail((int) $variantId);

            $qty = max(1, (int) $lockedPreorder->quantity);
            if (! $variant->is_active || ! $product->is_active) {
                throw ValidationException::withMessages([
                    'product_variant_id' => 'Phiên bản sản phẩm hiện không khả dụng.',
                ]);
            }

            if ($qty > (int) $variant->stock_quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Phiên bản {$variant->sku} hiện chỉ còn {$variant->stock_quantity} sản phẩm trong kho.",
                ]);
            }

            $orderUser = $this->resolveOrCreateOrderUser($lockedPreorder, $actingUser);

            $fulfillmentType = ($checkoutData['fulfillment_type'] ?? 'delivery') === 'store_pickup'
                ? 'store_pickup'
                : 'delivery';

            $receiverName = trim((string) ($checkoutData['receiver_name'] ?? $lockedPreorder->customer_name));
            $receiverPhone = trim((string) ($checkoutData['receiver_phone'] ?? $lockedPreorder->customer_phone));
            $destProvince = trim((string) ($checkoutData['province'] ?? $this->shippingService->originAddress()['province']));
            $ward = trim((string) ($checkoutData['ward'] ?? ''));
            $streetAddress = trim((string) ($checkoutData['street_address'] ?? ''));

            $itemsCollection = collect([[
                'variant' => $variant,
                'quantity' => $qty,
            ]]);

            $preferredBranchId = ! empty($checkoutData['pickup_branch_id'])
                ? (int) $checkoutData['pickup_branch_id']
                : ($lockedPreorder->preferred_branch_id ? (int) $lockedPreorder->preferred_branch_id : null);

            $branch = $this->shippingService->resolveBestBranch(
                $destProvince,
                $itemsCollection,
                $preferredBranchId,
                $this->branchInventoryService,
            );

            $unitPrice = (string) $variant->currentPrice();
            $unitMinor = $this->toMinorUnits($unitPrice);
            $subtotalMinor = $unitMinor * $qty;
            $weightGrams = $this->shippingService->calculateWeightGrams($itemsCollection);

            if ($fulfillmentType === 'store_pickup') {
                $pickupBranch = $preferredBranchId
                    ? (Branch::query()->active()->find($preferredBranchId) ?? $branch)
                    : $branch;
                $shippingQuote = [
                    'label' => 'Đặt giữ & nhận tại cửa hàng',
                    'fee' => 0,
                ];
                $shippingAddress = $pickupBranch !== null
                    ? "Nhận tại chi nhánh {$pickupBranch->name} — {$pickupBranch->full_address}"
                    : 'Nhận tại cửa hàng D&D';
                $pickupBranchId = $pickupBranch?->id;
            } else {
                $shippingMethodKey = (string) ($checkoutData['shipping_method'] ?? 'standard');
                $shippingQuote = $this->shippingService->calculateForMethod(
                    $shippingMethodKey,
                    $destProvince,
                    $weightGrams,
                    (float) $this->fromMinorUnits($subtotalMinor),
                    $branch,
                );
                $shippingAddress = implode(', ', array_filter([$streetAddress, $ward, $destProvince]));
                $pickupBranchId = null;
            }

            $shippingFeeMinor = ((int) $shippingQuote['fee']) * 100;
            $paymentMethod = (string) ($checkoutData['payment_method'] ?? 'cod');
            $noteParts = array_filter([
                "[Ưu tiên Pre-order {$lockedPreorder->preorder_code}]",
                $product->preorder_perk_text ? "Ưu đãi: {$product->preorder_perk_text}" : null,
                filled($checkoutData['note'] ?? null) ? trim((string) $checkoutData['note']) : null,
            ]);

            $order = Order::query()->create([
                'order_code' => 'ST'.now()->format('ymd').Str::upper(Str::random(8)),
                'user_id' => $orderUser->getKey(),
                'branch_id' => $branch?->id,
                'receiver_name' => $receiverName,
                'receiver_phone' => $receiverPhone,
                'shipping_address' => $shippingAddress,
                'shipping_method' => $shippingQuote['label'],
                'fulfillment_type' => $fulfillmentType,
                'pickup_branch_id' => $pickupBranchId,
                'note' => implode(' · ', $noteParts),
                'subtotal' => $this->fromMinorUnits($subtotalMinor),
                'discount_amount' => '0.00',
                'loyalty_discount_amount' => '0.00',
                'shipping_fee' => $this->fromMinorUnits($shippingFeeMinor),
                'total_amount' => $this->fromMinorUnits($subtotalMinor + $shippingFeeMinor),
                'status' => 'pending',
                'payment_method' => $paymentMethod,
                'payment_status' => 'unpaid',
            ]);

            if (in_array($order->payment_method, ['vnpay', 'momo', 'paypal'], true)) {
                $order->paymentTransactions()->create([
                    'transaction_ref' => 'PAY'.Str::upper(Str::random(17)),
                    'gateway' => $order->payment_method,
                    'amount' => $order->total_amount,
                    'status' => 'pending',
                ]);
            }

            if ($branch !== null) {
                $this->branchInventoryService->deductStock($branch, $itemsCollection);
            } else {
                $variant->decrement('stock_quantity', $qty);
                $variant->forceFill(['last_sold_at' => now()])->save();
            }

            Product::query()->whereKey($product->id)->increment('total_sold', $qty);

            $variantInfo = implode(' / ', array_filter([
                $variant->color_name,
                $variant->ram,
                $variant->storage,
            ]));

            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_variant_id' => $variant->id,
                'product_name' => $product->name,
                'variant_info' => $variantInfo !== '' ? $variantInfo : $variant->sku,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'total_price' => $this->fromMinorUnits($subtotalMinor),
                'warranty_months_snapshot' => (int) $product->warranty_months,
                'warranty_expires_at' => null,
            ]);

            $this->inventoryReservationService->recordReservation($order);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => 'pending',
                'description' => OrderStatusFlow::defaultLogMessage($order, OrderStatusFlow::STATUS_PENDING)." (Xác nhận từ suất đặt trước ưu tiên {$lockedPreorder->preorder_code}).",
            ]);

            $lockedPreorder->forceFill([
                'product_variant_id' => $variant->id,
                'user_id' => $lockedPreorder->user_id ?? $orderUser->getKey(),
                'status' => ProductPreorder::STATUS_CONVERTED,
                'converted_order_id' => $order->id,
                'converted_at' => now(),
            ])->save();

            return $order->load(['items', 'statusHistories', 'paymentTransactions', 'branch', 'pickupBranch']);
        }, attempts: 3);

        $this->atomicStockService->invalidateAllBranchesForVariants(
            $order->items->pluck('product_variant_id')->map(static fn ($id): int => (int) $id)->all(),
        );
        $this->inventoryAlertService->clearCache();

        Mail::to($preorder->customer_email)->queue(new OrderConfirmationMail($order));
        $this->adminNotificationService->orderCreated($order);

        return $order;
    }

    public function cancelPreorder(ProductPreorder $preorder, ?string $reason = null): ProductPreorder
    {
        if (! $preorder->canCancel()) {
            throw ValidationException::withMessages([
                'preorder' => 'Suất đặt trước này không thể hủy ở trạng thái hiện tại.',
            ]);
        }

        $preorder->forceFill([
            'status' => ProductPreorder::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancel_reason' => filled($reason) ? trim((string) $reason) : 'Khách hàng chủ động hủy đặt trước.',
        ])->save();

        return $preorder->refresh();
    }

    private function resolveNotifiableUser(ProductPreorder $preorder): ?User
    {
        if ($preorder->user_id !== null) {
            return $preorder->relationLoaded('user') ? $preorder->user : User::query()->find($preorder->user_id);
        }

        return User::query()
            ->where('email', mb_strtolower(trim((string) $preorder->customer_email)))
            ->first();
    }

    private function resolveOrCreateOrderUser(ProductPreorder $preorder, ?User $actingUser): User
    {
        if ($actingUser !== null) {
            return $actingUser;
        }

        if ($preorder->user_id !== null) {
            $existing = User::query()->find($preorder->user_id);
            if ($existing !== null) {
                return $existing;
            }
        }

        $normalizedEmail = mb_strtolower(trim((string) $preorder->customer_email));
        $existingByEmail = User::query()->where('email', $normalizedEmail)->first();
        if ($existingByEmail !== null) {
            return $existingByEmail;
        }

        return User::query()->create([
            'name' => $preorder->customer_name,
            'email' => $normalizedEmail,
            'phone' => $preorder->customer_phone,
            'password' => Hash::make(Str::random(32)),
            'role' => 'customer',
            'is_active' => true,
        ]);
    }

    private function generatePreorderCode(): string
    {
        do {
            $code = 'PRE-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (ProductPreorder::query()->where('preorder_code', $code)->exists());

        return $code;
    }

    private function generateAccessToken(): string
    {
        do {
            $token = Str::random(48);
        } while (ProductPreorder::query()->where('access_token', $token)->exists());

        return $token;
    }

    private function toMinorUnits(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function fromMinorUnits(int $minorUnits): string
    {
        return number_format($minorUnits / 100, 2, '.', '');
    }
}
