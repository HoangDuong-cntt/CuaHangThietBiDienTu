<?php

namespace App\Services;

interface SmsGateway
{
    public function send(string $phone, string $message): void;
}
