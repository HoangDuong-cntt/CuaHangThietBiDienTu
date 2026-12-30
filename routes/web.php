<?php

use App\Enums\SocialProvider;
use App\Http\Controllers\Admin\AdminNotificationController as LowStockNotificationController;
use App\Http\Controllers\Admin\AiMonitoringController;
use App\Http\Controllers\Admin\BackInStockManagementController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\BranchTransferController as AdminBranchTransferController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeviceManagementController;
use App\Http\Controllers\Admin\HomepageMarketingController;
use App\Http\Controllers\Admin\InventoryAlertController;
use App\Http\Controllers\Admin\LoyaltyManagementController;
use App\Http\Controllers\Admin\MarketingCampaignController;
use App\Http\Controllers\Admin\MarketingVideoController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\OrderManagementController;
use App\Http\Controllers\Admin\OrderReturnRequestController as AdminOrderReturnRequestController;
use App\Http\Controllers\Admin\PreorderManagementController as AdminPreorderManagementController;
use App\Http\Controllers\Admin\ProductDataHealthController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\ProductManagementController;
use App\Http\Controllers\Admin\ProductPromotionController;
use App\Http\Controllers\Admin\ProductQuestionController as AdminProductQuestionController;
use App\Http\Controllers\Admin\ProductQuickLookupController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\SpecificationController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\StoreSettingController;
use App\Http\Controllers\Admin\StudentVerificationController as AdminStudentVerificationController;
use App\Http\Controllers\Admin\TechNewsManagementController;
use App\Http\Controllers\Admin\TradeInDeviceController as AdminTradeInDeviceController;
use App\Http\Controllers\Admin\TradeInRequestController as AdminTradeInRequestController;
use App\Http\Controllers\Admin\TradeInSettingController as AdminTradeInSettingController;
use App\Http\Controllers\Admin\UsedDeviceUnitController as AdminUsedDeviceUnitController;
use App\Http\Controllers\Admin\WarrantyClaimController as AdminWarrantyClaimController;
use App\Http\Controllers\Admin\WarrantyPolicyController as AdminWarrantyPolicyController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\BackInStockController;
use App\Http\Controllers\BannerTrackingController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\BackInStockController as CustomerBackInStockController;
use App\Http\Controllers\Customer\DeviceController;
use App\Http\Controllers\Customer\LoyaltyController;
use App\Http\Controllers\Customer\NotificationController as CustomerNotificationController;
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Customer\WarrantyClaimController;
use App\Http\Controllers\LikeNewController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MarketingVideoTrackingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderReturnRequestController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PreorderController;
use App\Http\Controllers\ProductComparisonController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductQuestionController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SandboxPaymentController;
use App\Http\Controllers\StudentDealsController;
use App\Http\Controllers\TechCornerController;
use App\Http\Controllers\TradeInController;
use App\Http\Controllers\WarrantyPolicyController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Hệ Thống Thương Mại Điện Tử SmartTech
|--------------------------------------------------------------------------
*/

// =========================================================================
// PHÂN HỆ CỬA HÀNG, TÌM KIẾM & SO SÁNH (THÀNH VIÊN 3 & THÀNH VIÊN 2)
// =========================================================================
Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::post('/locale', [LocaleController::class, 'switch'])->name('locale.switch');
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])
    ->whereIn('locale', ['vi', 'en'])
    ->name('locale.set');
Route::get('/shop', [CatalogController::class, 'index'])->name('shop.index');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::post('/products/{product}/questions', [ProductQuestionController::class, 'store'])
    ->middleware(['antispam', 'throttle:questions-submit'])
    ->name('products.questions.store');
Route::post('/back-in-stock/subscribe', [BackInStockController::class, 'subscribe'])
    ->middleware(['antispam', 'throttle:back-in-stock-subscribe'])
    ->name('back-in-stock.subscribe');
Route::get('/back-in-stock/unsubscribe/{token}', [BackInStockController::class, 'unsubscribe'])
    ->name('back-in-stock.unsubscribe');
Route::get('/compare', [ProductComparisonController::class, 'index'])->name('compare.index');
Route::get('/student-deals', [StudentDealsController::class, 'index'])->name('student-deals.index');
Route::permanentRedirect('/uu-dai-hssv', '/student-deals');
Route::prefix('like-new')->name('like-new.')->group(function () {
    Route::get('/', [LikeNewController::class, 'index'])->name('index');
    Route::get('/{slug}', [LikeNewController::class, 'show'])->name('show');
    Route::post('/{unit}/transfer-request', [LikeNewController::class, 'requestBranchTransfer'])
        ->whereNumber('unit')
        ->middleware('throttle:6,1')
        ->name('transfer-request');
    Route::post('/{product}/stock-alert', [LikeNewController::class, 'subscribeStockAlert'])
        ->whereNumber('product')
        ->middleware('throttle:6,1')
        ->name('stock-alert');
});
Route::permanentRedirect('/may-cu', '/like-new');
Route::get('/may-cu/{slug}', fn (string $slug) => redirect()->route('like-new.show', ['slug' => $slug], 301));
Route::get('/tech-corner', [TechCornerController::class, 'index'])->name('tech-corner.index');
Route::get('/tech-corner/{slug}', [TechCornerController::class, 'show'])->name('tech-corner.show');
Route::get('/banners/{banner}/go', [BannerTrackingController::class, 'redirect'])
    ->whereNumber('banner')
    ->middleware('throttle:catalog-search')
    ->name('banners.go');
Route::post('/marketing/videos/{video}/view', [MarketingVideoTrackingController::class, 'recordView'])
    ->whereNumber('video')
    ->middleware('throttle:catalog-search')
    ->name('marketing.videos.view');

