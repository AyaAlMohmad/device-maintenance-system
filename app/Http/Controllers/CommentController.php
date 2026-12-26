<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Fault;
use App\Models\Maintenance;
use App\Notifications\EventNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function __construct(private EventNotifier $notifier) {}

    public function storeForFault(StoreCommentRequest $request, Fault $fault): RedirectResponse
    {
        $this->add($request, $fault);

        return redirect()->route('faults.show', $fault)->with('success', __('messages.comment.created'));
    }

    public function storeForMaintenance(StoreCommentRequest $request, Maintenance $maintenance): RedirectResponse
    {
        $this->add($request, $maintenance);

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
     * Save the comment and tell the people concerned by the record.
     */
    private function add(StoreCommentRequest $request, Fault|Maintenance $commentable): void
    {
        $comment = $commentable->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $this->notifier->commented($comment, $commentable, $request->user());
    }
}
