<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\ProductPreorder;
use App\Models\ProductQuestion;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\StudentVerification;
use App\Models\TradeInRequest;
use App\Models\User;
use App\Notifications\AdminOperationalNotification;

class AdminNotificationService
{
    public function dailyLowStockDigest(int $outOfStockCount, int $lowStockCount): void
    {
        if ($outOfStockCount <= 0 && $lowStockCount <= 0) {
            return;
        }

        $this->notifyUsersWithPermission(
            'view_inventory',
            new AdminOperationalNotification(
                category: 'inventory',
                event: 'daily_low_stock_digest',
                title: 'Báo cáo tồn kho thấp đầu ngày',
                message: sprintf(
                    'Hiện có %d biến thể đã hết hàng và %d biến thể sắp hết hàng cần lên kế hoạch nhập kho.',
                    $outOfStockCount,
                    $lowStockCount,
                ),
                severity: $outOfStockCount > 0 ? 'urgent' : 'high',
                url: route('admin.inventory.low-stock'),
                details: [
                    'out_of_stock_count' => $outOfStockCount,
                    'low_stock_count' => $lowStockCount,
                    'date' => now()->toDateString(),
                ],
            ),
        );
    }

    public function syncLowStockNotifications(): void
    {
        ProductVariant::query()
            ->where('is_active', true)
            ->where('stock_quantity', '<', 10)
            ->each(fn (ProductVariant $variant) => $this->notifyLowStock($variant, false));
    }

    public function orderCreated(Order $order): void
    {
        $isCashOnDelivery = $order->payment_method === 'cod';

        $this->notifyUsersWithPermission(
            'manage_orders',
            new AdminOperationalNotification(
                category: 'orders',
                event: $isCashOnDelivery ? 'new_cod_order' : 'new_order',
                title: $isCashOnDelivery ? 'Có đơn hàng COD mới' : 'Có đơn hàng mới',
                message: sprintf(
                    'Đơn hàng %s vừa được tạo, tổng tiền %s đ.',
                    $order->order_code,
                    number_format((float) $order->total_amount, 0, ',', '.'),
                ),
                severity: 'high',
                url: route('admin.orders.show', $order->order_code),
                details: [
                    'order_code' => $order->order_code,
                    'payment_method' => $order->payment_method,
                ],
            ),
        );
    }

    public function paymentStatusChanged(Order $order): void
    {
        [$title, $message, $severity] = match ($order->payment_status) {
            'paid' => [
                'Thanh toán thành công',
                sprintf('Đơn hàng %s đã được thanh toán.', $order->order_code),
                'success',
            ],
            'failed' => [
                'Thanh toán thất bại',
                sprintf('Đơn hàng %s chưa thanh toán thành công; cần kiểm tra giao dịch.', $order->order_code),
                'high',
            ],
            'refund_pending' => [
                'Đơn hàng cần hoàn tiền',
                sprintf('Đơn hàng %s đang chờ xử lý hoàn tiền.', $order->order_code),
                'urgent',
            ],
            'refunded' => [
                'Đã ghi nhận hoàn tiền',
                sprintf('Đơn hàng %s đã được ghi nhận hoàn tiền.', $order->order_code),
                'success',
            ],
            default => [null, null, null],
        };

        if ($title === null || $message === null || $severity === null) {
            return;
        }

        $this->notifyUsersWithPermission(
            'manage_orders',
            new AdminOperationalNotification(
                category: 'payments',
                event: 'payment_'.$order->payment_status,
                title: $title,
                message: $message,
                severity: $severity,
                url: route('admin.orders.show', $order->order_code),
                details: [
                    'order_code' => $order->order_code,
                    'payment_status' => $order->payment_status,
                ],
            ),
        );
    }

    public function pendingReviewCreated(Review $review): void
    {
        $review->loadMissing(['product', 'user']);

        $this->notifyUsersWithPermission(
            'manage_reviews',
            new AdminOperationalNotification(
                category: 'reviews',
                event: 'review_pending',
                title: 'Có đánh giá mới chờ duyệt',
                message: sprintf(
                    '%s vừa đánh giá sản phẩm %s.',
                    $review->user->name,
                    $review->product->name,
                ),
                severity: 'normal',
                url: route('admin.reviews.index'),
                details: [
                    'review_id' => $review->getKey(),
                    'product_id' => $review->product_id,
                ],
            ),
        );
    }

    public function productQuestionCreated(ProductQuestion $question): void
    {
        $question->loadMissing(['product', 'user']);

        $this->notifyUsersWithPermission(
            'manage_questions',
            new AdminOperationalNotification(
                category: 'questions',
                event: 'question_created',
                title: 'Có câu hỏi mới trên trang sản phẩm',
                message: sprintf(
                    '%s vừa đặt câu hỏi cho sản phẩm %s.',
                    $question->askerDisplayName(),
                    $question->product?->name ?? '#'.$question->product_id,
                ),
                severity: 'normal',
                url: route('admin.questions.index'),
                details: [
                    'question_id' => $question->getKey(),
                    'product_id' => $question->product_id,
                    'category' => $question->category,
                ],
            ),
        );
    }

