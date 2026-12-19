<?php

namespace App\Modules\Core\Policies;

use App\Models\User;
use App\Modules\Core\Models\CalendarNote;

class CalendarNotePolicy
{
    public function update(User $user, CalendarNote $calendarNote): bool
    {
        return $calendarNote->user_id === $user->id;
    }

    public function delete(User $user, CalendarNote $calendarNote): bool
    {
        return $calendarNote->user_id === $user->id;
    }
}
