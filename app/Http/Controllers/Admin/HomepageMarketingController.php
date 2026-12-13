<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\MarketingShortcut;
use App\Services\BannerService;
use App\Services\HomepageMarketingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HomepageMarketingController extends Controller
{
    public function __construct(
        protected HomepageMarketingService $marketingService,
        protected BannerService $bannerService
    ) {}

    /**
     * Giao diện quản trị bố cục các khối trang chủ & lối tắt tiếp thị.
     */
    public function index(): View
    {
        $this->marketingService->ensureDefaultSectionsExist();

        $sections = HomepageSection::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $shortcuts = MarketingShortcut::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.marketing.homepage', [
            'title' => 'Bố cục & Lối tắt Trang chủ',
            'sections' => $sections,
            'shortcuts' => $shortcuts,
            'badgeColors' => MarketingShortcut::BADGE_COLORS,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']),
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    /**
     * Cập nhật tiêu đề, mô tả và trạng thái hiển thị của một khối trang chủ.
     */
    public function updateSection(Request $request, HomepageSection $section): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'is_visible' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề khối hiển thị.',
        ]);

        $section->update([
            'title' => trim($validated['title']),
            'subtitle' => isset($validated['subtitle']) && trim((string) $validated['subtitle']) !== ''
                ? trim((string) $validated['subtitle'])
                : null,
            'is_visible' => $request->has('is_visible') ? $request->boolean('is_visible') : $section->is_visible,
        ]);

        return redirect()->route('admin.marketing.homepage.index')
            ->with('success', "Đã cập nhật cấu hình khối [{$section->title}].");
    }

    /**
     * Lưu thứ tự các khối trang chủ qua kéo thả (AJAX).
     */
    public function reorderSections(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer', 'distinct', 'exists:homepage_sections,id'],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach (array_values($validated['order']) as $index => $sectionId) {
                HomepageSection::query()
                    ->whereKey((int) $sectionId)
                    ->update(['sort_order' => $index + 1]);
            }
        });

        $this->marketingService->clearCache();

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu thứ tự bố cục trang chủ thành công!',
        ]);
    }

    /**
     * Thêm lối tắt khuyến mãi nhanh (Quick Promo Shortcut).
     */
    public function storeShortcut(Request $request): RedirectResponse
    {
        $validated = $this->validateShortcut($request);

        $sortOrder = isset($validated['sort_order'])
            ? (int) $validated['sort_order']
            : ((int) MarketingShortcut::query()->max('sort_order')) + 1;

        $shortcut = MarketingShortcut::create([
            'title' => $validated['title'],
            'icon_class' => $validated['icon_class'] ?? 'fa-solid fa-bolt',
            'image_url' => $validated['image_url'] ?? null,
            'badge_text' => $validated['badge_text'] ?? null,
            'badge_color' => $validated['badge_color'],
            'link_url' => $validated['link_url'],
            'sort_order' => $sortOrder,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()->route('admin.marketing.homepage.index')
            ->with('success', "Đã thêm lối tắt [{$shortcut->title}] thành công!");
    }

    /**
     * Cập nhật lối tắt khuyến mãi.
     */
    public function updateShortcut(Request $request, MarketingShortcut $shortcut): RedirectResponse
    {
        $validated = $this->validateShortcut($request);

        $shortcut->update([
            'title' => $validated['title'],
            'icon_class' => $validated['icon_class'] ?? 'fa-solid fa-bolt',
            'image_url' => $validated['image_url'] ?? null,
            'badge_text' => $validated['badge_text'] ?? null,
            'badge_color' => $validated['badge_color'],
            'link_url' => $validated['link_url'],
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : $shortcut->sort_order,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $shortcut->is_active,
        ]);

        return redirect()->route('admin.marketing.homepage.index')
            ->with('success', "Đã cập nhật lối tắt [{$shortcut->title}]!");
    }

    /**
     * Bật / Tắt nhanh lối tắt khuyến mãi.
     */
    public function toggleShortcut(MarketingShortcut $shortcut): RedirectResponse
    {
        $shortcut->update(['is_active' => ! $shortcut->is_active]);

        return redirect()->route('admin.marketing.homepage.index')
            ->with('success', "Đã chuyển trạng thái lối tắt [{$shortcut->title}].");
    }

    /**
     * Sắp xếp lại thứ tự lối tắt (AJAX).
     */
    public function reorderShortcuts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer', 'distinct', 'exists:marketing_shortcuts,id'],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach (array_values($validated['order']) as $index => $shortcutId) {
                MarketingShortcut::query()
                    ->whereKey((int) $shortcutId)
                    ->update(['sort_order' => $index + 1]);
            }
        });

        $this->marketingService->clearCache();

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật thứ tự lối tắt!',
        ]);
    }

    /**
     * Xóa lối tắt khuyến mãi.
     */
    public function destroyShortcut(MarketingShortcut $shortcut): RedirectResponse
    {
        $title = $shortcut->title;
        $shortcut->delete();

        return redirect()->route('admin.marketing.homepage.index')
            ->with('success', "Đã xóa lối tắt [{$title}]!");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateShortcut(Request $request): array
    {
        $safeUrlRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if (! is_string($value) || ! $this->bannerService->isSafeUrl($value)) {
                $fail('Đường dẫn liên kết phải bắt đầu bằng /, # (ví dụ #ai-chat) hoặc URL http/https hợp lệ.');
            }
        };

        return $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'icon_class' => ['nullable', 'string', 'max:80'],
            'image_url' => ['nullable', 'string', 'max:2048', $safeUrlRule],
            'badge_text' => ['nullable', 'string', 'max:30'],
            'badge_color' => ['required', 'string', Rule::in(array_keys(MarketingShortcut::BADGE_COLORS))],
            'link_url' => ['required', 'string', 'max:2048', $safeUrlRule],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Vui lòng nhập tên lối tắt.',
            'link_url.required' => 'Vui lòng nhập đường dẫn liên kết.',
        ]);
    }
}
