<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\WarrantyPolicyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
        if (mb_strlen($keyword) < 2) {
            return response()->json(['data' => []]);
        }

        $searchTerm = "%{$keyword}%";
        $products = Product::query()
            ->select(['id', 'name', 'slug', 'sku_master', 'warranty_months'])
            ->with(['images', 'variants' => fn ($query) => $query
                ->select(['id', 'product_id', 'sku'])
                ->where('is_active', true)])
            ->where('is_active', true)
            ->where(function ($query) use ($searchTerm) {
                $query->where('name', 'like', $searchTerm)
                    ->orWhere('sku_master', 'like', $searchTerm)
                    ->orWhereHas('variants', fn ($variantQuery) => $variantQuery
                        ->where('is_active', true)
                        ->where('sku', 'like', $searchTerm));
            })
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn (Product $product): array => [
                'name' => $product->name,
                'slug' => $product->slug,
                'sku' => $product->sku_master ?: ($product->variants->first()?->sku ?? ''),
                'image_url' => $product->images->first()?->image_url,
                'warranty_months' => (int) $product->warranty_months,
            ])
            ->values();

        return response()->json(['data' => $products]);
    }
}
