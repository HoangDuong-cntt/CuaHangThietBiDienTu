<?php

namespace App\Console\Commands;

use App\Models\StudentVerification;
use App\Notifications\StudentVerificationStatusNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class MaintainStudentVerifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'students:maintain-verifications';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dọn mã OTP .edu quá hạn, hồ sơ pending bỏ dở và gửi nhắc gia hạn D&D Student sắp hết hạn.';

    public function handle(): int
    {
        if (! Schema::hasTable('student_verifications')) {
            $this->warn('Bảng student_verifications chưa tồn tại, bỏ qua.');

            return self::SUCCESS;
        }

        $now = now();

        // 1. Xóa hash OTP đã quá hạn hơn 24 giờ
        $clearedOtpCount = StudentVerification::query()
            ->whereNotNull('otp_code_hash')
            ->whereNotNull('otp_expires_at')
            ->where('otp_expires_at', '<', $now->copy()->subDay())
            ->update([
                'otp_code_hash' => null,
            ]);

        // 2. Xóa các bản ghi xác minh email .edu ở trạng thái pending bỏ dở hơn 7 ngày (không ảnh hưởng hồ sơ thẻ SV)
        $prunedPendingCount = StudentVerification::query()
            ->where('verification_method', StudentVerification::METHOD_EDU_EMAIL)
            ->where('status', StudentVerification::STATUS_PENDING)
            ->whereNull('card_image_path')
            ->where('created_at', '<', $now->copy()->subDays(7))
            ->delete();

        // 3. Gửi nhắc gia hạn trước 7 ngày cho sinh viên sắp hết hạn tư cách D&D Student
        $remindedCount = 0;
        $remindUntil = $now->copy()->addDays(7);

        StudentVerification::query()
            ->with('user')
            ->where('status', StudentVerification::STATUS_APPROVED)
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [$now, $remindUntil])
            ->chunkById(100, function ($verifications) use (&$remindedCount): void {
                foreach ($verifications as $verification) {
                    if (! $verification->user) {
                        continue;
                    }

                    $cacheKey = 'student_verification_expiry_reminded:'.$verification->id;
                    if (! Cache::add($cacheKey, 1, now()->addDays(10))) {
                        continue;
                    }

                    $expiresFormatted = $verification->expires_at->format('d/m/Y');
                    $verification->user->notify(new StudentVerificationStatusNotification(
                        verification: $verification,
                        headline: 'Tư cách D&D Student sắp hết hạn',
                        body: "Xác minh Học sinh – Sinh viên của bạn sẽ hết hiệu lực vào ngày {$expiresFormatted}. Vui lòng gia hạn sớm để tiếp tục nhận ưu đãi D&D Edu.",
                    ));
                    $remindedCount++;
                }
            });

        if ($clearedOtpCount > 0 || $prunedPendingCount > 0 || $remindedCount > 0) {
            Log::info('[students:maintain-verifications] Hoàn tất bảo trì hồ sơ HSSV.', [
                'cleared_otp' => $clearedOtpCount,
                'pruned_pending' => $prunedPendingCount,
                'reminded_expiring' => $remindedCount,
            ]);
        }

        $this->info("Đã dọn {$clearedOtpCount} OTP hết hạn, xóa {$prunedPendingCount} hồ sơ .edu bỏ dở và gửi {$remindedCount} nhắc gia hạn HSSV.");

        return self::SUCCESS;
    }
}
