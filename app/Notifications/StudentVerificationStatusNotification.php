<?php

namespace App\Notifications;

use App\Models\StudentVerification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StudentVerificationStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public StudentVerification $verification,
        public string $headline,
        public string $body
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'student_verification',
            'verification_id' => $this->verification->id,
            'status' => $this->verification->status,
            'title' => $this->headline,
            'message' => $this->body,
            'url' => route('student-deals.index').'#edu-vouchers',
        ];
    }
}
