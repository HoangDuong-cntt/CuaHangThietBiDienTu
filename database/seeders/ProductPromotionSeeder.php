<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\ProductGift;
use Illuminate\Database\Seeder;

class ProductPromotionSeeder extends Seeder
{
    /**
     * Seed sample bundles (mua kèm giảm thêm) and gifts (quà tặng kèm & ưu đãi thanh toán).
     */
    public function run(): void
    {
        $macbook = Product::query()->where('slug', 'macbook-air-13-inch-m4-2025')->first();
        $iphone = Product::query()->where('slug', 'iphone-16-pro-max-256gb-vna')->first();
        $magicMouse = Product::query()->where('slug', 'magic-mouse-usb-c-2024')->first();
        $airpodsPro = Product::query()->where('slug', 'airpods-pro-2-usb-c')->first();
        $airpodsMax = Product::query()->where('slug', 'airpods-max-usb-c-2024')->first();

        $bundlePairs = [
            [$macbook, $magicMouse, ProductBundle::DISCOUNT_PERCENT, 15, 1, 'Mua kèm giảm 15%', 1],
            [$macbook, $airpodsPro, ProductBundle::DISCOUNT_FIXED_AMOUNT, 500000, 1, 'Giảm 500.000đ khi mua kèm', 2],
            [$iphone, $airpodsPro, ProductBundle::DISCOUNT_PERCENT, 10, 1, 'Mua kèm giảm 10%', 1],
            [$iphone, $airpodsMax, ProductBundle::DISCOUNT_FIXED_AMOUNT, 1000000, 1, 'Giảm 1.000.000đ khi mua kèm', 2],
        ];

        foreach ($bundlePairs as [$main, $bundled, $type, $value, $maxQty, $label, $sort]) {
            if (! $main || ! $bundled) {
                continue;
            }

            ProductBundle::query()->updateOrCreate(
                [
                    'product_id' => $main->id,
                    'bundled_product_id' => $bundled->id,
                ],
                [
                    'discount_type' => $type,
                    'discount_value' => $value,
                    'max_quantity' => $maxQty,
                    'label' => $label,
                    'is_active' => true,
                    'sort_order' => $sort,
                ],
            );
        }

        if ($macbook) {
            ProductGift::query()->updateOrCreate(
                [
                    'product_id' => $macbook->id,
                    'title' => 'Tặng túi chống sốc cao cấp & dán màn hình MacBook',
                ],
                [
                    'description' => 'Áp dụng khi mua MacBook Air 13 inch M4 2025, giao kèm trong đơn hàng.',
                    'badge_text' => 'Quà tặng',
                    'is_active' => true,
                    'sort_order' => 1,
                ],
            );
        }

        if ($iphone) {
            ProductGift::query()->updateOrCreate(
                [
                    'product_id' => $iphone->id,
                    'title' => 'Tặng ốp lưng MagSafe trong suốt & kính cường lực',
                ],
                [
                    'description' => 'Quà tặng đi kèm tự động trong đơn hàng iPhone 16 Pro Max.',
                    'badge_text' => 'Quà tặng',
                    'is_active' => true,
                    'sort_order' => 1,
                ],
            );
        }

        ProductGift::query()->updateOrCreate(
            [
                'product_id' => null,
                'title' => 'Giảm thêm 200.000đ khi thanh toán qua VNPay',
            ],
            [
                'description' => 'Áp dụng cho đơn hàng từ 5.000.000đ thanh toán bằng VNPay.',
                'badge_text' => 'Ưu đãi',
                'payment_method' => 'vnpay',
                'min_order_amount' => 5000000,
                'gift_discount_amount' => 200000,
                'is_active' => true,
                'sort_order' => 10,
            ],
        );

        ProductGift::query()->updateOrCreate(
            [
                'product_id' => null,
                'title' => 'Giảm thêm 150.000đ khi thanh toán qua MoMo',
            ],
            [
                'description' => 'Áp dụng cho đơn hàng từ 3.000.000đ thanh toán bằng MoMo.',
                'badge_text' => 'Ưu đãi',
                'payment_method' => 'momo',
                'min_order_amount' => 3000000,
                'gift_discount_amount' => 150000,
                'is_active' => true,
                'sort_order' => 11,
            ],
        );
    }
}
