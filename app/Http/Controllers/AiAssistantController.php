<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\GeminiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AiAssistantController extends Controller
{
    public function __construct(
        protected GeminiService $geminiService
    ) {}

    /**
     * API Chatbot tương tác thời gian thực
     */
    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'session_id' => ['nullable', 'string', 'max:255'],
        ]);

        $sessionId = ! empty($validated['session_id'])
            ? (string) $validated['session_id']
            : ($request->hasSession() ? $request->session()->getId() : (string) Str::uuid());
        $userId = $request->user()?->id;

        $actorKey = $userId !== null ? 'u:'.$userId : 'ip:'.$request->ip();
        $dedupeKey = 'ai_chat_dedupe:'.sha1($actorKey.'|'.$sessionId.'|'.($validated['product_id'] ?? '0').'|'.mb_strtolower(trim($validated['message'])));
        if (! Cache::add($dedupeKey, true, now()->addSeconds(3))) {
            return response()->json([
                'success' => false,
                'message' => 'Tin nhắn này vừa được gửi. Vui lòng đợi vài giây trước khi gửi lại.',
                'retry_after' => 3,
            ], 429);
        }

        $product = ! empty($validated['product_id'])
            ? Product::with(['brand', 'category', 'productSpecifications.specification'])->find($validated['product_id'])
            : null;

        $reply = $this->geminiService->chatWithContext(
            userMessage: $validated['message'],
            sessionId: $sessionId,
            userId: $userId,
            product: $product
        );

        return response()->json([
            'success' => true,
            'reply' => $reply,
            'session_id' => $sessionId,
        ]);
    }

    /**
     * API lấy thông tin tóm tắt của sản phẩm để hiển thị ngữ cảnh trong khung chat AI
     */
    public function productContext(int $productId): JsonResponse
    {
        $product = Product::query()
            ->with(['brand', 'category', 'images', 'productSpecifications.specification'])
            ->where('is_active', true)
            ->findOrFail($productId);

        $specs = $product->productSpecifications
            ->take(6)
            ->map(function ($specValue): ?array {
                $value = trim((string) $specValue->value_text);
                if ($value === '') {
                    return null;
                }

                $unit = $specValue->specification?->unit ? ' '.$specValue->specification->unit : '';

                return [
                    'name' => (string) ($specValue->specification?->name ?? 'Thông số'),
                    'value' => $value.$unit,
                ];
            })
            ->filter()
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'url' => route('products.show', $product->slug),
                'brand' => $product->brand?->name,
                'category' => $product->category?->name,
                'price_formatted' => number_format($product->current_price, 0, ',', '.').'đ',
                'screen_size' => $product->screen_size !== null ? (string) (float) $product->screen_size : null,
                'weight_grams' => $product->weight_grams,
                'battery_mah' => $product->battery_mah,
                'battery_wh' => $product->battery_wh !== null ? (string) (float) $product->battery_wh : null,
                'warranty_months' => $product->warranty_months,
                'image_url' => $product->images->first()?->image_url ?? '/images/placeholder.svg',
                'specs' => $specs,
            ],
        ]);
    }

    /**
     * API tạo tóm tắt thông số sản phẩm (AI Summary)
     */
    public function summary(int $productId): JsonResponse
    {
        $product = Product::findOrFail($productId);
        $summary = $this->geminiService->generateProductSummary($product);

        $product->update([
            'ai_summary' => $summary,
        ]);

        return response()->json([
            'success' => true,
            'summary' => $summary,
        ]);
    }

    /**
     * API tạo tóm tắt AI Summary xem trước từ form Admin trước khi lưu sản phẩm mới
     */
    public function previewSummary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'base_price' => ['nullable', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'warranty_months' => ['nullable', 'integer', 'min:0'],
            'weight_grams' => ['nullable', 'integer', 'min:0'],
            'battery_mah' => ['nullable', 'integer', 'min:0'],
            'battery_wh' => ['nullable', 'numeric', 'min:0'],
            'screen_size' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'specs' => ['nullable', 'array'],
        ]);

        $summary = $this->geminiService->previewProductSummary($validated);

        return response()->json([
            'success' => true,
            'summary' => $summary,
        ]);
    }

    /**
     * API tự động sinh bài viết mô tả sản phẩm (Dành cho Admin)
     */
    public function generateDescription(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:100'],
            'specs' => ['nullable', 'array'],
        ]);

        $description = $this->geminiService->generateProductDescription(
            productName: $validated['product_name'],
            brand: $validated['brand'] ?? '',
            specs: $validated['specs'] ?? []
        );

        return response()->json([
            'success' => true,
            'description' => $description,
        ]);
    }
}
