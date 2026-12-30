<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\ProductGift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductPromotionController extends Controller
{
    public function index(): View
    {
        $bundles = ProductBundle::query()
            ->with(['product:id,name,slug', 'bundledProduct:id,name,slug'])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        $gifts = ProductGift::query()
            ->with(['product:id,name,slug', 'giftProduct:id,name,slug'])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'sku_master']);

        return view('admin.product-promotions.index', compact('bundles', 'gifts', 'products'));
    }

    public function storeBundle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'bundled_product_id' => ['required', 'integer', 'exists:products,id', 'different:product_id'],
            'discount_type' => ['required', Rule::in([ProductBundle::DISCOUNT_PERCENT, ProductBundle::DISCOUNT_FIXED_AMOUNT])],
            'discount_value' => ['required', 'numeric', 'gt:0'],
            'max_quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'label' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        ProductBundle::query()->updateOrCreate(
            [
                'product_id' => (int) $validated['product_id'],
                'bundled_product_id' => (int) $validated['bundled_product_id'],
            ],
            [
                'discount_type' => $validated['discount_type'],
                'discount_value' => (float) $validated['discount_value'],
                'max_quantity' => (int) ($validated['max_quantity'] ?? 1),
                'label' => $validated['label'] ?? null,
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
                'is_active' => $request->boolean('is_active', true),
            ],
        );

        return redirect()
            ->route('admin.product-promotions.index')
            ->with('success', 'Đã lưu combo mua kèm giảm thêm.');
    }

    public function toggleBundle(ProductBundle $bundle): RedirectResponse
    {
        $bundle->update(['is_active' => ! $bundle->is_active]);

        return redirect()
            ->route('admin.product-promotions.index')
            ->with('success', $bundle->is_active ? 'Đã bật combo mua kèm.' : 'Đã tạm tắt combo mua kèm.');
    }

    public function destroyBundle(ProductBundle $bundle): RedirectResponse
    {
        $bundle->delete();

        return redirect()
            ->route('admin.product-promotions.index')
            ->with('success', 'Đã xóa combo mua kèm.');
    }

    public function storeGift(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'gift_product_id' => ['nullable', 'integer', 'exists:products,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:500'],
            'badge_text' => ['nullable', 'string', 'max:60'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'gift_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        ProductGift::query()->create([
            'product_id' => $validated['product_id'] ?? null,
            'gift_product_id' => $validated['gift_product_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'badge_text' => $validated['badge_text'] ?? null,
            'payment_method' => filled($validated['payment_method'] ?? null) ? strtolower(trim((string) $validated['payment_method'])) : null,
            'min_order_amount' => (float) ($validated['min_order_amount'] ?? 0),
            'gift_discount_amount' => (float) ($validated['gift_discount_amount'] ?? 0),
            'starts_at' => $validated['starts_at'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.product-promotions.index')
            ->with('success', 'Đã thêm quà tặng kèm / ưu đãi thanh toán.');
    }

    public function updateGift(Request $request, ProductGift $gift): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:500'],
            'badge_text' => ['nullable', 'string', 'max:60'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'gift_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $gift->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'badge_text' => $validated['badge_text'] ?? null,
            'payment_method' => filled($validated['payment_method'] ?? null) ? strtolower(trim((string) $validated['payment_method'])) : null,
            'min_order_amount' => (float) ($validated['min_order_amount'] ?? 0),
            'gift_discount_amount' => (float) ($validated['gift_discount_amount'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.product-promotions.index')
            ->with('success', 'Đã cập nhật quà tặng / ưu đãi thanh toán.');
    }

    public function toggleGift(ProductGift $gift): RedirectResponse
    {
        $gift->update(['is_active' => ! $gift->is_active]);

        return redirect()
            ->route('admin.product-promotions.index')
            ->with('success', $gift->is_active ? 'Đã bật quà tặng / ưu đãi.' : 'Đã tạm tắt quà tặng / ưu đãi.');
    }

    public function destroyGift(ProductGift $gift): RedirectResponse
    {
        $gift->delete();

        return redirect()
            ->route('admin.product-promotions.index')
            ->with('success', 'Đã xóa quà tặng / ưu đãi.');
    }
}
