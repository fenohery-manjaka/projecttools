<?php

namespace App\Modules\Projects\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Actions\RecordActivity;
use App\Modules\Projects\Actions\CreateProject;
use App\Modules\Projects\Http\Requests\ProjectFilterRequest;
use App\Modules\Projects\Http\Requests\ProjectRequest;
use App\Modules\Projects\Models\Milestone;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectStatus;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Support\TaskFormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(ProjectFilterRequest $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $filter = $request->validated('status');
        $countRows = Project::query()
            ->visibleTo($user)
            ->selectRaw('status_id, (archived_at is not null) as is_archived, count(*) as total')
            ->groupBy('status_id', DB::raw('archived_at is not null'))
            ->get();
        $archivedCount = $countRows->where('is_archived', 1)->sum('total');
        $activeCounts = $countRows->where('is_archived', 0)->pluck('total', 'status_id');

        $projects = Project::query()
            ->visibleTo($user)
            ->when($filter === 'archived', fn ($query) => $query->whereNotNull('archived_at'))
            ->when($filter !== 'archived', fn ($query) => $query->whereNull('archived_at'))
            ->when($filter !== null && $filter !== 'archived', fn ($query) => $query->where('status_id', (int) $filter))
            ->with(['owner:id,name', 'status'])
            ->withCount('members')
            ->latest()
            ->orderByDesc('id')
            ->get();

        return Inertia::render('projects/Index', [
            'projects' => $projects->map(fn (Project $project): array => [
                ...$this->summary($project),
                'members_count' => $project->members_count,
                'archived_at' => $project->archived_at?->toIso8601String(),
            ]),
            'statuses' => ProjectStatus::query()->ordered()->get()->map(fn (ProjectStatus $status): array => [
                ...$status->toSummary(),
                'count' => (int) ($activeCounts[$status->id] ?? 0),
            ]),
            'counts' => [
                'all' => (int) $activeCounts->sum(),
                'archived' => (int) $archivedCount,
            ],
            'filter' => $filter === null || $filter === 'archived' ? $filter : (int) $filter,
            'can' => ['create' => $user->can('create', Project::class)],
            // Loaded when the "New project" dialog opens (docs/conventions.md, « Créer dans une modale »).
            'projectForm' => Inertia::optional(fn (): array => [
                ...$this->formOptions(),
                'defaults' => ['owner_id' => $user->id, 'color' => Project::COLORS[0], 'status_id' => ProjectStatus::default()->id],
            ]),
        ]);
    }

    public function store(ProjectRequest $request, CreateProject $createProject): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $project = $createProject->handle($user, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Projet créé.']);

        return to_route('projects.show', $project);
    }

    public function show(Request $request, Project $project, TaskFormOptions $taskFormOptions): Response
    {
        /** @var User $user */
        $user = $request->user();

        $project->load(['owner:id,name', 'status', 'milestones', 'members' => fn ($query) => $query->select('users.id', 'users.name', 'users.email')->orderBy('name')]);

        $canManageMembers = $user->can('manageMembers', $project);

        return Inertia::render('projects/Show', [
            'project' => [
                ...$this->summary($project),
                'archived_at' => $project->archived_at?->toIso8601String(),
                'objectives' => $project->objectives,
                'starts_on' => $project->starts_on?->toDateString(),
                'members' => $project->members->map(fn (User $member): array => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'is_owner' => $member->id === $project->owner_id,
                ]),
                'milestones' => $project->milestones->map(fn (Milestone $milestone): array => [
                    'id' => $milestone->id,
                    'name' => $milestone->name,
                    'due_on' => $milestone->due_on->toDateString(),
                    'reached' => $milestone->reached_at !== null,
                    'is_overdue' => $milestone->is_overdue,
                ]),
            ],
            'availableMembers' => $canManageMembers
                ? User::query()
                    ->whereNull('deactivated_at')
                    ->whereNotIn('id', $project->members->modelKeys())
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : [],
            'can' => [
                'update' => $user->can('update', $project),
                'archive' => $user->can('archive', $project),
                'delete' => $user->can('delete', $project),
                'manageMembers' => $canManageMembers,
                'createTask' => $user->can('create', [Task::class, $project]),
            ],
            'taskForm' => Inertia::optional(fn (): array => $taskFormOptions->for($user, $project)),
        ]);
    }

    public function edit(Project $project): Response
    {
        return Inertia::render('projects/Edit', [
            ...$this->formOptions(),
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
                'description' => $project->description,
                'objectives' => $project->objectives,
                'status_id' => $project->status_id,
                'owner_id' => $project->owner_id,
                'color' => $project->color,
                'starts_on' => $project->starts_on?->toDateString(),
                'ends_on' => $project->ends_on?->toDateString(),
            ],
        ]);
    }

    public function update(ProjectRequest $request, Project $project, RecordActivity $recordActivity): RedirectResponse
    {
        $project->update($request->validated());
        $project->members()->syncWithoutDetaching([$project->owner_id]);

        $recordActivity->handle($request->user(), "a modifié le projet « {$project->name} »", $project);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Projet enregistré.']);

        return to_route('projects.show', $project);
    }

    public function destroy(Request $request, Project $project, RecordActivity $recordActivity): RedirectResponse
    {
        $project->delete();

        $recordActivity->handle($request->user(), "a supprimé le projet « {$project->name} »");

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Projet supprimé.']);

        return to_route('projects.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Project $project): array
    {
        return [
            'id' => $project->id,
            'name' => $project->name,
            'description' => $project->description,
            'status' => $project->status->toSummary(),
            'color' => $project->color,
            'owner' => ['id' => $project->owner->id, 'name' => $project->owner->name],
            'ends_on' => $project->ends_on?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'statuses' => ProjectStatus::query()->ordered()->get(['id', 'name']),
            'colors' => Project::COLORS,
            'owners' => User::query()->whereNull('deactivated_at')->orderBy('name')->get(['id', 'name']),
        ];
    }
}
