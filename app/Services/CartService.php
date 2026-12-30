<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\UsedDeviceUnit;
use App\Models\User;
use App\Models\WarrantyPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    private const SESSION_KEY = 'store_cart';

    private const SESSION_USED_UNITS_KEY = 'store_cart_used_units';

    public function count(Request $request): int
    {
        if (! $request->hasSession()) {
            return 0;
        }

        if ($request->user() === null) {
            $items = $request->session()->get(self::SESSION_KEY, []);
            $usedUnits = $request->session()->get(self::SESSION_USED_UNITS_KEY, []);

            $newCount = is_array($items) ? array_sum(array_map('intval', $items)) : 0;
            $usedCount = is_array($usedUnits) ? count($usedUnits) : 0;

            return $newCount + $usedCount;
        }

        return (int) $this->userCart($request, $request->user())
            ->items()
            ->sum('quantity');
    }

    /**
     * @return array{cart_count: int, subtotal: string, bundle_discount: string, applied_bundles: list<array<string, mixed>>, line_totals: array<int, string>}
     */
    public function summary(Request $request): array
    {
        $items = $this->contents($request);
        $subtotalMinorUnits = 0;
        $lineTotals = [];
        $bundleLines = [];

        foreach ($items as $item) {
            if (isset($item['lineTotal'])) {
                $lineMinor = $this->toMinorUnits(number_format((float) $item['lineTotal'], 2, '.', ''));
            } else {
                $unitPrice = (string) ($item['unit_price'] ?? $item['variant']->currentPrice());
                $warrantyPrice = (string) ($item['warranty_package']?->price ?? '0.00');
                $lineMinor = ($this->toMinorUnits($unitPrice) + $this->toMinorUnits($warrantyPrice)) * (int) $item['quantity'];
            }
            $subtotalMinorUnits += $lineMinor;

            if ($item['used_unit'] === null) {
                $lineTotals[$item['variant']->id] = $this->fromMinorUnits($lineMinor);
                $bundleLines[] = [
                    'product_id' => (int) $item['variant']->product_id,
                    'variant_id' => (int) $item['variant']->id,
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => (float) ($item['unit_price'] ?? $item['variant']->currentPrice()),
                ];
            }
        }

        $bundleResult = app(ProductPromotionService::class)->calculateBundleDiscounts($bundleLines);
        $bundleDiscountMinor = $this->toMinorUnits(number_format((float) $bundleResult['total_discount'], 2, '.', ''));

        return [
            'cart_count' => (int) $items->sum('quantity'),
            'subtotal' => $this->fromMinorUnits($subtotalMinorUnits),
            'bundle_discount' => $this->fromMinorUnits($bundleDiscountMinor),
            'applied_bundles' => $bundleResult['applied_bundles'],
            'line_totals' => $lineTotals,
        ];
    }

    /**
     * @return Collection<int, array{
     *     cart_item_id: int|null,
     *     variant: ProductVariant,
     *     used_unit: UsedDeviceUnit|null,
     *     warranty_package: WarrantyPackage|null,
     *     unit_price: string,
     *     quantity: int,
     *     lineTotal: float
     * }>
     */
    public function contents(Request $request): Collection
    {
        if ($request->user() !== null) {
            $cart = $this->userCart($request, $request->user());
            $items = $cart->items()
                ->with(['variant.product', 'usedUnit.branch', 'usedUnit.images', 'warrantyPackage'])
                ->orderBy('id')
                ->get();

            $campaignPricing = app(CampaignPricingService::class);
            $campaignMap = $campaignPricing->preloadActiveForProductIds(
                $items->filter(static fn (CartItem $i): bool => $i->usedUnit === null)->pluck('variant.product_id')
            );

            return $items->map(function (CartItem $item) use ($campaignPricing, $campaignMap): array {
                $warrantyPrice = $item->warrantyPackage !== null
                    ? number_format((float) $item->warrantyPackage->price, 2, '.', '')
                    : '0.00';

                if ($item->usedUnit !== null) {
                    $unitPrice = number_format((float) $item->usedUnit->selling_price, 2, '.', '');

                    return [
                        'cart_item_id' => $item->id,
                        'variant' => $item->variant,
                        'used_unit' => $item->usedUnit,
                        'warranty_package' => $item->warrantyPackage,
                        'unit_price' => $unitPrice,
                        'quantity' => $item->quantity,
                        'lineTotal' => $this->lineTotalWithWarranty($unitPrice, $warrantyPrice, $item->quantity),
                        'is_campaign_price' => false,
                        'campaign_name' => null,
                        'campaign_quantity' => 0,
                    ];
                }

                $campaignItem = $campaignMap[(int) $item->variant->product_id] ?? null;
                $remainingSlots = $campaignItem?->remainingSlots();
                $eligibleCampaignQty = $campaignItem !== null
                    ? ($remainingSlots === null ? (int) $item->quantity : min((int) $item->quantity, $remainingSlots))
                    : 0;
                $line = $campaignPricing->calculateLineForQuantity($item->variant, (int) $item->quantity, $campaignItem, $eligibleCampaignQty);
                $unitPrice = $line['effective_unit_price'];

                return [
                    'cart_item_id' => $item->id,
                    'variant' => $item->variant,
                    'used_unit' => null,
                    'warranty_package' => $item->warrantyPackage,
                    'unit_price' => $unitPrice,
                    'quantity' => $item->quantity,
                    'lineTotal' => round(((float) $line['line_total']) + (((float) $warrantyPrice) * $item->quantity), 2),
                    'is_campaign_price' => $line['campaign_quantity'] > 0,
                    'campaign_name' => $line['campaign_quantity'] > 0 ? $campaignItem?->campaign?->name : null,
                    'campaign_quantity' => $line['campaign_quantity'],
                    'campaign_remaining_slots' => $remainingSlots,
                ];
            });
        }

        $rows = collect();

        $sessionItems = $request->session()->get(self::SESSION_KEY, []);
        if (is_array($sessionItems) && $sessionItems !== []) {
            $variants = ProductVariant::query()
                ->with('product')
                ->whereKey(array_keys($sessionItems))
                ->get()
                ->keyBy('id');

            $campaignPricing = app(CampaignPricingService::class);
            $campaignMap = $campaignPricing->preloadActiveForProductIds($variants->pluck('product_id'));

            foreach ($sessionItems as $variantId => $quantity) {
                $variant = $variants->get((int) $variantId);
                if ($variant === null) {
                    continue;
                }

                $qty = (int) $quantity;
                $campaignItem = $campaignMap[(int) $variant->product_id] ?? null;
                $remainingSlots = $campaignItem?->remainingSlots();
                $eligibleCampaignQty = $campaignItem !== null
                    ? ($remainingSlots === null ? $qty : min($qty, $remainingSlots))
                    : 0;
                $line = $campaignPricing->calculateLineForQuantity($variant, $qty, $campaignItem, $eligibleCampaignQty);
                $unitPrice = $line['effective_unit_price'];

                $rows->push([
                    'cart_item_id' => null,
                    'variant' => $variant,
                    'used_unit' => null,
                    'warranty_package' => null,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'lineTotal' => round((float) $line['line_total'], 2),
                    'is_campaign_price' => $line['campaign_quantity'] > 0,
                    'campaign_name' => $line['campaign_quantity'] > 0 ? $campaignItem?->campaign?->name : null,
                    'campaign_quantity' => $line['campaign_quantity'],
                    'campaign_remaining_slots' => $remainingSlots,
                ]);
            }
        }

        $sessionUsed = $request->session()->get(self::SESSION_USED_UNITS_KEY, []);
        if (is_array($sessionUsed) && $sessionUsed !== []) {
            $units = UsedDeviceUnit::query()
                ->with(['variant.product', 'branch', 'images'])
                ->whereKey(array_keys($sessionUsed))
                ->get()
                ->keyBy('id');

            $packageIds = collect($sessionUsed)
                ->pluck('warranty_package_id')
                ->filter()
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->all();

            $packages = $packageIds === []
                ? collect()
                : WarrantyPackage::query()->whereKey($packageIds)->get()->keyBy('id');

            foreach ($sessionUsed as $unitId => $meta) {
                $unit = $units->get((int) $unitId);
                if ($unit === null || $unit->variant === null) {
                    continue;
                }

                $pkgId = is_array($meta) ? ($meta['warranty_package_id'] ?? null) : null;
                $pkg = $pkgId ? $packages->get((int) $pkgId) : null;
                $unitPrice = number_format((float) $unit->selling_price, 2, '.', '');
                $warrantyPrice = $pkg ? number_format((float) $pkg->price, 2, '.', '') : '0.00';

                $rows->push([
                    'cart_item_id' => null,
                    'variant' => $unit->variant,
                    'used_unit' => $unit,
                    'warranty_package' => $pkg,
                    'unit_price' => $unitPrice,
                    'quantity' => 1,
                    'lineTotal' => $this->lineTotalWithWarranty($unitPrice, $warrantyPrice, 1),
                ]);
            }
        }

        return $rows->values();
    }

    public function add(Request $request, int $variantId, int $quantity, ?int $warrantyPackageId = null): void
    {
        $variant = ProductVariant::query()->with('product')->findOrFail($variantId);

        app(PreorderService::class)->assertCanPurchaseVariant($variant, $quantity, $request->user(), $request);

        if (! $variant->is_active || $quantity > $variant->stock_quantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Sản phẩm không hoạt động hoặc số lượng vượt quá tồn kho.',
            ]);
        }

        $resolvedPackageId = $this->resolveWarrantyPackageId($warrantyPackageId);

        if ($request->user() === null) {
            $items = $request->session()->get(self::SESSION_KEY, []);
            $items = is_array($items) ? $items : [];
            $nextQuantity = (int) ($items[$variantId] ?? 0) + $quantity;

            if ($nextQuantity > $variant->stock_quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'Số lượng trong giỏ vượt quá tồn kho hiện tại.',
                ]);
            }

            $otherProductQty = $this->guestProductQuantity($items, (int) $variant->product_id, $variantId);
            app(PreorderService::class)->assertCanPurchaseVariant($variant, $otherProductQty + $nextQuantity, null, $request);
            $this->assertHotSaleSlotLimit((int) $variant->product_id, $otherProductQty + $nextQuantity);

            $items[$variantId] = $nextQuantity;
            $request->session()->put(self::SESSION_KEY, $items);

            return;
        }

        DB::transaction(function () use ($request, $variantId, $quantity, $resolvedPackageId): void {
            $cart = $this->userCart($request, $request->user());
            $variant = ProductVariant::query()->with('product')->lockForUpdate()->findOrFail($variantId);
            $item = $cart->items()
                ->where('product_variant_id', $variantId)
                ->whereNull('used_device_unit_id')
                ->lockForUpdate()
                ->first();
            $nextQuantity = ($item?->quantity ?? 0) + $quantity;

            if (! $variant->is_active || $nextQuantity > $variant->stock_quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'Sản phẩm không hoạt động hoặc số lượng vượt quá tồn kho.',
                ]);
            }

            $otherProductQty = $this->dbCartProductQuantity($cart, (int) $variant->product_id, $variantId);
            app(PreorderService::class)->assertCanPurchaseVariant($variant, $otherProductQty + $nextQuantity, $request->user(), $request);
            $this->assertHotSaleSlotLimit((int) $variant->product_id, $otherProductQty + $nextQuantity);

            if ($item === null) {
                $cart->items()->create([
                    'product_variant_id' => $variantId,
                    'used_device_unit_id' => null,
                    'warranty_package_id' => $resolvedPackageId,
                    'quantity' => $quantity,
                ]);

                return;
            }

            $updates = ['quantity' => $nextQuantity];
            if ($resolvedPackageId !== null) {
                $updates['warranty_package_id'] = $resolvedPackageId;
            }

            $item->update($updates);
        }, attempts: 3);
    }

    /**
     * Thêm 1 chiếc máy Like New đích danh theo IMEI vào giỏ hàng (số lượng cố định = 1).
     */
    public function addUsedUnit(Request $request, int $usedUnitId, ?int $warrantyPackageId = null): void
    {
        $unit = UsedDeviceUnit::query()->with('variant')->findOrFail($usedUnitId);

        if (! $unit->isAvailableForSale()) {
            throw ValidationException::withMessages([
                'used_device_unit_id' => 'Chiếc máy Like New này hiện không còn sẵn sàng để đặt mua (đang được giữ đơn hoặc đã bán).',
            ]);
        }

        $resolvedPackageId = $this->resolveWarrantyPackageId($warrantyPackageId);

        if ($request->user() === null) {
            $usedItems = $request->session()->get(self::SESSION_USED_UNITS_KEY, []);
            $usedItems = is_array($usedItems) ? $usedItems : [];
            $usedItems[$unit->id] = [
                'warranty_package_id' => $resolvedPackageId,
            ];
            $request->session()->put(self::SESSION_USED_UNITS_KEY, $usedItems);

            return;
        }

        DB::transaction(function () use ($request, $unit, $resolvedPackageId): void {
            $cart = $this->userCart($request, $request->user());
            $lockedUnit = UsedDeviceUnit::query()->lockForUpdate()->findOrFail($unit->id);

            if (! $lockedUnit->isAvailableForSale()) {
                throw ValidationException::withMessages([
                    'used_device_unit_id' => 'Chiếc máy Like New này vừa được khách hàng khác đặt giữ hoặc không còn mở bán.',
                ]);
            }

            $existing = $cart->items()
                ->where('used_device_unit_id', $lockedUnit->id)
                ->lockForUpdate()
                ->first();

            if ($existing === null) {
                $cart->items()->create([
                    'product_variant_id' => $lockedUnit->product_variant_id,
                    'used_device_unit_id' => $lockedUnit->id,
                    'warranty_package_id' => $resolvedPackageId,
                    'quantity' => 1,
                ]);

                return;
            }

            $existing->update([
                'warranty_package_id' => $resolvedPackageId,
                'quantity' => 1,
            ]);
        }, attempts: 3);
    }

    public function removeUsedUnit(Request $request, int $usedUnitId): void
    {
        if ($request->user() === null) {
            $usedItems = $request->session()->get(self::SESSION_USED_UNITS_KEY, []);
            $usedItems = is_array($usedItems) ? $usedItems : [];
            unset($usedItems[$usedUnitId]);
            $request->session()->put(self::SESSION_USED_UNITS_KEY, $usedItems);

            return;
        }

        $this->userCart($request, $request->user())
            ->items()
            ->where('used_device_unit_id', $usedUnitId)
            ->delete();
    }

    public function update(Request $request, int $variantId, int $quantity): void
    {
        $variant = ProductVariant::query()->with('product')->findOrFail($variantId);

        app(PreorderService::class)->assertCanPurchaseVariant($variant, $quantity, $request->user(), $request);

        if (! $variant->is_active || $quantity > $variant->stock_quantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Sản phẩm không hoạt động hoặc số lượng vượt quá tồn kho hiện tại.',
            ]);
        }

        if ($request->user() === null) {
            $items = $request->session()->get(self::SESSION_KEY, []);

            if (! is_array($items) || ! array_key_exists($variantId, $items)) {
                abort(404);
            }

            $otherProductQty = $this->guestProductQuantity($items, (int) $variant->product_id, $variantId);
            app(PreorderService::class)->assertCanPurchaseVariant($variant, $otherProductQty + $quantity, null, $request);
            $this->assertHotSaleSlotLimit((int) $variant->product_id, $otherProductQty + $quantity);

            $items[$variantId] = $quantity;
            $request->session()->put(self::SESSION_KEY, $items);

            return;
        }

        DB::transaction(function () use ($request, $variantId, $quantity): void {
            $cart = $this->userCart($request, $request->user());
            $variant = ProductVariant::query()->with('product')->lockForUpdate()->findOrFail($variantId);

            if (! $variant->is_active || $quantity > $variant->stock_quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'Sản phẩm không hoạt động hoặc số lượng vượt quá tồn kho hiện tại.',
                ]);
            }

            $otherProductQty = $this->dbCartProductQuantity($cart, (int) $variant->product_id, $variantId);
            app(PreorderService::class)->assertCanPurchaseVariant($variant, $otherProductQty + $quantity, $request->user(), $request);
            $this->assertHotSaleSlotLimit((int) $variant->product_id, $otherProductQty + $quantity);

            $cart->items()
                ->where('product_variant_id', $variantId)
                ->whereNull('used_device_unit_id')
                ->lockForUpdate()
                ->firstOrFail()
                ->update(['quantity' => $quantity]);
        }, attempts: 3);
    }

    public function remove(Request $request, int $variantId): void
    {
        if ($request->user() === null) {
            $items = $request->session()->get(self::SESSION_KEY, []);
            $items = is_array($items) ? $items : [];
            unset($items[$variantId]);
            $request->session()->put(self::SESSION_KEY, $items);

            return;
        }

        $this->userCart($request, $request->user())
            ->items()
            ->where('product_variant_id', $variantId)
            ->whereNull('used_device_unit_id')
            ->delete();
    }

    public function clear(User $user): void
    {
        $user->cart?->items()->delete();
    }

    private function userCart(Request $request, User $user): Cart
    {
        $cart = Cart::query()->firstOrCreate(['user_id' => $user->getKey()]);
        $guestItems = $request->session()->get(self::SESSION_KEY, []);
        $guestUsed = $request->session()->get(self::SESSION_USED_UNITS_KEY, []);

        $hasGuestNew = is_array($guestItems) && $guestItems !== [];
        $hasGuestUsed = is_array($guestUsed) && $guestUsed !== [];

        if (! $hasGuestNew && ! $hasGuestUsed) {
            return $cart;
        }

        DB::transaction(function () use ($cart, $guestItems, $guestUsed, $hasGuestNew, $hasGuestUsed): void {
            if ($hasGuestNew) {
                foreach ($guestItems as $variantId => $quantity) {
                    $guestQty = (int) $quantity;
                    if ($guestQty <= 0) {
                        continue;
                    }

                    $variant = ProductVariant::query()->find((int) $variantId);

                    if ($variant === null || ! $variant->is_active || (int) $variant->stock_quantity <= 0) {
                        continue;
                    }

                    $item = $cart->items()
                        ->where('product_variant_id', $variant->id)
                        ->whereNull('used_device_unit_id')
                        ->first();
                    $mergedQuantity = min(($item?->quantity ?? 0) + $guestQty, (int) $variant->stock_quantity);
                    $campaignItem = app(CampaignPricingService::class)->activeCampaignProductForProduct((int) $variant->product_id);
                    $remainingSlots = $campaignItem?->remainingSlots();
                    if ($remainingSlots !== null) {
                        $otherQty = $this->dbCartProductQuantity($cart, (int) $variant->product_id, $variant->id);
                        $maxForVariant = max(0, $remainingSlots - $otherQty);
                        $mergedQuantity = min($mergedQuantity, $maxForVariant);
                        if ($mergedQuantity <= 0) {
                            continue;
                        }
                    }

                    if ($item === null) {
                        $cart->items()->create([
                            'product_variant_id' => $variant->id,
                            'quantity' => $mergedQuantity,
                        ]);

                        continue;
                    }

                    $item->update(['quantity' => $mergedQuantity]);
                }
            }

            if ($hasGuestUsed) {
                foreach ($guestUsed as $unitId => $meta) {
                    $unit = UsedDeviceUnit::query()->find((int) $unitId);
                    if ($unit === null || ! $unit->isAvailableForSale()) {
                        continue;
                    }

                    $pkgId = is_array($meta) && isset($meta['warranty_package_id'])
                        ? $this->resolveWarrantyPackageId((int) $meta['warranty_package_id'])
                        : null;

                    $cart->items()->updateOrCreate(
                        ['used_device_unit_id' => $unit->id],
                        [
                            'product_variant_id' => $unit->product_variant_id,
                            'warranty_package_id' => $pkgId,
                            'quantity' => 1,
                        ],
                    );
                }
            }
        }, attempts: 3);

        $request->session()->forget([self::SESSION_KEY, self::SESSION_USED_UNITS_KEY]);

        return $cart;
    }

    /**
     * Chặn thêm hoặc tăng số lượng vào giỏ vượt quá số suất Hot Sale còn lại.
     */
    private function assertHotSaleSlotLimit(int $productId, int $requestedTotalForProduct): void
    {
        $campaignItem = app(CampaignPricingService::class)->activeCampaignProductForProduct($productId);
        if ($campaignItem === null) {
            return;
        }

        $remainingSlots = $campaignItem->remainingSlots();
        if ($remainingSlots === null || $requestedTotalForProduct <= $remainingSlots) {
            return;
        }

        $campaignName = trim((string) ($campaignItem->campaign?->name ?? 'Hot Sale'));
        $message = $remainingSlots <= 0
            ? "Chương trình {$campaignName} đã hết suất ưu đãi cho sản phẩm này."
            : ($remainingSlots === 1
                ? "Sản phẩm đang áp dụng {$campaignName} và chỉ còn 1 suất ưu đãi — bạn chỉ có thể đặt tối đa 1 sản phẩm vào giỏ hàng."
                : "Sản phẩm đang áp dụng {$campaignName} và chỉ còn {$remainingSlots} suất ưu đãi — giỏ hàng chỉ có thể đặt tối đa {$remainingSlots} sản phẩm.");

        throw ValidationException::withMessages([
            'quantity' => $message,
        ]);
    }

    /**
     * @param  array<int|string, mixed>  $sessionItems
     */
    private function guestProductQuantity(array $sessionItems, int $productId, ?int $excludeVariantId = null): int
    {
        $variantIds = array_filter(
            array_map('intval', array_keys($sessionItems)),
            static fn (int $id): bool => $id > 0 && $id !== $excludeVariantId
        );

        if ($variantIds === []) {
            return 0;
        }

        $matchingIds = ProductVariant::query()
            ->where('product_id', $productId)
            ->whereIn('id', $variantIds)
            ->pluck('id')
            ->all();

        $total = 0;
        foreach ($matchingIds as $id) {
            $total += max(0, (int) ($sessionItems[$id] ?? 0));
        }

        return $total;
    }

    private function dbCartProductQuantity(Cart $cart, int $productId, ?int $excludeVariantId = null): int
    {
        return (int) $cart->items()
            ->whereNull('used_device_unit_id')
            ->when($excludeVariantId !== null, static fn ($q) => $q->where('product_variant_id', '!=', $excludeVariantId))
            ->whereHas('variant', static fn ($q) => $q->where('product_id', $productId))
            ->sum('quantity');
    }

    private function resolveWarrantyPackageId(?int $packageId): ?int
    {
        if ($packageId === null || $packageId <= 0) {
            return null;
        }

        $package = WarrantyPackage::query()->active()->find($packageId);

        return $package?->id;
    }

    private function lineTotalWithWarranty(string $unitPrice, string $warrantyPrice, int $quantity): float
    {
        $totalMinor = ($this->toMinorUnits($unitPrice) + $this->toMinorUnits($warrantyPrice)) * $quantity;

        return (float) $this->fromMinorUnits($totalMinor);
    }

    private function toMinorUnits(string $amount): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
            throw new \UnexpectedValueException('Product variant price must be a non-negative decimal amount.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function fromMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
