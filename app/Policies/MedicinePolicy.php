<?php

namespace App\Policies;

use App\Models\Medicine;
use App\Models\User;
use App\Policies\Concerns\ChecksFamily;

class MedicinePolicy
{
    use ChecksFamily;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Medicine $medicine): bool
    {
        return $this->inSameFamily($user, $medicine->member?->family_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Medicine $medicine): bool
    {
        return $this->inSameFamily($user, $medicine->member?->family_id);
    }

    public function delete(User $user, Medicine $medicine): bool
    {
        return $this->inSameFamily($user, $medicine->member?->family_id);
    }
}
