<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductLiveStockController extends Controller
{
    /**
     * Trả về tồn kho theo biến thể/chi nhánh và tổng đã bán real-time cho trang chi tiết sản phẩm.
     */
    public function show(Product $product): JsonResponse
    {
        $product->load([
            'variants' => function ($query): void {
                $query->where('is_active', true)
                    ->select(['id', 'product_id', 'stock_quantity'])
                    ->with(['branchInventories' => function ($bq): void {
                        $bq->select(['id', 'branch_id', 'product_variant_id', 'stock_quantity'])
                            ->whereHas('branch', static fn ($q) => $q->where('is_active', true))
                            ->with(['branch:id,name,province']);
                    }]);
            },
        ]);

        $variantsMap = [];

        foreach ($product->variants as $variant) {
            $variantsMap[(string) $variant->id] = [
                'stock_quantity' => (int) $variant->stock_quantity,
                'is_out_of_stock' => (int) $variant->stock_quantity <= 0,
                'branch_inventories' => $variant->branchInventories
                    ->filter(static fn ($inv): bool => $inv->branch !== null && (int) $inv->stock_quantity > 0)
                    ->map(static fn ($inv): array => [
                        'stock_quantity' => (int) $inv->stock_quantity,
                        'branch' => [
                            'id' => (int) $inv->branch->id,
                            'name' => (string) $inv->branch->name,
                            'province' => (string) $inv->branch->province,
                        ],
                    ])
                    ->values()
                    ->all(),
            ];
        }

        return response()->json([
            'product_id' => (int) $product->id,
            'total_sold' => (int) $product->total_sold,
            'variants' => $variantsMap,
            'updated_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}
