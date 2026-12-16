<?php

namespace Tests\Feature\Modules\Tasks;

use App\Models\User;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Core\InteractsWithModules;
use Tests\TestCase;

class TaskScheduleTest extends TestCase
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

    public function test_a_contributor_can_reschedule_an_open_task(): void
    {
        $task = Task::factory()->for($this->project)->create(['due_on' => '2027-01-10']);

        $this->actingAs($this->contributor)
            ->patch(route('tasks.schedule', $task), ['due_on' => '2027-01-14'])
            ->assertSessionHasNoErrors();

        $this->assertSame('2027-01-14', $task->fresh()?->due_on->toDateString());
    }

    public function test_a_contributor_cannot_reschedule_a_completed_task(): void
    {
        $task = Task::factory()->for($this->project)->done()->create();

        $this->actingAs($this->contributor)
            ->patch(route('tasks.schedule', $task), ['due_on' => '2027-01-14'])
            ->assertForbidden();
    }

    public function test_a_user_without_task_update_permission_cannot_reschedule_a_task(): void
    {
        $observer = $this->userWithRole('Observateur');
        $this->project->members()->attach($observer);
        $task = Task::factory()->for($this->project)->create();

        $this->actingAs($observer)
            ->patch(route('tasks.schedule', $task), ['due_on' => '2027-01-14'])
            ->assertForbidden();
    }

    public function test_scheduling_validates_the_date(): void
    {
        $task = Task::factory()->for($this->project)->create();

        $this->actingAs($this->contributor)
            ->patch(route('tasks.schedule', $task), ['due_on' => 'pas-une-date'])
            ->assertSessionHasErrors('due_on');
    }
}
