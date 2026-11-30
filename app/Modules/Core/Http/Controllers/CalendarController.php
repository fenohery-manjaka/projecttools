<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Agenda\AgendaItem;
use App\Modules\Core\Http\Requests\CalendarRequest;
use App\Modules\Core\ModuleRegistry;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(CalendarRequest $request, ModuleRegistry $modules): Response
    {
        /** @var User $user */
        $user = $request->user();
        $month = $request->month();
        $monthStart = CarbonImmutable::today()
            ->setDate((int) substr($month, 0, 4), (int) substr($month, 5, 2), 1)
            ->startOfMonth();
        CarbonImmutable::setLocale('fr');
        $gridStart = $monthStart->startOfWeek(CarbonInterface::MONDAY);
        $gridEnd = $monthStart->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);
        $agenda = $modules->agendaFor($user, $gridStart, $gridEnd);
        $days = [];

        for ($date = $gridStart; $date->lte($gridEnd); $date = $date->addDay()) {
            $dateString = $date->toDateString();
            $dayItems = $agenda->where('date', $dateString)->values();

            $days[] = [
                'date' => $dateString,
                'is_current_month' => $date->format('Y-m') === $month,
                'is_today' => $date->isToday(),
                'is_busy' => $dayItems->where('isDone', false)->count() >= 4,
                'items' => $dayItems->take(3)->map($this->serializeAgendaItem(...))->values()->all(),
                'all_items' => $dayItems->map($this->serializeAgendaItem(...))->values()->all(),
            ];
        }

        $today = CarbonImmutable::today();
        $upcoming = $modules->agendaFor($user, $today, $today->addDays(14));
        $late = $agenda->filter(fn ($item): bool => $item->isLate)->sortBy('date')->values();

        return Inertia::render('calendar/Index', [
            'month' => $month,
            'month_label' => $monthStart->translatedFormat('F Y'),
            'days' => $days,
            'late' => $late->map($this->serializeAgendaItem(...))->values()->all(),
            'upcoming' => $upcoming->map($this->serializeAgendaItem(...))->values()->all(),
        ]);
    }

    /** @return array<string, mixed> */
    private function serializeAgendaItem(AgendaItem $item): array
    {
        return [
            'date' => $item->date,
            'time' => $item->time,
            'type' => $item->type->value,
            'label' => $item->label,
            'url' => $item->url,
            'color' => $item->color,
            'is_late' => $item->isLate,
            'is_done' => $item->isDone,
            'project_name' => $item->projectName,
        ];
    }
}
