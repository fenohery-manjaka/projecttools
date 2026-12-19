<?php

namespace App\Modules\Core\Notifications;

use App\Models\User;
use App\Modules\Core\Models\CalendarNote;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CalendarNoteReminder extends Notification
{
    public function __construct(
        public readonly CalendarNote $note,
        public readonly string $occurrenceDate,
    ) {}

    /** @return list<string> */
    public function via(User|AnonymousNotifiable $notifiable): array
    {
        return ['database', 'mail'];
    }

    /** @return array{title: string, date: string, url: string} */
    public function toArray(User|AnonymousNotifiable $notifiable): array
    {
        return [
            'title' => $this->note->title,
            'date' => $this->occurrenceDate,
            'url' => route('calendar.index', ['month' => substr($this->occurrenceDate, 0, 7)]),
        ];
    }

    public function toMail(User|AnonymousNotifiable $notifiable): MailMessage
    {
        $recipientName = $notifiable instanceof User ? $notifiable->name : 'vous';

        return (new MailMessage)
            ->subject('Rappel : '.$this->note->title)
            ->greeting("Bonjour {$recipientName},")
            ->line("Votre événement « {$this->note->title} » est prévu le {$this->occurrenceDate}.")
            ->action('Ouvrir le calendrier', route('calendar.index', ['month' => substr($this->occurrenceDate, 0, 7)]));
    }
}
