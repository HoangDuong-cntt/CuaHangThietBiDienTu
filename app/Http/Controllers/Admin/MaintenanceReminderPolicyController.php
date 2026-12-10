<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MaintenanceReminderPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

class MaintenanceReminderPolicyController extends Controller
{
    public function index(): \Illuminate\Contracts\View\View
    {
        $categories = Category::query()
            ->with('maintenanceReminderPolicies')
            ->orderBy('name')
            ->get();

        return View::make('admin.maintenance-reminders.index', compact('categories'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'policies' => ['required', 'array:cleaning,battery_performance,warranty_expiry'],
            'policies.cleaning' => ['required', 'array'],
            'policies.cleaning.enabled' => ['nullable', 'boolean'],
            'policies.cleaning.interval_months' => ['nullable', 'integer', 'between:1,120'],
            'policies.cleaning.lead_days' => ['required', 'integer', 'between:0,365'],
            'policies.battery_performance' => ['required', 'array'],
            'policies.battery_performance.enabled' => ['nullable', 'boolean'],
            'policies.battery_performance.interval_months' => ['nullable', 'integer', 'between:1,120'],
            'policies.battery_performance.lead_days' => ['required', 'integer', 'between:0,365'],
            'policies.warranty_expiry' => ['required', 'array'],
            'policies.warranty_expiry.enabled' => ['nullable', 'boolean'],
            'policies.warranty_expiry.lead_days' => ['required', 'integer', 'between:0,365'],
        ]);

        $policies = $validated['policies'];
        foreach (['cleaning', 'battery_performance'] as $type) {
            $enabled = (bool) ($policies[$type]['enabled'] ?? false);
            if ($enabled && empty($policies[$type]['interval_months'])) {
                throw ValidationException::withMessages([
                    "policies.{$type}.interval_months" => 'Vui lòng nhập chu kỳ tháng khi bật loại nhắc này.',
                ]);
            }
        }

        DB::transaction(function () use ($category, $policies): void {
            foreach (MaintenanceReminderPolicy::TYPES as $type => $_label) {
                $input = $policies[$type];
                $interval = $type === 'warranty_expiry'
                    ? null
                    : ($input['interval_months'] ?? null);

                MaintenanceReminderPolicy::query()->updateOrCreate(
                    [
                        'category_id' => $category->id,
                        'reminder_type' => $type,
                    ],
                    [
                        'interval_months' => $interval,
                        'lead_days' => $input['lead_days'],
                        'is_enabled' => (bool) ($input['enabled'] ?? false),
                    ],
                );
            }
        });

        return redirect()
            ->route('admin.maintenance-reminders.index')
            ->with('success', "Đã lưu lịch nhắc cho danh mục {$category->name}.");
    }
}
