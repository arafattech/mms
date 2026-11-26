<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    use HasFactory;

    public const MEAL_ANY = 'any';

    public const MEAL_BEFORE = 'before_meal';

    public const MEAL_AFTER = 'after_meal';

    public const ALL_DAYS_MASK = 127;

    /**
     * Index = bit number (bit0 = Sunday ... bit6 = Saturday), same as Carbon::dayOfWeek.
     *
     * @var list<string>
     */
    public const DAY_NAMES = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

    protected $fillable = [
        'member_id',
        'medicine_id',
        'time',
        'days_mask',
        'start_date',
        'end_date',
        'dose_text',
        'insulin_units',
        'meal_relation',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'days_mask' => 'integer',
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'insulin_units' => 'float',
            'enabled' => 'boolean',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function doseLogs(): HasMany
    {
        return $this->hasMany(DoseLog::class);
    }

    /**
     * Local time as "HH:MM" (the TIME column is returned as "HH:MM:SS").
     */
    public function timeHm(): string
    {
        return substr((string) $this->time, 0, 5);
    }

    /**
     * Build a days_mask from weekday numbers (0 = Sunday ... 6 = Saturday).
     *
     * @param  iterable<int|string>  $days
     */
    public static function maskFromDays(iterable $days): int
    {
        $mask = 0;

        foreach ($days as $day) {
            $day = (int) $day;
            if ($day >= 0 && $day <= 6) {
                $mask |= (1 << $day);
            }
        }

        return $mask;
    }

    /**
     * Weekday numbers (0 = Sunday ... 6 = Saturday) this schedule runs on.
     *
     * @return list<int>
     */
    public function days(): array
    {
        $days = [];

        for ($day = 0; $day <= 6; $day++) {
            if ($this->runsOnWeekday($day)) {
                $days[] = $day;
            }
        }

        return $days;
    }

    public function runsOnWeekday(int $weekday): bool
    {
        return ((int) $this->days_mask & (1 << $weekday)) !== 0;
    }

    public function daysLabel(): string
    {
        if ((int) $this->days_mask === self::ALL_DAYS_MASK) {
            return 'Every day';
        }

        return implode(', ', array_map(fn (int $day) => self::DAY_NAMES[$day], $this->days()));
    }

    /**
     * Does this schedule apply on the given device-local calendar date?
     */
    public function appliesOnLocalDate(CarbonInterface $localDate): bool
    {
        if (! $this->runsOnWeekday($localDate->dayOfWeek)) {
            return false;
        }

        $date = $localDate->toDateString();

        if ($this->start_date !== null && $date < $this->start_date->toDateString()) {
            return false;
        }

        if ($this->end_date !== null && $date > $this->end_date->toDateString()) {
            return false;
        }

        return true;
    }
}
