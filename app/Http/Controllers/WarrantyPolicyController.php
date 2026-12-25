<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\WarrantyPolicyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WarrantyPolicyController extends Controller
{
    public function index(Request $request, WarrantyPolicyResolver $policyResolver): View
    {
        $validated = $request->validate([
            'product' => ['nullable', 'string', 'max:255'],
        ]);

        $product = isset($validated['product'])
            ? Product::query()
                ->where('is_active', true)
                ->where('slug', $validated['product'])
                ->firstOrFail()
            : null;

        return view('store.warranty.lookup', [
            'selectedPolicy' => $product ? $policyResolver->forProduct($product) : null,
        ]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $keyword = trim((string) ($validated['q'] ?? ''));
        $normalizedKeyword = $this->normalizeSearchValue($keyword);
        if (mb_strlen($keyword) < 2 || mb_strlen($normalizedKeyword) < 2) {
            return response()->json(['data' => []]);
        }

        $candidates = Product::query()
            ->select(['id', 'name', 'slug', 'sku_master', 'warranty_months'])
            ->where('is_active', true)
            ->get();
        $variantSkus = ProductVariant::query()
            ->whereIn('product_id', $candidates->modelKeys())
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'product_id', 'sku'])
            ->groupBy('product_id');
        $matchingProductIds = $candidates
            ->filter(function (Product $product) use ($normalizedKeyword, $variantSkus): bool {
                $searchableValues = [
                    $product->name,
                    $product->sku_master,
                    ...$variantSkus->get($product->id, collect())->pluck('sku')->all(),
                ];

                foreach ($searchableValues as $value) {
                    if (str_contains($this->normalizeSearchValue((string) $value), $normalizedKeyword)) {
                        return true;
                    }
                }

                return false;
            })
            ->sortBy(fn (Product $product): string => mb_strtolower($product->name))
            ->take(8)
            ->pluck('id');

        $productsById = Product::query()
            ->whereIn('id', $matchingProductIds)
            ->where('is_active', true)
            ->with(['images', 'variants' => fn ($query) => $query
                ->select(['id', 'product_id', 'sku'])
                ->where('is_active', true)
                ->orderBy('id')])
            ->get(['id', 'name', 'slug', 'sku_master', 'warranty_months'])
            ->keyBy('id');

        $products = $matchingProductIds
            ->map(fn (int $productId): ?Product => $productsById->get($productId))
            ->filter()
            ->map(fn (Product $product): array => [
                'name' => $product->name,
                'slug' => $product->slug,
                'sku' => $product->sku_master ?: ($product->variants->first()?->sku ?? ''),
                'image_url' => $product->images->first()?->image_url,
                'warranty_months' => $product->getRawOriginal('warranty_months') === null
                    ? null
                    : (int) $product->warranty_months,
            ])
            ->values();

        return response()->json(['data' => $products]);
    }

    private function normalizeSearchValue(string $value): string
    {
        $transliterated = mb_strtolower(Str::transliterate($value));

        return preg_replace('/[^a-z0-9]/', '', $transliterated) ?? '';
    }
}
