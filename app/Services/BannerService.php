<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BannerService
{
    public const CACHE_KEY = 'home.active_banners.v2';

    public const COUPONS_CACHE_KEY = 'home.banner_coupons.v1';

    public const CATEGORY_SLUGS_CACHE_KEY = 'home.banner_category_slugs.v1';

    /**
     * Lấy danh sách tất cả banner đang kích hoạt và hợp lệ theo lịch hiển thị.
     * Chỉ lưu mảng thuần vào cache để tương thích với serializable_classes = false.
     *
     * @return Collection<int, Banner>
     */
    public function getActiveBanners(): Collection
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (! is_array($cached)) {
            $cached = Banner::query()
                ->where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->get()
                ->map(static fn (Banner $banner): array => $banner->attributesToArray())
                ->all();

            Cache::put(self::CACHE_KEY, $cached, now()->addMinutes(30));
        }

        $now = now();
        $isBackToSchoolOpen = app(HomepageMarketingService::class)->isBackToSchoolActive($now);

        $validRows = array_values(array_filter($cached, static function (mixed $row) use ($now, $isBackToSchoolOpen): bool {
            if (! is_array($row)) {
                return false;
            }

            if (! $isBackToSchoolOpen && self::isSeasonalBackToSchoolBanner($row)) {
                return false;
            }

            if (! empty($row['starts_at']) && Carbon::parse((string) $row['starts_at'])->isAfter($now)) {
                return false;
            }

            if (! empty($row['expires_at']) && Carbon::parse((string) $row['expires_at'])->isBefore($now)) {
                return false;
            }

            return true;
        }));

        return Banner::hydrate($validRows);
    }

    /**
     * Chỉ nhận diện banner thời vụ Back to School (không ẩn các banner Ưu đãi HSSV chung quanh năm).
     *
     * @param  array<string, mixed>  $row
     */
    private static function isSeasonalBackToSchoolBanner(array $row): bool
    {
        $haystack = mb_strtolower(implode(' ', [
            (string) ($row['title'] ?? ''),
            (string) ($row['badge_text'] ?? ''),
            (string) ($row['subtitle'] ?? ''),
        ]));

        foreach (['back to school', 'chào năm học', 'mùa tựu trường', 'tân sinh viên'] as $keyword) {
            if (str_contains($haystack, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Trả về các banner đang hiển thị được phân nhóm theo toàn bộ vị trí trên trang chủ.
     *
     * @return array<string, Collection<int, Banner>>
     */
    public function getGroupedActiveBanners(): array
    {
        $active = $this->getActiveBanners();
        $grouped = [];

        foreach (array_keys(Banner::PLACEMENT_LABELS) as $placement) {
            $grouped[$placement] = $active->where('placement', $placement)->values();
        }

        return $grouped;
    }

    /**
     * Lấy danh sách banner đang hiệu lực theo một vị trí cụ thể (có thể lọc theo category_id).
     *
     * @return Collection<int, Banner>
     */
    public function getActiveBannersForPlacement(string $placement, ?int $categoryId = null): Collection
    {
        $items = $this->getActiveBanners()->where('placement', $placement);

        if ($categoryId !== null) {
            $items = $items->filter(static fn (Banner $banner): bool => (int) $banner->category_id === $categoryId);
        }

        return $items->values();
    }

    /**
     * Chọn danh sách banner dọc 2 bên phù hợp theo ngữ cảnh trang & ngành hàng hiện tại.
     *
     * @param  Collection<int, Banner>  $placementBanners
     * @return Collection<int, Banner>
     */
    public function resolveSideBannersForRequest(Request $request, Collection $placementBanners, int $limit = 3): Collection
    {
        if ($placementBanners->isEmpty()) {
            return new Collection;
        }

        if ($request->routeIs('login', 'register', 'password.*', 'verification.*', 'cart.*', 'checkout.*', 'admin.*')) {
            return new Collection;
        }

        $isHome = $request->routeIs('home');
        $contextCategoryIds = $this->resolveContextCategoryIds($request);

        $categoryMatched = new Collection;
        $homeGeneral = new Collection;
        $globalGeneral = new Collection;

        foreach ($placementBanners as $banner) {
            $scope = $banner->popup_scope ?: 'all';

            if ($scope === 'home' && ! $isHome) {
                continue;
            }

            $bannerCategoryId = $banner->category_id ? (int) $banner->category_id : null;

            if ($bannerCategoryId !== null) {
                if (! empty($contextCategoryIds) && in_array($bannerCategoryId, $contextCategoryIds, true)) {
                    $categoryMatched->push($banner);
                }

                continue;
            }

            if ($isHome && $scope === 'home') {
                $homeGeneral->push($banner);
            } else {
                $globalGeneral->push($banner);
            }
        }

        $ordered = $isHome
            ? $homeGeneral->concat($globalGeneral)
            : $categoryMatched->concat($globalGeneral);

        return $ordered->unique('id')->take($limit)->values();
    }

    /**
     * Xác định danh sách category_id (bao gồm danh mục cha) của trang đang xem.
     *
     * @return list<int>
     */
    private function resolveContextCategoryIds(Request $request): array
    {
        $cached = $request->attributes->get('resolved_banner_context_category_ids');
        if (is_array($cached)) {
            return $cached;
        }

        $ids = [];

        $categorySlug = trim((string) $request->query('category', ''));
        if ($categorySlug !== '') {
            $category = Category::query()
                ->where('slug', $categorySlug)
                ->first(['id', 'parent_id']);

            if ($category) {
                $ids[] = (int) $category->id;
                if ($category->parent_id) {
                    $ids[] = (int) $category->parent_id;
                }
            }
        } elseif ($request->routeIs('products.show')) {
            $productSlug = (string) $request->route('slug', '');
            if ($productSlug !== '') {
                $product = Product::query()
                    ->where('slug', $productSlug)
                    ->with('category:id,parent_id')
                    ->first(['id', 'category_id']);

                if ($product?->category_id) {
                    $ids[] = (int) $product->category_id;
                    if ($product->category?->parent_id) {
                        $ids[] = (int) $product->category->parent_id;
                    }
                }
            }
        }

        $ids = array_values(array_unique($ids));
        $request->attributes->set('resolved_banner_context_category_ids', $ids);

        return $ids;
    }

    /**
     * Lấy bản đồ mã giảm giá đang hoạt động được đính kèm vào các banner.
     *
     * @param  Collection<int, Banner>  $banners
     * @return array<int, Coupon>
     */
    public function getAttachedCouponsMap(Collection $banners): array
    {
        $couponIds = $banners->pluck('coupon_id')
            ->filter(static fn (mixed $id): bool => is_numeric($id) && (int) $id > 0)
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($couponIds === []) {
            return [];
        }

        $cached = Cache::get(self::COUPONS_CACHE_KEY);

        if (! is_array($cached)) {
            $cached = Coupon::query()
                ->active()
                ->get()
                ->map(static fn (Coupon $coupon): array => $coupon->getAttributes())
                ->all();

            Cache::put(self::COUPONS_CACHE_KEY, $cached, now()->addMinutes(5));
        }

        $matchingRows = array_values(array_filter(
            $cached,
            static fn (mixed $row): bool => is_array($row) && isset($row['id']) && in_array((int) $row['id'], $couponIds, true)
        ));

        if ($matchingRows === []) {
            return [];
        }

        return Coupon::hydrate($matchingRows)
            ->filter(static fn (Coupon $coupon): bool => (bool) $coupon->is_active && $coupon->isValidTime())
            ->keyBy('id')
            ->all();
    }

    /**
     * Lấy bản đồ slug danh mục cho các banner ngành hàng để tự suy link fallback.
     *
     * @param  Collection<int, Banner>  $banners
     * @return array<int, string>
     */
    public function getCategorySlugsMap(Collection $banners): array
    {
        $categoryIds = $banners->pluck('category_id')
            ->filter(static fn (mixed $id): bool => is_numeric($id) && (int) $id > 0)
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($categoryIds === []) {
            return [];
        }

        $cached = Cache::get(self::CATEGORY_SLUGS_CACHE_KEY);

        if (! is_array($cached)) {
            $cached = Category::query()
                ->pluck('slug', 'id')
                ->all();

            Cache::put(self::CATEGORY_SLUGS_CACHE_KEY, $cached, now()->addMinutes(5));
        }

        return array_intersect_key($cached, array_flip($categoryIds));
    }

    /**
     * Liệt kê danh sách ảnh mẫu sẵn có trong thư mục public/images để chọn nhanh trong Admin.
     *
     * @return array<int, array{label: string, url: string, group: string}>
     */
    public function getAvailableMediaPresets(): array
    {
        $presets = [];
        $directories = [
            'Banner AI' => public_path('images/banners'),
            'Sản phẩm mẫu' => public_path('images/catalog'),
        ];

        foreach ($directories as $group => $dir) {
            if (! is_dir($dir)) {
                continue;
            }

            $files = glob($dir.'/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
            sort($files);

            foreach ($files as $filePath) {
                $basename = basename($filePath);
                $subDir = $group === 'Banner AI' ? 'banners/' : 'catalog/';
                $presets[] = [
                    'label' => pathinfo($basename, PATHINFO_FILENAME),
                    'url' => '/images/'.$subDir.$basename,
                    'group' => $group,
                ];
            }
        }

        foreach (['hero-macbook-2026.jpg', 'blog-workspace.jpg', 'blog-first-laptop.jpg'] as $rootImg) {
            if (is_file(public_path('images/'.$rootImg))) {
                $presets[] = [
                    'label' => pathinfo($rootImg, PATHINFO_FILENAME),
                    'url' => '/images/'.$rootImg,
                    'group' => 'Thư viện chung',
                ];
            }
        }

        return $presets;
    }

    /**
     * Nhân bản một banner có sẵn (sao chép file ảnh cục bộ nếu có, đặt trạng thái tạm ẩn).
     */
    public function duplicateBanner(Banner $banner): Banner
    {
        $nextOrder = ((int) Banner::query()
            ->where('placement', $banner->placement)
            ->max('sort_order')) + 1;

        $copy = $banner->replicate(['impressions_count', 'clicks_count', 'created_at', 'updated_at']);
        $copy->title = Str::limit('[Bản sao] '.$banner->title, 255, '');
        $copy->is_active = false;
        $copy->sort_order = $nextOrder;
        $copy->impressions_count = 0;
        $copy->clicks_count = 0;
        $copy->image_url = $this->cloneStoredImageIfLocal($banner->image_url) ?? $banner->image_url;
        $copy->mobile_image_url = $this->cloneStoredImageIfLocal($banner->mobile_image_url) ?? $banner->mobile_image_url;
        $copy->save();

        return $copy;
    }

    /**
     * Ghi nhận lượt click vào banner (chống bot và chống click lặp liên tục).
     */
    public function recordClick(Banner $banner, ?string $userAgent = null, string $fingerprint = ''): bool
    {
        if ($this->isAutomatedBot($userAgent)) {
            return false;
        }

        if ($fingerprint !== '') {
            $dedupeKey = 'banner_click:'.$banner->id.':'.sha1($fingerprint);
            if (! Cache::add($dedupeKey, 1, now()->addSeconds(10))) {
                return false;
            }
        }

        Banner::query()->whereKey($banner->id)->increment('clicks_count');

        return true;
    }

    /**
     * Ghi nhận lượt hiển thị thực tế khi banner xuất hiện trong khung nhìn.
     *
     * @param  array<int, int>  $bannerIds
     */
    public function recordImpressions(array $bannerIds, ?string $userAgent = null, string $fingerprint = ''): int
    {
        if ($this->isAutomatedBot($userAgent)) {
            return 0;
        }

        $uniqueIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => (int) $id, $bannerIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($uniqueIds === []) {
            return 0;
        }

        $eligibleIds = [];
        foreach (array_slice($uniqueIds, 0, 20) as $bannerId) {
            if ($fingerprint !== '') {
                $dedupeKey = 'banner_imp:'.$bannerId.':'.sha1($fingerprint);
                if (! Cache::add($dedupeKey, 1, now()->addSeconds(60))) {
                    continue;
                }
            }
            $eligibleIds[] = $bannerId;
        }

        if ($eligibleIds === []) {
            return 0;
        }

        return Banner::query()
            ->whereIn('id', $eligibleIds)
            ->increment('impressions_count');
    }

    /**
     * Xóa cache danh sách banner trang chủ.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget('home.active_banners');
        Cache::forget(self::COUPONS_CACHE_KEY);
        Cache::forget(self::CATEGORY_SLUGS_CACHE_KEY);
    }

    /**
     * Lưu ảnh banner tải lên vào public disk và trả về đường dẫn web.
     */
    public function storeUploadedImage(UploadedFile $file): string
    {
        $path = $file->store('banners', 'public');

        return '/storage/'.$path;
    }

    /**
     * Xóa file ảnh banner cũ nếu được lưu cục bộ trong storage/app/public/banners.
     */
    public function deleteStoredImage(?string $imageUrl): void
    {
        if (! is_string($imageUrl) || ! str_starts_with($imageUrl, '/storage/banners/')) {
            return;
        }

        $relativePath = substr($imageUrl, strlen('/storage/'));
        if ($relativePath !== '' && Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }

    /**
     * Kiểm tra URL có an toàn (đường dẫn nội bộ bắt đầu bằng "/" hoặc http/https).
     */
    public function isSafeUrl(?string $url): bool
    {
        if ($url === null) {
            return true;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return true;
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return ! preg_match('/[\x00-\x1F\x7F]/', $trimmed);
        }

        if (preg_match('/^#[A-Za-z0-9_-]+$/', $trimmed) === 1) {
            return true;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }

    private function cloneStoredImageIfLocal(?string $imageUrl): ?string
    {
        if (! is_string($imageUrl) || ! str_starts_with($imageUrl, '/storage/banners/')) {
            return $imageUrl;
        }

        $relativePath = substr($imageUrl, strlen('/storage/'));
        if ($relativePath === '' || ! Storage::disk('public')->exists($relativePath)) {
            return $imageUrl;
        }

        $ext = pathinfo($relativePath, PATHINFO_EXTENSION);
        $newPath = 'banners/'.Str::random(32).($ext !== '' ? '.'.$ext : '');
        Storage::disk('public')->copy($relativePath, $newPath);

        return '/storage/'.$newPath;
    }

    private function isAutomatedBot(?string $userAgent): bool
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return false;
        }

        return (bool) preg_match('/bot|crawler|spider|slurp|bingpreview|facebookexternalhit|whatsapp/i', $userAgent);
    }
}
