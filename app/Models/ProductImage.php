<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    use HasFactory;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'variant_id',
        'image_url',
        'angle_type',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::make(get: function (?string $value): string {
            $filename = $value !== null && ! str_starts_with($value, 'http') ? basename($value) : '';
            $angleSuffix = "-{$this->angle_type}.jpg";
            $filenameStem = str_ends_with($filename, $angleSuffix)
                ? substr($filename, 0, -strlen($angleSuffix))
                : '';
            $productSlug = preg_replace('/-(?:en|trang-bac|v\d+)$/', '', $filenameStem);

            $variantColorName = mb_strtolower($this->variant?->color_name ?? '');
            $colorAlias = match (true) {
                $productSlug === 'tai-nghe-gaming-logitech-astro-a50-x-wireless'
                    && (str_contains($variantColorName, 'white') || str_contains($variantColorName, 'trắng')) => 'trang-bac',
                $productSlug === 'tai-nghe-gaming-logitech-astro-a50-x-wireless'
                    && (str_contains($variantColorName, 'black') || str_contains($variantColorName, 'đen')) => 'en',
                $productSlug === 'tai-nghe-gaming-hyperx-cloud-iii-wireless'
                    && (str_contains($variantColorName, 'red') || str_contains($variantColorName, 'đỏ')) => 'trang-bac',
                $productSlug === 'tai-nghe-gaming-msi-immerse-gh50-wireless'
                    && (str_contains($variantColorName, 'black') || str_contains($variantColorName, 'đen')) => 'en',
                str_starts_with((string) $productSlug, 'loa-')
                    && (str_contains($variantColorName, 'đen') || str_contains($variantColorName, 'black')) => 'en',
                str_starts_with((string) $productSlug, 'loa-')
                    && (str_contains($variantColorName, 'trắng')
                        || str_contains($variantColorName, 'bạc')
                        || str_contains($variantColorName, 'white')
                        || str_contains($variantColorName, 'silver')
                        || str_contains($variantColorName, 'xám')
                        || str_contains($variantColorName, 'gray')
                        || str_contains($variantColorName, 'grey')) => 'trang-bac',
                default => null,
            };

            if ($productSlug !== null && $colorAlias !== null) {
                $colorSpecificFilename = "{$productSlug}-{$colorAlias}-{$this->angle_type}.jpg";

                if (is_file(storage_path("app/public/products/{$colorSpecificFilename}"))) {
                    return "/storage/products/{$colorSpecificFilename}";
                }
            }

            if ($value !== null && str_starts_with($value, 'http')) {
                return $value;
            }

            $filename = $value !== null ? basename($value) : '';
            $hasPublicStorage = is_dir(public_path('storage'));

            if ($productSlug !== null) {
                foreach ($this->storageCandidatesForProduct($productSlug) as $storageCandidate) {
                    if (! Storage::disk('public')->exists("products/{$storageCandidate}")) {
                        continue;
                    }

                    if ($hasPublicStorage || ! is_file(public_path("uploads/products/{$storageCandidate}"))) {
                        return "/storage/products/{$storageCandidate}";
                    }
                }
            }

            if ($filename !== '' && Storage::disk('public')->exists("products/{$filename}") && ($hasPublicStorage || ! is_file(public_path("uploads/products/{$filename}")))) {
                return "/storage/products/{$filename}";
            }

            if ($productSlug !== '') {
                foreach (["{$productSlug}-{$this->angle_type}.jpg", "{$productSlug}-main.jpg"] as $fallbackName) {
                    $storagePath = "products/{$fallbackName}";
                    if (Storage::disk('public')->exists($storagePath) && is_dir(public_path('storage'))) {
                        return "/storage/{$storagePath}";
                    }
                }
            }

            if ($filename !== '' && is_file(public_path("uploads/products/{$filename}"))) {
                return "/uploads/products/{$filename}";
            }

            if ($productSlug !== null) {
                foreach (["{$productSlug}-{$this->angle_type}.jpg", "{$productSlug}-main.jpg"] as $fallbackName) {
                    if (is_file(public_path("uploads/products/{$fallbackName}"))) {
                        return "/uploads/products/{$fallbackName}";
                    }
                }
            }

            return '/images/placeholder.svg';
        });
    }

    /**
     * Chuyển tên màu tiếng Việt sang slug ASCII khớp quy ước đặt tên file ảnh sản phẩm.
     */
    public static function slugifyColor(string $colorName): string
    {
        $name = preg_replace('/\s*\(.*?\)\s*/', '', $colorName) ?? $colorName;
        $name = str_replace(['Đ', 'đ'], '', $name);
        $transliterated = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $name);
        $slug = preg_replace('/[^a-z0-9]+/', '-', is_string($transliterated) ? $transliterated : $name);

        return trim($slug ?? '', '-') ?: 'default';
    }

    /**
     * @return list<string>
     */
    private function storageCandidatesForProduct(string $productSlug): array
    {
        $candidates = [];
        $colorName = $this->variant?->color_name;

        if (is_string($colorName) && $colorName !== '') {
            $colorSlug = self::slugifyColor($colorName);
            $candidates[] = "{$productSlug}-{$colorSlug}-{$this->angle_type}.jpg";
        }

        $candidates[] = "{$productSlug}-{$this->angle_type}.jpg";
        $candidates[] = "{$productSlug}-main.jpg";

        return $candidates;
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
