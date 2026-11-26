<?php

namespace App\Services;

use App\Models\Member;
use App\Models\Schedule;

/**
 * Week view of a member's dose times: one row per time, one column per weekday.
 */
class WeeklyTimetable
{
    /**
     * @return list<array{time: string, days: array<int, list<Schedule>>}> only enabled schedules of active medicines
     */
    public function forMember(Member $member): array
    {
        $schedules = Schedule::query()
            ->with('medicine')
            ->where('member_id', $member->id)
            ->where('enabled', true)
            ->whereHas('medicine', fn ($query) => $query->where('active', true))
            ->orderBy('time')
            ->orderBy('id')
            ->get();

        $rows = [];

        foreach ($schedules->groupBy(fn (Schedule $schedule) => $schedule->timeHm()) as $time => $group) {
            $days = array_fill(0, 7, []);

            foreach ($group as $schedule) {
                foreach ($schedule->days() as $day) {
                    $days[$day][] = $schedule;
                }
            }

            $rows[] = ['time' => (string) $time, 'days' => $days];
        }

        return $rows;
    }
}
