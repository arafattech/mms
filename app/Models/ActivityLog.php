<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'family_id',
        'action',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }

    /**
     * Action groups (the part of the action before the dot) for the admin filter.
     *
     * @var array<string, string>
     */
    public const GROUPS = [
        'family' => 'Families',
        'login' => 'Logins',
        'device' => 'Boxes',
        'request' => 'Account requests',
        'member' => 'Members',
        'medicine' => 'Medicines',
        'schedule' => 'Schedules',
    ];

    /**
     * Groups that touch medical data. The company sees THAT it happened, never the details.
     *
     * @var list<string>
     */
    public const MEDICAL_GROUPS = ['member', 'medicine', 'schedule'];

    /**
     * Plain-language text for each action.
     *
     * @var array<string, string>
     */
    public const LABELS = [
        'family.created' => 'Family account created',
        'family.activated' => 'Family switched on',
        'family.deactivated' => 'Family switched off',
        'family.owner_password_reset' => 'Owner password reset',
        'family.deleted' => 'Family deleted',
        'family.wifi_updated' => 'Home Wi-Fi set for the boxes',
        'family.wifi_removed' => 'Home Wi-Fi removed',
        'login.created' => 'Login created',
        'login.disabled' => 'Login switched off',
        'login.enabled' => 'Login switched on',
        'login.password_reset' => 'Login password reset',
        'device.created' => 'Box created',
        'device.assigned' => 'Box assigned or moved',
        'device.token_regenerated' => 'Device token regenerated',
        'device.deleted' => 'Box deleted',
        'request.approved' => 'Account request approved',
        'request.rejected' => 'Account request rejected',
        'member.created' => 'Member added',
        'member.deleted' => 'Member removed',
        'medicine.created' => 'Medicine added',
        'medicine.updated' => 'Medicine changed',
        'medicine.deleted' => 'Medicine removed',
        'schedule.created' => 'Dose time added',
        'schedule.updated' => 'Dose time changed',
        'schedule.deleted' => 'Dose time removed',
    ];

    public function group(): string
    {
        return explode('.', $this->action, 2)[0];
    }

    public function label(): string
    {
        return self::LABELS[$this->action] ?? $this->action;
    }

    /**
     * Details as short text for the company admin. Empty for medical actions (privacy).
     */
    public function companyDetails(): string
    {
        if (in_array($this->group(), self::MEDICAL_GROUPS, true) || empty($this->details)) {
            return '';
        }

        return collect($this->details)
            ->reject(fn ($value) => $value === null || is_array($value))
            ->map(fn ($value, $key) => str_replace('_', ' ', $key).': '.$value)
            ->implode(' · ');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * Write one audit row. The acting user is taken from the current session (null in console/API).
     *
     * @param  array<string, mixed>  $details
     */
    public static function record(string $action, array $details = [], ?int $familyId = null): self
    {
        $user = Auth::user();

        return static::query()->create([
            'user_id' => $user?->getAuthIdentifier(),
            'family_id' => $familyId ?? $user?->family_id,
            'action' => $action,
            'details' => $details === [] ? null : $details,
        ]);
    }
}
