<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PasswordController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('auth.password', [
            'layout' => $user->isSuperAdmin() ? 'layouts.admin' : 'layouts.app',
            'forced' => $user->must_change_password,
        ]);
    }

    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        // The "hashed" cast on User hashes the new password.
        $user->forceFill([
            'password' => $request->input('password'),
            'must_change_password' => false,
        ])->save();

        $request->session()->regenerate();

        return redirect($user->homeUrl())->with('success', 'Your password was changed.');
    }
}
