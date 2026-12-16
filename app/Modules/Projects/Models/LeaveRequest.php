<?php

namespace App\Modules\Projects\Models;

use App\Models\User;
use App\Modules\Projects\Database\Factories\LeaveRequestFactory;
use App\Modules\Projects\Enums\LeaveRequestStatus;
use App\Modules\Projects\Policies\LeaveRequestPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $project_id
 * @property int $user_id
 * @property int|null $reviewed_by
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property string $description
 * @property LeaveRequestStatus $status
 * @property string|null $review_note
 * @property CarbonImmutable|null $reviewed_at
 * @property-read Project $project
 * @property-read User $user
 */
#[Fillable(['project_id', 'user_id', 'reviewed_by', 'starts_on', 'ends_on', 'description', 'status', 'review_note', 'reviewed_at'])]
#[UseFactory(LeaveRequestFactory::class)]
#[UsePolicy(LeaveRequestPolicy::class)]
class LeaveRequest extends Model
{
    public const int ANNUAL_ALLOWANCE_DAYS = 30;

    /** @use HasFactory<LeaveRequestFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status' => LeaveRequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
