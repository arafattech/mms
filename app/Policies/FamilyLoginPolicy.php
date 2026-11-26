<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\ChecksFamily;

/**
 * Who may manage the family's relative logins. Registered for the User model in AppServiceProvider.
 * Only the family owner, and only for family_user logins of the same family (never the owner, never self).
 */
class FamilyLoginPolicy
{
    use ChecksFamily;

    public function viewAny(User $user): bool
    {
        return $user->isFamilyOwner();
    }

    public function create(User $user): bool
    {
        return $user->isFamilyOwner();
    }

    public function update(User $user, User $target): bool
    {
        return $this->manages($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        return $this->manages($user, $target);
    }

    private function manages(User $user, User $target): bool
    {
        return $user->isFamilyOwner()
            && $target->isFamilyUser()
            && $user->isNot($target)
            && $this->inSameFamily($user, $target->family_id);
    }
}
