<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Notifications\LowStockAlertNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminNotificationController extends Controller
{
    /**
     * Đánh dấu một thông báo quản trị đã đọc (hỗ trợ AJAX và redirect).
     */
    public function markAsRead(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $notification = $request->user()
            ->notifications()
            ->where('type', LowStockAlertNotification::class)
            ->whereKey($id)
            ->first();

        if ($notification !== null && $notification->read_at === null) {
            $notification->markAsRead();
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'unread_count' => $request->user()
                    ->unreadNotifications()
                    ->where('type', LowStockAlertNotification::class)
                    ->count(),
            ]);
        }

        $targetUrl = is_array($notification?->data) && ! empty($notification->data['url'])
            ? (string) $notification->data['url']
            : route('admin.inventory.low-stock');

        return redirect()->to($targetUrl);
    }

    /**
     * Đánh dấu tất cả thông báo quản trị đã đọc.
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $request->user()
            ->unreadNotifications()
            ->where('type', LowStockAlertNotification::class)
            ->update(['read_at' => now()]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Đã đánh dấu toàn bộ thông báo quản trị là đã đọc.');
    }
}
