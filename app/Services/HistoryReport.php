<?php

namespace App\Services;

use App\Models\DoseLog;
use App\Models\Family;
use App\Models\Member;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Dose history of a family: filtered by member, local date range and status.
 * "From" and "to" are calendar days in each member's own box timezone.
 */
class HistoryReport
{
    public const MAX_DAYS = 366;

    public const STATUSES = [
        DoseLog::STATUS_CONFIRMED,
        DoseLog::STATUS_MISSED,
        DoseLog::STATUS_SNOOZED,
        DoseLog::STATUS_PENDING,
    ];

    public function __construct(private readonly TodayDoses $today)
    {
    }

    /**
     * Members of the family with their boxes (for the filter and the timezones).
     *
     * @return Collection<int, Member>
     */
    public function members(Family $family): Collection
    {
        return Member::query()->where('family_id', $family->id)->with('device')->orderBy('id')->get();
    }

    /**
     * Default range: the last 7 days up to today (family's box timezone).
     *
     * @param  Collection<int, Member>  $members
     * @return array{from: string, to: string}
     */
    public function defaultRange(Collection $members): array
    {
        $today = Carbon::now($this->today->timezoneFor($members->first()?->device))->startOfDay();

        return ['from' => $today->copy()->subDays(6)->format('Y-m-d'), 'to' => $today->format('Y-m-d')];
    }

    /**
     * @param  Collection<int, Member>  $members  the family's members (never anyone else's)
     * @param  array{member: ?int, from: string, to: string, status: ?string}  $filters
     * @return Builder<DoseLog>
     */
    public function query(Collection $members, array $filters): Builder
    {
        $selected = $filters['member'] !== null ? $members->where('id', $filters['member']) : $members;

        $query = DoseLog::query()->with(['schedule.medicine', 'member.device']);

        if ($selected->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        // One time window per member, because each box can have its own timezone.
        $query->where(function (Builder $outer) use ($selected, $filters) {
            foreach ($selected as $member) {
                $timezone = $this->today->timezoneFor($member->device);
                $start = Carbon::parse($filters['from'], $timezone)->startOfDay()->utc();
                $end = Carbon::parse($filters['to'], $timezone)->endOfDay()->utc();

                $outer->orWhere(function (Builder $inner) use ($member, $start, $end) {
                    $inner->where('member_id', $member->id)->whereBetween('scheduled_for', [$start, $end]);
                });
            }
        });

        // History is what already happened: upcoming doses are not part of it.
        $query->where('scheduled_for', '<=', now());

        if ($filters['status'] !== null) {
            $query->where('status', $filters['status']);
        }

        return $query;
    }

    /**
     * Counts for the filtered rows.
     *
     * @param  Builder<DoseLog>  $query
     * @return array{total: int, confirmed: int, missed: int, snoozed: int, pending: int, rate: ?int}
     */
    public function summary(Builder $query): array
    {
        $counts = (clone $query)->reorder()->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

        $confirmed = (int) ($counts[DoseLog::STATUS_CONFIRMED] ?? 0);
        $missed = (int) ($counts[DoseLog::STATUS_MISSED] ?? 0);
        $snoozed = (int) ($counts[DoseLog::STATUS_SNOOZED] ?? 0);
        $pending = (int) ($counts[DoseLog::STATUS_PENDING] ?? 0);
        $decided = $confirmed + $missed;

        return [
            'total' => $confirmed + $missed + $snoozed + $pending,
            'confirmed' => $confirmed,
            'missed' => $missed,
            'snoozed' => $snoozed,
            'pending' => $pending,
            'rate' => $decided === 0 ? null : (int) round($confirmed / $decided * 100),
        ];
    }
}
