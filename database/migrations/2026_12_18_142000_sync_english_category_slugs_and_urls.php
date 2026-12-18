<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ánh xạ slug danh mục tiếng Việt cũ sang slug tiếng Anh chuẩn.
     *
     * @var array<string, string>
     */
    private const CATEGORY_SLUG_MAP = [
        'dien-thoai' => 'smartphones',
        'dien-thoai-android' => 'android-phones',
        'laptop-van-phong' => 'office-laptops',
        'laptop-do-hoa' => 'workstation-laptops',
        'may-tinh-bang' => 'tablets',
        'am-thanh' => 'audio',
        'tai-nghe-loa' => 'headphones-speakers',
        'phu-kien' => 'accessories',
        'chuot-ban-phim' => 'mice-keyboards',
    ];

    /**
     * Ánh xạ URL tiếng Việt cũ sang URL tiếng Anh chuẩn.
     *
     * @var array<string, string>
     */
    private const URL_REPLACEMENT_MAP = [
        '/tai-khoan/thu-cu-doi-moi' => '/account/trade-in',
        '/thu-cu-doi-moi' => '/trade-in',
        '/uu-dai-hssv' => '/student-deals',
        '/may-cu' => '/like-new',
        'category=dien-thoai-android' => 'category=android-phones',
        'category=dien-thoai' => 'category=smartphones',
        'category=laptop-van-phong' => 'category=office-laptops',
        'category=laptop-do-hoa' => 'category=workstation-laptops',
        'category=may-tinh-bang' => 'category=tablets',
        'category=am-thanh' => 'category=audio',
        'category=tai-nghe-loa' => 'category=headphones-speakers',
        'category=phu-kien' => 'category=accessories',
        'category=chuot-ban-phim' => 'category=mice-keyboards',
    ];

    public function up(): void
    {
        if (Schema::hasTable('categories')) {
            foreach (self::CATEGORY_SLUG_MAP as $oldSlug => $newSlug) {
                $alreadyExists = DB::table('categories')->where('slug', $newSlug)->exists();
                if (! $alreadyExists) {
                    DB::table('categories')
                        ->where('slug', $oldSlug)
                        ->update(['slug' => $newSlug]);
                }
            }
        }

        foreach (['banners', 'homepage_shortcuts', 'marketing_campaigns'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'link_url')) {
                continue;
            }

            $rows = DB::table($table)->whereNotNull('link_url')->get(['id', 'link_url']);
            foreach ($rows as $row) {
                $updatedUrl = strtr((string) $row->link_url, self::URL_REPLACEMENT_MAP);
                if ($updatedUrl !== $row->link_url) {
                    DB::table($table)->where('id', $row->id)->update(['link_url' => $updatedUrl]);
                }
            }
        }

        Cache::forget('home.active_banners.v2');
        Cache::forget('home.banner_category_slugs.v1');
        Cache::forget('homepage.marketing.shortcuts.v1');
        Cache::forget('homepage.marketing.campaigns.v1');
    }

    public function down(): void
    {
        if (Schema::hasTable('categories')) {
            foreach (self::CATEGORY_SLUG_MAP as $oldSlug => $newSlug) {
                $alreadyExists = DB::table('categories')->where('slug', $oldSlug)->exists();
                if (! $alreadyExists) {
                    DB::table('categories')
                        ->where('slug', $newSlug)
                        ->update(['slug' => $oldSlug]);
                }
            }
        }
    }
};
