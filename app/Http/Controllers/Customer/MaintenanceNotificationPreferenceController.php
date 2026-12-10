<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View as ViewResponse;

class MaintenanceNotificationPreferenceController extends Controller
{
    public function edit(Request $request): ViewResponse
    {
        return View::make('customer.maintenance-notification-preferences.edit', [
            'preference' => $request->user()->maintenanceNotificationPreference,
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reminders_enabled' => ['required', 'boolean'],
            'email_enabled' => ['required', 'boolean'],
            'in_app_enabled' => ['required', 'boolean'],
            'sms_enabled' => ['required', 'boolean'],
        ]);

        if ($validated['sms_enabled'] && blank($request->user()->phone)) {
            throw ValidationException::withMessages([
                'sms_enabled' => 'Vui lòng thêm số điện thoại vào hồ sơ trước khi bật SMS.',
            ]);
        }

        $request->user()
            ->maintenanceNotificationPreference()
            ->updateOrCreate([], $validated);

        return redirect()
            ->route('maintenance-notification-preferences.edit')
            ->with('success', 'Đã cập nhật cài đặt nhắc lịch.');
    }
}
