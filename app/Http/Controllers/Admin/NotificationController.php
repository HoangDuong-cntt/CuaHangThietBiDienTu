<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\ProductPreorder;
use App\Models\ProductQuestion;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\AdminOperationalNotification;
use App\Notifications\LowStockAlertNotification;
use App\Services\AdminNotificationService;
use App\Services\InventoryAlertService;
use App\Services\OrderReturnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotificationController extends Controller
{
    private const CATEGORIES = ['orders', 'order_returns', 'preorders', 'payments', 'reviews', 'questions', 'inventory', 'trade_in', 'student_verification'];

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

    /**
     * API Real-time cho Chuông thông báo Quản trị & Badge Sidebar (polling nhẹ mỗi 8 giây).
     */
    public function live(Request $request): JsonResponse
    {
        $user = $request->user();
        $allowedCategories = $this->allowedCategories($user);

        $baseQuery = $user->notifications()
            ->where(function ($query) use ($allowedCategories, $user): void {
                if ($allowedCategories !== []) {
                    $query->where(function ($q) use ($allowedCategories): void {
                        $q->where('type', AdminOperationalNotification::class)
                            ->whereIn('data->category', $allowedCategories);
                    });
                }

                if ($user->hasPermission('view_inventory')) {
                    $query->orWhere('type', LowStockAlertNotification::class);
                }
            });

        $unreadCount = (clone $baseQuery)->whereNull('read_at')->count();
        $items = (clone $baseQuery)
            ->latest()
            ->limit(10)
            ->get()
            ->map(static function ($notification): array {
                $data = is_array($notification->data) ? $notification->data : [];

                return [
                    'id' => (string) $notification->id,
                    'type' => $notification->type === LowStockAlertNotification::class ? 'low_stock' : 'operational',
                    'category' => (string) ($data['category'] ?? ($notification->type === LowStockAlertNotification::class ? 'inventory' : 'operational')),
                    'title' => (string) ($data['title'] ?? 'Thông báo quản trị'),
                    'message' => (string) ($data['message'] ?? ''),
                    'severity' => (string) ($data['severity'] ?? 'info'),
                    'url' => (string) ($data['url'] ?? route('admin.notifications.index')),
                    'is_unread' => $notification->read_at === null,
                    'time_ago' => $notification->created_at?->diffForHumans() ?? 'Vừa xong',
                ];
            })
            ->values()
            ->all();

        $lowStockCount = $user->hasPermission('view_inventory') && Schema::hasTable('product_variants')
            ? (int) (app(InventoryAlertService::class)->getCachedSummary()['total_actionable'] ?? 0)
            : 0;

        $pendingOrdersCount = $user->hasPermission('manage_orders') && Schema::hasTable('orders')
            ? Order::query()->where('status', 'pending')->count()
            : 0;

        $pendingReturnsCount = $user->hasPermission('manage_orders') && Schema::hasTable('order_return_requests')
            ? OrderReturnRequest::query()->whereIn('status', OrderReturnService::IN_PROGRESS_STATUSES)->count()
            : 0;

        $pendingPreordersCount = $user->hasAnyPermission(['manage_orders', 'manage_products']) && Schema::hasTable('product_preorders')
            ? ProductPreorder::query()->whereIn('status', ProductPreorder::PENDING_FULFILLMENT_STATUSES)->count()
            : 0;

        $pendingWarrantyClaimsCount = $user->hasPermission('manage_warranty_devices') && Schema::hasTable('service_requests')
            ? ServiceRequest::query()
                ->where('service_type', 'warranty')
                ->where('warranty_approval_status', 'pending')
                ->count()
            : 0;

        $unansweredQuestionsCount = $user->hasPermission('manage_questions') && Schema::hasTable('product_questions')
            ? ProductQuestion::query()->unanswered()->count()
            : 0;

        return response()->json([
            'unread_count' => $unreadCount,
            'items' => $items,
            'badges' => [
                'low_stock_count' => $lowStockCount,
                'pending_orders_count' => $pendingOrdersCount,
                'pending_returns_count' => $pendingReturnsCount,
                'pending_preorders_count' => $pendingPreordersCount,
                'pending_warranty_claims_count' => $pendingWarrantyClaimsCount,
                'unanswered_questions_count' => $unansweredQuestionsCount,
            ],
            'updated_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $user = $request->user();
        $allowedCategories = $this->allowedCategories($user);

        $record = $user->notifications()
            ->whereKey($notification)
            ->where(function ($query) use ($allowedCategories, $user): void {
                if ($allowedCategories !== []) {
                    $query->where(function ($q) use ($allowedCategories): void {
                        $q->where('type', AdminOperationalNotification::class)
                            ->whereIn('data->category', $allowedCategories);
                    });
                }

                if ($user->hasPermission('view_inventory')) {
                    $query->orWhere('type', LowStockAlertNotification::class);
                }
            })
            ->firstOrFail();

        $record->markAsRead();

        return redirect()
            ->route('admin.notifications.index')
            ->with('status', 'Đã đánh dấu thông báo là đã đọc.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $user = $request->user();
        $allowedCategories = $this->allowedCategories($user);

        $user->unreadNotifications()
            ->where(function ($query) use ($allowedCategories, $user): void {
                if ($allowedCategories !== []) {
                    $query->where(function ($q) use ($allowedCategories): void {
                        $q->where('type', AdminOperationalNotification::class)
                            ->whereIn('data->category', $allowedCategories);
                    });
                }

                if ($user->hasPermission('view_inventory')) {
                    $query->orWhere('type', LowStockAlertNotification::class);
                }
            })
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('admin.notifications.index')
            ->with('status', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }

    /**
     * @return array<int, string>
     */
    private function allowedCategories(User $user): array
    {
        $categories = [];

        if ($user->hasPermission('manage_orders')) {
            $categories[] = 'orders';
            $categories[] = 'order_returns';
            $categories[] = 'preorders';
            $categories[] = 'payments';
        }

        if ($user->hasPermission('manage_reviews')) {
            $categories[] = 'reviews';
        }

        if ($user->hasPermission('manage_questions')) {
            $categories[] = 'questions';
        }

        if ($user->hasPermission('view_inventory')) {
            $categories[] = 'inventory';
        }

        if ($user->hasPermission('manage_trade_in')) {
            $categories[] = 'trade_in';
        }

        if ($user->hasPermission('manage_coupons')) {
            $categories[] = 'student_verification';
        }

        return $categories;
    }
}
