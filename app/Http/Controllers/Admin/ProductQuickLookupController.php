<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductQuickLookupController extends Controller
{
    /**
     * Giao diện tra cứu nhanh sản phẩm dành cho CSKH & Nhân viên bán hàng.
     */
    public function index(Request $request): View
    {
        $products = $this->buildLookupQuery($request)->limit(20)->get();
        $selectedId = $request->integer('selected');
        $selectedIsInResults = $selectedId > 0
            && $products->contains(fn (Product $product): bool => (int) $product->id === $selectedId);

        $selectedProduct = $selectedIsInResults
            ? $this->loadDetailProduct($selectedId)
            : ($products->first() ? $this->loadDetailProduct((int) $products->first()->id) : null);

        return view('admin.quick-lookup.index', [
            'products' => $products->map(fn (Product $product): array => $this->serializeSummary($product))->values(),
            'selectedDetail' => $selectedProduct ? $this->serializeDetail($selectedProduct) : null,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
            'totalMatching' => $this->buildLookupQuery($request)->count(),
            'filters' => [
                'q' => (string) $request->query('q', ''),
                'category_id' => $request->query('category_id', ''),
                'brand_id' => $request->query('brand_id', ''),
                'stock' => (string) $request->query('stock', 'all'),
            ],
        ]);
    }

    /**
     * API tìm kiếm sản phẩm tức thì cho khung tra cứu nhanh CSKH.
     */
    public function search(Request $request): JsonResponse
    {
        $baseQuery = $this->buildLookupQuery($request);
        $total = (clone $baseQuery)->count();
        $items = $baseQuery->limit(20)->get()->map(
            fn (Product $product): array => $this->serializeSummary($product)
        )->values();

        return response()->json([
            'success' => true,
            'total' => $total,
            'products' => $items,
        ]);
    }

    /**
     * API lấy đầy đủ thông số, tồn kho biến thể và tóm tắt gửi khách cho 1 sản phẩm.
     */
    public function show(Product $product): JsonResponse
    {
        $detailed = $this->loadDetailProduct((int) $product->id);
        abort_if($detailed === null, 404);

        return response()->json([
            'success' => true,
            'product' => $this->serializeDetail($detailed),
        ]);
    }

    /**
     * Tạo query dùng chung cho trang HTML và endpoint AJAX tra cứu nhanh.
     *
     * @return Builder<Product>
     */
    private function buildLookupQuery(Request $request): Builder
    {
        $keyword = trim((string) $request->query('q', ''));
        $categoryId = $request->integer('category_id');
        $brandId = $request->integer('brand_id');
        $stock = (string) $request->query('stock', 'all');

        $query = Product::query()
            ->with(['brand', 'category', 'images.product', 'images.variant', 'variants'])
            ->withCount(['reviews as approved_reviews_count' => fn (Builder $q) => $q->where('status', 'approved')])
            ->withAvg(['reviews as approved_reviews_avg' => fn (Builder $q) => $q->where('status', 'approved')], 'rating');

        if ($keyword !== '') {
            $query->where(function (Builder $q) use ($keyword): void {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('sku_master', 'like', "%{$keyword}%")
                    ->orWhere('slug', 'like', "%{$keyword}%")
                    ->orWhereHas('brand', fn (Builder $b) => $b->where('name', 'like', "%{$keyword}%"))
                    ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', "%{$keyword}%"))
                    ->orWhereHas('variants', fn (Builder $v) => $v->where('sku', 'like', "%{$keyword}%")->orWhere('color_name', 'like', "%{$keyword}%"));
            });
        }

        if ($categoryId > 0) {
            $childIds = Category::query()->where('parent_id', $categoryId)->pluck('id')->push($categoryId);
            $query->whereIn('category_id', $childIds);
        }

        if ($brandId > 0) {
            $query->where('brand_id', $brandId);
        }

        if ($stock === 'in_stock') {
            $query->whereHas('variants', fn (Builder $v) => $v->where('stock_quantity', '>', 0));
        } elseif ($stock === 'low_stock') {
            $query->whereHas('variants', fn (Builder $v) => $v->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'low_stock_threshold'));
        } elseif ($stock === 'out_of_stock') {
            $query->whereDoesntHave('variants', fn (Builder $v) => $v->where('stock_quantity', '>', 0));
        }

        return $query->orderByDesc('is_active')->orderByDesc('total_sold')->orderBy('id');
    }

    private function loadDetailProduct(int $productId): ?Product
    {
        return Product::query()
            ->with([
                'brand',
                'category',
                'images.product',
                'images.variant',
                'variants',
                'productSpecifications.specification.group',
            ])
            ->withCount(['reviews as approved_reviews_count' => fn (Builder $q) => $q->where('status', 'approved')])
            ->withAvg(['reviews as approved_reviews_avg' => fn (Builder $q) => $q->where('status', 'approved')], 'rating')
            ->find($productId);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSummary(Product $product): array
    {
        $totalStock = (int) $product->variants->sum('stock_quantity');
        $lowThreshold = (int) ($product->variants->max('low_stock_threshold') ?? 5);

        return [
            'id' => (int) $product->id,
            'name' => (string) $product->name,
            'slug' => (string) $product->slug,
            'sku_master' => (string) $product->sku_master,
            'brand' => $product->brand?->name ?? 'Chưa gán hãng',
            'category' => $product->category?->name ?? 'Chưa phân loại',
            'image_url' => $product->images->first()?->image_url ?? '/images/placeholder.svg',
            'current_price_formatted' => $this->formatVnd($product->current_price),
            'base_price_formatted' => $this->formatVnd((float) $product->base_price),
            'is_on_sale' => (bool) $product->is_on_sale,
            'is_active' => (bool) $product->is_active,
            'warranty_months' => (int) $product->warranty_months,
            'total_stock' => $totalStock,
            'stock_badge' => $totalStock <= 0 ? 'out_of_stock' : ($totalStock <= $lowThreshold ? 'low_stock' : 'in_stock'),
            'variants_count' => $product->variants->count(),
            'total_sold' => (int) $product->total_sold,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeDetail(Product $product): array
    {
        $summary = $this->serializeSummary($product);
        $discountPercent = ($product->is_on_sale && (float) $product->base_price > 0)
            ? (int) round((((float) $product->base_price - $product->current_price) / (float) $product->base_price) * 100)
            : 0;

        $variants = $product->variants->map(function (ProductVariant $variant): array {
            $qty = (int) $variant->stock_quantity;
            $threshold = (int) $variant->low_stock_threshold;
            $status = $qty <= 0 ? 'out_of_stock' : ($qty <= $threshold ? 'low_stock' : 'in_stock');

            $optionParts = array_filter([
                $variant->color_name,
                $variant->ram,
                $variant->storage,
            ], fn (?string $part): bool => is_string($part) && $part !== '');

            return [
                'id' => (int) $variant->id,
                'sku' => (string) $variant->sku,
                'label' => $optionParts !== [] ? implode(' · ', $optionParts) : 'Phiên bản tiêu chuẩn',
                'color_name' => $variant->color_name,
                'color_hex' => $variant->color_hex,
                'ram' => $variant->ram,
                'storage' => $variant->storage,
                'price_formatted' => $this->formatVnd($variant->current_price),
                'base_price_formatted' => $this->formatVnd((float) $variant->price),
                'is_on_sale' => $variant->sale_price !== null && (float) $variant->sale_price < (float) $variant->price,
                'stock_quantity' => $qty,
                'low_stock_threshold' => $threshold,
                'is_active' => (bool) $variant->is_active,
                'stock_status' => $status,
            ];
        })->values()->all();

        $specGroups = $product->productSpecifications
            ->groupBy(fn ($spec): string => $spec->specification?->group?->name ?? 'Thông số chung')
            ->map(function ($items, string $groupName): array {
                return [
                    'group' => $groupName,
                    'items' => $items->map(function ($spec): array {
                        $unit = $spec->specification?->unit;

                        return [
                            'name' => $spec->specification?->name ?? 'Thông số',
                            'value' => trim((string) $spec->value_text.($unit ? " {$unit}" : '')),
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();

        $batteryParts = array_filter([
            $product->battery_mah ? number_format($product->battery_mah, 0, ',', '.').' mAh' : null,
            $product->battery_wh ? rtrim(rtrim(number_format((float) $product->battery_wh, 2, '.', ''), '0'), '.').' Wh' : null,
        ]);

        $weightLabel = null;
        if ($product->weight_grams) {
            $weightLabel = $product->weight_grams >= 1000
                ? number_format($product->weight_grams / 1000, 2).' kg ('.$product->weight_grams.'g)'
                : $product->weight_grams.' g';
        }

        $screenLabel = $product->screen_size
            ? rtrim(rtrim(number_format((float) $product->screen_size, 2, '.', ''), '0'), '.').' inch'
            : null;

        $publicUrl = route('products.show', $product->slug);
        $inStockLabels = collect($variants)
            ->filter(fn (array $v): bool => $v['is_active'] && $v['stock_quantity'] > 0)
            ->map(fn (array $v): string => "  • {$v['label']} ({$v['sku']}): {$v['price_formatted']} — Còn {$v['stock_quantity']}")
            ->all();

        $copyLines = [
            "[D&D.] {$product->name} (SKU: {$product->sku_master})",
            "- Giá bán: {$summary['current_price_formatted']}".($discountPercent > 0 ? " (Giá gốc {$summary['base_price_formatted']}, tiết kiệm {$discountPercent}%)" : ''),
            "- Bảo hành: {$product->warranty_months} tháng chính hãng",
            $inStockLabels !== [] ? "- Phiên bản đang còn hàng:\n".implode("\n", $inStockLabels) : '- Tình trạng kho: Hiện đang tạm hết hàng',
            "- Xem chi tiết: {$publicUrl}",
        ];

        $canManageProducts = auth()->user()?->hasPermission('manage_products') ?? false;

        return array_merge($summary, [
            'discount_percent' => $discountPercent,
            'public_url' => $publicUrl,
            'admin_edit_url' => $canManageProducts ? route('admin.products.edit', $product) : null,
            'weight_label' => $weightLabel,
            'battery_label' => $batteryParts !== [] ? implode(' / ', $batteryParts) : null,
            'screen_label' => $screenLabel,
            'reviews_count' => (int) ($product->approved_reviews_count ?? 0),
            'reviews_avg' => $product->approved_reviews_avg !== null ? round((float) $product->approved_reviews_avg, 1) : null,
            'ai_summary' => is_array($product->ai_summary) ? $product->ai_summary : null,
            'description_excerpt' => Str::limit(trim(strip_tags((string) $product->description)), 420),
            'variants' => $variants,
            'spec_groups' => $specGroups,
            'copy_text' => implode("\n", $copyLines),
        ]);
    }

    private function formatVnd(float $amount): string
    {
        return number_format($amount, 0, ',', '.').'₫';
    }
}
