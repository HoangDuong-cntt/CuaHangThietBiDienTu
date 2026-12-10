<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use Illuminate\Database\Seeder;

class BannerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $laptopCatId = Category::query()->where('slug', 'laptop')->value('id');
        $phoneCatId = Category::query()->where('slug', 'dien-thoai')->value('id');
        $firstCouponId = Coupon::query()->active()->value('id');
        $brandIds = Brand::query()->pluck('id', 'slug')->all();

        $banners = [
            // 0. TOP BAR (Thanh thông báo đầu trang)
            [
                'placement' => Banner::PLACEMENT_TOP_BAR,
                'title' => 'Siêu Hội Công Nghệ D&D 2026 — Thu cũ đổi mới trợ giá đến 3.000.000đ • Freeship đơn từ 2TR',
                'badge_text' => 'HOT SALE',
                'image_url' => '/images/banners/hero-laptop-ai.jpg',
                'link_url' => '/shop?sort=bestseller',
                'cta_text' => 'Săn deal ngay',
                'sort_order' => 1,
                'show_overlay' => false,
                'theme_preset' => 'crimson',
                'is_active' => true,
            ],
            [
                'placement' => Banner::PLACEMENT_TOP_BAR,
                'title' => 'Đặc quyền Học sinh - Sinh viên: Giảm thêm đến 500K cho Laptop & Tablet chính hãng',
                'badge_text' => 'EDU DEAL',
                'image_url' => '/images/banners/side-edu-deal.jpg',
                'link_url' => '/shop?category=laptop',
                'cta_text' => 'Xem ưu đãi',
                'sort_order' => 2,
                'show_overlay' => false,
                'theme_preset' => 'ocean',
                'is_active' => true,
            ],

            // 1. SLIDER CHÍNH (HERO MAIN) - Kèm Tab Label chuẩn CellphoneS / FPT Shop
            [
                'placement' => Banner::PLACEMENT_HERO_MAIN,
                'coupon_id' => $firstCouponId,
                'title' => 'Siêu Hội Laptop AI 2026 - Hiệu Năng Vượt Bậc',
                'tab_label' => 'Laptop AI 2026 • Giảm 3TR',
                'badge_text' => 'HOT DEAL',
                'subtitle' => 'Giảm ngay đến 3 triệu đồng cho dòng Ultrabook và Laptop AI thế hệ mới.',
                'image_url' => '/images/banners/hero-laptop-ai.jpg',
                'mobile_image_url' => '/images/banners/popup-weekend-sale.jpg',
                'link_url' => '/shop?category=laptop',
                'cta_text' => 'Săn deal Laptop',
                'sort_order' => 1,
                'show_overlay' => true,
                'theme_preset' => 'ocean',
                'is_active' => true,
            ],
            [
                'placement' => Banner::PLACEMENT_HERO_MAIN,
                'title' => 'Flagship Smartphone 2026 - Trả Góp 0% Lãi Suất',
                'tab_label' => 'Flagship 2026 • Trả góp 0%',
                'badge_text' => 'TRẢ GÓP 0%',
                'subtitle' => 'Thu cũ đổi mới trợ giá cao, bảo hành chính hãng 12 tháng toàn quốc.',
                'image_url' => '/images/banners/hero-flagship-phone.jpg',
                'link_url' => '/shop?category=dien-thoai',
                'cta_text' => 'Mua ngay',
                'sort_order' => 2,
                'show_overlay' => true,
                'theme_preset' => 'default',
                'is_active' => true,
            ],
            [
                'placement' => Banner::PLACEMENT_HERO_MAIN,
                'title' => 'Đại Tiệc Laptop Gaming RTX - Chiến Game Đỉnh Cao',
                'tab_label' => 'Gaming RTX • Tặng Gear',
                'badge_text' => 'GAMING WEEK',
                'subtitle' => 'Màn hình 165Hz chuẩn màu, tản nhiệt buồng hơi, tặng kèm chuột Gaming.',
                'image_url' => '/images/banners/hero-gaming-rtx.jpg',
                'link_url' => '/shop?category=laptop-do-hoa',
                'cta_text' => 'Khám phá Gaming',
                'sort_order' => 3,
                'show_overlay' => true,
                'theme_preset' => 'crimson',
                'is_active' => true,
            ],
            [
                'placement' => Banner::PLACEMENT_HERO_MAIN,
                'title' => 'Bàn Phím Cơ & Phụ Kiện Studio - Giảm Sốc Đến 50%',
                'tab_label' => 'Phụ kiện Studio • Giảm 50%',
                'badge_text' => 'FLASH SALE',
                'subtitle' => 'Khung nhôm nguyên khối, kết nối đa thiết bị, giao nhanh trong 2 giờ.',
                'image_url' => '/images/catalog/accessories-kit.jpg',
                'link_url' => '/shop?category=phu-kien',
                'cta_text' => 'Khám phá ngay',
                'sort_order' => 4,
                'show_overlay' => true,
                'theme_preset' => 'dark',
                'is_active' => true,
            ],

            // 2. BANNER PHỤ CỘT PHẢI (HERO SIDE) - 3 ô khuyến mãi nổi bật
            [
                'placement' => Banner::PLACEMENT_HERO_SIDE,
                'title' => 'Đặc Quyền HSSV - Giảm Thêm 500K',
                'badge_text' => 'EDU DEAL',
                'subtitle' => 'Áp dụng cho Laptop & Tablet chính hãng.',
                'image_url' => '/images/banners/side-edu-deal.jpg',
                'link_url' => '/shop?category=laptop',
                'cta_text' => 'Xem ưu đãi',
                'sort_order' => 1,
                'show_overlay' => true,
                'is_active' => true,
            ],
            [
                'placement' => Banner::PLACEMENT_HERO_SIDE,
                'title' => 'Thu Cũ Đổi Mới - Trợ Giá Đến 3 Triệu',
                'badge_text' => 'THU CŨ',
                'subtitle' => 'Định giá nhanh 5 phút, lên đời Flagship mới.',
                'image_url' => '/images/catalog/phone-flagship.jpg',
                'link_url' => '/shop?category=dien-thoai',
                'cta_text' => 'Lên đời ngay',
                'sort_order' => 2,
                'show_overlay' => true,
                'is_active' => true,
            ],
            [
                'placement' => Banner::PLACEMENT_HERO_SIDE,
                'title' => 'Âm Thanh Hi-Res - Giảm Đến 40%',
                'badge_text' => 'AUDIO SALE',
                'subtitle' => 'Tai nghe chống ồn & loa di động chính hãng.',
                'image_url' => '/images/catalog/audio-headphones.jpg',
                'link_url' => '/shop?category=am-thanh',
                'cta_text' => 'Nghe thử ngay',
                'sort_order' => 3,
                'show_overlay' => true,
                'is_active' => true,
            ],

            // 3. DẢI BANNER GIỮA TRANG (MID STRIP)
            [
                'placement' => Banner::PLACEMENT_MID_STRIP,
                'title' => 'Laptop Đồ Họa & Gaming Hiệu Năng Đỉnh',
                'badge_text' => 'CHUYÊN TRANG GAMING',
                'subtitle' => 'Card RTX thế hệ mới, màn hình 165Hz chuẩn màu.',
                'image_url' => '/images/banners/hero-gaming-rtx.jpg',
                'link_url' => '/shop?category=laptop-do-hoa',
                'cta_text' => 'Khám phá ngay',
                'sort_order' => 1,
                'show_overlay' => true,
                'is_active' => true,
            ],
            [
                'placement' => Banner::PLACEMENT_MID_STRIP,
                'title' => 'Thanh Toán VNPay / QR - Giảm Thêm Đến 500K',
                'badge_text' => 'ƯU ĐÃI THANH TOÁN',
                'subtitle' => 'Áp dụng đơn hàng online qua cổng VNPay & VietQR.',
                'image_url' => '/images/blog-workspace.jpg',
                'link_url' => '/shop?sort=bestseller',
                'cta_text' => 'Mua sắm ngay',
                'sort_order' => 2,
                'show_overlay' => true,
                'is_active' => true,
            ],
            [
                'placement' => Banner::PLACEMENT_MID_STRIP,
                'title' => 'Bảo Hành Chính Hãng - Đổi Mới 30 Ngày',
                'badge_text' => 'AN TÂM MUA SẮM',
                'subtitle' => 'Tra cứu bảo hành điện tử nhanh chóng theo mã đơn.',
                'image_url' => '/images/blog-first-laptop.jpg',
                'link_url' => '/warranty',
                'cta_text' => 'Tra cứu bảo hành',
                'sort_order' => 3,
                'show_overlay' => true,
                'is_active' => true,
            ],

            // 4. BANNER NGÀNH HÀNG (CATEGORY BANNER)
            [
                'placement' => Banner::PLACEMENT_CATEGORY_BANNER,
                'category_id' => $laptopCatId,
                'title' => 'Tuần Lễ Laptop AI & Doanh Nhân — Nhẹ Tênh, Pin Cả Ngày',
                'badge_text' => 'CHUYÊN TRANG LAPTOP',
                'subtitle' => 'Ưu đãi riêng cho dòng Ultrabook mỏng nhẹ, tặng kèm balo & chuột không dây.',
                'image_url' => '/images/hero-macbook-2026.jpg',
                'link_url' => '/shop?category=laptop',
                'cta_text' => 'Xem Laptop ngay',
                'sort_order' => 1,
                'show_overlay' => true,
                'is_active' => true,
            ],
            [
                'placement' => Banner::PLACEMENT_CATEGORY_BANNER,
                'category_id' => $phoneCatId,
                'title' => 'Thế Giới Smartphone 5G — Camera Pro, Trả Góp 0%',
                'badge_text' => 'CHUYÊN TRANG ĐIỆN THOẠI',
                'subtitle' => 'Hỗ trợ thu cũ đổi mới nhanh chóng, bảo hành chính hãng 12 tháng.',
                'image_url' => '/images/catalog/iphone-18-pro-max-hero.jpg',
                'link_url' => '/shop?category=dien-thoai',
                'cta_text' => 'Xem Điện thoại',
                'sort_order' => 2,
                'show_overlay' => true,
                'is_active' => true,
            ],

            // 5. CHUYÊN TRANG THƯƠNG HIỆU (BRAND SPOTLIGHT)
            [
                'placement' => Banner::PLACEMENT_BRAND_SPOTLIGHT,
                'title' => 'Apple Authorized Store',
                'badge_text' => 'APPLE CHÍNH HÃNG',
                'subtitle' => 'MacBook, iPhone, iPad VN/A nguyên seal.',
                'image_url' => '/images/catalog/laptop-silver.jpg',
                'link_url' => ! empty($brandIds['apple']) ? '/shop?brands='.$brandIds['apple'] : '/shop?q=Apple',
                'cta_text' => 'Gian hàng Apple',
                'sort_order' => 1,
                'show_overlay' => true,
                'is_active' => true,
            ],
            [
                'placement' => Banner::PLACEMENT_BRAND_SPOTLIGHT,
                'title' => 'Samsung Galaxy AI Store',
                'badge_text' => 'GALAXY AI',
                'subtitle' => 'Flagship S-Series, Z-Fold & Tablet AMOLED.',
                'image_url' => '/images/banners/hero-flagship-phone.jpg',
                'link_url' => ! empty($brandIds['samsung']) ? '/shop?brands='.$brandIds['samsung'] : '/shop?q=Samsung',
                'cta_text' => 'Gian hàng Samsung',
                'sort_order' => 2,
                'show_overlay' => true,
                'is_active' => true,
            ],
            [
                'placement' => Banner::PLACEMENT_BRAND_SPOTLIGHT,
                'title' => 'ASUS ROG & Zenbook AI',
                'badge_text' => 'ASUS GAMING',
                'subtitle' => 'Hiệu năng đồ họa vượt chuẩn, tản nhiệt mát lạnh.',
                'image_url' => '/images/banners/hero-gaming-rtx.jpg',
                'link_url' => ! empty($brandIds['asus']) ? '/shop?brands='.$brandIds['asus'] : '/shop?q=Asus',
                'cta_text' => 'Gian hàng ASUS',
                'sort_order' => 3,
                'show_overlay' => true,
                'is_active' => true,
            ],
            [
                'placement' => Banner::PLACEMENT_BRAND_SPOTLIGHT,
                'title' => 'Sony & Audio Hi-Res',
                'badge_text' => 'CHỐNG ỒN CHỦ ĐỘNG',
                'subtitle' => 'Tai nghe chống ồn hàng đầu thế giới.',
                'image_url' => '/images/catalog/audio-headphones.jpg',
                'link_url' => ! empty($brandIds['sony']) ? '/shop?brands='.$brandIds['sony'] : '/shop?category=am-thanh',
                'cta_text' => 'Khám phá Audio',
                'sort_order' => 4,
                'show_overlay' => true,
                'is_active' => true,
            ],

            // 6. POPUP QUẢNG CÁO MỞ TRANG (POPUP)
            [
                'placement' => Banner::PLACEMENT_POPUP,
                'coupon_id' => $firstCouponId,
                'title' => 'Săn Deal Cuối Tuần — Giảm Thêm Đến 500K',
                'badge_text' => 'ƯU ĐÃI ĐỘC QUYỀN',
                'subtitle' => 'Nhập mã giảm giá khi thanh toán đơn hàng công nghệ chính hãng tại D&D.',
                'image_url' => '/images/banners/popup-weekend-sale.jpg',
                'link_url' => '/shop?sort=bestseller',
                'cta_text' => 'Mua sắm ngay',
                'sort_order' => 1,
                'show_overlay' => true,
                'is_active' => true,
                'display_delay_seconds' => 2,
                'popup_frequency' => 'once_per_day',
            ],

            // 7. BANNER NỔI GÓC MÀN HÌNH (FLOATING CORNER)
            [
                'placement' => Banner::PLACEMENT_FLOATING_CORNER,
                'title' => 'Siêu Hội Gaming & Phụ Kiện Giảm 50%',
                'badge_text' => 'HOT',
                'image_url' => '/images/banners/popup-weekend-sale.jpg',
                'link_url' => '/shop?category=phu-kien',
                'cta_text' => 'Săn ngay',
                'sort_order' => 1,
                'show_overlay' => false,
                'is_active' => true,
            ],
        ];

        foreach ($banners as $banner) {
            Banner::updateOrCreate(
                ['placement' => $banner['placement'], 'title' => $banner['title']],
                $banner
            );
        }
    }
}
