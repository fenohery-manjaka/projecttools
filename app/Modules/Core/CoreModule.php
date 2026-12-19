<?php

namespace App\Modules\Core;

use App\Models\User;
use App\Modules\Core\Agenda\AgendaItem;
use App\Modules\Core\Agenda\AgendaItemType;
use App\Modules\Core\Models\CalendarNote;
use App\Modules\Core\Navigation\NavigationGroup;
use App\Modules\Core\Navigation\NavigationItem;
use App\Modules\Projects\Models\Project;
use Carbon\CarbonImmutable;

/**
 * Members, roles, settings and the module registry itself. Always enabled.
 */
class CoreModule extends Module
{
    public function key(): string
    {
        return 'core';
    }

    public function name(): string
    {
        return 'Noyau';
    }

    public function description(): string
    {
        return 'Membres, rôles et permissions, paramètres.';
    }

    public function isRequired(): bool
    {
        return true;
    }

    public function permissions(): array
    {
        return [
            'members.view' => 'Voir la liste des membres',
            'members.manage' => 'Inviter des membres, changer leur rôle, les désactiver',
        ];
    }

    public function navigation(): array
    {
        return [
            new NavigationItem(title: 'Accueil', route: 'dashboard', icon: 'LayoutGrid', group: NavigationGroup::Work, order: 10),
            new NavigationItem(title: 'Calendrier', route: 'calendar.index', icon: 'Calendar', group: NavigationGroup::Work, ability: 'viewAny', abilityArguments: [Project::class], order: 40),
        ];
    }

    /**
     * @return list<AgendaItem>
     */
    public function agenda(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $notes = CalendarNote::query()
            ->where('user_id', $user->id)
            ->whereDate('date', '<=', $to)
            ->where(function ($query) use ($from): void {
                $query->whereNull('recurrence_until')->orWhereDate('recurrence_until', '>=', $from);
            })
            ->with('contacts')
            ->orderBy('date')
            ->orderBy('id')
            ->get()
            ->flatMap(function (CalendarNote $note) use ($from, $to): array {
                $items = [];

                for ($date = $from; $date->lte($to); $date = $date->addDay()) {
                    if (! $note->occursOn($date)) {
                        continue;
                    }

                    $items[] = new AgendaItem(
                        $date->toDateString(), null, AgendaItemType::Note,
                        $note->title, route('calendar.index', ['month' => $date->format('Y-m')]), $note->color,
                        false, false, 'Agenda personnel',
                        noteId: $note->id,
                        eventType: $note->type->value,
                        noteData: [
                            'id' => $note->id,
                            'date' => $note->date->toDateString(),
                            'type' => $note->type->value,
                            'title' => $note->title,
                            'body' => $note->body,
                            'color' => $note->color,
                            'recurrence' => match (true) {
                                $note->recurrence_unit === null => 'none',
                                $note->recurrence_unit === 'day' && $note->recurrence_interval === 1 => 'daily',
                                $note->recurrence_unit === 'day' && $note->recurrence_interval === 2 => 'every_two_days',
                                $note->recurrence_unit === 'day' => 'custom_days',
                                $note->recurrence_unit === 'week' => 'weekly',
                                $note->recurrence_unit === 'month' => 'monthly',
                                default => 'yearly',
                            },
                            'recurrence_days' => $note->recurrence_unit === 'day'
                                && ! in_array($note->recurrence_interval, [1, 2], true)
                                ? $note->recurrence_interval
                                : null,
                            'recurrence_until' => $note->recurrence_until?->toDateString(),
                            'reminder_minutes' => $note->reminder_minutes,
                            'contacts' => $note->contacts->map(static fn ($contact): array => [
                                'name' => $contact->name,
                                'email' => $contact->email,
                            ])->values()->all(),
                        ],
                    );
                }

                return $items;
            })
            ->values();

        return $notes->all();
    }
}
