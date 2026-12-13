<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Product;

class WarrantyPolicyResolver
{
    /**
     * @return array{
     *     product: Product,
     *     sku: string,
     *     image_url: ?string,
     *     warranty_months: ?int,
     *     coverage_scope: ?string,
     *     exclusions: ?string,
     *     replacement_terms: ?string,
     *     process: ?string,
     *     estimated_processing_time: ?string,
     *     receiving_branches: ?string,
     *     branches: array<int, array{name: string, address: string, phone: string}>,
     *     extended_plans: array<int, array<string, mixed>>
     * }
     */
    public function forProduct(Product $product): array
    {
        $product->loadMissing([
            'category',
            'warrantyPolicy.branches',
            'images',
            'variants',
        ]);

        $productPolicy = $product->warrantyPolicy;
        $categoryPolicies = [];
        $category = $product->category;
        while ($category !== null) {
            $category->loadMissing(['parent', 'warrantyPolicy.branches']);
            if ($category->warrantyPolicy !== null) {
                $categoryPolicies[] = $category->warrantyPolicy;
            }
            $category = $category->parent;
        }

        $fields = [
            'coverage_scope',
            'exclusions',
            'replacement_terms',
            'process',
            'estimated_processing_time',
            'receiving_branches',
        ];

        $resolvedFields = [];
        foreach ($fields as $field) {
            $productValue = $productPolicy?->{$field};
            if (is_string($productValue) && trim($productValue) !== '') {
                $resolvedFields[$field] = $productValue;

                continue;
            }

            $resolvedFields[$field] = null;
            foreach ($categoryPolicies as $categoryPolicy) {
                $categoryValue = $categoryPolicy->{$field};
                if (is_string($categoryValue) && trim($categoryValue) !== '') {
                    $resolvedFields[$field] = $categoryValue;
                    break;
                }
            }
        }

        $extendedPlans = $productPolicy?->extended_plans;
        if ($extendedPlans === null || $extendedPlans === []) {
            foreach ($categoryPolicies as $categoryPolicy) {
                if (is_array($categoryPolicy->extended_plans) && $categoryPolicy->extended_plans !== []) {
                    $extendedPlans = $categoryPolicy->extended_plans;
                    break;
                }
            }
        }

        $policyBranches = $productPolicy?->branches;
        if ($policyBranches === null || $policyBranches->isEmpty()) {
            foreach ($categoryPolicies as $categoryPolicy) {
                if ($categoryPolicy->branches->isNotEmpty()) {
                    $policyBranches = $categoryPolicy->branches;
                    break;
                }
            }
        }

        $branches = ($policyBranches ?? collect())
            ->where('is_active', true)
            ->map(fn (Branch $branch): array => [
                'name' => $branch->name,
                'address' => $branch->full_address,
                'phone' => $branch->phone,
            ])
            ->values()
            ->all();

        return [
            'product' => $product,
            'sku' => $product->sku_master ?: ($product->variants->first()?->sku ?? ''),
            'image_url' => $product->images->first()?->image_url,
            'warranty_months' => $product->getRawOriginal('warranty_months') === null
                ? null
                : (int) $product->warranty_months,
            ...$resolvedFields,
            'branches' => $branches,
            'extended_plans' => $extendedPlans ?? [],
        ];
    }
}
