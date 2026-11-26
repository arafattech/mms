<?php

namespace App\Http\Controllers\Family;

use App\Http\Controllers\Controller;
use App\Http\Requests\Family\StoreRelativeLoginRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\FamilyProvisioner;
use App\Support\TempPassword;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Family logins (owner only): make a login for a relative, switch it off or on, give a new temporary password.
 * Policy: FamilyLoginPolicy (registered for the User model).
 */
class RelativeLoginController extends Controller
{
    public function __construct(private readonly FamilyProvisioner $provisioner)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        return view('family.logins.index', [
            'logins' => User::query()
                ->where('family_id', $request->user()->family_id)
                ->orderByRaw("role = 'family_owner' desc")
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('family.logins.create', ['suggestedPassword' => TempPassword::generate()]);
    }

    public function store(StoreRelativeLoginRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $result = $this->provisioner->createRelative(
            $request->user()->family,
            $request->input('name'),
            $request->input('email'),
            $request->input('password')
        );

        return redirect()
            ->route('logins.index')
            ->with('success', "A login was made for {$result['user']->name}.")
            ->with('credentials', $this->credentials($request->user()->family->name, $result['user'], $result['password']));
    }

    /**
     * Switch a relative's login off (they are logged out at once) or on again.
     */
    public function toggle(User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $user->update(['active' => ! $user->active]);

        if (! $user->active) {
            $this->provisioner->forgetSessions($user);
        }

        ActivityLog::record($user->active ? 'login.enabled' : 'login.disabled', ['email' => $user->email], $user->family_id);

        return back()->with(
            'success',
            $user->active
                ? "{$user->name} can log in again."
                : "{$user->name}'s login is switched off. They are logged out and cannot log in until you switch it on."
        );
    }

    /**
     * A new temporary password, for a relative who forgot theirs.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $password = $this->provisioner->resetPassword($user);

        return redirect()
            ->route('logins.index')
            ->with('success', "A new temporary password was made for {$user->name}. They must change it at the next login.")
            ->with('credentials', $this->credentials($request->user()->family->name, $user, $password));
    }

    /**
     * @return array<string, string>
     */
    private function credentials(string $family, User $user, string $password): array
    {
        return [
            'family' => $family,
            'name' => $user->name,
            'email' => $user->email,
            'password' => $password,
            'login_url' => route('login'),
            'intro' => "Here is your login for the {$family} SmartMMS account.",
        ];
    }
}
