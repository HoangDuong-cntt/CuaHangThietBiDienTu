<?php

use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\Api\CampaignStatsController;
use App\Http\Controllers\Api\CouponApiController;
use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Controllers\Api\ProductLiveStockController;
use App\Http\Controllers\Api\SepayWebhookController;
use App\Http\Controllers\Api\TechNewsApiController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ProductComparisonController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/payments/sepay/webhook', [SepayWebhookController::class, 'receive'])
    ->middleware('throttle:120,1')
    ->name('payments.sepay.webhook');
Route::post('/payments/momo/ipn', [PaymentWebhookController::class, 'momo'])
    ->middleware('throttle:120,1')
    ->name('payments.momo.ipn');
// Trợ lý AI (Gemini)
Route::prefix('ai')->group(function () {
    Route::get('/product-context/{productId}', [AiAssistantController::class, 'productContext'])
        ->whereNumber('productId')
        ->middleware('throttle:ai-read');
    Route::post('/chat', [AiAssistantController::class, 'chat'])->middleware('throttle:ai-assistant');
    Route::post('/summary/{productId}', [AiAssistantController::class, 'summary'])->middleware('throttle:ai-assistant');
    Route::post('/generate-description', [AiAssistantController::class, 'generateDescription'])->middleware('throttle:ai-assistant');
});

// Tìm kiếm, Bộ lọc & So sánh
Route::prefix('products')->middleware('throttle:catalog-search')->group(function () {
    Route::get('/autocomplete', [CatalogController::class, 'autocomplete']);
    Route::get('/featured-tabs', [CatalogController::class, 'apiFeaturedTabs']);
    Route::get('/filter', [CatalogController::class, 'filterJson']);
    Route::get('/compare', [ProductComparisonController::class, 'apiCompare']);
    Route::get('/compare-search', [ProductComparisonController::class, 'searchForCompare']);
});

// Tin tức công nghệ (API cho slider trang chủ)
Route::get('/tech-news', [TechNewsApiController::class, 'index'])
    ->middleware('throttle:catalog-search')
    ->name('api.tech-news.index');

// Thống kê Hot Sale & tồn kho sản phẩm real-time
Route::get('/campaigns/live-stats', [CampaignStatsController::class, 'index'])
    ->middleware('throttle:120,1')
    ->name('api.campaigns.live-stats');
Route::get('/products/{product}/live-stock', [ProductLiveStockController::class, 'show'])
    ->whereNumber('product')
    ->middleware('throttle:120,1')
    ->name('api.products.live-stock');

// Yêu thích (Wishlist) & Xem gần đây (Recently Viewed)
Route::middleware(['web'])->group(function () {
    Route::get('/wishlist', [CatalogController::class, 'getWishlist']);
    Route::post('/wishlist/toggle', [CatalogController::class, 'toggleWishlist'])
        ->middleware('throttle:cart-actions');
    Route::post('/recently-viewed/record', [CatalogController::class, 'recordRecentlyViewed'])
        ->middleware('throttle:cart-actions');
    Route::get('/recently-viewed', [CatalogController::class, 'getRecentlyViewed']);

    // Động cơ Khuyến mãi (Voucher / Coupon API cho Giỏ hàng & Checkout)
    Route::post('/coupons/apply', [CouponApiController::class, 'apply'])
        ->middleware('throttle:coupon-check')
        ->name('api.coupons.apply');
});
