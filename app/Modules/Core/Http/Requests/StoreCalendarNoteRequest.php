<?php

namespace App\Modules\Core\Http\Requests;

use App\Modules\Core\Enums\CalendarNoteType;
use App\Modules\Projects\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCalendarNoteRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'type' => ['required', Rule::enum(CalendarNoteType::class)],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:5000'],
            'color' => ['required', Rule::in(Project::COLORS)],
            'recurrence' => ['required', Rule::in(['none', 'daily', 'every_two_days', 'weekly', 'monthly', 'yearly', 'custom_days'])],
            'recurrence_days' => ['nullable', 'required_if:recurrence,custom_days', 'integer', 'min:1', 'max:365'],
            'recurrence_until' => ['nullable', 'date', 'after_or_equal:date'],
            'reminder_minutes' => ['nullable', 'integer', Rule::in([0, 5, 15, 30, 60, 1440, 2880])],
            'contacts' => ['array', 'max:20'],
            'contacts.*.name' => ['required', 'string', 'max:120'],
            'contacts.*.email' => ['required', 'email', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['recurrence_days.required_if' => 'Indiquez l’intervalle en jours.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'date' => 'date',
            'title' => 'titre',
            'body' => 'note',
            'type' => 'type',
            'color' => 'couleur',
            'recurrence' => 'répétition',
            'recurrence_days' => 'intervalle en jours',
            'recurrence_until' => 'fin de la répétition',
            'reminder_minutes' => 'rappel',
            'contacts' => 'contacts',
        ];
    }
}
