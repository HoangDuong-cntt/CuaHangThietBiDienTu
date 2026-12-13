<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\SepayWebhookController;
use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Console\Command;
use Illuminate\Http\Request;

class SimulateSepayPayment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payment:simulate-sepay {orderCode : Mã đơn hàng cần giả lập SePay thanh toán (VD: ST261213XXXXXXXX)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Giả lập webhook SePay đã nhận đủ tiền chuyển khoản (ký chuẩn HMAC-SHA256) trong môi trường local/testing.';

    /**
     * Execute the console command.
     */
    public function handle(SepayWebhookController $sepayWebhookController): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Lệnh này chỉ được phép chạy ở môi trường local hoặc testing.');

            return self::FAILURE;
        }

        $orderCode = strtoupper(trim((string) $this->argument('orderCode')));
        $order = Order::query()->where('order_code', $orderCode)->first();

        if ($order === null) {
            $this->error('Không tìm thấy đơn hàng với mã: '.$orderCode);

            return self::FAILURE;
        }

        $secret = (string) config('services.sepay.webhook_secret');
        $bankDetails = StoreSetting::bankTransferDetails();

        if ($secret === '' || $bankDetails['account_number'] === '') {
            $this->error('Thiếu SEPAY_WEBHOOK_SECRET hoặc thông tin tài khoản ngân hàng (chạy php artisan payment:setup-sandbox-qr trước).');

            return self::FAILURE;
        }

        $payload = [
            'id' => random_int(100000, 999999999),
            'gateway' => $bankDetails['bank_name'] !== '' ? $bankDetails['bank_name'] : 'SandboxBank',
            'accountNumber' => $bankDetails['account_number'],
            'transferType' => 'in',
            'transferAmount' => number_format((float) $order->total_amount, 2, '.', ''),
            'content' => 'Thanh toan don hang '.$order->order_code,
            'description' => 'Sandbox SePay CLI simulation',
            'referenceCode' => 'SBX-CLI-'.$order->order_code.'-'.now()->timestamp,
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

        $response = $sepayWebhookController->receive($webhookRequest);
        $data = $response->getData(true);

        if ($response->getStatusCode() >= 400 || ! ($data['success'] ?? false)) {
            $this->error('Webhook thất bại (HTTP '.$response->getStatusCode().'): '.($data['message'] ?? 'Unknown error'));

            return self::FAILURE;
        }

        $this->info('Thành công! '.$order->order_code.' đã được SePay xác nhận thanh toán.');
        $this->line('Phản hồi: '.($data['message'] ?? 'OK'));

        return self::SUCCESS;
    }
}
