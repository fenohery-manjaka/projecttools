<?php

namespace Tests\Feature\Modules\Core;

use App\Modules\Core\Models\CalendarNote;
use App\Modules\Core\Notifications\CalendarNoteReminder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CalendarNoteRecurrenceTest extends TestCase
{
    use InteractsWithModules, RefreshDatabase;

    public function test_a_custom_repetition_needs_its_interval_when_creating_and_updating(): void
    {
        $this->seedRoles();
        $user = $this->userWithRole('Contributeur');
        $note = CalendarNote::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(route('calendar.notes.store'), $this->payload(['recurrence' => 'custom_days']))
            ->assertSessionHasErrors(['recurrence_days' => 'Indiquez l’intervalle en jours.']);
        $this->patch(route('calendar.notes.update', $note), $this->payload(['recurrence' => 'custom_days', 'recurrence_days' => null]))
            ->assertSessionHasErrors('recurrence_days');

        $this->assertDatabaseCount('calendar_notes', 1);
        $this->assertNull($note->fresh()?->recurrence_unit);

        $this->post(route('calendar.notes.store'), $this->payload(['recurrence' => 'custom_days', 'recurrence_days' => 3]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('calendar_notes', ['recurrence_unit' => 'day', 'recurrence_interval' => 3]);
    }

    public function test_a_note_already_stored_without_interval_shows_once_and_blocks_no_page(): void
    {
        Notification::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-16 09:00'));
        $this->seedRoles();
        $user = $this->userWithRole('Contributeur');
        CalendarNote::factory()->for($user)->create([
            'date' => '2026-12-15',
            'title' => 'Répétition cassée',
            'recurrence_unit' => 'day',
            'recurrence_interval' => 0,
            'reminder_minutes' => 0,
        ]);

        $props = $this->actingAs($user)->get(route('calendar.index', ['month' => '2026-12']))->assertOk()->viewData('page')['props'];
        $this->get(route('dashboard'))->assertOk();
        $this->artisan('calendar:send-reminders')->assertSuccessful();

        $this->assertSame(['2026-12-15'], $this->daysShowing($props['days'], 'Répétition cassée'));
        Notification::assertSentToTimes($user, CalendarNoteReminder::class, 1);
    }

    /**
     * @param  list<string>  $expected
     * @param  list<string>  $refused
     */
    #[DataProvider('repetitions')]
    public function test_a_repetition_falls_on_the_expected_days(string $start, string $unit, int $interval, array $expected, array $refused): void
    {
        $note = new CalendarNote(['date' => $start, 'recurrence_unit' => $unit, 'recurrence_interval' => $interval]);

        foreach ($expected as $date) {
            $this->assertTrue($note->occursOn(CarbonImmutable::parse($date)), "{$date} attendu");
        }

        foreach ($refused as $date) {
            $this->assertFalse($note->occursOn(CarbonImmutable::parse($date)), "{$date} refusé");
        }
    }

    /**
     * @return array<string, array{string, string, int, list<string>, list<string>}>
     */
    public static function repetitions(): array
    {
        return [
            'monthly from the 31st keeps the 31st after a short month' => [
                '2026-01-31', 'month', 1,
                ['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30', '2026-05-31', '2028-02-29'],
                ['2026-01-30', '2026-03-28', '2026-04-28', '2026-05-30', '2028-02-28'],
            ],
            'yearly from February 29th comes back on the 29th in leap years' => [
                '2024-02-29', 'year', 1,
                ['2024-02-29', '2025-02-28', '2026-02-28', '2027-02-28', '2028-02-29'],
                ['2025-03-01', '2025-03-29', '2028-02-28'],
            ],
            'every two months' => [
                '2026-11-15', 'month', 2,
                ['2026-11-15', '2027-01-15', '2027-03-15'],
                ['2026-12-15', '2027-02-15', '2027-01-16'],
            ],
            'every three days across a month end' => [
                '2026-12-30', 'day', 3,
                ['2026-12-30', '2027-01-02', '2027-01-05'],
                ['2026-12-27', '2026-12-31', '2027-01-01', '2027-01-03'],
            ],
            'weekly' => [
                '2026-12-24', 'week', 1,
                ['2026-12-24', '2026-12-31', '2027-01-07'],
                ['2026-12-17', '2026-12-25', '2027-01-01'],
            ],
        ];
    }

    public function test_a_repetition_stops_after_its_last_day(): void
    {
        $note = new CalendarNote(['date' => '2026-12-01', 'recurrence_unit' => 'week', 'recurrence_interval' => 1, 'recurrence_until' => '2026-12-15']);

        $this->assertTrue($note->occursOn(CarbonImmutable::parse('2026-12-15')));
        $this->assertFalse($note->occursOn(CarbonImmutable::parse('2026-12-22')));
    }

    public function test_a_daily_note_started_years_ago_keeps_the_calendar_fast(): void
    {
        $this->seedRoles();
        $user = $this->userWithRole('Contributeur');
        CalendarNote::factory()->for($user)->create([
            'date' => '2016-01-01',
            'title' => 'Point du matin',
            'recurrence_unit' => 'day',
            'recurrence_interval' => 1,
        ]);

        $startedAt = microtime(true);
        $props = $this->actingAs($user)->get(route('calendar.index', ['month' => '2026-12']))->assertOk()->viewData('page')['props'];
        $seconds = microtime(true) - $startedAt;

        $this->assertCount(count($props['days']), $this->daysShowing($props['days'], 'Point du matin'));
        $this->assertLessThan(2.0, $seconds);
    }

    /**
     * @param  list<array{date: string, all_items: list<array{label: string}>}>  $days
     * @return list<string>
     */
    private function daysShowing(array $days, string $label): array
    {
        return array_values(array_map(
            fn (array $day): string => $day['date'],
            array_filter($days, fn (array $day): bool => in_array($label, array_column($day['all_items'], 'label'), true)),
        ));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'date' => '2026-12-15',
            'type' => 'event',
            'title' => 'Point d’équipe',
            'body' => null,
            'color' => '#3F7A64',
            'recurrence' => 'none',
            'reminder_minutes' => null,
            'contacts' => [],
            ...$overrides,
        ];
    }
}
