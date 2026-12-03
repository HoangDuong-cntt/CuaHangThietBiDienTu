<?php

namespace App\Services;

use App\Models\Product;
use App\Models\RecentlyViewed;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Quản lý Danh sách Yêu thích (chỉ tài khoản đã đăng nhập) và Sản phẩm Vừa Xem.
 */
class CustomerCollectionService
{
    /**
     * Lấy danh sách ID sản phẩm đã yêu thích của tài khoản đang đăng nhập.
     *
     * @return list<int>
     */
    public function getWishlistProductIds(Request $request): array
    {
        $userId = $request->user()?->id;
        if ($userId === null) {
            return [];
        }

        return Wishlist::where('user_id', $userId)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->pluck('product_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Đếm số sản phẩm yêu thích của tài khoản đang đăng nhập.
     */
    public function wishlistCount(Request $request): int
    {
        return count($this->getWishlistProductIds($request));
    }

    /**
     * Bật hoặc tắt trạng thái yêu thích cho một sản phẩm (chỉ áp dụng cho user đã đăng nhập).
     *
     * @return array{is_favorited: bool, count: int, wishlist_ids: list<int>}
     */
    public function toggleWishlist(User $user, int $productId): array
    {
        $existing = Wishlist::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $isFavorited = false;
        } else {
            Wishlist::create([
                'user_id' => $user->id,
                'product_id' => $productId,
            ]);
            $isFavorited = true;
        }

        $wishlistIds = Wishlist::where('user_id', $user->id)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->pluck('product_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        return [
            'is_favorited' => $isFavorited,
            'count' => count($wishlistIds),
            'wishlist_ids' => $wishlistIds,
        ];
    }

    /**
     * Lấy danh sách thông tin sản phẩm yêu thích để hiển thị trong Drawer.
     *
     * @return list<array<string, mixed>>
     */
    public function getWishlistItems(Request $request): array
    {
        $productIds = $this->getWishlistProductIds($request);
        if ($productIds === []) {
            return [];
        }

        $orderMap = array_flip($productIds);

        return Product::with(['brand', 'images', 'category'])
            ->where('is_active', true)
            ->whereIn('id', $productIds)
            ->get()
            ->sortBy(fn (Product $p): int => $orderMap[$p->id] ?? PHP_INT_MAX)
            ->map(fn (Product $p): array => $this->formatProductItem($p))
            ->values()
            ->all();
    }

    /**
     * Ghi nhận sản phẩm vừa xem vào bảng recently_viewed.
     */
    public function recordRecentlyViewed(Request $request, int $productId, ?string $explicitSessionId = null): void
    {
        $userId = $request->user()?->id;
        $sessionId = $explicitSessionId ?: $this->resolveSessionId($request);

        if ($userId !== null) {
            RecentlyViewed::updateOrCreate(
                [
                    'product_id' => $productId,
                    'user_id' => $userId,
                ],
                [
                    'session_id' => null,
                    'viewed_at' => now(),
                ]
            );

            return;
        }

        RecentlyViewed::updateOrCreate(
            [
                'product_id' => $productId,
                'user_id' => null,
                'session_id' => $sessionId,
            ],
            [
                'viewed_at' => now(),
            ]
        );
    }

    /**
     * Lấy danh sách sản phẩm vừa xem gần đây (tối đa $limit mục).
     *
     * @return list<array<string, mixed>>
     */
    public function getRecentlyViewedItems(Request $request, int $limit = 8): array
    {
        $userId = $request->user()?->id;
        $sessionId = $this->resolveSessionId($request);

        if ($userId !== null) {
            $this->mergeGuestRecentlyViewedIntoUser($sessionId, $userId);
        }

        $query = RecentlyViewed::with(['product.brand', 'product.images', 'product.category'])
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->orderByDesc('viewed_at')
            ->orderByDesc('id')
            ->limit($limit * 2);

        if ($userId !== null) {
            $query->where('user_id', $userId);
        } else {
            $query->whereNull('user_id')->where('session_id', $sessionId);
        }

        return $query->get()
            ->filter(fn (RecentlyViewed $rv): bool => $rv->product !== null)
            ->unique('product_id')
            ->take($limit)
            ->map(fn (RecentlyViewed $rv): array => $this->formatProductItem($rv->product))
            ->values()
            ->all();
    }

    /**
     * Hợp nhất lịch sử đã xem của phiên khách vào tài khoản sau khi đăng nhập.
     */
    protected function mergeGuestRecentlyViewedIntoUser(string $sessionId, int $userId): void
    {
        $guestRecords = RecentlyViewed::whereNull('user_id')
            ->where('session_id', $sessionId)
            ->get();

        foreach ($guestRecords as $record) {
            $existingUserRecord = RecentlyViewed::where('user_id', $userId)
                ->where('product_id', $record->product_id)
                ->first();

            if ($existingUserRecord !== null) {
                if ($record->viewed_at && (! $existingUserRecord->viewed_at || $record->viewed_at->gt($existingUserRecord->viewed_at))) {
                    $existingUserRecord->update(['viewed_at' => $record->viewed_at]);
                }
                $record->delete();
            } else {
                $record->update([
                    'user_id' => $userId,
                    'session_id' => null,
                ]);
            }
        }
    }

    protected function resolveSessionId(Request $request): string
    {
        if (! $request->hasSession()) {
            return (string) Str::uuid();
        }

        $existingKey = $request->session()->get('guest_collection_id');
        if (is_string($existingKey) && $existingKey !== '') {
            return $existingKey;
        }

        $sessionId = $request->session()->getId();
        $request->session()->put('guest_collection_id', $sessionId);

        return $sessionId;
    }

    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     slug: string,
     *     brand: ?string,
     *     category: ?string,
     *     root_category_id: ?int,
     *     root_category_name: ?string,
     *     price: string,
     *     base_price: string,
     *     is_on_sale: bool,
     *     image_url: string
     * }
     */
    protected function formatProductItem(Product $product): array
    {
        $rootCategory = $product->category?->getRoot();

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'brand' => $product->brand?->name,
            'category' => $product->category?->name,
            'root_category_id' => $rootCategory?->id,
            'root_category_name' => $rootCategory?->name,
            'price' => number_format($product->current_price, 0, ',', '.').' đ',
            'base_price' => number_format((float) $product->base_price, 0, ',', '.').' đ',
            'is_on_sale' => $product->is_on_sale,
            'image_url' => $product->images->first()?->image_url ?? '/images/placeholder.svg',
        ];
    }
}
