<?php

namespace App\Console\Commands;

use App\Models\StoreSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SetupSandboxBankTransfer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payment:setup-sandbox-qr
        {--bank=MB Bank (Sandbox) : Tên ngân hàng nhận chuyển khoản}
        {--account=0987654321 : Số tài khoản nhận chuyển khoản}
        {--name=SMARTTECH SANDBOX STORE : Tên chủ tài khoản}
        {--force : Ghi đè thông tin ngân hàng hiện có}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cấu hình nhanh thông tin ngân hàng và ảnh QR mẫu để kích hoạt Chuyển khoản QR (SePay) ở môi trường Sandbox.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $qrPath = 'bank-transfer/sandbox-qr.png';
        $current = StoreSetting::bankTransferDetails();

        if (! Storage::disk('public')->exists($qrPath) || $this->option('force')) {
            Storage::disk('public')->put($qrPath, $this->generateSampleQrPng());
        }

        $updates = [];

        if ($this->option('force') || $current['bank_name'] === '') {
            $updates['bank_transfer_bank_name'] = (string) $this->option('bank');
        }

        if ($this->option('force') || $current['account_number'] === '') {
            $updates['bank_transfer_account_number'] = (string) $this->option('account');
        }

        if ($this->option('force') || $current['account_name'] === '') {
            $updates['bank_transfer_account_name'] = (string) $this->option('name');
        }

        if ($this->option('force') || $current['qr_image_path'] === '' || ! Storage::disk('public')->exists($current['qr_image_path'])) {
            $updates['bank_transfer_qr_image_path'] = $qrPath;
        }

        if ($updates !== []) {
            StoreSetting::setMany($updates);
        }

        $details = StoreSetting::bankTransferDetails();
        $this->info('Đã cấu hình thông tin chuyển khoản QR Sandbox thành công:');
        $this->line(' - Ngân hàng: '.$details['bank_name']);
        $this->line(' - Số tài khoản: '.$details['account_number']);
        $this->line(' - Chủ tài khoản: '.$details['account_name']);
        $this->line(' - Ảnh QR: storage/app/public/'.$details['qr_image_path']);

        return self::SUCCESS;
    }

    private function generateSampleQrPng(): string
    {
        if (function_exists('imagecreatetruecolor')) {
            $size = 240;
            $image = imagecreatetruecolor($size, $size);
            $white = imagecolorallocate($image, 255, 255, 255);
            $dark = imagecolorallocate($image, 15, 23, 42);
            $accent = imagecolorallocate($image, 37, 99, 235);

            imagefill($image, 0, 0, $white);

            $cell = 12;
            $pattern = [
                '1111111010101111111',
                '1000001001001000001',
                '1011101011101011101',
                '1011101000101011101',
                '1011101010001011101',
                '1000001001101000001',
                '1111111010101111111',
                '0000000011000000000',
                '1011011100110110101',
                '0100100111001001010',
                '1101101010101101101',
                '0000000010110001010',
                '1111111001011010111',
                '1000001010100101001',
                '1011101011011011101',
                '1011101000100100101',
                '1011101011101110011',
                '1000001001000010100',
                '1111111010110101111',
            ];

            $offset = 6;
            foreach ($pattern as $row => $line) {
                $length = strlen($line);
                for ($col = 0; $col < $length; $col++) {
                    if ($line[$col] === '1') {
                        $x1 = $offset + ($col * $cell);
                        $y1 = $offset + ($row * $cell);
                        $color = ($row >= 8 && $row <= 10 && $col >= 8 && $col <= 10) ? $accent : $dark;
                        imagefilledrectangle($image, $x1, $y1, $x1 + $cell - 1, $y1 + $cell - 1, $color);
                    }
                }
            }

            ob_start();
            imagepng($image);
            $png = (string) ob_get_clean();
            imagedestroy($image);

            return $png;
        }

        // Fallback minimal valid 1x1 PNG if GD is unavailable.
        return (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            true,
        );
    }
}
