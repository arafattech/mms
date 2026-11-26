<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends Model
{
    use HasFactory;

    public const KIND_ORAL = 'oral';

    public const KIND_INSULIN = 'insulin';

    public const INSULIN_TYPES = ['rapid', 'short', 'intermediate', 'long', 'mixed'];

    protected $fillable = [
        'member_id',
        'name',
        'strength',
        'kind',
        'insulin_type',
        'slot',
        'instructions',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'slot' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function isInsulin(): bool
    {
        return $this->kind === self::KIND_INSULIN;
    }

    /**
     * Name with strength, for lists (e.g. "Metformin 500 mg").
     */
    public function label(): string
    {
        return trim($this->name.' '.($this->strength ?? ''));
    }
}
