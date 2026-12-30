<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\UsedDeviceUnit;
use App\Models\UserAddress;
use App\Services\CampaignPricingService;
use App\Services\CustomerCollectionService;
use App\Services\LoyaltyPointCalculator;
use App\Services\LoyaltySettings;
use App\Services\OrderLoyaltyService;
use App\Services\PreorderService;
use App\Services\ProductFilterService;
use App\Services\ProductPromotionService;
use App\Services\WarrantyPolicyResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        protected CustomerCollectionService $collectionService,
        private readonly LoyaltyPointCalculator $loyaltyPointCalculator,
        private readonly OrderLoyaltyService $orderLoyaltyService,
        private readonly LoyaltySettings $loyaltySettings,
        private readonly CampaignPricingService $campaignPricingService,
    ) {}

    /**
     * Display a listing of products with filters.
     */
    public function index(Request $request): View
    {
        $query = Product::query()
            ->where('is_active', true)
            ->with(['brand', 'category', 'images', 'variants']);

        // Category filter
        if ($categorySlug = $request->query('category')) {
            $category = Category::where('slug', $categorySlug)->first();
            if ($category) {
                $categoryIds = app(ProductFilterService::class)->categoryAndDescendantIds((int) $category->id);
                $query->whereIn('category_id', $categoryIds);
            }
        }

        // Brand filter
        if ($brandSlug = $request->query('brand')) {
            $query->whereHas('brand', function ($q) use ($brandSlug) {
                $q->where('slug', $brandSlug);
            });
        }

        // Search keyword
        if ($keyword = $request->query('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('sku_master', 'like', "%{$keyword}%");
            });
        }

        // Sorting
        $sort = $request->query('sort', 'latest');
        match ($sort) {
            'price_asc' => $query->orderBy('sale_price', 'asc'),
            'price_desc' => $query->orderBy('sale_price', 'desc'),
            'popular' => $query->orderBy('total_sold', 'desc'),
            default => $query->orderBy('id', 'desc'),
        };

        $products = $query->paginate(16)->withQueryString();
        $campaignPricingMap = $this->campaignPricingService->resolveMapForProducts($products->getCollection());

        $categories = Category::whereNull('parent_id')
            ->with('children')
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->get();

        $brands = Brand::where('is_visible', true)
            ->orderBy('name')
            ->get();

        $currentCategory = $categorySlug ? Category::where('slug', $categorySlug)->first() : null;
        $currentBrand = $brandSlug ? Brand::where('slug', $brandSlug)->first() : null;

        return view('products.index', compact(
            'products',
            'campaignPricingMap',
            'categories',
            'brands',
            'currentCategory',
            'currentBrand',
            'sort'
        ));
    }

    /**
     * Display the specified product detail page.
     */
    public function show(Request $request, string $slug, WarrantyPolicyResolver $policyResolver): View
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with([
                'brand',
                'category.parent',
                'variants' => fn ($q) => $q->where('is_active', true)->with([
                    'branchInventories' => fn ($bq) => $bq->where('stock_quantity', '>', 0)
                        ->whereHas('branch', fn ($br) => $br->where('is_active', true))
                        ->with('branch'),
                ]),
                'images' => fn ($q) => $q->orderBy('sort_order'),
                'specifications.specification.group',
            ])
            ->firstOrFail();
        $warrantyPolicy = $policyResolver->forProduct($product);

        $this->collectionService->recordRecentlyViewed($request, $product->id);

        // Group specifications by group name
        $specificationsByGroup = $product->specifications
            ->groupBy(function ($prodSpec) {
                return $prodSpec->specification?->group?->name ?? 'Thông số chung';
            });

        // Related products in the same category
        $relatedProducts = Product::query()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->with(['brand', 'images'])
            ->limit(4)
            ->get();

        $variantIdsWithImages = $product->images
            ->pluck('variant_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->all();

        $requestedVariantId = $request->integer('variant');
        $requestedVariant = $requestedVariantId > 0
            ? $product->variants->firstWhere('id', $requestedVariantId)
            : null;

        $initialVariant = $requestedVariant
            ?? $product->variants->first(
                fn ($v): bool => filled($v->color_name) && in_array((int) $v->id, $variantIdsWithImages, true)
            )
            ?? $product->variants->first(fn ($v): bool => in_array((int) $v->id, $variantIdsWithImages, true))
            ?? $product->variants->first(fn ($v): bool => filled($v->color_name) || filled($v->ram) || filled($v->storage))
            ?? $product->variants->first();

        $activeCampaignItem = $this->campaignPricingService->activeCampaignProductForProduct((int) $product->id);
        $activeCampaignDeal = null;
        if ($activeCampaignItem !== null) {
            $productDeal = $this->campaignPricingService->resolveForProduct($product, $activeCampaignItem, false);
            if ($productDeal['has_campaign_deal']) {
                $activeCampaignDeal = $productDeal;
                $product->base_price = number_format($productDeal['original_price'], 2, '.', '');
                $product->sale_price = number_format($productDeal['final_price'], 2, '.', '');

                foreach ($product->variants as $variant) {
                    $variantDeal = $this->campaignPricingService->resolveForVariant($variant, $activeCampaignItem, false);
                    if ($variantDeal['has_campaign_deal']) {
                        $variant->price = number_format($variantDeal['original_price'], 2, '.', '');
                        $variant->sale_price = number_format($variantDeal['final_price'], 2, '.', '');
                    }
                }
            }
        }

        $initialPriceVnd = (int) round((float) ($initialVariant?->currentPrice() ?? $product->sale_price ?? $product->base_price));
        $loyaltyMultiplierBasisPoints = $this->orderLoyaltyService->multiplierFor($request->user());
        $loyaltyRules = $this->loyaltySettings->all();
        $estimatedLoyaltyPoints = $this->loyaltyPointCalculator->earnedPoints(
            $initialPriceVnd,
            $loyaltyMultiplierBasisPoints,
            $loyaltyRules['vnd_per_point'],
        );

        $likeNewUnitsQuery = UsedDeviceUnit::query()
            ->availableForSale()
            ->where('product_id', $product->id);
        $likeNewUnitsCount = (clone $likeNewUnitsQuery)->count();
        $likeNewMinPrice = $likeNewUnitsCount > 0 ? (float) (clone $likeNewUnitsQuery)->min('selling_price') : null;

        $promotionService = app(ProductPromotionService::class);
        $productBundles = $promotionService->bundlesForProduct($product);
        $productGifts = $promotionService->giftsForProduct($product);

        $preorderPhase = $product->preorderPhase();
        $preorderService = app(PreorderService::class);
        $activePriorityPreorder = $preorderPhase === 'priority_window'
            ? $preorderService->findActivePriorityPreorder($product, $request->user(), $request)
            : null;
        $preorderBranches = $preorderPhase === 'open'
            ? Branch::query()->active()->orderByDesc('is_default')->orderBy('name')->get()
            : collect();
        $preorderUserAddresses = ($preorderPhase === 'open' && $request->user() !== null)
            ? UserAddress::query()
                ->where('user_id', $request->user()->getKey())
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->get()
            : collect();
        $preorderDefaultAddress = $preorderUserAddresses->firstWhere('is_default', true)
            ?? $preorderUserAddresses->first();
        $preorderReservedQty = $product->is_preorder_enabled ? $product->preorderReservedQuantity() : 0;
        $preorderRemainingSlots = $product->is_preorder_enabled ? $product->preorderRemainingSlots() : null;

        $productQuestions = $product->publishedQuestions()
            ->with(['user:id,name', 'answeredBy:id,name'])
            ->get();

        return view('products.show', compact(
            'product',
            'warrantyPolicy',
            'initialVariant',
            'specificationsByGroup',
            'relatedProducts',
            'estimatedLoyaltyPoints',
            'loyaltyMultiplierBasisPoints',
            'loyaltyRules',
            'likeNewUnitsCount',
            'likeNewMinPrice',
            'activeCampaignDeal',
            'productBundles',
            'productGifts',
            'preorderPhase',
            'activePriorityPreorder',
            'preorderBranches',
            'preorderUserAddresses',
            'preorderDefaultAddress',
            'preorderReservedQty',
            'preorderRemainingSlots',
            'productQuestions',
        ));
    }
}
