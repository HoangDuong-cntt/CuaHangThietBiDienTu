<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Models\MaintenanceReminderPolicy;
use App\Models\Order;
use App\Models\User;
use App\Notifications\MaintenanceReminderNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class VietnameseEmailsAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private const FORBIDDEN_ENGLISH_STRINGS = [
        'Hello!',
        'Regards,',
        'Verify Email Address',
        'Verify your email address',
        'Reset Password',
        'Reset your password',
        'All rights reserved.',
        "If you're having trouble clicking",
        'Please click the button below',
        'You are receiving this email because',
    ];

    public function test_verify_email_notification_is_fully_vietnamese(): void
    {
        $user = User::factory()->create(['name' => 'Trần Văn Minh']);
        $notification = new VerifyEmail;
        $mailMessage = $notification->toMail($user);
        $html = (string) $mailMessage->render();

        $this->assertStringContainsString('Xác thực địa chỉ email', $mailMessage->subject);
        $this->assertStringContainsString('Xin chào Trần Văn Minh', $html);
        $this->assertStringContainsString('Xác thực địa chỉ email', $html);
        $this->assertStringContainsString('Trân trọng,', $html);
        $this->assertStringContainsString('Bảo lưu mọi quyền.', $html);

        foreach (self::FORBIDDEN_ENGLISH_STRINGS as $english) {
            $this->assertStringNotContainsString($english, $html);
        }
    }

    public function test_reset_password_notification_is_fully_vietnamese(): void
    {
        $user = User::factory()->create(['name' => 'Lê Thị Hoa']);
        $notification = new ResetPassword('fake-reset-token-123');
        $mailMessage = $notification->toMail($user);
        $html = (string) $mailMessage->render();

        $this->assertStringContainsString('Yêu cầu đặt lại mật khẩu', $mailMessage->subject);
        $this->assertStringContainsString('Xin chào Lê Thị Hoa', $html);
        $this->assertStringContainsString('Đặt lại mật khẩu', $html);
        $this->assertStringContainsString('Trân trọng,', $html);
        $this->assertStringContainsString('Bảo lưu mọi quyền.', $html);

        foreach (self::FORBIDDEN_ENGLISH_STRINGS as $english) {
            $this->assertStringNotContainsString($english, $html);
        }
    }

    public function test_maintenance_reminder_email_is_fully_vietnamese(): void
    {
        $user = User::factory()->create(['name' => 'Phạm Quốc Bảo']);
        $notification = new MaintenanceReminderNotification(
            reminderType: (string) array_key_first(MaintenanceReminderPolicy::TYPES),
            deviceName: 'MacBook Pro M3',
            dueDate: '20/12/2026',
        );
        $mailMessage = $notification->toMail($user);
        $html = (string) $mailMessage->render();

        $this->assertStringContainsString('Xin chào Phạm Quốc Bảo', $html);
        $this->assertStringContainsString('Đặt lịch dịch vụ', $html);
        $this->assertStringContainsString('Trân trọng,', $html);
        $this->assertStringContainsString('Bảo lưu mọi quyền.', $html);

        foreach (self::FORBIDDEN_ENGLISH_STRINGS as $english) {
            $this->assertStringNotContainsString($english, $html);
        }
    }

    public function test_order_confirmation_mail_uses_vietnamese_pdf_filename(): void
    {
        $user = User::factory()->create();
        $order = Order::query()->create([
            'order_code' => 'ST261211TEST01',
            'user_id' => $user->id,
            'receiver_name' => 'Nguyễn Văn Khách',
            'receiver_phone' => '0901234567',
            'shipping_address' => '123 Nguyễn Huệ, TP. HCM',
            'shipping_method' => 'Giao hàng tiêu chuẩn',
            'subtotal' => 1000000,
            'discount_amount' => 0,
            'shipping_fee' => 30000,
            'total_amount' => 1030000,
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ]);

        $mail = new OrderConfirmationMail($order);
        $attachments = $mail->attachments();

        $this->assertCount(1, $attachments);
        $this->assertSame('hoa-don-ST261211TEST01.pdf', $attachments[0]->as);
    }

    public function test_carbon_relative_time_renders_in_vietnamese(): void
    {
        $text = Carbon::now()->subMinutes(5)->diffForHumans();

        $this->assertStringContainsString('trước', $text);
        $this->assertStringNotContainsString('ago', $text);
    }
}
