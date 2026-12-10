<?php

namespace App\Console\Commands;

use App\Services\MaintenanceReminderDispatcher;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('maintenance-reminders:dispatch')]
#[Description('Gửi các nhắc lịch bảo trì đến hạn theo cấu hình')]
class DispatchMaintenanceReminders extends Command
{
    public function handle(MaintenanceReminderDispatcher $dispatcher): int
    {
        $summary = $dispatcher->dispatchDueReminders();

        $this->info(sprintf(
            'Đã kiểm tra %d thiết bị, gửi %d nhắc lịch, bỏ qua %d.',
            $summary['evaluated'],
            $summary['sent'],
            $summary['skipped'],
        ));

        return self::SUCCESS;
    }
}
