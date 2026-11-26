<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Contracts\View\View;

class FamilyLoginController extends BaseLoginController
{
    public function show(): View
    {
        return view('auth.login');
    }

    protected function allowedRoles(): array
    {
        return [User::ROLE_FAMILY_OWNER, User::ROLE_FAMILY_USER];
    }

    protected function bucket(): string
    {
        return 'family-login';
    }
}
