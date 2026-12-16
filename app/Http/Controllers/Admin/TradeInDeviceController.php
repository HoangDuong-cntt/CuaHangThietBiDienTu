<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\TradeInDevice;
use App\Services\TradeInSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TradeInDeviceController extends Controller
{
    public function __construct(protected TradeInSettings $tradeInSettings) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = trim((string) $request->query('category_id', ''));

        $query = TradeInDevice::query()
            ->with(['category:id,name', 'brand:id,name'])
            ->orderBy('sort_order')
            ->orderBy('model_name');

        if ($search !== '') {
            $query->where(static function ($q) use ($search): void {
                $q->where('model_name', 'like', "%{$search}%")
                    ->orWhere('storage_variant', 'like', "%{$search}%");
            });
        }

        if ($categoryId !== '' && is_numeric($categoryId)) {
            $query->where('category_id', (int) $categoryId);
        }

        $devices = $query->paginate(20)->withQueryString();
        $categories = Category::query()->orderBy('sort_order')->get(['id', 'name']);
        $brands = Brand::query()->orderBy('name')->get(['id', 'name']);

        $stats = [
            'total' => TradeInDevice::query()->count(),
            'active' => TradeInDevice::query()->where('is_active', true)->count(),
            'next_sort_order' => ((int) TradeInDevice::query()->max('sort_order')) + 1,
        ];

        return view('admin.trade-in.devices', [
            'devices' => $devices,
            'categories' => $categories,
            'brands' => $brands,
            'stats' => $stats,
            'pricingRules' => $this->tradeInSettings->pricingRules(),
            'search' => $search,
            'categoryId' => $categoryId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateDevice($request);
        TradeInDevice::create($validated);

        return redirect()->route('admin.trade-in.devices.index')
            ->with('success', "Đã thêm thiết bị thu cũ [{$validated['model_name']}] vào bảng giá.");
    }

    public function update(Request $request, TradeInDevice $device): RedirectResponse
    {
        $validated = $this->validateDevice($request, $device->sort_order);
        $device->update($validated);

        return redirect()->route('admin.trade-in.devices.index')
            ->with('success', "Đã cập nhật bảng giá cho [{$device->displayLabel()}].");
    }

    public function toggleStatus(TradeInDevice $device): RedirectResponse
    {
        $device->update(['is_active' => ! $device->is_active]);

        return redirect()->route('admin.trade-in.devices.index')
            ->with('success', $device->is_active
                ? "Đã bật thu mua cho [{$device->displayLabel()}]."
                : "Đã tạm ẩn [{$device->displayLabel()}] khỏi bảng giá.");
    }

    public function destroy(TradeInDevice $device): RedirectResponse
    {
        $label = $device->displayLabel();
        $device->delete();

        return redirect()->route('admin.trade-in.devices.index')
            ->with('success', "Đã xóa [{$label}] khỏi bảng giá thu cũ.");
    }

    /**
     * Đồng bộ tự động bảng giá thu cũ từ Kho sản phẩm hiện có (bỏ qua dòng đã tồn tại).
     */
    public function syncFromCatalog(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'trade_in_percent' => ['required', 'integer', 'min:20', 'max:90'],
            'bonus_percent' => ['required', 'integer', 'min:0', 'max:50'],
            'max_bonus_amount' => ['required', 'numeric', 'min:0', 'max:50000000'],
        ]);

        $query = Product::query()
            ->where('is_active', true)
            ->orderByDesc('total_sold')
            ->orderBy('name');

        if (! empty($validated['category_id'])) {
            $selectedCatId = (int) $validated['category_id'];
            $childCatIds = Category::query()->where('parent_id', $selectedCatId)->pluck('id')->all();
            $query->whereIn('category_id', array_merge([$selectedCatId], $childCatIds));
        }

        $products = $query->get(['id', 'category_id', 'brand_id', 'name', 'base_price', 'sale_price']);
        $ratio = ((int) $validated['trade_in_percent']) / 100.0;
        $bonusPct = (int) $validated['bonus_percent'];
        $maxBonus = (float) $validated['max_bonus_amount'];

        $existingKeys = TradeInDevice::query()
            ->get(['model_name', 'storage_variant'])
            ->map(static fn (TradeInDevice $d): string => mb_strtolower(trim($d->model_name)).'|'.mb_strtolower(trim((string) ($d->storage_variant ?? ''))))
            ->flip()
            ->all();

        $nextOrder = (int) TradeInDevice::query()->max('sort_order');
        $created = 0;
        $skipped = 0;

        $rules = $this->tradeInSettings->pricingRules();
        $roundingStep = (int) $rules['rounding_step'];
        $minDevicePrice = (float) $rules['min_device_price'];

        foreach ($products as $product) {
            $modelName = trim($product->name);
            $key = mb_strtolower($modelName).'|';

            if (isset($existingKeys[$key])) {
                $skipped++;

                continue;
            }

            $baseRef = (float) ($product->sale_price ?? $product->base_price);
            $maxTradeIn = max($minDevicePrice, $this->tradeInSettings->roundAmount($baseRef * $ratio, $roundingStep));

            $nextOrder++;
            TradeInDevice::create([
                'category_id' => $product->category_id,
                'brand_id' => $product->brand_id,
                'model_name' => mb_substr($modelName, 0, 180),
                'storage_variant' => null,
                'max_trade_in_price' => $maxTradeIn,
                'bonus_percent' => $bonusPct,
                'max_bonus_amount' => $maxBonus,
                'accept_non_working' => false,
                'is_active' => true,
                'sort_order' => $nextOrder,
            ]);

            $existingKeys[$key] = true;
            $created++;
        }

        return redirect()->route('admin.trade-in.devices.index')
            ->with('success', "Đã đồng bộ từ Kho sản phẩm: thêm mới {$created} dòng máy (tỷ lệ {$validated['trade_in_percent']}%), bỏ qua {$skipped} dòng đã có.");
    }

    /**
     * Điều chỉnh hàng loạt giá thu tối đa / trợ giá theo % hoặc số tiền cố định.
     */
    public function bulkAdjustPrices(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'adjust_mode' => ['required', 'in:percent,fixed_amount'],
            'adjust_value' => ['required', 'numeric', 'min:-90000000', 'max:90000000'],
            'bonus_percent' => ['nullable', 'integer', 'min:0', 'max:50'],
            'max_bonus_amount' => ['nullable', 'numeric', 'min:0', 'max:50000000'],
        ]);

        if ($validated['adjust_mode'] === 'percent' && ((float) $validated['adjust_value'] < -80 || (float) $validated['adjust_value'] > 200)) {
            return redirect()->route('admin.trade-in.devices.index')
                ->with('error', 'Tỷ lệ điều chỉnh hàng loạt theo % phải nằm trong khoảng từ -80% đến +200%.');
        }

        $query = TradeInDevice::query();
        if (! empty($validated['category_id'])) {
            $selectedCatId = (int) $validated['category_id'];
            $childCatIds = Category::query()->where('parent_id', $selectedCatId)->pluck('id')->all();
            $query->whereIn('category_id', array_merge([$selectedCatId], $childCatIds));
        }

        $rules = $this->tradeInSettings->pricingRules();
        $roundingStep = (int) $rules['rounding_step'];
        $minDevicePrice = (float) $rules['min_device_price'];
        $adjustValue = (float) $validated['adjust_value'];
        $updatedCount = 0;

        $query->orderBy('id')->chunkById(200, function ($devices) use ($validated, $adjustValue, $roundingStep, $minDevicePrice, &$updatedCount): void {
            foreach ($devices as $device) {
                $current = (float) $device->max_trade_in_price;
                $rawNew = $validated['adjust_mode'] === 'percent'
                    ? $current * (1 + ($adjustValue / 100.0))
                    : $current + $adjustValue;

                $newPrice = max($minDevicePrice, min(500000000.0, $this->tradeInSettings->roundAmount($rawNew, $roundingStep)));
                $updates = ['max_trade_in_price' => $newPrice];

                if (isset($validated['bonus_percent']) && $validated['bonus_percent'] !== null && $validated['bonus_percent'] !== '') {
                    $updates['bonus_percent'] = (int) $validated['bonus_percent'];
                }
                if (isset($validated['max_bonus_amount']) && $validated['max_bonus_amount'] !== null && $validated['max_bonus_amount'] !== '') {
                    $updates['max_bonus_amount'] = (float) $validated['max_bonus_amount'];
                }

                $device->update($updates);
                $updatedCount++;
            }
        });

        return redirect()->route('admin.trade-in.devices.index')
            ->with('success', "Đã điều chỉnh giá thu hàng loạt cho {$updatedCount} dòng máy thành công!");
    }

    /**
     * Sửa nhanh giá thu tối đa ngay trên dòng bảng (AJAX).
     */
    public function quickPrice(Request $request, TradeInDevice $device): JsonResponse
    {
        $validated = $request->validate([
            'max_trade_in_price' => ['required', 'numeric', 'min:50000', 'max:500000000'],
        ]);

        $device->update([
            'max_trade_in_price' => (float) $validated['max_trade_in_price'],
        ]);

        return response()->json([
            'success' => true,
            'max_trade_in_price' => (float) $device->max_trade_in_price,
            'formatted' => number_format((float) $device->max_trade_in_price, 0, ',', '.').' đ',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateDevice(Request $request, int $defaultSortOrder = 0): array
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'model_name' => ['required', 'string', 'max:180'],
            'storage_variant' => ['nullable', 'string', 'max:60'],
            'max_trade_in_price' => ['required', 'numeric', 'min:50000', 'max:500000000'],
            'bonus_percent' => ['required', 'integer', 'min:0', 'max:50'],
            'max_bonus_amount' => ['required', 'numeric', 'min:0', 'max:50000000'],
            'accept_non_working' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
        ]);

        return [
            'category_id' => $validated['category_id'] ?? null,
            'brand_id' => $validated['brand_id'] ?? null,
            'model_name' => trim((string) $validated['model_name']),
            'storage_variant' => isset($validated['storage_variant']) && trim((string) $validated['storage_variant']) !== ''
                ? trim((string) $validated['storage_variant'])
                : null,
            'max_trade_in_price' => (float) $validated['max_trade_in_price'],
            'bonus_percent' => (int) $validated['bonus_percent'],
            'max_bonus_amount' => (float) $validated['max_bonus_amount'],
            'accept_non_working' => (bool) ($validated['accept_non_working'] ?? false),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : $defaultSortOrder,
        ];
    }
}
