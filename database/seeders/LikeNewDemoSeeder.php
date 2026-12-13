<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Product;
use App\Models\UsedDeviceQcReport;
use App\Models\UsedDeviceUnit;
use App\Models\UsedDeviceUnitImage;
use App\Models\User;
use App\Models\WarrantyPackage;
use Illuminate\Database\Seeder;

class LikeNewDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Gói bảo hành mở rộng cho máy Like New
        $packages = [
            [
                'code' => 'STD-6M',
                'name' => 'Bảo hành tiêu chuẩn D&D (Mặc định)',
                'description' => '1 đổi 1 trong 30 ngày nếu lỗi phần cứng nhà sản xuất, bảo hành 6 tháng tại toàn hệ thống D&D.',
                'extra_months' => 0,
                'price' => 0,
                'applies_to' => 'like_new',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'VIP-12M',
                'name' => 'D&D VIP 1 đổi 1 (+6 tháng)',
                'description' => 'Mở rộng thêm 6 tháng bảo hành toàn diện nguồn & màn hình, hỗ trợ đổi máy tương đương ngay lập tức.',
                'extra_months' => 6,
                'price' => 790000,
                'applies_to' => 'like_new',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'CARE-PLUS-12M',
                'name' => 'D&D Care+ Rơi vỡ & Vào nước (+12 tháng)',
                'description' => 'Bảo vệ toàn diện thêm 12 tháng, hỗ trợ 80% chi phí sửa chữa rơi vỡ, vào nước và thay pin miễn phí 1 lần.',
                'extra_months' => 12,
                'price' => 1290000,
                'applies_to' => 'like_new',
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($packages as $pkg) {
            WarrantyPackage::query()->updateOrCreate(
                ['code' => $pkg['code']],
                $pkg
            );
        }

        // 2. Đảm bảo có ít nhất 2 chi nhánh hoạt động để demo bộ lọc chi nhánh & điều chuyển liên chi nhánh
        $mainBranch = Branch::query()->active()->orderByDesc('is_default')->first()
            ?? Branch::query()->create([
                'code' => 'MAIN',
                'name' => 'SmartTech D&D - Chi nhánh Trung tâm',
                'phone' => '18006018',
                'province' => 'Tỉnh Khánh Hòa',
                'ward' => 'Phường Lộc Thọ',
                'street_address' => '02 Nguyễn Đình Chiểu, Nha Trang',
                'is_default' => true,
                'is_active' => true,
            ]);

        $secondBranch = Branch::query()->where('id', '!=', $mainBranch->id)->active()->first()
            ?? Branch::query()->firstOrCreate(
                ['code' => 'HCM-Q1'],
                [
                    'name' => 'SmartTech D&D - Chi nhánh TP. HCM (Quận 1)',
                    'phone' => '18006019',
                    'province' => 'Thành phố Hồ Chí Minh',
                    'ward' => 'Phường Bến Nghé',
                    'street_address' => '128 Nguyễn Huệ, Quận 1',
                    'is_default' => false,
                    'is_active' => true,
                ]
            );

        $branches = [$mainBranch, $secondBranch];
        $inspector = User::query()->whereIn('role', ['admin', 'staff'])->first();

        // 3. Lấy các dòng điện thoại hiện có (ưu tiên iPhone, Samsung, ROG Phone...)
        $phoneProducts = Product::query()
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->whereHas('category', fn ($cq) => $cq->where('slug', 'like', '%dien-thoai%')->orWhere('name', 'like', '%Điện Thoại%'))
                    ->orWhere('name', 'like', '%iPhone%')
                    ->orWhere('name', 'like', '%Galaxy%');
            })
            ->with([
                'variants' => fn ($q) => $q->where('is_active', true),
                'images' => fn ($q) => $q->orderBy('sort_order'),
            ])
            ->orderByRaw("CASE WHEN name LIKE '%iPhone%' THEN 0 WHEN name LIKE '%S24%' OR name LIKE '%S25%' THEN 1 ELSE 2 END")
            ->limit(5)
            ->get();

        if ($phoneProducts->isEmpty()) {
            return;
        }

        $unitTemplates = [
            ['grade' => '99%', 'battery' => 98, 'cycles' => 42, 'origin' => 'VN/A', 'discount' => 0.78, 'note' => 'Máy đẹp keng như mới 99%, màn hình không trầy, nguyên zin áp suất, còn bảo hành Apple Care.'],
            ['grade' => '98%', 'battery' => 92, 'cycles' => 138, 'origin' => 'LL/A', 'discount' => 0.72, 'note' => 'Ngoại hình 98% đẹp đều, viền có 1 vết xước mảnh li ti ở cổng sạc, màn hình và camera hoàn hảo.'],
            ['grade' => '95%', 'battery' => 87, 'cycles' => 264, 'origin' => 'KH/A', 'discount' => 0.65, 'note' => 'Ngoại hình 95% có dấu hiệu sử dụng nhẹ ở khung viền, hoạt động mượt mà 100%, đã test QC 8/8.'],
        ];

        $imeiCounter = 358912098700101;
        $createdCount = 0;

        foreach ($phoneProducts as $pIdx => $product) {
            $variants = $product->variants->values();
            if ($variants->isEmpty()) {
                continue;
            }

            foreach ($unitTemplates as $tIdx => $tpl) {
                if ($createdCount >= 12) {
                    break 2;
                }

                $variant = $variants[$tIdx % $variants->count()];
                $branch = $branches[($pIdx + $tIdx) % count($branches)];
                $imei = (string) ($imeiCounter + $createdCount);
                $basePrice = (float) ($variant->currentPrice() ?: $product->base_price ?: 15000000);
                $sellingPrice = max(2500000, round(($basePrice * $tpl['discount']) / 100000) * 100000);
                $costPrice = round(($sellingPrice * 0.82) / 100000) * 100000;

                // Để chiếc cuối cùng ở trạng thái Chờ QC cho Admin dễ test duyệt QC
                $isQcPendingDemo = ($createdCount === 11);

                $unit = UsedDeviceUnit::query()->updateOrCreate(
                    ['imei' => $imei],
                    [
                        'product_id' => $product->id,
                        'product_variant_id' => $variant->id,
                        'branch_id' => $branch->id,
                        'serial_number' => 'DN'.strtoupper(substr(md5($imei), 0, 10)),
                        'cosmetic_grade' => $tpl['grade'],
                        'battery_health_percent' => $tpl['battery'],
                        'charge_cycles' => $tpl['cycles'],
                        'origin_market' => $tpl['origin'],
                        'appearance_notes' => $tpl['note'],
                        'accessories_included' => 'Cáp sạc nhanh zin, que chọc SIM, dán cường lực',
                        'cost_price' => $costPrice,
                        'selling_price' => $sellingPrice,
                        'compare_at_price' => $basePrice,
                        'warranty_months' => 6,
                        'status' => $isQcPendingDemo ? UsedDeviceUnit::STATUS_QC_PENDING : UsedDeviceUnit::STATUS_AVAILABLE,
                        'is_published' => ! $isQcPendingDemo,
                        'created_by' => $inspector?->id,
                    ]
                );

                // Gắn ảnh chụp thực tế mẫu từ ảnh biến thể / sản phẩm
                if ($unit->images()->count() === 0) {
                    $variantImages = $product->images->where('variant_id', $variant->id)->values();
                    $sourceImages = $variantImages->isNotEmpty() ? $variantImages : $product->images->take(2)->values();

                    foreach ($sourceImages->take(3) as $imgIdx => $srcImg) {
                        UsedDeviceUnitImage::query()->create([
                            'used_device_unit_id' => $unit->id,
                            'image_url' => $srcImg->image_url,
                            'caption' => match ($imgIdx) {
                                0 => 'Ảnh thực tế mặt trước & tổng thể',
                                1 => 'Ảnh thực tế cạnh viền & cổng sạc',
                                default => 'Ảnh thực tế cụm camera & mặt lưng',
                            },
                            'sort_order' => $imgIdx,
                            'is_primary' => $imgIdx === 0,
                        ]);
                    }
                }

                // Tạo phiếu QC 8/8 cho các máy sẵn bán
                if (! $isQcPendingDemo && $unit->qcReports()->count() === 0) {
                    $checklist = [];
                    foreach (array_keys(UsedDeviceQcReport::CHECKLIST_LABELS) as $ck) {
                        $checklist[$ck] = true;
                    }

                    UsedDeviceQcReport::query()->create([
                        'used_device_unit_id' => $unit->id,
                        'inspector_id' => $inspector?->id,
                        'checklist' => $checklist,
                        'overall_result' => $tpl['grade'] === '95%'
                            ? UsedDeviceQcReport::RESULT_PASSED_WITH_NOTES
                            : UsedDeviceQcReport::RESULT_PASSED,
                        'summary_note' => 'Đã hoàn tất quy trình kiểm định kỹ thuật 8 bước tại D&D Lab. '.($tpl['grade'] === '99%' ? 'Ngoại hình xuất sắc, pin cao.' : 'Mọi chức năng phần cứng hoạt động ổn định 100%.'),
                        'inspected_at' => now()->subDays(random_int(1, 5)),
                    ]);
                }

                $createdCount++;
            }
        }
    }
}
