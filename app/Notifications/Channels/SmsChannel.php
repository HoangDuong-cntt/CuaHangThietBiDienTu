<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Notifications\MaintenanceReminderNotification;
use App\Services\SmsGateway;
use Illuminate\Notifications\Notification;
use InvalidArgumentException;
use LogicException;

class SmsChannel
{
    public function __construct(private SmsGateway $gateway) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! $notification instanceof MaintenanceReminderNotification) {
            throw new InvalidArgumentException('SMS channel only supports maintenance reminders for users.');
        }

        $phone = $notifiable->routeNotificationFor('sms', $notification);
        if (! is_string($phone) || trim($phone) === '') {
            throw new LogicException('A phone number is required to send an SMS reminder.');
        }

        $this->gateway->send($phone, $notification->toSms($notifiable));
    }
}
