<?php

namespace App\Modules\Core\Enums;

enum CalendarNoteType: string
{
    case Event = 'event';
    case Leave = 'leave';
    case Other = 'other';
}
