<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait ChecksFamily
{
    /**
     * Medical data is for family logins only. The company super admin is always refused
     * (privacy: the company sees device and dose counts, never medicine details).
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isFamilyMember() ? null : false;
    }

    protected function inSameFamily(User $user, int|string|null $familyId): bool
    {
        return $familyId !== null
            && $user->family_id !== null
            && (int) $user->family_id === (int) $familyId;
    }
}
