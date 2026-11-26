<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonTimeZone;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Device extends Model
{
    use HasFactory;

    public const MIN_SLOTS = 1;

    public const MAX_SLOTS = 6;

    public const DEFAULT_SLOTS = 4;

    public const TOKEN_LENGTH = 40;

    /**
     * Columns that change what the box must do. Changing any of them bumps schedule_version.
     *
     * @var list<string>
     */
    public const SETTING_COLUMNS = [
        'family_id',
        'member_id',
        'slot_count',
        'tz_offset_min',
        'snooze_minutes',
        'missed_after_minutes',
        'sync_interval_sec',
        'buzzer_enabled',
        'temp_monitor',
        'temp_min',
        'temp_max',
    ];

    protected $fillable = [
        'serial',
        'family_id',
        'member_id',
        'name',
        'token_hash',
        'slot_count',
        'slot_labels',
        'last_seen_at',
        'last_ip',
        'last_rssi',
        'fw_version',
        'mac',
        'last_temp_c',
        'temp_alarm',
        'time_valid',
        'schedule_version',
        'pending_command',
        'tz_offset_min',
        'snooze_minutes',
        'missed_after_minutes',
        'sync_interval_sec',
        'buzzer_enabled',
        'temp_monitor',
        'temp_min',
        'temp_max',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'slot_count' => 'integer',
            'slot_labels' => 'array',
            'last_seen_at' => 'datetime',
            'last_rssi' => 'integer',
            'last_temp_c' => 'float',
            'temp_alarm' => 'boolean',
            'time_valid' => 'boolean',
            'schedule_version' => 'integer',
            'tz_offset_min' => 'integer',
            'snooze_minutes' => 'integer',
            'missed_after_minutes' => 'integer',
            'sync_interval_sec' => 'integer',
            'buzzer_enabled' => 'boolean',
            'temp_monitor' => 'boolean',
            'temp_min' => 'float',
            'temp_max' => 'float',
        ];
    }

    /**
     * Names a compartment gets until the family renames it: the day is split in morning, noon, (evening) and night.
     *
     * @var array<int, list<string>>
     */
    public const DEFAULT_SLOT_LABELS = [
        1 => ['Morning'],
        2 => ['Morning', 'Night'],
        3 => ['Morning', 'Noon', 'Night'],
        4 => ['Morning', 'Noon', 'Evening', 'Night'],
        5 => ['Morning', 'Noon', 'Afternoon', 'Evening', 'Night'],
        6 => ['Morning', 'Noon', 'Afternoon', 'Evening', 'Night', 'Bedtime'],
    ];

    /**
     * The name of every compartment, number => name (always one per compartment).
     *
     * @return array<int, string>
     */
    public function slotLabels(): array
    {
        $defaults = self::DEFAULT_SLOT_LABELS[(int) $this->slot_count] ?? [];
        $saved = array_values((array) $this->slot_labels);
        $labels = [];

        for ($number = 1; $number <= (int) $this->slot_count; $number++) {
            $name = trim((string) ($saved[$number - 1] ?? ''));
            $labels[$number] = $name !== '' ? $name : ($defaults[$number - 1] ?? "Compartment {$number}");
        }

        return $labels;
    }

    public function slotLabel(int $number): string
    {
        return $this->slotLabels()[$number] ?? "Compartment {$number}";
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(DeviceEvent::class);
    }

    /**
     * SHA-256 hash of a plain device token (what is stored in token_hash).
     */
    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public static function generatePlainToken(): string
    {
        return Str::random(self::TOKEN_LENGTH);
    }

    public static function findByPlainToken(string $plainToken): ?self
    {
        return static::query()->where('token_hash', self::hashToken($plainToken))->first();
    }

    /**
     * Next free serial in the SMMS-0001 sequence.
     */
    public static function suggestSerial(): string
    {
        $highest = 0;

        foreach (static::query()->where('serial', 'like', 'SMMS-%')->pluck('serial') as $serial) {
            if (preg_match('/^SMMS-(\d+)$/', $serial, $matches)) {
                $highest = max($highest, (int) $matches[1]);
            }
        }

        return sprintf('SMMS-%04d', $highest + 1);
    }

    /**
     * Create a new token, store only its hash on this model (not saved) and return the plain token.
     */
    public function issueToken(): string
    {
        $plain = self::generatePlainToken();
        $this->token_hash = self::hashToken($plain);

        return $plain;
    }

    /**
     * Increment schedule_version in the database without firing model events.
     */
    public static function bumpScheduleVersionWhere(string $column, int|array|null $value): void
    {
        if ($value === null || $value === []) {
            return;
        }

        static::query()->whereIn($column, (array) $value)->increment('schedule_version');
    }

    public static function bumpForMember(int|array|null $memberId): void
    {
        static::bumpScheduleVersionWhere('member_id', $memberId);
    }

    public function isOnline(): bool
    {
        if ($this->last_seen_at === null) {
            return false;
        }

        return $this->last_seen_at->gte(now()->subSeconds(3 * max(1, (int) $this->sync_interval_sec)));
    }

    public function lastSeenText(): string
    {
        return $this->last_seen_at === null ? 'never' : $this->last_seen_at->diffForHumans();
    }

    /**
     * Storage temperature in plain words, with the chip colour (used on the Boxes and Diabetes pages).
     *
     * @return array{tone: string, text: string}
     */
    public function temperatureState(): array
    {
        if ($this->temp_alarm) {
            return ['tone' => 'red', 'text' => 'Alarm'];
        }

        if (! $this->temp_monitor) {
            return ['tone' => 'gray', 'text' => 'Not watched'];
        }

        if ($this->last_temp_c === null) {
            return ['tone' => 'gray', 'text' => 'No reading yet'];
        }

        $inRange = $this->last_temp_c >= $this->temp_min && $this->last_temp_c <= $this->temp_max;

        return $inRange ? ['tone' => 'green', 'text' => 'In range'] : ['tone' => 'red', 'text' => 'Out of range'];
    }

    public function localTimezone(): CarbonTimeZone
    {
        return CarbonTimeZone::createFromMinuteOffset((int) $this->tz_offset_min);
    }

    public function toLocal(CarbonInterface $time): Carbon
    {
        return Carbon::instance($time)->setTimezone($this->localTimezone());
    }

    public function localNow(): Carbon
    {
        return Carbon::now($this->localTimezone());
    }
}
