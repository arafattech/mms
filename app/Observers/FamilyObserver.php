<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Family;

class FamilyObserver
{
    public function created(Family $family): void
    {
        ActivityLog::record('family.created', [
            'name' => $family->name,
        ], $family->id);
    }
}
