<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Agenda\AgendaItemType;
use App\Modules\Core\ModuleRegistry;
use App\Modules\Projects\Enums\LeaveRequestStatus;
use App\Modules\Projects\Enums\ProjectStatusCategory;
use App\Modules\Projects\Models\LeaveRequest;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectStatus;
use App\Modules\Projects\Support\LeaveBalance;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Support\MyTasks;
use App\Modules\Tasks\Support\TaskFormOptions;
use App\Modules\Tasks\Support\TaskPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request, ModuleRegistry $registry, MyTasks $myTasks, TaskFormOptions $taskFormOptions, TaskPresenter $presenter, LeaveBalance $leaveBalance): Response
    {
        /** @var User $user */
        $user = $request->user();
        $today = CarbonImmutable::today();
        $attention = $registry->attentionFor($user);
        $agenda = $registry->agendaFor($user, $today, $today->addDays(14))
            ->reject(fn ($item): bool => $item->type === AgendaItemType::Leave)
            ->take(7)
            ->values();
        $myLeaveRequests = LeaveRequest::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                LeaveRequestStatus::Pending->value,
                LeaveRequestStatus::Approved->value,
                LeaveRequestStatus::Rejected->value,
            ])
            ->where(fn ($query) => $query
                ->where('status', LeaveRequestStatus::Pending->value)
                ->orWhereDate('ends_on', '>=', $today->toDateString()))
            ->orderBy('starts_on')
            ->orderBy('id')
            ->limit(6)
            ->get(['id', 'starts_on', 'ends_on', 'status', 'review_note'])
            ->map(fn (LeaveRequest $leaveRequest): array => [
                'id' => $leaveRequest->id,
                'startsOn' => $leaveRequest->starts_on->toDateString(),
                'endsOn' => $leaveRequest->ends_on->toDateString(),
                'status' => $leaveRequest->status->value,
                'reviewNote' => $leaveRequest->review_note,
            ])
            ->all();
        $pendingLeaveRequests = [];
        $pendingLeaveRequestsCount = 0;
        $canReviewAllLeaves = $user->is_super_admin || $user->checkPermissionTo('projects.review-leave');

        if ($canReviewAllLeaves) {
            $pendingLeaveQuery = LeaveRequest::query()
                ->where('user_id', '!=', $user->id)
                ->where('status', LeaveRequestStatus::Pending->value)
                ->whereHas('project', fn ($query) => $query
                    ->whereNull('archived_at')
                );

            $pendingLeaveRequestsCount = (clone $pendingLeaveQuery)->count();
            $pendingLeaveRequests = $pendingLeaveQuery
                ->with(['project:id,name', 'user:id,name'])
                ->orderBy('starts_on')
                ->orderBy('id')
                ->limit(6)
                ->get()
                ->map(fn (LeaveRequest $leaveRequest): array => [
                    'id' => $leaveRequest->id,
                    'project_id' => $leaveRequest->project_id,
                    'project_name' => $leaveRequest->project->name,
                    'user_name' => $leaveRequest->user->name,
                    'starts_on' => $leaveRequest->starts_on->toDateString(),
                    'ends_on' => $leaveRequest->ends_on->toDateString(),
                    'description' => $leaveRequest->description,
                    'status' => $leaveRequest->status->value,
                    'review_note' => $leaveRequest->review_note,
                    'annual_balance' => null,
                    'can_review' => true,
                ])
                ->all();
        }
        $activeStatusIds = ProjectStatus::query()
            ->select('id')
            ->where('category', ProjectStatusCategory::Active->value);

        return Inertia::render('Dashboard', [
            'today' => $today->toDateString(),
            'attention' => $attention->map(fn ($item): array => [
                'severity' => $item->severity->value,
                'kind' => $item->kind,
                'label' => $item->label,
                'detail' => $item->detail,
                'url' => $item->url,
                'projectName' => $item->projectName,
                'daysLate' => $item->daysLate,
                'assignees' => $item->assignees,
            ])->all(),
            'summary' => ['count' => $attention->count()],
            'myTasks' => $myTasks->open($user, 6)->map(fn (Task $task): array => $presenter->summary($task))->all(),
            'myLeaveRequests' => $myLeaveRequests,
            'leaveBalance' => $leaveBalance->forYear($user, $today->year),
            'pendingLeaveRequests' => $pendingLeaveRequests,
            'pendingLeaveRequestsCount' => $pendingLeaveRequestsCount,
            'agenda' => $agenda->map(fn ($item): array => [
                'date' => $item->date,
                'type' => $item->type->value,
                'label' => $item->label,
                'url' => $item->url,
                'projectName' => $item->projectName,
                'isLate' => $item->isLate,
                'isDone' => $item->isDone,
            ])->all(),
            'inProgressProjects' => Project::query()->visibleTo($user)->whereNull('archived_at')->whereIn('status_id', $activeStatusIds)->count(),
            'can' => [
                'createTask' => $user->is_super_admin || $user->checkPermissionTo('tasks.create'),
            ],
            'taskForm' => Inertia::optional(fn (): array => $taskFormOptions->for($user)),
        ]);
    }
}
