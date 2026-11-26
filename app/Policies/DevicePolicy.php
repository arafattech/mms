<?php

namespace App\Policies;

use App\Models\Device;
use App\Models\User;
use App\Policies\Concerns\ChecksFamily;

class DevicePolicy
{
    use ChecksFamily;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Device $device): bool
    {
        return $this->inSameFamily($user, $device->family_id);
    }

    /**
     * Change box settings.
     */
    public function update(User $user, Device $device): bool
    {
        return $this->inSameFamily($user, $device->family_id);
    }

    /**
     * Give a box to a member.
     */
    public function assign(User $user, Device $device): bool
    {
        return $this->inSameFamily($user, $device->family_id);
    }

    /**
     * Take a box away from a member. Owner only.
     */
    public function unassign(User $user, Device $device): bool
    {
        return $user->isFamilyOwner() && $this->inSameFamily($user, $device->family_id);
    }

    /**
     * "Test box" button (beep + LED chase).
     */
    public function test(User $user, Device $device): bool
    {
        return $this->inSameFamily($user, $device->family_id);
    }
}
