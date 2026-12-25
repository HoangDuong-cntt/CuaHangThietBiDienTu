<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\SpecificationGroup;
use App\Services\AtomicStockService;
use App\Services\InventoryAlertService;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductManagementController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->with(['brand', 'category'])
            ->withCount('variants')
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku_master', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('brand_id') && $request->input('brand_id') !== 'none', fn (Builder $query) => $query->where('brand_id', $request->integer('brand_id')))
            ->when($request->input('brand_id') === 'none', fn (Builder $query) => $query->whereNull('brand_id'))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'brands' => Brand::orderBy('name')->get(),
        ]);
    }

    public function bulkAssignBrand(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['required', 'integer', 'exists:products,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
        ]);

        Product::whereIn('id', $validated['product_ids'])->update(['brand_id' => $validated['brand_id'] ?? null]);

        return back()->with('success', 'Đã cập nhật thương hiệu cho '.count($validated['product_ids']).' sản phẩm.');
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'warranty_months' => 12]),
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'specificationGroups' => $this->specificationGroups(),
            'formVariants' => collect([new ProductVariant(['price' => 0, 'stock_quantity' => 0, 'low_stock_threshold' => 5])]),
            'existingImages' => collect(),
            'lockedVariantIds' => [],
            'allowedColors' => collect(),
        ]);
    }

    public function edit(Product $product): View
    {
        $product->load(['variants.images', 'productSpecifications']);
        $lockedVariantIds = DB::table('order_items')
            ->whereIn('product_variant_id', $product->variants->pluck('id'))
            ->distinct()
            ->pluck('product_variant_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $allowedColors = $product->variants
            ->filter(fn (ProductVariant $v): bool => filled($v->color_name))
            ->unique(fn (ProductVariant $v): string => mb_strtolower(trim((string) $v->color_name)))
            ->map(fn (ProductVariant $v): array => [
                'name' => trim((string) $v->color_name),
                'hex' => strtoupper(trim((string) ($v->color_hex ?: '#111827'))),
            ])
            ->values();

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'specificationGroups' => $this->specificationGroups(),
            'formVariants' => $product->variants->isNotEmpty()
                ? $product->variants
                : collect([new ProductVariant(['price' => $product->base_price, 'stock_quantity' => 0, 'low_stock_threshold' => 5])]),
            'existingImages' => $product->images()->get()->groupBy('variant_id'),
            'lockedVariantIds' => $lockedVariantIds,
            'allowedColors' => $allowedColors,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);

        $product = DB::transaction(function () use ($request, $validated): Product {
            $product = new Product;
            $this->fillProduct($product, $request, $validated);
            $product->save();
            $this->syncVariants($product, $request, $validated['variants']);
            $this->syncSpecifications($product, $request, $validated['specifications'] ?? []);

            return $product;
        });

        app(AtomicStockService::class)->invalidateAllBranchesForVariants($product->variants()->pluck('id')->all());
        app(InventoryAlertService::class)->clearCache();

        return redirect()->route('admin.products.edit', $product)
            ->with('success', "Đã tạo sản phẩm [{$product->name}] thành công.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateProduct($request, $product);
        $submittedVariantIds = collect($validated['variants'])->pluck('id')->filter()->map(fn ($id): int => (int) $id);
        $removedVariantIds = $product->variants()->whereNotIn('id', $submittedVariantIds)->pluck('id');

        if (
            $removedVariantIds->isNotEmpty()
            && (
                DB::table('order_items')->whereIn('product_variant_id', $removedVariantIds)->exists()
                || DB::table('devices')->whereIn('product_variant_id', $removedVariantIds)->exists()
            )
        ) {
            return back()->withInput()->with('error', 'Không thể xóa biến thể đã có trong đơn hàng hoặc hồ sơ thiết bị. Hãy giữ biến thể và tắt trạng thái bán.');
        }

        DB::transaction(function () use ($request, $product, $validated): void {
            $this->fillProduct($product, $request, $validated);
            $product->save();
            $this->syncVariants($product, $request, $validated['variants']);
            $this->syncSpecifications($product, $request, $validated['specifications'] ?? []);
        });

        app(AtomicStockService::class)->invalidateAllBranchesForVariants($product->variants()->pluck('id')->all());
        app(InventoryAlertService::class)->clearCache();

        return redirect()->route('admin.products.edit', $product)
            ->with('success', "Đã cập nhật sản phẩm [{$product->name}] thành công.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $hasOrders = DB::table('order_items')
            ->join('product_variants', 'order_items.product_variant_id', '=', 'product_variants.id')
            ->where('product_variants.product_id', $product->id)
            ->exists();

        $hasDevices = DB::table('devices')
            ->join('product_variants', 'devices.product_variant_id', '=', 'product_variants.id')
            ->where('product_variants.product_id', $product->id)
            ->exists();

        if ($hasOrders || $hasDevices) {
            return back()->with('error', 'Sản phẩm đã xuất hiện trong đơn hàng hoặc hồ sơ thiết bị nên không thể xóa. Hãy tắt trạng thái hiển thị thay thế.');
        }

        $productName = $product->name;
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', "Đã xóa sản phẩm [{$productName}].");
    }

    public function destroyImage(Request $request, Product $product, ProductImage $image): JsonResponse
    {
        abort_unless((int) $image->product_id === (int) $product->id, 404);

        $deletedId = (int) $image->id;
        $rawPath = (string) $image->getRawOriginal('image_url');
        $deletedIds = [$deletedId];

        if ($request->boolean('sync_same_color') && $image->variant_id !== null) {
            $sourceVariant = ProductVariant::query()
                ->where('product_id', $product->id)
                ->find($image->variant_id);

            $colorKey = $this->normalizeColorKey($sourceVariant?->color_name);
            if ($colorKey !== '') {
                $sameColorVariantIds = ProductVariant::query()
                    ->where('product_id', $product->id)
                    ->get()
                    ->filter(fn (ProductVariant $variant): bool => $this->normalizeColorKey($variant->color_name) === $colorKey)
                    ->pluck('id')
                    ->all();

                $matchingIds = ProductImage::query()
                    ->where('product_id', $product->id)
                    ->whereIn('variant_id', $sameColorVariantIds)
                    ->where('angle_type', $image->angle_type)
                    ->where('image_url', $rawPath)
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                if ($matchingIds !== []) {
                    $deletedIds = array_values(array_unique([...$deletedIds, ...$matchingIds]));
                }
            }
        }

        ProductImage::query()
            ->where('product_id', $product->id)
            ->whereIn('id', $deletedIds)
            ->delete();

        if (
            str_starts_with($rawPath, '/storage/products/')
            && ! ProductImage::where('image_url', $rawPath)->exists()
        ) {
            Storage::disk('public')->delete(ltrim(substr($rawPath, strlen('/storage/')), '/'));
        }

        $syncedCount = count($deletedIds);

        return response()->json([
            'success' => true,
            'deleted_id' => $deletedId,
            'deleted_ids' => $deletedIds,
            'message' => $syncedCount > 1
                ? "Đã xóa ảnh trên {$syncedCount} biến thể cùng màu."
                : 'Đã xóa ảnh sản phẩm.',
        ]);
    }

    /** @return array<string, mixed> */
    private function validateProduct(Request $request, ?Product $product = null): array
    {
        $productId = $product?->id;
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($productId)],
            'sku_master' => ['required', 'string', 'max:100', Rule::unique('products', 'sku_master')->ignore($productId)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => [$product === null ? 'required' : 'nullable', 'integer', 'exists:brands,id'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lte:base_price'],
            'warranty_months' => ['required', 'integer', 'min:0', 'max:600'],
            'tracks_devices' => ['nullable', 'boolean'],
            'weight_grams' => ['nullable', 'integer', 'min:0'],
            'battery_mah' => ['nullable', 'integer', 'min:0'],
            'battery_wh' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'screen_size' => ['nullable', 'numeric', 'min:0', 'max:99.99'],
            'description' => ['nullable', 'string'],
            'ai_summary_json' => ['nullable', 'json'],
            'total_sold' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'auto_sync_color_images' => ['nullable', 'boolean'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => $product
                ? ['nullable', 'integer', Rule::exists('product_variants', 'id')->where('product_id', $product->id)]
                : ['nullable', 'prohibited'],
            'variants.*.sku' => ['required', 'string', 'max:100'],
            'variants.*.color_name' => ['nullable', 'string', 'max:100', 'required_with:variants.*.color_hex'],
            'variants.*.color_hex' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'variants.*.ram' => ['nullable', 'string', 'max:50'],
            'variants.*.storage' => ['nullable', 'string', 'max:50'],
            'variants.*.price' => ['required', 'numeric', 'min:0'],
            'variants.*.sale_price' => ['nullable', 'numeric', 'min:0', 'lte:variants.*.price'],
            'variants.*.stock_quantity' => ['required', 'integer', 'min:0'],
            'variants.*.low_stock_threshold' => ['required', 'integer', 'min:0'],
            'variants.*.is_active' => ['nullable', 'boolean'],
            'variants.*.remove_images' => ['nullable', 'array'],
            'variants.*.remove_images.*' => ['nullable', 'integer', 'exists:product_images,id'],
            'specifications' => ['nullable', 'array'],
            'specifications.*' => ['nullable', 'string', 'max:255'],
        ];

        $variantInput = $request->input('variants', []);
        foreach (is_array($variantInput) ? $variantInput : [] as $index => $variantData) {
            if (! is_array($variantData)) {
                continue;
            }

            $rules["variants.{$index}.sku"] = [
                'required',
                'string',
                'max:100',
                Rule::unique('product_variants', 'sku')->ignore($variantData['id'] ?? null),
            ];
        }

        foreach ($request->allFiles()['variants'] ?? [] as $index => $variantFiles) {
            foreach (['main', 'back', 'ports'] as $angle) {
                $files = $variantFiles['images'][$angle] ?? null;
                $fileRules = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

                if ($files instanceof UploadedFile) {
                    $rules["variants.{$index}.images.{$angle}"] = ['nullable', ...$fileRules];
                } elseif (is_array($files)) {
                    $rules["variants.{$index}.images.{$angle}"] = ['nullable', 'array'];
                    $rules["variants.{$index}.images.{$angle}.*"] = $fileRules;
                }
            }
        }

        return $request->validate($rules, [
            'category_id.required' => 'Vui lòng chọn danh mục sản phẩm.',
            'category_id.exists' => 'Danh mục đã chọn không hợp lệ.',
            'brand_id.required' => 'Vui lòng chọn thương hiệu.',
            'brand_id.exists' => 'Thương hiệu đã chọn không hợp lệ.',
            'sale_price.lte' => 'Giá khuyến mãi của sản phẩm không được cao hơn giá gốc.',
            'battery_wh.max' => 'Dung lượng pin (Wh) không được vượt quá 9999.99 Wh (VD: 21.06 Wh).',
            'screen_size.max' => 'Kích thước màn hình không được vượt quá 99.99 inch.',
            'variants.*.color_name.required_with' => 'Vui lòng nhập Tên màu khi đã chọn Mã màu.',
            'variants.*.color_hex.regex' => 'Mã màu phải có định dạng #RRGGBB.',
            'variants.*.images.*.max' => 'Mỗi ảnh không được vượt quá 5 MB.',
        ]);
    }

    /** @param array<string, mixed> $validated */
    private function fillProduct(Product $product, Request $request, array $validated): void
    {
        $slug = trim((string) ($validated['slug'] ?? ''));
        if ($slug === '') {
            $slug = Str::slug($validated['name']);
            $baseSlug = $slug;
            $suffix = 2;
            while (Product::where('slug', $slug)->where('id', '!=', $product->id ?? 0)->exists()) {
                $slug = "{$baseSlug}-{$suffix}";
                $suffix++;
            }
        }

        $summary = isset($validated['ai_summary_json']) && $validated['ai_summary_json'] !== ''
            ? json_decode($validated['ai_summary_json'], true, 512, JSON_THROW_ON_ERROR)
            : null;

        $product->fill([
            'name' => $validated['name'],
            'slug' => $slug,
            'sku_master' => $validated['sku_master'],
            'category_id' => $validated['category_id'],
            'brand_id' => $validated['brand_id'],
            'base_price' => $validated['base_price'],
            'sale_price' => $validated['sale_price'] ?? null,
            'warranty_months' => $validated['warranty_months'],
            'tracks_devices' => $request->boolean('tracks_devices'),
            'weight_grams' => $validated['weight_grams'] ?? null,
            'battery_mah' => $validated['battery_mah'] ?? null,
            'battery_wh' => $validated['battery_wh'] ?? null,
            'screen_size' => $validated['screen_size'] ?? null,
            'description' => isset($validated['description']) ? HtmlSanitizer::clean($validated['description']) : null,
            'ai_summary' => $summary,
            'total_sold' => $validated['total_sold'],
            'is_active' => $request->boolean('is_active'),
        ]);
    }

    /** @param array<int, array<string, mixed>> $variants */
    private function syncVariants(Product $product, Request $request, array $variants): void
    {
        $existingVariants = $product->variants()->get()->keyBy('id');
        $allowedColorMap = $product->exists
            ? $existingVariants
                ->filter(fn (ProductVariant $v): bool => filled($v->color_name))
                ->mapWithKeys(fn (ProductVariant $v): array => [
                    mb_strtolower(trim((string) $v->color_name)) => trim((string) $v->color_name),
                ])
            : collect();

        $submittedIds = collect($variants)->pluck('id')->filter()->map(fn ($id): int => (int) $id);
        $removedVariants = $existingVariants->whereNotIn('id', $submittedIds);

        if ($removedVariants->isNotEmpty()) {
            $lockedVariantId = DB::table('order_items')
                ->whereIn('product_variant_id', $removedVariants->keys())
                ->value('product_variant_id')
                ?? DB::table('devices')
                    ->whereIn('product_variant_id', $removedVariants->keys())
                    ->value('product_variant_id');

            if ($lockedVariantId !== null) {
                throw ValidationException::withMessages([
                    'variants' => 'Không thể xóa biến thể đã có trong đơn hàng hoặc hồ sơ bảo hành thiết bị. Hãy giữ biến thể và tắt trạng thái bán.',
                ]);
            }

            $product->images()->whereIn('variant_id', $removedVariants->keys())->delete();
            $product->variants()->whereIn('id', $removedVariants->keys())->delete();
        }

        $seenCombinations = [];
        $storedUploadsByHash = [];
        /** @var array<string, list<ProductVariant>> $savedVariantsByColor */
        $savedVariantsByColor = [];
        /** @var array<string, array<string, list<string>>> $uploadedUrlsByColorAngle */
        $uploadedUrlsByColorAngle = [];

        foreach ($variants as $index => $variantData) {
            $submittedColorName = trim((string) ($variantData['color_name'] ?? ''));
            if ($allowedColorMap->isNotEmpty() && $submittedColorName !== '' && ! $allowedColorMap->has(mb_strtolower($submittedColorName))) {
                $validList = $allowedColorMap->values()->implode(', ');
                throw ValidationException::withMessages([
                    "variants.{$index}.color_name" => "Màu [{$submittedColorName}] không hợp lệ. Chỉ được chọn màu gốc của sản phẩm ({$validList}).",
                ]);
            }

            $comboKey = mb_strtolower($submittedColorName).'|'
                .mb_strtolower(trim((string) ($variantData['ram'] ?? ''))).'|'
                .mb_strtolower(trim((string) ($variantData['storage'] ?? '')));

            if (isset($seenCombinations[$comboKey])) {
                throw ValidationException::withMessages([
                    "variants.{$index}.color_name" => 'Tổ hợp Màu sắc, RAM và Bộ nhớ này bị trùng với biến thể khác trong cùng sản phẩm.',
                ]);
            }
            $seenCombinations[$comboKey] = true;

            $variantId = $variantData['id'] ?? null;
            if ($variantId !== null && ! $existingVariants->has((int) $variantId)) {
                throw ValidationException::withMessages([
                    'variants' => 'Biến thể gửi lên không thuộc sản phẩm đang chỉnh sửa.',
                ]);
            }

            $variant = $variantId
                ? $existingVariants->get((int) $variantId)
                : new ProductVariant;

            $isLockedInOrder = $variant->exists && (
                DB::table('order_items')
                    ->where('product_variant_id', $variant->id)
                    ->exists()
                || DB::table('devices')
                    ->where('product_variant_id', $variant->id)
                    ->exists()
            );

            $previousStock = $variant->exists ? (int) $variant->stock_quantity : null;
            $submittedStock = (int) $variantData['stock_quantity'];
            $skuToSave = $isLockedInOrder ? $variant->sku : $variantData['sku'];
            $colorHex = isset($variantData['color_hex']) && trim((string) $variantData['color_hex']) !== ''
                ? strtoupper(trim((string) $variantData['color_hex']))
                : null;

            $variant->fill([
                'sku' => $skuToSave,
                'color_name' => $variantData['color_name'] ?? null,
                'color_hex' => $colorHex,
                'ram' => $variantData['ram'] ?? null,
                'storage' => $variantData['storage'] ?? null,
                'price' => $variantData['price'],
                'sale_price' => $variantData['sale_price'] ?? null,
                'stock_quantity' => $submittedStock,
                'low_stock_threshold' => $variantData['low_stock_threshold'],
                'is_active' => $request->boolean("variants.{$index}.is_active"),
            ]);
            $product->variants()->save($variant);
            if ($previousStock === null || $previousStock !== $submittedStock) {
                $this->syncVariantBranchInventory($variant, $submittedStock);
            }

            $colorKey = $this->normalizeColorKey($variant->color_name);
            if ($colorKey !== '') {
                $savedVariantsByColor[$colorKey][] = $variant;
            }

            $removeImageIds = collect($variantData['remove_images'] ?? [])->filter()->map(fn ($id): int => (int) $id);
            if ($removeImageIds->isNotEmpty()) {
                $variant->images()->whereIn('id', $removeImageIds)->delete();
            }

            foreach (['main', 'back', 'ports'] as $angle) {
                $uploadedFiles = $request->file("variants.{$index}.images.{$angle}", []);
                $uploadedFiles = $uploadedFiles instanceof UploadedFile ? [$uploadedFiles] : $uploadedFiles;
                $sortOrder = (int) $variant->images()->max('sort_order');
                $existingRawUrls = DB::table('product_images')
                    ->where('variant_id', $variant->id)
                    ->where('angle_type', $angle)
                    ->pluck('image_url')
                    ->all();

                foreach (is_array($uploadedFiles) ? $uploadedFiles : [] as $file) {
                    if (! $file instanceof UploadedFile) {
                        continue;
                    }

                    $realPath = $file->getRealPath();
                    $fileHash = is_string($realPath) && is_file($realPath) ? hash_file('sha256', $realPath) : false;

                    if (is_string($fileHash) && isset($storedUploadsByHash[$fileHash])) {
                        $imageUrl = $storedUploadsByHash[$fileHash];
                    } else {
                        $imageUrl = '/storage/'.$file->store('products', 'public');
                        if (is_string($fileHash)) {
                            $storedUploadsByHash[$fileHash] = $imageUrl;
                        }
                    }

                    if (! in_array($imageUrl, $existingRawUrls, true)) {
                        $variant->images()->create([
                            'product_id' => $product->id,
                            'image_url' => $imageUrl,
                            'angle_type' => $angle,
                            'sort_order' => ++$sortOrder,
                        ]);
                        $existingRawUrls[] = $imageUrl;
                    }

                    if ($colorKey !== '' && ! in_array($imageUrl, $uploadedUrlsByColorAngle[$colorKey][$angle] ?? [], true)) {
                        $uploadedUrlsByColorAngle[$colorKey][$angle][] = $imageUrl;
                    }
                }
            }
        }

        if ($request->boolean('auto_sync_color_images', true)) {
            $this->syncSharedColorImages($product, $savedVariantsByColor, $uploadedUrlsByColorAngle);
        }
    }

    /**
     * @param  array<string, list<ProductVariant>>  $savedVariantsByColor
     * @param  array<string, array<string, list<string>>>  $uploadedUrlsByColorAngle
     */
    private function syncSharedColorImages(Product $product, array $savedVariantsByColor, array $uploadedUrlsByColorAngle): void
    {
        foreach ($savedVariantsByColor as $colorKey => $colorVariants) {
            if (count($colorVariants) < 2) {
                continue;
            }

            foreach (['main', 'back', 'ports'] as $angle) {
                $newUrls = array_values(array_unique($uploadedUrlsByColorAngle[$colorKey][$angle] ?? []));

                if ($newUrls !== []) {
                    foreach ($colorVariants as $variant) {
                        $existingRawUrls = DB::table('product_images')
                            ->where('variant_id', $variant->id)
                            ->where('angle_type', $angle)
                            ->pluck('image_url')
                            ->all();

                        $sortOrder = (int) $variant->images()->max('sort_order');

                        foreach ($newUrls as $url) {
                            if (in_array($url, $existingRawUrls, true)) {
                                continue;
                            }

                            $variant->images()->create([
                                'product_id' => $product->id,
                                'image_url' => $url,
                                'angle_type' => $angle,
                                'sort_order' => ++$sortOrder,
                            ]);
                            $existingRawUrls[] = $url;
                        }
                    }

                    continue;
                }

                $sourceSavedUrls = [];
                foreach ($colorVariants as $variant) {
                    $rawUrls = DB::table('product_images')
                        ->where('variant_id', $variant->id)
                        ->where('angle_type', $angle)
                        ->orderBy('sort_order')
                        ->pluck('image_url')
                        ->filter(fn ($url): bool => is_string($url) && $url !== '' && ! str_starts_with($url, '/images/catalog/'))
                        ->values()
                        ->all();

                    if ($rawUrls !== []) {
                        $sourceSavedUrls = $rawUrls;
                        break;
                    }
                }

                if ($sourceSavedUrls === []) {
                    continue;
                }

                foreach ($colorVariants as $variant) {
                    $hasAnyImage = DB::table('product_images')
                        ->where('variant_id', $variant->id)
                        ->where('angle_type', $angle)
                        ->exists();

                    if ($hasAnyImage) {
                        continue;
                    }

                    $sortOrder = (int) $variant->images()->max('sort_order');
                    foreach ($sourceSavedUrls as $url) {
                        $variant->images()->create([
                            'product_id' => $product->id,
                            'image_url' => $url,
                            'angle_type' => $angle,
                            'sort_order' => ++$sortOrder,
                        ]);
                    }
                }
            }
        }
    }

    private function normalizeColorKey(?string $colorName): string
    {
        $normalized = preg_replace('/\s+/u', ' ', trim((string) $colorName));

        return mb_strtolower((string) $normalized);
    }

    /** @param array<int, string|null> $specifications */
    private function syncSpecifications(Product $product, Request $request, array $specifications): void
    {
        $category = Category::with('parent')->find($product->category_id);
        $categoryIds = collect([$product->category_id, $category?->parent_id, $category?->getRoot()->id])
            ->filter()
            ->unique()
            ->values()
            ->all();

        $validSpecificationIds = SpecificationGroup::query()
            ->whereIn('category_id', $categoryIds)
            ->with('specifications')
            ->get()
            ->flatMap(fn (SpecificationGroup $group) => $group->specifications->pluck('id'))
            ->map(fn ($id): int => (int) $id)
            ->all();

        $product->productSpecifications()->delete();
        foreach ($specifications as $specificationId => $value) {
            if (! in_array((int) $specificationId, $validSpecificationIds, true) || trim((string) $value) === '') {
                continue;
            }

            $value = trim((string) $value);
            $product->productSpecifications()->create([
                'specification_id' => (int) $specificationId,
                'value_text' => $value,
                'value_numeric' => is_numeric($value) ? $value : null,
            ]);
        }
    }

    private function syncVariantBranchInventory(ProductVariant $variant, int $targetStock): void
    {
        if (! Schema::hasTable('branches') || ! Schema::hasTable('branch_inventories')) {
            return;
        }

        $activeBranches = Branch::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        if ($activeBranches->isEmpty()) {
            return;
        }

        $targetStock = max(0, $targetStock);
        $lowStockThreshold = max(0, (int) ($variant->low_stock_threshold ?? 5));
        $primaryBranch = $activeBranches->first();
        $activeBranchIds = $activeBranches->pluck('id')->all();

        $inventories = BranchInventory::query()
            ->where('product_variant_id', $variant->id)
            ->whereIn('branch_id', $activeBranchIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('branch_id');

        $currentSum = (int) $inventories->sum('stock_quantity');

        if ($inventories->isNotEmpty() && $currentSum === $targetStock) {
            $variant->syncTotalStockQuantity();

            return;
        }

        if ($targetStock === 0) {
            if ($inventories->isEmpty()) {
                BranchInventory::query()->updateOrCreate(
                    [
                        'branch_id' => $primaryBranch->id,
                        'product_variant_id' => $variant->id,
                    ],
                    [
                        'stock_quantity' => 0,
                        'low_stock_threshold' => $lowStockThreshold,
                    ]
                );
            } else {
                foreach ($inventories as $inventory) {
                    if ((int) $inventory->stock_quantity !== 0) {
                        $inventory->update(['stock_quantity' => 0]);
                    }
                }
            }

            $variant->syncTotalStockQuantity();

            return;
        }

        if ($currentSum < $targetStock) {
            $delta = $targetStock - $currentSum;
            $primaryInventory = $inventories->get($primaryBranch->id);

            if ($primaryInventory) {
                $primaryInventory->update([
                    'stock_quantity' => (int) $primaryInventory->stock_quantity + $delta,
                ]);
            } else {
                BranchInventory::query()->updateOrCreate(
                    [
                        'branch_id' => $primaryBranch->id,
                        'product_variant_id' => $variant->id,
                    ],
                    [
                        'stock_quantity' => $delta,
                        'low_stock_threshold' => $lowStockThreshold,
                    ]
                );
            }

            $variant->syncTotalStockQuantity();

            return;
        }

        // Keep up to $targetStock prioritizing default/primary active branches and trim excess to 0.
        $remainingToKeep = $targetStock;
        foreach ($activeBranches as $branch) {
            /** @var BranchInventory|null $inventory */
            $inventory = $inventories->get($branch->id);
            if (! $inventory) {
                continue;
            }

            $keep = min((int) $inventory->stock_quantity, $remainingToKeep);
            $remainingToKeep -= $keep;

            if ((int) $inventory->stock_quantity !== $keep) {
                $inventory->update(['stock_quantity' => $keep]);
            }
        }

        $variant->syncTotalStockQuantity();
    }

    private function specificationGroups(): Collection
    {
        return SpecificationGroup::query()
            ->with(['category', 'specifications'])
            ->orderBy('sort_order')
            ->get();
    }
}
