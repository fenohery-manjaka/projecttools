<?php

namespace Tests\Feature\Modules\Core;

use App\Models\User;
use App\Modules\Projects\Models\Project;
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

    public function test_an_invalid_month_is_rejected_and_a_user_without_project_access_is_forbidden(): void
    {
        $this->seedRoles();
        $user = User::factory()->create()->assignRole('Contributeur');

        $this->actingAs($user)->get(route('calendar.index', ['month' => '2026-13']))->assertSessionHasErrors('month');
        $this->actingAs($user)->get(route('calendar.index'))->assertForbidden();
    }
}
