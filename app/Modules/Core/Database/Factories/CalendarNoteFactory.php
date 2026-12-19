<?php

namespace App\Modules\Core\Database\Factories;

use App\Models\User;
use App\Modules\Core\Models\CalendarNote;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CalendarNote> */
class CalendarNoteFactory extends Factory
{
    protected $model = CalendarNote::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'date' => fake()->dateTimeBetween('today', '+2 weeks')->format('Y-m-d'),
            'title' => fake()->sentence(3),
            'body' => fake()->optional()->paragraph(),
        ];
    }
}
