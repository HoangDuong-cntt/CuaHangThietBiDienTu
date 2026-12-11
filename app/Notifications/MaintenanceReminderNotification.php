<?php

namespace App\Notifications;

use App\Models\MaintenanceReminderPolicy;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class MaintenanceReminderNotification extends Notification
{
    public function __construct(
        public readonly string $reminderType,
        public readonly string $deviceName,
        public readonly string $dueDate,
    ) {
        if (! array_key_exists($reminderType, MaintenanceReminderPolicy::TYPES)) {
            throw new InvalidArgumentException('Unsupported maintenance reminder type.');
        }
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        if (! $notifiable instanceof User) {
            throw new InvalidArgumentException('Maintenance reminders can only be sent to users.');
        }

        $preferences = $notifiable->maintenanceNotificationPreference;
        if (! ($preferences?->reminders_enabled ?? true)) {
            return [];
        }

        $channels = [];

        if ($preferences?->email_enabled ?? true) {
            $channels[] = 'mail';
        }

        if ($preferences?->in_app_enabled ?? true) {
            $channels[] = 'database';
        }

        if ($preferences?->sms_enabled ?? false) {
            if (blank($notifiable->phone)) {
                Log::warning('SMS reminders are enabled for a user without a phone number.', [
                    'user_id' => $notifiable->id,
                ]);
            } else {
                $channels[] = SmsChannel::class;
            }
        }

        return $channels;
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        if (! $notifiable instanceof User) {
            throw new InvalidArgumentException('Maintenance reminders can only be sent to users.');
        }

        return (new MailMessage)
            ->subject('Nhắc lịch bảo trì thiết bị')
            ->greeting('Xin chào '.$notifiable->name)
            ->line($this->message())
            ->action('Đặt lịch dịch vụ', route('service-requests.create'))
            ->line('Bạn có thể thay đổi các kênh nhận nhắc lịch trong phần cài đặt thông báo.')
            ->salutation("Trân trọng,\n".config('app.name'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Nhắc lịch bảo trì thiết bị',
            'message' => $this->message(),
            'reminder_type' => $this->reminderType,
            'device_name' => $this->deviceName,
            'due_date' => $this->dueDate,
            'url' => route('service-requests.create'),
        ];
    }

    public function toSms(User $notifiable): string
    {
        return $this->message().' Đặt lịch tại '.route('service-requests.create');
    }

    private function message(): string
    {
        $label = MaintenanceReminderPolicy::TYPES[$this->reminderType];

        return "{$label}: {$this->deviceName}, hạn {$this->dueDate}.";
    }
}
