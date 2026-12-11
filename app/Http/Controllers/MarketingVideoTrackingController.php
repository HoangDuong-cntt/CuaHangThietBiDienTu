<?php

namespace App\Http\Controllers;

use App\Models\MarketingVideo;
use App\Services\MarketingVideoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MarketingVideoTrackingController extends Controller
{
    public function __construct(
        protected MarketingVideoService $videoService
    ) {}

    /**
     * Ghi nhận lượt mở xem Video Review / Shorts trên Trang chủ (có chống spam / bot).
     */
    public function recordView(Request $request, MarketingVideo $video): JsonResponse
    {
        if (! $video->is_active) {
            return response()->json(['success' => true, 'counted' => false]);
        }

        $ua = strtolower((string) $request->userAgent());
        $isBot = $ua === '' || preg_match('/bot|crawl|spider|slurp|headless/i', $ua);
        if ($isBot) {
            return response()->json(['success' => true, 'counted' => false]);
        }

        $sessionId = $request->hasSession() ? $request->session()->getId() : '';
        $fingerprint = $sessionId !== '' ? $sessionId : (string) $request->ip();
        if ($fingerprint !== '') {
            $dedupeKey = 'video_view:'.$video->id.':'.sha1($fingerprint);
            if (! Cache::add($dedupeKey, 1, now()->addMinutes(5))) {
                return response()->json(['success' => true, 'counted' => false]);
            }
        }

        $video->increment('views_count');
        $this->videoService->clearCache();

        return response()->json(['success' => true, 'counted' => true]);
    }
}
