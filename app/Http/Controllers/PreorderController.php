<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductPreorder;
use App\Models\StoreSetting;
use App\Models\UserAddress;
use App\Services\CartService;
use App\Services\MomoPaymentService;
use App\Services\PaypalPaymentService;
use App\Services\PreorderService;
use App\Services\SepayPaymentService;
use App\Services\ShippingService;
use App\Services\VietnamAddressService;
use App\Services\VnpayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PreorderController extends Controller
{
    public function __construct(
        private readonly PreorderService $preorderService,
        private readonly CartService $cartService,
        private readonly ShippingService $shippingService,
        private readonly VnpayService $vnpayService,
        private readonly SepayPaymentService $sepayPaymentService,
        private readonly MomoPaymentService $momoPaymentService,
        private readonly PaypalPaymentService $paypalPaymentService,
    ) {}

    /**
     * Trang chuyên mục Đặt trước (Pre-order) & Tra cứu suất đặt trước cho cả khách vãng lai.
     */
    public function index(Request $request): View
    {
        $products = Product::query()
            ->where('is_active', true)
            ->where('is_preorder_enabled', true)
            ->with([
                'brand',
                'category',
                'images',
                'variants' => fn ($q) => $q->where('is_active', true)->orderBy('id'),
            ])
            ->withSum(
                ['preorders as preorder_reserved_qty' => fn ($q) => $q->whereIn('status', ProductPreorder::ACTIVE_SLOT_STATUSES)],
                'quantity',
            )
            ->orderByRaw('CASE WHEN preorder_arrived_at IS NULL THEN 0 WHEN preorder_public_sale_at > ? THEN 1 ELSE 2 END', [now()])
            ->orderBy('preorder_release_at')
            ->orderByDesc('id')
            ->get();

        $branches = Branch::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $lookupCode = strtoupper(trim((string) $request->query('lookup_code', '')));
        $lookupPhone = preg_replace('/\s+/', '', trim((string) $request->query('lookup_phone', ''))) ?? '';
        $lookupPreorder = null;
        $lookupSearched = $lookupCode !== '' || $lookupPhone !== '';

        if ($lookupCode !== '' && $lookupPhone !== '') {
            $lookupPreorder = ProductPreorder::query()
                ->with(['product.images', 'variant', 'preferredBranch', 'convertedOrder'])
                ->where('preorder_code', $lookupCode)
                ->where('customer_phone', $lookupPhone)
                ->first();

            if ($lookupPreorder !== null && $lookupPreorder->isPriorityActive()) {
                $this->preorderService->unlockTokenInSession($request, $lookupPreorder);
            }
        }

        $myPreorders = collect();
        if ($request->user() !== null) {
            $email = mb_strtolower(trim((string) $request->user()->email));
            $myPreorders = ProductPreorder::query()
                ->with(['product.images', 'variant', 'preferredBranch', 'convertedOrder'])
                ->where(function ($query) use ($request, $email): void {
                    $query->where('user_id', $request->user()->getKey());
                    if ($email !== '') {
                        $query->orWhere('customer_email', $email);
                    }
                })
                ->latest()
                ->limit(15)
                ->get();
        }

        $selectedProductId = $request->filled('product') ? (int) $request->query('product') : null;

        return view('client.preorders.index', [
            'products' => $products,
            'branches' => $branches,
            'lookupCode' => $lookupCode,
            'lookupPhone' => $lookupPhone,
            'lookupPreorder' => $lookupPreorder,
            'lookupSearched' => $lookupSearched,
            'myPreorders' => $myPreorders,
            'selectedProductId' => $selectedProductId,
        ]);
    }

    /**
     * Đăng ký đặt trước sản phẩm mới (cho cả khách vãng lai & thành viên).
     */
    public function store(Request $request): RedirectResponse
    {
        $fulfillment = $request->input('fulfillment_preference') === 'store_pickup'
            ? 'store_pickup'
            : 'delivery';

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9+\-\s().]{8,20}$/'],
            'customer_email' => ['required', 'email', 'max:150'],
            'quantity' => ['required', 'integer', 'min:1', 'max:5'],
            'fulfillment_preference' => ['required', Rule::in(['delivery', 'store_pickup'])],
            'preferred_branch_id' => [$fulfillment === 'store_pickup' ? 'required' : 'nullable', 'integer', 'exists:branches,id'],
            'shipping_address' => [$fulfillment === 'delivery' ? 'required' : 'nullable', 'string', 'min:5', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_name.required' => 'Vui lòng nhập họ tên người đặt trước.',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại liên hệ.',
            'customer_phone.regex' => 'Số điện thoại không hợp lệ.',
            'customer_email.required' => 'Vui lòng nhập email để nhận thông báo khi hàng về.',
            'customer_email.email' => 'Địa chỉ email không hợp lệ.',
            'quantity.min' => 'Số lượng đặt trước tối thiểu là 1.',
            'quantity.max' => 'Mỗi khách hàng được giữ tối đa 5 máy cho mỗi sản phẩm đặt trước.',
            'preferred_branch_id.required' => 'Vui lòng chọn chi nhánh dự kiến nhận hàng.',
            'shipping_address.required' => 'Vui lòng nhập địa chỉ giao hàng dự kiến.',
            'shipping_address.min' => 'Địa chỉ giao hàng cần tối thiểu 5 ký tự.',
        ]);

        $preorder = $this->preorderService->createPreorder($validated, $request->user());

        return redirect()
            ->route('preorders.claim', ['token' => $preorder->access_token])
            ->with('status', "Đăng ký đặt trước thành công! Mã giữ suất của bạn là {$preorder->preorder_code}. Thông báo mua ưu tiên sẽ được gửi tới {$preorder->customer_email} ngay khi hàng về.");
    }

    /**
     * Mở khóa suất đặt trước ưu tiên bằng Mã đặt trước + SĐT (cho khách vãng lai).
     */
    public function unlock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'preorder_code' => ['required', 'string', 'max:32'],
            'customer_phone' => ['required', 'string', 'max:20'],
        ], [
            'preorder_code.required' => 'Vui lòng nhập mã đặt trước.',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại đã đăng ký.',
        ]);

        $code = strtoupper(trim($validated['preorder_code']));
        $phone = preg_replace('/\s+/', '', trim($validated['customer_phone'])) ?? trim($validated['customer_phone']);

        $preorder = ProductPreorder::query()
            ->where('preorder_code', $code)
            ->where('customer_phone', $phone)
            ->first();

        if ($preorder === null) {
            return back()
                ->withErrors(['preorder_code' => 'Không tìm thấy suất đặt trước khớp với mã và số điện thoại đã nhập.'])
                ->withInput();
        }

        if ($preorder->isPriorityActive()) {
            $this->preorderService->unlockTokenInSession($request, $preorder);
        }

        return redirect()
            ->route('preorders.claim', ['token' => $preorder->access_token])
            ->with('status', "Đã xác thực suất đặt trước {$preorder->preorder_code}.");
    }

    /**
     * Trang theo dõi suất đặt trước & xác nhận mua ưu tiên 24 giờ (cho cả khách vãng lai & thành viên).
     */
    public function claim(Request $request, string $token): View
    {
        $preorder = ProductPreorder::query()
            ->with([
                'product.brand',
                'product.images',
                'product.variants' => fn ($q) => $q->where('is_active', true)->orderBy('id'),
                'variant',
                'preferredBranch',
                'convertedOrder.items',
                'convertedOrder.branch',
                'convertedOrder.pickupBranch',
            ])
            ->where('access_token', $token)
            ->firstOrFail();

        if ($preorder->isPriorityActive()) {
            $this->preorderService->unlockTokenInSession($request, $preorder);
        }

        $branches = Branch::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $selectedVariant = $preorder->variant ?? $preorder->product?->variants->first();
        $unitPrice = (float) ($selectedVariant?->currentPrice() ?? $preorder->product?->current_price ?? 0);
        $subtotal = $unitPrice * $preorder->quantity;

        $addressOwnerId = $request->user()?->getKey() ?? $preorder->user_id;
        $savedAddresses = $addressOwnerId !== null
            ? UserAddress::query()
                ->where('user_id', $addressOwnerId)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->get()
            : collect();

        $matchedAddress = null;
        $normalizedPreorderAddr = mb_strtolower(trim((string) ($preorder->shipping_address ?? '')));
        if ($normalizedPreorderAddr !== '' && $savedAddresses->isNotEmpty()) {
            $matchedAddress = $savedAddresses->first(
                static fn (UserAddress $addr): bool => mb_strtolower(trim($addr->full_address)) === $normalizedPreorderAddr,
            );
        }
        $defaultSavedAddress = $matchedAddress
            ?? $savedAddresses->firstWhere('is_default', true)
            ?? $savedAddresses->first();

        $prefillReceiverName = $preorder->customer_name !== ''
            ? $preorder->customer_name
            : (string) ($defaultSavedAddress?->receiver_name ?: ($request->user()?->name ?? ''));
        $prefillReceiverPhone = $preorder->customer_phone !== ''
            ? $preorder->customer_phone
            : (string) ($defaultSavedAddress?->receiver_phone ?: ($request->user()?->phone ?? ''));

        [$prefillProvince, $prefillWard, $prefillStreet] = $this->resolvePrefillAddressParts(
            $preorder->shipping_address,
            $matchedAddress,
            $defaultSavedAddress,
        );

        $defaultProvince = $prefillProvince !== ''
            ? $prefillProvince
            : $this->shippingService->originAddress()['province'];
        $itemsForShipping = $selectedVariant !== null
            ? collect([['variant' => $selectedVariant, 'quantity' => $preorder->quantity]])
            : collect();
        $weightGrams = $selectedVariant !== null ? $this->shippingService->calculateWeightGrams($itemsForShipping) : 500;
        $shippingQuotes = $this->shippingService->quoteAllMethods($defaultProvince, $weightGrams, $subtotal);

        $convertedOrder = $preorder->convertedOrder;
        $bankTransferDetails = $convertedOrder !== null && $convertedOrder->payment_method === 'bank_transfer'
            ? StoreSetting::bankTransferDetails()
            : null;
        $bankTransferQrUrl = $bankTransferDetails !== null
            && $bankTransferDetails['qr_image_path'] !== ''
            && Storage::disk('public')->exists($bankTransferDetails['qr_image_path'])
                ? asset('storage/'.$bankTransferDetails['qr_image_path'])
                : null;

        return view('client.preorders.claim', [
            'preorder' => $preorder,
            'selectedVariant' => $selectedVariant,
            'unitPrice' => $unitPrice,
            'subtotal' => $subtotal,
            'branches' => $branches,
            'savedAddresses' => $savedAddresses,
            'defaultSavedAddress' => $defaultSavedAddress,
            'prefillReceiverName' => $prefillReceiverName,
            'prefillReceiverPhone' => $prefillReceiverPhone,
            'prefillProvince' => $prefillProvince,
            'prefillWard' => $prefillWard,
            'prefillStreet' => $prefillStreet,
            'provinces' => VietnamAddressService::$official34Provinces,
            'shippingMethods' => $shippingQuotes,
            'vnpayEnabled' => $this->vnpayService->isConfigured(),
            'bankTransferEnabled' => $this->sepayPaymentService->isConfigured(),
            'momoEnabled' => $this->momoPaymentService->isConfigured(),
            'paypalEnabled' => $this->paypalPaymentService->isConfigured(),
            'bankTransferDetails' => $bankTransferDetails,
            'bankTransferQrUrl' => $bankTransferQrUrl,
        ]);
    }

    /**
     * Xác nhận mua & thanh toán ưu tiên trong cửa sổ 24h (hỗ trợ cả khách vãng lai & khách đã đăng nhập).
     */
    public function confirmPurchase(Request $request, string $token): RedirectResponse
    {
        $preorder = ProductPreorder::query()
            ->with(['product', 'variant'])
            ->where('access_token', $token)
            ->firstOrFail();

        if (! $preorder->canConfirmPurchase()) {
            return redirect()
                ->route('preorders.claim', ['token' => $token])
                ->withErrors(['preorder' => 'Suất đặt trước chưa đến thời điểm mở bán ưu tiên hoặc đã hết hạn.']);
        }

        // Lựa chọn dành cho thành viên đã đăng nhập muốn dùng trang Checkout đầy đủ (voucher, điểm thưởng, địa chỉ lưu sẵn)
        if ($request->boolean('use_standard_checkout') && $request->user() !== null) {
            $variantId = (int) ($request->input('product_variant_id') ?: $preorder->product_variant_id ?: $preorder->product?->variants()->where('is_active', true)->value('id'));
            $this->preorderService->unlockTokenInSession($request, $preorder);
            $this->cartService->add($request, $variantId, (int) $preorder->quantity);

            return redirect()
                ->route('checkout.create')
                ->with('status', "Đã mở khóa suất ưu tiên {$preorder->preorder_code} và đưa sản phẩm vào giỏ hàng. Mời bạn hoàn tất thanh toán.");
        }

        $isStorePickup = $request->input('fulfillment_type') === 'store_pickup';

        $validated = $request->validate([
            'product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'fulfillment_type' => ['required', Rule::in(['delivery', 'store_pickup'])],
            'pickup_branch_id' => [$isStorePickup ? 'required' : 'nullable', 'integer', 'exists:branches,id'],
            'receiver_name' => ['required', 'string', 'min:2', 'max:120'],
            'receiver_phone' => ['required', 'string', 'min:8', 'max:20'],
            'province' => [$isStorePickup ? 'nullable' : 'required', 'string', 'max:100'],
            'ward' => [$isStorePickup ? 'nullable' : 'required', 'string', 'max:100'],
            'street_address' => [$isStorePickup ? 'nullable' : 'required', 'string', 'max:255'],
            'shipping_method' => [$isStorePickup ? 'nullable' : 'required', 'string', Rule::in(array_keys(config('store.shipping_methods', [])))],
            'payment_method' => ['required', Rule::in(['cod', 'bank_transfer', 'vnpay', 'momo', 'paypal'])],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'receiver_name.required' => 'Vui lòng nhập họ tên người nhận.',
            'receiver_phone.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'province.required' => 'Vui lòng chọn Tỉnh / Thành phố giao hàng.',
            'ward.required' => 'Vui lòng nhập Phường / Xã giao hàng.',
            'street_address.required' => 'Vui lòng nhập địa chỉ cụ thể (số nhà, tên đường).',
            'pickup_branch_id.required' => 'Vui lòng chọn chi nhánh nhận máy.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
        ]);

        if ($validated['payment_method'] === 'vnpay' && ! $this->vnpayService->isConfigured()) {
            return back()->withErrors(['payment_method' => 'Cổng VNPay chưa được cấu hình.'])->withInput();
        }
        if ($validated['payment_method'] === 'bank_transfer' && ! $this->sepayPaymentService->isConfigured()) {
            return back()->withErrors(['payment_method' => 'Phương thức chuyển khoản QR chưa được cấu hình.'])->withInput();
        }
        if ($validated['payment_method'] === 'momo' && ! $this->momoPaymentService->isConfigured()) {
            return back()->withErrors(['payment_method' => 'MoMo Sandbox chưa được cấu hình.'])->withInput();
        }
        if ($validated['payment_method'] === 'paypal' && ! $this->paypalPaymentService->isConfigured()) {
            return back()->withErrors(['payment_method' => 'PayPal Sandbox chưa được cấu hình.'])->withInput();
        }

        $order = $this->preorderService->confirmPriorityOrder($preorder, $validated, $request->user());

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
                    ->route('preorders.claim', ['token' => $token])
                    ->withErrors(['payment' => $exception->getMessage()]);
            }

            return redirect()->away($paymentUrl);
        }

        $statusMessage = $order->payment_method === 'bank_transfer'
            ? "Đã tạo đơn hàng ưu tiên {$order->order_code}. Vui lòng chuyển khoản theo thông tin bên dưới để hoàn tất thanh toán."
            : "Xác nhận mua ưu tiên thành công! Mã đơn hàng của bạn là {$order->order_code}.";

        return redirect()
            ->route('preorders.claim', ['token' => $token])
            ->with('status', $statusMessage);
    }

    /**
     * Hủy suất đặt trước từ liên kết ưu tiên.
     */
    public function cancel(Request $request, string $token): RedirectResponse
    {
        $preorder = ProductPreorder::query()
            ->where('access_token', $token)
            ->firstOrFail();

        $this->preorderService->cancelPreorder(
            $preorder,
            $request->string('cancel_reason')->trim()->toString() ?: 'Khách hàng chủ động hủy suất đặt trước.',
        );

        return redirect()
            ->route('preorders.claim', ['token' => $token])
            ->with('status', "Đã hủy suất đặt trước {$preorder->preorder_code}.");
    }

    /**
     * Danh sách các suất đặt trước của khách hàng đã đăng nhập.
     */
    public function myPreorders(Request $request): View
    {
        $email = mb_strtolower(trim((string) $request->user()->email));
        $preorders = ProductPreorder::query()
            ->with(['product.images', 'variant', 'preferredBranch', 'convertedOrder'])
            ->where(function ($query) use ($request, $email): void {
                $query->where('user_id', $request->user()->getKey());
                if ($email !== '') {
                    $query->orWhere('customer_email', $email);
                }
            })
            ->latest()
            ->paginate(10);

        return view('client.preorders.my', [
            'preorders' => $preorders,
        ]);
    }

    /**
     * Tách thông tin Tỉnh/Thành, Phường/Xã và Địa chỉ cụ thể từ phiếu đặt trước + sổ địa chỉ đã lưu.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function resolvePrefillAddressParts(
        ?string $preorderAddress,
        ?UserAddress $matchedAddress,
        ?UserAddress $defaultSavedAddress,
    ): array {
        if ($matchedAddress !== null) {
            return [
                VietnamAddressService::normalizeTo34((string) $matchedAddress->province),
                trim((string) $matchedAddress->ward),
                trim((string) $matchedAddress->street_address),
            ];
        }

        $rawAddress = trim((string) ($preorderAddress ?? ''));
        if ($rawAddress === '' && $defaultSavedAddress !== null) {
            return [
                VietnamAddressService::normalizeTo34((string) $defaultSavedAddress->province),
                trim((string) $defaultSavedAddress->ward),
                trim((string) $defaultSavedAddress->street_address),
            ];
        }

        if ($rawAddress !== '') {
            $segments = array_values(array_filter(
                array_map('trim', explode(',', $rawAddress)),
                static fn (string $part): bool => $part !== '',
            ));

            if (count($segments) >= 2) {
                $lastSegment = $segments[count($segments) - 1];
                $normalizedLast = VietnamAddressService::normalizeTo34($lastSegment);

                if (in_array($normalizedLast, VietnamAddressService::$official34Provinces, true)) {
                    $province = $normalizedLast;
                    $remaining = array_slice($segments, 0, -1);
                    if (count($remaining) >= 2) {
                        $ward = (string) array_pop($remaining);
                        $street = implode(', ', $remaining);

                        return [$province, $ward, $street];
                    }

                    return [$province, '', implode(', ', $remaining)];
                }
            }
        }

        return [
            $defaultSavedAddress !== null ? VietnamAddressService::normalizeTo34((string) $defaultSavedAddress->province) : '',
            $defaultSavedAddress !== null ? trim((string) $defaultSavedAddress->ward) : '',
            $rawAddress !== '' ? $rawAddress : ($defaultSavedAddress !== null ? trim((string) $defaultSavedAddress->street_address) : ''),
        ];
    }
}
