<?php

namespace App\Services;

use App\Models\GlucoseReading;
use App\Models\Member;
use App\Support\GlucoseLevel;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Numbers for the diabetes pages. "Time in range" is the share of readings that fall between
 * the member's low and high target (the usual way to read a finger-prick log).
 */
class GlucoseStats
{
    public function latest(Member $member): ?GlucoseReading
    {
        return GlucoseReading::query()
            ->where('member_id', $member->id)
            ->where('measured_at', '<=', now()->addMinutes(5))
            ->latest('measured_at')
            ->latest('id')
            ->first();
    }

    /**
     * Readings of a member in a window, oldest first or newest first.
     *
     * @return Builder<GlucoseReading>
     */
    public function window(Member $member, CarbonInterface $from, ?CarbonInterface $to = null): Builder
    {
        return GlucoseReading::query()
            ->where('member_id', $member->id)
            ->where('measured_at', '>=', $from)
            ->where('measured_at', '<=', $to ?? now()->addMinutes(5));
    }

    /**
     * @return array{count: int, average: ?int, lowest: ?int, highest: ?int, low: int, high: int, in_range: int, in_range_percent: ?int}
     */
    public function summary(Member $member, CarbonInterface $from, ?CarbonInterface $to = null): array
    {
        $row = $this->window($member, $from, $to)
            ->selectRaw(
                'COUNT(*) as readings, AVG(value_mgdl) as average, MIN(value_mgdl) as lowest, MAX(value_mgdl) as highest, '
                .'SUM(CASE WHEN value_mgdl < ? THEN 1 ELSE 0 END) as below, '
                .'SUM(CASE WHEN value_mgdl > ? THEN 1 ELSE 0 END) as above',
                [$member->glucose_low, $member->glucose_high]
            )
            ->first();

        $count = (int) $row->readings;
        $low = (int) $row->below;
        $high = (int) $row->above;
        $inRange = $count - $low - $high;

        return [
            'count' => $count,
            'average' => $count === 0 ? null : (int) round((float) $row->average),
            'lowest' => $count === 0 ? null : (int) $row->lowest,
            'highest' => $count === 0 ? null : (int) $row->highest,
            'low' => $low,
            'high' => $high,
            'in_range' => $inRange,
            'in_range_percent' => $count === 0 ? null : (int) round($inRange / $count * 100),
        ];
    }

    /**
     * Data for the chart: points in the member's local time (shifted so that UTC getters show local time).
     *
     * @return array{points: list<array<string, mixed>>, low: int, high: int, from: int, to: int}
     */
    public function chart(Member $member, CarbonInterface $from, int $offsetMinutes): array
    {
        $shift = $offsetMinutes * 60;

        $points = $this->window($member, $from)
            ->orderBy('measured_at')
            ->orderBy('id')
            ->limit(1000)
            ->get()
            ->map(fn (GlucoseReading $reading) => [
                'x' => ($reading->measured_at->timestamp + $shift) * 1000,
                'y' => $reading->value_mgdl,
                'level' => $reading->level($member),
                'context' => GlucoseLevel::context($reading->context),
            ])
            ->values()
            ->all();

        return [
            'points' => $points,
            'low' => (int) $member->glucose_low,
            'high' => (int) $member->glucose_high,
            'from' => ($from->timestamp + $shift) * 1000,
            'to' => (now()->timestamp + $shift) * 1000,
        ];
    }
}
