<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTradeInRequest;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Device;
use App\Models\Product;
use App\Models\TradeInDevice;
use App\Models\TradeInRequest;
use App\Services\TradeInPricingService;
use App\Services\TradeInSettings;
use App\Services\TradeInWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use InvalidArgumentException;

class TradeInController extends Controller
{
    public function __construct(
        protected TradeInPricingService $pricingService,
        protected TradeInWorkflowService $workflowService,
        protected TradeInSettings $tradeInSettings
    ) {}

    /**
     * Trang định giá & tạo phiếu Thu cũ đổi mới công khai (cho cả khách vãng lai và đã đăng nhập).
     */
    public function index(Request $request): View
    {
        $devices = TradeInDevice::query()
            ->active()
            ->with(['category:id,name,slug', 'brand:id,name,slug'])
            ->orderBy('sort_order')
            ->orderBy('model_name')
            ->get();

        $categories = Category::query()
            ->whereIn('id', $devices->pluck('category_id')->filter()->unique())
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug']);

        $branches = Branch::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $initialTargetProducts = Product::query()
            ->where('is_active', true)
            ->with('images')
            ->orderByDesc('total_sold')
            ->orderBy('name')
            ->limit(12)
            ->get(['id', 'name', 'slug', 'sku_master', 'base_price', 'sale_price'])
            ->map(static fn (Product $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku_master,
                'price' => (float) ($p->sale_price ?? $p->base_price),
                'price_formatted' => number_format((float) ($p->sale_price ?? $p->base_price), 0, ',', '.').' đ',
                'image_url' => $p->images->first()?->image_url ?? '/images/placeholder.svg',
            ])
            ->values()
            ->all();

        $preselectedProduct = null;
        if ($request->filled('target_product')) {
            $found = Product::query()
                ->where('is_active', true)
                ->with('images')
                ->find((int) $request->query('target_product'));

            if ($found !== null) {
                $price = (float) ($found->sale_price ?? $found->base_price);
                $preselectedProduct = [
                    'id' => $found->id,
                    'name' => $found->name,
                    'sku' => $found->sku_master,
                    'price' => $price,
                    'price_formatted' => number_format($price, 0, ',', '.').' đ',
                    'image_url' => $found->images->first()?->image_url ?? '/images/placeholder.svg',
                ];
            }
        }

        $customerDevices = [];
        if ($request->user() !== null && Schema::hasTable('devices')) {
            $customerDevices = Device::query()
                ->where('user_id', $request->user()->id)
                ->with(['variant.product'])
                ->latest('id')
                ->limit(20)
                ->get()
                ->map(static function (Device $d): array {
                    $productName = $d->variant?->product?->name ?? 'Thiết bị đã mua';
                    $variantLabel = $d->variant?->name ?? '';

                    return [
                        'id' => $d->id,
                        'label' => trim($productName.($variantLabel !== '' ? " ({$variantLabel})" : '')),
                        'serial_imei' => $d->imei ?: ($d->serial_number ?: ''),
                        'warranty_code' => $d->warranty_code ?? '',
                    ];
                })
                ->values()
                ->all();
        }

        $lookupResult = null;
        $lookupCode = trim((string) $request->query('lookup_code', ''));
        $lookupPhone = trim((string) $request->query('lookup_phone', ''));
        if ($lookupCode !== '' && $lookupPhone !== '') {
            $lookupResult = TradeInRequest::query()
                ->with(['tradeInDevice', 'targetProduct', 'branch', 'issuedCoupon'])
                ->where('request_code', $lookupCode)
                ->where('customer_phone', $lookupPhone)
                ->first();
        }

        $devicesPayload = $devices->map(fn (TradeInDevice $d): array => [
            'id' => $d->id,
            'category_id' => $d->category_id,
            'category_name' => $d->category?->name ?? 'Khác',
            'brand_name' => $d->brand?->name ?? 'Khác',
            'profile' => $this->pricingService->resolveProfile($d->category?->slug, $d->category_id ? (int) $d->category_id : null),
            'model_name' => $d->model_name,
            'storage_variant' => $d->storage_variant ?? '',
            'label' => $d->displayLabel(),
            'max_trade_in_price' => (float) $d->max_trade_in_price,
            'bonus_percent' => (int) $d->bonus_percent,
            'max_bonus_amount' => (float) $d->max_bonus_amount,
            'accept_non_working' => (bool) $d->accept_non_working,
        ])->values()->all();

        return view('client.trade-in.index', [
            'devicesPayload' => $devicesPayload,
            'categories' => $categories,
            'branches' => $branches,
            'initialTargetProducts' => $initialTargetProducts,
            'preselectedProduct' => $preselectedProduct,
            'customerDevices' => $customerDevices,
            'conditionProfiles' => $this->pricingService->conditionProfiles(),
            'appointmentSlots' => $this->tradeInSettings->appointmentSlots(),
            'lookupCode' => $lookupCode,
            'lookupPhone' => $lookupPhone,
            'lookupResult' => $lookupResult,
        ]);
    }

