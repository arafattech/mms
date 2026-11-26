<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignDeviceRequest;
use App\Http\Requests\Admin\StoreDeviceRequest;
use App\Models\Device;
use App\Http\Requests\Admin\UpdateDeviceRequest;
use App\Models\Family;
use App\Services\DoseSummary;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class DeviceController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('status', 'all');

        $devices = Device::query()
            ->with('family')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';

                $query->where(function ($query) use ($like) {
                    $query->where('serial', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhereHas('family', fn ($family) => $family->where('name', 'like', $like));
                });
            })
            ->when($filter === 'stock', fn ($query) => $query->whereNull('family_id'))
            ->when(in_array($filter, ['assigned', 'online', 'offline'], true), fn ($query) => $query->whereNotNull('family_id'))
            ->orderBy('serial')
            ->get();

        // "Online" depends on each box's own sync interval, so it is decided here, not in SQL.
        if ($filter === 'online') {
            $devices = $devices->filter(fn (Device $device) => $device->isOnline());
        } elseif ($filter === 'offline') {
            $devices = $devices->reject(fn (Device $device) => $device->isOnline());
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            $devices->forPage($page, self::PER_PAGE)->values(),
            $devices->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.devices.index', [
            'devices' => $paginator,
            'search' => $search,
            'filter' => $filter,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.devices.create', [
            'suggestedSerial' => Device::suggestSerial(),
            'families' => Family::query()->where('active', true)->orderBy('name')->get(['id', 'name']),
            'selectedFamily' => $request->query('family'),
        ]);
    }

    public function store(StoreDeviceRequest $request): RedirectResponse
    {
        $device = new Device([
            'serial' => $request->input('serial'),
            'name' => $request->input('name'),
            'slot_count' => $request->integer('slot_count'),
            'family_id' => $request->input('family_id'),
        ]);

        // Only the hash is saved. The plain token is shown once, on the next page.
        $plainToken = $device->issueToken();
        $device->save();

        return redirect()
            ->route('admin.devices.show', $device)
            ->with('success', 'Box created. Copy or print the device token now, it will not be shown again.')
            ->with('device_token', $plainToken);
    }

    public function edit(Device $device): View
    {
        return view('admin.devices.edit', ['device' => $device->load('family', 'member')]);
    }

    public function update(UpdateDeviceRequest $request, Device $device): RedirectResponse
    {
        // A changed number of compartments raises schedule_version (DeviceObserver), so the box reads it at its next sync.
        $device->update([
            'serial' => $request->input('serial'),
            'name' => $request->input('name'),
            'slot_count' => $request->integer('slot_count'),
        ]);

        return redirect()->route('admin.devices.show', $device)->with('success', 'Box details saved.');
    }

    public function show(Device $device, DoseSummary $summary): View
    {
        // The token is on screen once. Hand it on for exactly ONE more page, the printable setup
        // sheet. A reload of this page finds nothing left to show.
        $token = session('device_token');

        if ($token !== null) {
            session()->flash('sheet_token', $token);
        }

        $device->load('family');

        return view('admin.devices.show', [
            'device' => $device,
            'token' => $token,
            'families' => Family::query()->where('active', true)->orderBy('name')->get(['id', 'name']),
            'doses' => $device->member_id === null
                ? null
                : $summary->forMembers([$device->member_id], now()->subDays(7), now()),
        ]);
    }

    public function sheet(Device $device): View
    {
        $device->load('family');

        return view('admin.devices.sheet', [
            'device' => $device,
            'token' => session('sheet_token'),
            'websiteAddress' => config('smartmms.website_address'),
        ]);
    }

    public function assign(AssignDeviceRequest $request, Device $device): RedirectResponse
    {
        // The observer removes the old member link when the family changes and bumps schedule_version.
        $device->update(['family_id' => $request->input('family_id')]);

        return back()->with(
            'success',
            $device->family_id === null ? 'Box is back in stock (not assigned to a family).' : 'Box assigned to the family.'
        );
    }

    public function regenerate(Device $device): RedirectResponse
    {
        $plainToken = $device->issueToken();
        $device->save();

        return redirect()
            ->route('admin.devices.show', $device)
            ->with('success', 'New device token made. The old token stopped working. Copy or print the new one now.')
            ->with('device_token', $plainToken);
    }

    public function test(Device $device): RedirectResponse
    {
        $device->update(['pending_command' => 'test']);

        return back()->with(
            'success',
            "Test sent. The box will beep and chase its lights within {$device->sync_interval_sec} seconds."
        );
    }

    public function destroy(Device $device): RedirectResponse
    {
        $device->delete();

        return redirect()->route('admin.devices.index')->with('success', "Box {$device->serial} deleted.");
    }
}
