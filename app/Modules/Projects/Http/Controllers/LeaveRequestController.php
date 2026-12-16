<?php

namespace App\Modules\Projects\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Actions\RecordActivity;
use App\Modules\Projects\Enums\LeaveRequestStatus;
use App\Modules\Projects\Http\Requests\ReviewLeaveRequestRequest;
use App\Modules\Projects\Http\Requests\StoreLeaveRequestRequest;
use App\Modules\Projects\Http\Requests\UpdateLeaveRequestRequest;
use App\Modules\Projects\Models\LeaveRequest;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Support\LeaveBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LeaveRequestController extends Controller
{
    public function store(StoreLeaveRequestRequest $request, Project $project, RecordActivity $recordActivity): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $leaveRequest = $project->leaveRequests()->create([
            ...$request->validated(),
            'user_id' => $user->id,
            'status' => LeaveRequestStatus::Pending,
        ]);

        $recordActivity->handle($user, "a demandé un congé pour « {$project->name} »", $leaveRequest);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Demande de congé envoyée.']);

        return back();
    }

    public function update(UpdateLeaveRequestRequest $request, LeaveRequest $leaveRequest, RecordActivity $recordActivity): RedirectResponse
    {
        $leaveRequest->update($request->validated());

        $recordActivity->handle($request->user(), "a modifié sa demande de congé pour « {$leaveRequest->project->name} »", $leaveRequest);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Demande de congé mise à jour.']);

        return back();
    }

    public function destroy(Request $request, LeaveRequest $leaveRequest, RecordActivity $recordActivity): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $user->id === $leaveRequest->user_id
                && $leaveRequest->status === LeaveRequestStatus::Pending
                && $leaveRequest->project->hasMember($user),
            403,
        );

        $projectName = $leaveRequest->project->name;
        $recordActivity->handle($user, "a annulé sa demande de congé pour « {$projectName} »", $leaveRequest);
        $leaveRequest->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Demande de congé annulée.']);

        return back();
    }

    public function review(ReviewLeaveRequestRequest $request, LeaveRequest $leaveRequest, RecordActivity $recordActivity, LeaveBalance $leaveBalance): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $status = LeaveRequestStatus::from($request->validated('status'));
        $leaveRequest->update([
            'status' => $status,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'review_note' => $request->validated('review_note'),
        ]);

        $verb = $status === LeaveRequestStatus::Approved ? 'validé' : 'refusé';
        $recordActivity->handle($user, "a {$verb} une demande de congé pour « {$leaveRequest->project->name} »", $leaveRequest);
        $message = 'Demande de congé refusée.';

        if ($status === LeaveRequestStatus::Approved) {
            $remainingDays = $leaveBalance->forYear($leaveRequest->user, $leaveRequest->starts_on->year)['remaining_days'];
            $message = sprintf(
                'Demande de congé validée. Il reste %d jour%s de congé à %s en %d.',
                $remainingDays,
                $remainingDays > 1 ? 's' : '',
                $leaveRequest->user->name,
                $leaveRequest->starts_on->year,
            );
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
