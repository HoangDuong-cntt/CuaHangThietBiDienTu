<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MarketingCampaignRequest;
use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignProduct;
use App\Models\Product;
use App\Services\BannerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MarketingCampaignController extends Controller
{
    public function __construct(protected BannerService $bannerService) {}

    /**
     * Danh sách chiến dịch Hot Sale / Flash Sale trang chủ.
     */
    public function index(): View
    {
        $campaigns = MarketingCampaign::query()
            ->with([
                'campaignProducts' => static fn ($q) => $q->orderBy('sort_order')->with('product.images'),
            ])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        $featuredCandidateProducts = Product::query()
            ->where('is_active', true)
            ->with(['images', 'category'])
            ->orderByDesc('total_sold')
            ->limit(24)
            ->get();

        return view('admin.marketing.campaigns', [
            'title' => 'Chiến dịch Hot Sale & Flash Sale',
            'campaigns' => $campaigns,
            'themeColors' => MarketingCampaign::THEME_COLORS,
            'candidateProducts' => $featuredCandidateProducts,
            'mediaPresets' => $this->bannerService->getAvailableMediaPresets(),
        ]);
    }

    /**
     * Tạo chiến dịch Hot Sale / Flash Sale mới.
     */
    public function store(MarketingCampaignRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $baseSlug = Str::slug($validated['name']) ?: 'chien-dich';
        $slug = $baseSlug;
        $suffix = 2;
        while (MarketingCampaign::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        $bannerImageUrl = $validated['banner_image_url'] ?? null;
        if ($request->hasFile('banner_image')) {
            $bannerImageUrl = $this->bannerService->storeUploadedImage($request->file('banner_image'));
        }

        $sortOrder = isset($validated['sort_order'])
            ? (int) $validated['sort_order']
            : ((int) MarketingCampaign::query()->max('sort_order')) + 1;

        $campaign = MarketingCampaign::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'badge_text' => $validated['badge_text'] ?? null,
            'subtitle' => $validated['subtitle'] ?? null,
            'theme_color' => $validated['theme_color'],
            'default_discount_type' => $validated['default_discount_type'] ?? null,
            'default_discount_value' => isset($validated['default_discount_type']) && $validated['default_discount_type'] !== null && isset($validated['default_discount_value'])
                ? (float) $validated['default_discount_value']
                : null,
            'banner_image_url' => $bannerImageUrl,
            'link_url' => $validated['link_url'] ?? null,
            'starts_at' => $validated['starts_at'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'sort_order' => $sortOrder,
        ]);

        return redirect()->route('admin.marketing.campaigns.index')
            ->with('success', "Đã tạo chiến dịch [{$campaign->name}] thành công!");
    }

    /**
     * Cập nhật chiến dịch Hot Sale.
     */
    public function update(MarketingCampaignRequest $request, MarketingCampaign $campaign): RedirectResponse
    {
        $validated = $request->validated();
        $oldImageUrl = $campaign->banner_image_url;
        $newImageUrl = $request->has('banner_image_url')
            ? ($validated['banner_image_url'] ?? null)
            : $oldImageUrl;

        if ($request->boolean('remove_banner_image') && ! $request->hasFile('banner_image')) {
            $newImageUrl = null;
        }

        if ($request->hasFile('banner_image')) {
            $newImageUrl = $this->bannerService->storeUploadedImage($request->file('banner_image'));
        }

        $campaign->update([
            'name' => $validated['name'],
            'badge_text' => $validated['badge_text'] ?? null,
            'subtitle' => $validated['subtitle'] ?? null,
            'theme_color' => $validated['theme_color'],
            'default_discount_type' => $validated['default_discount_type'] ?? null,
            'default_discount_value' => isset($validated['default_discount_type']) && $validated['default_discount_type'] !== null && isset($validated['default_discount_value'])
                ? (float) $validated['default_discount_value']
                : null,
            'banner_image_url' => $newImageUrl,
            'link_url' => $validated['link_url'] ?? null,
            'starts_at' => $validated['starts_at'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $campaign->is_active,
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : $campaign->sort_order,
        ]);

        if ($oldImageUrl !== $newImageUrl) {
            $this->bannerService->deleteStoredImage($oldImageUrl);
        }

        return redirect()->route('admin.marketing.campaigns.index')
            ->with('success', "Đã cập nhật chiến dịch [{$campaign->name}] thành công!");
    }

    /**
     * Bật / Tắt nhanh chiến dịch.
     */
    public function toggleStatus(MarketingCampaign $campaign): RedirectResponse
    {
        $campaign->update(['is_active' => ! $campaign->is_active]);
        $stateText = $campaign->is_active ? 'Kích hoạt' : 'Tạm ẩn';

        return redirect()->route('admin.marketing.campaigns.index')
            ->with('success', "Đã chuyển chiến dịch [{$campaign->name}] sang trạng thái {$stateText}.");
    }

    /**
     * Xóa chiến dịch.
     */
    public function destroy(MarketingCampaign $campaign): RedirectResponse
    {
        $name = $campaign->name;
        $imageUrl = $campaign->banner_image_url;
        $campaign->delete();
        $this->bannerService->deleteStoredImage($imageUrl);

        return redirect()->route('admin.marketing.campaigns.index')
            ->with('success', "Đã xóa chiến dịch [{$name}] thành công!");
    }

    /**
     * Tìm kiếm sản phẩm active để thêm vào chiến dịch Flash Sale (AJAX).
     */
    public function searchProducts(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $products = Product::query()
            ->where('is_active', true)
            ->when($q !== '', static function ($query) use ($q): void {
                $query->where(static function ($sub) use ($q): void {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('sku_master', 'like', "%{$q}%");
                });
            })
            ->with('images')
            ->orderByDesc('total_sold')
            ->limit(15)
            ->get()
            ->map(static fn (Product $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku_master,
                'base_price' => (float) $p->base_price,
                'current_price' => (float) $p->current_price,
                'price_formatted' => number_format((float) $p->current_price, 0, ',', '.').' đ',
                'is_on_sale' => $p->is_on_sale,
                'image_url' => $p->images->first()?->image_url ?? '/images/placeholder.svg',
            ])
            ->all();

        return response()->json([
            'success' => true,
            'products' => $products,
        ]);
    }

    /**
     * Đồng bộ danh sách sản phẩm tham gia chiến dịch Hot Sale.
     */
    public function syncProducts(Request $request, MarketingCampaign $campaign): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.promo_badge' => ['nullable', 'string', 'max:60'],
            'items.*.discount_type' => ['nullable', 'string', 'in:percent,fixed_amount,fixed_price'],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0', 'max:500000000'],
            'items.*.stock_limit' => ['nullable', 'integer', 'min:1', 'max:99999'],
            'items.*.sold_count' => ['nullable', 'integer', 'min:0', 'max:99999'],
        ]);

        $items = $validated['items'] ?? [];

        DB::transaction(function () use ($campaign, $items): void {
            MarketingCampaignProduct::query()->where('campaign_id', $campaign->id)->delete();

            foreach (array_values($items) as $index => $row) {
                $stockLimit = isset($row['stock_limit']) && $row['stock_limit'] !== ''
                    ? (int) $row['stock_limit']
                    : null;
                $soldCount = isset($row['sold_count']) && $row['sold_count'] !== ''
                    ? max(0, (int) $row['sold_count'])
                    : 0;
                if ($stockLimit !== null) {
                    $soldCount = min($soldCount, $stockLimit);
                }

                $discountType = isset($row['discount_type']) && trim((string) $row['discount_type']) !== ''
                    ? trim((string) $row['discount_type'])
                    : null;
                $discountValue = $discountType !== null && isset($row['discount_value']) && $row['discount_value'] !== ''
                    ? (float) $row['discount_value']
                    : null;
                if ($discountType === MarketingCampaign::DISCOUNT_PERCENT && $discountValue !== null) {
                    $discountValue = min(99.0, max(0.0, $discountValue));
                }

                MarketingCampaignProduct::create([
                    'campaign_id' => $campaign->id,
                    'product_id' => (int) $row['product_id'],
                    'promo_badge' => isset($row['promo_badge']) && trim((string) $row['promo_badge']) !== ''
                        ? trim((string) $row['promo_badge'])
                        : null,
                    'discount_type' => $discountValue !== null ? $discountType : null,
                    'discount_value' => $discountValue,
                    'stock_limit' => $stockLimit,
                    'sold_count' => $soldCount,
                    'sort_order' => $index + 1,
                ]);
            }
        });

        return redirect()->route('admin.marketing.campaigns.index')
            ->with('success', "Đã cập nhật danh sách sản phẩm cho chiến dịch [{$campaign->name}]!");
    }
}
