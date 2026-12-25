<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiChatLog;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AiMonitoringController extends Controller
{
    /**
     * Giám sát Trợ lý AI & thống kê câu hỏi khách hàng thường gặp (Chỉ Admin tối cao).
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $scope = (string) $request->query('scope', 'all');
        if (! in_array($scope, ['all', 'product', 'general'], true)) {
            $scope = 'all';
        }
        $productId = $request->filled('product_id') ? (int) $request->query('product_id') : null;
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $baseQuery = AiChatLog::query();

        if ($search !== '') {
            $baseQuery->where(static function (Builder $query) use ($search): void {
                $query->where('user_message', 'like', "%{$search}%")
                    ->orWhere('ai_response', 'like', "%{$search}%")
                    ->orWhere('session_id', 'like', "%{$search}%");
            });
        }

        if ($scope === 'product') {
            $baseQuery->whereNotNull('product_id');
        } elseif ($scope === 'general') {
            $baseQuery->whereNull('product_id');
        }

        if ($productId !== null) {
            $baseQuery->where('product_id', $productId);
        }

        if ($dateFrom !== '') {
            try {
                $baseQuery->where('created_at', '>=', Carbon::parse($dateFrom)->startOfDay());
            } catch (\Throwable) {
                $dateFrom = '';
            }
        }

        if ($dateTo !== '') {
            try {
                $baseQuery->where('created_at', '<=', Carbon::parse($dateTo)->endOfDay());
            } catch (\Throwable) {
                $dateTo = '';
            }
        }

        $stats = [
            'total_messages' => (clone $baseQuery)->count(),
            'unique_sessions' => (clone $baseQuery)->distinct('session_id')->count('session_id'),
            'product_context_count' => (clone $baseQuery)->whereNotNull('product_id')->count(),
            'last_7_days_count' => (clone $baseQuery)->where('created_at', '>=', now()->subDays(6)->startOfDay())->count(),
        ];

        $topQuestions = (clone $baseQuery)
            ->selectRaw('LOWER(TRIM(user_message)) as normalized_question, MIN(user_message) as sample_question, COUNT(*) as ask_count, MAX(created_at) as last_asked_at')
            ->groupByRaw('LOWER(TRIM(user_message))')
            ->orderByDesc('ask_count')
            ->orderByDesc('last_asked_at')
            ->limit(10)
            ->get();

        $topProducts = (clone $baseQuery)
            ->whereNotNull('product_id')
            ->selectRaw('product_id, COUNT(*) as ask_count, MAX(created_at) as last_asked_at')
            ->with('product:id,name,slug,sku_master')
            ->groupBy('product_id')
            ->orderByDesc('ask_count')
            ->orderByDesc('last_asked_at')
            ->limit(8)
            ->get();

        $logs = (clone $baseQuery)
            ->with(['user:id,name,email', 'product:id,name,slug,sku_master'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $productOptions = Product::query()
            ->whereIn('id', AiChatLog::query()->whereNotNull('product_id')->select('product_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.ai-monitoring.index', [
            'title' => 'Giám sát Trợ lý AI',
            'stats' => $stats,
            'topQuestions' => $topQuestions,
            'topProducts' => $topProducts,
            'logs' => $logs,
            'productOptions' => $productOptions,
            'filters' => [
                'q' => $search,
                'scope' => $scope,
                'product_id' => $productId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }
}
