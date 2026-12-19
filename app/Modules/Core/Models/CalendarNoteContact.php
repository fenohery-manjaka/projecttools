<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $calendar_note_id
 * @property string $name
 * @property string $email
 */
#[Fillable(['calendar_note_id', 'name', 'email'])]
class CalendarNoteContact extends Model
{
    /** @return BelongsTo<CalendarNote, $this> */
    public function note(): BelongsTo
    {
        return $this->belongsTo(CalendarNote::class, 'calendar_note_id');
    }
}
