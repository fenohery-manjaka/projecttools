<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Projects\Enums\ProjectStatusCategory;
use App\Modules\Projects\Models\LeaveRequest;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectStatus;
use App\Modules\Tasks\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Core\InteractsWithModules;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use InteractsWithModules, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_user_without_a_role_sees_explained_empty_blocks(): void
    {
        $props = $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('page')['props'];

        $this->assertSame(0, $props['summary']['count']);
        $this->assertSame([], $props['attention']);
        $this->assertSame([], $props['myTasks']);
        $this->assertSame([], $props['agenda']);
        $this->assertSame(0, $props['inProgressProjects']);
        $this->assertTrue($props['can']['createTask']);
    }

    public function test_summary_matches_blocked_and_late_attention_items(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00'));
        $user = $this->userWithRole('Contributeur');
        $project = Project::factory()->withMember($user)->create();
        Task::factory()->for($project)->blocked()->create([
            'title' => 'Validation bloquée',
            'blocked_reason' => 'Attente du client',
        ]);
        Task::factory()->for($project)->blocked()->create(['title' => 'Accès bloqué']);
        Task::factory()->for($project)->dueOn('2026-11-22')->assignedTo($user)->create(['title' => 'En retard']);

        $props = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('page')['props'];

        $this->assertSame(3, $props['summary']['count']);
        $this->assertCount(3, $props['attention']);
        $this->assertSame('Attente du client', collect($props['attention'])->firstWhere('label', 'Validation bloquée')['detail']);
        $late = collect($props['attention'])->firstWhere('label', 'En retard');
        $this->assertSame(3, $late['daysLate']);
        $this->assertSame([$user->name], $late['assignees']);
    }

    public function test_every_authenticated_user_sees_the_new_task_button_on_the_dashboard(): void
    {
        $withPermission = $this->userWithPermissions('projects.view', 'tasks.view', 'tasks.create');
        $withoutPermission = $this->userWithPermissions('projects.view', 'tasks.view');

        $allowedProps = $this->actingAs($withPermission)->get(route('dashboard'))->assertOk()->viewData('page')['props'];
        $otherProps = $this->actingAs($withoutPermission)->get(route('dashboard'))->assertOk()->viewData('page')['props'];

        $this->assertTrue($allowedProps['can']['createTask']);
        $this->assertTrue($otherProps['can']['createTask']);
    }

    public function test_active_project_count_excludes_archived_and_invisible_projects(): void
    {
        $user = $this->userWithRole('Contributeur');
        Project::factory()->withMember($user)->create();
        Project::factory()->withMember($user)->archived()->create();
        Project::factory()->create();

        $props = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('page')['props'];

        $this->assertSame(1, $props['inProgressProjects']);
    }

    public function test_second_active_status_is_included_in_project_count(): void
    {
        $user = $this->userWithRole('Contributeur');
        Project::factory()->withMember($user)->create();
        $anotherActiveStatus = ProjectStatus::query()->create([
            'name' => 'En production',
            'tone' => 'ok',
            'category' => ProjectStatusCategory::Active,
            'position' => 99,
        ]);
        Project::factory()->withMember($user)->create(['status_id' => $anotherActiveStatus->id]);

        $props = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('page')['props'];

        $this->assertSame(2, $props['inProgressProjects']);
    }

    public function test_dashboard_and_my_tasks_use_the_same_six_task_order(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00'));
        $user = $this->userWithRole('Contributeur');
        $project = Project::factory()->withMember($user)->create();
        Task::factory()->for($project)->assignedTo($user)->create(['title' => 'Cette semaine', 'due_on' => '2026-11-30', 'priority' => 'urgent']);
        Task::factory()->for($project)->assignedTo($user)->create(['title' => 'En retard', 'due_on' => '2026-11-24', 'priority' => 'low']);
        Task::factory()->for($project)->assignedTo($user)->create(['title' => 'Retard urgent', 'due_on' => '2026-11-23', 'priority' => 'urgent']);
        Task::factory()->for($project)->assignedTo($user)->create(['title' => 'Aujourd’hui', 'due_on' => '2026-11-25', 'priority' => 'high']);

        $dashboardTasks = $this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('page')['props']['myTasks'];
        $myTasks = collect($this->actingAs($user)->get(route('tasks.mine'))->assertOk()->viewData('page')['props']['groups'])
            ->flatMap(fn (array $group): array => $group['tasks'])
            ->all();

        $this->assertSame(array_column($myTasks, 'id'), array_column($dashboardTasks, 'id'));
        $this->assertSame('Retard urgent', $dashboardTasks[0]['title']);
        $this->assertSame('En retard', $dashboardTasks[1]['title']);
    }

    public function test_my_leave_requests_have_their_own_dashboard_section_and_are_not_listed_as_agenda_items(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00'));
        $user = $this->userWithRole('Contributeur');
        $project = Project::factory()->withMember($user)->create();
        LeaveRequest::factory()->for($project)->for($user, 'user')->approved()->create([
            'starts_on' => '2026-11-28',
            'ends_on' => '2026-11-29',
        ]);
        LeaveRequest::factory()->for($project)->for($user, 'user')->create([
            'starts_on' => '2026-12-03',
            'ends_on' => '2026-12-04',
        ]);

        $props = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('page')['props'];

        $this->assertSame([], $props['agenda']);
        $this->assertSame([
            ['startsOn' => '2026-11-28', 'endsOn' => '2026-11-29', 'status' => 'approved'],
            ['startsOn' => '2026-12-03', 'endsOn' => '2026-12-04', 'status' => 'pending'],
        ], array_map(
            static fn (array $leave): array => [
                'startsOn' => $leave['startsOn'],
                'endsOn' => $leave['endsOn'],
                'status' => $leave['status'],
            ],
            $props['myLeaveRequests'],
        ));
    }

    public function test_a_manager_sees_pending_leave_requests_to_review_on_the_dashboard(): void
    {
        $manager = $this->userWithRole('Responsable');
        $member = $this->userWithRole('Contributeur');
        $project = Project::factory()->for($member, 'owner')->create();
        $leaveRequest = LeaveRequest::factory()->for($project)->for($member, 'user')->create([
            'starts_on' => '2027-01-10',
            'ends_on' => '2027-01-12',
        ]);

        $props = $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('page')['props'];

        $this->assertSame([[
            'id' => $leaveRequest->id,
            'project_id' => $project->id,
            'project_name' => $project->name,
            'user_name' => $member->name,
            'starts_on' => '2027-01-10',
            'ends_on' => '2027-01-12',
            'description' => $leaveRequest->description,
            'status' => 'pending',
            'review_note' => null,
            'annual_balance' => null,
            'can_review' => true,
        ]], $props['pendingLeaveRequests']);
        $this->assertSame(1, $props['pendingLeaveRequestsCount']);
    }

    public function test_only_reviewers_of_a_visible_project_see_its_pending_leave_on_the_dashboard(): void
    {
        $contributor = $this->userWithRole('Contributeur');
        $reviewerElsewhere = $this->userWithPermissions('projects.view', 'projects.review-leave');
        Project::factory()->withMember($reviewerElsewhere)->create();
        $project = Project::factory()->withMember($contributor)->create();
        LeaveRequest::factory()->for($project)->create();

        foreach ([$contributor, $reviewerElsewhere] as $user) {
            $props = $this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('page')['props'];

            $this->assertSame([], $props['pendingLeaveRequests']);
            $this->assertSame(0, $props['pendingLeaveRequestsCount']);
        }
    }

    public function test_a_manager_sees_a_super_admins_pending_leave_and_no_longer_sees_it_after_review(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['name' => 'Test User']);
        $manager = $this->userWithRole('Responsable');
        $project = Project::factory()->for($superAdmin, 'owner')->withMember($manager)->create();
        $leaveRequest = LeaveRequest::factory()->for($project)->for($superAdmin, 'user')->create([
            'starts_on' => '2027-01-15',
            'ends_on' => '2027-01-17',
            'description' => 'Congé annuel',
        ]);

        $props = $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('page')['props'];

        $this->assertCount(1, $props['pendingLeaveRequests']);
        $this->assertSame('Test User', $props['pendingLeaveRequests'][0]['user_name']);
        $this->assertSame(1, $props['pendingLeaveRequestsCount']);

        $this->actingAs($manager)
            ->patch(route('projects.leave-requests.review', $leaveRequest), [
                'status' => 'approved',
                'review_note' => 'Bon congé',
            ])
            ->assertSessionHasNoErrors();

        $afterProps = $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('page')['props'];

        $this->assertSame([], $afterProps['pendingLeaveRequests']);
        $this->assertSame(0, $afterProps['pendingLeaveRequestsCount']);
    }

    public function test_an_observer_does_not_see_pending_leave_requests_to_review_on_the_dashboard(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $observer = $this->userWithRole('Observateur');
        $project = Project::factory()->for($superAdmin, 'owner')->withMember($observer)->create();
        LeaveRequest::factory()->for($project)->for($superAdmin, 'user')->create();

        $props = $this->actingAs($observer)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('page')['props'];

        $this->assertSame([], $props['pendingLeaveRequests']);
        $this->assertSame(0, $props['pendingLeaveRequestsCount']);
    }
}
