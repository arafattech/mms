<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Family;
use App\Models\User;
use App\Support\TempPassword;
use Illuminate\Support\Facades\DB;

/**
 * Creates family accounts and owner logins for the company. Used by the admin "new family"
 * form and by "approve account request".
 */
class FamilyProvisioner
{
    /**
     * Create a family and its owner login in one go. The owner must change the password at first login.
     *
     * @param  array{name: string, phone?: ?string, address?: ?string, notes?: ?string}  $family
     * @param  array{name: string, email: string}  $owner
     * @return array{family: Family, owner: User, password: string} the plain temporary password is returned once, never stored
     */
    public function create(array $family, array $owner, ?string $password = null): array
    {
        $password = ($password === null || $password === '') ? TempPassword::generate() : $password;

        return DB::transaction(function () use ($family, $owner, $password) {
            $newFamily = Family::query()->create([
                'name' => $family['name'],
                'phone' => $family['phone'] ?? null,
                'address' => $family['address'] ?? null,
                'notes' => $family['notes'] ?? null,
                'active' => true,
            ]);

            $newOwner = User::query()->create([
                'name' => $owner['name'],
                'email' => strtolower($owner['email']),
                'password' => $password,
                'role' => User::ROLE_FAMILY_OWNER,
                'family_id' => $newFamily->id,
                'active' => true,
                'must_change_password' => true,
            ]);

            return ['family' => $newFamily, 'owner' => $newOwner, 'password' => $password];
        });
    }

    /**
     * A login for a relative (role family_user). They must change the password at first login.
     *
     * @return array{user: User, password: string} the plain temporary password is returned once, never stored
     */
    public function createRelative(Family $family, string $name, string $email, ?string $password = null): array
    {
        $password = ($password === null || $password === '') ? TempPassword::generate() : $password;

        $user = User::query()->create([
            'name' => $name,
            'email' => strtolower($email),
            'password' => $password,
            'role' => User::ROLE_FAMILY_USER,
            'family_id' => $family->id,
            'active' => true,
            'must_change_password' => true,
        ]);

        return ['user' => $user, 'password' => $password];
    }

    /**
     * New temporary password for any login; ends that user's open sessions.
     *
     * @return string the plain temporary password (shown once)
     */
    public function resetPassword(User $user): string
    {
        $password = TempPassword::generate();

        $user->forceFill(['password' => $password, 'must_change_password' => true])->save();
        $this->forgetSessions($user);

        ActivityLog::record('login.password_reset', ['email' => $user->email], $user->family_id);

        return $password;
    }

    /**
     * Give the owner a new temporary password and end their open sessions.
     *
     * @return array{owner: User, password: string}
     */
    public function resetOwnerPassword(Family $family): array
    {
        $owner = $family->owner()->firstOrFail();
        $password = TempPassword::generate();

        $owner->forceFill([
            'password' => $password,
            'must_change_password' => true,
        ])->save();

        $this->forgetSessions($owner);

        ActivityLog::record('family.owner_password_reset', [
            'email' => $owner->email,
        ], $family->id);

        return ['owner' => $owner, 'password' => $password];
    }

    /**
     * Sign a user out everywhere (works with the database session driver used by this app).
     */
    public function forgetSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
