<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Notifications\AdminOperationalNotification;
use App\Notifications\LowStockAlertNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as ViewResponse;

class NotificationController extends Controller
{
    private const ADMIN_NOTIFICATION_TYPES = [
        LowStockAlertNotification::class,
        AdminOperationalNotification::class,
    ];

    public function index(Request $request): ViewResponse
    {
        $notifications = $request->user()
            ->notifications()
            ->whereNotIn('type', self::ADMIN_NOTIFICATION_TYPES)
            ->latest()
            ->paginate(20);

        return View::make('customer.notifications.index', [
            'notifications' => $notifications,
        ]);
    }

    /**
     * API Real-time cho Chuông thông báo Khách hàng trên trang chủ.
     */
    public function live(Request $request): JsonResponse
    {
        $user = $request->user();
        $baseQuery = $user->notifications()
            ->whereNotIn('type', self::ADMIN_NOTIFICATION_TYPES);

        $unreadCount = (clone $baseQuery)->whereNull('read_at')->count();
        $items = (clone $baseQuery)
            ->latest()
            ->limit(8)
            ->get()
            ->map(static function ($notif): array {
                $data = is_array($notif->data) ? $notif->data : [];

                return [
                    'id' => (string) $notif->id,
                    'category' => (string) ($data['type'] ?? 'general'),
                    'title' => (string) ($data['title'] ?? 'Thông báo hệ thống'),
                    'message' => (string) ($data['message'] ?? ''),
                    'url' => (string) ($data['url'] ?? route('notifications.index')),
                    'is_unread' => $notif->read_at === null,
                    'time_ago' => $notif->created_at?->diffForHumans() ?? 'Vừa xong',
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'unread_count' => $unreadCount,
            'items' => $items,
            'updated_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function markRead(Request $request, string $notificationId): RedirectResponse|JsonResponse
    {
        $notification = $request->user()
            ->notifications()
            ->whereNotIn('type', self::ADMIN_NOTIFICATION_TYPES)
            ->whereKey($notificationId)
            ->firstOrFail();
        $notification->markAsRead();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => $request->user()
                    ->unreadNotifications()
                    ->whereNotIn('type', self::ADMIN_NOTIFICATION_TYPES)
                    ->count(),
            ]);
        }

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()
            ->unreadNotifications()
            ->whereNotIn('type', self::ADMIN_NOTIFICATION_TYPES)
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
