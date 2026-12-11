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
        $categories = DB::table('categories')
            ->get(['id', 'slug', 'parent_id'])
            ->keyBy('id');
        $policies = DB::table('warranty_policies')
            ->join('categories', 'categories.id', '=', 'warranty_policies.category_id')
            ->select([
                'warranty_policies.id',
                'warranty_policies.category_id',
                'warranty_policies.coverage_scope',
            ])
            ->get();

        foreach ($policies as $policy) {
            $categorySlugs = [];
            $category = $categories->get($policy->category_id);
            while ($category !== null) {
                $categorySlugs[] = mb_strtolower($category->slug);
                $category = $categories->get($category->parent_id);
            }

            $coverageScope = mb_strtolower((string) $policy->coverage_scope);
            $isLegacyCopy = str_contains($coverageScope, 'đề xuất')
                || str_contains($coverageScope, 'cần đối chiếu')
                || str_contains($coverageScope, 'thời hạn bảo hành máy thường')
                || str_contains($coverageScope, 'thời hạn bảo hành tai nghe và loa thường')
                || str_contains($coverageScope, 'thời hạn bảo hành chuột, bàn phím và gear thường');

            if ($isLegacyCopy) {
                DB::table('warranty_policies')
                    ->where('id', $policy->id)
                    ->update([
                        'coverage_scope' => $this->coverageScope(implode(' ', $categorySlugs)),
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {}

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
};
