<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Mail\OrderConfirmationMail;
use App\Models\Branch;
use App\Models\UserAddress;
use App\Services\BranchInventoryService;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\LoyaltyLedgerService;
use App\Services\LoyaltyPointCalculator;
use App\Services\LoyaltySettings;
use App\Services\MomoPaymentService;
use App\Services\OrderService;
use App\Services\PaypalPaymentService;
use App\Services\ProductPromotionService;
use App\Services\SepayPaymentService;
use App\Services\ShippingService;
use App\Services\VnpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    private const COUPON_SESSION_KEY = 'checkout.coupon_code';

    private const USE_POINTS_SESSION_KEY = 'checkout.use_loyalty_points';

    public function __construct(
        private readonly CartService $cartService,
        private readonly CouponService $couponService,
        private readonly OrderService $orderService,
        private readonly SepayPaymentService $sepayPaymentService,
        private readonly ShippingService $shippingService,
        private readonly BranchInventoryService $branchInventoryService,
        private readonly VnpayService $vnpayService,
        private readonly MomoPaymentService $momoPaymentService,
        private readonly PaypalPaymentService $paypalPaymentService,
        private readonly LoyaltyLedgerService $loyaltyLedgerService,
        private readonly LoyaltyPointCalculator $loyaltyPointCalculator,
        private readonly LoyaltySettings $loyaltySettings,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        $items = $this->cartService->contents($request);

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->withErrors([
                'cart' => 'Giỏ hàng đang trống.',
            ]);
        }

        $addresses = UserAddress::query()
            ->where('user_id', $request->user()->getKey())
            ->orderByDesc('is_default')
            ->get();
        $defaultAddressId = old('address_id', $addresses->firstWhere('is_default', true)?->id ?? $addresses->first()?->id);
        $selectedAddress = $defaultAddressId ? $addresses->firstWhere('id', (int) $defaultAddressId) : null;
        $fallbackOrigin = $this->shippingService->originAddress();
        $destProvince = (string) old('province', $selectedAddress?->province ?? $fallbackOrigin['province']);

        $preferredBranchId = old('branch_id', $request->query('branch_id')) ? (int) old('branch_id', $request->query('branch_id')) : null;
        $firstUsedUnitBranchId = $items->pluck('used_unit')->filter()->first()?->branch_id;
        if ($preferredBranchId === null && $firstUsedUnitBranchId !== null) {
            $preferredBranchId = (int) $firstUsedUnitBranchId;
        }
        $selectedFulfillmentType = old('fulfillment_type', $request->query('fulfillment', 'delivery')) === 'store_pickup'
            ? 'store_pickup'
            : 'delivery';
        $hasLikeNewItems = $items->contains(fn (array $row): bool => $row['used_unit'] !== null);
        $selectedBranch = $this->shippingService->resolveBestBranch(
            $destProvince,
            $items,
            $preferredBranchId,
            $this->branchInventoryService,
        );
        $storeOrigin = $this->shippingService->originAddress($selectedBranch);

        $branchOptions = [];
        if (Schema::hasTable('branches')) {
            $branchOptions = Branch::query()
                ->active()
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->get()
                ->map(fn (Branch $b): array => [
                    'id' => $b->id,
                    'code' => $b->code,
                    'name' => $b->name,
                    'province' => $b->province,
                    'full_address' => $b->full_address,
                    'is_default' => $b->is_default,
                    'has_stock' => $this->branchInventoryService->hasSufficientStock($b, $items),
                ])
                ->values()
                ->all();
        }

        $subtotal = (float) $items->sum('lineTotal');
        $weightGrams = $this->shippingService->calculateWeightGrams($items);
        $shippingQuotes = $this->shippingService->quoteAllMethods($destProvince, $weightGrams, $subtotal, $selectedBranch);
        $selectedShippingMethod = (string) $request->old('shipping_method', 'standard');

        if (! array_key_exists($selectedShippingMethod, $shippingQuotes) || ! $shippingQuotes[$selectedShippingMethod]['available']) {
            $selectedShippingMethod = 'standard';
        }

        $couponCode = $request->session()->get(self::COUPON_SESSION_KEY);
        $coupon = null;

        if (is_string($couponCode) && $couponCode !== '') {
            $coupon = $this->couponService->validateAndCalculate(
                $couponCode,
                $subtotal,
                (int) $request->user()->getKey(),
            );

            if (! $coupon->isValid) {
                $request->session()->forget(self::COUPON_SESSION_KEY);
                $request->session()->flash('coupon_warning', $coupon->message);
                $coupon = null;
            }
        }

        $membership = $request->user()->loyaltyMembership()->firstOrCreate([], [
            'available_points' => 0,
            'pending_points' => 0,
        ]);
        $loyaltyRules = $this->loyaltySettings->all();
        $pointValueVnd = $loyaltyRules['point_value_vnd'];
        $itemAmountsVnd = $items
            ->map(static fn (array $item): int => max(0, (int) round((float) $item['lineTotal'])))
            ->values()
            ->all();
        $bundleLines = $items
            ->filter(static fn (array $item): bool => $item['used_unit'] === null)
            ->map(static fn (array $item): array => [
                'product_id' => (int) $item['variant']->product_id,
                'variant_id' => (int) $item['variant']->id,
                'quantity' => (int) $item['quantity'],
                'unit_price' => (float) ($item['unit_price'] ?? $item['variant']->currentPrice()),
            ])
            ->values()
            ->all();
        $bundleResult = app(ProductPromotionService::class)->calculateBundleDiscounts($bundleLines);
        $bundleDiscount = (float) $bundleResult['total_discount'];

        $qtyByProductId = [];
        foreach ($bundleLines as $line) {
            $qtyByProductId[$line['product_id']] = ($qtyByProductId[$line['product_id']] ?? 0) + $line['quantity'];
        }
        $promotionService = app(ProductPromotionService::class);
        $paymentPromoDiscounts = [];
        foreach (['cod', 'vnpay', 'bank_transfer', 'momo', 'paypal'] as $method) {
            $methodGiftResult = $promotionService->resolveGiftsForOrder($qtyByProductId, $subtotal, $method);
            $paymentPromoDiscounts[$method] = (int) round((float) $methodGiftResult['promo_discount']);
        }
        $paymentPromoMaxPoints = [];
        foreach ($paymentPromoDiscounts as $method => $methodPromoVnd) {
            $combinedDiscountVnd = min(
                (int) round($subtotal),
                max(0, (int) round($bundleDiscount + (float) ($coupon?->discountAmount ?? 0))) + $methodPromoVnd,
            );
            $paymentPromoMaxPoints[$method] = $this->loyaltyPointCalculator->maximumRedeemablePointsForItems(
                $itemAmountsVnd,
                $membership->available_points,
                $loyaltyRules['maximum_redemption_percent'],
                $pointValueVnd,
                $combinedDiscountVnd,
            );
        }

        $totalDiscountAmount = min($subtotal, $bundleDiscount + (float) ($coupon?->discountAmount ?? 0));
        $totalDiscountVnd = max(0, (int) round($totalDiscountAmount));

        $maximumRedeemablePoints = $this->loyaltyPointCalculator->maximumRedeemablePointsForItems(
            $itemAmountsVnd,
            $membership->available_points,
            $loyaltyRules['maximum_redemption_percent'],
            $pointValueVnd,
            $totalDiscountVnd,
        );
        $usePointsFromSession = (bool) $request->session()->get(self::USE_POINTS_SESSION_KEY, false);
        $requestedPoints = old('points_to_use');
        $pointsToUse = $requestedPoints !== null
            ? max(0, (int) $requestedPoints)
            : ($usePointsFromSession ? $maximumRedeemablePoints : 0);
        $previewPoints = min($pointsToUse, $maximumRedeemablePoints);
        $loyaltyDiscountAmount = $this->loyaltyPointCalculator->discountForPoints($previewPoints, $pointValueVnd);

        return view('store.checkout.create', [
            'items' => $items,
            'subtotal' => $subtotal,
            'weightGrams' => $weightGrams,
            'coupon' => $coupon,
            'bundleDiscount' => $bundleDiscount,
            'appliedBundles' => $bundleResult['applied_bundles'],
            'paymentPromoDiscounts' => $paymentPromoDiscounts,
            'paymentPromoMaxPoints' => $paymentPromoMaxPoints,
            'discountAmount' => $totalDiscountAmount,
            'storeOrigin' => $storeOrigin,
            'selectedBranchId' => $selectedBranch?->id,
            'branchOptions' => $branchOptions,
            'shippingMethods' => $shippingQuotes,
            'selectedShippingMethod' => $selectedShippingMethod,
            'selectedFulfillmentType' => $selectedFulfillmentType,
            'hasLikeNewItems' => $hasLikeNewItems,
            'shippingFee' => $selectedFulfillmentType === 'store_pickup' ? 0 : $shippingQuotes[$selectedShippingMethod]['fee'],
            'addresses' => $addresses,
            'vnpayEnabled' => $this->vnpayService->isConfigured(),
            'vnpayMode' => config('services.vnpay.mode'),
            'bankTransferEnabled' => $this->sepayPaymentService->isConfigured(),
            'momoEnabled' => $this->momoPaymentService->isConfigured(),
            'paypalEnabled' => $this->paypalPaymentService->isConfigured(),
            'paypalMode' => config('services.paypal.mode'),
            'availablePoints' => $membership->available_points,
            'maximumRedeemablePoints' => $maximumRedeemablePoints,
            'pointsToUse' => $pointsToUse,
            'pointValueVnd' => $pointValueVnd,
            'maximumRedemptionPercent' => $loyaltyRules['maximum_redemption_percent'],
            'loyaltyDiscountAmount' => $loyaltyDiscountAmount,
        ]);
    }

    /**
     * API báo giá phí vận chuyển động theo địa chỉ nhận hàng và cân nặng giỏ hàng.
     */
    public function shippingQuote(Request $request): JsonResponse
    {
        $items = $this->cartService->contents($request);

        if ($items->isEmpty()) {
            return response()->json(['message' => 'Giỏ hàng đang trống.'], 422);
        }

        $fallbackOrigin = $this->shippingService->originAddress();
        $destProvince = $fallbackOrigin['province'];

        if ($request->filled('address_id')) {
            $address = UserAddress::query()
                ->where('user_id', $request->user()->getKey())
                ->find($request->integer('address_id'));

            if ($address) {
                $destProvince = $address->province;
            }
        } elseif ($request->filled('province')) {
            $destProvince = $request->string('province')->toString();
        }

        $preferredBranchId = $request->filled('branch_id') ? $request->integer('branch_id') : null;
        $branch = $this->shippingService->resolveBestBranch(
            $destProvince,
            $items,
            $preferredBranchId,
            $this->branchInventoryService,
        );
        $origin = $this->shippingService->originAddress($branch);

        $subtotal = (float) $items->sum('lineTotal');
        $weightGrams = $this->shippingService->calculateWeightGrams($items);
        $quotes = $this->shippingService->quoteAllMethods($destProvince, $weightGrams, $subtotal, $branch);

        return response()->json([
            'origin' => $origin,
            'branch_id' => $branch?->id,
            'dest_province' => $destProvince,
            'weight_grams' => $weightGrams,
            'quotes' => $quotes,
        ]);
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        if ($request->has('use_loyalty_points')) {
            $request->session()->put(self::USE_POINTS_SESSION_KEY, $request->boolean('use_loyalty_points'));
        }

        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:50'],
        ]);
        $items = $this->cartService->contents($request);

        if ($items->isEmpty()) {
            $request->session()->forget(self::COUPON_SESSION_KEY);

            return redirect()->route('cart.index')->withErrors([
                'cart' => 'Giỏ hàng đang trống.',
            ]);
        }

        $result = $this->couponService->validateAndCalculate(
            $validated['coupon_code'],
            (float) $items->sum('lineTotal'),
            (int) $request->user()->getKey(),
        );

        if (! $result->isValid) {
            $request->session()->forget(self::COUPON_SESSION_KEY);

            return redirect()
                ->route('checkout.create')
                ->withErrors(['coupon_code' => $result->message])
                ->withInput();
        }

        $request->session()->put(self::COUPON_SESSION_KEY, $result->code);

        return redirect()
            ->route('checkout.create')
            ->with('status', $result->message);
    }

    public function store(Request $request): RedirectResponse
    {
        $isStorePickup = $request->input('fulfillment_type') === 'store_pickup';

        $validated = $request->validate([
            'fulfillment_type' => ['sometimes', 'in:delivery,store_pickup'],
            'pickup_branch_id' => [$isStorePickup ? 'required' : 'nullable', 'integer', 'exists:branches,id'],
            'address_id' => ['nullable', 'integer', 'exists:user_addresses,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'receiver_name' => [$isStorePickup ? 'required' : 'required_without:address_id', 'nullable', 'string', 'max:255'],
            'receiver_phone' => [$isStorePickup ? 'required' : 'required_without:address_id', 'nullable', 'string', 'max:20'],
            'province' => [$isStorePickup ? 'nullable' : 'required_without:address_id', 'nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'ward' => [$isStorePickup ? 'nullable' : 'required_without:address_id', 'nullable', 'string', 'max:100'],
            'street_address' => [$isStorePickup ? 'nullable' : 'required_without:address_id', 'nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'invoice_requested' => ['nullable', 'boolean'],
            'invoice_company_name' => ['required_if:invoice_requested,1', 'nullable', 'string', 'max:255'],
            'invoice_tax_code' => ['required_if:invoice_requested,1', 'nullable', 'regex:/^[0-9]{10}(-[0-9]{3})?$/'],
            'invoice_address' => ['required_if:invoice_requested,1', 'nullable', 'string', 'max:500'],
            'invoice_email' => ['required_if:invoice_requested,1', 'nullable', 'email', 'max:255'],
            'shipping_method' => [$isStorePickup ? 'nullable' : 'required', 'string', Rule::in(array_keys(config('store.shipping_methods', [])))],
            'payment_method' => ['required', Rule::in(['cod', 'vnpay', 'bank_transfer', 'momo', 'paypal'])],
            'points_to_use' => ['nullable', 'integer', 'min:0'],
        ], [
            'invoice_company_name.required_if' => 'Vui lòng nhập tên công ty để xuất hóa đơn VAT.',
            'invoice_company_name.max' => 'Tên công ty không được vượt quá 255 ký tự.',
            'invoice_tax_code.required_if' => 'Vui lòng nhập mã số thuế công ty.',
            'invoice_tax_code.regex' => 'Mã số thuế không hợp lệ (10 chữ số hoặc 10-3 chữ số cho chi nhánh).',
            'invoice_address.required_if' => 'Vui lòng nhập địa chỉ xuất hóa đơn VAT.',
            'invoice_address.max' => 'Địa chỉ xuất hóa đơn không được vượt quá 500 ký tự.',
            'invoice_email.required_if' => 'Vui lòng nhập email nhận hóa đơn điện tử.',
            'invoice_email.email' => 'Email nhận hóa đơn điện tử không hợp lệ.',
            'address_id.integer' => 'Địa chỉ nhận hàng đã chọn không hợp lệ.',
            'address_id.exists' => 'Địa chỉ nhận hàng đã chọn không tồn tại.',
            'receiver_name.required_without' => 'Vui lòng nhập họ tên người nhận.',
            'receiver_name.max' => 'Tên người nhận không được vượt quá 255 ký tự.',
            'receiver_phone.required_without' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'receiver_phone.max' => 'Số điện thoại nhận hàng không được vượt quá 20 ký tự.',
            'street_address.required_without' => 'Vui lòng nhập địa chỉ cụ thể (số nhà, tên đường).',
            'street_address.max' => 'Địa chỉ cụ thể không được vượt quá 255 ký tự.',
            'ward.required_without' => 'Vui lòng nhập phường / xã.',
            'ward.max' => 'Phường / xã không được vượt quá 100 ký tự.',
            'district.required_without' => 'Vui lòng nhập quận / huyện.',
            'district.max' => 'Quận / huyện không được vượt quá 100 ký tự.',
            'province.required_without' => 'Vui lòng nhập tỉnh / thành phố.',
            'province.max' => 'Tỉnh / thành phố không được vượt quá 100 ký tự.',
            'note.max' => 'Ghi chú đơn hàng không được vượt quá 2.000 ký tự.',
            'shipping_method.required' => 'Vui lòng chọn đơn vị vận chuyển.',
            'shipping_method.in' => 'Đơn vị vận chuyển đã chọn không hợp lệ.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in' => 'Phương thức thanh toán đã chọn không hợp lệ.',
        ]);

        $couponCode = $request->session()->get(self::COUPON_SESSION_KEY);

        if (is_string($couponCode) && $couponCode !== '') {
            $validated['coupon_code'] = $couponCode;
        }

        $validated['fulfillment_type'] = $isStorePickup ? 'store_pickup' : 'delivery';
        $validated['shipping_method'] = $validated['shipping_method'] ?? 'standard';
        $validated['points_to_use'] = (int) ($validated['points_to_use'] ?? 0);

        if ($validated['payment_method'] === 'vnpay' && ! $this->vnpayService->isConfigured()) {
            return back()->withErrors([
                'payment_method' => 'Cổng VNPay chưa được cấu hình đầy đủ cho môi trường đã chọn.',
            ])->withInput();
        }

        if ($validated['payment_method'] === 'bank_transfer' && ! $this->sepayPaymentService->isConfigured()) {
            return back()->withErrors([
                'payment_method' => 'Phương thức chuyển khoản QR chưa được cấu hình đầy đủ.',
            ])->withInput();
        }

        if ($validated['payment_method'] === 'momo' && ! $this->momoPaymentService->isConfigured()) {
            return back()->withErrors([
                'payment_method' => 'MoMo Sandbox chưa được cấu hình đầy đủ.',
            ])->withInput();
        }

        if ($validated['payment_method'] === 'paypal' && ! $this->paypalPaymentService->isConfigured()) {
            return back()->withErrors([
                'payment_method' => 'PayPal Sandbox chưa được cấu hình đầy đủ.',
            ])->withInput();
        }

        $order = $this->orderService->placeOrder($request->user(), $validated);
        $request->session()->forget([self::COUPON_SESSION_KEY, self::USE_POINTS_SESSION_KEY]);
        Mail::to($request->user()->email)->queue(new OrderConfirmationMail($order));

        if (in_array($order->payment_method, ['vnpay', 'momo', 'paypal'], true)) {
            $transaction = $order->paymentTransactions->last();

            try {
                $paymentUrl = match ($order->payment_method) {
                    'vnpay' => $this->vnpayService->paymentUrl($order, $transaction, (string) $request->ip()),
                    'momo' => $this->momoPaymentService->createPaymentUrl($order, $transaction),
                    'paypal' => $this->paypalPaymentService->createPaymentUrl($order, $transaction),
                };
            } catch (PaymentGatewayException $exception) {
                return redirect()
                    ->route('orders.show', ['orderCode' => $order->order_code])
                    ->withErrors(['payment' => $exception->getMessage()]);
            }

            return redirect()->away($paymentUrl);
        }

        if ($order->payment_method === 'bank_transfer') {
            return redirect()
                ->route('orders.show', ['orderCode' => $order->order_code])
                ->with('status', 'Đơn hàng đã tạo. Vui lòng chuyển khoản theo thông tin và mã QR bên dưới.');
        }

        return redirect()
            ->route('orders.show', ['orderCode' => $order->order_code])
            ->with('status', 'Đặt hàng thành công.');
    }
}
