<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Notifications\LowStockAlertNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as ViewResponse;

class NotificationController extends Controller
{
    public function index(Request $request): ViewResponse
    {
        $notifications = $request->user()
            ->notifications()
            ->where('type', '!=', LowStockAlertNotification::class)
            ->latest()
            ->paginate(20);

        return View::make('customer.notifications.index', [
            'notifications' => $notifications,
        ]);
    }

    public function markRead(Request $request, string $notificationId): RedirectResponse|JsonResponse
    {
        $notification = $request->user()
            ->notifications()
            ->where('type', '!=', LowStockAlertNotification::class)
            ->whereKey($notificationId)
            ->firstOrFail();
        $notification->markAsRead();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => $request->user()
                    ->unreadNotifications()
                    ->where('type', '!=', LowStockAlertNotification::class)
                    ->count(),
            ]);
        }

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()
            ->unreadNotifications()
            ->where('type', '!=', LowStockAlertNotification::class)
            ->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }
}
