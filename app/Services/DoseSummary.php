<?php

namespace App\Services;

use App\Models\DoseLog;
use Carbon\CarbonInterface;

/**
 * Dose COUNTS only. The company admin sees these numbers, never which medicine they belong to.
 */
class DoseSummary
{
    /**
     * Counts of dose logs scheduled between $from and $to for the given members.
     *
     * @param  list<int>  $memberIds
     * @return array{total: int, confirmed: int, missed: int, open: int, rate: ?int} rate = confirmed / (confirmed + missed) in percent
     */
    public function forMembers(array $memberIds, CarbonInterface $from, CarbonInterface $to): array
    {
        $empty = ['total' => 0, 'confirmed' => 0, 'missed' => 0, 'open' => 0, 'rate' => null];

        if ($memberIds === []) {
            return $empty;
        }

        $counts = DoseLog::query()
            ->whereIn('member_id', $memberIds)
            ->whereBetween('scheduled_for', [$from, $to])
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $confirmed = (int) ($counts[DoseLog::STATUS_CONFIRMED] ?? 0);
        $missed = (int) ($counts[DoseLog::STATUS_MISSED] ?? 0);
        $open = (int) ($counts[DoseLog::STATUS_PENDING] ?? 0) + (int) ($counts[DoseLog::STATUS_SNOOZED] ?? 0);
        $decided = $confirmed + $missed;

        return [
            'total' => $confirmed + $missed + $open,
            'confirmed' => $confirmed,
            'missed' => $missed,
            'open' => $open,
            'rate' => $decided === 0 ? null : (int) round($confirmed / $decided * 100),
        ];
    }

    /**
     * Same as forMembers() for all members, used for company-wide totals.
     *
     * @return array{total: int, confirmed: int, missed: int, open: int, rate: ?int}
     */
    public function overall(CarbonInterface $from, CarbonInterface $to): array
    {
        $counts = DoseLog::query()
            ->whereBetween('scheduled_for', [$from, $to])
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $confirmed = (int) ($counts[DoseLog::STATUS_CONFIRMED] ?? 0);
        $missed = (int) ($counts[DoseLog::STATUS_MISSED] ?? 0);
        $open = (int) ($counts[DoseLog::STATUS_PENDING] ?? 0) + (int) ($counts[DoseLog::STATUS_SNOOZED] ?? 0);
        $decided = $confirmed + $missed;

        return [
            'total' => $confirmed + $missed + $open,
            'confirmed' => $confirmed,
            'missed' => $missed,
            'open' => $open,
            'rate' => $decided === 0 ? null : (int) round($confirmed / $decided * 100),
        ];
    }
}