    public function notifyLowStock(ProductVariant $variant, bool $onlyIfUnread = true): void
    {
        $variant->loadMissing('product');

        $notification = new AdminOperationalNotification(
            category: 'inventory',
            event: 'low_stock',
            title: 'Cảnh báo tồn kho thấp',
            message: sprintf(
                'Biến thể %s (SKU %s) còn chỉ %s sản phẩm.',
                optional($variant->product)->name ?? $variant->sku,
                $variant->sku,
                $variant->stock_quantity,
            ),
            severity: 'high',
            url: route('admin.inventory.low-stock'),
            details: [
                'variant_id' => $variant->getKey(),
                'sku' => $variant->sku,
                'stock_quantity' => (int) $variant->stock_quantity,
                'product_id' => $variant->product_id,
            ],
        );

        User::query()
            ->whereIn('role', ['admin', 'staff'])
            ->where('is_active', true)
            ->with('roleModel.permissions')
            ->get()
            ->filter(fn (User $user): bool => $user->hasPermission('view_inventory'))
            ->each(fn (User $user) => $this->notifyIfAbsent($user, $notification, $variant, $onlyIfUnread));
    }

    public function tradeInRequestCreated(TradeInRequest $tradeInRequest): void
    {
        $deviceLabel = $tradeInRequest->deviceDisplayName();

        $this->notifyUsersWithPermission(
            'manage_trade_in',
            new AdminOperationalNotification(
                category: 'trade_in',
                event: 'trade_in_created',
                title: 'Có phiếu Thu cũ đổi mới mới',
                message: sprintf(
                    'Phiếu %s (%s) từ %s — ước tính %s đ.',
                    $tradeInRequest->request_code,
                    $deviceLabel,
                    $tradeInRequest->customer_name,
                    number_format((float) $tradeInRequest->estimated_total, 0, ',', '.'),
                ),
                severity: 'high',
                url: route('admin.trade-in.requests.show', $tradeInRequest),
                details: [
                    'trade_in_request_id' => $tradeInRequest->id,
                    'request_code' => $tradeInRequest->request_code,
                ],
            ),
        );
    }

    public function tradeInCustomerResponded(TradeInRequest $tradeInRequest, string $action): void
    {
        [$title, $message, $severity] = match ($action) {
            'accept_quote' => [
                'Khách đã ĐỒNG Ý giá chốt Thu cũ',
                sprintf('Phiếu %s (%s) đã được khách chấp nhận mức giá chốt. Có thể hoàn tất quy đổi.', $tradeInRequest->request_code, $tradeInRequest->customer_name),
                'success',
            ],
            'reject_quote' => [
                'Khách từ chối giá chốt Thu cũ',
                sprintf('Phiếu %s (%s) đã bị khách từ chối mức giá chốt.', $tradeInRequest->request_code, $tradeInRequest->customer_name),
                'warning',
            ],
            'cancel' => [
                'Khách đã hủy phiếu Thu cũ',
                sprintf('Phiếu %s (%s) đã được khách hủy.', $tradeInRequest->request_code, $tradeInRequest->customer_name),
                'info',
            ],
            default => [null, null, null],
        };

        if ($title === null || $message === null || $severity === null) {
            return;
        }

        $this->notifyUsersWithPermission(
            'manage_trade_in',
            new AdminOperationalNotification(
                category: 'trade_in',
                event: 'trade_in_'.$action,
                title: $title,
                message: $message,
                severity: $severity,
                url: route('admin.trade-in.requests.show', $tradeInRequest),
                details: [
                    'trade_in_request_id' => $tradeInRequest->id,
                    'request_code' => $tradeInRequest->request_code,
                    'action' => $action,
                ],
            ),
        );
    }

    public function studentVerificationSubmitted(StudentVerification $verification): void
    {
        $verification->loadMissing('user:id,name');
        $studentName = $verification->user?->name ?? 'Khách hàng';

        $this->notifyUsersWithPermission(
            'manage_coupons',
            new AdminOperationalNotification(
                category: 'student_verification',
                event: 'student_id_submitted',
                title: 'Hồ sơ xác minh HSSV mới cần duyệt',
                message: sprintf(
                    '%s vừa gửi thẻ HSSV (%s — MSSV: %s).',
                    $studentName,
                    $verification->school_name,
                    $verification->student_code,
                ),
                severity: 'high',
                url: route('admin.student-verifications.index'),
                details: [
                    'student_verification_id' => $verification->id,
                ],
            ),
        );
    }

