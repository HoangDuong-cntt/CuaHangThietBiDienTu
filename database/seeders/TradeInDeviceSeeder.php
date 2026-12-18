<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\TradeInDevice;
use Illuminate\Database\Seeder;

class TradeInDeviceSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::query()->pluck('id', 'slug');
        $brands = Brand::query()->pluck('id', 'slug');

        $phoneCatId = $categories->get('smartphones') ?? $categories->get('dien-thoai');
        $laptopCatId = $categories->get('laptop');
        $tabletCatId = $categories->get('tablets') ?? $categories->get('may-tinh-bang') ?? $categories->get('tablet');

        $appleId = $brands->get('apple');
        $samsungId = $brands->get('samsung');
        $xiaomiId = $brands->get('xiaomi');
        $oppoId = $brands->get('oppo');
        $asusId = $brands->get('asus');
        $dellId = $brands->get('dell');
        $lenovoId = $brands->get('lenovo');

        $devices = [
            // iPhone
            ['cat' => $phoneCatId, 'brand' => $appleId, 'model' => 'iPhone 16 Pro Max', 'storage' => '256GB', 'max' => 26500000, 'bonus_pct' => 10, 'max_bonus' => 3000000, 'non_working' => true],
            ['cat' => $phoneCatId, 'brand' => $appleId, 'model' => 'iPhone 16 Pro', 'storage' => '256GB', 'max' => 23000000, 'bonus_pct' => 10, 'max_bonus' => 3000000, 'non_working' => true],
            ['cat' => $phoneCatId, 'brand' => $appleId, 'model' => 'iPhone 15 Pro Max', 'storage' => '256GB', 'max' => 21500000, 'bonus_pct' => 10, 'max_bonus' => 3000000, 'non_working' => true],
            ['cat' => $phoneCatId, 'brand' => $appleId, 'model' => 'iPhone 15 Pro', 'storage' => '128GB', 'max' => 17500000, 'bonus_pct' => 10, 'max_bonus' => 2500000, 'non_working' => true],
            ['cat' => $phoneCatId, 'brand' => $appleId, 'model' => 'iPhone 15', 'storage' => '128GB', 'max' => 13500000, 'bonus_pct' => 10, 'max_bonus' => 2000000, 'non_working' => true],
            ['cat' => $phoneCatId, 'brand' => $appleId, 'model' => 'iPhone 14 Pro Max', 'storage' => '256GB', 'max' => 16500000, 'bonus_pct' => 10, 'max_bonus' => 2500000, 'non_working' => true],
            ['cat' => $phoneCatId, 'brand' => $appleId, 'model' => 'iPhone 14 Pro', 'storage' => '128GB', 'max' => 13000000, 'bonus_pct' => 10, 'max_bonus' => 2000000, 'non_working' => true],
            ['cat' => $phoneCatId, 'brand' => $appleId, 'model' => 'iPhone 13 Pro Max', 'storage' => '128GB', 'max' => 11500000, 'bonus_pct' => 10, 'max_bonus' => 2000000, 'non_working' => false],
            ['cat' => $phoneCatId, 'brand' => $appleId, 'model' => 'iPhone 13', 'storage' => '128GB', 'max' => 8500000, 'bonus_pct' => 10, 'max_bonus' => 1500000, 'non_working' => false],
            ['cat' => $phoneCatId, 'brand' => $appleId, 'model' => 'iPhone 12 Pro Max', 'storage' => '128GB', 'max' => 8000000, 'bonus_pct' => 10, 'max_bonus' => 1500000, 'non_working' => false],

            // Samsung
            ['cat' => $phoneCatId, 'brand' => $samsungId, 'model' => 'Samsung Galaxy S24 Ultra', 'storage' => '256GB', 'max' => 19500000, 'bonus_pct' => 12, 'max_bonus' => 3000000, 'non_working' => true],
            ['cat' => $phoneCatId, 'brand' => $samsungId, 'model' => 'Samsung Galaxy S24+', 'storage' => '256GB', 'max' => 13500000, 'bonus_pct' => 10, 'max_bonus' => 2500000, 'non_working' => false],
            ['cat' => $phoneCatId, 'brand' => $samsungId, 'model' => 'Samsung Galaxy S23 Ultra', 'storage' => '256GB', 'max' => 14000000, 'bonus_pct' => 10, 'max_bonus' => 2500000, 'non_working' => false],
            ['cat' => $phoneCatId, 'brand' => $samsungId, 'model' => 'Samsung Galaxy Z Fold5', 'storage' => '256GB', 'max' => 16000000, 'bonus_pct' => 12, 'max_bonus' => 3000000, 'non_working' => false],
            ['cat' => $phoneCatId, 'brand' => $samsungId, 'model' => 'Samsung Galaxy Z Flip5', 'storage' => '256GB', 'max' => 9500000, 'bonus_pct' => 10, 'max_bonus' => 2000000, 'non_working' => false],

            // Xiaomi / OPPO
            ['cat' => $phoneCatId, 'brand' => $xiaomiId, 'model' => 'Xiaomi 14 Ultra', 'storage' => '512GB', 'max' => 17500000, 'bonus_pct' => 10, 'max_bonus' => 2500000, 'non_working' => false],
            ['cat' => $phoneCatId, 'brand' => $xiaomiId, 'model' => 'Xiaomi 14', 'storage' => '256GB', 'max' => 11000000, 'bonus_pct' => 10, 'max_bonus' => 2000000, 'non_working' => false],
            ['cat' => $phoneCatId, 'brand' => $oppoId, 'model' => 'OPPO Find X7 Ultra', 'storage' => '256GB', 'max' => 14500000, 'bonus_pct' => 10, 'max_bonus' => 2000000, 'non_working' => false],

            // Laptop
            ['cat' => $laptopCatId, 'brand' => $appleId, 'model' => 'MacBook Pro 14 M3 Pro', 'storage' => '18GB / 512GB', 'max' => 32000000, 'bonus_pct' => 10, 'max_bonus' => 3000000, 'non_working' => true],
            ['cat' => $laptopCatId, 'brand' => $appleId, 'model' => 'MacBook Air 13 M3', 'storage' => '16GB / 256GB', 'max' => 21000000, 'bonus_pct' => 10, 'max_bonus' => 3000000, 'non_working' => false],
            ['cat' => $laptopCatId, 'brand' => $appleId, 'model' => 'MacBook Air 13 M2', 'storage' => '8GB / 256GB', 'max' => 15500000, 'bonus_pct' => 10, 'max_bonus' => 2500000, 'non_working' => false],
            ['cat' => $laptopCatId, 'brand' => $appleId, 'model' => 'MacBook Air 13 M1', 'storage' => '8GB / 256GB', 'max' => 11000000, 'bonus_pct' => 10, 'max_bonus' => 2000000, 'non_working' => false],
            ['cat' => $laptopCatId, 'brand' => $dellId, 'model' => 'Dell XPS 13 9320', 'storage' => '16GB / 512GB', 'max' => 19000000, 'bonus_pct' => 10, 'max_bonus' => 2500000, 'non_working' => false],
            ['cat' => $laptopCatId, 'brand' => $asusId, 'model' => 'ASUS ROG Zephyrus G14', 'storage' => '16GB / 1TB', 'max' => 20500000, 'bonus_pct' => 10, 'max_bonus' => 2500000, 'non_working' => false],
            ['cat' => $laptopCatId, 'brand' => $lenovoId, 'model' => 'Lenovo ThinkPad X1 Carbon Gen 11', 'storage' => '16GB / 512GB', 'max' => 21500000, 'bonus_pct' => 10, 'max_bonus' => 2500000, 'non_working' => false],

            // Tablet
            ['cat' => $tabletCatId, 'brand' => $appleId, 'model' => 'iPad Pro 11 inch M2 Wi-Fi', 'storage' => '128GB', 'max' => 13500000, 'bonus_pct' => 10, 'max_bonus' => 2000000, 'non_working' => false],
            ['cat' => $tabletCatId, 'brand' => $appleId, 'model' => 'iPad Air 5 M1 Wi-Fi', 'storage' => '64GB', 'max' => 8500000, 'bonus_pct' => 10, 'max_bonus' => 1500000, 'non_working' => false],
        ];

        foreach ($devices as $index => $item) {
            TradeInDevice::query()->updateOrCreate(
                [
                    'model_name' => $item['model'],
                    'storage_variant' => $item['storage'],
                ],
                [
                    'category_id' => $item['cat'],
                    'brand_id' => $item['brand'],
                    'max_trade_in_price' => $item['max'],
                    'bonus_percent' => $item['bonus_pct'],
                    'max_bonus_amount' => $item['max_bonus'],
                    'accept_non_working' => $item['non_working'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }
    }
}
