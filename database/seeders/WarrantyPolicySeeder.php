<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\WarrantyPolicy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class WarrantyPolicySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $commonPolicy = [
            'exclusions' => implode("\n", [
                'Không áp dụng bảo hành miễn phí với hư hỏng do rơi vỡ, móp méo, vào nước hoặc oxy hóa; cháy nổ do nguồn điện không phù hợp; tự tháo sửa hoặc sửa tại nơi không được ủy quyền; hao mòn tự nhiên và trầy xước phát sinh sau khi nhận hàng.',
                'Lỗi ngoại quan cần được báo ngay khi nhận hàng để được kiểm tra theo chính sách đổi mới.',
            ]),
            'process' => implode("\n", [
                'Khách cung cấp mã đơn hàng, serial hoặc IMEI. Shop kiểm tra thời hạn và điều kiện theo model, lập phiếu/văn bản tiếp nhận có ghi nhận tình trạng máy.',
                'Shop cập nhật tiến độ; bố trí thiết bị tương tự cho khách mượn trong thời gian chờ hoặc thống nhất trước phương án khác nếu không có máy cho mượn.',
                'Với lỗi thuộc bảo hành, shop chịu chi phí sửa chữa và vận chuyển. Thời gian thiết bị được giữ để bảo hành không tính vào thời hạn bảo hành.',
                'Nếu không sửa được lỗi hoặc lỗi vẫn tái diễn sau 3 lần bảo hành, shop xử lý đổi mới hoặc hoàn tiền theo quy định hiện hành và điều kiện áp dụng cho sản phẩm.',
                'Khách vui lòng sao lưu dữ liệu và đăng xuất iCloud/Google trước khi gửi máy. Shop sẽ hướng dẫn cách gửi từ xa khi khách liên hệ.',
            ]),
            'estimated_processing_time' => 'Dự kiến 7-15 ngày làm việc; có thể lâu hơn nếu chờ linh kiện hoặc hãng xử lý. Shop sẽ thông báo nếu thời gian thay đổi.',
            'receiving_branches' => 'Khách ở xa vui lòng liên hệ chi nhánh qua số điện thoại hiển thị để nhận hướng dẫn đóng gói và gửi máy.',
            'extended_plans' => null,
        ];
        $mobileExclusions = implode("\n", [
            $commonPolicy['exclusions'],
            'Root, jailbreak, cài ROM hoặc phần mềm không được hãng hỗ trợ có thể bị từ chối nếu là nguyên nhân gây lỗi. Áp dụng ngoại lệ nếu hãng xác nhận lỗi vẫn thuộc phạm vi bảo hành.',
        ]);
        $laptopExclusions = implode("\n", [
            $commonPolicy['exclusions'],
            'Can thiệp BIOS, firmware hoặc phần mềm không theo hướng dẫn của hãng có thể bị từ chối nếu là nguyên nhân gây lỗi.',
        ]);
        $replacementTerms = 'Trong 30 ngày kể từ ngày nhận hàng, sản phẩm được hỗ trợ đổi mới nếu cửa hàng xác nhận lỗi do nhà sản xuất và sản phẩm đáp ứng điều kiện đổi mới đã công bố.';

        $categoryPolicies = [
            'dien-thoai' => [
                'coverage_scope' => 'Điện thoại được bảo hành chính hãng theo thời hạn hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial/IMEI. Pin và phụ kiện đi kèm áp dụng thời hạn, điều kiện riêng do nhà sản xuất công bố.',
                'exclusions' => $mobileExclusions,
                'replacement_terms' => $replacementTerms,
            ],
            'may-tinh-bang' => [
                'coverage_scope' => 'Máy tính bảng được bảo hành chính hãng theo thời hạn hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial/IMEI. Pin và phụ kiện đi kèm áp dụng thời hạn, điều kiện riêng do nhà sản xuất công bố.',
                'exclusions' => $mobileExclusions,
                'replacement_terms' => $replacementTerms,
            ],
            'laptop-van-phong' => [
                'coverage_scope' => 'Laptop được bảo hành chính hãng theo thời hạn hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial. Pin, bộ sạc và phụ kiện áp dụng thời hạn, điều kiện riêng do nhà sản xuất công bố.',
                'exclusions' => $laptopExclusions,
                'replacement_terms' => $replacementTerms,
            ],
            'laptop-gaming' => [
                'coverage_scope' => 'Laptop gaming được bảo hành chính hãng theo thời hạn hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial. Pin, bộ sạc và phụ kiện áp dụng thời hạn, điều kiện riêng do nhà sản xuất công bố.',
                'exclusions' => $laptopExclusions,
                'replacement_terms' => $replacementTerms,
            ],
            'laptop-do-hoa' => [
                'coverage_scope' => 'Laptop đồ họa được bảo hành chính hãng theo thời hạn hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial. Pin, bộ sạc và phụ kiện áp dụng thời hạn, điều kiện riêng do nhà sản xuất công bố.',
                'exclusions' => $laptopExclusions,
                'replacement_terms' => $replacementTerms,
            ],
            'tai-nghe-loa' => [
                'coverage_scope' => 'Tai nghe và loa được bảo hành chính hãng theo thời hạn hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial. Đệm tai, dây rời và phụ kiện áp dụng điều kiện riêng do nhà sản xuất công bố.',
                'replacement_terms' => $replacementTerms.' Đệm tai và dây rời chỉ được xem xét đổi nếu lỗi được báo khi nhận hàng.',
                'exclusions' => implode("\n", [
                    $commonPolicy['exclusions'],
                    'Đệm tai, dây rời và phụ kiện tiêu hao không bảo hành do hao mòn; chỉ xem xét đổi nếu lỗi được ghi nhận và xác nhận ngay khi nhận hàng.',
                ]),
            ],
            'chuot-ban-phim' => [
                'coverage_scope' => 'Chuột, bàn phím và thiết bị gear được bảo hành chính hãng theo thời hạn hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial. Phụ kiện đi kèm áp dụng điều kiện riêng do nhà sản xuất công bố.',
                'replacement_terms' => $replacementTerms,
                'exclusions' => implode("\n", [
                    $commonPolicy['exclusions'],
                    'Keycap, feet chuột và vật tư hao mòn không bảo hành khi mòn do sử dụng; lỗi nhà sản xuất được xác nhận vẫn được xem xét theo điều kiện hãng.',
                ]),
            ],
        ];

        $generalPolicy = [
            'coverage_scope' => 'Sản phẩm được bảo hành theo thời hạn và điều kiện hiển thị trên trang sản phẩm, hóa đơn và kết quả tra cứu serial/IMEI. Linh kiện, pin và phụ kiện áp dụng điều kiện riêng do nhà sản xuất công bố.',
            'exclusions' => $commonPolicy['exclusions'],
            'replacement_terms' => $replacementTerms,
        ];
        $familyPolicySlugs = [
            'laptop' => 'laptop-van-phong',
            'mobile' => 'smartphones',
            'tablet' => 'tablets',
            'audio' => 'headphones-speakers',
            'gear' => 'mice-keyboards',
        ];
        $activeBranchIds = Schema::hasTable('branch_warranty_policy')
            ? Branch::query()->active()->pluck('id')->all()
            : [];

        foreach (Category::query()->with('parent')->get() as $category) {
            $family = $this->categoryFamily($category);
            $familyPolicy = $categoryPolicies[$familyPolicySlugs[$family] ?? ''] ?? $generalPolicy;
            $policyData = $categoryPolicies[$category->slug] ?? $familyPolicy;
            $policy = WarrantyPolicy::query()->firstOrCreate(
                ['category_id' => $category->id],
                [...$commonPolicy, ...$policyData],
            );
            if ($policy->wasRecentlyCreated && $activeBranchIds !== []) {
                $policy->branches()->syncWithoutDetaching($activeBranchIds);
            }
        }

        foreach (Product::query()->get() as $product) {
            $policy = WarrantyPolicy::query()->firstOrCreate(
                ['product_id' => $product->id],
                ['category_id' => null],
            );
            if ($policy->wasRecentlyCreated && $activeBranchIds !== []) {
                $policy->branches()->syncWithoutDetaching($activeBranchIds);
            }
        }
    }

    private function categoryFamily(Category $category): string
    {
        $slugs = [];
        $currentCategory = $category;

        while ($currentCategory !== null) {
            $slugs[] = strtolower($currentCategory->slug);
            $currentCategory = $currentCategory->parent;
        }

        $categoryPath = implode(' ', $slugs);

        return match (true) {
            str_contains($categoryPath, 'laptop') => 'laptop',
            str_contains($categoryPath, 'smartphones'),
            str_contains($categoryPath, 'dien-thoai'),
            str_contains($categoryPath, 'iphone') => 'mobile',
            str_contains($categoryPath, 'tablets'),
            str_contains($categoryPath, 'may-tinh-bang'),
            str_contains($categoryPath, 'tablet') => 'tablet',
            str_contains($categoryPath, 'audio'),
            str_contains($categoryPath, 'am-thanh'),
            str_contains($categoryPath, 'tai-nghe'),
            str_contains($categoryPath, 'loa') => 'audio',
            str_contains($categoryPath, 'accessories'),
            str_contains($categoryPath, 'phu-kien'),
            str_contains($categoryPath, 'chuot'),
            str_contains($categoryPath, 'ban-phim'),
            str_contains($categoryPath, 'gear') => 'gear',
            default => 'general',
        };
    }
}
