<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\Fault;
use Illuminate\Notifications\Notification;

class CommentAdded extends Notification
{
    public function __construct(public Comment $comment) {}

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
        $commentable = $this->comment->commentable;
        $isFault = $commentable instanceof Fault;

        return [
            'comment_id' => $this->comment->id,
            'key' => $isFault ? 'messages.notification.fault_comment' : 'messages.notification.maintenance_comment',
            'params' => [
                'user' => $this->comment->user->name,
                'device' => $commentable->device->name,
            ],
            'url' => route($isFault ? 'faults.show' : 'maintenances.show', $commentable, false),
        ];
    }
}
