<?php

namespace App\Modules\Projects\Support;

use App\Models\User;
use App\Modules\Projects\Enums\LeaveRequestStatus;
use App\Modules\Projects\Models\LeaveRequest;
use Carbon\CarbonImmutable;

final class LeaveBalance
{
    /**
     * @return array{year: int, allowance: int, approved_days: int, remaining_days: int}
     */
    public function forYear(User $user, int $year): array
    {
        $yearStart = CarbonImmutable::create($year, 1, 1)->startOfDay();
        $yearEnd = CarbonImmutable::create($year, 12, 31)->endOfDay();
        $coveredDays = [];

        $approvedLeaves = LeaveRequest::query()
            ->where('user_id', $user->id)
            ->where('status', LeaveRequestStatus::Approved->value)
            ->whereDate('starts_on', '<=', $yearEnd->toDateString())
            ->whereDate('ends_on', '>=', $yearStart->toDateString())
            ->get(['starts_on', 'ends_on']);

        foreach ($approvedLeaves as $approvedLeave) {
            $leaveStart = CarbonImmutable::parse($approvedLeave->starts_on->toDateString());
            $leaveEnd = CarbonImmutable::parse($approvedLeave->ends_on->toDateString());
            $day = $leaveStart->greaterThan($yearStart) ? $leaveStart : $yearStart;
            $end = $leaveEnd->lessThan($yearEnd) ? $leaveEnd : $yearEnd;

            for (; $day->lte($end); $day = $day->addDay()) {
                $coveredDays[$day->toDateString()] = true;
            }
        }

        $approvedDays = count($coveredDays);

        return [
            'year' => $year,
            'allowance' => LeaveRequest::ANNUAL_ALLOWANCE_DAYS,
            'approved_days' => $approvedDays,
            'remaining_days' => max(0, LeaveRequest::ANNUAL_ALLOWANCE_DAYS - $approvedDays),
        ];
    }
}
