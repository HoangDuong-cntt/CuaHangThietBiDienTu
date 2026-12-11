<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->clearSeededProductOverrides();
        $this->normalizeCategoryPolicies();
        $this->correctMacBookNames();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {}

    private function clearSeededProductOverrides(): void
    {
        $policies = DB::table('warranty_policies as product_policy')
            ->join('products', 'products.id', '=', 'product_policy.product_id')
            ->leftJoin('warranty_policies as category_policy', 'category_policy.category_id', '=', 'products.category_id')
            ->select([
                'product_policy.id',
                'product_policy.coverage_scope as product_coverage_scope',
                'product_policy.exclusions as product_exclusions',
                'product_policy.replacement_terms as product_replacement_terms',
                'product_policy.process as product_process',
                'product_policy.estimated_processing_time as product_processing_time',
                'product_policy.receiving_branches as product_receiving_branches',
                'product_policy.extended_plans as product_extended_plans',
                'category_policy.exclusions as category_exclusions',
                'category_policy.replacement_terms as category_replacement_terms',
                'category_policy.process as category_process',
                'category_policy.estimated_processing_time as category_processing_time',
                'category_policy.receiving_branches as category_receiving_branches',
                'category_policy.extended_plans as category_extended_plans',
            ])
            ->get();

        foreach ($policies as $policy) {
            $updates = [];
            $generatedCoverage = str_starts_with((string) $policy->product_coverage_scope, 'Sản phẩm: ')
                && (
                    str_contains(mb_strtolower((string) $policy->product_coverage_scope), 'dữ liệu hiện ghi nhận')
                    || str_contains(mb_strtolower((string) $policy->product_coverage_scope), 'thời hạn bảo hành chưa được cập nhật')
                );

            if ($generatedCoverage) {
                $updates['coverage_scope'] = null;
            }

            foreach ([
                'exclusions' => 'product_exclusions',
                'replacement_terms' => 'product_replacement_terms',
                'process' => 'product_process',
                'estimated_processing_time' => 'product_processing_time',
                'receiving_branches' => 'product_receiving_branches',
            ] as $column => $productField) {
                $categoryField = match ($column) {
                    'exclusions' => 'category_exclusions',
                    'replacement_terms' => 'category_replacement_terms',
                    'process' => 'category_process',
                    'estimated_processing_time' => 'category_processing_time',
                    'receiving_branches' => 'category_receiving_branches',
                };

                if ($policy->{$productField} !== null
                    && $policy->{$productField} === $policy->{$categoryField}) {
                    $updates[$column] = null;
                }
            }

            $productPlans = json_decode((string) $policy->product_extended_plans, true);
            $categoryPlans = json_decode((string) $policy->category_extended_plans, true);
            if (is_array($productPlans) && $productPlans === $categoryPlans) {
                $updates['extended_plans'] = null;
            }

            if ($updates !== []) {
                $updates['updated_at'] = now();
                DB::table('warranty_policies')->where('id', $policy->id)->update($updates);
            }
        }
    }

    private function normalizeCategoryPolicies(): void
    {
        $categories = DB::table('categories')
            ->get(['id', 'slug', 'parent_id'])
            ->keyBy('id');
        $categoryPolicies = DB::table('warranty_policies')
            ->join('categories', 'categories.id', '=', 'warranty_policies.category_id')
            ->select([
                'warranty_policies.id',
                'warranty_policies.category_id',
                'warranty_policies.coverage_scope',
                'warranty_policies.replacement_terms',
            ])
            ->get();

        foreach ($categoryPolicies as $policy) {
            $categorySlugs = [];
            $category = $categories->get($policy->category_id);
            while ($category !== null) {
                $categorySlugs[] = mb_strtolower($category->slug);
                $category = $categories->get($category->parent_id);
            }
            $family = implode(' ', $categorySlugs);
            $updates = [];

            $coverageScope = mb_strtolower((string) $policy->coverage_scope);
            if (str_contains($coverageScope, 'đề xuất')
                || str_contains($coverageScope, 'cần đối chiếu')
                || str_contains($coverageScope, 'thời hạn bảo hành máy thường')
                || str_contains($coverageScope, 'thời hạn bảo hành tai nghe và loa thường')
                || str_contains($coverageScope, 'thời hạn bảo hành chuột, bàn phím và gear thường')) {
                $updates['coverage_scope'] = $this->coverageScope($family);
            }

            if (str_starts_with(mb_strtolower((string) $policy->replacement_terms), 'đề xuất đổi mới')
                || str_contains(mb_strtolower((string) $policy->replacement_terms), 'thời hạn đổi mới cần được xác nhận')) {
                $updates['replacement_terms'] = $this->replacementTerms($family);
            }

            if ($updates !== []) {
                $updates['updated_at'] = now();
                DB::table('warranty_policies')->where('id', $policy->id)->update($updates);
            }
        }
    }

    private function correctMacBookNames(): void
    {
        foreach ([
            'MBA-M4-13' => ['MacBook Air 13 inch M3 (2024)', 'MacBook Air 13 inch M4 2025'],
            'MBA-M4-15' => ['MacBook Air 15 inch M3 (2024)', 'MacBook Air 15 inch M4 2025'],
        ] as $sku => [$incorrectName, $correctName]) {
            DB::table('products')
                ->where('sku_master', $sku)
                ->where('name', $incorrectName)
                ->update(['name' => $correctName, 'updated_at' => now()]);
        }
    }

    private function coverageScope(string $family): string
    {
        return match (true) {
            str_contains($family, 'laptop') => 'Laptop được bảo hành chính hãng theo thời hạn hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial. Pin, bộ sạc và phụ kiện áp dụng thời hạn, điều kiện riêng do nhà sản xuất công bố.',
            str_contains($family, 'dien-thoai'), str_contains($family, 'iphone') => 'Điện thoại được bảo hành chính hãng theo thời hạn hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial/IMEI. Pin và phụ kiện đi kèm áp dụng thời hạn, điều kiện riêng do nhà sản xuất công bố.',
            str_contains($family, 'may-tinh-bang'), str_contains($family, 'tablet') => 'Máy tính bảng được bảo hành chính hãng theo thời hạn hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial/IMEI. Pin và phụ kiện đi kèm áp dụng thời hạn, điều kiện riêng do nhà sản xuất công bố.',
            str_contains($family, 'am-thanh'), str_contains($family, 'tai-nghe'), str_contains($family, 'loa') => 'Tai nghe và loa được bảo hành chính hãng theo thời hạn hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial. Đệm tai, dây rời và phụ kiện áp dụng điều kiện riêng do nhà sản xuất công bố.',
            str_contains($family, 'phu-kien'), str_contains($family, 'chuot'), str_contains($family, 'ban-phim'), str_contains($family, 'gear') => 'Chuột, bàn phím và thiết bị gear được bảo hành chính hãng theo thời hạn hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial. Phụ kiện đi kèm áp dụng điều kiện riêng do nhà sản xuất công bố.',
            default => 'Sản phẩm được bảo hành theo thời hạn và điều kiện hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial/IMEI. Linh kiện, pin và phụ kiện áp dụng điều kiện riêng do nhà sản xuất công bố.',
        };
    }

    private function replacementTerms(string $family): string
    {
        $terms = 'Trong 30 ngày kể từ ngày nhận hàng, sản phẩm được hỗ trợ đổi mới nếu cửa hàng xác nhận lỗi do nhà sản xuất và sản phẩm đáp ứng điều kiện đổi mới đã công bố.';

        return str_contains($family, 'am-thanh')
            || str_contains($family, 'tai-nghe')
            || str_contains($family, 'loa')
            ? $terms.' Đệm tai và dây rời chỉ được xem xét đổi nếu lỗi được báo khi nhận hàng.'
            : $terms;
    }
};
