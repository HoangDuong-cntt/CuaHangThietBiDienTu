<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Controllers\Api\SepayWebhookController;
use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SandboxPaymentController extends Controller
{
    public function __construct(
        private readonly SepayWebhookController $sepayWebhookController,
        private readonly PaymentWebhookController $paymentWebhookController,
    ) {}

    public function simulateSepay(Request $request, string $orderCode): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        $order = Order::query()
            ->where('order_code', $orderCode)
            ->firstOrFail();

        $user = $request->user();
        if ($user === null || ((int) $order->user_id !== (int) $user->getKey() && $user->role !== 'admin')) {
            abort(403);
        }

        if ($order->payment_method !== 'bank_transfer') {
            return back()->withErrors([
                'payment' => 'Đơn hàng này không sử dụng phương thức chuyển khoản QR (SePay).',
            ]);
        }

        $secret = (string) config('services.sepay.webhook_secret');
        $bankDetails = StoreSetting::bankTransferDetails();

        if ($secret === '' || $bankDetails['account_number'] === '') {
            return back()->withErrors([
                'payment' => 'SePay Sandbox chưa được cấu hình đầy đủ (thiếu SEPAY_WEBHOOK_SECRET hoặc số tài khoản nhận tiền).',
            ]);
        }

        $payload = [
            'id' => random_int(100000, 999999999),
            'gateway' => $bankDetails['bank_name'] !== '' ? $bankDetails['bank_name'] : 'SandboxBank',
            'accountNumber' => $bankDetails['account_number'],
            'transferType' => 'in',
            'transferAmount' => number_format((float) $order->total_amount, 2, '.', ''),
            'content' => 'Thanh toan don hang '.$order->order_code,
            'description' => 'Sandbox SePay auto webhook',
            'referenceCode' => 'SBX-'.$order->order_code.'-'.now()->timestamp,
        ];

        $rawBody = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $timestamp = (string) now()->timestamp;
        $signature = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);

        $webhookRequest = Request::create(
            '/api/payments/sepay/webhook',
            'POST',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_SEPAY_TIMESTAMP' => $timestamp,
                'HTTP_X_SEPAY_SIGNATURE' => $signature,
            ],
            $rawBody,
        );

        $response = $this->sepayWebhookController->receive($webhookRequest);
        $data = $response->getData(true);

        if ($response->getStatusCode() >= 400 || ! ($data['success'] ?? false)) {
            return back()->withErrors([
                'payment' => 'Giả lập SePay thất bại: '.($data['message'] ?? 'Không rõ nguyên nhân.'),
            ]);
        }

        return redirect()
            ->route('orders.show', ['orderCode' => $order->order_code])
            ->with('status', 'Sandbox SePay đã xác nhận chuyển khoản thành công cho đơn hàng '.$order->order_code.'.');
    }

    public function simulateMomo(Request $request, string $orderCode): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        $order = Order::query()
            ->where('order_code', $orderCode)
            ->firstOrFail();

        $user = $request->user();
        if ($user === null || ((int) $order->user_id !== (int) $user->getKey() && $user->role !== 'admin')) {
            abort(403);
        }

        if ($order->payment_method !== 'momo') {
            return back()->withErrors([
                'payment' => 'Đơn hàng này không sử dụng phương thức ví MoMo.',
            ]);
        }

        if ($order->status !== 'pending' || $order->payment_status === 'paid') {
            return back()->withErrors([
                'payment' => 'Đơn hàng hiện không ở trạng thái chờ thanh toán.',
            ]);
        }

        $partnerCode = (string) config('services.momo.partner_code');
        $accessKey = (string) config('services.momo.access_key');
        $secretKey = (string) config('services.momo.secret_key');

        if ($partnerCode === '' || $accessKey === '' || $secretKey === '') {
            return back()->withErrors([
                'payment' => 'MoMo Sandbox chưa được cấu hình đầy đủ.',
            ]);
        }

        $transaction = $order->paymentTransactions()
            ->where('gateway', 'momo')
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        if ($transaction === null) {
            $transaction = $order->paymentTransactions()->create([
                'transaction_ref' => 'PAY'.Str::upper(Str::random(17)),
                'gateway' => 'momo',
                'amount' => $order->total_amount,
                'status' => 'pending',
            ]);
        }

        $amount = (int) round((float) $transaction->amount);
        $orderId = $transaction->transaction_ref;
        $requestId = $transaction->transaction_ref;
        $orderInfo = 'Thanh toan don hang '.$order->order_code;
        $orderType = 'momo_wallet';
        $payType = 'qr';
        $responseTime = (string) (now()->timestamp * 1000);
        $resultCode = '0';
        $message = 'Successful.';
        $extraData = '';
        $transId = (string) random_int(1000000000, 9999999999);

        $rawSignature = implode('&', [
            'accessKey='.$accessKey,
            'amount='.$amount,
            'extraData='.$extraData,
            'message='.$message,
            'orderId='.$orderId,
            'orderInfo='.$orderInfo,
            'orderType='.$orderType,
            'partnerCode='.$partnerCode,
            'payType='.$payType,
            'requestId='.$requestId,
            'responseTime='.$responseTime,
            'resultCode='.$resultCode,
            'transId='.$transId,
        ]);

        $payload = [
            'partnerCode' => $partnerCode,
            'orderId' => $orderId,
            'requestId' => $requestId,
            'amount' => $amount,
            'orderInfo' => $orderInfo,
            'orderType' => $orderType,
            'transId' => $transId,
            'resultCode' => (int) $resultCode,
            'message' => $message,
            'payType' => $payType,
            'responseTime' => (int) $responseTime,
            'extraData' => $extraData,
            'signature' => hash_hmac('sha256', $rawSignature, $secretKey),
        ];

        $webhookRequest = Request::create('/api/payments/momo/ipn', 'POST', $payload);
        $response = $this->paymentWebhookController->momo($webhookRequest);
        $data = $response->getData(true);

        if ($response->getStatusCode() >= 400 || (int) ($data['resultCode'] ?? -1) !== 0) {
            return back()->withErrors([
                'payment' => 'Giả lập MoMo thất bại: '.($data['message'] ?? 'Không rõ nguyên nhân.'),
            ]);
        }

        return redirect()
            ->route('orders.show', ['orderCode' => $order->order_code])
            ->with('status', 'Sandbox MoMo đã xác nhận thanh toán thành công cho đơn hàng '.$order->order_code.'.');
    }
}
