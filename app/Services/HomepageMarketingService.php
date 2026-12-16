<?php

namespace App\Services;

use App\Models\HomepageSection;
use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignProduct;
use App\Models\MarketingShortcut;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class HomepageMarketingService
{
    public const SECTIONS_CACHE_KEY = 'home.sections.v2';

    public const SHORTCUTS_CACHE_KEY = 'home.shortcuts.v1';

    public const CAMPAIGNS_CACHE_KEY = 'home.campaigns.v2';

    public const BACK_TO_SCHOOL_CACHE_KEY = 'home.back_to_school_campaign.v1';

    /**
     * Lấy cấu hình tất cả các khối trang chủ (dạng Collection keyed by key).
     *
     * @return Collection<string, HomepageSection>
     */
    public function getSectionsMap(): Collection
    {
        if (! Schema::hasTable('homepage_sections')) {
            return $this->fallbackSections()->keyBy('key');
        }

        $cached = Cache::get(self::SECTIONS_CACHE_KEY);

        if (! is_array($cached)) {
            $cached = HomepageSection::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(static fn (HomepageSection $section): array => $section->attributesToArray())
                ->all();

            Cache::put(self::SECTIONS_CACHE_KEY, $cached, now()->addMinutes(30));
        }

        if ($cached === [] || count($cached) < count(HomepageSection::DEFAULT_SECTIONS)) {
            $this->ensureDefaultSectionsExist();
            $cached = HomepageSection::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(static fn (HomepageSection $section): array => $section->attributesToArray())
                ->all();

            Cache::put(self::SECTIONS_CACHE_KEY, $cached, now()->addMinutes(30));
        }

        if ($cached === []) {
            return $this->fallbackSections()->keyBy('key');
        }

        return HomepageSection::hydrate($cached)->keyBy('key');
    }

    /**
     * Danh sách các khối đang được bật hiển thị theo đúng thứ tự.
     *
     * @return Collection<int, HomepageSection>
     */
    public function getOrderedVisibleSections(): Collection
    {
        return $this->getSectionsMap()
            ->filter(static fn (HomepageSection $section): bool => (bool) $section->is_visible)
            ->sortBy('sort_order')
            ->values();
    }

    /**
     * Lấy danh sách lối tắt khuyến mãi (Quick Shortcuts) đang bật.
     *
     * @return Collection<int, MarketingShortcut>
     */
    public function getActiveShortcuts(): Collection
    {
        if (! Schema::hasTable('marketing_shortcuts')) {
            return new Collection;
        }

        $cached = Cache::get(self::SHORTCUTS_CACHE_KEY);

        if (! is_array($cached)) {
            $cached = MarketingShortcut::query()
                ->active()
                ->get()
                ->map(static fn (MarketingShortcut $shortcut): array => $shortcut->attributesToArray())
                ->all();

            Cache::put(self::SHORTCUTS_CACHE_KEY, $cached, now()->addMinutes(30));
        }

        $shortcuts = MarketingShortcut::hydrate($cached);

        if (! $this->isBackToSchoolActive()) {
            $shortcuts = $shortcuts
                ->reject(static fn (MarketingShortcut $shortcut): bool => str_starts_with(trim((string) $shortcut->link_url), '/uu-dai-hssv'))
                ->values();
        }

        return $shortcuts;
    }

    /**
     * Lấy chiến dịch Back to School (/uu-dai-hssv) từ cache mảng thuần.
     */
    public function getBackToSchoolCampaign(): ?MarketingCampaign
    {
        if (! Schema::hasTable('marketing_campaigns')) {
            return null;
        }

        $cached = Cache::get(self::BACK_TO_SCHOOL_CACHE_KEY);

        if (! is_array($cached)) {
            $campaign = MarketingCampaign::query()
                ->where('campaign_type', MarketingCampaign::TYPE_BACK_TO_SCHOOL)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first();

            $cached = $campaign !== null
                ? ['found' => true, 'data' => $campaign->getAttributes()]
                : ['found' => false];

            Cache::put(self::BACK_TO_SCHOOL_CACHE_KEY, $cached, now()->addMinutes(15));
        }

        if (empty($cached['found']) || ! is_array($cached['data'] ?? null)) {
            return null;
        }

        return MarketingCampaign::hydrate([$cached['data']])->first();
    }

    /**
     * Kiểm tra chương trình Back to School có đang mở tại thời điểm $at hay không.
     * Nếu DB chưa tạo bản ghi back_to_school thì mặc định mở để giữ tương thích ngược.
     */
    public function isBackToSchoolActive(?Carbon $at = null): bool
    {
        $campaign = $this->getBackToSchoolCampaign();

        if ($campaign === null) {
            return true;
        }

        return $campaign->shouldBeActiveAt($at ?? now());
    }

    /**
     * Lấy các chiến dịch Hot Sale / Flash Sale đang chạy thực tế kèm danh sách sản phẩm.
     *
     * @return Collection<int, MarketingCampaign>
     */
    public function getLiveCampaignsWithProducts(): Collection
    {
        if (! Schema::hasTable('marketing_campaigns') || ! Schema::hasTable('marketing_campaign_products')) {
            return new Collection;
        }

        $cachedRows = Cache::get(self::CAMPAIGNS_CACHE_KEY);
        if (! is_array($cachedRows)) {
            $cachedRows = MarketingCampaign::query()
                ->where('campaign_type', MarketingCampaign::TYPE_HOT_SALE)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'campaign_type', 'schedule_mode', 'is_active', 'starts_at', 'expires_at'])
                ->map(static fn (MarketingCampaign $c): array => $c->getAttributes())
                ->all();

            Cache::put(self::CAMPAIGNS_CACHE_KEY, $cachedRows, now()->addMinutes(15));
        }

        $now = now();
        $liveIds = MarketingCampaign::hydrate($cachedRows)
            ->filter(static fn (MarketingCampaign $campaign): bool => $campaign->shouldBeActiveAt($now))
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        if ($liveIds === []) {
            return new Collection;
        }

        return MarketingCampaign::query()
            ->whereIn('id', $liveIds)
            ->with([
                'campaignProducts' => static function ($query): void {
                    $query->orderBy('sort_order')
                        ->orderBy('id')
                        ->whereHas('product', static fn ($q) => $q->where('is_active', true))
                        ->with([
                            'product.images',
                            'product.variants',
                            'product.brand',
                            'product.category',
                        ]);
                },
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(static fn (MarketingCampaign $campaign): bool => $campaign->campaignProducts->isNotEmpty())
            ->values();
    }

    /**
     * Khởi tạo các section mặc định vào DB nếu bảng đang trống.
     */
    public function ensureDefaultSectionsExist(): void
    {
        if (! Schema::hasTable('homepage_sections')) {
            return;
        }

        foreach (HomepageSection::DEFAULT_SECTIONS as $default) {
            HomepageSection::query()->firstOrCreate(
                ['key' => $default['key']],
                [
                    'title' => $default['title'],
                    'subtitle' => $default['subtitle'],
                    'is_visible' => true,
                    'sort_order' => $default['sort_order'],
                ]
            );
        }
    }

    /**
     * Format một item trong Flash Sale để hiển thị thống nhất trên trang chủ.
     *
     * @return array<string, mixed>
     */
    public function formatCampaignProduct(MarketingCampaignProduct $item): array
    {
        $product = $item->product;
        $pricing = app(CampaignPricingService::class)->resolveForProduct($product, $item, false);
        $basePrice = $pricing['original_price'];
        $currentPrice = $pricing['final_price'];
        $discountPercent = $pricing['discount_percent'];

        $defaultVariant = $product->variants->firstWhere('is_active', true) ?? $product->variants->first();
        $firstImage = $product->images->first()?->image_url ?? '/images/placeholder.svg';

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'image_url' => $firstImage,
            'brand_name' => $product->brand?->name,
            'category_slug' => $product->category?->slug,
            'category_name' => $product->category?->name,
            'price_formatted' => number_format($currentPrice, 0, ',', '.').' đ',
            'base_price_formatted' => number_format($basePrice, 0, ',', '.').' đ',
            'is_on_sale' => $currentPrice < $basePrice,
            'has_campaign_deal' => $pricing['has_campaign_deal'],
            'discount_percent' => $discountPercent,
            'promo_badge' => $item->promo_badge ?: ($discountPercent > 0 ? "-{$discountPercent}%" : 'HOT DEAL'),
            'stock_limit' => $item->stock_limit,
            'sold_count' => $item->sold_count,
            'remaining_slots' => $item->remainingSlots(),
            'sold_percentage' => $item->soldPercentage(),
            'default_variant_id' => $defaultVariant?->id,
        ];
    }

    /**
     * Xóa toàn bộ cache tiếp thị trang chủ.
     */
    public function clearCache(): void
    {
        Cache::forget(self::SECTIONS_CACHE_KEY);
        Cache::forget('home.sections.v1');
        Cache::forget(self::SHORTCUTS_CACHE_KEY);
        Cache::forget('home.campaigns.v1');
        Cache::forget(self::CAMPAIGNS_CACHE_KEY);
        Cache::forget(self::BACK_TO_SCHOOL_CACHE_KEY);
    }

    /**
     * @return Collection<int, HomepageSection>
     */
    private function fallbackSections(): Collection
    {
        $rows = array_map(static fn (array $item): array => [
            'id' => $item['sort_order'],
            'key' => $item['key'],
            'title' => $item['title'],
            'subtitle' => $item['subtitle'],
            'is_visible' => true,
            'sort_order' => $item['sort_order'],
        ], HomepageSection::DEFAULT_SECTIONS);

        return HomepageSection::hydrate($rows);
    }
}
