<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\WarrantyPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarrantyPolicyController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'product_search' => ['nullable', 'string', 'max:100'],
        ]);
        $categories = Category::query()->orderBy('name')->get();
        $category = Category::query()
            ->with('warrantyPolicy')
            ->find($validated['category_id'] ?? null);
        $product = Product::query()
            ->with('warrantyPolicy')
            ->find($validated['product_id'] ?? null);
        $productSearch = trim((string) ($validated['product_search'] ?? ''));
        $products = $productSearch === ''
            ? collect()
            : Product::query()
                ->where(function ($query) use ($productSearch) {
                    $query->where('name', 'like', "%{$productSearch}%")
                        ->orWhere('sku_master', 'like', "%{$productSearch}%")
                        ->orWhereHas('variants', fn ($variantQuery) => $variantQuery
                            ->where('sku', 'like', "%{$productSearch}%"));
                })
                ->orderBy('name')
                ->limit(50)
                ->get(['id', 'name', 'sku_master']);

        if ($product !== null && ! $products->contains('id', $product->id)) {
            $products->prepend($product);
        }

        return view('admin.warranty-policies.index', compact(
            'categories',
            'products',
            'category',
            'product',
            'productSearch',
        ));
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validatedPolicyData($request);
        WarrantyPolicy::query()->updateOrCreate(
            ['category_id' => $category->id],
            ['product_id' => null, ...$data],
        );

        return redirect()->route('admin.warranty-policies.index', ['category_id' => $category->id])
            ->with('success', "Đã cập nhật chính sách bảo hành danh mục [{$category->name}].");
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validatedPolicyData($request);
        WarrantyPolicy::query()->updateOrCreate(
            ['product_id' => $product->id],
            ['category_id' => null, ...$data],
        );

        return redirect()->route('admin.warranty-policies.index', ['product_id' => $product->id])
            ->with('success', "Đã cập nhật chính sách bảo hành sản phẩm [{$product->name}].");
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPolicyData(Request $request): array
    {
        $validated = $request->validate([
            'coverage_scope' => ['nullable', 'string', 'max:10000'],
            'exclusions' => ['nullable', 'string', 'max:10000'],
            'replacement_terms' => ['nullable', 'string', 'max:10000'],
            'process' => ['nullable', 'string', 'max:10000'],
            'estimated_processing_time' => ['nullable', 'string', 'max:255'],
            'receiving_branches' => ['nullable', 'string', 'max:10000'],
            'extended_plans' => ['nullable', 'array', 'max:10'],
            'extended_plans.*.name' => ['required', 'string', 'max:120'],
            'extended_plans.*.duration_months' => ['nullable', 'integer', 'min:1', 'max:600'],
            'extended_plans.*.price' => ['required', 'integer', 'min:0'],
            'extended_plans.*.description' => ['nullable', 'string', 'max:1000'],
        ]);

        $plans = array_map(
            fn (array $plan): array => [
                'name' => $plan['name'],
                'duration_months' => $plan['duration_months'] ?? null,
                'price' => (int) $plan['price'],
                'description' => $plan['description'] ?? null,
            ],
            $validated['extended_plans'] ?? [],
        );

        $validated['extended_plans'] = $plans !== [] ? $plans : null;

        return $validated;
    }
}
