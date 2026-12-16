<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Agenda\AgendaItem;
use App\Modules\Core\Http\Requests\CalendarRequest;
use App\Modules\Core\ModuleRegistry;
use App\Modules\Projects\Enums\LeaveRequestStatus;
use App\Modules\Projects\Models\LeaveRequest;
use App\Modules\Projects\Models\Project;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(CalendarRequest $request, ModuleRegistry $modules): Response
    {
        /** @var User $user */
        $user = $request->user();
        $month = $request->month();
        $monthStart = CarbonImmutable::today()
            ->setDate((int) substr($month, 0, 4), (int) substr($month, 5, 2), 1)
            ->startOfMonth();
        CarbonImmutable::setLocale('fr');
        $gridStart = $monthStart->startOfWeek(CarbonInterface::MONDAY);
        $gridEnd = $monthStart->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);
        $agenda = $modules->agendaFor($user, $gridStart, $gridEnd);
        $days = [];

        for ($date = $gridStart; $date->lte($gridEnd); $date = $date->addDay()) {
            $dateString = $date->toDateString();
            $dayItems = $agenda->where('date', $dateString)->values();

            $days[] = [
                'date' => $dateString,
                'is_current_month' => $date->format('Y-m') === $month,
                'is_today' => $date->isToday(),
                'is_busy' => $dayItems->where('isDone', false)->count() >= 4,
                'items' => $dayItems->take(3)->map($this->serializeAgendaItem(...))->values()->all(),
                'all_items' => $dayItems->map($this->serializeAgendaItem(...))->values()->all(),
            ];
        }

        $today = CarbonImmutable::today();
        $upcoming = $modules->agendaFor($user, $today, $today->addDays(14));
        $late = $agenda->filter(fn ($item): bool => $item->isLate)->sortBy('date')->values();
        $leaveProjects = Project::query()
            ->whereNull('archived_at')
            ->where(fn ($team) => $team
                ->where('owner_id', $user->id)
                ->orWhereHas('members', fn ($members) => $members->whereKey($user->id)))
            ->orderBy('name')
            ->get(['id', 'name']);
        $leaveProjectIds = $leaveProjects->modelKeys();
        $canReviewAllLeaves = $user->is_super_admin || $user->checkPermissionTo('projects.review-leave');
        $upcomingEnd = $today->addDays(14);
        $leaveDetailsStart = $gridStart->lessThan($today) ? $gridStart : $today;
        $leaveDetailsEnd = $gridEnd->greaterThan($upcomingEnd) ? $gridEnd : $upcomingEnd;
        $leaveRequestModels = LeaveRequest::query()
            ->when(
                $canReviewAllLeaves,
                fn ($query) => $query->whereHas('project', fn ($project) => $project->whereNull('archived_at')),
                fn ($query) => $query->whereIn('project_id', $leaveProjectIds),
            )
            ->whereIn('status', array_column(LeaveRequestStatus::cases(), 'value'))
            ->whereDate('starts_on', '<=', $leaveDetailsEnd->toDateString())
            ->whereDate('ends_on', '>=', $leaveDetailsStart->toDateString())
            ->with(['project:id,name', 'user:id,name'])
            ->orderBy('starts_on')
            ->orderBy('id')
            ->get();
        $annualLeaveBalances = $this->annualLeaveBalances($leaveRequestModels, $user);
        $leaveRequests = $leaveRequestModels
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
                'annual_balance' => $leaveRequest->user_id === $user->id
                    ? ($annualLeaveBalances[$leaveRequest->starts_on->year] ?? null)
                    : null,
                'can_edit' => $user->can('update', $leaveRequest),
                'can_review' => $leaveRequest->user_id !== $user->id
                    && $leaveRequest->status === LeaveRequestStatus::Pending
                    && $user->can('review', $leaveRequest),
            ])
            ->values();

        return Inertia::render('calendar/Index', [
            'month' => $month,
            'month_label' => $monthStart->translatedFormat('F Y'),
            'days' => $days,
            'late' => $late->map($this->serializeAgendaItem(...))->values()->all(),
            'upcoming' => $upcoming->map($this->serializeAgendaItem(...))->values()->all(),
            'leaveProjects' => $leaveProjects->map(fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
            ])->values()->all(),
            'leaveRequests' => $leaveRequests->all(),
        ]);
    }

    /**
     * @param  Collection<int, LeaveRequest>  $leaveRequests
     * @return array<int, array{year: int, allowance: int, approved_days: int, remaining_days: int}>
     */
    private function annualLeaveBalances(Collection $leaveRequests, User $user): array
    {
        $years = $leaveRequests
            ->where('user_id', $user->id)
            ->map(fn (LeaveRequest $leaveRequest): int => $leaveRequest->starts_on->year)
            ->unique()
            ->values();

        if ($years->isEmpty()) {
            return [];
        }

        $firstYear = $years->min();
        $lastYear = $years->max();
        $rangeStart = CarbonImmutable::create($firstYear, 1, 1)->startOfDay();
        $rangeEnd = CarbonImmutable::create($lastYear, 12, 31)->endOfDay();
        $approvedLeaves = LeaveRequest::query()
            ->where('user_id', $user->id)
            ->where('status', LeaveRequestStatus::Approved->value)
            ->whereDate('starts_on', '<=', $rangeEnd->toDateString())
            ->whereDate('ends_on', '>=', $rangeStart->toDateString())
            ->get(['starts_on', 'ends_on']);
        $balances = [];

        foreach ($years as $year) {
            $yearStart = CarbonImmutable::create($year, 1, 1)->startOfDay();
            $yearEnd = CarbonImmutable::create($year, 12, 31)->startOfDay();
            $coveredDays = [];

            foreach ($approvedLeaves as $approvedLeave) {
                $leaveStart = CarbonImmutable::parse($approvedLeave->starts_on->toDateString());
                $leaveEnd = CarbonImmutable::parse($approvedLeave->ends_on->toDateString());
                $day = $leaveStart->greaterThan($yearStart) ? $leaveStart : $yearStart;
                $end = $leaveEnd->lessThan($yearEnd) ? $leaveEnd : $yearEnd;

                for (; $day->lte($end); $day = $day->addDay()) {
                    $coveredDays[$day->toDateString()] = true;
                }
            }

            $approvedDays = count($coveredDays);
            $balances[$year] = [
                'year' => $year,
                'allowance' => LeaveRequest::ANNUAL_ALLOWANCE_DAYS,
                'approved_days' => $approvedDays,
                'remaining_days' => max(0, LeaveRequest::ANNUAL_ALLOWANCE_DAYS - $approvedDays),
            ];
        }

        return $balances;
    }

    /** @return array<string, mixed> */
    private function serializeAgendaItem(AgendaItem $item): array
    {
        return [
            'date' => $item->date,
            'time' => $item->time,
            'type' => $item->type->value,
            'label' => $item->label,
            'url' => $item->url,
            'color' => $item->color,
            'is_late' => $item->isLate,
            'is_done' => $item->isDone,
            'project_name' => $item->projectName,
            'task_id' => $item->taskId,
            'can_schedule' => $item->canSchedule,
            'leave_request_id' => $item->leaveRequestId,
            'status' => $item->status,
            'user_name' => $item->userName,
        ];
    }
}
