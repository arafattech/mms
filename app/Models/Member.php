<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Member extends Model
{
    use HasFactory;

    public const TYPE_GENERAL = 'general';

    public const TYPE_DIABETIC = 'diabetic';

    public const DIABETES_TYPES = ['type1', 'type2', 'gestational', 'other'];

    protected $fillable = [
        'family_id',
        'name',
        'relation',
        'age',
        'type',
        'diabetes_type',
        'glucose_low',
        'glucose_high',
        'color',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'glucose_low' => 'integer',
            'glucose_high' => 'integer',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function device(): HasOne
    {
        return $this->hasOne(Device::class);
    }

    public function medicines(): HasMany
    {
        return $this->hasMany(Medicine::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function doseLogs(): HasMany
    {
        return $this->hasMany(DoseLog::class);
    }

    public function glucoseReadings(): HasMany
    {
        return $this->hasMany(GlucoseReading::class);
    }

    /**
     * Family id of a member id without loading the whole model (null if the member does not exist).
     */
    public static function familyIdOf(int $memberId): ?int
    {
        $familyId = static::query()->whereKey($memberId)->value('family_id');

        return $familyId === null ? null : (int) $familyId;
    }

    public function isDiabetic(): bool
    {
        return $this->type === self::TYPE_DIABETIC;
    }
}
