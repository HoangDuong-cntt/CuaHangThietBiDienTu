<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\ProductPromotionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    public function index(Request $request, ProductPromotionService $promotionService): View
    {
        $items = $this->cartService->contents($request);
        $subtotal = (float) $items->sum('lineTotal');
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
        $bundleResult = $promotionService->calculateBundleDiscounts($bundleLines);

        return view('store.cart.index', [
            'items' => $items,
            'subtotal' => $subtotal,
            'bundleDiscount' => (float) $bundleResult['total_discount'],
            'appliedBundles' => $bundleResult['applied_bundles'],
        ]);
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'variant_id' => ['required_without:used_device_unit_id', 'nullable', 'integer', 'exists:product_variants,id'],
            'used_device_unit_id' => ['nullable', 'integer', 'exists:used_device_units,id'],
            'warranty_package_id' => ['nullable', 'integer', 'exists:warranty_packages,id'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
            'buy_now' => ['sometimes', 'boolean'],
            'fulfillment' => ['sometimes', 'nullable', 'in:delivery,store_pickup'],
            'branch_id' => ['sometimes', 'nullable', 'integer', 'exists:branches,id'],
        ]);

        if (! empty($validated['used_device_unit_id'])) {
            $this->cartService->addUsedUnit(
                $request,
                (int) $validated['used_device_unit_id'],
                isset($validated['warranty_package_id']) ? (int) $validated['warranty_package_id'] : null,
            );
        } else {
            $this->cartService->add(
                $request,
                (int) $validated['variant_id'],
                (int) ($validated['quantity'] ?? 1),
                isset($validated['warranty_package_id']) ? (int) $validated['warranty_package_id'] : null,
            );
        }

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                ['message' => 'Đã thêm sản phẩm vào giỏ hàng.'],
                $this->cartService->summary($request),
            ));
        }

        if ($request->boolean('buy_now')) {
            $params = [];
            if (! empty($validated['fulfillment'])) {
                $params['fulfillment'] = $validated['fulfillment'];
            }
            if (! empty($validated['branch_id'])) {
                $params['branch_id'] = $validated['branch_id'];
            }

            return redirect()->route('checkout.create', $params);
        }

        return redirect()->route('cart.index')->with('status', 'Đã thêm sản phẩm vào giỏ hàng.');
    }

    public function update(Request $request, int $variantId): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $this->cartService->update($request, $variantId, (int) $validated['quantity']);

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                ['message' => 'Đã cập nhật giỏ hàng.'],
                $this->cartService->summary($request),
            ));
        }

        return redirect()->route('cart.index')->with('status', 'Đã cập nhật giỏ hàng.');
    }

    public function remove(Request $request, int $variantId): JsonResponse|RedirectResponse
    {
        $this->cartService->remove($request, $variantId);

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                ['message' => 'Đã xóa sản phẩm khỏi giỏ hàng.'],
                $this->cartService->summary($request),
            ));
        }

        return redirect()->route('cart.index')->with('status', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }

    public function removeUsedUnit(Request $request, int $usedUnitId): JsonResponse|RedirectResponse
    {
        $this->cartService->removeUsedUnit($request, $usedUnitId);

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                ['message' => 'Đã xóa chiếc máy Like New khỏi giỏ hàng.'],
                $this->cartService->summary($request),
            ));
        }

        return redirect()->route('cart.index')->with('status', 'Đã xóa chiếc máy Like New khỏi giỏ hàng.');
    }
}
