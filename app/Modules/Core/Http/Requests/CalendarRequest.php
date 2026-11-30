<?php

namespace App\Modules\Core\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CalendarRequest extends FormRequest
{
    protected $redirectRoute = 'calendar.index';

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return ['month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']];
    }

    public function month(): string
    {
        return $this->filled('month') ? $this->string('month')->toString() : CarbonImmutable::today()->format('Y-m');
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['month' => 'mois'];
    }
}