    /**
     * API định giá sơ bộ real-time trên server.
     */
    public function estimate(Request $request): JsonResponse
    {
        $device = $request->filled('trade_in_device_id')
            ? TradeInDevice::query()->active()->find((int) $request->input('trade_in_device_id'))
            : null;

        $tradeMode = $request->input('trade_mode') === TradeInRequest::MODE_SELL_ONLY
            ? TradeInRequest::MODE_SELL_ONLY
            : TradeInRequest::MODE_UPGRADE;

        $targetPrice = null;
        if ($tradeMode === TradeInRequest::MODE_UPGRADE && $request->filled('target_product_id')) {
            $product = Product::query()->where('is_active', true)->find((int) $request->input('target_product_id'));
            if ($product !== null) {
                $targetPrice = (float) ($product->sale_price ?? $product->base_price);
            }
        }

        $quote = $this->pricingService->evaluate(
            $device,
            is_array($request->input('condition')) ? $request->input('condition') : [],
            $tradeMode,
            $targetPrice,
            $request->filled('device_profile') ? (string) $request->input('device_profile') : null
        );

        return response()->json([
            'success' => true,
            'quote' => $quote,
        ]);
    }

    /**
     * API tìm kiếm nhanh sản phẩm mới để lên đời (công khai).
     */
    public function searchTargetProducts(Request $request): JsonResponse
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
            ->get(['id', 'name', 'slug', 'sku_master', 'base_price', 'sale_price'])
            ->map(static function (Product $p): array {
                $price = (float) ($p->sale_price ?? $p->base_price);

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'sku' => $p->sku_master,
                    'price' => $price,
                    'price_formatted' => number_format($price, 0, ',', '.').' đ',
                    'image_url' => $p->images->first()?->image_url ?? '/images/placeholder.svg',
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'products' => $products,
        ]);
    }

    /**
     * Gửi phiếu yêu cầu thu cũ đổi mới.
     */
    public function store(StoreTradeInRequest $request): RedirectResponse
    {
        $photos = $request->file('photos', []);
        if (! is_array($photos)) {
            $photos = [];
        }

        try {
            $tradeIn = $this->workflowService->createRequest(
                $request->validated(),
                $request->user(),
                $photos
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        if ($request->user() !== null) {
            return redirect()->route('customer.trade-in.index')
                ->with('success', "Đã tạo phiếu thu cũ [{$tradeIn->request_code}] thành công! Nhân viên sẽ liên hệ xác nhận sớm.");
        }

        return redirect()->route('trade-in.index', [
            'lookup_code' => $tradeIn->request_code,
            'lookup_phone' => $tradeIn->customer_phone,
        ])->with('success', "Đã tiếp nhận phiếu thu cũ [{$tradeIn->request_code}]! Hãy lưu lại mã phiếu để tra cứu tiến độ.");
    }

    /**
     * Danh sách phiếu thu cũ của khách hàng đã đăng nhập.
     */
    public function customerIndex(Request $request): View
    {
        $requests = TradeInRequest::query()
            ->where('user_id', $request->user()->id)
            ->with(['tradeInDevice', 'targetProduct.images', 'branch', 'issuedCoupon', 'histories.actor:id,name'])
            ->latest('id')
            ->paginate(10);

        return view('customer.trade-in.index', [
            'requests' => $requests,
        ]);
    }

    /**
     * Khách hàng hủy phiếu hoặc phản hồi giá chốt thẩm định.
     */
    public function customerRespond(Request $request, TradeInRequest $tradeInRequest): RedirectResponse
    {
        if ((int) $tradeInRequest->user_id !== (int) $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'action' => ['required', 'in:cancel,accept_quote,reject_quote'],
        ]);

        try {
            $this->workflowService->respondByCustomer(
                $tradeInRequest,
                $request->user(),
                (string) $validated['action']
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->route('customer.trade-in.index')
                ->with('error', $e->getMessage());
        }

        $messages = [
            'cancel' => "Đã hủy phiếu thu cũ [{$tradeInRequest->request_code}].",
            'accept_quote' => "Đã xác nhận đồng ý mức giá chốt cho phiếu [{$tradeInRequest->request_code}]. Cửa hàng sẽ hoàn tất và quy đổi cho bạn.",
            'reject_quote' => "Đã ghi nhận từ chối mức giá chốt cho phiếu [{$tradeInRequest->request_code}].",
        ];

        return redirect()->route('customer.trade-in.index')
            ->with('success', $messages[$validated['action']]);
    }
}
