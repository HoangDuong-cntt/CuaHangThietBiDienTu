<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AdminOperationalNotification;
use App\Services\AdminNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotificationController extends Controller
{
    private const CATEGORIES = ['orders', 'payments', 'reviews', 'inventory'];

    public function index(Request $request): View
    {
        if ($request->user()->hasPermission('view_inventory')) {
            app(AdminNotificationService::class)->syncLowStockNotifications();
        }

        $validated = $request->validate([
            'category' => ['nullable', Rule::in(self::CATEGORIES)],
            'unread' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $allowedCategories = $this->allowedCategories($user);

        $notifications = $user->notifications()
            ->where('type', AdminOperationalNotification::class)
            ->whereIn('data->category', $allowedCategories)
            ->when(
                $validated['category'] ?? null,
                fn ($query, string $category) => $query->where('data->category', $category),
            )
            ->when(
                $request->boolean('unread'),
                fn ($query) => $query->whereNull('read_at'),
            )
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $categoryStats = collect(self::CATEGORIES)
            ->mapWithKeys(fn (string $cat) => [
                $cat => [
                    'unread' => $user->unreadNotifications()
                        ->where('type', AdminOperationalNotification::class)
                        ->where('data->category', $cat)
                        ->count(),
                    'total' => $user->notifications()
                        ->where('type', AdminOperationalNotification::class)
                        ->where('data->category', $cat)
                        ->count(),
                ],
            ]);

        return view('admin.notifications.index', [
            'notifications' => $notifications,
            'category' => $validated['category'] ?? '',
            'unreadOnly' => $request->boolean('unread'),
            'unreadCount' => $user->unreadNotifications()
                ->where('type', AdminOperationalNotification::class)
                ->whereIn('data->category', $allowedCategories)
                ->count(),
            'categoryStats' => $categoryStats,
        ]);
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $allowedCategories = $this->allowedCategories($request->user());
        $record = $request->user()->notifications()
            ->whereKey($notification)
            ->where('type', AdminOperationalNotification::class)
            ->whereIn('data->category', $allowedCategories)
            ->firstOrFail();

        $record->markAsRead();

        return redirect()
            ->route('admin.notifications.index')
            ->with('status', 'ÄÃ£ Ä‘Ã¡nh dáº¥u thÃ´ng bÃ¡o lÃ  Ä‘Ã£ Ä‘á»c.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()
            ->where('type', AdminOperationalNotification::class)
            ->whereIn('data->category', $this->allowedCategories($request->user()))
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('admin.notifications.index')
            ->with('status', 'ÄÃ£ Ä‘Ã¡nh dáº¥u táº¥t cáº£ thÃ´ng bÃ¡o lÃ  Ä‘Ã£ Ä‘á»c.');
    }

    /**
     * @return array<int, string>
     */
    private function allowedCategories(User $user): array
    {
        $categories = [];

        if ($user->hasPermission('manage_orders')) {
            $categories[] = 'orders';
            $categories[] = 'payments';
        }

        if ($user->hasPermission('manage_reviews')) {
            $categories[] = 'reviews';
        }

        if ($user->hasPermission('view_inventory')) {
            $categories[] = 'inventory';
        }

        return $categories;
    }
}
