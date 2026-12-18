<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MarketingCampaignRequest;
use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignProduct;
use App\Models\Product;
use App\Services\BannerService;
use App\Services\HomepageMarketingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MarketingCampaignController extends Controller
{
    public function __construct(
        protected BannerService $bannerService,
        protected HomepageMarketingService $homepageMarketingService,
    ) {}

    /**
     * Danh sách chiến dịch Hot Sale & Back to School kèm trạng thái lịch Cron.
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

        $now = now();
        $scheduleStats = [
            'total' => $campaigns->count(),
            'active' => $campaigns->filter(static fn (MarketingCampaign $c): bool => in_array($c->scheduleStatus($now), [MarketingCampaign::STATUS_RUNNING, MarketingCampaign::STATUS_FORCED_ON], true))->count(),
            'upcoming' => $campaigns->filter(static fn (MarketingCampaign $c): bool => $c->scheduleStatus($now) === MarketingCampaign::STATUS_UPCOMING)->count(),
            'inactive' => $campaigns->filter(static fn (MarketingCampaign $c): bool => in_array($c->scheduleStatus($now), [MarketingCampaign::STATUS_ENDED, MarketingCampaign::STATUS_FORCED_OFF], true))->count(),
        ];

        return view('admin.marketing.campaigns', [
            'title' => 'Quản lý Chiến dịch & Lịch Khuyến mãi',
            'campaigns' => $campaigns,
            'themeColors' => MarketingCampaign::THEME_COLORS,
            'campaignTypes' => MarketingCampaign::CAMPAIGN_TYPES,
            'scheduleModes' => MarketingCampaign::SCHEDULE_MODES,
            'recurrenceTypes' => MarketingCampaign::RECURRENCE_TYPES,
            'scheduleStats' => $scheduleStats,
            'candidateProducts' => $featuredCandidateProducts,
            'mediaPresets' => $this->bannerService->getAvailableMediaPresets(),
        ]);
    }

    /**
     * Tạo chiến dịch khuyến mãi mới (Hot Sale hoặc Back to School).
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

        $campaignType = $validated['campaign_type'] ?? MarketingCampaign::TYPE_HOT_SALE;
        $scheduleMode = $validated['schedule_mode'] ?? (
            ($request->has('is_active') && ! $request->boolean('is_active'))
                ? MarketingCampaign::MODE_FORCE_OFF
                : MarketingCampaign::MODE_AUTO
        );
        $startsAt = $this->parseScheduleDate($validated['starts_at'] ?? null);
        $expiresAt = $this->parseScheduleDate($validated['expires_at'] ?? null);
        [$recurrenceType, $recurrenceMonths] = $this->resolveRecurrenceInput($request, null);

        $campaign = new MarketingCampaign([
            'name' => $validated['name'],
            'slug' => $slug,
            'campaign_type' => $campaignType,
            'badge_text' => $validated['badge_text'] ?? null,
            'subtitle' => $validated['subtitle'] ?? null,
            'theme_color' => $validated['theme_color'],
            'default_discount_type' => $validated['default_discount_type'] ?? null,
            'default_discount_value' => isset($validated['default_discount_type']) && $validated['default_discount_type'] !== null && isset($validated['default_discount_value'])
                ? (float) $validated['default_discount_value']
                : null,
            'banner_image_url' => $bannerImageUrl,
            'link_url' => $validated['link_url'] ?? ($campaignType === MarketingCampaign::TYPE_BACK_TO_SCHOOL ? '/student-deals' : null),
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'schedule_mode' => $scheduleMode,
            'recurrence_type' => $recurrenceType,
            'recurrence_months' => $recurrenceMonths,
            'is_annual_recurring' => $recurrenceType === MarketingCampaign::RECURRENCE_YEARLY,
            'sort_order' => $sortOrder,
        ]);
        $campaign->is_active = $campaign->shouldBeActiveAt(now());
        $campaign->save();

        $this->flushMarketingCaches();

        return redirect()->route('admin.marketing.campaigns.index')
            ->with('success', "Đã tạo chiến dịch [{$campaign->name}] (Trạng thái: {$campaign->scheduleStatusLabel()})!");
    }

    /**
     * Cập nhật chiến dịch & lịch chạy.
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

        $campaignType = $validated['campaign_type'] ?? $campaign->resolvedCampaignType();
        $scheduleMode = $validated['schedule_mode'] ?? $campaign->resolvedScheduleMode();
        if (! $request->has('schedule_mode') && $request->has('is_active') && ! $request->boolean('is_active')) {
            $scheduleMode = MarketingCampaign::MODE_FORCE_OFF;
        }

        $startsAt = $this->parseScheduleDate($validated['starts_at'] ?? null);
        $expiresAt = $this->parseScheduleDate($validated['expires_at'] ?? null);
        [$recurrenceType, $recurrenceMonths] = $this->resolveRecurrenceInput($request, $campaign);

        $campaign->fill([
            'name' => $validated['name'],
            'campaign_type' => $campaignType,
            'badge_text' => $validated['badge_text'] ?? null,
            'subtitle' => $validated['subtitle'] ?? null,
            'theme_color' => $validated['theme_color'],
            'default_discount_type' => $validated['default_discount_type'] ?? null,
            'default_discount_value' => isset($validated['default_discount_type']) && $validated['default_discount_type'] !== null && isset($validated['default_discount_value'])
                ? (float) $validated['default_discount_value']
                : null,
            'banner_image_url' => $newImageUrl,
            'link_url' => $validated['link_url'] ?? null,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'schedule_mode' => $scheduleMode,
            'recurrence_type' => $recurrenceType,
            'recurrence_months' => $recurrenceMonths,
            'is_annual_recurring' => $recurrenceType === MarketingCampaign::RECURRENCE_YEARLY,
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : $campaign->sort_order,
        ]);
        $campaign->is_active = $campaign->shouldBeActiveAt(now());
        $campaign->save();

        if ($oldImageUrl !== $newImageUrl) {
            $this->bannerService->deleteStoredImage($oldImageUrl);
        }

        $this->flushMarketingCaches();

        return redirect()->route('admin.marketing.campaigns.index')
            ->with('success', "Đã cập nhật chiến dịch [{$campaign->name}] (Trạng thái: {$campaign->scheduleStatusLabel()})!");
    }

    /**
     * Chuyển nhanh chế độ chạy lịch: Tự động (auto) / Ép bật (force_on) / Ép tắt (force_off).
     */
    public function updateScheduleMode(Request $request, MarketingCampaign $campaign): RedirectResponse
    {
        $validated = $request->validate([
            'schedule_mode' => ['required', 'string', Rule::in(array_keys(MarketingCampaign::SCHEDULE_MODES))],
        ]);

        $campaign->schedule_mode = $validated['schedule_mode'];
        $campaign->is_active = $campaign->shouldBeActiveAt(now());
        $campaign->save();

        $this->flushMarketingCaches();

        $modeLabel = MarketingCampaign::SCHEDULE_MODES[$campaign->schedule_mode] ?? $campaign->schedule_mode;

        return redirect()->route('admin.marketing.campaigns.index')
            ->with('success', "Chiến dịch [{$campaign->name}] đã chuyển sang [{$modeLabel}] — Trạng thái hiện tại: {$campaign->scheduleStatusLabel()}.");
    }

    /**
     * Bật / Tắt nhanh chế độ lặp lại (hàng tháng / hàng năm) trực tiếp trên thẻ chiến dịch.
     */
    public function toggleAnnualRecurring(MarketingCampaign $campaign): RedirectResponse
    {
        $currentType = $campaign->resolvedRecurrenceType();

        if ($currentType === MarketingCampaign::RECURRENCE_MONTHLY) {
            $campaign->recurrence_type = MarketingCampaign::RECURRENCE_NONE;
            $campaign->recurrence_months = null;
            $campaign->is_annual_recurring = false;
            $campaign->save();
            $this->flushMarketingCaches();

            return redirect()->route('admin.marketing.campaigns.index')
                ->with('success', "Đã TẮT lặp lại theo tháng cho chiến dịch [{$campaign->name}].");
        }

        $nextValue = $currentType !== MarketingCampaign::RECURRENCE_YEARLY;

        if ($nextValue && ($campaign->starts_at === null || $campaign->expires_at === null)) {
            return redirect()->route('admin.marketing.campaigns.index')
                ->with('error', "Chiến dịch [{$campaign->name}] cần có đủ ngày Bắt đầu và Kết thúc trước khi bật Lặp lại hàng năm. Hãy bấm \"Sửa lịch\" để cấu hình.");
        }

        $campaign->recurrence_type = $nextValue
            ? MarketingCampaign::RECURRENCE_YEARLY
            : MarketingCampaign::RECURRENCE_NONE;
        $campaign->recurrence_months = null;
        $campaign->is_annual_recurring = $nextValue;

        if ($nextValue && $campaign->resolvedScheduleMode() === MarketingCampaign::MODE_AUTO) {
            $campaign->rolloverToNextWindow(now());
            $campaign->is_active = $campaign->shouldBeActiveAt(now());
        }

        $campaign->save();
        $this->flushMarketingCaches();

        $tz = (string) config('app.timezone', 'Asia/Ho_Chi_Minh');
        $message = $nextValue
            ? sprintf(
                'Đã BẬT lặp lại hàng năm cho [%s] (%s → %s mỗi năm).',
                $campaign->name,
                $campaign->starts_at->timezone($tz)->format('d/m H:i'),
                $campaign->expires_at->timezone($tz)->format('d/m H:i'),
            )
            : "Đã TẮT lặp lại hàng năm cho chiến dịch [{$campaign->name}].";

        return redirect()->route('admin.marketing.campaigns.index')
            ->with('success', $message);
    }

    /**
     * Kích hoạt chạy tay lệnh Cron đồng bộ lịch ngay lập tức từ Admin.
     */
    public function syncSchedules(): RedirectResponse
    {
        Artisan::call('marketing:sync-schedules');
        $output = trim((string) Artisan::output());

        $this->flushMarketingCaches();

        return redirect()->route('admin.marketing.campaigns.index')
            ->with('success', $output !== '' ? $output : 'Đã chạy đồng bộ lịch chiến dịch khuyến mãi.');
    }

    /**
     * Bật / Tắt nhanh chiến dịch (tương thích ngược: chuyển giữa force_on và force_off).
     */
    public function toggleStatus(MarketingCampaign $campaign): RedirectResponse
    {
        $currentlyActive = $campaign->shouldBeActiveAt(now());
        $campaign->schedule_mode = $currentlyActive
            ? MarketingCampaign::MODE_FORCE_OFF
            : MarketingCampaign::MODE_FORCE_ON;
        $campaign->is_active = ! $currentlyActive;
        $campaign->save();

        $this->flushMarketingCaches();

        $stateText = $campaign->is_active ? 'Đang bật thủ công' : 'Đang tắt thủ công';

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
        $this->flushMarketingCaches();

        return redirect()->route('admin.marketing.campaigns.index')
            ->with('success', "Đã xóa chiến dịch [{$name}] thành công!");
    }

    /**
     * Chuẩn hóa input chu kỳ lặp (hỗ trợ cả form mới recurrence_type + recurrence_months và tương thích ngược is_annual_recurring).
     *
     * @return array{0: string, 1: array<int, int>|null}
     */
    private function resolveRecurrenceInput(MarketingCampaignRequest $request, ?MarketingCampaign $existing): array
    {
        if ($request->has('recurrence_type')) {
            $type = trim((string) $request->input('recurrence_type', MarketingCampaign::RECURRENCE_NONE));
            if (! array_key_exists($type, MarketingCampaign::RECURRENCE_TYPES)) {
                $type = MarketingCampaign::RECURRENCE_NONE;
            }
        } elseif ($request->has('is_annual_recurring')) {
            $type = $request->boolean('is_annual_recurring')
                ? MarketingCampaign::RECURRENCE_YEARLY
                : MarketingCampaign::RECURRENCE_NONE;
        } else {
            $type = $existing?->resolvedRecurrenceType() ?? MarketingCampaign::RECURRENCE_NONE;
        }

        if ($type === MarketingCampaign::RECURRENCE_MONTHLY) {
            $months = MarketingCampaign::normalizeMonths($request->input('recurrence_months', $existing?->recurrence_months));

            return [$type, $months !== [] ? $months : range(1, 12)];
        }

        return [$type, null];
    }

    private function parseScheduleDate(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Carbon::parse($value, (string) config('app.timezone', 'Asia/Ho_Chi_Minh'));
    }

    private function flushMarketingCaches(): void
    {
        $this->homepageMarketingService->clearCache();
        $this->bannerService->clearCache();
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

        if (! $campaign->isBackToSchool() && $items !== []) {
            $productIds = array_map(static fn (array $row): int => (int) $row['product_id'], $items);
            $productsById = Product::query()->whereIn('id', $productIds)->get()->keyBy('id');

            $campaignDefaultType = is_string($campaign->default_discount_type) && $campaign->default_discount_type !== ''
                ? $campaign->default_discount_type
                : null;
            $campaignDefaultValue = $campaignDefaultType !== null && $campaign->default_discount_value !== null
                ? (float) $campaign->default_discount_value
                : null;

            foreach (array_values($items) as $row) {
                $product = $productsById->get((int) $row['product_id']);
                if ($product === null) {
                    continue;
                }

                $itemType = isset($row['discount_type']) && trim((string) $row['discount_type']) !== ''
                    ? trim((string) $row['discount_type'])
                    : null;
                $itemValue = $itemType !== null && isset($row['discount_value']) && $row['discount_value'] !== ''
                    ? (float) $row['discount_value']
                    : null;

                $effectiveType = $itemType ?? $campaignDefaultType;
                $effectiveValue = $itemType !== null ? $itemValue : $campaignDefaultValue;

                if ($effectiveType === null || $effectiveValue === null || $effectiveValue <= 0) {
                    throw ValidationException::withMessages([
                        'items' => "Sản phẩm [{$product->name}] chưa có mức giảm giá Hot Sale. Vui lòng đặt mức giảm mặc định cho chiến dịch hoặc nhập mức giảm riêng cho sản phẩm này.",
                    ]);
                }

                $currentPrice = (float) $product->current_price;
                if ($effectiveType === MarketingCampaign::DISCOUNT_FIXED_PRICE && $currentPrice > 0 && $effectiveValue >= $currentPrice) {
                    throw ValidationException::withMessages([
                        'items' => "Giá cố định Hot Sale của [{$product->name}] phải nhỏ hơn giá bán hiện tại (".number_format($currentPrice, 0, ',', '.').' đ).',
                    ]);
                }
            }
        }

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

        $this->flushMarketingCaches();

        return redirect()->route('admin.marketing.campaigns.index')
            ->with('success', "Đã cập nhật danh sách sản phẩm cho chiến dịch [{$campaign->name}]!");
    }
}
