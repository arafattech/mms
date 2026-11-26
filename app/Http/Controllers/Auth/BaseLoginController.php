<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

abstract class BaseLoginController extends Controller
{
    protected const MAX_ATTEMPTS = 5;

    protected const DECAY_SECONDS = 60;

    /**
     * Roles that may sign in on this login page.
     *
     * @return list<string>
     */
    abstract protected function allowedRoles(): array;

    /**
     * Name of this login page, used to keep rate-limit buckets separate.
     */
    abstract protected function bucket(): string;

    public function store(LoginRequest $request): RedirectResponse
    {
        $key = $this->bucket().'|'.$request->input('email').'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => "Too many tries. Please wait {$seconds} seconds and try again.",
            ]);
        }

        $user = User::query()->where('email', $request->input('email'))->first();

        // Same message for "no such user", "wrong password" and "wrong login page",
        // so nobody can find out which accounts exist or that an admin page exists.
        if ($user === null
            || ! Hash::check((string) $request->input('password'), $user->password)
            || ! in_array($user->role, $this->allowedRoles(), true)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'Wrong email or password.',
            ]);
        }

        if (! $user->active) {
            throw ValidationException::withMessages([
                'email' => 'This login is switched off. Please contact support.',
            ]);
        }

        if ($user->isFamilyMember() && ($user->family === null || ! $user->family->active)) {
            throw ValidationException::withMessages([
                'email' => 'This family account is switched off. Please contact support.',
            ]);
        }

        RateLimiter::clear($key);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended($user->homeUrl());
    }
}
