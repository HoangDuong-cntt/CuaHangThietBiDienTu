<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\HomepageSection;
use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignProduct;
use App\Models\MarketingShortcut;
use App\Models\Product;
use Illuminate\Database\Seeder;

class HomepageMarketingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (HomepageSection::DEFAULT_SECTIONS as $section) {
            HomepageSection::updateOrCreate(
                ['key' => $section['key']],
                [
                    'title' => $section['title'],
                    'subtitle' => $section['subtitle'],
                    'is_visible' => true,
                    'sort_order' => $section['sort_order'],
                ]
            );
        }

        $shortcuts = [
            [
                'title' => 'Hot Sale Cuối Tuần',
                'icon_class' => 'fa-solid fa-bolt',
                'badge_text' => 'HOT',
                'badge_color' => 'rose',
                'link_url' => '/shop?sort=bestseller',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'Thu Cũ Đổi Mới',
                'icon_class' => 'fa-solid fa-arrows-rotate',
                'badge_text' => 'TRỢ GIÁ 3TR',
                'badge_color' => 'amber',
                'link_url' => '/thu-cu-doi-moi',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'title' => 'Máy Cũ Like New',
                'icon_class' => 'fa-solid fa-mobile-screen-button',
                'badge_text' => 'QC 8/8',
                'badge_color' => 'blue',
                'link_url' => '/may-cu',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'title' => 'Đặc Quyền HSSV',
                'icon_class' => 'fa-solid fa-graduation-cap',
                'badge_text' => '-500K',
                'badge_color' => 'emerald',
                'link_url' => '/uu-dai-hssv',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'title' => 'Tư Vấn AI 2026',
                'icon_class' => 'fa-solid fa-wand-magic-sparkles',
                'badge_text' => 'AI',
                'badge_color' => 'violet',
                'link_url' => '#ai-chat',
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'title' => 'Tra Cứu Bảo Hành',
                'icon_class' => 'fa-solid fa-shield-halved',
                'badge_text' => '30 NGÀY',
                'badge_color' => 'blue',
                'link_url' => '/warranty',
                'sort_order' => 6,
                'is_active' => true,
            ],
        ];

        foreach ($shortcuts as $shortcut) {
            MarketingShortcut::updateOrCreate(
                ['title' => $shortcut['title']],
                $shortcut
            );
        }

        $campaign = MarketingCampaign::updateOrCreate(
            ['slug' => 'hot-sale-cuoi-tuan'],
            [
                'name' => 'HOT SALE CUỐI TUẦN',
                'campaign_type' => MarketingCampaign::TYPE_HOT_SALE,
                'badge_text' => 'GIỜ VÀNG GIÁ SỐC',
                'subtitle' => 'Giảm giá trực tiếp trên giá bán hiện tại của các thiết bị công nghệ bán chạy nhất tại D&D.',
                'theme_color' => 'rose',
                'default_discount_type' => MarketingCampaign::DISCOUNT_PERCENT,
                'default_discount_value' => 10,
                'link_url' => '/shop?sort=bestseller',
                'starts_at' => now()->subHour(),
                'expires_at' => now()->addDays(4),
                'is_active' => true,
                'schedule_mode' => MarketingCampaign::MODE_AUTO,
                'sort_order' => 1,
            ]
        );

        [$btsStartsAt, $btsExpiresAt] = MarketingCampaign::defaultBackToSchoolWindow(now());
        $btsPreview = new MarketingCampaign([
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'starts_at' => $btsStartsAt,
            'expires_at' => $btsExpiresAt,
        ]);

        $btsCampaign = MarketingCampaign::updateOrCreate(
            ['slug' => 'back-to-school'],
            [
                'name' => 'Back To School — Độc Quyền Tân Sinh Viên',
                'campaign_type' => MarketingCampaign::TYPE_BACK_TO_SCHOOL,
                'badge_text' => 'CHÀO TÂN SINH VIÊN · 01/08 – 31/10',
                'subtitle' => 'Sự kiện mùa tựu trường dành riêng Tân sinh viên năm nhất: giảm thêm 10% tối đa 1,5 Triệu & voucher giảm thẳng 1 Triệu.',
                'theme_color' => 'blue',
                'link_url' => '/uu-dai-hssv',
                'starts_at' => $btsStartsAt,
                'expires_at' => $btsExpiresAt,
                'is_active' => $btsPreview->shouldBeActiveAt(now()),
                'schedule_mode' => MarketingCampaign::MODE_AUTO,
                'is_annual_recurring' => true,
                'sort_order' => 2,
            ]
        );

        Coupon::query()
            ->whereIn('code', ['BACKTOSCHOOL10', 'TANSINHVIEN1TR'])
            ->whereNull('campaign_id')
            ->update([
                'campaign_id' => $btsCampaign->id,
                'student_tier' => Coupon::TIER_FRESHMAN_ONLY,
                'is_student_only' => true,
            ]);

        $saleProducts = Product::query()
            ->where('is_active', true)
            ->orderByRaw('CASE WHEN sale_price IS NOT NULL AND sale_price < base_price THEN 0 ELSE 1 END ASC')
            ->orderByDesc('total_sold')
            ->limit(4)
            ->get();

        foreach ($saleProducts as $index => $product) {
            MarketingCampaignProduct::updateOrCreate(
                ['campaign_id' => $campaign->id, 'product_id' => $product->id],
                [
                    'promo_badge' => $index === 0 ? 'GIÁ SỐC' : 'HOT DEAL',
                    'stock_limit' => 20,
                    'sold_count' => 8 + ($index * 3),
                    'sort_order' => $index + 1,
                ]
            );
        }
    }
}
