<?php

namespace App\Modules\Tasks\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Actions\RecordActivity;
use App\Modules\Tasks\Http\Requests\ScheduleTaskRequest;
use App\Modules\Tasks\Models\Task;
use Illuminate\Http\RedirectResponse;

class TaskScheduleController extends Controller
{
    public function update(ScheduleTaskRequest $request, Task $task, RecordActivity $recordActivity): RedirectResponse
    {
        $task->update(['due_on' => $request->validated('due_on')]);
        $recordActivity->handle($request->user(), "a reprogrammé l’échéance de « {$task->title} »", $task);

        return back();
    }
}
