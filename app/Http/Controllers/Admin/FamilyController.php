<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFamilyRequest;
use App\Http\Requests\Admin\UpdateFamilyRequest;
use App\Http\Requests\Admin\UpdateFamilyWifiRequest;
use App\Models\ActivityLog;
use App\Models\Family;
use App\Services\DoseSummary;
use App\Services\FamilyProvisioner;
use App\Support\TempPassword;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FamilyController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $families = Family::query()
            ->with(['owner', 'devices'])
            ->withCount('members')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';

                $query->where(function ($query) use ($like) {
                    $query->where('name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhereHas('users', fn ($users) => $users
                            ->where('email', 'like', $like)
                            ->orWhere('name', 'like', $like));
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.families.index', ['families' => $families, 'search' => $search]);
    }

    public function create(): View
    {
        return view('admin.families.create', ['suggestedPassword' => TempPassword::generate()]);
    }

    public function store(StoreFamilyRequest $request, FamilyProvisioner $provisioner): RedirectResponse
    {
        $result = $provisioner->create(
            [
                'name' => $request->input('family_name'),
                'phone' => $request->input('phone'),
                'address' => $request->input('address'),
                'notes' => $request->input('notes'),
            ],
            [
                'name' => $request->input('owner_name'),
                'email' => $request->input('owner_email'),
            ],
            $request->input('password')
        );

        return redirect()
            ->route('admin.families.show', $result['family'])
            ->with('success', 'Family account created.')
            ->with('credentials', $this->credentials($result['family'], $result['owner']->name, $result['owner']->email, $result['password']));
    }

    public function show(Family $family, DoseSummary $summary): View
    {
        $family->load(['users' => fn ($query) => $query->orderByRaw("role = 'family_owner' desc")->orderBy('name'), 'devices']);

        $memberIds = $family->members()->pluck('id')->all();

        return view('admin.families.show', [
            'family' => $family,
            'owner' => $family->users->firstWhere('role', 'family_owner'),
            'memberCount' => count($memberIds),
            'doses' => $summary->forMembers($memberIds, now()->subDays(7), now()),
        ]);
    }

    public function edit(Family $family): View
    {
        return view('admin.families.edit', ['family' => $family, 'owner' => $family->owner]);
    }

    public function update(UpdateFamilyRequest $request, Family $family): RedirectResponse
    {
        $family->update([
            'name' => $request->input('family_name'),
            'phone' => $request->input('phone'),
            'address' => $request->input('address'),
            'notes' => $request->input('notes'),
        ]);

        $family->owner?->update([
            'name' => $request->input('owner_name'),
            'email' => $request->input('owner_email'),
        ]);

        return redirect()->route('admin.families.show', $family)->with('success', 'Family details saved.');
    }

    /**
     * Delete a family for good: logins, members, medicines, dose history and glucose readings go with it.
     * Its boxes are not deleted: they go back to stock, and each box is told its schedules are gone.
     * The company must type the family name, because this can not be undone.
     */
    public function destroy(Request $request, Family $family, FamilyProvisioner $provisioner): RedirectResponse
    {
        $typed = mb_strtolower(trim((string) $request->input('confirm_name')));

        if ($typed === '' || $typed !== mb_strtolower(trim($family->name))) {
            return back()->with('error', 'The name you typed does not match, so nothing was deleted. Type the family name exactly to delete it.');
        }

        $name = $family->name;
        $familyId = $family->id;
        $boxes = $family->devices()->count();

        DB::transaction(function () use ($family, $provisioner) {
            // Through the model, so every box gets a new schedule_version and the activity log is written.
            foreach ($family->devices()->get() as $device) {
                $device->update(['family_id' => null, 'member_id' => null]);
            }

            foreach ($family->users()->get() as $user) {
                $provisioner->forgetSessions($user);
            }

            // Users, members, medicines, dose times, doses and glucose readings are removed by the database (cascade).
            $family->delete();
        });

        ActivityLog::record('family.deleted', ['name' => $name, 'boxes_back_in_stock' => $boxes], null);

        return redirect()->route('admin.families.index')->with('success', "Family {$name} was deleted"
            .($boxes > 0 ? ". {$boxes} ".\Illuminate\Support\Str::plural('box', $boxes).' went back to stock.' : '.'));
    }

    /**
     * The family's home Wi-Fi. Every box of the family gets it with its next sync.
     */
    public function wifi(UpdateFamilyWifiRequest $request, Family $family): RedirectResponse
    {
        $ssid = (string) $request->input('wifi_ssid');

        if ($ssid === '') {
            $family->forceFill(['wifi_ssid' => null, 'wifi_password' => null])->save();
            ActivityLog::record('family.wifi_removed', ['name' => $family->name], $family->id);

            return back()->with('success', 'Home Wi-Fi removed. The boxes keep the Wi-Fi they already use.');
        }

        $family->forceFill([
            'wifi_ssid' => $ssid,
            'wifi_password' => (string) $request->input('wifi_password') ?: null,
        ])->save();

        // Only THAT it was set. The name and password are never written to the activity log.
        ActivityLog::record('family.wifi_updated', ['name' => $family->name], $family->id);

        return back()->with('success', 'Home Wi-Fi saved. The boxes of this family pick it up at their next check-in (within a minute or two).');
    }

    /**
     * Switch a family on or off. While off, its logins cannot use the site and its boxes get 403.
     */
    public function toggle(Family $family): RedirectResponse
    {
        $family->update(['active' => ! $family->active]);

        ActivityLog::record($family->active ? 'family.activated' : 'family.deactivated', [
            'name' => $family->name,
        ], $family->id);

        return back()->with(
            'success',
            $family->active
                ? 'Family is switched on again.'
                : 'Family is switched off. Its logins and boxes are blocked until you switch it on.'
        );
    }

    public function resetPassword(Family $family, FamilyProvisioner $provisioner): RedirectResponse
    {
        try {
            $result = $provisioner->resetOwnerPassword($family);
        } catch (ModelNotFoundException) {
            return back()->with('error', 'This family has no owner login to reset.');
        }

        return redirect()
            ->route('admin.families.show', $family)
            ->with('success', 'A new temporary password was made. The owner must change it at the next login.')
            ->with('credentials', $this->credentials($family, $result['owner']->name, $result['owner']->email, $result['password']));
    }

    /**
     * Login details shown ONCE on the next page (flash data), never stored in plain text.
     *
     * @return array<string, string>
     */
    private function credentials(Family $family, string $name, string $email, string $password): array
    {
        return [
            'family' => $family->name,
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'login_url' => route('login'),
        ];
    }
}
