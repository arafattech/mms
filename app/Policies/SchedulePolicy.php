<?php

namespace App\Policies;

use App\Models\Schedule;
use App\Models\User;
use App\Policies\Concerns\ChecksFamily;

class SchedulePolicy
{
    use ChecksFamily;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Schedule $schedule): bool
    {
        return $this->inSameFamily($user, $schedule->member?->family_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Schedule $schedule): bool
    {
        return $this->inSameFamily($user, $schedule->member?->family_id);
    }

    public function delete(User $user, Schedule $schedule): bool
    {
        return $this->inSameFamily($user, $schedule->member?->family_id);
    }
}
