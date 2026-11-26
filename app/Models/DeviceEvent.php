<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceEvent extends Model
{
    use HasFactory;

    public const TYPE_CONFIRMED = 'confirmed';

    public const TYPE_SNOOZED = 'snoozed';

    public const TYPE_MISSED = 'missed';

    public const TYPES = [self::TYPE_CONFIRMED, self::TYPE_SNOOZED, self::TYPE_MISSED];

    protected $fillable = [
        'device_id',
        'uid',
        'type',
        'schedule_id',
        'scheduled_for',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'schedule_id' => 'integer',
            'scheduled_for' => 'datetime',
            'occurred_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
