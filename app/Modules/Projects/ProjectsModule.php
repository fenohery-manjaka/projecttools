<?php

namespace App\Modules\Projects;

use App\Models\User;
use App\Modules\Core\Agenda\AgendaItem;
use App\Modules\Core\Agenda\AgendaItemType;
use App\Modules\Core\Module;
use App\Modules\Core\Navigation\NavigationGroup;
use App\Modules\Core\Navigation\NavigationItem;
use App\Modules\Projects\Enums\LeaveRequestStatus;
use App\Modules\Projects\Models\LeaveRequest;
use App\Modules\Projects\Models\Milestone;
use App\Modules\Projects\Models\Project;
use Carbon\CarbonImmutable;

/**
 * Reference module: copy its structure when building a new one (docs/architecture.md).
 */
class ProjectsModule extends Module
{
    public function key(): string
    {
        return 'projects';
    }

    public function name(): string
    {
        return 'Projets';
    }

    public function description(): string
    {
        return 'Projets, responsables et membres.';
    }

    public function isRequired(): bool
    {
        return true;
    }

    public function permissions(): array
    {
        return [
            'projects.view' => 'Voir les projets dont on est membre',
            'projects.view-all' => 'Voir tous les projets',
            'projects.create' => 'Créer un projet',
            'projects.update' => 'Modifier un projet',
            'projects.delete' => 'Supprimer un projet',
            'projects.manage-members' => 'Gérer les membres d’un projet',
            'projects.review-leave' => 'Valider les demandes de congé',
        ];
    }

    public function navigation(): array
    {
        return [
            new NavigationItem(
                title: 'Projets',
                route: 'projects.index',
                icon: 'Folder',
                group: NavigationGroup::Work,
                ability: 'viewAny',
                abilityArguments: [Project::class],
                order: 20,
            ),
        ];
    }

    /**
     * @return list<AgendaItem>
     */
    public function agenda(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $milestones = Milestone::query()
            ->whereNull('reached_at')
            ->whereDate('due_on', '>=', $from)
            ->whereDate('due_on', '<=', $to)
            ->whereHas('project', fn ($query) => $query->visibleTo($user)->whereNull('archived_at'))
            ->with('project:id,name,color')
            ->get()
            ->map(fn (Milestone $milestone): AgendaItem => new AgendaItem(
                $milestone->due_on->toDateString(), null, AgendaItemType::Milestone,
                $milestone->name, route('projects.show', $milestone->project),
                $milestone->project->color, $milestone->is_overdue, false,
                $milestone->project->name,
            ));

        $projectEnds = Project::query()
            ->visibleTo($user)
            ->whereNull('archived_at')
            ->whereDate('ends_on', '>=', $from)
            ->whereDate('ends_on', '<=', $to)
            ->get()
            ->map(fn (Project $project): AgendaItem => new AgendaItem(
                $project->ends_on->toDateString(), null, AgendaItemType::ProjectEnd,
                $project->name, route('projects.show', $project), $project->color,
                false, false, $project->name,
            ));

        $reviewsLeave = $user->can('reviewAny', LeaveRequest::class);
        $leaveRequests = LeaveRequest::query()
            ->whereIn('status', [LeaveRequestStatus::Pending, LeaveRequestStatus::Approved])
            ->whereDate('starts_on', '<=', $to->toDateString())
            ->whereDate('ends_on', '>=', $from->toDateString())
            ->whereHas('project', fn ($query) => $query
                ->whereNull('archived_at')
                ->when(
                    $reviewsLeave,
                    fn ($query) => $query->visibleTo($user),
                    fn ($query) => $query->where(fn ($team) => $team
                        ->where('owner_id', $user->id)
                        ->orWhereHas('members', fn ($members) => $members->whereKey($user->id))),
                ))
            ->with(['project:id,name,color', 'user:id,name'])
            ->orderBy('starts_on')
            ->orderBy('id')
            ->get()
            ->flatMap(function (LeaveRequest $leaveRequest) use ($from, $to): array {
                $leaveStart = CarbonImmutable::parse($leaveRequest->starts_on->toDateString());
                $leaveEnd = CarbonImmutable::parse($leaveRequest->ends_on->toDateString());
                $start = $leaveStart->greaterThan($from) ? $leaveStart : $from;
                $end = $leaveEnd->lessThan($to) ? $leaveEnd : $to;
                $items = [];

                for ($date = $start; $date->lte($end); $date = $date->addDay()) {
                    $items[] = new AgendaItem(
                        $date->toDateString(), null, AgendaItemType::Leave,
                        'Congé · '.$leaveRequest->user->name,
                        route('projects.show', $leaveRequest->project),
                        $leaveRequest->project->color, false, false,
                        $leaveRequest->project->name,
                        leaveRequestId: $leaveRequest->id,
                        status: $leaveRequest->status->value,
                        userName: $leaveRequest->user->name,
                    );
                }

                return $items;
            });

        return array_values($milestones->concat($projectEnds)->concat($leaveRequests)->all());
    }
}
