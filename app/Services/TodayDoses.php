<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Member;
use App\Support\DoseStatus;
use Carbon\Carbon;
use Carbon\CarbonTimeZone;
use Illuminate\Support\Collection;

/**
 * Today's doses of a member. "Today" is the calendar day in the member's box timezone
 * (default Asia/Dhaka), turned into a UTC range because everything is stored in UTC.
 */
class TodayDoses
{
    public function timezoneFor(?Device $device): CarbonTimeZone
    {
        return $device !== null
            ? $device->localTimezone()
            : CarbonTimeZone::createFromMinuteOffset((int) config('smartmms.default_tz_offset_min', 360));
    }

    /**
     * @return array{start: Carbon, end: Carbon} the local day as a UTC range [start, end)
     */
    public function window(?Device $device): array
    {
        $start = Carbon::now($this->timezoneFor($device))->startOfDay()->utc();

        return ['start' => $start, 'end' => $start->copy()->addDay()];
    }

    /**
     * @return array{
     *     member: Member,
     *     device: ?Device,
     *     timezone: CarbonTimeZone,
     *     doses: Collection<int, array<string, mixed>>,
     *     taken: int,
     *     missed: int,
     *     total: int
     * }
     */
    public function forMember(Member $member, ?Device $device = null): array
    {
        $timezone = $this->timezoneFor($device);
        ['start' => $start, 'end' => $end] = $this->window($device);
        $now = now();

        $doses = DoseLog::query()
            ->with(['schedule.medicine'])
            ->where('member_id', $member->id)
            ->where('scheduled_for', '>=', $start)
            ->where('scheduled_for', '<', $end)
            ->orderBy('scheduled_for')
            ->orderBy('schedule_id')
            ->get()
            ->filter(function (DoseLog $log) {
                $schedule = $log->schedule;

                // A dose that is still open but whose medicine or time was switched off is not due any more.
                return $schedule !== null
                    && $schedule->medicine !== null
                    && ($log->isOpen() === false || ($schedule->enabled && $schedule->medicine->active));
            })
            ->map(function (DoseLog $log) use ($timezone, $now) {
                $present = DoseStatus::present($log, $now);

                return [
                    'log' => $log,
                    'schedule' => $log->schedule,
                    'medicine' => $log->schedule->medicine,
                    'time' => $log->scheduled_for->copy()->setTimezone($timezone)->format('H:i'),
                    'status' => $present['key'],
                    'label' => $present['label'],
                    'tone' => $present['tone'],
                ];
            })
            ->values();

        return [
            'member' => $member,
            'device' => $device,
            'timezone' => $timezone,
            'doses' => $doses,
            'taken' => $doses->where('status', 'confirmed')->count(),
            'missed' => $doses->where('status', 'missed')->count(),
            'total' => $doses->count(),
        ];
    }
}
