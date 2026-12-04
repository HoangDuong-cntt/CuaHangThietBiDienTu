<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\ProductVariant;
use App\Services\AtomicStockService;
use App\Services\VietnamAddressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Chỉ Quản trị viên (Admin) mới có quyền quản lý chi nhánh.');

        $branches = Branch::query()
            ->withCount('orders')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        return view('admin.branches.index', [
            'title' => 'Quản lý Chi nhánh',
            'branches' => $branches,
            'provinces' => VietnamAddressService::$official34Provinces,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $this->validateBranchRequest($request);

        $isDefault = $request->boolean('is_default');
        if (Branch::query()->count() === 0) {
            $isDefault = true;
        }

        DB::transaction(function () use ($request, $validated, $isDefault): void {
            if ($isDefault) {
                Branch::query()->update(['is_default' => false]);
            }

            Branch::query()->create([
                'code' => $validated['code'],
                'name' => trim($validated['name']),
                'phone' => trim($validated['phone']),
                'province' => VietnamAddressService::normalizeTo34($validated['province']),
                'ward' => trim($validated['ward']),
                'street_address' => trim($validated['street_address']),
                'is_default' => $isDefault,
                'is_active' => $isDefault ? true : $request->boolean('is_active', true),
            ]);
        });

        return back()->with('success', 'Đã thêm chi nhánh mới thành công.');
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $this->validateBranchRequest($request, $branch);

        $isDefault = $request->boolean('is_default') || $branch->is_default;
        $isActive = $isDefault ? true : $request->boolean('is_active');

        DB::transaction(function () use ($branch, $validated, $isDefault, $isActive): void {
            if ($isDefault) {
                Branch::query()->where('id', '!=', $branch->id)->update(['is_default' => false]);
            }

            $branch->update([
                'code' => $validated['code'],
                'name' => trim($validated['name']),
                'phone' => trim($validated['phone']),
                'province' => VietnamAddressService::normalizeTo34($validated['province']),
                'ward' => trim($validated['ward']),
                'street_address' => trim($validated['street_address']),
                'is_default' => $isDefault,
                'is_active' => $isActive,
            ]);
        });

        return back()->with('success', "Đã cập nhật chi nhánh {$branch->name}.");
    }

    /**
     * Chuẩn hóa mã chi nhánh (viết hoa, cắt khoảng trắng) trước khi kiểm tra unique.
     *
     * @return array<string, mixed>
     */
    private function validateBranchRequest(Request $request, ?Branch $branch = null): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
        ]);

        $uniqueRule = Rule::unique('branches', 'code');
        if ($branch !== null) {
            $uniqueRule->ignore($branch->id);
        }

        return $request->validate([
            'code' => ['required', 'string', 'max:30', $uniqueRule],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'province' => ['required', 'string', 'max:100'],
            'ward' => ['required', 'string', 'max:100'],
            'street_address' => ['required', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    public function setDefault(Request $request, Branch $branch): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        DB::transaction(function () use ($branch): void {
            Branch::query()->update(['is_default' => false]);
            $branch->update(['is_default' => true, 'is_active' => true]);
        });

        return back()->with('success', "Đã đặt {$branch->name} làm chi nhánh mặc định.");
    }

    public function inventory(Request $request, Branch $branch): View
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $keyword = trim((string) $request->query('q', ''));
        $variants = ProductVariant::query()
            ->with(['product', 'branchInventories' => fn ($q) => $q->where('branch_id', $branch->id)])
            ->when($keyword !== '', function ($query) use ($keyword): void {
                $query->where(function ($sub) use ($keyword): void {
                    $sub->where('sku', 'like', "%{$keyword}%")
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$keyword}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.branches.inventory', [
            'title' => "Tồn kho - {$branch->name}",
            'branch' => $branch,
            'variants' => $variants,
            'keyword' => $keyword,
        ]);
    }

    public function updateInventory(Request $request, Branch $branch): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'stocks' => ['required', 'array'],
            'stocks.*' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        DB::transaction(function () use ($branch, $validated): void {
            foreach ($validated['stocks'] as $variantId => $qty) {
                $variant = ProductVariant::query()->find((int) $variantId);
                if ($variant === null) {
                    continue;
                }

                BranchInventory::query()->updateOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'product_variant_id' => $variant->id,
                    ],
                    [
                        'stock_quantity' => (int) $qty,
                    ],
                );

                $variant->syncTotalStockQuantity();
            }
        });

        app(AtomicStockService::class)->invalidateBranchVariants($branch->id, array_keys($validated['stocks']));

        return back()->with('success', "Đã cập nhật tồn kho cho chi nhánh {$branch->name}.");
    }
}
