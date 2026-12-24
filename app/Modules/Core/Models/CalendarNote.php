<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use App\Modules\Core\Database\Factories\CalendarNoteFactory;
use App\Modules\Core\Enums\CalendarNoteType;
use App\Modules\Core\Policies\CalendarNotePolicy;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $date
 * @property CalendarNoteType $type
 * @property string $title
 * @property string|null $body
 * @property string $color
 * @property string|null $recurrence_unit
 * @property int|null $recurrence_interval
 * @property CarbonImmutable|null $recurrence_until
 * @property int|null $reminder_minutes
 * @property-read User $user
 */
#[Fillable(['user_id', 'date', 'type', 'title', 'body', 'color', 'recurrence_unit', 'recurrence_interval', 'recurrence_until', 'reminder_minutes'])]
#[UseFactory(CalendarNoteFactory::class)]
#[UsePolicy(CalendarNotePolicy::class)]
class CalendarNote extends Model
{
    /** @use HasFactory<CalendarNoteFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'type' => CalendarNoteType::class,
            'recurrence_until' => 'date',
            'recurrence_interval' => 'integer',
            'reminder_minutes' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<CalendarNoteContact, $this> */
    public function contacts(): HasMany
    {
        return $this->hasMany(CalendarNoteContact::class);
    }

    /**
     * Computed from the distance to the first day, never by walking the repetitions one by one:
     * the calendar asks this for every day it shows, whatever the age of the note.
     */
    public function occursOn(CarbonImmutable $date): bool
    {
        // Calendar days only: both sides are read at midnight UTC, so no clock change can shift the count.
        $start = CarbonImmutable::parse($this->date->toDateString(), 'UTC');
        $day = CarbonImmutable::parse($date->toDateString(), 'UTC');

        if ($day->lt($start) || ($this->recurrence_until !== null && $day->toDateString() > $this->recurrence_until->toDateString())) {
            return false;
        }

        $interval = $this->recurrence_interval;

        // An interval below 1 repeats nothing: such a note only shows on its own day.
        if ($this->recurrence_unit === null || $interval === null || $interval < 1) {
            return $day->equalTo($start);
        }

        return match ($this->recurrence_unit) {
            'day' => $this->repeatsEveryDays($start, $day, $interval),
            'week' => $this->repeatsEveryDays($start, $day, 7 * $interval),
            'month' => $this->repeatsEveryMonths($start, $day, $interval),
            'year' => $this->repeatsEveryMonths($start, $day, 12 * $interval),
            default => $day->equalTo($start),
        };
    }

    private function repeatsEveryDays(CarbonImmutable $start, CarbonImmutable $day, int $interval): bool
    {
        return (int) $start->diffInDays($day) % $interval === 0;
    }

    /**
     * The day of the first occurrence is kept; a shorter month uses its last day (31 January, 28 February, 31 March).
     */
    private function repeatsEveryMonths(CarbonImmutable $start, CarbonImmutable $day, int $interval): bool
    {
        $months = ($day->year - $start->year) * 12 + $day->month - $start->month;

        return $months % $interval === 0 && $day->day === min($start->day, $day->daysInMonth);
    }
}
