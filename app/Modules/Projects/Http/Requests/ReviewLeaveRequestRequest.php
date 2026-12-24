<?php

namespace App\Modules\Projects\Http\Requests;

use App\Modules\Projects\Enums\LeaveRequestStatus;
use App\Modules\Projects\Models\LeaveRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewLeaveRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $leaveRequest = $this->route('leaveRequest');
        $user = $this->user();

        return $leaveRequest instanceof LeaveRequest
            && $user !== null
            && $leaveRequest->status === LeaveRequestStatus::Pending
            && $leaveRequest->project->archived_at === null
            && $leaveRequest->user_id !== $user->id
            && ($user->is_super_admin || $user->checkPermissionTo('projects.review-leave'))
            && $user->can('view', $leaveRequest->project);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['review_note' => 'commentaire'];
    }
}
