<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Services\BannerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function __construct(protected BannerService $bannerService) {}

    /**
     * Danh sách Banner quảng cáo & công cụ lọc/sắp xếp theo vị trí.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $schedule = (string) $request->query('schedule', '');
        $placement = (string) $request->query('placement', '');

        $query = Banner::query()
            ->with(['category:id,name,slug', 'coupon:id,code,discount_type,discount_value'])
            ->orderBy('placement', 'asc')
            ->orderBy('sort_order', 'asc')
            ->orderByDesc('id');

        if ($placement !== '' && array_key_exists($placement, Banner::PLACEMENT_LABELS)) {
            $query->where('placement', $placement);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('tab_label', 'like', "%{$search}%")
                    ->orWhere('badge_text', 'like', "%{$search}%")
                    ->orWhere('subtitle', 'like', "%{$search}%")
                    ->orWhere('link_url', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if (in_array($schedule, ['live', 'scheduled', 'expired', 'inactive'], true)) {
            $query->scheduleState($schedule);
        }

        $perPage = ($placement !== '' && $search === '' && $status === '' && $schedule === '') ? 50 : 24;
        $banners = $query->paginate($perPage)->withQueryString();

        $nextOrderTargetPlacement = ($placement !== '' && array_key_exists($placement, Banner::PLACEMENT_LABELS))
            ? $placement
            : Banner::PLACEMENT_HERO_MAIN;

        $placementCounts = Banner::query()
            ->selectRaw('placement, COUNT(*) as total')
            ->groupBy('placement')
            ->pluck('total', 'placement')
            ->all();

        $totalImpressions = (int) Banner::query()->sum('impressions_count');
        $totalClicks = (int) Banner::query()->sum('clicks_count');

        $stats = [
            'total' => Banner::query()->count(),
            'active' => Banner::query()->where('is_active', true)->count(),
            'inactive' => Banner::query()->where('is_active', false)->count(),
            'live' => Banner::query()->scheduleState('live')->count(),
            'scheduled' => Banner::query()->scheduleState('scheduled')->count(),
            'expired' => Banner::query()->scheduleState('expired')->count(),
            'total_impressions' => $totalImpressions,
            'total_clicks' => $totalClicks,
            'avg_ctr' => $totalImpressions > 0 ? round(($totalClicks / $totalImpressions) * 100, 2) : 0.0,
            'next_sort_order' => ((int) Banner::query()->where('placement', $nextOrderTargetPlacement)->max('sort_order')) + 1,
        ];

        foreach (array_keys(Banner::PLACEMENT_LABELS) as $key) {
            $stats[$key] = (int) ($placementCounts[$key] ?? 0);
        }

        return view('admin.banners.index', [
            'title' => 'Quản lý Banner & Tiếp thị',
            'banners' => $banners,
            'stats' => $stats,
            'search' => $search,
            'status' => $status,
            'schedule' => $schedule,
            'placement' => $placement,
            'placementLabels' => Banner::PLACEMENT_LABELS,
            'themePresets' => Banner::THEME_PRESETS,
            'popupFrequencies' => Banner::POPUP_FREQUENCIES,
            'popupScopes' => Banner::POPUP_SCOPES,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug', 'parent_id']),
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'quickProducts' => Product::query()->where('is_active', true)->orderByDesc('total_sold')->limit(20)->get(['id', 'name', 'slug']),
            'coupons' => Coupon::query()->active()->orderByDesc('id')->get(['id', 'code', 'discount_type', 'discount_value']),
            'mediaPresets' => $this->bannerService->getAvailableMediaPresets(),
        ]);
    }

    /**
     * Tạo mới Banner quảng cáo.
     */
    public function store(BannerRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $imageUrl = $validated['image_url'] ?? null;
        if ($request->hasFile('image')) {
            $imageUrl = $this->bannerService->storeUploadedImage($request->file('image'));
        }

        $mobileImageUrl = $validated['mobile_image_url'] ?? null;
        if ($request->hasFile('image_mobile')) {
            $mobileImageUrl = $this->bannerService->storeUploadedImage($request->file('image_mobile'));
        }

        $targetPlacement = $validated['placement'];
        $sortOrder = isset($validated['sort_order'])
            ? (int) $validated['sort_order']
            : ((int) Banner::query()->where('placement', $targetPlacement)->max('sort_order')) + 1;

        $banner = Banner::create([
            'placement' => $targetPlacement,
            'category_id' => $validated['category_id'] ?? null,
            'coupon_id' => $validated['coupon_id'] ?? null,
            'title' => $validated['title'],
            'alt_text' => $validated['alt_text'] ?? null,
            'tab_label' => $validated['tab_label'] ?? null,
            'badge_text' => $validated['badge_text'] ?? null,
            'subtitle' => $validated['subtitle'] ?? null,
            'image_url' => (string) ($imageUrl ?: '/images/placeholder.svg'),
            'mobile_image_url' => $mobileImageUrl,
            'link_url' => $validated['link_url'] ?? null,
            'open_in_new_tab' => $request->has('open_in_new_tab') ? $request->boolean('open_in_new_tab') : false,
            'cta_text' => $validated['cta_text'] ?? null,
            'sort_order' => $sortOrder,
            'show_overlay' => $request->has('show_overlay') ? $request->boolean('show_overlay') : true,
            'theme_preset' => $validated['theme_preset'] ?? 'default',
            'bg_color' => $validated['bg_color'] ?? null,
            'text_color' => $validated['text_color'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'starts_at' => $validated['starts_at'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'display_delay_seconds' => isset($validated['display_delay_seconds']) ? (int) $validated['display_delay_seconds'] : 2,
            'popup_frequency' => $validated['popup_frequency'] ?? 'once_per_day',
            'popup_scope' => $validated['popup_scope'] ?? 'home',
        ]);

        return redirect()->route('admin.banners.index', ['placement' => $banner->placement])
            ->with('success', "Đã tạo banner [{$banner->title}] thành công!");
    }

    /**
     * Cập nhật thông tin Banner quảng cáo.
     */
    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $validated = $request->validated();
        $oldImageUrl = $banner->image_url;
        $newImageUrl = $validated['image_url'] ?? $oldImageUrl;

        if ($request->hasFile('image')) {
            $newImageUrl = $this->bannerService->storeUploadedImage($request->file('image'));
        }

        $oldMobileImageUrl = $banner->mobile_image_url;
        $newMobileImageUrl = $request->has('mobile_image_url')
            ? ($validated['mobile_image_url'] ?? null)
            : $oldMobileImageUrl;

        if ($request->boolean('remove_mobile_image') && ! $request->hasFile('image_mobile')) {
            $newMobileImageUrl = null;
        }

        if ($request->hasFile('image_mobile')) {
            $newMobileImageUrl = $this->bannerService->storeUploadedImage($request->file('image_mobile'));
        }

        $banner->update([
            'placement' => $validated['placement'],
            'category_id' => $request->has('category_id') ? ($validated['category_id'] ?? null) : $banner->category_id,
            'coupon_id' => $request->has('coupon_id') ? ($validated['coupon_id'] ?? null) : $banner->coupon_id,
            'title' => $validated['title'],
            'alt_text' => $request->has('alt_text') ? ($validated['alt_text'] ?? null) : $banner->alt_text,
            'tab_label' => $validated['tab_label'] ?? null,
            'badge_text' => $validated['badge_text'] ?? null,
            'subtitle' => $validated['subtitle'] ?? null,
            'image_url' => (string) ($newImageUrl ?: '/images/placeholder.svg'),
            'mobile_image_url' => $newMobileImageUrl,
            'link_url' => $validated['link_url'] ?? null,
            'open_in_new_tab' => $request->has('open_in_new_tab') ? $request->boolean('open_in_new_tab') : $banner->open_in_new_tab,
            'cta_text' => $validated['cta_text'] ?? null,
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : $banner->sort_order,
            'show_overlay' => $request->has('show_overlay') ? $request->boolean('show_overlay') : $banner->show_overlay,
            'theme_preset' => $validated['theme_preset'] ?? $banner->theme_preset,
            'bg_color' => $request->has('bg_color') ? ($validated['bg_color'] ?? null) : $banner->bg_color,
            'text_color' => $request->has('text_color') ? ($validated['text_color'] ?? null) : $banner->text_color,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $banner->is_active,
            'starts_at' => $validated['starts_at'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'display_delay_seconds' => isset($validated['display_delay_seconds']) ? (int) $validated['display_delay_seconds'] : $banner->display_delay_seconds,
            'popup_frequency' => $validated['popup_frequency'] ?? $banner->popup_frequency,
            'popup_scope' => $validated['popup_scope'] ?? ($banner->popup_scope ?: 'home'),
        ]);

        if ($oldImageUrl !== $newImageUrl) {
            $this->bannerService->deleteStoredImage($oldImageUrl);
        }

        if ($oldMobileImageUrl !== $newMobileImageUrl) {
            $this->bannerService->deleteStoredImage($oldMobileImageUrl);
        }

        return redirect()->route('admin.banners.index', ['placement' => $banner->placement])
            ->with('success', "Đã cập nhật banner [{$banner->title}] thành công!");
    }

    /**
     * Bật / Tắt nhanh trạng thái hiển thị của Banner.
     */
    public function toggleStatus(Banner $banner): RedirectResponse
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        $statusText = $banner->is_active ? 'Hiển thị' : 'Tạm ẩn';

        return redirect()->route('admin.banners.index', ['placement' => $banner->placement])
            ->with('success', "Đã chuyển banner [{$banner->title}] sang trạng thái {$statusText}.");
    }

    /**
     * Nhân bản một Banner sẵn có để tạo chiến dịch nhanh.
     */
    public function duplicate(Banner $banner): RedirectResponse
    {
        $copy = $this->bannerService->duplicateBanner($banner);

        return redirect()->route('admin.banners.index', ['placement' => $copy->placement])
            ->with('success', "Đã nhân bản banner [{$copy->title}] (tạm ẩn để bạn chỉnh sửa trước khi bật).");
    }

    /**
     * Đặt lại bộ đếm lượt xem & lượt click của Banner.
     */
    public function resetMetrics(Banner $banner): RedirectResponse
    {
        $banner->update([
            'impressions_count' => 0,
            'clicks_count' => 0,
        ]);

        return redirect()->route('admin.banners.index', ['placement' => $banner->placement])
            ->with('success', "Đã đặt lại số liệu thống kê của banner [{$banner->title}].");
    }

    /**
     * Thao tác hàng loạt: bật, ẩn hoặc xóa nhiều Banner cùng lúc.
     */
    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['activate', 'deactivate', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'exists:banners,id'],
        ], [
            'action.required' => 'Vui lòng chọn hành động cần thực hiện.',
            'ids.required' => 'Vui lòng chọn ít nhất 1 banner.',
        ]);

        $banners = Banner::query()->whereIn('id', $validated['ids'])->get();
        $count = $banners->count();

        if ($validated['action'] === 'activate') {
            Banner::query()->whereIn('id', $validated['ids'])->update(['is_active' => true]);
            $this->bannerService->clearCache();
            $message = "Đã kích hoạt hiển thị {$count} banner được chọn.";
        } elseif ($validated['action'] === 'deactivate') {
            Banner::query()->whereIn('id', $validated['ids'])->update(['is_active' => false]);
            $this->bannerService->clearCache();
            $message = "Đã tạm ẩn {$count} banner được chọn.";
        } else {
            foreach ($banners as $banner) {
                $imageUrl = $banner->image_url;
                $mobileUrl = $banner->mobile_image_url;
                $banner->delete();
                $this->bannerService->deleteStoredImage($imageUrl);
                $this->bannerService->deleteStoredImage($mobileUrl);
            }
            $message = "Đã xóa {$count} banner được chọn.";
        }

        return back()->with('success', $message);
    }

    /**
     * Cập nhật thứ tự hiển thị Banner bằng kéo thả (AJAX).
     */
    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer', 'distinct', 'exists:banners,id'],
        ], [
            'order.required' => 'Danh sách thứ tự banner không hợp lệ.',
            'order.*.exists' => 'Một hoặc nhiều banner không tồn tại.',
        ]);

        DB::transaction(function () use ($validated): void {
            foreach (array_values($validated['order']) as $index => $bannerId) {
                Banner::query()
                    ->whereKey((int) $bannerId)
                    ->update(['sort_order' => $index + 1]);
            }
        });

        $this->bannerService->clearCache();

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu thứ tự hiển thị banner thành công!',
        ]);
    }

    /**
     * Xóa vĩnh viễn Banner khỏi hệ thống.
     */
    public function destroy(Banner $banner): RedirectResponse
    {
        $title = $banner->title;
        $imageUrl = $banner->image_url;
        $mobileImageUrl = $banner->mobile_image_url;

        $placement = $banner->placement;
        $banner->delete();
        $this->bannerService->deleteStoredImage($imageUrl);
        $this->bannerService->deleteStoredImage($mobileImageUrl);

        return redirect()->route('admin.banners.index', ['placement' => $placement])
            ->with('success', "Đã xóa banner [{$title}] thành công!");
    }
}
