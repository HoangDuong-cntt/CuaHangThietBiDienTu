<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bản đồ chuyển đổi tiền tố / cụm từ tiếng Việt trong slug sản phẩm sang tiếng Anh.
     * Sắp xếp theo thứ tự cụm dài trước để tránh thay thế một phần.
     *
     * @var array<string, string>
     */
    private const PRODUCT_SLUG_REPLACEMENTS = [
        // Prefixes (dài -> ngắn)
        'tai-nghe-gaming-khong-day-' => 'wireless-gaming-headset-',
        'tai-nghe-true-wireless-' => 'true-wireless-earbuds-',
        'tai-nghe-chong-on-' => 'anc-headphones-',
        'tai-nghe-chup-tai-' => 'over-ear-headphones-',
        'tai-nghe-khong-day-' => 'wireless-earbuds-',
        'tai-nghe-gaming-' => 'gaming-headset-',
        'tai-nghe-' => 'headphones-',
        'ban-phim-co-khong-day-' => 'wireless-mechanical-keyboard-',
        'ban-phim-co-gaming-' => 'gaming-mechanical-keyboard-',
        'ban-phim-cong-thai-hoc-' => 'ergonomic-keyboard-',
        'ban-phim-khong-day-' => 'wireless-keyboard-',
        'ban-phim-co-' => 'mechanical-keyboard-',
        'combo-ban-phim-chuot-' => 'keyboard-mouse-combo-',
        'chuot-cong-thai-hoc-' => 'ergonomic-mouse-',
        'chuot-khong-day-' => 'wireless-mouse-',
        'chuot-gaming-' => 'gaming-mouse-',
        'loa-bluetooth-di-dong-' => 'portable-bluetooth-speaker-',
        'loa-co-khong-day-' => 'wireless-neckband-speaker-',
        'loa-di-dong-mini-' => 'mini-portable-speaker-',
        'loa-bluetooth-' => 'bluetooth-speaker-',
        'loa-tiec-tung-' => 'party-speaker-',
        'loa-thanh-' => 'soundbar-',
        'may-nghe-nhac-hi-res-' => 'hi-res-music-player-',
        'may-choi-game-cam-tay-' => 'handheld-gaming-pc-',
        'dien-thoai-' => 'smartphone-',

        // Infixes & Suffixes
        '-gap-man-hinh-ngoai-4-inch' => '-flip-4-inch-cover',
        '-gia-re-pin-khung' => '-budget-big-battery',
        '-gaming-tam-trung' => '-midrange-gaming',
        '-2-man-hinh-' => '-dual-screen-',
        '-trang-tinh-khoi' => '-glacier-white',
        '-tan-nhiet-nuoc' => '-liquid-cooled',
        '-gap-thoi-trang' => '-flip-style',
        '-sac-nhanh-120w' => '-120w-fast-charge',
        '-pin-10000mah' => '-10000mah-battery',
        '-doanh-nghiep' => '-business',
        '-doanh-nhan' => '-business',
        '-gap-mo-ai' => '-foldable-ai',
        '-sieu-nhe-' => '-ultralight-',
        '-sieu-nhe' => '-ultralight',
        '-sieu-mong' => '-ultraslim',
        '-van-phong' => '-office',
        '-xoay-gap' => '-convertible',
        '-cam-ung' => '-touchscreen',
        '-chong-on' => '-anc',
        '-bass-manh' => '-extra-bass',
        '-pin-99wh' => '-99wh-battery',
        '-nho-gon-' => '-compact-',
        '-nho-gon' => '-compact',
        '-kem-but' => '-with-pen',
        '-sac-45w' => '-45w-charge',
    ];

    public function up(): void
    {
        if (Schema::hasTable('products')) {
            $products = DB::table('products')->get(['id', 'slug']);

            foreach ($products as $product) {
                $oldSlug = (string) $product->slug;
                $newSlug = $this->translateSlug($oldSlug);

                if ($newSlug === $oldSlug) {
                    continue;
                }

                $candidate = $newSlug;
                $suffix = 2;
                while (DB::table('products')->where('slug', $candidate)->where('id', '!=', $product->id)->exists()) {
                    $candidate = $newSlug.'-'.$suffix;
                    $suffix++;
                }

                DB::table('products')->where('id', $product->id)->update(['slug' => $candidate]);
            }
        }

        if (Schema::hasTable('marketing_campaigns')) {
            if (! DB::table('marketing_campaigns')->where('slug', 'weekend-hot-sale')->exists()) {
                DB::table('marketing_campaigns')
                    ->where('slug', 'hot-sale-cuoi-tuan')
                    ->update(['slug' => 'weekend-hot-sale']);
            }
        }

        Cache::forget('home.active_banners.v2');
        Cache::forget('homepage.marketing.campaigns.v1');
        Cache::forget('homepage.marketing.shortcuts.v1');
    }

    public function down(): void
    {
        if (Schema::hasTable('marketing_campaigns')) {
            if (! DB::table('marketing_campaigns')->where('slug', 'hot-sale-cuoi-tuan')->exists()) {
                DB::table('marketing_campaigns')
                    ->where('slug', 'weekend-hot-sale')
                    ->update(['slug' => 'hot-sale-cuoi-tuan']);
            }
        }
    }

    private function translateSlug(string $slug): string
    {
        $translated = strtr($slug, self::PRODUCT_SLUG_REPLACEMENTS);
        $translated = (string) preg_replace('/-+/', '-', $translated);

        return trim($translated, '-');
    }
};
