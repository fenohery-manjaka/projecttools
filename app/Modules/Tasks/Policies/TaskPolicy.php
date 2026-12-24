<?php

namespace App\Modules\Tasks\Policies;

use App\Models\User;
use App\Modules\Core\Models\Comment;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;

/**
 * Check 3 (role permission) then check 4 (the task's project is visible). The super admin never reaches this class.
 */
class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('tasks.view');
    }

    public function view(User $user, Task $task): bool
    {
        if ($task->project === null) {
            return $this->ownsPersonalTask($user, $task);
        }

        return $user->checkPermissionTo('tasks.view') && $user->can('view', $task->project);
    }

    /**
     * Everyone may write a personal task, without a project. A task in a project goes through create().
     */
    public function createAny(User $user): bool
    {
        return true;
    }

    public function create(User $user, Project $project): bool
    {
        return $project->archived_at === null
            && $user->checkPermissionTo('tasks.create')
            && $user->can('view', $project);
    }

    public function update(User $user, Task $task): bool
    {
        if ($task->project === null) {
            return $this->ownsPersonalTask($user, $task);
        }

        return $task->project->archived_at === null
            && $user->checkPermissionTo('tasks.update')
            && $user->can('view', $task->project);
    }

    public function delete(User $user, Task $task): bool
    {
        if ($task->project === null) {
            return $this->ownsPersonalTask($user, $task);
        }

        return $task->project->archived_at === null
            && $user->checkPermissionTo('tasks.delete')
            && $user->can('view', $task->project);
    }

    public function comment(User $user, Task $task): bool
    {
        if ($task->project === null) {
            return $this->ownsPersonalTask($user, $task);
        }

        return $user->checkPermissionTo('tasks.comment') && $user->can('view', $task->project);
    }

    public function deleteComment(User $user, Task $task, Comment $comment): bool
    {
        if ($task->project === null) {
            return $comment->user_id === $user->id || $this->ownsPersonalTask($user, $task);
        }

        return $comment->user_id === $user->id
            || ($user->checkPermissionTo('tasks.update') && $user->can('view', $task->project));
    }

    private function ownsPersonalTask(User $user, Task $task): bool
    {
        return $task->project_id === null
            && ($task->created_by === $user->id || $task->assignees()->whereKey($user->id)->exists());
    }
}
