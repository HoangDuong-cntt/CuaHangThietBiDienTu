<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaypalPaymentService
{
    public function __construct(
        private readonly PaymentSettlementService $paymentSettlementService,
    ) {}

    public function isConfigured(): bool
    {
        return in_array(config('services.paypal.mode'), ['sandbox', 'production'], true)
            && filled(config('services.paypal.client_id'))
            && filled(config('services.paypal.client_secret'))
            && filled(config('services.paypal.base_url'))
            && is_numeric(config('services.paypal.vnd_per_usd'))
            && (float) config('services.paypal.vnd_per_usd') > 0;
    }

    public function createPaymentUrl(Order $order, PaymentTransaction $transaction): string
    {
        if (! $this->isConfigured()) {
            throw new PaymentGatewayException('paypal', 'PayPal Sandbox chưa được cấu hình đầy đủ.');
        }

        $amount = $this->usdAmount((string) $transaction->amount);
        $accessToken = $this->accessToken();
        $baseUrl = rtrim((string) config('services.paypal.base_url'), '/');

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->withToken($accessToken)
                ->withHeaders(['PayPal-Request-Id' => 'CREATE-'.$transaction->transaction_ref])
                ->post($baseUrl.'/v2/checkout/orders', [
                    'intent' => 'CAPTURE',
                    'purchase_units' => [[
                        'reference_id' => $order->order_code,
                        'custom_id' => $transaction->transaction_ref,
                        'invoice_id' => $transaction->transaction_ref,
                        'amount' => [
                            'currency_code' => 'USD',
                            'value' => $amount,
                        ],
                    ]],
                    'application_context' => [
                        'brand_name' => config('app.name'),
                        'user_action' => 'PAY_NOW',
                        'return_url' => route('payments.paypal.return'),
                        'cancel_url' => route('payments.paypal.cancel', ['orderCode' => $order->order_code]),
                    ],
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('PayPal order creation could not reach the gateway.', [
                'order_id' => $order->id,
                'transaction_id' => $transaction->id,
            ]);

            throw new PaymentGatewayException(
                'paypal',
                'Không thể kết nối PayPal. Đơn hàng vẫn được lưu để bạn có thể thử thanh toán lại.',
                $exception,
            );
        }

        $payload = $response->json();
        if (! $response->successful() || ! is_array($payload) || ! is_string($payload['id'] ?? null)) {
            Log::warning('PayPal rejected order creation.', [
                'order_id' => $order->id,
                'http_status' => $response->status(),
                'provider_issue' => is_array($payload) ? ($payload['name'] ?? null) : null,
            ]);

            throw new PaymentGatewayException(
                'paypal',
                'PayPal không thể khởi tạo giao dịch. Vui lòng thử lại sau.',
            );
        }

        $approvalUrl = null;
        foreach (($payload['links'] ?? []) as $link) {
            if (($link['rel'] ?? null) === 'approve' && is_string($link['href'] ?? null)) {
                $approvalUrl = $link['href'];
                break;
            }
        }

        if ($approvalUrl === null) {
            throw new PaymentGatewayException('paypal', 'PayPal không trả về liên kết thanh toán hợp lệ.');
        }

        $transaction->update([
            'gateway_response' => [
                'paypal_order_id' => $payload['id'],
                'amount' => $amount,
                'currency' => 'USD',
            ],
        ]);

        return $approvalUrl;
    }

    public function capturePayment(string $paypalOrderId): ?Order
    {
        if (! $this->isConfigured()) {
            throw new PaymentGatewayException('paypal', 'PayPal Sandbox chưa được cấu hình đầy đủ.');
        }

        $transaction = PaymentTransaction::query()
            ->where('gateway', 'paypal')
            ->where('gateway_response->paypal_order_id', $paypalOrderId)
            ->first();

        if ($transaction === null) {
            return null;
        }

        if ($transaction->status === 'success') {
            return $transaction->order;
        }

        $accessToken = $this->accessToken();
        $baseUrl = rtrim((string) config('services.paypal.base_url'), '/');

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->withToken($accessToken)
                ->withHeaders(['PayPal-Request-Id' => 'CAPTURE-'.$transaction->transaction_ref])
                ->withBody('{}', 'application/json')
                ->post($baseUrl.'/v2/checkout/orders/'.$paypalOrderId.'/capture');
        } catch (ConnectionException $exception) {
            Log::warning('PayPal capture could not reach the gateway.', [
                'transaction_id' => $transaction->id,
            ]);

            throw new PaymentGatewayException(
                'paypal',
                'Không thể xác nhận thanh toán với PayPal. Vui lòng kiểm tra lại đơn hàng sau.',
                $exception,
            );
        }

        $payload = $response->json();
        if (! $response->successful() || ! is_array($payload)) {
            Log::warning('PayPal rejected capture.', [
                'transaction_id' => $transaction->id,
                'http_status' => $response->status(),
                'provider_issue' => is_array($payload) ? ($payload['name'] ?? null) : null,
                'provider_message' => is_array($payload) ? ($payload['message'] ?? null) : null,
                'provider_details' => is_array($payload) ? ($payload['details'] ?? null) : null,
            ]);

            throw new PaymentGatewayException('paypal', 'PayPal chưa thể xác nhận giao dịch.');
        }

        $capture = $payload['purchase_units'][0]['payments']['captures'][0] ?? null;
        if (! is_array($capture)) {
            return $transaction->order;
        }

        $capturedAmount = $capture['amount']['value'] ?? null;
        $capturedCurrency = $capture['amount']['currency_code'] ?? null;
        $expectedAmount = $transaction->gateway_response['amount'] ?? null;

        if (
            ($capture['status'] ?? null) !== 'COMPLETED'
            || ! is_string($capturedAmount)
            || $capturedAmount !== $expectedAmount
            || $capturedCurrency !== 'USD'
        ) {
            return $transaction->order;
        }

        return $this->paymentSettlementService->markPaid(
            (int) $transaction->id,
            [
                'paypal_order_id' => $paypalOrderId,
                'capture_id' => $capture['id'] ?? null,
                'amount' => $capturedAmount,
                'currency' => $capturedCurrency,
            ],
            'Đơn hàng được tự động xác nhận sau khi thanh toán PayPal thành công.',
        );
    }

    private function accessToken(): string
    {
        $baseUrl = rtrim((string) config('services.paypal.base_url'), '/');

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->asForm()
                ->withBasicAuth(
                    (string) config('services.paypal.client_id'),
                    (string) config('services.paypal.client_secret'),
                )
                ->post($baseUrl.'/v1/oauth2/token', ['grant_type' => 'client_credentials']);
        } catch (ConnectionException $exception) {
            Log::warning('PayPal OAuth request could not reach the gateway.');

            throw new PaymentGatewayException(
                'paypal',
                'Không thể kết nối PayPal để xác thực giao dịch.',
                $exception,
            );
        }

        $payload = $response->json();
        if (! $response->successful() || ! is_array($payload) || ! is_string($payload['access_token'] ?? null)) {
            Log::warning('PayPal OAuth request was rejected.', [
                'http_status' => $response->status(),
                'provider_issue' => is_array($payload) ? ($payload['error'] ?? null) : null,
            ]);

            throw new PaymentGatewayException('paypal', 'PayPal chưa xác thực được tài khoản Sandbox.');
        }

        return $payload['access_token'];
    }

    private function usdAmount(string $vndAmount): string
    {
        $rateSetting = config('services.paypal.vnd_per_usd');
        if (! is_numeric($rateSetting) || (float) $rateSetting <= 0) {
            throw new PaymentGatewayException('paypal', 'Tỷ giá quy đổi PayPal chưa được cấu hình hợp lệ.');
        }

        $rate = (float) $rateSetting;
        $amount = round((float) $vndAmount / $rate, 2, PHP_ROUND_HALF_UP);

        if ($amount < 0.01) {
            throw new PaymentGatewayException('paypal', 'Số tiền đơn hàng không hợp lệ để thanh toán qua PayPal.');
        }

        return number_format($amount, 2, '.', '');
    }
}
