<?php

namespace App\Modules\Core\Console;

use App\Modules\Core\Models\CalendarNote;
use App\Modules\Core\Notifications\CalendarNoteReminder;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class SendCalendarNoteReminders extends Command
{
    protected $signature = 'calendar:send-reminders';

    protected $description = 'Send due calendar event reminders';

    public function handle(): int
    {
        $today = CarbonImmutable::today();
        $notes = CalendarNote::query()
            ->whereNotNull('reminder_minutes')
            ->whereDate('date', '<=', $today->addDays(2))
            ->where(fn ($query) => $query->whereNull('recurrence_until')->orWhereDate('recurrence_until', '>=', $today->subDays(2)))
            ->with('contacts')
            ->get();

        foreach ($notes as $note) {
            for ($date = $today->subDays(2); $date->lte($today->addDays(2)); $date = $date->addDay()) {
                if (! $note->occursOn($date)) {
                    continue;
                }

                $reminderAt = $date->startOfDay()->subMinutes($note->reminder_minutes);

                if ($reminderAt->gt(now())) {
                    continue;
                }

                $created = DB::table('calendar_note_reminders')->insertOrIgnore([
                    'calendar_note_id' => $note->id,
                    'occurrence_date' => $date->toDateString(),
                    'sent_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($created !== 1) {
                    continue;
                }

                $notification = new CalendarNoteReminder($note, $date->toDateString());
                $note->user->notify($notification);

                foreach ($note->contacts as $contact) {
                    Notification::route('mail', $contact->email)->notify($notification);
                }
            }
        }

        return self::SUCCESS;
    }
}
