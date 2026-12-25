<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\ProductVariant;
use App\Models\TradeInRequest;
use App\Models\UsedDeviceQcReport;
use App\Models\UsedDeviceUnit;
use App\Models\UsedDeviceUnitImage;
use App\Services\DeviceRegistrationService;
use App\Services\UsedUnitInventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsedDeviceUnitController extends Controller
{
    public function __construct(
        private readonly UsedUnitInventoryService $usedUnitInventoryService,
    ) {}

    /**
     * Màn hình quản lý kho máy cũ Like New theo từng IMEI.
     */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $grade = (string) $request->query('grade', 'all');
        $branchId = $request->filled('branch_id') ? (int) $request->query('branch_id') : null;
        $search = trim((string) $request->query('search', ''));

        $query = UsedDeviceUnit::query()
            ->with(['product', 'variant', 'branch', 'images', 'latestQcReport.inspector', 'lockedByOrder', 'tradeInRequest']);

        if ($status !== 'all' && array_key_exists($status, UsedDeviceUnit::STATUS_LABELS)) {
            $query->where('status', $status);
        }

        if ($grade !== 'all' && array_key_exists($grade, UsedDeviceUnit::GRADE_LABELS)) {
            $query->where('cosmetic_grade', $grade);
        }

        if ($branchId !== null && $branchId > 0) {
            $query->where('branch_id', $branchId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('imei', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
            });
        }

        $units = $query->latest('id')->paginate(15)->withQueryString();

        $stats = [
            'qc_pending' => UsedDeviceUnit::where('status', UsedDeviceUnit::STATUS_QC_PENDING)->count(),
            'available' => UsedDeviceUnit::where('status', UsedDeviceUnit::STATUS_AVAILABLE)->where('is_published', true)->count(),
            'locked' => UsedDeviceUnit::where('status', UsedDeviceUnit::STATUS_LOCKED)->count(),
            'in_transfer' => UsedDeviceUnit::where('status', UsedDeviceUnit::STATUS_IN_TRANSFER)->count(),
            'sold' => UsedDeviceUnit::where('status', UsedDeviceUnit::STATUS_SOLD)->count(),
        ];

        $variants = ProductVariant::query()
            ->with('product')
            ->where('is_active', true)
            ->orderBy('product_id')
            ->orderBy('sku')
            ->get();

        $branches = Branch::query()->active()->orderByDesc('is_default')->orderBy('name')->get();

        return view('admin.used-devices.index', [
            'title' => 'Kho máy Like New (IMEI)',
            'units' => $units,
            'stats' => $stats,
            'variants' => $variants,
            'branches' => $branches,
            'statuses' => UsedDeviceUnit::STATUS_LABELS,
            'grades' => UsedDeviceUnit::GRADE_LABELS,
            'origins' => UsedDeviceUnit::ORIGIN_MARKETS,
            'qcChecklistLabels' => UsedDeviceQcReport::CHECKLIST_LABELS,
            'filters' => [
                'status' => $status,
                'grade' => $grade,
                'branch_id' => $branchId,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Nhập kho 1 chiếc máy Like New mới theo IMEI kèm ảnh chụp thật.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'imei' => DeviceRegistrationService::normalizeImei($request->input('imei')),
            'serial_number' => DeviceRegistrationService::normalizeSerial($request->input('serial_number')),
        ]);

        $validated = $request->validate([
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'imei' => ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9]+$/', 'unique:used_device_units,imei'],
            'serial_number' => ['nullable', 'string', 'max:100', 'unique:used_device_units,serial_number'],
            'cosmetic_grade' => ['required', Rule::in(array_keys(UsedDeviceUnit::GRADE_LABELS))],
            'battery_health_percent' => ['required', 'integer', 'min:50', 'max:100'],
            'charge_cycles' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'origin_market' => ['required', Rule::in(UsedDeviceUnit::ORIGIN_MARKETS)],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:100000'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0'],
            'warranty_months' => ['required', 'integer', 'min:0', 'max:36'],
            'appearance_notes' => ['nullable', 'string', 'max:1500'],
            'accessories_included' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in([UsedDeviceUnit::STATUS_QC_PENDING, UsedDeviceUnit::STATUS_AVAILABLE])],
            'is_published' => ['nullable', 'boolean'],
            'photos' => ['nullable', 'array', 'max:6'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'imei.required' => 'Vui lòng nhập mã IMEI của thiết bị.',
            'imei.regex' => 'IMEI chỉ được chứa chữ số (10–20 số).',
            'imei.unique' => 'Mã IMEI này đã tồn tại trong kho Like New.',
        ]);

        $variant = ProductVariant::query()->with('product')->findOrFail((int) $validated['product_variant_id']);

        $unit = DB::transaction(function () use ($request, $validated, $variant): UsedDeviceUnit {
            $publish = $validated['status'] === UsedDeviceUnit::STATUS_AVAILABLE && $request->boolean('is_published');

            $unit = UsedDeviceUnit::query()->create([
                'product_id' => $variant->product_id,
                'product_variant_id' => $variant->id,
                'branch_id' => (int) $validated['branch_id'],
                'imei' => $validated['imei'],
                'serial_number' => $validated['serial_number'] ?? null,
                'cosmetic_grade' => $validated['cosmetic_grade'],
                'battery_health_percent' => (int) $validated['battery_health_percent'],
                'charge_cycles' => $validated['charge_cycles'] ?? null,
                'origin_market' => $validated['origin_market'],
                'cost_price' => $validated['cost_price'] ?? null,
                'selling_price' => $validated['selling_price'],
                'compare_at_price' => $validated['compare_at_price'] ?? ($variant->price ?: $variant->product->base_price),
                'warranty_months' => (int) $validated['warranty_months'],
                'appearance_notes' => $validated['appearance_notes'] ?? null,
                'accessories_included' => $validated['accessories_included'] ?? 'Cáp sạc nhanh, que chọc SIM',
                'status' => $validated['status'],
                'is_published' => $publish,
                'created_by' => $request->user()?->id,
            ]);

            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $idx => $photo) {
                    $storedPath = $photo->store('used-devices', 'public');
                    UsedDeviceUnitImage::query()->create([
                        'used_device_unit_id' => $unit->id,
                        'image_url' => '/storage/'.$storedPath,
                        'caption' => $idx === 0 ? 'Ảnh mặt trước / tổng thể' : 'Ảnh góc chi tiết #'.($idx + 1),
                        'sort_order' => $idx,
                        'is_primary' => $idx === 0,
                    ]);
                }
            }

            return $unit;
        });

        return redirect()->route('admin.used-devices.index')
            ->with('success', "Đã nhập kho máy Like New IMEI [{$unit->imei}] thành công!");
    }

    /**
     * Cập nhật phân hạng, định giá, chi nhánh, ảnh thật và trạng thái đăng bán của chiếc máy Like New.
     */
    public function update(Request $request, UsedDeviceUnit $unit): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'cosmetic_grade' => ['required', Rule::in(array_keys(UsedDeviceUnit::GRADE_LABELS))],
            'battery_health_percent' => ['required', 'integer', 'min:50', 'max:100'],
            'charge_cycles' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'origin_market' => ['required', Rule::in(UsedDeviceUnit::ORIGIN_MARKETS)],
            'selling_price' => ['required', 'numeric', 'min:100000'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0'],
            'warranty_months' => ['required', 'integer', 'min:0', 'max:36'],
            'appearance_notes' => ['nullable', 'string', 'max:1500'],
            'accessories_included' => ['nullable', 'string', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
            'photos' => ['nullable', 'array', 'max:6'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        DB::transaction(function () use ($request, $unit, $validated): void {
            $unit->update([
                'branch_id' => (int) $validated['branch_id'],
                'cosmetic_grade' => $validated['cosmetic_grade'],
                'battery_health_percent' => (int) $validated['battery_health_percent'],
                'charge_cycles' => $validated['charge_cycles'] ?? null,
                'origin_market' => $validated['origin_market'],
                'selling_price' => $validated['selling_price'],
                'compare_at_price' => $validated['compare_at_price'] ?? $unit->compare_at_price,
                'warranty_months' => (int) $validated['warranty_months'],
                'appearance_notes' => $validated['appearance_notes'] ?? null,
                'accessories_included' => $validated['accessories_included'] ?? null,
                'is_published' => $unit->status === UsedDeviceUnit::STATUS_AVAILABLE
                    ? $request->boolean('is_published')
                    : false,
            ]);

            if ($request->hasFile('photos')) {
                $nextOrder = ((int) $unit->images()->max('sort_order')) + 1;
                $hasPrimary = $unit->images()->where('is_primary', true)->exists();
                foreach ($request->file('photos') as $idx => $photo) {
                    $storedPath = $photo->store('used-devices', 'public');
                    UsedDeviceUnitImage::query()->create([
                        'used_device_unit_id' => $unit->id,
                        'image_url' => '/storage/'.$storedPath,
                        'caption' => 'Ảnh thực tế bổ sung #'.($nextOrder + $idx),
                        'sort_order' => $nextOrder + $idx,
                        'is_primary' => ! $hasPrimary && $idx === 0,
                    ]);
                }
            }
        });

        return redirect()->route('admin.used-devices.index')
            ->with('success', "Đã cập nhật thông tin máy IMEI [{$unit->imei}].");
    }

    /**
     * Ghi nhận phiếu kiểm định QC 8 hạng mục cho máy Like New và tự động chuyển sang sẵn sàng bán nếu đạt chuẩn.
     */
    public function storeQcReport(Request $request, UsedDeviceUnit $unit): RedirectResponse
    {
        $validated = $request->validate([
            'checklist' => ['nullable', 'array'],
            'overall_result' => ['required', Rule::in([
                UsedDeviceQcReport::RESULT_PASSED,
                UsedDeviceQcReport::RESULT_PASSED_WITH_NOTES,
                UsedDeviceQcReport::RESULT_FAILED,
            ])],
            'summary_note' => ['nullable', 'string', 'max:1000'],
            'auto_publish' => ['nullable', 'boolean'],
        ]);

        $normalizedChecklist = [];
        foreach (array_keys(UsedDeviceQcReport::CHECKLIST_LABELS) as $key) {
            $normalizedChecklist[$key] = ! empty($validated['checklist'][$key]);
        }

        DB::transaction(function () use ($request, $unit, $validated, $normalizedChecklist): void {
            UsedDeviceQcReport::query()->create([
                'used_device_unit_id' => $unit->id,
                'inspector_id' => $request->user()?->id,
                'checklist' => $normalizedChecklist,
                'overall_result' => $validated['overall_result'],
                'summary_note' => $validated['summary_note'] ?? null,
                'inspected_at' => now(),
            ]);

            if ($validated['overall_result'] === UsedDeviceQcReport::RESULT_FAILED) {
                $unit->forceFill([
                    'status' => UsedDeviceUnit::STATUS_QC_PENDING,
                    'is_published' => false,
                ])->save();
            } elseif (in_array($unit->status, [UsedDeviceUnit::STATUS_QC_PENDING, UsedDeviceUnit::STATUS_RETURNED], true)) {
                $unit->forceFill([
                    'status' => UsedDeviceUnit::STATUS_AVAILABLE,
                    'is_published' => $request->boolean('auto_publish', true),
                ])->save();
            }
        });

        return redirect()->route('admin.used-devices.index')
            ->with('success', "Đã lưu phiếu kiểm định QC cho máy IMEI [{$unit->imei}].");
    }

    /**
     * Bật/Tắt đăng bán lên web (chỉ áp dụng khi máy đang ở trạng thái available).
     */
    public function togglePublish(UsedDeviceUnit $unit): RedirectResponse
    {
        if ($unit->status !== UsedDeviceUnit::STATUS_AVAILABLE) {
            return redirect()->route('admin.used-devices.index')
                ->with('error', "Không thể bật đăng bán vì máy [{$unit->imei}] đang ở trạng thái [{$unit->statusLabel()}].");
        }

        $unit->update(['is_published' => ! $unit->is_published]);

        return redirect()->route('admin.used-devices.index')
            ->with('success', $unit->is_published
                ? "Đã đăng bán máy IMEI [{$unit->imei}] lên trang Máy cũ Like New."
                : "Đã ẩn máy IMEI [{$unit->imei}] khỏi trang công khai.");
    }

    /**
     * Nhả khóa thủ công / hoàn kho (Re-stock) về trạng thái sẵn sàng bán.
     */
    public function restock(UsedDeviceUnit $unit): RedirectResponse
    {
        $unit->forceFill([
            'status' => UsedDeviceUnit::STATUS_AVAILABLE,
            'locked_by_order_id' => null,
            'locked_until' => null,
            'sold_at' => null,
        ])->save();

        return redirect()->route('admin.used-devices.index')
            ->with('success', "Đã hoàn kho máy IMEI [{$unit->imei}] về trạng thái sẵn sàng bán.");
    }

    /**
     * Xóa 1 ảnh chụp thật khỏi chiếc máy Like New.
     */
    public function destroyImage(UsedDeviceUnit $unit, UsedDeviceUnitImage $image): RedirectResponse
    {
        if ((int) $image->used_device_unit_id !== (int) $unit->id) {
            abort(404);
        }

        if (str_starts_with($image->image_url, '/storage/')) {
            Storage::disk('public')->delete(substr($image->image_url, strlen('/storage/')));
        }

        $image->delete();

        return redirect()->route('admin.used-devices.index')
            ->with('success', 'Đã xóa ảnh thực tế của máy.');
    }

    /**
     * Chuyển nhanh 1 phiếu Thu cũ đổi mới đã hoàn tất vào kho máy Like New (1-click).
     */
    public function importFromTradeIn(Request $request, TradeInRequest $tradeInRequest): RedirectResponse
    {
        if ($tradeInRequest->status !== TradeInRequest::STATUS_COMPLETED) {
            return back()->with('error', 'Chỉ có thể chuyển vào kho Like New khi phiếu Thu cũ đổi mới đã Hoàn tất.');
        }

        $request->merge([
            'imei' => DeviceRegistrationService::normalizeImei($request->input('imei') ?: $tradeInRequest->device_serial_imei),
        ]);

        $validated = $request->validate([
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'imei' => ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9]+$/', 'unique:used_device_units,imei'],
            'battery_health_percent' => ['required', 'integer', 'min:50', 'max:100'],
            'selling_price' => ['required', 'numeric', 'min:100000'],
            'origin_market' => ['required', Rule::in(UsedDeviceUnit::ORIGIN_MARKETS)],
        ]);

        $unit = $this->usedUnitInventoryService->importFromTradeIn($tradeInRequest, $request->user(), $validated);

        return redirect()->route('admin.used-devices.index')
            ->with('success', "Đã nhập máy từ phiếu thu cũ [{$tradeInRequest->request_code}] vào kho Like New (IMEI {$unit->imei}) ở trạng thái Chờ QC!");
    }
}
