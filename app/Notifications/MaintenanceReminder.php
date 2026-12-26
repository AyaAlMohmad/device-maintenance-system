<?php

namespace App\Notifications;

use App\Models\Maintenance;
use Illuminate\Notifications\Notification;

class MaintenanceReminder extends Notification
{
    public function __construct(public Maintenance $maintenance) {}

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
        $overdue = $this->maintenance->isOverdue();

        return [
            'maintenance_id' => $this->maintenance->id,
            'device_id' => $this->maintenance->device_id,
            'key' => $overdue ? 'messages.notification.maintenance_overdue' : 'messages.notification.maintenance_upcoming',
            'params' => [
                'type' => $this->maintenance->type->value,
                'device' => $this->maintenance->device->name,
                'date' => $this->maintenance->scheduled_date->toDateString(),
            ],
            'url' => route('maintenances.show', $this->maintenance, false),
        ];
    }
}
