<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Http\Requests\StoreCalendarNoteRequest;
use App\Modules\Core\Models\CalendarNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CalendarNoteController extends Controller
{
    public function store(StoreCalendarNoteRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $recurrence = $this->recurrenceAttributes($attributes);

        DB::transaction(function () use ($request, $attributes, $recurrence): void {
            $note = CalendarNote::query()->create([
                'user_id' => $request->user()->id,
                'date' => $attributes['date'],
                'type' => $attributes['type'],
                'title' => $attributes['title'],
                'body' => $attributes['body'] ?? null,
                'color' => $attributes['color'],
                ...$recurrence,
                'recurrence_until' => $attributes['recurrence_until'] ?? null,
                'reminder_minutes' => $attributes['reminder_minutes'] ?? null,
            ]);

            $note->contacts()->createMany($attributes['contacts'] ?? []);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Note ajoutée au calendrier.']);

        return back();
    }

    public function update(StoreCalendarNoteRequest $request, CalendarNote $calendarNote): RedirectResponse
    {
        $attributes = $request->validated();
        $recurrence = $this->recurrenceAttributes($attributes);

        DB::transaction(function () use ($calendarNote, $attributes, $recurrence): void {
            $calendarNote->update([
                'date' => $attributes['date'],
                'type' => $attributes['type'],
                'title' => $attributes['title'],
                'body' => $attributes['body'] ?? null,
                'color' => $attributes['color'],
                ...$recurrence,
                'recurrence_until' => $attributes['recurrence_until'] ?? null,
                'reminder_minutes' => $attributes['reminder_minutes'] ?? null,
            ]);
            $calendarNote->contacts()->delete();
            $calendarNote->contacts()->createMany($attributes['contacts'] ?? []);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Note modifiée.']);

        return back();
    }

    public function destroy(CalendarNote $calendarNote): RedirectResponse
    {
        $calendarNote->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Note supprimée.']);

        return back();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{recurrence_unit: string|null, recurrence_interval: int|null}
     */
    private function recurrenceAttributes(array $attributes): array
    {
        $recurrence = $attributes['recurrence'];

        return [
            'recurrence_unit' => match ($recurrence) {
                'daily', 'every_two_days', 'custom_days' => 'day',
                'weekly' => 'week',
                'monthly' => 'month',
                'yearly' => 'year',
                default => null,
            },
            'recurrence_interval' => match ($recurrence) {
                'daily' => 1,
                'every_two_days' => 2,
                'custom_days' => (int) $attributes['recurrence_days'],
                'weekly', 'monthly', 'yearly' => 1,
                default => null,
            },
        ];
    }
}
