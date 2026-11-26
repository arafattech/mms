<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_FAMILY_OWNER = 'family_owner';

    public const ROLE_FAMILY_USER = 'family_user';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'family_id',
        'active',
        'must_change_password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isFamilyOwner(): bool
    {
        return $this->role === self::ROLE_FAMILY_OWNER;
    }

    public function isFamilyUser(): bool
    {
        return $this->role === self::ROLE_FAMILY_USER;
    }

    /**
     * True for family_owner and family_user (anyone who belongs to a family).
     */
    public function isFamilyMember(): bool
    {
        return $this->isFamilyOwner() || $this->isFamilyUser();
    }

    /**
     * Where this user lands after login: /admin for the company, /dashboard for families.
     */
    public function homeUrl(): string
    {
        return $this->isSuperAdmin() ? route('admin.dashboard') : route('dashboard');
    }
}
