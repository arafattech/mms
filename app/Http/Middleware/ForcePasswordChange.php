<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    /**
     * Send users with a temporary password to the change-password page until they pick their own.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->must_change_password) {
            return redirect()
                ->route('password.change')
                ->with('error', 'Please choose your own password before you continue.');
        }

        return $next($request);
    }
}
