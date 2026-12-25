<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ProductImportService
{
    /**
     * Import or preview a single normalized product payload.
     *
     * @param  array<string, mixed>  $payload
     * @param  array{
     *     default_category_slug?: string|null,
     *     dry_run?: bool,
     *     update_existing?: bool,
     *     create_brands?: bool,
     *     download_images?: bool,
     * }  $options
     * @return array{action: 'created'|'updated'|'skipped'|'would_create'|'would_update', slug: string, sku_master: string, message: string}
     */
    public function import(array $payload, array $options = []): array
    {
        $dryRun = (bool) ($options['dry_run'] ?? false);
        $updateExisting = (bool) ($options['update_existing'] ?? false);
        $createBrands = (bool) ($options['create_brands'] ?? true);
        $downloadImages = (bool) ($options['download_images'] ?? false);
        $defaultCategorySlug = $options['default_category_slug'] ?? null;

        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Thiếu trường bắt buộc: name.');
        }

        $slug = trim((string) ($payload['slug'] ?? '')) ?: Str::slug($name);
        if ($slug === '') {
            throw new RuntimeException("Không thể tạo slug hợp lệ cho sản phẩm: {$name}");
        }

        $skuMaster = strtoupper(trim((string) ($payload['sku_master'] ?? '')));
        if ($skuMaster === '') {
            $skuMaster = strtoupper(Str::limit(str_replace('-', '', $slug), 18, '')).'-'.substr(strtoupper(md5($slug)), 0, 4);
        }

        $category = $this->resolveCategory($payload['category'] ?? $payload['category_slug'] ?? $defaultCategorySlug);
        $brand = $this->resolveBrand($payload['brand'] ?? $payload['brand_slug'] ?? null, $createBrands, $dryRun);

        $basePrice = $this->toPositiveFloat($payload['base_price'] ?? $payload['price'] ?? null);
        if ($basePrice === null) {
            throw new RuntimeException("Giá không hợp lệ cho sản phẩm: {$name}");
        }

        $salePrice = $this->toPositiveFloat($payload['sale_price'] ?? null);
        if ($salePrice !== null && $salePrice >= $basePrice) {
            $salePrice = null;
        }

        $existing = Product::query()
            ->where('slug', $slug)
            ->orWhere('sku_master', $skuMaster)
            ->first();

        if ($existing !== null && ! $updateExisting) {
            return [
                'action' => 'skipped',
                'slug' => $slug,
                'sku_master' => $skuMaster,
                'message' => "Đã tồn tại ({$existing->slug}), bỏ qua.",
            ];
        }

        if ($dryRun) {
            return [
                'action' => $existing !== null ? 'would_update' : 'would_create',
                'slug' => $slug,
                'sku_master' => $skuMaster,
                'message' => $existing !== null ? "Sẽ cập nhật {$name}" : "Sẽ thêm mới {$name}",
            ];
        }

        $productAttributes = [
            'category_id' => $category->id,
            'brand_id' => $brand?->id,
            'name' => $name,
            'slug' => $slug,
            'sku_master' => $skuMaster,
            'base_price' => $basePrice,
            'sale_price' => $salePrice,
            'warranty_months' => isset($payload['warranty_months']) ? (int) $payload['warranty_months'] : 12,
            'tracks_devices' => (bool) ($payload['tracks_devices'] ?? false),
            'weight_grams' => isset($payload['weight_grams']) && $payload['weight_grams'] !== '' ? (int) $payload['weight_grams'] : null,
            'battery_mah' => isset($payload['battery_mah']) && $payload['battery_mah'] !== '' ? (int) $payload['battery_mah'] : null,
            'battery_wh' => isset($payload['battery_wh']) && $payload['battery_wh'] !== '' ? (float) $payload['battery_wh'] : null,
            'screen_size' => isset($payload['screen_size']) && $payload['screen_size'] !== '' ? (float) $payload['screen_size'] : null,
            'description' => isset($payload['description']) ? trim((string) $payload['description']) : null,
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : true,
        ];

        $action = $existing !== null ? 'updated' : 'created';

        DB::transaction(function () use ($existing, $productAttributes, $payload, $skuMaster, $basePrice, $salePrice, $slug, $downloadImages): void {
            if ($existing !== null) {
                $existing->fill($productAttributes)->save();
                $product = $existing;
            } else {
                $product = Product::query()->create($productAttributes);
            }

            $variants = $this->syncVariants($product, $payload['variants'] ?? [], $skuMaster, $basePrice, $salePrice);
            $this->syncSpecifications($product, $payload['specifications'] ?? []);
            $this->syncImages($product, $variants, $payload['images'] ?? [], $slug, $downloadImages);
        });

        return [
            'action' => $action,
            'slug' => $slug,
            'sku_master' => $skuMaster,
            'message' => $action === 'created' ? "Đã thêm {$name}" : "Đã cập nhật {$name}",
        ];
    }

    private function resolveCategory(mixed $identifier): Category
    {
        if (is_numeric($identifier)) {
            $byId = Category::query()->find((int) $identifier);
            if ($byId !== null) {
                return $byId;
            }
        }

        if (is_string($identifier) && trim($identifier) !== '') {
            $slug = Str::slug($identifier);
            $bySlug = Category::query()
                ->where('slug', $slug)
                ->orWhere('name', trim($identifier))
                ->first();

            if ($bySlug !== null) {
                return $bySlug;
            }
        }

        throw new RuntimeException('Không tìm thấy danh mục hợp lệ. Hãy truyền --category=<slug> hoặc trường category trong dữ liệu.');
    }

    private function resolveBrand(mixed $identifier, bool $createIfMissing, bool $dryRun): ?Brand
    {
        if (! is_string($identifier) || trim($identifier) === '') {
            return null;
        }

        $name = trim($identifier);
        $slug = Str::slug($name);
        if ($slug === '') {
            return null;
        }

        $brand = Brand::query()->where('slug', $slug)->first();
        if ($brand !== null || ! $createIfMissing || $dryRun) {
            return $brand;
        }

        return Brand::query()->create([
            'name' => $name,
            'slug' => $slug,
            'logo_url' => null,
            'is_visible' => true,
        ]);
    }

    /**
     * @param  array<mixed>  $rawVariants
     * @return list<ProductVariant>
     */
    private function syncVariants(Product $product, array $rawVariants, string $skuMaster, float $basePrice, ?float $salePrice): array
    {
        if ($rawVariants === []) {
            $defaultVariant = ProductVariant::query()->updateOrCreate(
                ['sku' => "{$skuMaster}-STD"],
                [
                    'product_id' => $product->id,
                    'color_name' => 'Tiêu chuẩn',
                    'color_hex' => '#111827',
                    'price' => $basePrice,
                    'sale_price' => $salePrice,
                    'stock_quantity' => 10,
                    'low_stock_threshold' => 5,
                    'is_active' => true,
                ],
            );

            return [$defaultVariant];
        }

        $synced = [];
        foreach ($rawVariants as $index => $variantData) {
            if (! is_array($variantData)) {
                continue;
            }

            $variantSku = strtoupper(trim((string) ($variantData['sku'] ?? '')));
            if ($variantSku === '') {
                $variantSku = sprintf('%s-V%d', $skuMaster, $index + 1);
            }

            $variantPrice = $this->toPositiveFloat($variantData['price'] ?? null) ?? $basePrice;
            $variantSalePrice = $this->toPositiveFloat($variantData['sale_price'] ?? null);
            if ($variantSalePrice !== null && $variantSalePrice >= $variantPrice) {
                $variantSalePrice = null;
            }

            $synced[] = ProductVariant::query()->updateOrCreate(
                ['sku' => $variantSku],
                [
                    'product_id' => $product->id,
                    'color_name' => isset($variantData['color_name']) ? trim((string) $variantData['color_name']) : null,
                    'color_hex' => isset($variantData['color_hex']) ? trim((string) $variantData['color_hex']) : null,
                    'ram' => isset($variantData['ram']) ? trim((string) $variantData['ram']) : null,
                    'storage' => isset($variantData['storage']) ? trim((string) $variantData['storage']) : null,
                    'price' => $variantPrice,
                    'sale_price' => $variantSalePrice,
                    'stock_quantity' => isset($variantData['stock_quantity']) ? max(0, (int) $variantData['stock_quantity']) : 10,
                    'low_stock_threshold' => isset($variantData['low_stock_threshold']) ? max(1, (int) $variantData['low_stock_threshold']) : 5,
                    'is_active' => array_key_exists('is_active', $variantData) ? (bool) $variantData['is_active'] : true,
                ],
            );
        }

        return $synced;
    }

    /**
     * @param  array<mixed>  $rawSpecifications
     */
    private function syncSpecifications(Product $product, array $rawSpecifications): void
    {
        foreach ($rawSpecifications as $spec) {
            if (! is_array($spec)) {
                continue;
            }

            $specId = isset($spec['specification_id']) ? (int) $spec['specification_id'] : 0;
            $valueText = trim((string) ($spec['value_text'] ?? ''));

            if ($specId <= 0 || $valueText === '') {
                continue;
            }

            ProductSpecification::query()->updateOrCreate(
                [
                    'product_id' => $product->id,
                    'specification_id' => $specId,
                ],
                [
                    'value_text' => Str::limit($valueText, 255, ''),
                    'value_numeric' => isset($spec['value_numeric']) && is_numeric($spec['value_numeric'])
                        ? (float) $spec['value_numeric']
                        : null,
                ],
            );
        }
    }

    /**
     * @param  list<ProductVariant>  $variants
     * @param  array<mixed>  $rawImages
     */
    private function syncImages(Product $product, array $variants, array $rawImages, string $slug, bool $downloadImages): void
    {
        if ($rawImages === []) {
            return;
        }

        $primaryVariantId = $variants[0]->id ?? null;

        foreach (array_values($rawImages) as $index => $imageItem) {
            $imageUrl = is_array($imageItem)
                ? trim((string) ($imageItem['image_url'] ?? $imageItem['url'] ?? ''))
                : trim((string) $imageItem);

            if ($imageUrl === '') {
                continue;
            }

            if ($downloadImages && filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                $downloaded = $this->downloadImage($imageUrl, $slug, $index === 0 ? 'main' : "other-{$index}");
                if ($downloaded !== null) {
                    $imageUrl = $downloaded;
                }
            }

            $angleType = $index === 0 ? 'main' : 'other';
            if (is_array($imageItem) && in_array($imageItem['angle_type'] ?? '', ['main', 'front', 'back', 'ports', 'other'], true)) {
                $angleType = $imageItem['angle_type'];
            }

            ProductImage::query()->updateOrCreate(
                [
                    'product_id' => $product->id,
                    'sort_order' => $index,
                ],
                [
                    'variant_id' => $primaryVariantId,
                    'image_url' => Str::limit($imageUrl, 255, ''),
                    'angle_type' => $angleType,
                ],
            );
        }
    }

    private function downloadImage(string $url, string $slug, string $suffix): ?string
    {
        try {
            $response = Http::timeout(10)->get($url);
            if (! $response->successful()) {
                return null;
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
            $extension = match (true) {
                str_contains($contentType, 'png') => 'png',
                str_contains($contentType, 'webp') => 'webp',
                str_contains($contentType, 'jpeg'), str_contains($contentType, 'jpg') => 'jpg',
                default => null,
            };

            if ($extension === null) {
                return null;
            }

            $path = "products/{$slug}-{$suffix}.{$extension}";
            Storage::disk('public')->put($path, $response->body());

            return "/storage/{$path}";
        } catch (\Throwable) {
            return null;
        }
    }

    private function toPositiveFloat(mixed $value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        $float = (float) $value;

        return $float > 0 ? $float : null;
    }
}
