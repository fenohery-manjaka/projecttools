<?php

namespace Tests\Feature\Modules\Tasks;

use App\Models\User;
use App\Modules\Core\Models\ActivityLog;
use App\Modules\Projects\Models\Milestone;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Enums\TaskStatusCategory;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Core\InteractsWithModules;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use InteractsWithModules, RefreshDatabase;

    private User $contributor;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->contributor = $this->userWithRole('Contributeur');
        $this->project = Project::factory()->withMember($this->contributor)->create();
    }

    public function test_creating_a_task_from_a_page_comes_back_to_it_and_logs_it(): void
    {
        $milestone = Milestone::factory()->for($this->project)->create();

        $this->actingAs($this->contributor)
            ->from(route('projects.show', $this->project))
            ->post(route('tasks.store'), $this->payload(['milestone_id' => $milestone->id, 'assignee_ids' => [$this->contributor->id]]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('projects.show', $this->project));

        $task = Task::query()->firstOrFail();
        $this->assertSame($this->contributor->id, $task->created_by);
        $this->assertSame([$this->contributor->id], $task->assignees()->pluck('users.id')->all());
        $this->assertSame($milestone->id, $task->milestone_id);
        $this->assertTrue(ActivityLog::query()->where('description', 'like', '%a créé la tâche%')->exists());
    }

    public function test_there_is_no_create_page_and_the_project_page_loads_the_dialog_options_on_demand(): void
    {
        $this->actingAs($this->contributor)->get('/tasks/create')->assertNotFound();

        $page = $this->actingAs($this->contributor)->get(route('projects.show', $this->project))->viewData('page');
        $this->assertTrue($page['props']['can']['createTask']);
        $this->assertArrayNotHasKey('taskForm', $page['props']);

        $this->actingAs($this->contributor)
            ->get(route('projects.show', $this->project), [
                'X-Inertia' => 'true',
                'X-Inertia-Version' => (string) $page['version'],
                'X-Inertia-Partial-Component' => 'projects/Show',
                'X-Inertia-Partial-Data' => 'taskForm',
            ])
            ->assertJsonPath('props.taskForm.defaults.project_id', $this->project->id)
            ->assertJsonCount(2, 'props.taskForm.projects.0.members')
            ->assertJsonCount(4, 'props.taskForm.statuses');
    }

    public function test_an_assignee_outside_the_project_or_a_milestone_of_another_project_is_refused(): void
    {
        $this->actingAs($this->contributor)
            ->post(route('tasks.store'), $this->payload([
                'assignee_ids' => [User::factory()->create()->id],
                'milestone_id' => Milestone::factory()->create()->id,
            ]))
            ->assertSessionHasErrors(['assignee_ids', 'milestone_id']);
    }

    public function test_creating_a_task_requires_due_date_and_estimate(): void
    {
        $this->actingAs($this->contributor)
            ->from(route('projects.show', $this->project))
            ->post(route('tasks.store'), $this->payload([
                'milestone_id' => null,
                'assignee_ids' => [],
                'due_on' => null,
                'estimate_hours' => null,
                'description' => '',
            ]))
            ->assertSessionHasErrors(['due_on', 'estimate_hours']);
    }

    public function test_a_project_member_without_task_permissions_cannot_create_a_task(): void
    {
        $memberWithoutRole = User::factory()->create();
        $this->project->members()->attach($memberWithoutRole);

        $this->actingAs($memberWithoutRole)
            ->post(route('tasks.store'), $this->payload())
            ->assertForbidden();

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_the_form_only_offers_projects_where_the_user_may_create(): void
    {
        $observer = $this->userWithRole('Observateur');
        $this->project->members()->attach($observer);

        $observerPage = $this->actingAs($observer)->get(route('projects.show', $this->project))->assertOk()->viewData('page')['props'];
        $this->assertFalse($observerPage['can']['createTask']);

        $this->assertSame([], $this->taskForm($observer)['projects']);
        $this->assertNull($this->taskForm($observer)['defaults']['project_id']);
        $this->assertSame([$this->project->id], array_column($this->taskForm($this->contributor)['projects'], 'id'));

        // "tasks.create" alone is not enough: the project page itself is closed to this person.
        $withoutProjects = $this->userWithPermissions('tasks.view', 'tasks.create');
        $this->project->members()->attach($withoutProjects);
        $this->assertSame([], $this->taskForm($withoutProjects)['projects']);
    }

    public function test_the_edit_form_keeps_the_project_of_the_task_for_someone_who_cannot_create(): void
    {
        $editor = $this->userWithPermissions('projects.view', 'tasks.view', 'tasks.update');
        $this->project->members()->attach($editor);
        Project::factory()->withMember($editor)->create();
        $task = Task::factory()->for($this->project)->create();

        $props = $this->actingAs($editor)->get(route('tasks.edit', $task))->assertOk()->viewData('page')['props'];

        $this->assertSame([$this->project->id], array_column($props['projects'], 'id'));
    }

    public function test_a_team_task_cannot_be_taken_out_of_its_project(): void
    {
        $task = Task::factory()->for($this->project)->create();
        $this->actingAs($this->contributor);

        $this->put(route('tasks.update', $task), $this->payload(['project_id' => null, 'assignee_ids' => [$this->contributor->id]]))
            ->assertSessionHasErrors(['project_id' => 'Une tâche d’équipe doit garder un projet.']);
        $withoutProject = $this->payload();
        unset($withoutProject['project_id']);
        $this->put(route('tasks.update', $task), $withoutProject)->assertSessionHasErrors('project_id');

        $this->assertSame($this->project->id, $task->fresh()?->project_id);
    }

    public function test_a_task_can_still_move_between_projects_and_a_personal_task_stays_personal(): void
    {
        $otherProject = Project::factory()->withMember($this->contributor)->create();
        $task = Task::factory()->for($this->project)->create();
        $personal = Task::factory()->create(['project_id' => null, 'created_by' => $this->contributor->id]);
        $this->actingAs($this->contributor);

        $this->put(route('tasks.update', $task), $this->payload(['project_id' => $otherProject->id]))->assertSessionHasNoErrors();
        $this->put(route('tasks.update', $personal), $this->payload(['project_id' => null, 'title' => 'Toujours à moi']))->assertSessionHasNoErrors();

        $this->assertSame($otherProject->id, $task->fresh()?->project_id);
        $this->assertNull($personal->fresh()?->project_id);
        $this->assertSame('Toujours à moi', $personal->fresh()?->title);
    }

    public function test_any_user_can_create_a_personal_task_without_a_project(): void
    {
        $userWithoutProjects = User::factory()->create();

        $this->actingAs($userWithoutProjects)
            ->from(route('dashboard'))
            ->post(route('tasks.store'), [
                'title' => 'Tâche personnelle',
                'project_id' => null,
                'status_id' => TaskStatus::todo()->id,
                'priority' => 'normal',
                'due_on' => '2026-12-20',
                'estimate_hours' => '2',
                'assignee_ids' => [$userWithoutProjects->id],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $task = Task::query()->where('title', 'Tâche personnelle')->firstOrFail();
        $this->assertNull($task->project_id);
        $this->assertSame($userWithoutProjects->id, $task->created_by);
        $this->assertTrue($userWithoutProjects->can('view', $task));
        $this->assertTrue($userWithoutProjects->can('update', $task));
        $this->assertTrue($userWithoutProjects->can('delete', $task));
        $this->assertFalse($this->contributor->can('view', $task));

        $this->actingAs($userWithoutProjects)
            ->get(route('tasks.show', $task))
            ->assertOk();
    }

    public function test_a_blocked_status_needs_a_reason_on_the_server(): void
    {
        $blocked = TaskStatus::firstOf(TaskStatusCategory::Blocked);

        $this->actingAs($this->contributor)
            ->post(route('tasks.store'), $this->payload(['status_id' => $blocked?->id]))
            ->assertSessionHasErrors('blocked_reason');
    }

    public function test_creating_in_a_project_one_cannot_see_is_refused(): void
    {
        $this->actingAs($this->contributor)
            ->post(route('tasks.store'), $this->payload(['project_id' => Project::factory()->create()->id]))
            ->assertForbidden();
    }

    public function test_the_task_page_shows_the_task_and_the_edit_form_is_prefilled(): void
    {
        $task = Task::factory()->for($this->project)->blocked()->create(['description' => 'Texte existant']);

        $props = $this->actingAs($this->contributor)->get(route('tasks.show', $task))->assertOk()->viewData('page')['props'];
        $this->assertSame('En attente d’une validation.', $props['task']['blocked_reason']);
        $this->assertTrue($props['can']['update']);
        $this->assertFalse($props['can']['delete']);

        $edit = $this->actingAs($this->contributor)->get(route('tasks.edit', $task))->assertOk()->viewData('page')['props'];
        $this->assertSame('Texte existant', $edit['task']['description']);
        $this->assertSame('En attente d’une validation.', $edit['task']['blocked_reason']);
    }

    public function test_updating_to_done_fills_the_end_date_and_leaving_it_clears_it(): void
    {
        $task = Task::factory()->for($this->project)->create();
        $this->actingAs($this->contributor);

        $this->put(route('tasks.update', $task), $this->payload(['title' => 'Renommée', 'status_id' => TaskStatus::done()->id]))
            ->assertRedirect(route('tasks.show', $task));
        $task->refresh();
        $this->assertSame('Renommée', $task->title);
        $this->assertNotNull($task->completed_at);

        $this->put(route('tasks.update', $task), $this->payload(['status_id' => TaskStatus::todo()->id]));
        $this->assertNull($task->fresh()?->completed_at);
    }

    public function test_deleting_needs_the_delete_permission_and_is_logged(): void
    {
        $task = Task::factory()->for($this->project)->create();

        $this->actingAs($this->contributor)->delete(route('tasks.destroy', $task))->assertForbidden();

        $manager = $this->userWithRole('Responsable');
        $this->actingAs($manager)->delete(route('tasks.destroy', $task))->assertRedirect(route('projects.show', $this->project));
        $this->assertModelMissing($task);
        $this->assertTrue(ActivityLog::query()->where('description', 'like', '%a supprimé la tâche%')->exists());
    }

    public function test_an_observer_reads_but_cannot_change_and_an_outsider_cannot_read(): void
    {
        $observer = $this->userWithRole('Observateur');
        $this->project->members()->attach($observer);
        $task = Task::factory()->for($this->project)->create();

        $props = $this->actingAs($observer)->get(route('tasks.show', $task))->assertOk()->viewData('page')['props'];
        $this->assertFalse($props['can']['update']);
        $this->actingAs($observer)->get(route('tasks.edit', $task))->assertForbidden();
        $this->actingAs($observer)->put(route('tasks.update', $task), $this->payload())->assertForbidden();
        $this->actingAs($observer)->post(route('tasks.store'), $this->payload())->assertForbidden();

        $this->actingAs($this->userWithRole('Contributeur'))->get(route('tasks.show', $task))->assertForbidden();
    }

    /**
     * Options of the "New task" dialog, as the Tasks page loads them on demand.
     *
     * @return array{projects: list<array{id: int}>, defaults: array{project_id: int|null}}
     */
    private function taskForm(User $user): array
    {
        $version = (string) $this->actingAs($user)->get(route('tasks.index'))->assertOk()->viewData('page')['version'];

        return $this->actingAs($user)
            ->get(route('tasks.index'), [
                'X-Inertia' => 'true',
                'X-Inertia-Version' => $version,
                'X-Inertia-Partial-Component' => 'tasks/Index',
                'X-Inertia-Partial-Data' => 'taskForm',
            ])
            ->assertOk()
            ->json('props.taskForm');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Préparer la maquette',
            'project_id' => $this->project->id,
            'milestone_id' => null,
            'status_id' => TaskStatus::todo()->id,
            'priority' => 'high',
            'assignee_ids' => [],
            'due_on' => '2026-11-20',
            'estimate_hours' => '4',
            'description' => 'Trois écrans.',
            ...$overrides,
        ];
    }
}
