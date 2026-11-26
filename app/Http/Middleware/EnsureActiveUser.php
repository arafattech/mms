<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    /**
     * Log out users whose login was switched off, or whose family was deactivated.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $message = null;

        if (! $user->active) {
            $message = 'This login is switched off. Please contact support.';
        } elseif ($user->isFamilyMember() && ($user->family === null || ! $user->family->active)) {
            $message = 'This family account is switched off. Please contact support.';
        }

        if ($message === null) {
            return $next($request);
        }

        $loginRoute = $user->isSuperAdmin() ? 'admin.login' : 'login';

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($loginRoute)->with('error', $message);
    }
}
