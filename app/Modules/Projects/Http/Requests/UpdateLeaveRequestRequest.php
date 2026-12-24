<?php

namespace App\Modules\Projects\Http\Requests;

use App\Modules\Projects\Enums\LeaveRequestStatus;
use App\Modules\Projects\Models\LeaveRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateLeaveRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $leaveRequest = $this->route('leaveRequest');
        $user = $this->user();

        return $leaveRequest instanceof LeaveRequest
            && $user !== null
            && $leaveRequest->user_id === $user->id
            && $leaveRequest->status === LeaveRequestStatus::Pending
            && $leaveRequest->project->archived_at === null
            && ($user->is_super_admin || $user->checkPermissionTo('projects.view'))
            && $leaveRequest->project->hasMember($user);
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

            $leaveRequest = $this->route('leaveRequest');

            if ($leaveRequest instanceof LeaveRequest && $leaveRequest->project->leaveRequests()
                ->where('user_id', $leaveRequest->user_id)
                ->where('id', '!=', $leaveRequest->id)
                ->whereIn('status', ['pending', 'approved'])
                ->whereDate('starts_on', '<=', $this->string('ends_on')->toString())
                ->whereDate('ends_on', '>=', $this->string('starts_on')->toString())
                ->exists()) {
                $validator->errors()->add('starts_on', 'Une autre demande en attente ou acceptée couvre déjà cette période pour cette équipe.');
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
