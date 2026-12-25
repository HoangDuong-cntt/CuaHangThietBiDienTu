<?php

namespace App\Services;

use App\Models\AiChatLog;
use App\Models\Product;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    protected ?string $apiKey;

    protected string $model;

    protected ?string $fallbackModel;

    protected bool $lastCallRateLimited = false;

    protected string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models';

    public function __construct()
    {
        $this->apiKey = Config::get('services.gemini.api_key');
        $this->model = (string) Config::get('services.gemini.model', 'gemini-2.5-flash-lite');
        $this->fallbackModel = Config::get('services.gemini.fallback_model');
    }

    protected function resolvedApiKey(): ?string
    {
        $configured = Config::get('services.gemini.api_key');

        if ($configured !== null) {
            return $configured !== '' ? (string) $configured : null;
        }

        return ! empty($this->apiKey) ? (string) $this->apiKey : null;
    }

    /**
     * Lấy danh sách tối đa 2 model từ cấu hình: model chính và 1 model dự phòng.
     *
     * @return list<string>
     */
    protected function resolvedModels(): array
    {
        $primary = trim((string) (Config::get('services.gemini.model') ?: $this->model));
        $fallback = trim((string) (Config::get('services.gemini.fallback_model') ?: ($this->fallbackModel ?? '')));

        return array_values(array_unique(array_filter([$primary, $fallback])));
    }

    /**
     * Tóm tắt sản phẩm bằng AI: Ưu điểm, Nhược điểm, Đối tượng phù hợp
     *
     * @return array{pros: array<string>, cons: array<string>, target_users: string}
     */
    public function generateProductSummary(Product $product): array
    {
        return $this->resolveSummary([
            'name' => $product->name,
            'brand' => $product->brand?->name,
            'category' => $product->category?->name,
            'category_id' => $product->category_id,
            'base_price' => $product->base_price,
            'sale_price' => $product->sale_price,
            'warranty_months' => $product->warranty_months,
            'weight_grams' => $product->weight_grams,
            'battery_mah' => $product->battery_mah,
            'battery_wh' => $product->battery_wh,
            'screen_size' => $product->screen_size,
            'specs_text' => $this->buildSpecsText($product),
            'description' => $product->description,
        ]);
    }

    /**
     * Tạo bản xem trước AI Summary từ dữ liệu form chưa lưu (dành cho Admin khi tạo sản phẩm mới)
     *
     * @param  array<string, mixed>  $data
     * @return array{pros: array<string>, cons: array<string>, target_users: string}
     */
    public function previewProductSummary(array $data): array
    {
        $specLines = [];
        foreach ((array) ($data['specs'] ?? []) as $key => $val) {
            $trimmed = trim((string) $val);
            if ($trimmed !== '') {
                $specLines[] = "- {$key}: {$trimmed}";
            }
        }

        return $this->resolveSummary([
            'name' => (string) ($data['product_name'] ?? ''),
            'brand' => $data['brand'] ?? null,
            'category' => $data['category'] ?? null,
            'category_id' => isset($data['category_id']) ? (int) $data['category_id'] : null,
            'base_price' => $data['base_price'] ?? null,
            'sale_price' => $data['sale_price'] ?? null,
            'warranty_months' => (int) ($data['warranty_months'] ?? 12),
            'weight_grams' => isset($data['weight_grams']) ? (int) $data['weight_grams'] : null,
            'battery_mah' => isset($data['battery_mah']) ? (int) $data['battery_mah'] : null,
            'battery_wh' => isset($data['battery_wh']) ? (float) $data['battery_wh'] : null,
            'screen_size' => isset($data['screen_size']) ? (float) $data['screen_size'] : null,
            'specs_text' => implode("\n", $specLines),
            'description' => $data['description'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{pros: array<string>, cons: array<string>, target_users: string}
     */
    protected function resolveSummary(array $context): array
    {
        $prompt = $this->buildSummaryPrompt($context);
        $cacheKey = 'gemini:summary:'.sha1($prompt);
        $hasApiKey = ! empty($this->resolvedApiKey());

        if ($hasApiKey) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && isset($cached['pros'], $cached['cons'], $cached['target_users'])) {
                return [
                    'pros' => (array) $cached['pros'],
                    'cons' => (array) $cached['cons'],
                    'target_users' => (string) $cached['target_users'],
                ];
            }
        }

        $response = $this->callGemini($prompt, true);

        if ($response !== null) {
            $parsed = $this->parseJson($response);
            if (isset($parsed['pros'], $parsed['cons'], $parsed['target_users'])) {
                $summary = [
                    'pros' => array_values((array) $parsed['pros']),
                    'cons' => array_values((array) $parsed['cons']),
                    'target_users' => (string) $parsed['target_users'],
                ];

                if ($hasApiKey) {
                    Cache::put($cacheKey, $summary, now()->addHours(12));
                }

                return $summary;
            }
        }

        // Fallback tự động thông minh nếu chưa có API Key hoặc mạng lỗi
        return $this->fallbackSummaryFromContext($context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function buildSummaryPrompt(array $context): string
    {
        $name = (string) ($context['name'] ?? '');
        $brand = (string) ($context['brand'] ?? '');
        $category = (string) ($context['category'] ?? '');
        $basePrice = (string) ($context['base_price'] ?? '');
        $salePrice = (string) ($context['sale_price'] ?? '');
        $weightGrams = (string) ($context['weight_grams'] ?? '');
        $batteryMah = (string) ($context['battery_mah'] ?? '');
        $batteryWh = (string) ($context['battery_wh'] ?? '');
        $screenSize = (string) ($context['screen_size'] ?? '');
        $specsText = (string) ($context['specs_text'] ?? '');
        $description = (string) ($context['description'] ?? '');

        return <<<PROMPT
Bạn là chuyên gia tư vấn công nghệ tại cửa hàng thiết bị điện tử D&D.. Hãy phân tích thông số kỹ thuật và tạo tóm tắt đánh giá cho sản phẩm sau:

Tên sản phẩm: {$name}
Hãng: {$brand}
Danh mục: {$category}
Giá niêm yết: {$basePrice} VNĐ
Giá khuyến mãi: {$salePrice} VNĐ
Trọng lượng: {$weightGrams} g
Dung lượng pin: {$batteryMah} mAh ({$batteryWh} Wh)
Kích thước màn hình: {$screenSize} inch
Thông số chi tiết:
{$specsText}

Mô tả hiện tại: {$description}

Yêu cầu xuất ra định dạng JSON DUY NHẤT theo cấu trúc chính xác sau (không thêm markdown backtick hay bất cứ từ nào khác ngoài JSON):
{
  "pros": [
    "Ưu điểm nổi bật 1 (ngắn gọn, tập trung vào trải nghiệm thực tế)",
    "Ưu điểm nổi bật 2",
    "Ưu điểm nổi bật 3"
  ],
  "cons": [
    "Nhược điểm hoặc điểm cần lưu ý 1 (thẳng thắn, khách quan)",
    "Nhược điểm 2"
  ],
  "target_users": "Câu miêu tả ngắn gọn nhóm khách hàng phù hợp nhất (ví dụ: Sinh viên, nhân viên văn phòng cần máy mỏng nhẹ, pin trâu...)"
}
PROMPT;
    }

    /**
     * Chatbot tư vấn ngữ cảnh sản phẩm
     */
    public function chatWithContext(
        string $userMessage,
        string $sessionId,
        ?int $userId = null,
        ?Product $product = null
    ): string {
        $context = 'Bạn là D&D AI - Trợ lý ảo tư vấn công nghệ thông minh, nhiệt tình và am hiểu kỹ thuật của cửa hàng thiết bị điện tử D&D. (tuyệt đối luôn tự xưng là D&D AI hoặc D&D., không dùng bất kỳ tên cửa hàng nào khác).';

        if ($product !== null) {
            $product->loadMissing(['brand', 'category']);
            $specsText = $this->buildSpecsText($product);
            $context .= "\nKhách hàng hiện đang xem trang sản phẩm sau:\n";
            $context .= "Tên: {$product->name}\n";
            if ($product->brand?->name) {
                $context .= "Hãng: {$product->brand->name}\n";
            }
            if ($product->category?->name) {
                $context .= "Danh mục: {$product->category->name}\n";
            }
            $context .= 'Giá: '.number_format($product->current_price, 0, ',', '.')." VNĐ\n";
            $context .= "Trọng lượng: {$product->weight_grams}g | Pin: {$product->battery_mah}mAh ({$product->battery_wh}Wh) | Màn hình: {$product->screen_size} inch\n";
            $context .= "Thông số: {$specsText}\n";
            $context .= 'Quy định bảo hành: '.$product->warranty_months." tháng toàn quốc.\n";
            $context .= "Hãy trả lời đúng thực tế kỹ thuật của máy này, không bịa đặt thông số. Tư vấn chân thành, ngắn gọn, súc tích (dưới 4 câu nếu có thể).\n";
        } else {
            $context .= "\nKhách hàng đang duyệt cửa hàng D&D.. Hãy tư vấn nhiệt tình các dòng Laptop, Điện thoại, Máy tính bảng, Âm thanh và Phụ kiện theo nhu cầu và ngân sách của họ.\n";
            $catalogHint = $this->buildStoreCatalogHint($userMessage);
            if ($catalogHint !== '') {
                $context .= "Một số sản phẩm hiện đang bán tại D&D. liên quan để bạn ưu tiên gợi ý (nếu chưa có mẫu đúng tầm giá khách hỏi, hãy nói rõ và gợi ý mẫu gần nhất trong danh sách):\n{$catalogHint}\n";
            }
        }

        $context .= "Định dạng câu trả lời gọn gàng bằng tiếng Việt thuần, dùng gạch đầu dòng '-' khi liệt kê, hạn chế dùng ký tự Markdown '**'.\n";
        $prompt = "{$context}\n\nKhách hỏi: \"{$userMessage}\"\n\nTrả lời khách hàng bằng tiếng Việt thân thiện, chuyên nghiệp:";
        $priceFingerprint = $product !== null
            ? $product->id.'|'.$product->current_price.'|'.$product->updated_at?->getTimestamp()
            : 'catalog';
        $cacheKey = 'gemini:chat:'.sha1($prompt.'|ctx:'.$priceFingerprint);
        $hasApiKey = ! empty($this->resolvedApiKey());

        $aiReply = null;
        if ($hasApiKey) {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && trim($cached) !== '') {
                $aiReply = $cached;
            }
        }

        if ($aiReply === null) {
            $aiReply = $this->callGemini($prompt, false);
            if ($hasApiKey && is_string($aiReply) && trim($aiReply) !== '') {
                Cache::put($cacheKey, $aiReply, now()->addMinutes(10));
            }
        }

        if ($aiReply === null) {
            if ($this->lastCallRateLimited) {
                $aiReply = $product !== null
                    ? "Hệ thống tư vấn D&D AI tại D&D. hiện đang quá tải lượt hỏi miễn phí trong phút này. Trong lúc chờ, bạn có thể tham khảo nhanh thông tin sau:\n\n".$this->buildProductFallbackReply($product)
                    : 'Hệ thống tư vấn D&D AI tại D&D. hiện đang tạm quá tải do giới hạn lượt hỏi miễn phí mỗi phút. Bạn vui lòng chờ khoảng 1 phút rồi thử lại hoặc xem thông số sản phẩm bên dưới nhé!';
            } else {
                $aiReply = $product !== null
                    ? $this->buildProductFallbackReply($product)
                    : 'Cảm ơn bạn đã quan tâm đến D&D.! Hiện tại hệ thống tư vấn D&D AI đang bận một chút, bạn có thể tham khảo bảng thông số kỹ thuật bên dưới hoặc để lại câu hỏi nhé!';
            }
        }

        // Lưu vào bảng ai_chat_logs
        try {
            AiChatLog::create([
                'session_id' => $sessionId,
                'user_id' => $userId,
                'product_id' => $product?->id,
                'user_message' => $userMessage,
                'ai_response' => $aiReply,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Không thể lưu ai_chat_logs: '.$e->getMessage());
        }

        return $aiReply;
    }

    /**
     * Tạo bài viết mô tả sản phẩm tự động cho Admin
     */
    public function generateProductDescription(string $productName, ?string $brand, array $specs = []): string
    {
        $specsFormatted = '';
        foreach ($specs as $key => $val) {
            $specsFormatted .= "- {$key}: {$val}\n";
        }

        $prompt = <<<PROMPT
Bạn là chuyên gia Content Marketing công nghệ. Hãy viết một bài mô tả sản phẩm chuẩn SEO, hấp dẫn cho sản phẩm sau:

Tên: {$productName}
Hãng: {$brand}
Thông số:
{$specsFormatted}

Yêu cầu:
- Định dạng HTML gồm các thẻ <p>, <h3>, <ul>, <li>, <strong> (KHÔNG dùng markdown backticks ```html).
- Bố cục gồm 3 phần:
  1. Giới thiệu tổng quan và thiết kế.
  2. Hiệu năng thực tế và trải nghiệm người dùng.
  3. Thời lượng pin, khả năng tản nhiệt & kết nối.
- Giọng văn chuyên nghiệp, kích thích mua sắm, tối ưu hóa công cụ tìm kiếm.
PROMPT;

        $safeName = e($productName);
        $safeBrand = e((string) $brand);
        $cacheKey = 'gemini:desc:'.sha1($prompt);
        $hasApiKey = ! empty($this->resolvedApiKey());

        $generated = null;
        if ($hasApiKey) {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && trim($cached) !== '') {
                $generated = $cached;
            }
        }

        if ($generated === null) {
            $generated = $this->callGemini($prompt, false);
            if ($hasApiKey && is_string($generated) && trim($generated) !== '') {
                Cache::put($cacheKey, $generated, now()->addHours(12));
            }
        }

        $generated ??= "<p><strong>{$safeName}</strong> là thiết bị công nghệ chính hãng từ {$safeBrand}, mang lại hiệu năng tối ưu và trải nghiệm đỉnh cao cho người dùng.</p>";

        return (string) HtmlSanitizer::clean($generated);
    }

    /**
     * Gọi Google Gemini REST API với cơ chế tự động chuyển model dự phòng
     */
    protected function callGemini(string $prompt, bool $expectJson = false): ?string
    {
        $this->lastCallRateLimited = false;
        $apiKey = $this->resolvedApiKey();

        if (empty($apiKey)) {
            return null;
        }

        $modelsToTry = $this->resolvedModels();

        if ($modelsToTry === []) {
            return null;
        }

        foreach ($modelsToTry as $modelName) {
            try {
                $url = "{$this->baseUrl}/{$modelName}:generateContent?key={$apiKey}";

                $payload = [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => $expectJson ? 0.2 : 0.7,
                    ],
                ];

                if ($expectJson) {
                    $payload['generationConfig']['responseMimeType'] = 'application/json';
                }

                $response = Http::timeout(12)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post($url, $payload);

                if ($response->successful()) {
                    $data = $response->json();
                    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

                    if (is_string($text) && trim($text) !== '') {
                        $this->lastCallRateLimited = false;

                        return $text;
                    }

                    continue;
                }

                $status = $response->status();
                if ($status === 429) {
                    $this->lastCallRateLimited = true;
                }

                Log::warning("Gemini model {$modelName} trả về {$status}.");

                if (in_array($status, [401, 403], true)) {
                    break;
                }
            } catch (\Throwable $e) {
                Log::warning("Gemini model {$modelName} timeout/lỗi: {$e->getMessage()}");
            }
        }

        return null;
    }

    protected function buildStoreCatalogHint(string $userMessage): string
    {
        try {
            $keywords = collect(preg_split('/\s+/u', mb_strtolower(trim($userMessage))) ?: [])
                ->filter(fn (string $word): bool => mb_strlen($word) >= 2 && ! in_array($word, ['tư', 'vấn', 'cho', 'tôi', 'mình', 'mua', 'giá', 'dưới', 'trên', 'từ', 'tới', 'triệu', 'ngàn', 'đồng', 'nào', 'tốt', 'nhất', 'với', 'cần', 'tìm'], true))
                ->take(4)
                ->values();

            $query = Product::with(['brand', 'category'])->where('is_active', true);

            if ($keywords->isNotEmpty()) {
                $query->where(function ($q) use ($keywords): void {
                    foreach ($keywords as $word) {
                        $q->orWhere('name', 'like', "%{$word}%")
                            ->orWhereHas('category', fn ($catQ) => $catQ->where('name', 'like', "%{$word}%"))
                            ->orWhereHas('brand', fn ($brandQ) => $brandQ->where('name', 'like', "%{$word}%"));
                    }
                });
            }

            $products = $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), base_price) ASC')
                ->limit(6)
                ->get();

            if ($products->isEmpty()) {
                $products = Product::with(['brand', 'category'])
                    ->where('is_active', true)
                    ->orderByDesc('total_sold')
                    ->limit(5)
                    ->get();
            }

            return $products->map(function (Product $item): string {
                $price = number_format($item->current_price, 0, ',', '.').'đ';
                $brand = $item->brand?->name ?? 'D&D.';
                $cat = $item->category?->name ?? 'Thiết bị';

                return "- {$item->name} ({$brand} · {$cat}): {$price}";
            })->implode("\n");
        } catch (\Throwable) {
            return '';
        }
    }

    protected function buildSpecsText(Product $product): string
    {
        $product->loadMissing('productSpecifications.specification');
        $lines = [];

        foreach ($product->productSpecifications as $ps) {
            $specName = $ps->specification?->name ?? 'Thông số';
            $unit = $ps->specification?->unit ? " {$ps->specification->unit}" : '';
            $lines[] = "- {$specName}: {$ps->value_text}{$unit}";
        }

        return implode("\n", $lines);
    }

    protected function buildProductFallbackReply(Product $product): string
    {
        $product->loadMissing(['brand', 'productSpecifications.specification']);
        $parts = [
            "Thông tin nhanh về {$product->name}".($product->brand?->name ? " ({$product->brand->name})" : '').':',
            '- Giá tại D&D.: '.number_format($product->current_price, 0, ',', '.').'đ',
        ];

        if ($product->screen_size !== null) {
            $parts[] = '- Màn hình: '.(float) $product->screen_size.' inch';
        }
        if ($product->weight_grams !== null) {
            $weight = $product->weight_grams < 1000
                ? "{$product->weight_grams} g"
                : number_format($product->weight_grams / 1000, 2).' kg';
            $parts[] = "- Trọng lượng: {$weight}";
        }
        if ($product->battery_mah !== null || $product->battery_wh !== null) {
            $batteryParts = array_filter([
                $product->battery_mah ? number_format($product->battery_mah, 0, ',', '.').' mAh' : null,
                $product->battery_wh ? ((float) $product->battery_wh).' Wh' : null,
            ]);
            $parts[] = '- Pin: '.implode(' / ', $batteryParts);
        }

        foreach ($product->productSpecifications->take(3) as $specValue) {
            $val = trim((string) $specValue->value_text);
            if ($val !== '') {
                $unit = $specValue->specification?->unit ? ' '.$specValue->specification->unit : '';
                $parts[] = '- '.($specValue->specification?->name ?? 'Thông số').": {$val}{$unit}";
            }
        }

        $parts[] = "- Bảo hành chính hãng {$product->warranty_months} tháng tại D&D.";

        return implode("\n", $parts);
    }

    protected function parseJson(string $raw): ?array
    {
        $clean = trim($raw);
        $clean = preg_replace('/^```(?:json)?/i', '', $clean);
        $clean = preg_replace('/```$/', '', $clean);
        $clean = trim($clean);

        $decoded = json_decode($clean, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Fallback tóm tắt sản phẩm dựa trên thông số nếu chưa có key Gemini
     *
     * @param  array<string, mixed>  $context
     * @return array{pros: array<string>, cons: array<string>, target_users: string}
     */
    protected function fallbackSummaryFromContext(array $context): array
    {
        $pros = [];
        $cons = [];

        $weightGrams = ! empty($context['weight_grams']) ? (int) $context['weight_grams'] : null;
        $batteryWh = ! empty($context['battery_wh']) ? (float) $context['battery_wh'] : null;
        $batteryMah = ! empty($context['battery_mah']) ? (int) $context['battery_mah'] : null;
        $screenSize = ! empty($context['screen_size']) ? (float) $context['screen_size'] : null;
        $warrantyMonths = isset($context['warranty_months']) ? (int) $context['warranty_months'] : 12;
        $categoryId = isset($context['category_id']) ? (int) $context['category_id'] : null;

        if ($weightGrams && $weightGrams < 1300) {
            $pros[] = 'Trọng lượng siêu nhẹ chỉ '.number_format($weightGrams / 1000, 2).'kg, tính cơ động cực kỳ cao.';
        } elseif ($weightGrams && $weightGrams > 2200) {
            $cons[] = 'Trọng lượng '.number_format($weightGrams / 1000, 2).'kg khá đầm tay, cần balo trợ lực khi mang theo thường xuyên.';
        }

        if ($batteryWh && $batteryWh >= 70) {
            $pros[] = "Viên pin khủng {$batteryWh}Wh mang lại thời lượng sử dụng vượt trội cho cả ngày làm việc.";
        } elseif ($batteryMah && $batteryMah >= 5000) {
            $pros[] = "Dung lượng pin lớn {$batteryMah}mAh đáp ứng trọn vẹn nhu cầu sử dụng cường độ cao.";
        }

        if ($screenSize && $screenSize >= 15.6) {
            $pros[] = "Màn hình rộng {$screenSize} inch đem lại không gian làm việc và giải trí thoải mái.";
        }

        if (empty($pros)) {
            $pros[] = 'Thiết kế sang trọng, độ hoàn thiện cao, bảo hành chính hãng '.$warrantyMonths.' tháng.';
            $pros[] = 'Cấu hình cân đối, đáp ứng tốt nhu cầu học tập, làm việc và giải trí.';
        }

        if (empty($cons)) {
            $cons[] = 'Nên sử dụng củ sạc nhanh và phụ kiện chính hãng để đạt hiệu suất tối ưu.';
        }

        $targetUsers = match ($categoryId) {
            2 => 'Sinh viên, nhân viên văn phòng và người thường xuyên di chuyển cần thiết bị mỏng nhẹ, pin tốt.',
            3 => 'Game thủ, lập trình viên và người dùng cần hiệu năng xử lý đồ họa mạnh mẽ.',
            4 => 'Kỹ sư đồ họa, dựng video chuyên nghiệp và người dùng máy trạm cao cấp.',
            5, 6, 7 => 'Người dùng yêu thích thiết bị di động chụp ảnh đẹp, màn hình sắc nét và thời lượng pin bền bỉ.',
            default => 'Khách hàng tìm kiếm thiết bị công nghệ chính hãng với mức giá hợp lý và bảo hành dài hạn.',
        };

        return [
            'pros' => $pros,
            'cons' => $cons,
            'target_users' => $targetUsers,
        ];
    }
}
