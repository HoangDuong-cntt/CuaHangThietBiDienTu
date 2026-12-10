<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TechNewsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TechNewsApiController extends Controller
{
    public function __construct(
        protected TechNewsService $techNewsService,
    ) {}

    /**
     * Trả về danh sách tin tức công nghệ mới nhất cho slider trang chủ.
     */
    public function index(Request $request): JsonResponse
    {
        $limit = (int) $request->query('limit', 9);
        $payload = $this->techNewsService->latest($limit);

        return response()->json([
            'success' => true,
            'source' => $payload['source'],
            'updated_at' => $payload['updated_at'],
            'items' => $payload['items'],
        ]);
    }
}
