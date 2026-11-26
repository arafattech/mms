<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Contracts\View\View;

class AdminLoginController extends BaseLoginController
{
    public function show(): View
    {
        return view('auth.admin-login');
    }

    protected function allowedRoles(): array
    {
        return [User::ROLE_SUPER_ADMIN];
    }

    protected function bucket(): string
    {
        return 'admin-login';
    }
}
