<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MarketingVideoRequest;
use App\Models\MarketingVideo;
use App\Models\Product;
use App\Services\MarketingVideoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class MarketingVideoController extends Controller
{
    public function __construct(
        protected MarketingVideoService $videoService
    ) {}

    /**
     * Giao diện quản trị Video Review & YouTube Shorts.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $query = MarketingVideo::query()
            ->with(['product:id,name,slug,sku_master,base_price,sale_price', 'product.images'])
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('youtube_id', 'like', "%{$search}%")
                    ->orWhere('channel_name', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $videos = $query->paginate(20)->withQueryString();

        $candidateProducts = Product::query()
            ->where('is_active', true)
            ->with('images')
            ->orderByDesc('total_sold')
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name', 'sku_master', 'base_price', 'sale_price']);

        $stats = [
            'total' => MarketingVideo::query()->count(),
            'active' => MarketingVideo::query()->where('is_active', true)->count(),
            'views' => (int) MarketingVideo::query()->sum('views_count'),
            'next_sort_order' => ((int) MarketingVideo::query()->max('sort_order')) + 1,
        ];

        return view('admin.marketing.videos', [
            'title' => 'Video Review & YouTube Shorts',
            'videos' => $videos,
            'candidateProducts' => $candidateProducts,
            'stats' => $stats,
            'search' => $search,
            'status' => $status,
            'defaultChannelId' => (string) config('services.youtube_shorts.default_channel_id', ''),
        ]);
    }

    /**
     * Thêm mới một video YouTube / YouTube Shorts.
     */
    public function store(MarketingVideoRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $youtubeId = (string) $this->videoService->extractYoutubeId((string) $validated['video_url']);

        $thumbnailUrl = $validated['thumbnail_url'] ?? null;
        if ($request->hasFile('thumbnail_file')) {
            $thumbnailUrl = $this->videoService->storeUploadedThumbnail($request->file('thumbnail_file'));
        }

        $nextOrder = ((int) MarketingVideo::query()->max('sort_order')) + 1;

        MarketingVideo::create([
            'title' => $validated['title'],
            'video_url' => $validated['video_url'],
            'youtube_id' => $youtubeId,
            'thumbnail_url' => $thumbnailUrl,
            'channel_name' => $validated['channel_name'] ?? 'D&D Review',
            'badge_text' => $validated['badge_text'] ?? 'SHORTS',
            'duration_label' => $validated['duration_label'] ?? null,
            'product_id' => $validated['product_id'] ?? null,
            'is_short' => $request->has('is_short') ? $request->boolean('is_short') : true,
            'source_type' => MarketingVideo::SOURCE_MANUAL,
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : $nextOrder,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->videoService->clearCache();

        return redirect()->route('admin.marketing.videos.index')
            ->with('success', 'Đã thêm video YouTube Shorts mới vào trang chủ.');
    }

    /**
     * Cập nhật thông tin video.
     */
    public function update(MarketingVideoRequest $request, MarketingVideo $video): RedirectResponse
    {
        $validated = $request->validated();
        $youtubeId = (string) $this->videoService->extractYoutubeId((string) $validated['video_url']);

        $oldThumbnail = $video->thumbnail_url;
        $thumbnailUrl = $validated['thumbnail_url'] ?? $oldThumbnail;

        if ($request->boolean('remove_thumbnail') && ! $request->hasFile('thumbnail_file')) {
            $this->videoService->deleteStoredThumbnail($oldThumbnail);
            $thumbnailUrl = null;
        }

        if ($request->hasFile('thumbnail_file')) {
            $newPath = $this->videoService->storeUploadedThumbnail($request->file('thumbnail_file'));
            $this->videoService->deleteStoredThumbnail($oldThumbnail);
            $thumbnailUrl = $newPath;
        }

        $video->update([
            'title' => $validated['title'],
            'video_url' => $validated['video_url'],
            'youtube_id' => $youtubeId,
            'thumbnail_url' => $thumbnailUrl,
            'channel_name' => $validated['channel_name'] ?? null,
            'badge_text' => $validated['badge_text'] ?? null,
            'duration_label' => $validated['duration_label'] ?? null,
            'product_id' => $validated['product_id'] ?? null,
            'is_short' => $request->boolean('is_short', true),
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : $video->sort_order,
            'is_active' => $request->boolean('is_active', false),
        ]);

        $this->videoService->clearCache();

        return redirect()->route('admin.marketing.videos.index')
            ->with('success', "Đã cập nhật video [{$video->title}].");
    }

    /**
     * Bật/tắt trạng thái hiển thị video.
     */
    public function toggleStatus(MarketingVideo $video): RedirectResponse
    {
        $video->update(['is_active' => ! $video->is_active]);
        $this->videoService->clearCache();

        $label = $video->is_active ? 'hiển thị' : 'tạm ẩn';

        return back()->with('success', "Đã chuyển video [{$video->title}] sang trạng thái {$label}.");
    }

    /**
     * Lưu thứ tự hiển thị qua kéo thả AJAX.
     */
    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer', 'distinct', 'exists:marketing_videos,id'],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach (array_values($validated['order']) as $index => $videoId) {
                MarketingVideo::query()
                    ->whereKey((int) $videoId)
                    ->update(['sort_order' => $index + 1]);
            }
        });

        $this->videoService->clearCache();

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật thứ tự Video Review & Shorts!',
        ]);
    }

    /**
     * Xóa video khỏi danh sách quản trị.
     */
    public function destroy(MarketingVideo $video): RedirectResponse
    {
        $title = $video->title;
        $this->videoService->deleteStoredThumbnail($video->thumbnail_url);
        $video->delete();

        $this->videoService->clearCache();

        return back()->with('success', "Đã xóa video [{$title}].");
    }

    /**
     * Lấy thông tin thật (tiêu đề, kênh, thumbnail) từ YouTube oEmbed cho Admin Preview.
     */
    public function inspect(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'video_url' => ['required', 'string', 'max:500'],
        ], [
            'video_url.required' => 'Vui lòng dán liên kết YouTube cần kiểm tra.',
        ]);

        try {
            $metadata = $this->videoService->fetchVideoMetadata((string) $validated['video_url']);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $metadata,
        ]);
    }

    /**
     * Đồng bộ tự động các video mới nhất từ Atom RSS Feed công khai của Kênh YouTube.
     */
    public function syncRss(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'channel_input' => ['required', 'string', 'max:255'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:15'],
        ], [
            'channel_input.required' => 'Vui lòng nhập Channel ID (dạng UC...) hoặc link youtube.com/channel/UC...',
        ]);

        try {
            $result = $this->videoService->syncFromChannelFeed(
                (string) $validated['channel_input'],
                (int) ($validated['limit'] ?? 8)
            );
        } catch (Throwable $e) {
            return redirect()->route('admin.marketing.videos.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('admin.marketing.videos.index')
            ->with(
                'success',
                "Đã đồng bộ từ kênh [{$result['channel_title']}]: thêm {$result['imported']} video mới, bỏ qua {$result['skipped']} video đã có."
            );
    }
}
