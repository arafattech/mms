<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GlucoseReading extends Model
{
    use HasFactory;

    public const CONTEXTS = ['fasting', 'before_meal', 'after_meal', 'bedtime', 'random'];

    public const LEVEL_LOW = 'low';

    public const LEVEL_IN_RANGE = 'in_range';

    public const LEVEL_HIGH = 'high';

    protected $fillable = [
        'member_id',
        'value_mgdl',
        'measured_at',
        'context',
        'note',
        'entered_by',
    ];

    protected function casts(): array
    {
        return [
            'value_mgdl' => 'integer',
            'measured_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    /**
     * Compare a value with a member's target range.
     */
    public static function levelFor(int $value, Member $member): string
    {
        if ($value < $member->glucose_low) {
            return self::LEVEL_LOW;
        }

        if ($value > $member->glucose_high) {
            return self::LEVEL_HIGH;
        }

        return self::LEVEL_IN_RANGE;
    }

    public function level(?Member $member = null): string
    {
        return self::levelFor($this->value_mgdl, $member ?? $this->member);
    }
}
