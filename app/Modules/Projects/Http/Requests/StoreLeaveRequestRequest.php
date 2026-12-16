<?php

namespace App\Modules\Projects\Http\Requests;

use App\Modules\Projects\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreLeaveRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');
        $user = $this->user();

        return $project instanceof Project
            && $user !== null
            && $project->archived_at === null
            && ($user->is_super_admin || $user->checkPermissionTo('projects.view'))
            && $project->hasMember($user);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'description' => ['required', 'string', 'max:2000'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['starts_on', 'ends_on'])) {
                return;
            }

            $project = $this->route('project');
            $startsOn = $this->string('starts_on')->toString();
            $endsOn = $this->string('ends_on')->toString();

            if ($project instanceof Project && $project->leaveRequests()
                ->where('user_id', $this->user()?->id)
                ->whereIn('status', ['pending', 'approved'])
                ->whereDate('starts_on', '<=', $endsOn)
                ->whereDate('ends_on', '>=', $startsOn)
                ->exists()) {
                $validator->errors()->add('starts_on', 'Une demande en attente ou acceptée couvre déjà cette période pour cette équipe.');
            }
        }];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'starts_on' => 'premier jour',
            'ends_on' => 'dernier jour',
            'description' => 'motif',
        ];
    }
}
