<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductDataHealthController extends Controller
{
    public function index(): View
    {
        $brands = Brand::query()
            ->orderBy('name')
            ->get(['id', 'name', 'is_visible']);
        $possibleBrandTypos = $this->possibleBrandTypos($brands);
        $possibleTypoBrandIds = array_keys($possibleBrandTypos);

        $productsQuery = Product::query()
            ->where(function (Builder $query) use ($possibleTypoBrandIds): void {
                $query->whereNull('brand_id')
                    ->orWhere(function (Builder $query): void {
                        $query->whereNotNull('brand_id')
                            ->whereDoesntHave('brand');
                    })
                    ->orWhereHas('brand', static fn (Builder $brandQuery): Builder => $brandQuery
                        ->where('is_visible', false)
                        ->orWhereRaw("TRIM(name) = ''"))
                    ->orWhere(function (Builder $query): void {
                        $query->whereNotNull('sale_price')
                            ->whereColumn('sale_price', '>', 'base_price');
                    })
                    ->orWhereHas('variants', static fn (Builder $variantQuery): Builder => $variantQuery
                        ->whereNotNull('sale_price')
                        ->whereColumn('sale_price', '>', 'price'))
                    ->orWhereDoesntHave('images')
                    ->orWhereIn('brand_id', $possibleTypoBrandIds);
            });

        $warningCounts = [
            'missing_brand' => Product::query()->whereNull('brand_id')->count(),
            'unknown_brand' => Product::query()
                ->whereNotNull('brand_id')
                ->whereDoesntHave('brand')
                ->count(),
            'hidden_brand' => Product::query()
                ->whereHas('brand', static fn (Builder $query): Builder => $query->where('is_visible', false))
                ->count(),
            'invalid_brand_name' => Product::query()
                ->whereHas('brand', static fn (Builder $query): Builder => $query->whereRaw("TRIM(name) = ''"))
                ->count(),
            'possible_brand_typo' => $possibleTypoBrandIds === []
                ? 0
                : Product::query()->whereIn('brand_id', $possibleTypoBrandIds)->count(),
            'product_price' => Product::query()
                ->whereNotNull('sale_price')
                ->whereColumn('sale_price', '>', 'base_price')
                ->count(),
            'variant_price' => Product::query()
                ->whereHas('variants', static fn (Builder $query): Builder => $query
                    ->whereNotNull('sale_price')
                    ->whereColumn('sale_price', '>', 'price'))
                ->count(),
            'missing_image' => Product::query()->doesntHave('images')->count(),
        ];

        $products = $productsQuery
            ->with(['brand', 'category', 'images', 'variants'])
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $products->getCollection()->transform(function (Product $product) use ($possibleBrandTypos): Product {
            $issues = [];

            if ($product->brand_id === null) {
                $issues[] = 'Thiếu thương hiệu.';
            } elseif ($product->brand === null) {
                $issues[] = 'Thương hiệu không tồn tại trong danh mục.';
            } elseif (! $product->brand->is_visible) {
                $issues[] = 'Thương hiệu đang ẩn khỏi danh sách hiển thị.';
            }

            if ($product->brand !== null && trim($product->brand->name) === '') {
                $issues[] = 'Thương hiệu chưa có tên hợp lệ.';
            }

            if (isset($possibleBrandTypos[$product->brand_id])) {
                $issues[] = 'Tên thương hiệu gần giống "'.$possibleBrandTypos[$product->brand_id].'"; hãy kiểm tra chính tả.';
            }

            if ($product->sale_price !== null && (float) $product->sale_price > (float) $product->base_price) {
                $issues[] = 'Giá khuyến mãi sản phẩm cao hơn giá niêm yết.';
            }

            foreach ($product->variants as $variant) {
                if ($variant->sale_price !== null && (float) $variant->sale_price > (float) $variant->price) {
                    $issues[] = "Giá khuyến mãi biến thể {$variant->sku} cao hơn giá niêm yết.";
                }
            }

            if ($product->images->isEmpty()) {
                $issues[] = 'Chưa có ảnh sản phẩm được gắn.';
            }

            $product->setAttribute('data_health_issues', $issues);

            return $product;
        });

        return view('admin.products.data-health', [
            'products' => $products,
            'warningCounts' => $warningCounts,
        ]);
    }

    /**
     * @param  Collection<int, Brand>  $brands
     * @return array<int, string>
     */
    private function possibleBrandTypos(Collection $brands): array
    {
        $normalizedNames = $brands->mapWithKeys(
            static fn (Brand $brand): array => [$brand->id => Str::slug($brand->name)],
        );
        $matches = [];

        foreach ($brands as $brand) {
            $name = $normalizedNames->get($brand->id, '');
            if (strlen($name) < 5) {
                continue;
            }

            $maxDistance = strlen($name) >= 8 ? 2 : 1;
            $closestMatch = null;
            $closestDistance = PHP_INT_MAX;

            foreach ($brands as $candidate) {
                if ($candidate->is($brand)) {
                    continue;
                }

                $candidateName = $normalizedNames->get($candidate->id, '');
                if (strlen($candidateName) < 5) {
                    continue;
                }

                $distance = levenshtein($name, $candidateName);
                if ($distance > 0 && $distance <= $maxDistance && $distance < $closestDistance) {
                    $closestMatch = $candidate->name;
                    $closestDistance = $distance;
                }
            }

            if ($closestMatch !== null) {
                $matches[$brand->id] = $closestMatch;
            }
        }

        return $matches;
    }
}
