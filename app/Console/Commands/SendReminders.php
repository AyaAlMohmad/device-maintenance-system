<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\Device;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\DeviceReplacementReminder;
use App\Notifications\EventNotifier;
use App\Notifications\MaintenanceReminder;
use App\Notifications\WarrantyExpiryReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Notification;

#[Signature('app:send-reminders {--days=7 : Days ahead to look for upcoming maintenance and calibration} {--replacement-days=90 : Days ahead to look for devices reaching the end of their expected life} {--warranty-days=30 : Days ahead to look for warranties running out}')]
#[Description('Notify users of upcoming or overdue maintenance and calibration, of devices nearing the end of their expected life and of warranties about to expire')]
class SendReminders extends Command
{
    /**
     * Do not repeat the same reminder to the same user within this many days.
     */
    private const REPEAT_AFTER_DAYS = 7;

    public function handle(): int
    {
        $sent = 0;
        $admins = User::withRole(UserRole::Admin)->get();

        Maintenance::with(['device.lab.supervisor', 'technician'])
            ->where(fn ($query) => $query->overdue()->orWhere(fn ($query) => $query->upcoming((int) $this->option('days'))))
            ->get()
            ->each(function (Maintenance $maintenance) use ($admins, &$sent): void {
                $recipients = EventNotifier::eligible($admins->concat([$maintenance->technician, $maintenance->device->lab->supervisor]), $maintenance);

                $sent += $this->notify($recipients, new MaintenanceReminder($maintenance), 'maintenance_id', $maintenance->id);
            });

        Device::with('lab.supervisor')
            ->nearingEndOfLife((int) $this->option('replacement-days'))
            ->get()
            ->each(function (Device $device) use ($admins, &$sent): void {
                $recipients = EventNotifier::eligible($admins->concat([$device->lab->supervisor]), $device);

                $sent += $this->notify($recipients, new DeviceReplacementReminder($device), 'device_id', $device->id);
            });

        Device::with('lab.supervisor')
            ->whereDate('warranty_expires_on', '>=', today())
            ->whereDate('warranty_expires_on', '<=', today()->addDays((int) $this->option('warranty-days')))
            ->get()
            ->each(function (Device $device) use ($admins, &$sent): void {
                $recipients = EventNotifier::eligible($admins->concat([$device->lab->supervisor]), $device);

                $sent += $this->notify($recipients, new WarrantyExpiryReminder($device), 'device_id', $device->id);
            });

        $this->info("Sent {$sent} reminders.");

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, User>|\Illuminate\Support\Collection<int, User>  $recipients
     */
    private function notify(iterable $recipients, Notification $notification, string $key, int $id): int
    {
        $sent = 0;

        foreach ($recipients as $user) {
            $alreadyNotified = $user->notifications()
                ->where('type', $notification::class)
                ->where("data->{$key}", $id)
                ->where('created_at', '>=', now()->subDays(self::REPEAT_AFTER_DAYS))
                ->exists();

            if (! $alreadyNotified) {
                $user->notify($notification);
                $sent++;
            }
        }

        return $sent;
    }
}
