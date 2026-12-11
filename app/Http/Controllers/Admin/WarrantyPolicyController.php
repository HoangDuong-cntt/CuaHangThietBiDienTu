<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\WarrantyPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
        $branches = Branch::query()->active()->orderBy('name')->get();
        $categories = Category::query()->orderBy('name')->get();
        $category = Category::query()
            ->with('warrantyPolicy.branches')
            ->find($validated['category_id'] ?? null);
        $product = Product::query()
            ->with('warrantyPolicy.branches')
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
            'branches',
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
        $branchIds = $data['branch_ids'];
        unset($data['branch_ids']);

        DB::transaction(function () use ($category, $data, $branchIds): void {
            $policy = WarrantyPolicy::query()->updateOrCreate(
                ['category_id' => $category->id],
                ['product_id' => null, ...$data],
            );
            $policy->branches()->sync($branchIds);
        });

        return redirect()->route('admin.warranty-policies.index', ['category_id' => $category->id])
            ->with('success', "Đã cập nhật chính sách bảo hành danh mục [{$category->name}].");
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validatedPolicyData($request);
        $branchIds = $data['branch_ids'];
        unset($data['branch_ids']);

        DB::transaction(function () use ($product, $data, $branchIds): void {
            $policy = WarrantyPolicy::query()->updateOrCreate(
                ['product_id' => $product->id],
                ['category_id' => null, ...$data],
            );
            $policy->branches()->sync($branchIds);
        });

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
            'branch_ids' => ['required', 'array', 'min:1'],
            'branch_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('branches', 'id')->where('is_active', true),
            ],
            'extended_plans' => ['nullable', 'array', 'max:10'],
            'extended_plans.*.name' => ['required', 'string', 'max:120'],
            'extended_plans.*.duration_months' => ['nullable', 'integer', 'min:1', 'max:600'],
            'extended_plans.*.price' => ['required', 'integer', 'min:0'],
            'extended_plans.*.description' => ['nullable', 'string', 'max:1000'],
        ], [
            'branch_ids.required' => 'Chọn ít nhất một chi nhánh đang hoạt động.',
            'branch_ids.min' => 'Chọn ít nhất một chi nhánh đang hoạt động.',
            'branch_ids.*.exists' => 'Chỉ chọn chi nhánh đang hoạt động.',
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