// =========================================================================
// ENDPOINTS JSON / AJAX NỘI BỘ (AI, TÌM KIẾM, SO SÁNH, WISHLIST, COUPON)
// =========================================================================
Route::prefix('api')->group(function () {
    // Trợ lý AI (Gemini) — chat công khai; các API sinh mô tả / tóm tắt sản phẩm yêu cầu quyền quản trị sản phẩm
    Route::prefix('ai')->middleware('throttle:ai-assistant')->group(function () {
        Route::post('/chat', [AiAssistantController::class, 'chat']);
    });

    Route::prefix('ai')->middleware(['auth', 'admin', 'permission:manage_products', 'throttle:ai-assistant'])->group(function () {
        Route::post('/summary-preview', [AiAssistantController::class, 'previewSummary']);
        Route::post('/summary/{productId}', [AiAssistantController::class, 'summary']);
        Route::post('/generate-description', [AiAssistantController::class, 'generateDescription']);
    });

    // Tìm kiếm, Bộ lọc & So sánh
    Route::prefix('products')->middleware('throttle:catalog-search')->group(function () {
        Route::get('/autocomplete', [CatalogController::class, 'autocomplete']);
        Route::get('/featured-tabs', [CatalogController::class, 'apiFeaturedTabs']);
        Route::get('/filter', [CatalogController::class, 'filterJson']);
        Route::get('/compare', [ProductComparisonController::class, 'apiCompare']);
        Route::get('/compare-search', [ProductComparisonController::class, 'searchForCompare']);
    });

    // Yêu thích (Wishlist) & Xem gần đây (Recently Viewed)
    Route::get('/wishlist', [CatalogController::class, 'getWishlist']);
    Route::post('/wishlist/toggle', [CatalogController::class, 'toggleWishlist'])
        ->middleware('throttle:cart-actions');
    Route::post('/recently-viewed/record', [CatalogController::class, 'recordRecentlyViewed'])
        ->middleware('throttle:cart-actions');
    Route::get('/recently-viewed', [CatalogController::class, 'getRecentlyViewed']);

    // Tracking hiển thị Banner thực tế trên màn hình
    Route::post('/banners/impressions', [BannerTrackingController::class, 'trackImpressions'])
        ->middleware('throttle:cart-actions')
        ->name('api.banners.impressions');

    // Dịch giao diện tự động (VI -> EN) có cache server
    Route::post('/ui/translate', [LocaleController::class, 'translate'])
        ->middleware('throttle:ui-translate')
        ->name('api.ui.translate');
});

// =========================================================================
// PHÂN HỆ GIỎ HÀNG, THANH TOÁN & ĐƠN HÀNG (THÀNH VIÊN 4)
// =========================================================================
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add', [CartController::class, 'add'])
    ->middleware('throttle:cart-actions')
    ->name('cart.add');
Route::patch('/cart/items/{variantId}', [CartController::class, 'update'])
    ->whereNumber('variantId')
    ->middleware('throttle:cart-actions')
    ->name('cart.items.update');
Route::delete('/cart/items/{variantId}', [CartController::class, 'remove'])
    ->whereNumber('variantId')
    ->middleware('throttle:cart-actions')
    ->name('cart.items.destroy');
Route::delete('/cart/used-units/{usedUnitId}', [CartController::class, 'removeUsedUnit'])
    ->whereNumber('usedUnitId')
    ->middleware('throttle:cart-actions')
    ->name('cart.used-units.destroy');
Route::get('/orders/track', [OrderController::class, 'trackingForm'])->name('orders.track.form');
Route::post('/orders/track', [OrderController::class, 'track'])
    ->middleware(['antispam', 'throttle:order-lookup'])
    ->name('orders.track');
Route::get('/warranty', [WarrantyPolicyController::class, 'index'])->name('warranty.form');
Route::get('/warranty/products/suggestions', [WarrantyPolicyController::class, 'suggestions'])
    ->middleware('throttle:catalog-search')
    ->name('warranty.products.suggestions');
Route::post('/warranty', [OrderController::class, 'warrantyLookup'])
    ->middleware(['antispam', 'throttle:warranty-lookup'])
    ->name('warranty.lookup');
// Đặt trước sản phẩm sắp ra mắt (Pre-order — công khai cho cả khách vãng lai & khách đã đăng nhập)
Route::prefix('pre-order')->name('preorders.')->group(function () {
    Route::get('/', [PreorderController::class, 'index'])->name('index');
    Route::post('/', [PreorderController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('store');
    Route::post('/unlock', [PreorderController::class, 'unlock'])
        ->middleware('throttle:15,1')
        ->name('unlock');
    Route::get('/claim/{token}', [PreorderController::class, 'claim'])->name('claim');
    Route::post('/claim/{token}/confirm', [PreorderController::class, 'confirmPurchase'])
        ->middleware('throttle:10,1')
        ->name('confirm');
    Route::patch('/claim/{token}/cancel', [PreorderController::class, 'cancel'])
        ->middleware('throttle:10,1')
        ->name('cancel');
});
Route::permanentRedirect('/dat-truoc', '/pre-order');

// Thu cũ đổi mới (Công khai — hỗ trợ cả khách vãng lai & khách đã đăng nhập)
Route::prefix('trade-in')->name('trade-in.')->group(function () {
    Route::get('/', [TradeInController::class, 'index'])->name('index');
    Route::post('/estimate', [TradeInController::class, 'estimate'])
        ->middleware('throttle:catalog-search')
        ->name('estimate');
    Route::get('/products/search', [TradeInController::class, 'searchTargetProducts'])
        ->middleware('throttle:catalog-search')
        ->name('products.search');
    Route::post('/', [TradeInController::class, 'store'])
        ->middleware(['throttle:10,1'])
        ->name('store');
});
Route::permanentRedirect('/thu-cu-doi-moi', '/trade-in');
Route::get('/payments/vnpay/return', [PaymentController::class, 'returned'])->name('payments.vnpay.return');
Route::get('/payments/vnpay/ipn', [PaymentController::class, 'ipn'])->name('payments.vnpay.ipn');
Route::get('/payments/paypal/return', [PaymentController::class, 'paypalReturn'])->name('payments.paypal.return');
Route::get('/payments/paypal/cancel/{orderCode}', [PaymentController::class, 'paypalCancel'])->name('payments.paypal.cancel');
Route::get('/payments/momo/return', [PaymentController::class, 'momoReturn'])->name('payments.momo.return');
if (app()->environment(['local', 'testing'])) {
    Route::post('/sandbox/payments/sepay/{orderCode}/simulate', [SandboxPaymentController::class, 'simulateSepay'])
        ->middleware('auth')
        ->name('sandbox.payments.sepay.simulate');
    Route::post('/sandbox/payments/momo/{orderCode}/simulate', [SandboxPaymentController::class, 'simulateMomo'])
        ->middleware('auth')
        ->name('sandbox.payments.momo.simulate');
}

// =========================================================================
// PHÂN HỆ XÁC THỰC (GUEST ONLY)
// =========================================================================
Route::middleware('guest')->group(function () {
    // Đăng nhập
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware(['antispam', 'throttle:auth-login'])
        ->name('login.post');

    // Đăng ký
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])
        ->middleware(['antispam', 'throttle:auth-register'])
        ->name('register.post');

    // Quên & Đặt lại mật khẩu
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])
        ->middleware(['antispam', 'throttle:auth-password-reset'])
        ->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])
        ->middleware(['antispam', 'throttle:auth-password-reset'])
        ->name('password.update');
});

