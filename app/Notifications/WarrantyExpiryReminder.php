<?php

namespace App\Notifications;

use App\Models\Device;
use Illuminate\Notifications\Notification;

class WarrantyExpiryReminder extends Notification
{
    public function __construct(public Device $device) {}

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
            'device_id' => $this->device->id,
            'key' => 'messages.notification.warranty_expiry',
            'params' => [
                'device' => $this->device->name,
                'date' => $this->device->warranty_expires_on->toDateString(),
            ],
            'url' => route('devices.show', $this->device, false),
        ];
    }
}
