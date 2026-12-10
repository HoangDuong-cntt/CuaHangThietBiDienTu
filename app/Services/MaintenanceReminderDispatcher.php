<?php

namespace App\Services;

use App\Models\Device;
use App\Models\MaintenanceReminder;
use App\Models\MaintenanceReminderPolicy;
use App\Models\User;
use App\Notifications\MaintenanceReminderNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MaintenanceReminderDispatcher
{
    /**
     * @return array{evaluated: int, sent: int, skipped: int}
     */
    public function dispatchDueReminders(): array
    {
        $summary = ['evaluated' => 0, 'sent' => 0, 'skipped' => 0];

        MaintenanceReminderPolicy::query()
            ->where('is_enabled', true)
            ->orderBy('id')
            ->chunkById(100, function ($policies) use (&$summary): void {
                foreach ($policies as $policy) {
                    $this->dispatchForPolicy($policy, $summary);
                }
            });

        return $summary;
    }

    /**
     * @param  array{evaluated: int, sent: int, skipped: int}  $summary
     */
    private function dispatchForPolicy(MaintenanceReminderPolicy $policy, array &$summary): void
    {
        $historyType = match ($policy->reminder_type) {
            'cleaning' => 'cleaning',
            'battery_performance' => 'maintenance',
            default => null,
        };
        $latestHistoryAttribute = 'latest_maintenance_service_at';

        $devices = Device::query()
            ->whereNotNull('user_id')
            ->whereHas('variant.product', function (Builder $query) use ($policy): void {
                $query->where('category_id', $policy->category_id);
            })
            ->with(['user.maintenanceNotificationPreference', 'variant.product']);

        if ($historyType !== null) {
            $devices->withMax([
                'serviceHistories as '.$latestHistoryAttribute => function (Builder $query) use ($historyType): void {
                    $query->where('service_type', $historyType);
                },
            ], 'serviced_at');
        }

        $devices->orderBy('id')->chunkById(100, function ($deviceBatch) use (
            $policy,
            $historyType,
            $latestHistoryAttribute,
            &$summary,
        ): void {
            foreach ($deviceBatch as $device) {
                $summary['evaluated']++;
                $dueDate = $this->dueDate($policy, $device, $historyType, $latestHistoryAttribute);

                if ($dueDate === null) {
                    $summary['skipped']++;

                    continue;
                }

                $user = $device->user;
                if (! $user instanceof User) {
                    $summary['skipped']++;

                    continue;
                }

                $notification = new MaintenanceReminderNotification(
                    $policy->reminder_type,
                    $device->variant->product->name,
                    $dueDate->format('d/m/Y'),
                );
                $channels = $notification->via($user);

                if ($channels === []) {
                    $summary['skipped']++;

                    continue;
                }

                $now = now();
                $inserted = DB::table('maintenance_reminders')->insertOrIgnore([
                    'maintenance_reminder_policy_id' => $policy->id,
                    'device_id' => $device->id,
                    'due_date' => $dueDate->toDateString(),
                    'status' => 'processing',
                    'channels' => json_encode($channels, JSON_THROW_ON_ERROR),
                    'claimed_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if ($inserted === 0) {
                    $summary['skipped']++;

                    continue;
                }

                $reminder = MaintenanceReminder::query()
                    ->where('maintenance_reminder_policy_id', $policy->id)
                    ->where('device_id', $device->id)
                    ->whereDate('due_date', $dueDate->toDateString())
                    ->firstOrFail();

                try {
                    $user->notify($notification);
                } catch (Throwable $exception) {
                    $reminder->update([
                        'status' => 'failed',
                        'error_message' => 'Delivery failed; see application log.',
                    ]);
                    Log::error('Maintenance reminder delivery failed.', [
                        'maintenance_reminder_id' => $reminder->id,
                        'exception' => $exception,
                    ]);

                    throw $exception;
                }

                $reminder->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
                $summary['sent']++;
            }
        });
    }

    private function dueDate(
        MaintenanceReminderPolicy $policy,
        Device $device,
        ?string $historyType,
        string $latestHistoryAttribute,
    ): ?CarbonImmutable {
        $today = CarbonImmutable::today(config('app.timezone'));

        if ($policy->reminder_type === 'warranty_expiry') {
            $dueDate = CarbonImmutable::parse($device->warranty_expires_at->toDateString(), config('app.timezone'));

            return $dueDate->lessThan($today) || $dueDate->greaterThan($today->addDays($policy->lead_days))
                ? null
                : $dueDate;
        }

        if ($historyType === null || $policy->interval_months === null) {
            return null;
        }

        $latestHistoryDate = $device->getAttribute($latestHistoryAttribute);
        $anchorDate = $latestHistoryDate
            ? CarbonImmutable::parse($latestHistoryDate, config('app.timezone'))
            : CarbonImmutable::parse($device->warranty_started_at->toDateString(), config('app.timezone'));
        $dueDate = $anchorDate->addMonthsNoOverflow($policy->interval_months);

        return $dueDate->subDays($policy->lead_days)->greaterThan($today)
            ? null
            : $dueDate;
    }
}
