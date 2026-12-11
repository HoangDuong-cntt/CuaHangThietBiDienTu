<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class LogSmsGateway implements SmsGateway
{
    public function send(string $phone, string $message): void
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        Log::info('SMS gateway is not configured; message logged only.', [
            'recipient_suffix' => substr($digits, -4),
            'message' => $message,
        ]);
    }
}
