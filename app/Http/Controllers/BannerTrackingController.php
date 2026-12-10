<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Services\BannerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BannerTrackingController extends Controller
{
    public function __construct(protected BannerService $bannerService) {}

    /**
     * Ghi nhận lượt click vào banner đang chạy và chuyển hướng an toàn tới trang đích.
     */
    public function redirect(Request $request, Banner $banner): RedirectResponse
    {
        if ($banner->scheduleState() === 'live') {
            $fingerprint = ($request->user()?->getKey() ?: 'guest').'|'.$request->ip();
            $this->bannerService->recordClick($banner, $request->userAgent(), $fingerprint);
        }

        $target = $banner->link_url;
        if ((! is_string($target) || trim($target) === '') && $banner->category_id !== null) {
            $banner->loadMissing('category:id,slug');
            if ($banner->category !== null) {
                $target = route('shop.index', ['category' => $banner->category->slug], false);
            }
        }

        if (! is_string($target) || trim($target) === '' || ! $this->bannerService->isSafeUrl($target)) {
            return redirect()->route('home');
        }

        $trimmed = trim($target);
        if (str_starts_with($trimmed, '/')) {
            return redirect()->to($trimmed);
        }

        return redirect()->away($trimmed);
    }

    /**
     * Ghi nhận hàng loạt lượt hiển thị thực tế khi banner xuất hiện trong viewport.
     */
    public function trackImpressions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'banner_ids' => ['required', 'array', 'min:1', 'max:20'],
            'banner_ids.*' => ['required', 'integer', 'min:1'],
        ]);

        $fingerprint = ($request->user()?->getKey() ?: 'guest').'|'.$request->ip();
        $recorded = $this->bannerService->recordImpressions(
            $validated['banner_ids'],
            $request->userAgent(),
            $fingerprint
        );

        return response()->json([
            'success' => true,
            'recorded' => $recorded,
        ]);
    }
}
