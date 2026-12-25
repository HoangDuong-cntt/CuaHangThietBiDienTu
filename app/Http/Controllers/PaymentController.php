<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Services\MomoPaymentService;
use App\Services\OrderInventoryReservationService;
use App\Services\OrderPaymentMethodService;
use App\Services\PaymentTransactionService;
use App\Services\PaypalPaymentService;
use App\Services\VnpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function __construct(
        private readonly VnpayService $vnpayService,
        private readonly PaypalPaymentService $paypalPaymentService,
        private readonly MomoPaymentService $momoPaymentService,
        private readonly PaymentTransactionService $paymentTransactionService,
        private readonly OrderInventoryReservationService $inventoryReservationService,
        private readonly OrderPaymentMethodService $orderPaymentMethodService,
    ) {}

    public function returned(Request $request): RedirectResponse
    {
        $result = $this->vnpayService->handleCallback($request->query->all());

        return $this->paymentRedirect(
            $result['order'],
            $result['message'],
            $result['response_code'] !== '00' && $result['order']?->payment_status !== 'paid',
        );
    }

    public function ipn(Request $request): JsonResponse
    {
        $result = $this->vnpayService->handleCallback($request->query->all());

        return response()->json([
            'RspCode' => $result['response_code'],
            'Message' => $result['message'],
        ]);
    }

    public function paypalReturn(Request $request): RedirectResponse
    {
        $paypalOrderId = $request->query('token');
        if (! is_string($paypalOrderId) || $paypalOrderId === '') {
            return redirect()->route('orders.index')->withErrors([
                'payment' => 'Không tìm thấy giao dịch PayPal cần xác nhận.',
            ]);
        }

        try {
            $order = $this->paypalPaymentService->capturePayment($paypalOrderId);
        } catch (PaymentGatewayException $exception) {
            $order = $this->orderForPaypalOrderId($paypalOrderId);

            return $this->paymentRedirect($order, $exception->getMessage(), true);
        }

        return $this->paymentRedirect($order, 'PayPal chưa xác nhận thanh toán thành công.');
    }

    public function paypalCancel(string $orderCode): RedirectResponse
    {
        $order = Order::query()->where('order_code', $orderCode)->first();

        return $this->paymentRedirect($order, 'Bạn đã hủy thanh toán PayPal.');
    }

    public function momoReturn(Request $request): RedirectResponse
    {
        $result = $this->momoPaymentService->processCallback($request->query->all());
        $order = $result['order']
            ?? $this->orderForTransactionReference('momo', $request->query('orderId'));

        return $this->paymentRedirect(
            $order,
            'MoMo chưa xác nhận thanh toán thành công.',
            ! $result['accepted'] && $order?->payment_status !== 'paid',
        );
    }

    public function retry(Request $request, string $orderCode): RedirectResponse
    {
        $order = Order::query()
            ->where('order_code', $orderCode)
            ->where('user_id', $request->user()->getKey())
            ->firstOrFail();

        if ($order->status !== 'pending' || $order->payment_status === 'paid') {
            return back()->withErrors(['payment' => 'Đơn hàng hiện không thể thanh toán lại.']);
        }

        if ($this->inventoryReservationService->expireIfOverdue($order)) {
            $expiredOrder = Order::query()->with('user')->findOrFail($order->id);
            Mail::to($expiredOrder->user->email)->queue(new OrderStatusUpdatedMail($expiredOrder));

            return redirect()
                ->route('orders.show', ['orderCode' => $order->order_code])
                ->withErrors(['payment' => 'Thời gian giữ hàng đã hết. Đơn hàng đã được tự động hủy.']);
        }

        $gateway = $order->payment_method;
        $isConfigured = match ($gateway) {
            'vnpay' => $this->vnpayService->isConfigured(),
            'paypal' => $this->paypalPaymentService->isConfigured(),
            'momo' => $this->momoPaymentService->isConfigured(),
            default => false,
        };

        if (! $isConfigured) {
            return back()->withErrors(['payment' => 'Phương thức thanh toán này chưa được cấu hình.']);
        }

        $transaction = $gateway === 'vnpay'
            ? $this->vnpayService->createRetryTransaction($order)
            : $this->paymentTransactionService->createRetry($order, $gateway);

        try {
            $paymentUrl = match ($gateway) {
                'vnpay' => $this->vnpayService->paymentUrl($order, $transaction, (string) $request->ip()),
                'paypal' => $this->paypalPaymentService->createPaymentUrl($order, $transaction),
                'momo' => $this->momoPaymentService->createPaymentUrl($order, $transaction),
            };
        } catch (PaymentGatewayException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }

        return redirect()->away($paymentUrl);
    }

    public function changeMethod(Request $request, string $orderCode): RedirectResponse
    {
        $order = Order::query()
            ->where('order_code', $orderCode)
            ->where('user_id', $request->user()->getKey())
            ->firstOrFail();

        $validated = $request->validate([
            'payment_method' => ['required', 'string', Rule::in(OrderPaymentMethodService::SUPPORTED_METHODS)],
        ], [
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán mới.',
            'payment_method.in' => 'Phương thức thanh toán đã chọn không hợp lệ.',
        ]);

        if ($this->inventoryReservationService->expireIfOverdue($order)) {
            $expiredOrder = Order::query()->with('user')->findOrFail($order->id);
            Mail::to($expiredOrder->user->email)->queue(new OrderStatusUpdatedMail($expiredOrder));

            return redirect()
                ->route('orders.show', ['orderCode' => $order->order_code])
                ->withErrors(['payment' => 'Thời gian giữ hàng đã hết. Đơn hàng đã được tự động hủy.']);
        }

        $result = $this->orderPaymentMethodService->changePaymentMethod(
            $order,
            $request->user(),
            $validated['payment_method'],
        );

        $updatedOrder = $result['order'];
        $transaction = $result['transaction'];

        if (in_array($updatedOrder->payment_method, OrderPaymentMethodService::REDIRECT_GATEWAYS, true) && $transaction !== null) {
            try {
                $paymentUrl = match ($updatedOrder->payment_method) {
                    'vnpay' => $this->vnpayService->paymentUrl($updatedOrder, $transaction, (string) $request->ip()),
                    'paypal' => $this->paypalPaymentService->createPaymentUrl($updatedOrder, $transaction),
                    'momo' => $this->momoPaymentService->createPaymentUrl($updatedOrder, $transaction),
                };
            } catch (PaymentGatewayException $exception) {
                return redirect()
                    ->route('orders.show', ['orderCode' => $updatedOrder->order_code])
                    ->withErrors(['payment' => $exception->getMessage()]);
            }

            return redirect()->away($paymentUrl);
        }

        $message = $updatedOrder->payment_method === 'bank_transfer'
            ? 'Đã đổi phương thức thanh toán sang Chuyển khoản QR. Vui lòng quét mã QR bên dưới để hoàn tất.'
            : 'Đã đổi phương thức thanh toán sang '.$updatedOrder->paymentMethodLabel().'.';

        return redirect()
            ->route('orders.show', ['orderCode' => $updatedOrder->order_code])
            ->with('status', $message);
    }

    private function orderForPaypalOrderId(string $paypalOrderId): ?Order
    {
        return Order::query()
            ->whereHas('paymentTransactions', fn ($query) => $query
                ->where('gateway', 'paypal')
                ->where('gateway_response->paypal_order_id', $paypalOrderId))
            ->first();
    }

    private function orderForTransactionReference(string $gateway, mixed $reference): ?Order
    {
        if (! is_string($reference) || $reference === '') {
            return null;
        }

        return Order::query()
            ->whereHas('paymentTransactions', fn ($query) => $query
                ->where('gateway', $gateway)
                ->where('transaction_ref', $reference))
            ->first();
    }

    private function paymentRedirect(
        ?Order $order,
        string $message,
        bool $isError = false,
    ): RedirectResponse {
        if ($order === null) {
            return redirect()->route('orders.index')->withErrors(['payment' => $message]);
        }

        $redirect = redirect()->route('orders.index');

        if ($order->payment_status === 'paid') {
            return $redirect->with('status', 'Thanh toán thành công cho đơn hàng '.$order->order_code.'.');
        }

        if ($order->payment_status === 'refund_pending') {
            return $redirect->with(
                'status',
                'Khoản thanh toán của đơn hàng '.$order->order_code.' đang chờ cửa hàng xử lý hoàn tiền.',
            );
        }

        if ($isError) {
            return $redirect->withErrors(['payment' => $message]);
        }

        if ($order->payment_status === 'failed') {
            return $redirect->with(
                'status',
                'Thanh toán đơn hàng '.$order->order_code.' chưa thành công. Bạn có thể xem đơn để thử lại.',
            );
        }

        return $redirect->with('status', $message);
    }
}
