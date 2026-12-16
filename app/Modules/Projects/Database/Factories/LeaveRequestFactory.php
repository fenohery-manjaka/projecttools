<?php

namespace App\Modules\Projects\Database\Factories;

use App\Models\User;
use App\Modules\Projects\Enums\LeaveRequestStatus;
use App\Modules\Projects\Models\LeaveRequest;
use App\Modules\Projects\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LeaveRequest> */
class LeaveRequestFactory extends Factory
{
    protected $model = LeaveRequest::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $startsOn = fake()->dateTimeBetween('+1 week', '+2 months')->format('Y-m-d');

        return [
            'project_id' => Project::factory(),
            'user_id' => User::factory(),
            'starts_on' => $startsOn,
            'ends_on' => $startsOn,
            'description' => fake()->sentence(),
            'status' => LeaveRequestStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => LeaveRequestStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }
}
