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

    public function occursOn(CarbonImmutable $date): bool
    {
        $start = CarbonImmutable::parse($this->date->toDateString());

        if ($date->lt($start) || ($this->recurrence_until !== null && $date->gt($this->recurrence_until))) {
            return false;
        }

        if ($this->recurrence_unit === null || $this->recurrence_interval === null) {
            return $date->isSameDay($start);
        }

        $cursor = $start;

        while ($cursor->lt($date)) {
            $cursor = match ($this->recurrence_unit) {
                'day' => $cursor->addDays($this->recurrence_interval),
                'week' => $cursor->addWeeks($this->recurrence_interval),
                'month' => $cursor->addMonthsNoOverflow($this->recurrence_interval),
                'year' => $cursor->addYearsNoOverflow($this->recurrence_interval),
                default => $date->addDay(),
            };
        }

        return $cursor->isSameDay($date);
    }
}
