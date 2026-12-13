<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BranchTransfer;
use App\Models\UsedDeviceUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchTransferController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');

        $query = BranchTransfer::query()
            ->with(['unit.product', 'unit.variant', 'fromBranch', 'toBranch', 'user']);

        if ($status !== 'all' && array_key_exists($status, BranchTransfer::STATUS_LABELS)) {
            $query->where('status', $status);
        }

        $transfers = $query->latest('id')->paginate(15)->withQueryString();

        return view('admin.branch-transfers.index', [
            'title' => 'Điều chuyển máy Like New liên chi nhánh',
            'transfers' => $transfers,
            'statuses' => BranchTransfer::STATUS_LABELS,
            'statusFilter' => $status,
        ]);
    }

    public function updateStatus(Request $request, BranchTransfer $transfer): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(BranchTransfer::STATUS_LABELS))],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($transfer, $validated): void {
            $lockedTransfer = BranchTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            $unit = UsedDeviceUnit::query()->lockForUpdate()->findOrFail($lockedTransfer->used_device_unit_id);

            $nextStatus = (string) $validated['status'];

            $lockedTransfer->update([
                'status' => $nextStatus,
                'note' => isset($validated['note']) && trim((string) $validated['note']) !== ''
                    ? trim((string) $validated['note'])
                    : $lockedTransfer->note,
            ]);

            if (in_array($nextStatus, [BranchTransfer::STATUS_ARRIVED, BranchTransfer::STATUS_COMPLETED], true)) {
                $unit->forceFill([
                    'branch_id' => $lockedTransfer->to_branch_id,
                    'status' => UsedDeviceUnit::STATUS_AVAILABLE,
                ])->save();
            } elseif ($nextStatus === BranchTransfer::STATUS_CANCELLED) {
                $unit->forceFill([
                    'status' => UsedDeviceUnit::STATUS_AVAILABLE,
                ])->save();
            } else {
                $unit->forceFill([
                    'status' => UsedDeviceUnit::STATUS_IN_TRANSFER,
                ])->save();
            }
        }, attempts: 3);

        return redirect()->route('admin.branch-transfers.index')
            ->with('success', "Đã cập nhật phiếu điều chuyển [{$transfer->transfer_code}] sang trạng thái [{$transfer->fresh()->statusLabel()}].");
    }
}
