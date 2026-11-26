<?php

namespace App\Http\Controllers\Family;

use App\Http\Controllers\Controller;
use App\Http\Requests\Family\SaveMemberRequest;
use App\Models\Device;
use App\Models\Member;
use App\Support\MemberColors;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Member::class);

        $members = Member::query()
            ->where('family_id', $request->user()->family_id)
            ->with('device')
            ->orderBy('id')
            ->get();

        return view('family.members.index', ['members' => $members]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Member::class);

        return view('family.members.create', [
            'member' => new Member(['color' => MemberColors::DEFAULT, 'glucose_low' => 70, 'glucose_high' => 180]),
            'boxes' => $this->availableBoxes($request, null),
            'currentBoxId' => null,
        ]);
    }

    public function store(SaveMemberRequest $request): RedirectResponse
    {
        $this->authorize('create', Member::class);

        $member = DB::transaction(function () use ($request) {
            $member = new Member($this->attributes($request));
            $member->family_id = $request->user()->family_id;
            $member->save();

            $this->syncBox($request, $member);

            return $member;
        });

        return redirect()
            ->route('members.index')
            ->with('success', "{$member->name} was added.");
    }

    public function edit(Request $request, Member $member): View
    {
        $this->authorize('update', $member);

        return view('family.members.edit', [
            'member' => $member,
            'boxes' => $this->availableBoxes($request, $member),
            'currentBoxId' => Device::query()->where('member_id', $member->id)->value('id'),
        ]);
    }

    public function update(SaveMemberRequest $request, Member $member): RedirectResponse
    {
        $this->authorize('update', $member);

        DB::transaction(function () use ($request, $member) {
            $member->update($this->attributes($request, $member));

            $this->syncBox($request, $member);
        });

        return redirect()
            ->route('members.index')
            ->with('success', "{$member->name} was saved.");
    }

    public function destroy(Member $member): RedirectResponse
    {
        $this->authorize('delete', $member);

        $name = $member->name;
        $member->delete();

        return redirect()
            ->route('members.index')
            ->with('success', "{$name} was removed with all their medicines and history. Their box is free to use again.");
    }

    /**
     * The family's boxes that can be given to this member: not used by anyone else (plus the member's own box).
     *
     * @return Collection<int, Device>
     */
    private function availableBoxes(Request $request, ?Member $member)
    {
        return Device::query()
            ->where('family_id', $request->user()->family_id)
            ->where(function ($query) use ($member) {
                $query->whereNull('member_id');

                if ($member !== null) {
                    $query->orWhere('member_id', $member->id);
                }
            })
            ->orderBy('serial')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveMemberRequest $request, ?Member $member = null): array
    {
        $attributes = [
            'name' => $request->input('name'),
            'relation' => $request->input('relation'),
            'age' => $request->input('age'),
            'color' => $request->input('color'),
            'notes' => $request->input('notes'),
            'type' => $request->isDiabetic() ? Member::TYPE_DIABETIC : Member::TYPE_GENERAL,
            'diabetes_type' => $request->isDiabetic() ? $request->input('diabetes_type') : null,
        ];

        // Targets are only changed for a diabetic member; a general member keeps what was saved before.
        if ($request->isDiabetic()) {
            $attributes['glucose_low'] = (int) ($request->input('glucose_low') ?: 70);
            $attributes['glucose_high'] = (int) ($request->input('glucose_high') ?: 180);
        }

        return $attributes;
    }

    /**
     * Give the chosen box to the member. Taking a box away or swapping it is for the owner only
     * (DevicePolicy::unassign); any family login may give a free box to a member who has none.
     */
    private function syncBox(SaveMemberRequest $request, Member $member): void
    {
        $chosen = $request->input('device_id') !== null ? (int) $request->input('device_id') : null;
        $current = Device::query()->where('member_id', $member->id)->first();

        if ($current !== null && $current->id === $chosen) {
            return;
        }

        if ($current !== null) {
            $this->authorize('unassign', $current);
            $current->update(['member_id' => null]);
        }

        if ($chosen !== null) {
            $device = Device::query()->findOrFail($chosen);
            $this->authorize('assign', $device);
            $device->update(['member_id' => $member->id]);
        }
    }
}
