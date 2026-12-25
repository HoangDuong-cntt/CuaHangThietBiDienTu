<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchTransfer;
use App\Models\Brand;
use App\Models\Product;
use App\Models\StockAlertSubscription;
use App\Models\UsedDeviceQcReport;
use App\Models\UsedDeviceUnit;
use App\Models\WarrantyPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LikeNewController extends Controller
{
    /**
     * Trang danh sách máy cũ Like New quản lý theo IMEI (/like-new) với bộ lọc đặc thù.
     */
    public function index(Request $request): View
    {
        $grade = trim((string) $request->query('grade', ''));
        $minBattery = $request->filled('min_battery') ? (int) $request->query('min_battery') : null;
        $origin = trim((string) $request->query('origin', ''));
        $branchId = $request->filled('branch_id') ? (int) $request->query('branch_id') : null;
        $brandId = $request->filled('brand_id') ? (int) $request->query('brand_id') : null;
        $search = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', 'price_asc');

        $query = UsedDeviceUnit::query()
            ->availableForSale()
            ->with(['product.brand', 'product.images', 'variant', 'branch', 'images', 'latestQcReport']);

        if (in_array($grade, array_keys(UsedDeviceUnit::GRADE_LABELS), true)) {
            $query->where('cosmetic_grade', $grade);
        }

        if ($minBattery !== null && $minBattery >= 70 && $minBattery <= 100) {
            $query->where('battery_health_percent', '>=', $minBattery);
        }

        if ($origin !== '' && in_array($origin, UsedDeviceUnit::ORIGIN_MARKETS, true)) {
            $query->where('origin_market', $origin);
        }

        if ($branchId !== null && $branchId > 0) {
            $query->where('branch_id', $branchId);
        }

        if ($brandId !== null && $brandId > 0) {
            $query->whereHas('product', fn ($q) => $q->where('brand_id', $brandId));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('imei', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('variant', fn ($vq) => $vq->where('color_name', 'like', "%{$search}%")
                        ->orWhere('storage', 'like', "%{$search}%"));
            });
        }

        match ($sort) {
            'price_desc' => $query->orderByDesc('selling_price'),
            'battery_desc' => $query->orderByDesc('battery_health_percent')->orderBy('selling_price'),
            'newest' => $query->latest('id'),
            default => $query->orderBy('selling_price'),
        };

        $units = $query->paginate(12)->withQueryString();

        // Gom theo Model nổi bật để khách dễ chọn theo dòng máy
        $modelSummaries = UsedDeviceUnit::query()
            ->availableForSale()
            ->with(['product.images', 'product.brand'])
            ->get()
            ->groupBy('product_id')
            ->map(function ($group): array {
                $first = $group->first();

                return [
                    'product' => $first->product,
                    'count' => $group->count(),
                    'min_price' => (float) $group->min('selling_price'),
                    'max_battery' => (int) $group->max('battery_health_percent'),
                    'grades' => $group->pluck('cosmetic_grade')->unique()->values()->all(),
                ];
            })
            ->sortByDesc('count')
            ->take(6)
            ->values();

        return view('client.like-new.index', [
            'units' => $units,
            'modelSummaries' => $modelSummaries,
            'branches' => Branch::query()->active()->orderByDesc('is_default')->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_visible', true)->orderBy('name')->get(),
            'grades' => UsedDeviceUnit::GRADE_LABELS,
            'origins' => UsedDeviceUnit::ORIGIN_MARKETS,
            'filters' => [
                'grade' => $grade,
                'min_battery' => $minBattery,
                'origin' => $origin,
                'branch_id' => $branchId,
                'brand_id' => $brandId,
                'q' => $search,
                'sort' => $sort,
            ],
        ]);
    }

    /**
     * PDP Like New gom theo Model, cho phép chọn từng chiếc IMEI cụ thể kèm ảnh thật, QC,
     * gói bảo hành mở rộng, đặt giữ tại chi nhánh & điều chuyển liên chi nhánh.
     * KHÔNG báo 404 khi Model hết máy Like New — hiển thị gợi ý + form đăng ký nhận tin!
     */
    public function show(Request $request, string $slug): View
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->with(['brand', 'category', 'images', 'variants'])
            ->firstOrFail();

        $availableUnits = UsedDeviceUnit::query()
            ->availableForSale()
            ->where('product_id', $product->id)
            ->with(['variant', 'branch', 'images', 'latestQcReport.inspector'])
            ->orderBy('selling_price')
            ->orderByDesc('battery_health_percent')
            ->get();

        $requestedUnitId = $request->filled('unit') ? (int) $request->query('unit') : null;
        $initialUnit = $requestedUnitId
            ? ($availableUnits->firstWhere('id', $requestedUnitId) ?? $availableUnits->first())
            : $availableUnits->first();

        $warrantyPackages = WarrantyPackage::query()->forLikeNew()->get();
        $branches = Branch::query()->active()->orderByDesc('is_default')->orderBy('name')->get();

        // Gợi ý máy Like New tương đương khi model hiện tại hết hàng (hoặc để khách tham khảo thêm)
        $suggestedUnits = UsedDeviceUnit::query()
            ->availableForSale()
            ->where('product_id', '!=', $product->id)
            ->with(['product.brand', 'product.images', 'variant', 'branch', 'images'])
            ->orderBy('selling_price')
            ->limit(4)
            ->get();

        $unitsPayload = $availableUnits->map(function (UsedDeviceUnit $unit): array {
            $qc = $unit->latestQcReport;
            $gallery = $unit->images->map(fn ($img): array => [
                'url' => $img->image_url,
                'caption' => $img->caption ?: 'Ảnh chụp thực tế máy',
            ])->values()->all();

            if ($gallery === []) {
                $gallery = [[
                    'url' => $unit->primaryImageUrl(),
                    'caption' => 'Ảnh minh họa dòng máy',
                ]];
            }

            $qcChecklist = [];
            $rawChecklist = is_array($qc?->checklist) ? $qc->checklist : [];
            foreach (UsedDeviceQcReport::CHECKLIST_LABELS as $key => $label) {
                $qcChecklist[] = [
                    'key' => $key,
                    'label' => $label,
                    'passed' => (bool) ($rawChecklist[$key] ?? true),
                ];
            }

            return [
                'id' => $unit->id,
                'variant_id' => $unit->product_variant_id,
                'masked_imei' => $unit->maskedImei(),
                'color_name' => $unit->variant?->color_name ?? 'Tiêu chuẩn',
                'ram' => $unit->variant?->ram ?? '',
                'storage' => $unit->variant?->storage ?? '',
                'cosmetic_grade' => $unit->cosmetic_grade,
                'grade_label' => $unit->gradeLabel(),
                'battery_health_percent' => $unit->battery_health_percent,
                'charge_cycles' => $unit->charge_cycles,
                'origin_market' => $unit->origin_market,
                'appearance_notes' => $unit->appearance_notes ?: 'Ngoại hình đẹp đều, màn hình sáng đẹp không ám ố, đã vượt qua bài test kỹ thuật tại D&D.',
                'accessories_included' => $unit->accessories_included ?: 'Cáp sạc nhanh zin, que chọc SIM',
                'selling_price' => (float) $unit->selling_price,
                'compare_at_price' => (float) ($unit->compare_at_price ?: $unit->variant?->price ?: 0),
                'discount_percent' => $unit->discountPercent(),
                'warranty_months' => $unit->warranty_months,
                'branch_id' => $unit->branch_id,
                'branch_name' => $unit->branch?->name ?? 'Chi nhánh chính',
                'branch_province' => $unit->branch?->province ?? '',
                'branch_address' => $unit->branch?->full_address ?? '',
                'gallery' => $gallery,
                'qc_passed_count' => $qc ? $qc->passedCount() : count(UsedDeviceQcReport::CHECKLIST_LABELS),
                'qc_total_count' => count(UsedDeviceQcReport::CHECKLIST_LABELS),
                'qc_note' => $qc?->summary_note,
                'qc_inspected_at' => $qc?->inspected_at?->format('d/m/Y'),
                'qc_checklist' => $qcChecklist,
            ];
        })->values()->all();

        $packagesPayload = $warrantyPackages->map(fn (WarrantyPackage $pkg): array => [
            'id' => $pkg->id,
            'code' => $pkg->code,
            'name' => $pkg->name,
            'description' => $pkg->description,
            'extra_months' => $pkg->extra_months,
            'price' => (float) $pkg->price,
        ])->values()->all();

        return view('client.like-new.show', [
            'product' => $product,
            'availableUnits' => $availableUnits,
            'initialUnit' => $initialUnit,
            'unitsPayload' => $unitsPayload,
            'packagesPayload' => $packagesPayload,
            'branches' => $branches,
            'suggestedUnits' => $suggestedUnits,
        ]);
    }

    /**
     * Yêu cầu đặt cọc điều chuyển chiếc IMEI từ chi nhánh đang giữ máy sang chi nhánh gần khách.
     */
    public function requestBranchTransfer(Request $request, UsedDeviceUnit $unit): RedirectResponse
    {
        $validated = $request->validate([
            'to_branch_id' => ['required', 'integer', 'exists:branches,id'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'regex:/^[0-9]{9,15}$/'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'to_branch_id.required' => 'Vui lòng chọn chi nhánh muốn nhận máy.',
            'customer_name.required' => 'Vui lòng nhập họ tên của bạn.',
            'customer_phone.regex' => 'Số điện thoại không hợp lệ (9–15 chữ số).',
        ]);

        if ((int) $validated['to_branch_id'] === (int) $unit->branch_id) {
            return back()->withErrors([
                'to_branch_id' => 'Chiếc máy này hiện đã có sẵn tại chi nhánh bạn chọn — bạn có thể đặt giữ máy trực tiếp!',
            ])->withInput();
        }

        $transfer = DB::transaction(function () use ($request, $unit, $validated): BranchTransfer {
            $lockedUnit = UsedDeviceUnit::query()->lockForUpdate()->findOrFail($unit->id);

            if (! $lockedUnit->isAvailableForSale()) {
                throw ValidationException::withMessages([
                    'to_branch_id' => 'Chiếc máy này vừa được khách hàng khác đặt giữ hoặc không còn sẵn sàng điều chuyển.',
                ]);
            }

            $transfer = BranchTransfer::query()->create([
                'transfer_code' => 'TRF'.now()->format('ymd').Str::upper(Str::random(5)),
                'used_device_unit_id' => $lockedUnit->id,
                'from_branch_id' => $lockedUnit->branch_id,
                'to_branch_id' => (int) $validated['to_branch_id'],
                'user_id' => $request->user()?->id,
                'customer_name' => trim((string) $validated['customer_name']),
                'customer_phone' => trim((string) $validated['customer_phone']),
                'deposit_amount' => 500000,
                'status' => BranchTransfer::STATUS_REQUESTED,
                'note' => isset($validated['note']) && trim((string) $validated['note']) !== '' ? trim((string) $validated['note']) : null,
                'requested_by' => $request->user()?->id,
                'eta_date' => now()->addDays(2)->toDateString(),
            ]);

            $lockedUnit->forceFill([
                'status' => UsedDeviceUnit::STATUS_IN_TRANSFER,
            ])->save();

            return $transfer;
        }, attempts: 3);

        return redirect()->route('like-new.show', $unit->product->slug)
            ->with('success', "Đã tạo phiếu đặt cọc điều chuyển [{$transfer->transfer_code}] (cọc 500.000đ). Dự kiến máy về chi nhánh đích ngày {$transfer->eta_date?->format('d/m/Y')}, nhân viên sẽ gọi xác nhận trong 15 phút!");
    }

    /**
     * Đăng ký nhận thông báo khi Model Like New hết hàng có máy mới về kho.
     */
    public function subscribeStockAlert(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:20'],
            'preferred_grade' => ['nullable', Rule::in(array_keys(UsedDeviceUnit::GRADE_LABELS))],
            'min_battery_health' => ['nullable', 'integer', 'min:75', 'max:100'],
        ], [
            'email.required' => 'Vui lòng nhập email để nhận thông báo khi máy về kho.',
            'email.email' => 'Địa chỉ email không hợp lệ.',
        ]);

        StockAlertSubscription::query()->updateOrCreate(
            [
                'product_id' => $product->id,
                'email' => strtolower(trim((string) $validated['email'])),
            ],
            [
                'user_id' => $request->user()?->id,
                'phone' => isset($validated['phone']) && trim((string) $validated['phone']) !== '' ? trim((string) $validated['phone']) : null,
                'preferred_grade' => $validated['preferred_grade'] ?? null,
                'min_battery_health' => $validated['min_battery_health'] ?? null,
                'notified_at' => null,
            ]
        );

        return redirect()->route('like-new.show', $product->slug)
            ->with('success', "Đã đăng ký nhận thông báo! Khi có chiếc {$product->name} Like New mới đạt chuẩn QC, D&D Store sẽ gửi thông báo ngay tới {$validated['email']}.");
    }
}
