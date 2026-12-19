<?php

namespace App\Modules\Projects\Http\Requests;

use App\Modules\Projects\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creating and editing a project share the same rules. Authorization is on the route (can: middleware).
 */
class ProjectRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isCreating = $this->route('project') === null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => [$isCreating ? 'required' : 'nullable', 'string', 'max:2000'],
            'objectives' => [$isCreating ? 'required' : 'nullable', 'string', 'max:2000'],
            'status_id' => ['required', 'integer', Rule::exists('project_statuses', 'id')],
            'owner_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deactivated_at')],
            'color' => ['required', Rule::in(Project::COLORS)],
            'starts_on' => [$isCreating ? 'required' : 'nullable', 'date'],
            'ends_on' => [$isCreating ? 'required' : 'nullable', 'date', 'after_or_equal:starts_on'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ends_on.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'status_id' => 'statut',
            'owner_id' => 'responsable',
            'starts_on' => 'date de début',
            'ends_on' => 'date de fin',
        ];
    }
}
