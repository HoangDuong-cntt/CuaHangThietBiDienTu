<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderPaymentMethodService
{
    public const MOMO_MIN_AMOUNT = 1000;

    public const MOMO_MAX_AMOUNT = 50000000;

    /**
     * @var list<string>
     */
    public const SUPPORTED_METHODS = [
        'cod',
        'vnpay',
        'bank_transfer',
        'momo',
        'paypal',
        'installment_0',
    ];

    /**
     * @var list<string>
     */
    public const REDIRECT_GATEWAYS = [
        'vnpay',
        'momo',
        'paypal',
    ];

    public function __construct(
        private readonly VnpayService $vnpayService,
        private readonly SepayPaymentService $sepayPaymentService,
        private readonly MomoPaymentService $momoPaymentService,
        private readonly PaypalPaymentService $paypalPaymentService,
        private readonly OrderInventoryReservationService $inventoryReservationService,
    ) {}

    public function canChange(Order $order): bool
    {
        return $order->status === 'pending'
            && in_array($order->payment_status, ['unpaid', 'failed'], true)
            && $order->inventory_reservation_status !== 'released'
            && ! $this->inventoryReservationService->isExpired($order);
    }

    /**
     * @return list<array{
     *     value: string,
     *     label: string,
     *     description: string,
     *     enabled: bool,
     *     disabled_reason: ?string,
     *     is_redirect_gateway: bool
     * }>
     */
    public function availableMethodsFor(Order $order): array
    {
        $totalAmount = (float) $order->total_amount;
        $momoConfigured = $this->momoPaymentService->isConfigured();
        $momoWithinRange = $totalAmount >= self::MOMO_MIN_AMOUNT && $totalAmount <= self::MOMO_MAX_AMOUNT;
        $momoDisabledReason = null;

        if (! $momoConfigured) {
            $momoDisabledReason = 'Cổng thanh toán MoMo hiện chưa được cấu hình.';
        } elseif (! $momoWithinRange) {
            $momoDisabledReason = 'Chỉ hỗ trợ đơn hàng từ 1.000 ₫ đến tối đa 50.000.000 ₫.';
        }

        $vnpayConfigured = $this->vnpayService->isConfigured();
        $sepayConfigured = $this->sepayPaymentService->isConfigured();
        $paypalConfigured = $this->paypalPaymentService->isConfigured();

        $catalog = [
            [
                'value' => 'cod',
                'label' => 'Thanh toán khi nhận hàng (COD)',
                'description' => 'Thanh toán trực tiếp bằng tiền mặt khi nhận hàng.',
                'enabled' => true,
                'disabled_reason' => null,
                'is_redirect_gateway' => false,
            ],
            [
                'value' => 'bank_transfer',
                'label' => 'Chuyển khoản ngân hàng bằng QR',
                'description' => 'Quét mã QR, SePay tự xác nhận sau khi nhận đủ tiền và đúng mã đơn.',
                'enabled' => $sepayConfigured,
                'disabled_reason' => $sepayConfigured ? null : 'Phương thức chuyển khoản QR chưa được cấu hình.',
                'is_redirect_gateway' => false,
            ],
            [
                'value' => 'vnpay',
                'label' => 'Thanh toán trực tuyến VNPay',
                'description' => 'Chuyển hướng ngay sang cổng VNPay để thanh toán.',
                'enabled' => $vnpayConfigured,
                'disabled_reason' => $vnpayConfigured ? null : 'Cổng VNPay chưa được cấu hình.',
                'is_redirect_gateway' => true,
            ],
            [
                'value' => 'momo',
                'label' => 'Ví MoMo',
                'description' => 'Thanh toán nhanh qua ví MoMo (tối đa 50.000.000 ₫/giao dịch).',
                'enabled' => $momoConfigured && $momoWithinRange,
                'disabled_reason' => $momoDisabledReason,
                'is_redirect_gateway' => true,
            ],
            [
                'value' => 'paypal',
                'label' => 'Thanh toán quốc tế PayPal',
                'description' => 'Thanh toán qua tài khoản PayPal (tự động quy đổi USD).',
                'enabled' => $paypalConfigured,
                'disabled_reason' => $paypalConfigured ? null : 'Cổng PayPal chưa được cấu hình.',
                'is_redirect_gateway' => true,
            ],
            [
                'value' => 'installment_0',
                'label' => 'Trả góp 0% lãi suất',
                'description' => 'Duyệt hồ sơ trả góp 0% qua thẻ tín dụng hoặc công ty tài chính.',
                'enabled' => true,
                'disabled_reason' => null,
                'is_redirect_gateway' => false,
            ],
        ];

        return array_values(array_filter(
            $catalog,
            static fn (array $item): bool => $item['value'] !== $order->payment_method,
        ));
    }

    /**
     * @return array{order: Order, transaction: ?PaymentTransaction}
     */
    public function changePaymentMethod(Order $order, User $actor, string $newMethod): array
    {
        if (! in_array($newMethod, self::SUPPORTED_METHODS, true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Phương thức thanh toán đã chọn không hợp lệ.',
            ]);
        }

        return DB::transaction(function () use ($order, $actor, $newMethod): array {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $this->canChange($lockedOrder)) {
                throw ValidationException::withMessages([
                    'payment' => 'Đơn hàng hiện không thể đổi phương thức thanh toán.',
                ]);
            }

            if ($lockedOrder->payment_method === $newMethod) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Đơn hàng đang sử dụng phương thức thanh toán này rồi.',
                ]);
            }

            $methodOption = collect($this->availableMethodsFor($lockedOrder))
                ->firstWhere('value', $newMethod);

            if ($methodOption === null || ! $methodOption['enabled']) {
                throw ValidationException::withMessages([
                    'payment_method' => $methodOption['disabled_reason'] ?? 'Phương thức thanh toán này hiện chưa khả dụng.',
                ]);
            }

            $oldLabel = $lockedOrder->paymentMethodLabel();

            $lockedOrder->paymentTransactions()
                ->where('status', 'pending')
                ->update(['status' => 'expired']);

            $lockedOrder->forceFill([
                'payment_method' => $newMethod,
                'payment_status' => 'unpaid',
                'version' => ((int) $lockedOrder->version) + 1,
            ])->save();

            $this->inventoryReservationService->refreshExpiryForPaymentMethod($lockedOrder, $newMethod);

            $newLabel = $lockedOrder->paymentMethodLabel();

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'status' => $lockedOrder->status,
                'description' => "Khách hàng đổi phương thức thanh toán từ {$oldLabel} sang {$newLabel}.",
                'changed_by' => $actor->getKey(),
            ]);

            $transaction = null;
            if (in_array($newMethod, self::REDIRECT_GATEWAYS, true)) {
                $transaction = $lockedOrder->paymentTransactions()->create([
                    'transaction_ref' => 'PAY'.Str::upper(Str::random(17)),
                    'gateway' => $newMethod,
                    'amount' => $lockedOrder->total_amount,
                    'status' => 'pending',
                ]);
            }

            return [
                'order' => $lockedOrder,
                'transaction' => $transaction,
            ];
        }, attempts: 3);
    }
}
