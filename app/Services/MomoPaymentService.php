<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MomoPaymentService
{
    public function __construct(
        private readonly PaymentSettlementService $paymentSettlementService,
    ) {}

    public function isConfigured(): bool
    {
        return in_array(config('services.momo.mode'), ['sandbox', 'production'], true)
            && filled(config('services.momo.partner_code'))
            && filled(config('services.momo.access_key'))
            && filled(config('services.momo.secret_key'))
            && filled(config('services.momo.payment_url'));
    }

    public function createPaymentUrl(Order $order, PaymentTransaction $transaction): string
    {
        if (! $this->isConfigured()) {
            throw new PaymentGatewayException('momo', 'MoMo Sandbox chưa được cấu hình đầy đủ.');
        }

        $amount = $this->vndAmount((string) $transaction->amount);
        $partnerCode = (string) config('services.momo.partner_code');
        $accessKey = (string) config('services.momo.access_key');
        $orderId = $transaction->transaction_ref;
        $requestId = $transaction->transaction_ref;
        $orderInfo = 'Thanh toan don hang '.$order->order_code;
        $redirectUrl = route('payments.momo.return');
        $ipnUrl = route('payments.momo.ipn');
        $extraData = '';
        $requestType = (string) config(
            'services.momo.request_type',
            config('services.momo.mode') === 'sandbox' ? 'payWithATM' : 'captureWallet',
        );
        $rawSignature = implode('&', [
            'accessKey='.$accessKey,
            'amount='.$amount,
            'extraData='.$extraData,
            'ipnUrl='.$ipnUrl,
            'orderId='.$orderId,
            'orderInfo='.$orderInfo,
            'partnerCode='.$partnerCode,
            'redirectUrl='.$redirectUrl,
            'requestId='.$requestId,
            'requestType='.$requestType,
        ]);

        $payload = [
            'partnerCode' => $partnerCode,
            'partnerName' => config('app.name'),
            'storeId' => config('app.name'),
            'requestId' => $requestId,
            'amount' => $amount,
            'orderId' => $orderId,
            'orderInfo' => $orderInfo,
            'redirectUrl' => $redirectUrl,
            'ipnUrl' => $ipnUrl,
            'lang' => 'vi',
            'requestType' => $requestType,
            'autoCapture' => true,
            'extraData' => $extraData,
            'signature' => hash_hmac('sha256', $rawSignature, (string) config('services.momo.secret_key')),
        ];

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->post((string) config('services.momo.payment_url'), $payload);
        } catch (ConnectionException $exception) {
            Log::warning('MoMo payment creation could not reach the gateway.', [
                'order_id' => $order->id,
                'transaction_id' => $transaction->id,
            ]);

            throw new PaymentGatewayException(
                'momo',
                'Không thể kết nối MoMo. Đơn hàng vẫn được lưu để bạn có thể thử thanh toán lại.',
                $exception,
            );
        }

        $result = $response->json();
        if (
            ! $response->successful()
            || ! is_array($result)
            || (int) ($result['resultCode'] ?? -1) !== 0
            || ! is_string($result['payUrl'] ?? null)
        ) {
            $providerCode = is_array($result) ? ($result['resultCode'] ?? null) : null;

            Log::warning('MoMo rejected payment creation.', [
                'order_id' => $order->id,
                'http_status' => $response->status(),
                'provider_code' => $providerCode,
                'provider_message' => is_array($result) ? ($result['message'] ?? null) : null,
            ]);

            if ((int) $providerCode === 22) {
                throw new PaymentGatewayException(
                    'momo',
                    'Số tiền đơn hàng nằm ngoài hạn mức thanh toán của ví MoMo (tối thiểu 1.000 ₫, tối đa 50.000.000 ₫). Vui lòng chọn phương thức thanh toán khác.',
                );
            }

            throw new PaymentGatewayException('momo', 'MoMo không thể khởi tạo giao dịch. Vui lòng thử lại sau.');
        }

        $transaction->update([
            'gateway_response' => [
                'request_id' => $requestId,
                'amount' => $amount,
            ],
        ]);

        return $result['payUrl'];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{accepted: bool, order: Order|null, result_code: int}
     */
    public function processCallback(array $payload): array
    {
        if (! $this->isConfigured() || ! $this->hasValidSignature($payload)) {
            return ['accepted' => false, 'order' => null, 'result_code' => 97];
        }

        $orderId = $payload['orderId'] ?? null;
        $amount = $payload['amount'] ?? null;

        if (
            ! is_string($orderId)
            || (! is_string($amount) && ! is_int($amount))
            || ! ctype_digit((string) $amount)
        ) {
            return ['accepted' => false, 'order' => null, 'result_code' => 1];
        }

        $transaction = PaymentTransaction::query()
            ->where('gateway', 'momo')
            ->where('transaction_ref', $orderId)
            ->first();

        if (
            $transaction === null
            || (int) $amount !== $this->vndAmount((string) $transaction->amount)
            || ($payload['partnerCode'] ?? null) !== config('services.momo.partner_code')
        ) {
            return ['accepted' => false, 'order' => null, 'result_code' => 1];
        }

        $resultCode = (int) ($payload['resultCode'] ?? -1);
        if ($resultCode !== 0) {
            $this->paymentSettlementService->markFailed((int) $transaction->id);

            return ['accepted' => true, 'order' => $transaction->order, 'result_code' => $resultCode];
        }

        if (! isset($payload['transId'])) {
            return ['accepted' => false, 'order' => null, 'result_code' => 1];
        }

        $order = $this->paymentSettlementService->markPaid(
            (int) $transaction->id,
            [
                'transaction_id' => (string) $payload['transId'],
                'amount' => $this->vndAmount((string) $transaction->amount),
                'result_code' => $resultCode,
            ],
            'Đơn hàng được tự động xác nhận sau khi thanh toán MoMo thành công.',
        );

        return ['accepted' => $order !== null, 'order' => $order, 'result_code' => $resultCode];
    }

    private function hasValidSignature(array $payload): bool
    {
        $signature = $payload['signature'] ?? null;
        if (! is_string($signature) || $signature === '') {
            return false;
        }

        $fields = [
            'accessKey' => config('services.momo.access_key'),
            'amount' => $payload['amount'] ?? '',
            'extraData' => $payload['extraData'] ?? '',
            'message' => $payload['message'] ?? '',
            'orderId' => $payload['orderId'] ?? '',
            'orderInfo' => $payload['orderInfo'] ?? '',
            'orderType' => $payload['orderType'] ?? '',
            'partnerCode' => $payload['partnerCode'] ?? '',
            'payType' => $payload['payType'] ?? '',
            'requestId' => $payload['requestId'] ?? '',
            'responseTime' => $payload['responseTime'] ?? '',
            'resultCode' => $payload['resultCode'] ?? '',
            'transId' => $payload['transId'] ?? '',
        ];

        foreach ($fields as $value) {
            if (! is_scalar($value)) {
                return false;
            }
        }

        $rawSignature = implode('&', array_map(
            static fn (string $key, mixed $value): string => $key.'='.$value,
            array_keys($fields),
            array_values($fields),
        ));
        $expected = hash_hmac('sha256', $rawSignature, (string) config('services.momo.secret_key'));

        return hash_equals($expected, strtolower($signature));
    }

    private function vndAmount(string $amount): int
    {
        if (! preg_match('/^\d+(?:\.00?)?$/D', $amount)) {
            throw new PaymentGatewayException('momo', 'Số tiền thanh toán MoMo phải là số nguyên VND.');
        }

        return (int) $amount;
    }
}
