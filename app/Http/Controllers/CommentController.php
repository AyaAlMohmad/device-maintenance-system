<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Fault;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\CommentAdded;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;

class CommentController extends Controller
{
    public function storeForFault(StoreCommentRequest $request, Fault $fault): RedirectResponse
    {
        $this->add($request, $fault, [$fault->reporter, $fault->technician]);

        return redirect()->route('faults.show', $fault)->with('success', __('messages.comment.created'));
    }

    public function storeForMaintenance(StoreCommentRequest $request, Maintenance $maintenance): RedirectResponse
    {
        $this->add($request, $maintenance, [$maintenance->technician]);

        return redirect()->route('maintenances.show', $maintenance)->with('success', __('messages.comment.created'));
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $commentable = $comment->commentable;
        $comment->delete();

        return redirect()
            ->route($commentable instanceof Fault ? 'faults.show' : 'maintenances.show', $commentable)
            ->with('success', __('messages.comment.deleted'));
    }

    /**
     * Save the comment and notify the admins and the people involved, except its author.
     *
     * @param  list<User|null>  $involved
     */
    private function add(StoreCommentRequest $request, Fault|Maintenance $commentable, array $involved): Comment
    {
        $comment = $commentable->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $recipients = User::withRole(UserRole::Admin)->get()->concat($involved)->filter()
            ->unique('id')
            ->reject(fn (User $user): bool => $user->is($request->user()));

        Notification::send($recipients, new CommentAdded($comment->load(['user', 'commentable.device'])));

        return $comment;
    }
}
