<?php

namespace Tests\Feature\Modules\Core;

use App\Models\User;
use App\Modules\Core\Models\CalendarNote;
use App\Modules\Core\Notifications\CalendarNoteReminder;
use App\Modules\Projects\Models\LeaveRequest;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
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

    public function test_a_user_can_add_a_personal_note_to_the_calendar(): void
    {
        $this->seedRoles();
        $user = User::factory()->create()->assignRole('Contributeur');
        Project::factory()->withMember($user)->create();
        $date = today()->toDateString();

        $this->actingAs($user)
            ->post(route('calendar.notes.store'), [
                'date' => $date,
                'type' => 'event',
                'title' => 'Préparer la réunion',
                'body' => 'Relire les documents avant 10 heures.',
                'color' => '#3F7A64',
                'recurrence' => 'none',
                'reminder_minutes' => null,
                'contacts' => [],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $note = CalendarNote::query()->where('title', 'Préparer la réunion')->firstOrFail();
        $this->assertSame($user->id, $note->user_id);
        $this->assertSame($date, $note->date->toDateString());

        $props = $this->actingAs($user)
            ->get(route('calendar.index', ['month' => today()->format('Y-m')]))
            ->assertOk()
            ->viewData('page')['props'];
        $item = collect($props['upcoming'])->firstWhere('label', 'Préparer la réunion');

        $this->assertSame('note', $item['type']);
        $this->assertSame($note->id, $item['noteId']);
        $this->assertSame('Préparer la réunion', $item['noteData']['title']);
    }

    public function test_a_user_can_update_their_calendar_note(): void
    {
        $this->seedRoles();
        $user = User::factory()->create()->assignRole('Contributeur');
        Project::factory()->withMember($user)->create();
        $note = CalendarNote::factory()->for($user)->create([
            'date' => today(),
            'title' => 'Ancien titre',
        ]);

        $this->actingAs($user)
            ->patch(route('calendar.notes.update', $note), [
                'date' => today()->addDay()->toDateString(),
                'type' => 'other',
                'title' => 'Nouveau titre',
                'body' => 'Description modifiée.',
                'color' => '#2F7C86',
                'recurrence' => 'weekly',
                'recurrence_until' => today()->addWeeks(3)->toDateString(),
                'reminder_minutes' => 30,
                'contacts' => [['name' => 'Nouveau contact', 'email' => 'new@example.com']],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $note->refresh();
        $this->assertSame('Nouveau titre', $note->title);
        $this->assertSame('week', $note->recurrence_unit);
        $this->assertDatabaseHas('calendar_note_contacts', [
            'calendar_note_id' => $note->id,
            'email' => 'new@example.com',
        ]);
    }

    public function test_a_user_can_delete_their_calendar_note(): void
    {
        $this->seedRoles();
        $user = User::factory()->create()->assignRole('Contributeur');
        Project::factory()->withMember($user)->create();
        $note = CalendarNote::factory()->for($user)->create();

        $this->actingAs($user)
            ->delete(route('calendar.notes.destroy', $note))
            ->assertRedirect();

        $this->assertDatabaseMissing('calendar_notes', ['id' => $note->id]);
    }

    public function test_a_calendar_event_supports_contacts_recurrence_and_reminders(): void
    {
        Notification::fake();
        $this->seedRoles();
        $user = User::factory()->create()->assignRole('Contributeur');
        Project::factory()->withMember($user)->create();
        $date = today()->toDateString();

        $this->actingAs($user)
            ->post(route('calendar.notes.store'), [
                'date' => $date,
                'type' => 'event',
                'title' => 'Point quotidien',
                'body' => 'Faire le suivi de l’équipe.',
                'color' => '#7B5C9C',
                'recurrence' => 'daily',
                'recurrence_until' => today()->addDays(2)->toDateString(),
                'reminder_minutes' => 0,
                'contacts' => [['name' => 'Contact externe', 'email' => 'contact@example.com']],
            ])
            ->assertSessionHasNoErrors();

        $note = CalendarNote::query()->where('title', 'Point quotidien')->firstOrFail();
        $this->assertDatabaseHas('calendar_note_contacts', [
            'calendar_note_id' => $note->id,
            'email' => 'contact@example.com',
        ]);

        $this->artisan('calendar:send-reminders')->assertSuccessful();

        $this->assertDatabaseHas('calendar_note_reminders', [
            'calendar_note_id' => $note->id,
            'occurrence_date' => $date,
        ]);
        Notification::assertSentTo($user, CalendarNoteReminder::class);
        Notification::assertSentOnDemand(CalendarNoteReminder::class);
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

    public function test_calendar_sends_server_calculated_month_navigation_values(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-01 01:00'));
        $this->seedRoles();
        $user = $this->userWithRole('Contributeur');
        Project::factory()->withMember($user)->create();

        $props = $this->actingAs($user)
            ->get(route('calendar.index', ['month' => '2026-12']))
            ->assertOk()
            ->viewData('page')['props'];

        $this->assertSame('2026-11', $props['previous_month']);
        $this->assertSame('2027-01', $props['next_month']);
        $this->assertSame('2026-12', $props['current_month']);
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

    public function test_members_see_who_is_away_but_only_the_requester_and_reviewers_read_the_reason(): void
    {
        $this->seedRoles();
        $requester = $this->userWithRole('Contributeur');
        $teammate = $this->userWithRole('Contributeur');
        $manager = $this->userWithRole('Responsable');
        $project = Project::factory()->withMember($requester)->withMember($teammate)->create();
        $pending = LeaveRequest::factory()->for($project)->for($requester, 'user')->create([
            'starts_on' => '2027-03-10',
            'ends_on' => '2027-03-12',
            'description' => 'Rendez-vous médical',
        ]);
        $rejected = LeaveRequest::factory()->for($project)->for($requester, 'user')->create([
            'starts_on' => '2027-03-20',
            'ends_on' => '2027-03-21',
            'description' => 'Démarche privée',
            'status' => 'rejected',
            'review_note' => 'Livraison ce jour-là',
        ]);

        $response = $this->actingAs($teammate)->get(route('calendar.index', ['month' => '2027-03']))->assertOk();
        $seenByTeammate = $this->leaveRequest($response, $pending);
        $this->assertSame($requester->name, $seenByTeammate['user_name']);
        $this->assertSame(['2027-03-10', '2027-03-12', 'pending'], [$seenByTeammate['starts_on'], $seenByTeammate['ends_on'], $seenByTeammate['status']]);
        $this->assertFalse($seenByTeammate['can_review']);
        $payload = json_encode($response->viewData('page')['props'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        foreach (['Rendez-vous médical', 'Démarche privée', 'Livraison ce jour-là'] as $private) {
            $this->assertStringNotContainsString($private, $payload);
        }

        foreach ([$requester, $manager] as $reader) {
            $response = $this->actingAs($reader)->get(route('calendar.index', ['month' => '2027-03']))->assertOk();
            $this->assertSame('Rendez-vous médical', $this->leaveRequest($response, $pending)['description']);
            $this->assertSame('Livraison ce jour-là', $this->leaveRequest($response, $rejected)['review_note']);
            $this->assertSame($reader->is($manager), $this->leaveRequest($response, $pending)['can_review']);
            $this->assertFalse($this->leaveRequest($response, $rejected)['can_review']);
        }
    }

    public function test_a_reviewer_only_sees_the_leave_of_the_projects_they_see(): void
    {
        $this->seedRoles();
        $reviewer = $this->userWithPermissions('projects.view', 'projects.review-leave');
        $ownProject = Project::factory()->for($reviewer, 'owner')->create();
        $inOwnProject = LeaveRequest::factory()->for($ownProject)->create(['starts_on' => '2027-03-10', 'ends_on' => '2027-03-10']);
        $elsewhere = LeaveRequest::factory()->create(['starts_on' => '2027-03-11', 'ends_on' => '2027-03-11']);

        $response = $this->actingAs($reviewer)->get(route('calendar.index', ['month' => '2027-03']))->assertOk();
        $props = $response->viewData('page')['props'];
        $this->assertSame([$inOwnProject->id], array_column($props['leaveRequests'], 'id'));
        $this->assertTrue($props['leaveRequests'][0]['can_review']);
        $this->assertSame([$inOwnProject->id], collect($props['days'])->pluck('all_items')->flatten(1)->pluck('leaveRequestId')->all());

        $adminProps = $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('calendar.index', ['month' => '2027-03']))->assertOk()->viewData('page')['props'];
        $this->assertSame([$inOwnProject->id, $elsewhere->id], array_column($adminProps['leaveRequests'], 'id'));
    }

    /**
     * @param  TestResponse<Response>  $response
     * @return array<string, mixed>
     */
    private function leaveRequest(TestResponse $response, LeaveRequest $leaveRequest): array
    {
        return collect($response->viewData('page')['props']['leaveRequests'])->firstWhere('id', $leaveRequest->id);
    }
}
