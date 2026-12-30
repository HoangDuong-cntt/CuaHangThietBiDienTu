<?php

namespace App\Console\Commands;

use App\Models\Banner;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\MarketingCampaign;
use App\Models\MarketingShortcut;
use App\Models\TechArticle;
use App\Services\UiTranslationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class WarmupUiTranslations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'i18n:warmup-en';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dịch và nạp sẵn vào cache các chuỗi giao diện Trang chủ, Danh mục, Chiến dịch, Banner và Góc công nghệ sang Tiếng Anh.';

    public function handle(UiTranslationService $translationService): int
    {
        $texts = [];

        if (Schema::hasTable('categories')) {
            foreach (Category::query()->where('is_visible', true)->pluck('name') as $name) {
                $texts[] = (string) $name;
            }
        }

        if (Schema::hasTable('homepage_sections')) {
            HomepageSection::query()->get(['title', 'subtitle'])->each(static function (HomepageSection $section) use (&$texts): void {
                if ($section->title) {
                    $texts[] = $section->title;
                }
                if ($section->subtitle) {
                    $texts[] = $section->subtitle;
                }
            });
        }

        if (Schema::hasTable('marketing_campaigns')) {
            MarketingCampaign::query()->get(['name', 'badge_text', 'subtitle'])->each(static function (MarketingCampaign $campaign) use (&$texts): void {
                foreach ([$campaign->name, $campaign->badge_text, $campaign->subtitle] as $val) {
                    if ($val) {
                        $texts[] = $val;
                    }
                }
            });
        }

        if (Schema::hasTable('banners')) {
            Banner::query()->where('is_active', true)->get(['title', 'subtitle', 'badge_text', 'cta_text'])->each(static function (Banner $banner) use (&$texts): void {
                foreach ([$banner->title, $banner->subtitle, $banner->badge_text, $banner->cta_text] as $val) {
                    if ($val) {
                        $texts[] = $val;
                    }
                }
            });
        }

        if (Schema::hasTable('marketing_shortcuts')) {
            MarketingShortcut::query()->where('is_active', true)->get(['title', 'badge_text'])->each(static function (MarketingShortcut $shortcut) use (&$texts): void {
                foreach ([$shortcut->title, $shortcut->badge_text] as $val) {
                    if ($val) {
                        $texts[] = $val;
                    }
                }
            });
        }

        if (Schema::hasTable('tech_articles')) {
            TechArticle::query()->where('is_active', true)->latest('published_at')->limit(15)->get(['title', 'excerpt', 'category_label'])->each(static function (TechArticle $article) use (&$texts): void {
                foreach ([$article->title, $article->excerpt, $article->category_label] as $val) {
                    if ($val) {
                        $texts[] = $val;
                    }
                }
            });
        }

        $uniqueTexts = array_values(array_unique(array_filter(
            array_map(static fn (string $t): string => trim($t), $texts),
            static fn (string $t): bool => $t !== '' && preg_match('/[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ]/iu', $t) === 1
        )));

        if ($uniqueTexts === []) {
            $this->info('Không có chuỗi Tiếng Việt nào cần nạp sẵn cache.');

            return self::SUCCESS;
        }

        $translated = $translationService->translateBatch($uniqueTexts, 'en');
        $this->info('Đã nạp sẵn '.count($translated).'/'.count($uniqueTexts).' bản dịch Tiếng Anh vào cache.');

        return self::SUCCESS;
    }
}
