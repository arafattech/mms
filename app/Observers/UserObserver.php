<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\User;

class UserObserver
{
    public function created(User $user): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        ActivityLog::record('login.created', [
            'email' => $user->email,
            'role' => $user->role,
        ], $user->family_id);
    }
}
