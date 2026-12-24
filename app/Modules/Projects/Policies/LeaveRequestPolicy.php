<?php

namespace App\Modules\Projects\Policies;

use App\Models\User;
use App\Modules\Projects\Enums\LeaveRequestStatus;
use App\Modules\Projects\Models\LeaveRequest;
use App\Modules\Projects\Models\Project;

class LeaveRequestPolicy
{
    public function create(User $user, Project $project): bool
    {
        return $project->archived_at === null
            && ($user->is_super_admin || $user->checkPermissionTo('projects.view'))
            && $project->hasMember($user);
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        return $leaveRequest->project->hasMember($user);
    }

    public function update(User $user, LeaveRequest $leaveRequest): bool
    {
        return $leaveRequest->user_id === $user->id
            && $leaveRequest->status === LeaveRequestStatus::Pending
            && $leaveRequest->project->archived_at === null
            && $leaveRequest->project->hasMember($user)
            && ($user->is_super_admin || $user->checkPermissionTo('projects.view'));
    }

    public function delete(User $user, LeaveRequest $leaveRequest): bool
    {
        return $leaveRequest->user_id === $user->id
            && $leaveRequest->status === LeaveRequestStatus::Pending
            && $leaveRequest->project->hasMember($user);
    }

    public function review(User $user, LeaveRequest $leaveRequest): bool
    {
        return $leaveRequest->user_id !== $user->id
            && $leaveRequest->status === LeaveRequestStatus::Pending
            && $leaveRequest->project->archived_at === null
            && ($user->is_super_admin || $user->checkPermissionTo('projects.review-leave'));
    }
}
