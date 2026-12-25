<?php

namespace App\Services;

use App\Http\Controllers\CatalogController;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProductFilterService
{
    /**
     * Lọc danh sách sản phẩm theo đa tiêu chí (Multi-facet filter)
     *
     * @param  array<string, mixed>  $filters
     */
    public function filter(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::with(['brand', 'category', 'images', 'variants'])
            ->where('is_active', true);

        // 1. Lọc theo từ khóa (Keyword search)
        if (! empty($filters['q'])) {
            $keyword = trim((string) $filters['q']);
            $query->where(function (Builder $q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('sku_master', 'like', "%{$keyword}%");
            });
        }

        // 2. Lọc theo danh mục (Category — hỗ trợ cả slug tiếng Anh mới và slug tiếng Việt cũ)
        if (! empty($filters['category'])) {
            $categorySlug = (string) $filters['category'];
            $category = Category::where('slug', $categorySlug)->first();

            if (! $category) {
                $legacyMap = CatalogController::LEGACY_CATEGORY_SLUGS;
                $altSlug = $legacyMap[$categorySlug] ?? (array_flip($legacyMap)[$categorySlug] ?? null);
                if ($altSlug !== null) {
                    $category = Category::where('slug', $altSlug)->first();
                }
            }

            if ($category) {
                // Bao gồm toàn bộ danh mục con/cháu nếu là danh mục cha
                $query->whereIn('category_id', $this->categoryAndDescendantIds((int) $category->id));
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif (! empty($filters['category_id'])) {
            $query->whereIn('category_id', $this->categoryAndDescendantIds((int) $filters['category_id']));
        }

        // 3. Lọc theo thương hiệu (Brands - hỗ trợ chọn nhiều hãng)
        if (! empty($filters['brands'])) {
            $rawBrandIds = is_array($filters['brands'])
                ? $filters['brands']
                : explode(',', (string) $filters['brands']);
            $brandIds = array_values(array_filter(
                array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $rawBrandIds),
                static fn (int $id): bool => $id > 0,
            ));

            if ($brandIds !== []) {
                $query->whereIn('brand_id', $brandIds);
            }
        }

        // 4. Lọc theo khoảng giá (Price Range)
        if (! empty($filters['min_price'])) {
            $minPrice = (float) $filters['min_price'];
            if ($minPrice > 0 && $minPrice < 1000) {
                $minPrice = $minPrice * 1000000;
            }
            $query->where(function (Builder $q) use ($minPrice) {
                $q->where(fn ($sub) => $sub->whereNotNull('sale_price')->where('sale_price', '>', 0)->where('sale_price', '>=', $minPrice))
                    ->orWhere(fn ($sub) => $sub->where(fn ($s) => $s->whereNull('sale_price')->orWhere('sale_price', '<=', 0))->where('base_price', '>=', $minPrice));
            });
        }

        if (! empty($filters['max_price'])) {
            $maxPrice = (float) $filters['max_price'];
            if ($maxPrice > 0 && $maxPrice < 1000) {
                $maxPrice = $maxPrice * 1000000;
            }
            $query->where(function (Builder $q) use ($maxPrice) {
                $q->where(fn ($sub) => $sub->whereNotNull('sale_price')->where('sale_price', '>', 0)->where('sale_price', '<=', $maxPrice))
                    ->orWhere(fn ($sub) => $sub->where(fn ($s) => $s->whereNull('sale_price')->orWhere('sale_price', '<=', 0))->where('base_price', '<=', $maxPrice));
            });
        }

        // 5. Lọc theo cân nặng (Weight ranges)
        if (! empty($filters['weight'])) {
            match ($filters['weight']) {
                'ultralight' => $query->where('weight_grams', '<', 1300), // Siêu nhẹ dưới 1.3kg
                'standard' => $query->whereBetween('weight_grams', [1300, 1800]), // Tiêu chuẩn 1.3 - 1.8kg
                'heavy' => $query->where('weight_grams', '>', 1800), // Máy trạm / Gaming > 1.8kg
                default => null,
            };
        }

        // 6. Lọc theo dung lượng Pin (Battery mAh)
        if (! empty($filters['battery'])) {
            match ($filters['battery']) {
                'low' => $query->where('battery_mah', '<', 4000),
                'medium' => $query->whereBetween('battery_mah', [4000, 5500]),
                'high' => $query->where('battery_mah', '>', 5500),
                default => null,
            };
        }

        // 7. Lọc theo kích thước màn hình (Screen size)
        if (! empty($filters['screen'])) {
            match ($filters['screen']) {
                'small' => $query->where('screen_size', '<', 14.0),
                'medium' => $query->whereBetween('screen_size', [14.0, 15.6]),
                'large' => $query->where('screen_size', '>', 15.6),
                default => null,
            };
        }

        // 8. Sắp xếp (Sorting)
        $sort = $filters['sort'] ?? 'newest';
        match ($sort) {
            'sale' => $query->orderByRaw('CASE WHEN sale_price IS NOT NULL AND sale_price > 0 AND base_price > 0 AND sale_price < base_price THEN ((base_price - sale_price) * 1.0 / base_price) ELSE -1 END DESC')
                ->orderByDesc('total_sold'),
            'price_asc' => $query->orderByRaw('CASE WHEN sale_price IS NOT NULL AND sale_price > 0 THEN sale_price ELSE base_price END ASC'),
            'price_desc' => $query->orderByRaw('CASE WHEN sale_price IS NOT NULL AND sale_price > 0 THEN sale_price ELSE base_price END DESC'),
            'bestseller' => $query->orderByDesc('total_sold'),
            'weight_asc' => $query->whereNotNull('weight_grams')->orderBy('weight_grams', 'asc'),
            'battery_desc' => $query->whereNotNull('battery_mah')->orderBy('battery_mah', 'desc'),
            default => $query->orderByDesc('created_at'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Tìm kiếm gợi ý Autocomplete tốc độ cao
     *
     * @return array<int, array{id: int, name: string, slug: string, sku: string, price: string, sale_price: ?string, brand: ?string, image_url: string}>
     */
    public function autocomplete(string $keyword, int $limit = 6): array
    {
        $keyword = trim($keyword);
        if (strlen($keyword) < 1) {
            return [];
        }

        return Product::with(['brand', 'images'])
            ->where('is_active', true)
            ->where(function (Builder $q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('sku_master', 'like', "%{$keyword}%");
            })
            ->limit($limit)
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'sku' => $p->sku_master,
                'price' => number_format($p->base_price, 0, ',', '.').' đ',
                'sale_price' => $p->sale_price ? number_format($p->sale_price, 0, ',', '.').' đ' : null,
                'current_price_formatted' => number_format($p->current_price, 0, ',', '.').' đ',
                'brand' => $p->brand?->name,
                'image_url' => $p->images->first()?->image_url ?? '/images/placeholder.svg',
            ])
            ->all();
    }

    /**
     * Lấy danh sách sản phẩm theo tab hiển thị trang chủ (Nổi bật, Học tập, Năng lực, Thiết kế)
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFeaturedTabsProducts(string $tab = 'featured', int $limit = 4): array
    {
        $query = Product::with(['brand', 'category', 'images', 'variants'])
            ->withCount(['approvedReviews as reviews_count'])
            ->withAvg('approvedReviews as average_rating', 'rating')
            ->where('is_active', true);

        match ($tab) {
            'study', 'office' => $query->where(fn ($q) => $q->where('category_id', 2)->orWhere('category_id', 1)),
            'creative', 'design' => $query->where(fn ($q) => $q->where('category_id', 4)->orWhere('category_id', 1)),
            'entertainment', 'gaming' => $query->where(fn ($q) => $q->whereIn('category_id', [3, 9, 10])),
            default => $query->orderBy('total_sold', 'desc'),
        };

        $products = $query->take($limit)->get();
        if ($products->isEmpty()) {
            $products = Product::with(['brand', 'category', 'images', 'variants'])
                ->withCount(['approvedReviews as reviews_count'])
                ->withAvg('approvedReviews as average_rating', 'rating')
                ->where('is_active', true)
                ->orderBy('total_sold', 'desc')
                ->take($limit)
                ->get();
        }

        $campaignPricingMap = app(CampaignPricingService::class)->resolveMapForProducts($products);

        return $products->map(static function (Product $p) use ($campaignPricingMap): array {
            $deal = $campaignPricingMap[(int) $p->id] ?? null;
            $finalPrice = $deal ? (float) $deal['final_price'] : (float) $p->current_price;
            $comparePrice = $deal ? (float) $deal['original_price'] : (float) $p->base_price;

            return [
                'id' => $p->id,
                'default_variant_id' => $p->variants->first()?->id ?? $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'sku' => $p->sku_master,
                'brand' => $p->brand?->name,
                'category' => $p->category?->name,
                'base_price' => $comparePrice,
                'sale_price' => $finalPrice < $comparePrice ? $finalPrice : ($p->sale_price ? (float) $p->sale_price : null),
                'current_price' => $finalPrice,
                'price_formatted' => number_format($finalPrice, 0, ',', '.').'đ',
                'base_price_formatted' => number_format($comparePrice, 0, ',', '.').'đ',
                'is_on_sale' => $finalPrice < $comparePrice,
                'has_campaign_deal' => $deal !== null,
                'weight_grams' => $p->weight_grams,
                'battery_mah' => $p->battery_mah,
                'screen_size' => $p->screen_size,
                'warranty_months' => $p->warranty_months,
                'average_rating' => $p->average_rating,
                'reviews_count' => $p->reviews_count,
                'image_url' => $p->images->first()?->image_url ?? '/images/placeholder.svg',
            ];
        })->all();
    }

    /**
     * Lấy danh sách facets để hiển thị trên sidebar (Thương hiệu theo ngữ cảnh danh mục, Danh mục, Khoảng giá Min/Max)
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     categories: Collection<int, Category>,
     *     total_products: int,
     *     brands: Collection<int, Brand>,
     *     price_bounds: array{min: float, max: float}
     * }
     */
    public function getFilterFacets(array $filters = []): array
    {
        $priceStats = Product::where('is_active', true)
            ->selectRaw('MIN(CASE WHEN sale_price IS NOT NULL AND sale_price > 0 THEN sale_price ELSE base_price END) as min_price')
            ->selectRaw('MAX(CASE WHEN sale_price IS NOT NULL AND sale_price > 0 THEN sale_price ELSE base_price END) as max_price')
            ->first();

        $minBound = $priceStats?->min_price !== null ? (float) $priceStats->min_price : 0.0;
        $maxBound = ($priceStats?->max_price !== null && (float) $priceStats->max_price > 0)
            ? (float) $priceStats->max_price
            : 100000000.0;

        $childrenByParent = $this->buildCategoryTreeMap();
        $activeCountsByCategory = $this->activeCountsByCategory();

        $categories = Category::where('is_visible', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->where('is_visible', true)->orderBy('sort_order')->orderBy('name')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        foreach ($categories as $category) {
            $category->setAttribute(
                'products_count',
                $this->treeActiveProductCount((int) $category->id, $childrenByParent, $activeCountsByCategory),
            );

            foreach ($category->children as $child) {
                $child->setAttribute(
                    'products_count',
                    $this->treeActiveProductCount((int) $child->id, $childrenByParent, $activeCountsByCategory),
                );
            }
        }

        $scopedCategoryIds = $this->resolveScopedCategoryIds($filters, $childrenByParent);
        $selectedBrandIds = array_map(
            'intval',
            array_filter(
                is_array($filters['brands'] ?? null)
                    ? $filters['brands']
                    : explode(',', (string) ($filters['brands'] ?? ''))
            )
        );

        $brands = Brand::where('is_visible', true)
            ->withCount(['products' => function (Builder $q) use ($scopedCategoryIds): void {
                $q->where('is_active', true);
                if ($scopedCategoryIds !== null) {
                    $q->whereIn('category_id', $scopedCategoryIds);
                }
            }])
            ->orderBy('name')
            ->get();

        if ($scopedCategoryIds !== null) {
            $brands = $brands
                ->filter(static fn (Brand $brand): bool => (int) $brand->products_count > 0 || in_array((int) $brand->id, $selectedBrandIds, true))
                ->values();
        }

        return [
            'categories' => $categories,
            'total_products' => (int) Product::where('is_active', true)->count(),
            'brands' => $brands,
            'price_bounds' => [
                'min' => $minBound,
                'max' => $maxBound,
            ],
        ];
    }

    /**
     * Xác định tập category_id (gồm danh mục con) khi người dùng đang lọc theo 1 danh mục.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<int, list<int>>  $childrenByParent
     * @return list<int>|null
     */
    private function resolveScopedCategoryIds(array $filters, array $childrenByParent): ?array
    {
        if (! empty($filters['category'])) {
            $categorySlug = (string) $filters['category'];
            $category = Category::where('slug', $categorySlug)->first(['id']);

            if (! $category) {
                $legacyMap = CatalogController::LEGACY_CATEGORY_SLUGS;
                $altSlug = $legacyMap[$categorySlug] ?? (array_flip($legacyMap)[$categorySlug] ?? null);
                if ($altSlug !== null) {
                    $category = Category::where('slug', $altSlug)->first(['id']);
                }
            }

            if ($category) {
                return $this->categoryAndDescendantIds((int) $category->id, $childrenByParent);
            }
        } elseif (! empty($filters['category_id'])) {
            return $this->categoryAndDescendantIds((int) $filters['category_id'], $childrenByParent);
        }

        return null;
    }

    /**
     * Trả về ID của danh mục hiện tại cùng toàn bộ danh mục con/cháu trực thuộc.
     *
     * @param  array<int, list<int>>|null  $childrenByParent
     * @return list<int>
     */
    public function categoryAndDescendantIds(int $categoryId, ?array $childrenByParent = null): array
    {
        $tree = $childrenByParent ?? $this->buildCategoryTreeMap();
        $queue = [$categoryId];
        $visited = [];
        $collected = [];

        while ($queue !== []) {
            $currentId = array_shift($queue);

            if (isset($visited[$currentId])) {
                continue;
            }

            $visited[$currentId] = true;
            $collected[] = $currentId;

            foreach ($tree[$currentId] ?? [] as $childId) {
                if (! isset($visited[$childId])) {
                    $queue[] = $childId;
                }
            }
        }

        return $collected;
    }

    /**
     * Đếm tổng sản phẩm đang bán (kể cả danh mục con) theo từng slug danh mục.
     *
     * @param  list<string>  $slugs
     * @return array<string, int>
     */
    public function countActiveProductsBySlugs(array $slugs): array
    {
        if ($slugs === []) {
            return [];
        }

        $childrenByParent = $this->buildCategoryTreeMap();
        $activeCountsByCategory = $this->activeCountsByCategory();
        $categoryIdsBySlug = Category::query()
            ->whereIn('slug', $slugs)
            ->pluck('id', 'slug');

        $counts = [];

        foreach ($slugs as $slug) {
            $categoryId = $categoryIdsBySlug->get($slug);
            $counts[$slug] = $categoryId !== null
                ? $this->treeActiveProductCount((int) $categoryId, $childrenByParent, $activeCountsByCategory)
                : 0;
        }

        return $counts;
    }

    /**
     * @return array<int, list<int>>
     */
    private function buildCategoryTreeMap(): array
    {
        $tree = [];

        $rows = Category::query()
            ->select(['id', 'parent_id'])
            ->get();

        foreach ($rows as $row) {
            if ($row->parent_id === null) {
                continue;
            }

            $parentId = (int) $row->parent_id;
            $tree[$parentId][] = (int) $row->id;
        }

        return $tree;
    }

    /**
     * @return Collection<int|string, int|string>
     */
    private function activeCountsByCategory(): Collection
    {
        return Product::query()
            ->where('is_active', true)
            ->whereNotNull('category_id')
            ->selectRaw('category_id, COUNT(*) as aggregate')
            ->groupBy('category_id')
            ->pluck('aggregate', 'category_id');
    }

    /**
     * @param  array<int, list<int>>  $childrenByParent
     * @param  Collection<int|string, int|string>  $activeCountsByCategory
     */
    private function treeActiveProductCount(int $categoryId, array $childrenByParent, Collection $activeCountsByCategory): int
    {
        $total = 0;

        foreach ($this->categoryAndDescendantIds($categoryId, $childrenByParent) as $id) {
            $total += (int) ($activeCountsByCategory[$id] ?? 0);
        }

        return $total;
    }
}
