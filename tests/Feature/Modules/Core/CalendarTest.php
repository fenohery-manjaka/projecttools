<?php

namespace Tests\Feature\Modules\Core;

use App\Models\User;
use App\Modules\Projects\Models\LeaveRequest;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use InteractsWithModules, RefreshDatabase;

    public function test_a_project_member_can_view_the_calendar_for_a_month(): void
    {
        $this->seedRoles();
        $user = User::factory()->create()->assignRole('Contributeur');
        Project::factory()->withMember($user)->create();

        $page = $this->actingAs($user)->get(route('calendar.index', ['month' => '2026-11']))
            ->assertOk()
            ->viewData('page');

        $this->assertSame('calendar/Index', $page['component']);
        $this->assertSame('2026-11', $page['props']['month']);
    }

    public function test_the_sidebar_calendar_entry_points_to_the_calendar_route(): void
    {
        $this->seedRoles();
        $user = User::factory()->create()->assignRole('Contributeur');
        Project::factory()->withMember($user)->create();

        $page = $this->actingAs($user)->get(route('dashboard'))->viewData('page');
        $groups = $page['props']['navigation'];
        $items = array_merge(...array_map(
            static fn (array $group): array => $group['items'],
            $groups,
        ));
        $calendar = collect($items)->firstWhere('title', 'Calendrier');

        $this->assertSame('/calendar', $calendar['href'] ?? null);
    }

    public function test_an_invalid_month_is_rejected_and_a_user_without_project_membership_sees_no_tasks(): void
    {
        $this->seedRoles();
        $user = User::factory()->create()->assignRole('Contributeur');
        $project = Project::factory()->create();
        Task::factory()->for($project)->dueOn(today()->addDay()->toDateString())->create(['title' => 'Tâche invisible']);

        $this->actingAs($user)->get(route('calendar.index', ['month' => '2026-13']))->assertSessionHasErrors('month');
        $page = $this->actingAs($user)->get(route('calendar.index'))->assertOk()->viewData('page')['props'];

        $this->assertSame([], $page['late']);
        $this->assertSame([], $page['upcoming']);
    }

    public function test_the_calendar_shows_the_owners_annual_leave_balance_in_their_leave_details(): void
    {
        $this->seedRoles();
        $user = User::factory()->create()->assignRole('Contributeur');
        $member = User::factory()->create()->assignRole('Contributeur');
        $project = Project::factory()->withMember($user)->withMember($member)->create();
        LeaveRequest::factory()->for($project)->for($user, 'user')->approved()->create([
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-01-04',
        ]);
        LeaveRequest::factory()->for($project)->for($user, 'user')->approved()->create([
            'starts_on' => '2027-01-04',
            'ends_on' => '2027-01-06',
        ]);
        $ownRequest = LeaveRequest::factory()->for($project)->for($user, 'user')->create([
            'starts_on' => '2027-02-10',
            'ends_on' => '2027-02-12',
        ]);
        $memberRequest = LeaveRequest::factory()->for($project)->for($member, 'user')->approved()->create([
            'starts_on' => '2027-02-15',
            'ends_on' => '2027-02-16',
        ]);

        $props = $this->actingAs($user)
            ->get(route('calendar.index', ['month' => '2027-02']))
            ->assertOk()
            ->viewData('page')['props'];
        $ownCalendarRequest = collect($props['leaveRequests'])->firstWhere('id', $ownRequest->id);
        $memberCalendarRequest = collect($props['leaveRequests'])->firstWhere('id', $memberRequest->id);

        $this->assertSame([
            'year' => 2027,
            'allowance' => 30,
            'approved_days' => 6,
            'remaining_days' => 24,
        ], $ownCalendarRequest['annual_balance']);
        $this->assertNull($memberCalendarRequest['annual_balance']);
    }

    public function test_a_contributor_can_review_another_users_leave_from_the_calendar(): void
    {
        $this->seedRoles();
        $contributor = User::factory()->create()->assignRole('Contributeur');
        $member = User::factory()->create()->assignRole('Contributeur');
        $project = Project::factory()->withMember($contributor)->withMember($member)->create();
        $leaveRequest = LeaveRequest::factory()->for($project)->for($member, 'user')->create([
            'starts_on' => '2027-03-10',
            'ends_on' => '2027-03-12',
        ]);

        $props = $this->actingAs($contributor)
            ->get(route('calendar.index', ['month' => '2027-03']))
            ->assertOk()
            ->viewData('page')['props'];

        $calendarRequest = collect($props['leaveRequests'])->firstWhere('id', $leaveRequest->id);

        $this->assertTrue($calendarRequest['can_review']);
    }
}
