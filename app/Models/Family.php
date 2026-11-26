<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Family extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'address',
        'active',
        'notes',
    ];

    /**
     * The Wi-Fi password never leaves the server by accident (JSON, logs).
     *
     * @var list<string>
     */
    protected $hidden = ['wifi_password'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'wifi_password' => 'encrypted',
        ];
    }

    public function hasWifi(): bool
    {
        return $this->wifi_ssid !== null && $this->wifi_ssid !== '';
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->where('role', User::ROLE_FAMILY_OWNER);
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function hasDiabeticMember(): bool
    {
        return $this->members()->where('type', Member::TYPE_DIABETIC)->exists();
    }
}
