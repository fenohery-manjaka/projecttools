<?php

namespace Tests\Feature\Modules\Tasks;

use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\Feature\Modules\Core\InteractsWithModules;
use Tests\TestCase;

class TaskCommentTest extends TestCase
{
    use InteractsWithModules, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_a_member_can_comment_and_mention_another_member(): void
    {
        $author = $this->userWithRole('Contributeur');
        $mentioned = $this->userWithRole('Contributeur');
        $project = Project::factory()->withMember($author)->withMember($mentioned)->create();
        $task = Task::factory()->for($project)->create();

        $this->actingAs($author)
            ->post(route('tasks.comments.store', $task), [
                'body' => "Bonjour @{$mentioned->name}",
                'mentioned_user_ids' => [$mentioned->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('comments', [
            'commentable_type' => 'task',
            'commentable_id' => $task->id,
            'user_id' => $author->id,
        ]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $mentioned->id]);
        $this->assertSame('/tasks/'.$task->id, DatabaseNotification::query()->firstOrFail()->data['url']);
    }

    public function test_the_author_can_delete_own_comment(): void
    {
        $author = $this->userWithRole('Contributeur');
        $task = Task::factory()->for(Project::factory()->withMember($author)->create())->create();
        $comment = $task->comments()->create(['user_id' => $author->id, 'body' => 'À supprimer']);

        $this->actingAs($author)
            ->delete(route('tasks.comments.destroy', [$task, $comment]))
            ->assertRedirect();

        $this->assertModelMissing($comment);
    }

    public function test_a_user_with_task_update_can_delete_another_users_comment(): void
    {
        $author = $this->userWithRole('Contributeur');
        $manager = $this->userWithRole('Contributeur');
        $project = Project::factory()->withMember($author)->withMember($manager)->create();
        $task = Task::factory()->for($project)->create();
        $comment = $task->comments()->create(['user_id' => $author->id, 'body' => 'À modérer']);

        $this->actingAs($manager)
            ->delete(route('tasks.comments.destroy', [$task, $comment]))
            ->assertRedirect();

        $this->assertModelMissing($comment);
    }

    public function test_a_user_without_task_update_cannot_delete_another_users_comment(): void
    {
        $author = $this->userWithRole('Contributeur');
        $observer = $this->userWithRole('Observateur');
        $project = Project::factory()->withMember($author)->withMember($observer)->create();
        $task = Task::factory()->for($project)->create();
        $comment = $task->comments()->create(['user_id' => $author->id, 'body' => 'Protégé']);

        $this->actingAs($observer)
            ->delete(route('tasks.comments.destroy', [$task, $comment]))
            ->assertForbidden();

        $this->assertModelExists($comment);
    }
}
