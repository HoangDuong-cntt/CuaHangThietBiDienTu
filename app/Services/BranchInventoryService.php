<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Validation\ValidationException;

class BranchInventoryService
{
    /**
     * Kiểm tra chi nhánh có đủ tồn kho cho toàn bộ danh sách sản phẩm trong giỏ hay không.
     *
     * @param  iterable<int, mixed>  $items
     */
    public function hasSufficientStock(Branch $branch, iterable $items): bool
    {
        $requiredByVariant = $this->extractRequiredQuantities($items);
        if ($requiredByVariant === []) {
            return true;
        }

        $stocks = BranchInventory::query()
            ->where('branch_id', $branch->id)
            ->whereIn('product_variant_id', array_keys($requiredByVariant))
            ->pluck('stock_quantity', 'product_variant_id');

        foreach ($requiredByVariant as $variantId => $qty) {
            if ((int) ($stocks[$variantId] ?? 0) < $qty) {
                return false;
            }
        }

        return true;
    }

    /**
     * Trừ tồn kho tại đúng chi nhánh xuất hàng và đồng bộ lại tổng tồn kho của biến thể.
     *
     * @param  iterable<int, mixed>  $items
     */
    public function deductStock(Branch $branch, iterable $items): void
    {
        $requiredByVariant = $this->extractRequiredQuantities($items);

        foreach ($requiredByVariant as $variantId => $qty) {
            $inventory = BranchInventory::query()
                ->where('branch_id', $branch->id)
                ->where('product_variant_id', $variantId)
                ->lockForUpdate()
                ->first();

            $available = (int) ($inventory?->stock_quantity ?? 0);

            if ($inventory === null || $available < $qty) {
                $variant = ProductVariant::with('product')->find($variantId);
                $name = $variant?->product?->name ?? "Biến thể #{$variantId}";

                throw ValidationException::withMessages([
                    'branch_id' => "Chi nhánh {$branch->name} chỉ còn {$available} sản phẩm {$name}.",
                ]);
            }

            $inventory->decrement('stock_quantity', $qty);
            $after = $available - $qty;
            $threshold = (int) $inventory->low_stock_threshold;

            if ($variant = ProductVariant::query()->lockForUpdate()->find($variantId)) {
                $variant->last_sold_at = now();
                $variant->syncTotalStockQuantity();

                app(InventoryAlertService::class)->notifyThresholdCrossed(
                    branch: $branch,
                    variant: $variant,
                    beforeQty: $available,
                    afterQty: $after,
                    threshold: $threshold,
                );
            }
        }
    }

    /**
     * Hoàn lại tồn kho cho đúng chi nhánh khi hủy đơn hàng.
     */
    public function restoreStock(Order $order): void
    {
        if (! $order->branch_id) {
            return;
        }

        $order->loadMissing('items');

        foreach ($order->items as $item) {
            if (! $item->product_variant_id || $item->used_device_unit_id !== null) {
                continue;
            }

            $inventory = BranchInventory::query()
                ->where('branch_id', $order->branch_id)
                ->where('product_variant_id', $item->product_variant_id)
                ->lockForUpdate()
                ->first();

            if ($inventory === null) {
                $inventory = BranchInventory::query()->create([
                    'branch_id' => $order->branch_id,
                    'product_variant_id' => $item->product_variant_id,
                    'stock_quantity' => 0,
                    'low_stock_threshold' => 5,
                ]);
            }

            $inventory->increment('stock_quantity', (int) $item->quantity);

            if ($variant = ProductVariant::query()->lockForUpdate()->find($item->product_variant_id)) {
                $variant->syncTotalStockQuantity();
            }
        }
    }

    /**
     * Trích xuất map [product_variant_id => quantity] từ danh sách cart item.
     *
     * @param  iterable<int, mixed>  $items
     * @return array<int, int>
     */
    private function extractRequiredQuantities(iterable $items): array
    {
        $map = [];

        foreach ($items as $item) {
            if (is_array($item)) {
                if (! empty($item['used_unit']) || ! empty($item['used_device_unit_id'])) {
                    continue;
                }
                $variant = $item['variant'] ?? null;
                $variantId = (int) ($variant?->id ?? $item['product_variant_id'] ?? 0);
                $qty = (int) ($item['quantity'] ?? 1);
            } else {
                if ($item->used_device_unit_id !== null) {
                    continue;
                }
                $variant = $item->variant ?? null;
                $variantId = (int) ($variant?->id ?? $item->product_variant_id ?? 0);
                $qty = (int) ($item->quantity ?? 1);
            }

            if ($variantId > 0) {
                $map[$variantId] = ($map[$variantId] ?? 0) + max(1, $qty);
            }
        }

        return $map;
    }
}