// =========================================================================
// PHÂN HỆ OAUTH ĐA NỀN TẢNG (HỖ TRỢ CẢ ĐĂNG NHẬP GUEST & LIÊN KẾT TỪ PROFILE)
// =========================================================================
Route::get('/auth/google', [GoogleController::class, 'redirectToGoogle'])->name('login.google');
Route::get('/auth/google/callback', [GoogleController::class, 'handleGoogleCallback'])->name('login.google.callback');
Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])
    ->whereIn('provider', SocialProvider::values())
    ->name('social.redirect');
Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])
    ->whereIn('provider', SocialProvider::values())
    ->name('social.callback');

// =========================================================================
// PHÂN HỆ XÁC THỰC EMAIL & NGƯỜI DÙNG (YÊU CẦU ĐĂNG NHẬP)
// =========================================================================
Route::middleware('auth')->group(function () {
    // Xác thực Email (Email Verification)
    Route::get('/email/verify', function () {
        return view('auth.verify-email');
    })->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->intended('/')->with('success', 'Xác thực địa chỉ email thành công!');
    })->middleware(['signed'])->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    })->middleware(['throttle:6,1'])->name('verification.send');

    // Đăng xuất an toàn
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Checkout & Đơn hàng người dùng
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout/shipping-quote', [CheckoutController::class, 'shippingQuote'])->name('checkout.shipping-quote');
    Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])
        ->middleware('throttle:coupon-check')
        ->name('checkout.coupon.apply');
    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->middleware(['antispam', 'throttle:checkout-submit'])
        ->name('checkout.store');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{orderCode}/payment-status', [OrderController::class, 'paymentStatus'])->name('orders.payment-status');
    Route::get('/my-returns', [OrderReturnRequestController::class, 'index'])->name('orders.returns.index');
    Route::get('/my-preorders', [PreorderController::class, 'myPreorders'])->name('preorders.my');
    Route::post('/orders/{orderCode}/returns', [OrderReturnRequestController::class, 'store'])->name('orders.returns.store');
    Route::patch('/orders/{orderCode}/returns/{returnRequestId}/cancel', [OrderReturnRequestController::class, 'cancel'])
        ->whereNumber('returnRequestId')
        ->name('orders.returns.cancel');
    Route::patch('/orders/{orderCode}/returns/{returnRequestId}/tracking', [OrderReturnRequestController::class, 'updateTracking'])
        ->whereNumber('returnRequestId')
        ->name('orders.returns.tracking');
    Route::get('/orders/{orderCode}/returns/{returnRequestId}/evidences/{photoIndex}', [OrderReturnRequestController::class, 'evidencePhoto'])
        ->whereNumber(['returnRequestId', 'photoIndex'])
        ->name('orders.returns.evidence-photo');
    Route::get('/orders/{orderCode}/returns/{returnRequestId}/items/{returnItemId}/units/{unitIndex}/evidences/{photoIndex}', [OrderReturnRequestController::class, 'unitEvidencePhoto'])
        ->whereNumber(['returnRequestId', 'returnItemId', 'unitIndex', 'photoIndex'])
        ->name('orders.returns.unit-evidence');
    Route::get('/orders/{orderCode}/returns/{returnRequestId}/refund-proof', [OrderReturnRequestController::class, 'refundProofPhoto'])
        ->whereNumber('returnRequestId')
        ->name('orders.returns.refund-proof');
    Route::get('/orders/{orderCode}/returns/{returnRequestId}/receipt', [OrderReturnRequestController::class, 'receipt'])
        ->whereNumber('returnRequestId')
        ->name('orders.returns.receipt');

    Route::get('/my-devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::get('/my-stock-alerts', [CustomerBackInStockController::class, 'index'])->name('my-stock-alerts.index');
    Route::delete('/my-stock-alerts/{subscription}', [CustomerBackInStockController::class, 'destroy'])
        ->whereNumber('subscription')
        ->name('my-stock-alerts.destroy');
    Route::get('/warranty-claims', [WarrantyClaimController::class, 'index'])->name('warranty-claims.index');
    Route::get('/warranty-claims/create', [WarrantyClaimController::class, 'create'])->name('warranty-claims.create');
    Route::post('/warranty-claims', [WarrantyClaimController::class, 'store'])->name('warranty-claims.store');
    Route::get('/warranty-claims/{serviceRequest:ticket_code}', [WarrantyClaimController::class, 'show'])->name('warranty-claims.show');

    Route::get('/orders/{orderCode}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{orderCode}/cancel', [OrderController::class, 'cancel'])
        ->middleware('throttle:checkout-submit')
        ->name('orders.cancel');
    Route::post('/orders/{orderCode}/payment/retry', [PaymentController::class, 'retry'])
        ->middleware('throttle:checkout-submit')
        ->name('orders.payment.retry');
    Route::post('/orders/{orderCode}/payment-method', [PaymentController::class, 'changeMethod'])
        ->middleware('throttle:checkout-submit')
        ->name('orders.payment.change-method');
    Route::get('/notifications', [CustomerNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/live', [CustomerNotificationController::class, 'live'])->name('notifications.live');
    Route::patch('/notifications/read-all', [CustomerNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::patch('/notifications/{notificationId}/read', [CustomerNotificationController::class, 'markRead'])
        ->name('notifications.read');
    Route::get('/loyalty', [LoyaltyController::class, 'show'])->name('loyalty.show');
    Route::get('/account/trade-in', [TradeInController::class, 'customerIndex'])->name('customer.trade-in.index');
    Route::permanentRedirect('/tai-khoan/thu-cu-doi-moi', '/account/trade-in');
    Route::post('/account/trade-in/{tradeInRequest}/respond', [TradeInController::class, 'customerRespond'])
        ->whereNumber('tradeInRequest')
        ->name('customer.trade-in.respond');

    // Xác minh Học sinh - Sinh viên (D&D Student) để mở khóa Voucher HSSV
    Route::prefix('student-deals/verify')->name('student-deals.verify.')->group(function () {
        Route::post('/edu-email/send-otp', [StudentDealsController::class, 'sendEduEmailOtp'])
            ->middleware('throttle:6,1')
            ->name('edu-email.send');
        Route::post('/edu-email/confirm', [StudentDealsController::class, 'confirmEduEmailOtp'])
            ->middleware('throttle:10,1')
            ->name('edu-email.confirm');
        Route::post('/id-card', [StudentDealsController::class, 'submitIdCard'])
            ->middleware('throttle:6,1')
            ->name('id-card');
    });

    // Đánh giá sản phẩm (Thành viên 1 - Verified Purchase)
    Route::post('/reviews', [ReviewController::class, 'store'])
        ->middleware(['antispam', 'throttle:reviews-submit'])
        ->name('reviews.store');

    // Hồ sơ cá nhân
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profile/social-accounts/{provider}', [SocialAuthController::class, 'unlink'])
        ->whereIn('provider', SocialProvider::values())
        ->name('profile.social.unlink');

    // Sổ địa chỉ nhận hàng
    Route::post('/profile/addresses', [AddressController::class, 'store'])->name('addresses.store');
    Route::put('/profile/addresses/{id}', [AddressController::class, 'update'])->name('addresses.update');
    Route::delete('/profile/addresses/{id}', [AddressController::class, 'destroy'])->name('addresses.destroy');
    Route::patch('/profile/addresses/{id}/default', [AddressController::class, 'setDefault'])->name('addresses.default');
    Route::post('/profile/addresses/normalize-34', [AddressController::class, 'normalizeAllTo34'])->name('addresses.normalize-34');

    // API Sổ địa chỉ (Cung cấp cho Thành viên 4 chọn nhanh khi Checkout & Đồng bộ 34 tỉnh)
    Route::get('/api/user/addresses', [AddressController::class, 'apiList'])->name('api.user.addresses');
    Route::get('/api/user/addresses/preview-sync', [AddressController::class, 'previewSync'])->name('api.user.addresses.preview-sync');
    Route::post('/api/user/addresses/convert', [AddressController::class, 'convert'])->name('api.user.addresses.convert');

    // API Danh mục hành chính Việt Nam (Proxy + Cache từ provinces.open-api.vn)
    Route::prefix('/api/locations')->name('api.locations.')->group(function () {
        Route::get('/v2/provinces', [AddressController::class, 'provincesV2'])->name('v2.provinces');
        Route::get('/v2/provinces/{code}/wards', [AddressController::class, 'wardsV2'])->whereNumber('code')->name('v2.wards');
        Route::get('/v1/provinces', [AddressController::class, 'provincesV1'])->name('v1.provinces');
        Route::get('/v1/provinces/{code}/districts', [AddressController::class, 'districtsV1'])->whereNumber('code')->name('v1.districts');
        Route::get('/v1/districts/{code}/wards', [AddressController::class, 'wardsV1'])->whereNumber('code')->name('v1.wards');
    });
});

// =========================================================================
// PHÂN HỆ QUẢN TRỊ ADMIN (YÊU CẦU ĐĂNG NHẬP & VAI TRÒ ADMIN/STAFF)
// =========================================================================
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Trung tâm thông báo vận hành Quản trị (khóa theo quyền thực tế)
    Route::middleware('permission:manage_orders|manage_reviews|manage_questions|view_inventory|manage_trade_in|manage_coupons')->group(function () {
        Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/live', [AdminNotificationController::class, 'live'])->name('notifications.live');
        Route::patch('/notifications/{notification}/read', [AdminNotificationController::class, 'markRead'])
            ->whereUuid('notification')
            ->name('notifications.read');
        Route::patch('/notifications/read-all', [AdminNotificationController::class, 'markAllRead'])
            ->name('notifications.read-all');
    });
    // Cổng vào thông minh: chuyển hướng tới trang quản trị đầu tiên mà nhân viên có quyền
    Route::get('/', function (Request $request) {
        $targetRoute = $request->user()?->firstAccessibleAdminRoute();

        if ($targetRoute === null) {
            abort(403, 'Tài khoản của bạn chưa được cấp quyền truy cập nghiệp vụ quản trị nào. Vui lòng liên hệ Quản trị viên.');
        }

        return redirect()->route($targetRoute);
    })->name('entry');

    // Dashboard tổng quan & Xuất báo cáo tổng kết
    Route::middleware('permission:view_dashboard')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/export-excel', [DashboardController::class, 'exportExcel'])->name('dashboard.export-excel');
        Route::get('/dashboard/export-csv', [DashboardController::class, 'exportCsv'])->name('dashboard.export-csv');
        Route::get('/dashboard/export-pdf', [DashboardController::class, 'exportPdf'])->name('dashboard.export-pdf');
    });

    // Tra cứu nhanh thông tin sản phẩm cho CSKH & Nhân viên bán hàng
    Route::middleware('permission:quick_lookup')->group(function () {
        Route::get('/quick-lookup', [ProductQuickLookupController::class, 'index'])->name('quick-lookup.index');
        Route::get('/quick-lookup/search', [ProductQuickLookupController::class, 'search'])->name('quick-lookup.search');
        Route::get('/quick-lookup/{product}', [ProductQuickLookupController::class, 'show'])->whereNumber('product')->name('quick-lookup.show');
    });

    // Quản lý Đơn hàng & Vận chuyển
    Route::middleware('permission:manage_orders')->group(function () {
        Route::get('/order-returns', [AdminOrderReturnRequestController::class, 'index'])->name('order-returns.index');
        Route::patch('/order-returns/{returnRequestId}/status', [AdminOrderReturnRequestController::class, 'updateStatus'])->name('order-returns.status');
        Route::post('/order-returns/{returnRequestId}/inspect', [AdminOrderReturnRequestController::class, 'inspect'])->name('order-returns.inspect');
        Route::get('/order-returns/{returnRequestId}/items/{returnItemId}/photos/{photoIndex}', [AdminOrderReturnRequestController::class, 'inspectionPhoto'])
            ->whereNumber(['returnRequestId', 'returnItemId', 'photoIndex'])
            ->name('order-returns.photos');
        Route::get('/order-returns/{returnRequestId}/items/{returnItemId}/units/{unitIndex}/inspection-photos/{photoIndex}', [AdminOrderReturnRequestController::class, 'unitInspectionPhoto'])
            ->whereNumber(['returnRequestId', 'returnItemId', 'unitIndex', 'photoIndex'])
            ->name('order-returns.unit-inspection-photo');
        Route::get('/order-returns/{returnRequestId}/evidences/{photoIndex}', [AdminOrderReturnRequestController::class, 'evidencePhoto'])
            ->whereNumber(['returnRequestId', 'photoIndex'])
            ->name('order-returns.evidence-photo');
        Route::get('/order-returns/{returnRequestId}/items/{returnItemId}/units/{unitIndex}/evidences/{photoIndex}', [AdminOrderReturnRequestController::class, 'unitEvidencePhoto'])
            ->whereNumber(['returnRequestId', 'returnItemId', 'unitIndex', 'photoIndex'])
            ->name('order-returns.unit-evidence');
        Route::get('/order-returns/{returnRequestId}/refund-proof', [AdminOrderReturnRequestController::class, 'refundProofPhoto'])
            ->whereNumber('returnRequestId')
            ->name('order-returns.refund-proof');
        Route::get('/order-returns/{returnRequestId}/receipt', [AdminOrderReturnRequestController::class, 'receipt'])
            ->whereNumber('returnRequestId')
            ->name('order-returns.receipt');
        Route::post('/order-returns/{returnRequestId}/refund', [AdminOrderReturnRequestController::class, 'refund'])->name('order-returns.refund');
        Route::get('/orders', [OrderManagementController::class, 'index'])->name('orders.index');
        Route::get('/orders/{orderCode}/invoice', [OrderManagementController::class, 'invoice'])->name('orders.invoice');
        Route::get('/orders/{orderCode}/edit', [OrderManagementController::class, 'edit'])->name('orders.edit');
        Route::get('/orders/{orderCode}', [OrderManagementController::class, 'show'])->name('orders.show');
        Route::match(['put', 'patch'], '/orders/{orderCode}', [OrderManagementController::class, 'update'])->name('orders.update');
        Route::post('/orders/bulk-confirm', [OrderManagementController::class, 'bulkConfirm'])->name('orders.bulk-confirm');
        Route::patch('/orders/{orderCode}/status', [OrderManagementController::class, 'updateStatus'])->name('orders.status.update');
        Route::post('/orders/{orderCode}/refund', [OrderManagementController::class, 'refund'])->name('orders.refund');
    });

    // Bảo hành & Hậu mãi: Thiết bị bảo hành
    Route::middleware('permission:manage_warranty_devices')->group(function () {
        Route::get('/devices', [DeviceManagementController::class, 'index'])->name('devices.index');
        Route::post('/devices', [DeviceManagementController::class, 'store'])->name('devices.store');
        Route::patch('/devices/{device}/identifiers', [DeviceManagementController::class, 'updateIdentifiers'])->name('devices.identifiers.update');
        Route::patch('/devices/{device}/return', [DeviceManagementController::class, 'markReturned'])->name('devices.return');
        Route::post('/devices/{device}/replacement', [DeviceManagementController::class, 'replace'])->name('devices.replace');

        Route::get('/warranty-claims', [AdminWarrantyClaimController::class, 'index'])->name('warranty-claims.index');
        Route::get('/warranty-claims/{serviceRequest}', [AdminWarrantyClaimController::class, 'show'])->name('warranty-claims.show');
        Route::post('/warranty-claims/{serviceRequest}/accept', [AdminWarrantyClaimController::class, 'accept'])->name('warranty-claims.accept');
        Route::post('/warranty-claims/{serviceRequest}/approve', [AdminWarrantyClaimController::class, 'approve'])->name('warranty-claims.approve');
        Route::post('/warranty-claims/{serviceRequest}/reject', [AdminWarrantyClaimController::class, 'reject'])->name('warranty-claims.reject');
        Route::patch('/warranty-claims/{serviceRequest}/progress', [AdminWarrantyClaimController::class, 'updateProgress'])->name('warranty-claims.progress.update');
    });

    // Bảo hành & Hậu mãi: Chính sách bảo hành sản phẩm
    Route::middleware('permission:manage_warranty_policies')->group(function () {
        Route::get('/warranty-policies', [AdminWarrantyPolicyController::class, 'index'])->name('warranty-policies.index');
        Route::put('/warranty-policies/categories/{category}', [AdminWarrantyPolicyController::class, 'updateCategory'])->name('warranty-policies.categories.update');
        Route::put('/warranty-policies/products/{product}', [AdminWarrantyPolicyController::class, 'updateProduct'])->name('warranty-policies.products.update');
    });

    // Thông báo tồn kho dành riêng cho Admin / Nhân sự kho
    Route::middleware('permission:view_inventory')->group(function () {
        Route::post('/notifications/{id}/read', [LowStockNotificationController::class, 'markAsRead'])
            ->name('notifications.low-stock.read');
        Route::post('/notifications/read-all', [LowStockNotificationController::class, 'markAllAsRead'])
            ->name('notifications.low-stock.read-all');
    });

    // Cảnh báo tồn kho & Nhập hàng nhanh đa chi nhánh
    Route::middleware('permission:view_inventory')->group(function () {
        Route::get('/inventory/low-stock', [InventoryAlertController::class, 'index'])->name('inventory.low-stock');
        Route::get('/inventory/low-stock/export', [InventoryAlertController::class, 'export'])->name('inventory.low-stock.export');
        Route::get('/inventory/back-in-stock', [BackInStockManagementController::class, 'index'])->name('inventory.back-in-stock.index');
        Route::post('/inventory/back-in-stock/variants/{variant}/notify', [BackInStockManagementController::class, 'notifyVariant'])
            ->whereNumber('variant')
            ->name('inventory.back-in-stock.notify');
        Route::patch('/inventory/back-in-stock/{subscription}/cancel', [BackInStockManagementController::class, 'cancel'])
            ->whereNumber('subscription')
            ->name('inventory.back-in-stock.cancel');
    });
    Route::middleware('permission:manage_branches|manage_products')->group(function () {
        Route::post('/inventory/restock', [InventoryAlertController::class, 'restock'])->name('inventory.restock');
        Route::patch('/inventory/threshold', [InventoryAlertController::class, 'updateThreshold'])->name('inventory.threshold');
    });

    Route::middleware('permission:manage_loyalty')->prefix('loyalty')->name('loyalty.')->group(function () {
        Route::get('/rules', [LoyaltyManagementController::class, 'rules'])->name('rules.edit');
        Route::put('/rules', [LoyaltyManagementController::class, 'updateRules'])->name('rules.update');
        Route::get('/members', [LoyaltyManagementController::class, 'members'])->name('members.index');
        Route::get('/members/{user}', [LoyaltyManagementController::class, 'showMember'])->whereNumber('user')->name('members.show');
        Route::post('/members/{user}/adjust', [LoyaltyManagementController::class, 'adjust'])->whereNumber('user')->name('members.adjust');
        Route::get('/reports', [LoyaltyManagementController::class, 'report'])->name('reports');
    });

    // Quản lý Đặt trước sản phẩm mới (Pre-order & Mở bán ưu tiên 24 giờ)
    Route::middleware('permission:manage_orders|manage_products')->prefix('preorders')->name('preorders.')->group(function () {
        Route::get('/', [AdminPreorderManagementController::class, 'index'])->name('index');
        Route::post('/products/{product}/arrive', [AdminPreorderManagementController::class, 'markArrived'])
            ->whereNumber('product')
            ->name('products.arrive');
        Route::post('/products/{product}/open-public', [AdminPreorderManagementController::class, 'openPublicSale'])
            ->whereNumber('product')
            ->name('products.open-public');
        Route::post('/{preorder}/resend', [AdminPreorderManagementController::class, 'resendNotification'])
            ->whereNumber('preorder')
            ->name('resend');
        Route::patch('/{preorder}/cancel', [AdminPreorderManagementController::class, 'cancel'])
            ->whereNumber('preorder')
            ->name('cancel');
        Route::patch('/{preorder}/note', [AdminPreorderManagementController::class, 'updateNote'])
            ->whereNumber('preorder')
            ->name('note');
    });

    // Quản lý sản phẩm, biến thể & nhập dữ liệu
    Route::middleware('permission:manage_products')->group(function () {
        Route::get('/products', [ProductManagementController::class, 'index'])->name('products.index');
        Route::get('/products/data-health', [ProductDataHealthController::class, 'index'])->name('products.data-health');
        Route::post('/products/brand/bulk', [ProductManagementController::class, 'bulkAssignBrand'])->name('products.brand.bulk');
        Route::get('/products/import/template', [ProductImportController::class, 'template'])->name('products.import.template');
        Route::get('/products/import', [ProductImportController::class, 'create'])->name('products.import.create');
        Route::post('/products/import/preview', [ProductImportController::class, 'preview'])->name('products.import.preview');
        Route::put('/products/import/preview', [ProductImportController::class, 'correct'])->name('products.import.correct');
        Route::get('/products/import/errors', [ProductImportController::class, 'errors'])->name('products.import.errors');
        Route::post('/products/import/confirm', [ProductImportController::class, 'confirm'])->name('products.import.confirm');
        Route::get('/products/create', [ProductManagementController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductManagementController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductManagementController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductManagementController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}/images/{image}', [ProductManagementController::class, 'destroyImage'])->name('products.images.destroy');
        Route::delete('/products/{product}', [ProductManagementController::class, 'destroy'])->name('products.destroy');
    });

    // Quản lý nhóm & thông số kỹ thuật
    Route::middleware('permission:manage_specifications')->group(function () {
        Route::get('/specifications', [SpecificationController::class, 'index'])->name('specifications.index');
        Route::post('/specification-groups', [SpecificationController::class, 'storeGroup'])->name('specification-groups.store');
        Route::put('/specification-groups/{group}', [SpecificationController::class, 'updateGroup'])->name('specification-groups.update');
        Route::delete('/specification-groups/{group}', [SpecificationController::class, 'destroyGroup'])->name('specification-groups.destroy');
        Route::post('/specifications', [SpecificationController::class, 'store'])->name('specifications.store');
        Route::put('/specifications/{specification}', [SpecificationController::class, 'update'])->name('specifications.update');
        Route::delete('/specifications/{specification}', [SpecificationController::class, 'destroy'])->name('specifications.destroy');
    });

    // Quản lý danh mục và thương hiệu.
    Route::middleware('permission:manage_categories')->group(function () {
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
        Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
        Route::put('/brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
        Route::delete('/brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
    });

    // Quản lý Voucher & Khuyến mãi (Thành viên 1)
    Route::middleware('permission:manage_coupons')->group(function () {
        Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
        Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
        Route::put('/coupons/{id}', [CouponController::class, 'update'])->name('coupons.update');
        Route::delete('/coupons/{id}', [CouponController::class, 'destroy'])->name('coupons.destroy');
        Route::post('/coupons/{id}/toggle-status', [CouponController::class, 'toggleStatus'])->name('coupons.toggle-status');

        // Quản lý Combo mua kèm & Quà tặng kèm
        Route::prefix('product-promotions')->name('product-promotions.')->group(function () {
            Route::get('/', [ProductPromotionController::class, 'index'])->name('index');
            Route::post('/bundles', [ProductPromotionController::class, 'storeBundle'])->name('bundles.store');
            Route::patch('/bundles/{bundle}/toggle', [ProductPromotionController::class, 'toggleBundle'])->name('bundles.toggle');
            Route::delete('/bundles/{bundle}', [ProductPromotionController::class, 'destroyBundle'])->name('bundles.destroy');
            Route::post('/gifts', [ProductPromotionController::class, 'storeGift'])->name('gifts.store');
            Route::put('/gifts/{gift}', [ProductPromotionController::class, 'updateGift'])->name('gifts.update');
            Route::patch('/gifts/{gift}/toggle', [ProductPromotionController::class, 'toggleGift'])->name('gifts.toggle');
            Route::delete('/gifts/{gift}', [ProductPromotionController::class, 'destroyGift'])->name('gifts.destroy');
        });

        // Duyệt hồ sơ xác minh Học sinh - Sinh viên (D&D Student)
        Route::prefix('student-verifications')->name('student-verifications.')->group(function () {
            Route::get('/', [AdminStudentVerificationController::class, 'index'])->name('index');
            Route::patch('/{verification}/approve', [AdminStudentVerificationController::class, 'approve'])
                ->whereNumber('verification')
                ->name('approve');
            Route::patch('/{verification}/reject', [AdminStudentVerificationController::class, 'reject'])
                ->whereNumber('verification')
                ->name('reject');
            Route::delete('/{verification}', [AdminStudentVerificationController::class, 'destroy'])
                ->whereNumber('verification')
                ->name('destroy');
        });
    });

    // Quản lý Đánh giá sản phẩm & Phản hồi (Thành viên 1)
    Route::middleware('permission:manage_reviews')->group(function () {
        Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::post('/reviews/bulk-approve', [AdminReviewController::class, 'bulkApprove'])->name('reviews.bulk-approve');
        Route::patch('/reviews/{review}/status', [AdminReviewController::class, 'updateStatus'])->name('reviews.update-status');
        Route::post('/reviews/{review}/reply', [AdminReviewController::class, 'reply'])->name('reviews.reply');
        Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');
    });

    // Quản lý Hỏi & đáp sản phẩm (Q&A - quyền tách riêng cho CSKH)
    Route::middleware('permission:manage_questions')->prefix('questions')->name('questions.')->group(function () {
        Route::get('/', [AdminProductQuestionController::class, 'index'])->name('index');
        Route::post('/{question}/answer', [AdminProductQuestionController::class, 'answer'])->name('answer');
        Route::patch('/{question}/pin', [AdminProductQuestionController::class, 'togglePin'])->name('toggle-pin');
        Route::patch('/{question}/status', [AdminProductQuestionController::class, 'updateStatus'])->name('update-status');
        Route::delete('/{question}', [AdminProductQuestionController::class, 'destroy'])->name('destroy');
    });

    // Quản lý Banner & Bố cục trang chủ
    Route::middleware('permission:manage_banners')->group(function () {
        Route::get('/banners', [BannerController::class, 'index'])->name('banners.index');
        Route::post('/banners', [BannerController::class, 'store'])->name('banners.store');
        Route::post('/banners/reorder', [BannerController::class, 'reorder'])->name('banners.reorder');
        Route::post('/banners/bulk-action', [BannerController::class, 'bulkAction'])->name('banners.bulk-action');
        Route::put('/banners/{banner}', [BannerController::class, 'update'])->name('banners.update');
        Route::post('/banners/{banner}/toggle-status', [BannerController::class, 'toggleStatus'])->name('banners.toggle-status');
        Route::post('/banners/{banner}/duplicate', [BannerController::class, 'duplicate'])->name('banners.duplicate');
        Route::post('/banners/{banner}/reset-metrics', [BannerController::class, 'resetMetrics'])->name('banners.reset-metrics');
        Route::delete('/banners/{banner}', [BannerController::class, 'destroy'])->name('banners.destroy');

        // Bố cục khối trang chủ & Lối tắt khuyến mãi
        Route::prefix('marketing/homepage')->name('marketing.homepage.')->group(function () {
            Route::get('/', [HomepageMarketingController::class, 'index'])->name('index');
            Route::put('/sections/{section}', [HomepageMarketingController::class, 'updateSection'])->name('sections.update');
            Route::post('/sections/reorder', [HomepageMarketingController::class, 'reorderSections'])->name('sections.reorder');
            Route::post('/shortcuts', [HomepageMarketingController::class, 'storeShortcut'])->name('shortcuts.store');
            Route::put('/shortcuts/{shortcut}', [HomepageMarketingController::class, 'updateShortcut'])->name('shortcuts.update');
            Route::post('/shortcuts/{shortcut}/toggle', [HomepageMarketingController::class, 'toggleShortcut'])->name('shortcuts.toggle');
            Route::post('/shortcuts/reorder', [HomepageMarketingController::class, 'reorderShortcuts'])->name('shortcuts.reorder');
            Route::delete('/shortcuts/{shortcut}', [HomepageMarketingController::class, 'destroyShortcut'])->name('shortcuts.destroy');
        });
    });

    // Chiến dịch Hot Sale / Back to School & Lịch chạy Cron
    Route::middleware('permission:manage_campaigns')->prefix('marketing/campaigns')->name('marketing.campaigns.')->group(function () {
        Route::get('/', [MarketingCampaignController::class, 'index'])->name('index');
        Route::post('/', [MarketingCampaignController::class, 'store'])->name('store');
        Route::post('/sync-schedules', [MarketingCampaignController::class, 'syncSchedules'])->name('sync-schedules');
        Route::get('/products/search', [MarketingCampaignController::class, 'searchProducts'])->name('products.search');
        Route::put('/{campaign}', [MarketingCampaignController::class, 'update'])->name('update');
        Route::post('/{campaign}/toggle-status', [MarketingCampaignController::class, 'toggleStatus'])->name('toggle-status');
        Route::patch('/{campaign}/schedule-mode', [MarketingCampaignController::class, 'updateScheduleMode'])->name('schedule-mode');
        Route::patch('/{campaign}/annual-recurring', [MarketingCampaignController::class, 'toggleAnnualRecurring'])->name('toggle-annual');
        Route::put('/{campaign}/products', [MarketingCampaignController::class, 'syncProducts'])->name('products.sync');
        Route::delete('/{campaign}', [MarketingCampaignController::class, 'destroy'])->name('destroy');
    });

    // Video Review & YouTube Shorts trang chủ
    Route::middleware('permission:manage_videos')->prefix('marketing/videos')->name('marketing.videos.')->group(function () {
        Route::get('/', [MarketingVideoController::class, 'index'])->name('index');
        Route::post('/', [MarketingVideoController::class, 'store'])->name('store');
        Route::post('/inspect', [MarketingVideoController::class, 'inspect'])->name('inspect');
        Route::post('/sync-rss', [MarketingVideoController::class, 'syncRss'])->name('sync-rss');
        Route::post('/reorder', [MarketingVideoController::class, 'reorder'])->name('reorder');
        Route::put('/{video}', [MarketingVideoController::class, 'update'])->name('update');
        Route::post('/{video}/toggle-status', [MarketingVideoController::class, 'toggleStatus'])->name('toggle-status');
        Route::delete('/{video}', [MarketingVideoController::class, 'destroy'])->name('destroy');
    });

    // Quản lý Góc công nghệ & Nguồn tin API ngoài
    Route::middleware('permission:manage_tech_news')->prefix('marketing/tech-news')->name('marketing.tech-news.')->group(function () {
        Route::get('/', [TechNewsManagementController::class, 'index'])->name('index');
        Route::post('/sources', [TechNewsManagementController::class, 'storeSource'])->name('sources.store');
        Route::put('/sources/{source}', [TechNewsManagementController::class, 'updateSource'])->whereNumber('source')->name('sources.update');
        Route::post('/sources/{source}/toggle', [TechNewsManagementController::class, 'toggleSource'])->whereNumber('source')->name('sources.toggle');
        Route::delete('/sources/{source}', [TechNewsManagementController::class, 'destroySource'])->whereNumber('source')->name('sources.destroy');
        Route::post('/sync', [TechNewsManagementController::class, 'syncSources'])->name('sync');

        Route::post('/articles', [TechNewsManagementController::class, 'storeArticle'])->name('articles.store');
        Route::put('/articles/{article}', [TechNewsManagementController::class, 'updateArticle'])->whereNumber('article')->name('articles.update');
        Route::post('/articles/{article}/toggle-status', [TechNewsManagementController::class, 'toggleArticleStatus'])->whereNumber('article')->name('articles.toggle-status');
        Route::post('/articles/{article}/toggle-pin', [TechNewsManagementController::class, 'toggleArticlePin'])->whereNumber('article')->name('articles.toggle-pin');
        Route::delete('/articles/{article}', [TechNewsManagementController::class, 'destroyArticle'])->whereNumber('article')->name('articles.destroy');
        Route::post('/articles/{id}/restore', [TechNewsManagementController::class, 'restoreArticle'])->whereNumber('id')->name('articles.restore');
        Route::delete('/articles/{id}/force', [TechNewsManagementController::class, 'forceDestroyArticle'])->whereNumber('id')->name('articles.force-destroy');
    });

    // Quản lý Thu cũ đổi mới (Bảng giá & Duyệt phiếu thẩm định)
    Route::middleware('permission:manage_trade_in')->prefix('trade-in')->name('trade-in.')->group(function () {
        Route::get('/devices', [AdminTradeInDeviceController::class, 'index'])->name('devices.index');
        Route::post('/devices', [AdminTradeInDeviceController::class, 'store'])->name('devices.store');
        Route::post('/devices/sync-from-catalog', [AdminTradeInDeviceController::class, 'syncFromCatalog'])->name('devices.sync-catalog');
        Route::post('/devices/bulk-adjust', [AdminTradeInDeviceController::class, 'bulkAdjustPrices'])->name('devices.bulk-adjust');
        Route::get('/settings', [AdminTradeInSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [AdminTradeInSettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/reset', [AdminTradeInSettingController::class, 'reset'])->name('settings.reset');
        Route::put('/devices/{device}', [AdminTradeInDeviceController::class, 'update'])->name('devices.update');
        Route::patch('/devices/{device}/quick-price', [AdminTradeInDeviceController::class, 'quickPrice'])->name('devices.quick-price');
        Route::post('/devices/{device}/toggle-status', [AdminTradeInDeviceController::class, 'toggleStatus'])->name('devices.toggle');
        Route::delete('/devices/{device}', [AdminTradeInDeviceController::class, 'destroy'])->name('devices.destroy');

        Route::get('/requests', [AdminTradeInRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/{tradeInRequest}', [AdminTradeInRequestController::class, 'show'])
            ->whereNumber('tradeInRequest')
            ->name('requests.show');
        Route::put('/requests/{tradeInRequest}', [AdminTradeInRequestController::class, 'update'])
            ->whereNumber('tradeInRequest')
            ->name('requests.update');
        Route::post('/requests/{tradeInRequest}/import-like-new', [AdminUsedDeviceUnitController::class, 'importFromTradeIn'])
            ->whereNumber('tradeInRequest')
            ->name('requests.import-like-new');
    });

    // Kho máy Like New quản lý theo IMEI & Phiếu kiểm định QC + Điều chuyển chi nhánh
    Route::middleware('permission:manage_products')->prefix('used-devices')->name('used-devices.')->group(function () {
        Route::get('/', [AdminUsedDeviceUnitController::class, 'index'])->name('index');
        Route::post('/', [AdminUsedDeviceUnitController::class, 'store'])->name('store');
        Route::put('/{unit}', [AdminUsedDeviceUnitController::class, 'update'])->whereNumber('unit')->name('update');
        Route::post('/{unit}/qc', [AdminUsedDeviceUnitController::class, 'storeQcReport'])->whereNumber('unit')->name('qc.store');
        Route::post('/{unit}/toggle-publish', [AdminUsedDeviceUnitController::class, 'togglePublish'])->whereNumber('unit')->name('toggle-publish');
        Route::post('/{unit}/restock', [AdminUsedDeviceUnitController::class, 'restock'])->whereNumber('unit')->name('restock');
        Route::delete('/{unit}/images/{image}', [AdminUsedDeviceUnitController::class, 'destroyImage'])
            ->whereNumber('unit')
            ->whereNumber('image')
            ->name('images.destroy');
    });

    Route::middleware('permission:manage_products')->prefix('branch-transfers')->name('branch-transfers.')->group(function () {
        Route::get('/', [AdminBranchTransferController::class, 'index'])->name('index');
        Route::patch('/{transfer}/status', [AdminBranchTransferController::class, 'updateStatus'])
            ->whereNumber('transfer')
            ->name('status.update');
    });

    // Ma trận Phân quyền & Vai trò (RBAC)
    Route::middleware('permission:manage_roles')->group(function () {
        Route::get('/ai-monitoring', [AiMonitoringController::class, 'index'])->name('ai-monitoring.index');
        Route::get('/roles', [RolePermissionController::class, 'index'])->name('roles.index');
        Route::post('/roles/matrix', [RolePermissionController::class, 'updateMatrix'])->name('roles.update-matrix');
        Route::post('/roles', [RolePermissionController::class, 'storeRole'])->name('roles.store');
        Route::delete('/roles/{id}', [RolePermissionController::class, 'destroyRole'])->name('roles.destroy');
    });

    // Quản lý Nhân sự & Phân vai trò
    Route::middleware('permission:manage_users')->group(function () {
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('/staff/search-users', [StaffController::class, 'searchUsers'])->name('staff.search-users');
        Route::post('/staff/assign-existing', [StaffController::class, 'assignExisting'])->name('staff.assign-existing');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::put('/staff/{id}', [StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{id}/toggle-status', [StaffController::class, 'toggleStatus'])->name('staff.toggle-status');
        Route::post('/staff/{id}/demote', [StaffController::class, 'demote'])->name('staff.demote');
    });

    // Cấu hình Địa chỉ Cửa hàng, Vận chuyển & Giao diện theo mùa
    Route::middleware('permission:manage_store_settings')->group(function () {
        Route::get('/settings/store', [StoreSettingController::class, 'edit'])->name('settings.store.edit');
        Route::put('/settings/store', [StoreSettingController::class, 'update'])->name('settings.store.update');
        Route::put('/settings/store/seasonal', [StoreSettingController::class, 'updateSeasonal'])->name('settings.store.seasonal.update');
    });

    // Quản lý Đa chi nhánh & Tồn kho chi nhánh
    Route::middleware('permission:manage_branches')->group(function () {
        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
        Route::patch('/branches/{branch}/default', [BranchController::class, 'setDefault'])->name('branches.default');
        Route::get('/branches/{branch}/inventory', [BranchController::class, 'inventory'])->name('branches.inventory');
        Route::put('/branches/{branch}/inventory', [BranchController::class, 'updateInventory'])->name('branches.inventory.update');
    });
});
