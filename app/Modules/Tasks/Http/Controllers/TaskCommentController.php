<?php

namespace App\Modules\Tasks\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Actions\DeleteComment;
use App\Modules\Core\Actions\PostComment;
use App\Modules\Core\Models\Comment;
use App\Modules\Tasks\Http\Requests\StoreTaskCommentRequest;
use App\Modules\Tasks\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TaskCommentController extends Controller
{
    public function store(StoreTaskCommentRequest $request, Task $task, PostComment $postComment): RedirectResponse
    {
        $allowedUserIds = $task->project === null
            ? []
            : $task->project->members()
                ->whereNull('deactivated_at')
                ->pluck('users.id')
                ->push($task->project->owner_id)
                ->map(fn (mixed $id): int => (int) $id)
                ->values()
                ->all();

        $allowedUserIds = array_values($allowedUserIds);

        $postComment->handle(
            $task,
            $request->user(),
            $request->validated('body'),
            $request->validated('mentioned_user_ids', []),
            $allowedUserIds,
        );

        return back();
    }

    public function destroy(Request $request, Task $task, Comment $comment, DeleteComment $deleteComment): RedirectResponse
    {
        $deleteComment->handle($comment, $request->user(), fn (): bool => $request->user()->can('update', $task));

        return back();
    }
}
