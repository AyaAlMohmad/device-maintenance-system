<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Something somebody did, stored as a translation key so it reads in the viewer's language.
 */
class Activity extends Notification
{
    /**
     * @param  array<string, string>  $params
     * @param  array<string, int>  $references  Ids of the records concerned, such as `fault_id`.
     */
    public function __construct(public string $event, public array $params, public string $url, public array $references = []) {}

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
            ...$this->references,
            'key' => "messages.notification.{$this->event}",
            'params' => $this->params,
            'url' => $this->url,
        ];
    }
}
