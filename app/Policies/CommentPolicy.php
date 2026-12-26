<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Fault;
use App\Models\Maintenance;
use App\Models\User;

class CommentPolicy
{
    public function create(User $user, Fault|Maintenance $commentable): bool
    {
        return $user->can('view', $commentable);
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $user->isAdmin()
            || ($comment->user_id === $user->id && $comment->commentable !== null && $user->can('view', $comment->commentable));
    }
}
