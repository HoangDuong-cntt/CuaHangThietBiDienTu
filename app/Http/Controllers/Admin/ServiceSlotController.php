<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\ServiceAppointmentSlot;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceSlotController extends Controller
{
    public function index(): View
    {
        $slots = ServiceAppointmentSlot::query()
            ->with('branch')
            ->withCount([
                'serviceRequests as booked_count' => static fn ($query) => $query->where('status', '!=', 'cancelled'),
            ])
            ->orderByDesc('starts_at')
            ->paginate(30);

        return view('admin.service-requests.slots', [
            'slots' => $slots,
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
            'slotBranches' => Branch::query()
                ->where(static function (Builder $query) use ($slots): void {
                    $query->where('is_active', true)
                        ->orWhereIn('id', $slots->pluck('branch_id')->filter()->unique());
                })
                ->orderBy('name')
                ->get(),
            'methods' => ServiceAppointmentSlot::METHODS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'method' => ['required', Rule::in(array_keys(ServiceAppointmentSlot::METHODS))],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated): void {
            $branch = Branch::query()->lockForUpdate()->findOrFail($validated['branch_id']);
            if (! $branch->is_active) {
                throw ValidationException::withMessages([
                    'branch_id' => 'Chỉ có thể mở lịch tại chi nhánh đang hoạt động.',
                ]);
            }

            $startsAt = CarbonImmutable::parse($validated['starts_at'], config('app.timezone'))->format('Y-m-d H:i:s');
            $duplicateSlot = ServiceAppointmentSlot::query()
                ->where('branch_id', $validated['branch_id'])
                ->where('method', $validated['method'])
                ->where('starts_at', $startsAt)
                ->exists();

            if ($duplicateSlot) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Chi nhánh đã có khung giờ cùng hình thức bắt đầu vào thời điểm này.',
                ]);
            }

            ServiceAppointmentSlot::query()->create([
                ...$validated,
                'starts_at' => $startsAt,
                'ends_at' => CarbonImmutable::parse($validated['ends_at'], config('app.timezone'))->format('Y-m-d H:i:s'),
                'is_active' => true,
            ]);
        });

        return redirect()
            ->route('admin.service-slots.index')
            ->with('success', 'Đã tạo khung giờ dịch vụ.');
    }

    public function update(Request $request, ServiceAppointmentSlot $serviceSlot): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'method' => ['required', Rule::in(array_keys(ServiceAppointmentSlot::METHODS))],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request, $serviceSlot): void {
            $lockedSlot = ServiceAppointmentSlot::query()
                ->lockForUpdate()
                ->findOrFail($serviceSlot->id);
            $bookedCount = $lockedSlot->serviceRequests()
                ->where('status', '!=', 'cancelled')
                ->count();

            $startsAt = CarbonImmutable::parse($validated['starts_at'], config('app.timezone'))->format('Y-m-d H:i:s');
            $endsAt = CarbonImmutable::parse($validated['ends_at'], config('app.timezone'))->format('Y-m-d H:i:s');
            $scheduleChanged = $lockedSlot->branch_id !== (int) $validated['branch_id']
                || $lockedSlot->method !== $validated['method']
                || $lockedSlot->starts_at->format('Y-m-d H:i:s') !== $startsAt
                || $lockedSlot->ends_at->format('Y-m-d H:i:s') !== $endsAt;

            $targetBranch = Branch::query()->lockForUpdate()->findOrFail($validated['branch_id']);
            if ($lockedSlot->branch_id !== (int) $validated['branch_id'] && ! $targetBranch->is_active) {
                throw ValidationException::withMessages([
                    'branch_id' => 'Chỉ có thể chuyển khung giờ sang chi nhánh đang hoạt động.',
                ]);
            }

            if ($scheduleChanged && CarbonImmutable::parse($startsAt, config('app.timezone'))->isPast()) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Không thể chuyển khung giờ sang thời điểm đã qua.',
                ]);
            }

            if ($bookedCount > 0 && $scheduleChanged) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Không thể đổi chi nhánh, hình thức hoặc giờ đã có khách đặt; hãy khóa khung giờ cũ và tạo khung mới.',
                ]);
            }

            if ((int) $validated['capacity'] < $bookedCount) {
                throw ValidationException::withMessages([
                    'capacity' => 'Công suất không được thấp hơn số lịch đã đặt.',
                ]);
            }

            $duplicateSlot = ServiceAppointmentSlot::query()
                ->where('branch_id', $validated['branch_id'])
                ->where('method', $validated['method'])
                ->where('starts_at', $startsAt)
                ->where('id', '!=', $lockedSlot->id)
                ->exists();

            if ($duplicateSlot) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Chi nhánh đã có khung giờ cùng hình thức bắt đầu vào thời điểm này.',
                ]);
            }

            $lockedSlot->update([
                'branch_id' => $validated['branch_id'],
                'method' => $validated['method'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'capacity' => $validated['capacity'],
                'is_active' => $request->boolean('is_active'),
            ]);
        });

        return redirect()
            ->route('admin.service-slots.index')
            ->with('success', 'Đã cập nhật khung giờ dịch vụ.');
    }
}
