<?php

namespace App\Http\Controllers\Family;

use App\Http\Controllers\Controller;
use App\Http\Requests\Family\UpdateBoxSettingsRequest;
use App\Models\Device;
use App\Models\Member;
use App\Support\TimezoneOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BoxController extends Controller
{
    /**
     * All boxes of the family with live status, plus the "connect your box" and light guides.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Device::class);

        $boxes = Device::query()
            ->where('family_id', $request->user()->family_id)
            ->with('member')
            ->orderBy('serial')
            ->get();

        return view('family.boxes.index', [
            'boxes' => $boxes,
            'freeMembers' => $this->membersWithoutBox($request),
        ]);
    }

    public function edit(Device $device): View
    {
        $this->authorize('update', $device);

        return view('family.boxes.edit', [
            'device' => $device->load('member'),
            'timezones' => TimezoneOptions::forCurrent($device->tz_offset_min),
        ]);
    }

    public function update(UpdateBoxSettingsRequest $request, Device $device): RedirectResponse
    {
        $this->authorize('update', $device);

        // DeviceObserver raises schedule_version when a setting changes, so the box reads the new values at its next sync.
        $device->update($request->settings() + ['slot_labels' => $request->slotLabels()]);

        return redirect()
            ->route('boxes.index')
            ->with('success', "Settings saved. {$device->serial} will use them within {$device->sync_interval_sec} seconds.");
    }

    /**
     * Give a box to a member who has none.
     */
    public function assign(Request $request, Device $device): RedirectResponse
    {
        $this->authorize('assign', $device);

        $data = $request->validate([
            'member_id' => [
                'required', 'integer',
                Rule::exists('members', 'id')->where('family_id', $request->user()->family_id),
            ],
        ], [
            'member_id.required' => 'Please choose who gets this box.',
            'member_id.exists' => 'Please choose one of your family members.',
        ]);

        $member = Member::query()->findOrFail($data['member_id']);

        if (Device::query()->where('member_id', $member->id)->exists()) {
            return back()->with('error', "{$member->name} already has a box.");
        }

        $device->update(['member_id' => $member->id]);

        return back()->with('success', "{$device->serial} now belongs to {$member->name}.");
    }

    /**
     * Take the box away from its member (owner only). The box stays with the family.
     */
    public function unassign(Device $device): RedirectResponse
    {
        $this->authorize('unassign', $device);

        $name = $device->member?->name;
        $device->update(['member_id' => null]);

        return back()->with('success', $name !== null
            ? "{$device->serial} is no longer {$name}'s box. You can give it to someone else."
            : "{$device->serial} had no member.");
    }

    /**
     * "Test box": the box beeps and chases all its compartment lights at its next sync.
     */
    public function test(Device $device): RedirectResponse
    {
        $this->authorize('test', $device);

        $device->update(['pending_command' => 'test']);

        return back()->with(
            'success',
            "Test sent. The box will beep and chase its lights within {$device->sync_interval_sec} seconds."
        );
    }

    /**
     * Members of the family who do not have a box yet.
     *
     * @return Collection<int, Member>
     */
    private function membersWithoutBox(Request $request)
    {
        return Member::query()
            ->where('family_id', $request->user()->family_id)
            ->whereDoesntHave('device')
            ->orderBy('id')
            ->get();
    }
}
