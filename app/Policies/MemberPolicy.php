<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;
use App\Policies\Concerns\ChecksFamily;

class MemberPolicy
{
    use ChecksFamily;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Member $member): bool
    {
        return $this->inSameFamily($user, $member->family_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Member $member): bool
    {
        return $this->inSameFamily($user, $member->family_id);
    }

    /**
     * Only the family owner may delete a member.
     */
    public function delete(User $user, Member $member): bool
    {
        return $user->isFamilyOwner() && $this->inSameFamily($user, $member->family_id);
    }
}
