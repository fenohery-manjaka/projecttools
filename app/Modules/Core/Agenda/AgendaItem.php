<?php

namespace App\Modules\Core\Agenda;

final readonly class AgendaItem
{
    public function __construct(
        public string $date,
        public ?string $time,
        public AgendaItemType $type,
        public string $label,
        public string $url,
        public string $color,
        public bool $isLate,
        public bool $isDone,
        public string $projectName,
        public ?int $taskId = null,
        public ?int $noteId = null,
        public ?string $eventType = null,
        /** @var array<string, mixed>|null */
        public ?array $noteData = null,
        public bool $canSchedule = false,
        public ?int $leaveRequestId = null,
        public ?string $status = null,
        public ?string $userName = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'date' => $this->date,
            'time' => $this->time,
            'type' => $this->type->value,
            'label' => $this->label,
            'url' => $this->url,
            'color' => $this->color,
            'isLate' => $this->isLate,
            'isDone' => $this->isDone,
            'projectName' => $this->projectName,
            'taskId' => $this->taskId,
            'noteId' => $this->noteId,
            'eventType' => $this->eventType,
            'noteData' => $this->noteData,
            'canSchedule' => $this->canSchedule,
            'leaveRequestId' => $this->leaveRequestId,
            'status' => $this->status,
            'userName' => $this->userName,
        ];
    }
}
