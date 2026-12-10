<?php

namespace App\Services;

use App\Models\Product;

class WarrantyPolicyResolver
{
    /**
     * @return array{
     *     product: Product,
     *     sku: string,
     *     image_url: ?string,
     *     warranty_months: int,
     *     coverage_scope: ?string,
     *     exclusions: ?string,
     *     replacement_terms: ?string,
     *     process: ?string,
     *     estimated_processing_time: ?string,
     *     receiving_branches: ?string,
     *     extended_plans: array<int, array<string, mixed>>
     * }
     */
    public function forProduct(Product $product): array
    {
        $product->loadMissing([
            'category',
            'warrantyPolicy',
            'images',
            'variants',
        ]);

        $productPolicy = $product->warrantyPolicy;
        $categoryPolicies = [];
        $category = $product->category;
        while ($category !== null) {
            $category->loadMissing(['parent', 'warrantyPolicy']);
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
        if ($extendedPlans === null) {
            foreach ($categoryPolicies as $categoryPolicy) {
                if ($categoryPolicy->extended_plans !== null) {
                    $extendedPlans = $categoryPolicy->extended_plans;
                    break;
                }
            }
        }

        return [
            'product' => $product,
            'sku' => $product->sku_master ?: ($product->variants->first()?->sku ?? ''),
            'image_url' => $product->images->first()?->image_url,
            'warranty_months' => (int) $product->warranty_months,
            ...$resolvedFields,
            'extended_plans' => $extendedPlans ?? [],
        ];
    }
}
