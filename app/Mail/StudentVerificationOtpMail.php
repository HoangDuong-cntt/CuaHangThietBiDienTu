<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentVerificationOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $otpCode,
        public string $schoolName,
        public string $studentName,
        public int $expiresMinutes = 15
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[D&D Store] Mã xác minh D&D Student (HSSV): {$this->otpCode}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.student-verification-otp',
        );
    }
}
