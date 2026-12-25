<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Wishlist;
use App\Services\CampaignPricingService;
use App\Services\CustomerCollectionService;
use App\Services\ProductFilterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    /**
     * Ánh xạ slug danh mục tiếng Việt cũ sang slug tiếng Anh chuẩn để redirect 301 tương thích ngược.
     *
     * @var array<string, string>
     */
    public const LEGACY_CATEGORY_SLUGS = [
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

    public function __construct(
        protected ProductFilterService $filterService,
        protected CustomerCollectionService $collectionService
    ) {}

    /**
     * Trang chủ cửa hàng (Home)
     */
    public function home(): View
    {
        $featuredProducts = $this->filterService->getFeaturedTabsProducts('featured', 4);
        $facets = $this->filterService->getFilterFacets();
        $cardCounts = $this->filterService->countActiveProductsBySlugs([
            'laptop',
            'smartphones',
            'tablets',
            'workstation-laptops',
            'audio',
            'accessories',
        ]);

        $categoryCards = [
            [
                'name' => 'Máy tính xách tay',
                'slug' => 'laptop',
                'icon' => 'fa-solid fa-laptop',
                'count' => $cardCounts['laptop'] ?? 0,
            ],
            [
                'name' => 'Điện thoại',
                'slug' => 'smartphones',
                'icon' => 'fa-solid fa-mobile-screen-button',
                'count' => $cardCounts['smartphones'] ?? 0,
            ],
            [
                'name' => 'Máy tính bảng',
                'slug' => 'tablets',
                'icon' => 'fa-solid fa-tablet-screen-button',
                'count' => $cardCounts['tablets'] ?? 0,
            ],
            [
                'name' => 'Màn hình & Trạm',
                'slug' => 'workstation-laptops',
                'icon' => 'fa-solid fa-desktop',
                'count' => $cardCounts['workstation-laptops'] ?? 0,
            ],
            [
                'name' => 'Âm thanh',
                'slug' => 'audio',
                'icon' => 'fa-solid fa-headphones',
                'count' => $cardCounts['audio'] ?? 0,
            ],
            [
                'name' => 'Phụ kiện',
                'slug' => 'accessories',
                'icon' => 'fa-solid fa-keyboard',
                'count' => $cardCounts['accessories'] ?? 0,
            ],
        ];

        return view('client.home', [
            'featuredProducts' => $featuredProducts,
            'categoryCards' => $categoryCards,
            'categories' => $facets['categories'],
        ]);
    }

    /**
     * API tải sản phẩm theo tab trên trang chủ (Nổi bật, Học tập, Năng lực, Thiết kế)
     */
    public function apiFeaturedTabs(Request $request): JsonResponse
    {
        $tab = (string) $request->query('tab', 'featured');
        $products = $this->filterService->getFeaturedTabsProducts($tab, 4);

        return response()->json([
            'success' => true,
            'tab' => $tab,
            'products' => $products,
        ]);
    }

    /**
     * Trang Cửa Hàng / Danh Mục Sản Phẩm (Shop/Catalog)
     */
    public function index(Request $request): View|RedirectResponse
    {
        // 1. RÀNG BUỘC BẢO MẬT PHÂN TRANG (page phải là số nguyên dương >= 1)
        if ($request->has('page')) {
            $rawPage = (string) $request->query('page');
            if (! ctype_digit($rawPage) || (int) $rawPage < 1) {
                abort(404, 'Tham số phân trang không hợp lệ: Số trang phải là số nguyên dương lớn hơn hoặc bằng 1.');
            }
        }

        // 2. RÀNG BUỘC BẢO MẬT DANH MỤC (Phải hợp lệ và tồn tại trong CSDL)
        $resolvedCategorySlug = null;
        if ($request->filled('category')) {
            $catSlug = (string) $request->query('category');
            if (! preg_match('/^[a-zA-Z0-9\-_]+$/', $catSlug)) {
                abort(400, 'Tham số danh mục chứa ký tự không hợp lệ.');
            }

            if (isset(self::LEGACY_CATEGORY_SLUGS[$catSlug])) {
                $canonicalSlug = self::LEGACY_CATEGORY_SLUGS[$catSlug];
                if (Category::where('slug', $canonicalSlug)->exists()) {
                    return redirect()->route(
                        'shop.index',
                        array_merge($request->query(), ['category' => $canonicalSlug]),
                        301
                    );
                }
            }

            if (Category::where('slug', $catSlug)->exists()) {
                $resolvedCategorySlug = $catSlug;
            } else {
                $englishToLegacy = array_flip(self::LEGACY_CATEGORY_SLUGS);
                $legacySlug = $englishToLegacy[$catSlug] ?? null;

                if ($legacySlug !== null && Category::where('slug', $legacySlug)->exists()) {
                    $resolvedCategorySlug = $legacySlug;
                } else {
                    abort(404, 'Danh mục thiết bị "'.e($catSlug).'" không tồn tại trong hệ thống.');
                }
            }
        }

        // 3. RÀNG BUỘC BẢO MẬT KHOẢNG GIÁ (Không được âm và min <= max)
        if ($request->filled('min_price')) {
            $minPrice = $request->query('min_price');
            if (! is_numeric($minPrice) || (float) $minPrice < 0) {
                abort(400, 'Giá tối thiểu không hợp lệ (phải là số >= 0).');
            }
        }

        if ($request->filled('max_price')) {
            $maxPrice = $request->query('max_price');
            if (! is_numeric($maxPrice) || (float) $maxPrice < 0) {
                abort(400, 'Giá tối đa không hợp lệ (phải là số >= 0).');
            }
        }

        if ($request->filled('min_price') && $request->filled('max_price')) {
            $normMin = (float) $request->query('min_price');
            $normMax = (float) $request->query('max_price');
            $normMin = $normMin < 1000 ? $normMin * 1000000 : $normMin;
            $normMax = $normMax < 1000 ? $normMax * 1000000 : $normMax;
            if ($normMin > $normMax) {
                abort(400, 'Khoảng giá không hợp lệ: Giá tối thiểu không được lớn hơn giá tối đa.');
            }
        }

        // 4. RÀNG BUỘC TIÊU CHÍ SẮP XẾP (Whitelist)
        if ($request->filled('sort')) {
            $allowedSorts = ['newest', 'sale', 'price_asc', 'price_desc', 'bestseller', 'weight_asc', 'battery_desc'];
            if (! in_array($request->query('sort'), $allowedSorts, true)) {
                abort(400, 'Tiêu chí sắp xếp không hợp lệ.');
            }
        }

        // 5. RÀNG BUỘC TỪ KHÓA TÌM KIẾM (Độ dài & XSS)
        if ($request->filled('q')) {
            $rawQ = (string) $request->query('q');
            if (mb_strlen($rawQ) > 100) {
                abort(400, 'Từ khóa tìm kiếm quá dài (tối đa 100 ký tự).');
            }
        }

        $filters = $request->only([
            'q', 'category', 'category_id', 'brands',
            'min_price', 'max_price', 'weight', 'battery', 'screen', 'sort',
        ]);

        if ($resolvedCategorySlug !== null) {
            $filters['category'] = $resolvedCategorySlug;
        }

        $products = $this->filterService->filter($filters, 12);

        // 6. RÀNG BUỘC SỐ TRANG VƯỢT QUÁ TỔNG SỐ TRANG HIỆN CÓ
        if ($request->has('page')) {
            $requestedPage = (int) $request->query('page');
            if ($products->total() > 0 && $requestedPage > $products->lastPage()) {
                abort(404, 'Trang không tồn tại. Danh mục này chỉ có tối đa '.$products->lastPage().' trang.');
            }
        }

        $facets = $this->filterService->getFilterFacets($filters);
        $campaignPricingMap = app(CampaignPricingService::class)->resolveMapForProducts($products->getCollection());

        return view('client.shop.index', [
            'products' => $products,
            'campaignPricingMap' => $campaignPricingMap,
            'categories' => $facets['categories'],
            'totalProductsCount' => $facets['total_products'],
            'brands' => $facets['brands'],
            'priceBounds' => $facets['price_bounds'],
            'currentFilters' => $filters,
        ]);
    }

    /**
     * API Tìm kiếm Autocomplete nhanh
     */
    public function autocomplete(Request $request): JsonResponse
    {
        $keyword = (string) $request->query('q', '');
        $results = $this->filterService->autocomplete($keyword, 6);

        return response()->json([
            'success' => true,
            'results' => $results,
        ]);
    }

    /**
     * API Lọc sản phẩm trả về JSON (Dành cho AJAX filter)
     */
    public function filterJson(Request $request): JsonResponse
    {
        if ($request->has('page')) {
            $rawPage = (string) $request->query('page');
            if (! ctype_digit($rawPage) || (int) $rawPage < 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tham số phân trang không hợp lệ (page phải là số nguyên dương >= 1).',
                ], 400);
            }
        }

        $filters = $request->only([
            'q', 'category', 'category_id', 'brands',
            'min_price', 'max_price', 'weight', 'battery', 'screen', 'sort',
        ]);

        if ($resolvedCategorySlug !== null) {
            $filters['category'] = $resolvedCategorySlug;
        }

        $products = $this->filterService->filter($filters, 12);

        return response()->json([
            'success' => true,
            'total' => $products->total(),
            'current_page' => $products->currentPage(),
            'last_page' => $products->lastPage(),
            'items' => $products->items(),
        ]);
    }

    /**
     * API Bật / Tắt yêu thích sản phẩm (Wishlist - Bắt buộc đăng nhập)
     */
    public function toggleWishlist(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'success' => false,
                'requires_auth' => true,
                'message' => 'Vui lòng đăng nhập để thêm sản phẩm vào danh sách yêu thích.',
                'redirect' => route('login'),
            ], 401);
        }

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        $result = $this->collectionService->toggleWishlist($user, (int) $validated['product_id']);

        return response()->json([
            'success' => true,
            'is_favorited' => $result['is_favorited'],
            'count' => $result['count'],
            'wishlist_ids' => $result['wishlist_ids'],
            'message' => $result['is_favorited'] ? 'Đã thêm vào danh sách yêu thích.' : 'Đã xóa khỏi danh sách yêu thích.',
        ]);
    }

    /**
     * API Lấy danh sách sản phẩm yêu thích (Wishlist)
     */
    public function getWishlist(Request $request): JsonResponse
    {
        $items = $this->collectionService->getWishlistItems($request);

        return response()->json([
            'success' => true,
            'authenticated' => $request->user() !== null,
            'items' => $items,
            'count' => count($items),
        ]);
    }

    /**
     * API Lưu vết sản phẩm vừa xem (Recently Viewed)
     */
    public function recordRecentlyViewed(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'session_id' => ['nullable', 'string'],
        ]);

        $this->collectionService->recordRecentlyViewed(
            $request,
            (int) $validated['product_id'],
            $validated['session_id'] ?? null
        );

        return response()->json(['success' => true]);
    }

    /**
     * API Lấy danh sách sản phẩm vừa xem gần đây
     */
    public function getRecentlyViewed(Request $request): JsonResponse
    {
        $items = $this->collectionService->getRecentlyViewedItems($request);

        return response()->json([
            'success' => true,
            'items' => $items,
            'count' => count($items),
        ]);
    }
}