    public function orderReturnSubmitted(OrderReturnRequest $returnRequest): void
    {
        $returnRequest->loadMissing(['order:id,order_code', 'user:id,name']);
        $orderCode = $returnRequest->order?->order_code ?? ('#'.$returnRequest->order_id);
        $customerName = $returnRequest->user?->name ?? 'Khách hàng';

        $this->notifyUsersWithPermission(
            'manage_orders',
            new AdminOperationalNotification(
                category: 'order_returns',
                event: 'order_return_submitted',
                title: 'Có yêu cầu hoàn hàng / hoàn tiền mới',
                message: sprintf(
                    '%s vừa gửi yêu cầu trả hàng (%s) cho đơn %s.',
                    $customerName,
                    $returnRequest->requestTypeLabel(),
                    $orderCode,
                ),
                severity: 'high',
                url: route('admin.order-returns.index', ['q' => $orderCode]),
                details: [
                    'order_return_request_id' => $returnRequest->id,
                    'order_code' => $orderCode,
                    'request_type' => $returnRequest->request_type,
                ],
            ),
        );
    }

    public function orderReturnCancelled(OrderReturnRequest $returnRequest): void
    {
        $returnRequest->loadMissing(['order:id,order_code', 'user:id,name']);
        $orderCode = $returnRequest->order?->order_code ?? ('#'.$returnRequest->order_id);
        $customerName = $returnRequest->user?->name ?? 'Khách hàng';

        $this->notifyUsersWithPermission(
            'manage_orders',
            new AdminOperationalNotification(
                category: 'order_returns',
                event: 'order_return_cancelled',
                title: 'Khách đã hủy yêu cầu trả hàng',
                message: sprintf(
                    '%s đã hủy yêu cầu trả hàng #%d của đơn %s.',
                    $customerName,
                    $returnRequest->id,
                    $orderCode,
                ),
                severity: 'info',
                url: route('admin.order-returns.index', ['q' => $orderCode]),
                details: [
                    'order_return_request_id' => $returnRequest->id,
                    'order_code' => $orderCode,
                ],
            ),
        );
    }

    public function orderReturnTrackingUpdated(OrderReturnRequest $returnRequest): void
    {
        $returnRequest->loadMissing(['order:id,order_code', 'user:id,name']);
        $orderCode = $returnRequest->order?->order_code ?? ('#'.$returnRequest->order_id);
        $customerName = $returnRequest->user?->name ?? 'Khách hàng';

        $this->notifyUsersWithPermission(
            'manage_orders',
            new AdminOperationalNotification(
                category: 'order_returns',
                event: 'order_return_tracking_updated',
                title: 'Khách cập nhật mã vận đơn gửi trả',
                message: sprintf(
                    '%s vừa cập nhật mã vận đơn %s cho yêu cầu trả hàng #%d (đơn %s).',
                    $customerName,
                    $returnRequest->customer_tracking_code ?? '—',
                    $returnRequest->id,
                    $orderCode,
                ),
                severity: 'normal',
                url: route('admin.order-returns.index', ['q' => $orderCode]),
                details: [
                    'order_return_request_id' => $returnRequest->id,
                    'order_code' => $orderCode,
                    'customer_tracking_code' => $returnRequest->customer_tracking_code,
                ],
            ),
        );
    }

    public function preorderCreated(ProductPreorder $preorder): void
    {
        $preorder->loadMissing(['product:id,name', 'variant:id,sku,color_name,ram,storage']);
        $productName = $preorder->product?->name ?? 'sản phẩm mới';
        $guestTag = $preorder->isGuest() ? ' (Khách vãng lai)' : '';

        $this->notifyUsersWithPermission(
            'manage_orders',
            new AdminOperationalNotification(
                category: 'preorders',
                event: 'preorder_created',
                title: 'Có đăng ký Đặt trước (Pre-order) mới',
                message: sprintf(
                    '%s%s vừa đặt trước %s × %d (Mã %s).',
                    $preorder->customer_name,
                    $guestTag,
                    $productName,
                    $preorder->quantity,
                    $preorder->preorder_code,
                ),
                severity: 'high',
                url: route('admin.preorders.index', ['q' => $preorder->preorder_code]),
                details: [
                    'preorder_id' => $preorder->id,
                    'preorder_code' => $preorder->preorder_code,
                    'product_id' => $preorder->product_id,
                    'is_guest' => $preorder->isGuest(),
                ],
            ),
        );
    }

    private function notifyIfAbsent(User $user, AdminOperationalNotification $notification, ProductVariant $variant, bool $onlyIfUnread): void
    {
        $existingNotifications = $user->notifications()
            ->where('type', AdminOperationalNotification::class)
            ->where('data->category', 'inventory')
            ->where('data->event', 'low_stock')
            ->where('data->details.variant_id', $variant->getKey());

        if ($onlyIfUnread) {
            $existingNotifications->whereNull('read_at');
        }

        $exists = $existingNotifications->exists();

        if (! $exists) {
            $user->notify($notification);
        }
    }

    private function notifyUsersWithPermission(
        string $permission,
        AdminOperationalNotification $notification,
    ): void {
        User::query()
            ->whereIn('role', ['admin', 'staff'])
            ->where('is_active', true)
            ->with('roleModel.permissions')
            ->get()
            ->filter(fn (User $user): bool => $user->hasPermission($permission))
            ->each(fn (User $user) => $user->notify($notification));
    }
}
